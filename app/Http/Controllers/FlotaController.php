<?php

namespace App\Http\Controllers;

use App\Services\FlotaTelemetria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FlotaController extends Controller
{
    public function __construct(private FlotaTelemetria $tel)
    {
    }

    // VISTAS
    public function dashboard()  { return view('flota.dashboard'); }
    public function vehiculos()  { return view('flota.vehiculos'); }
    public function empleados()  { return view('flota.empleados'); }

    // Vehiculos con su conductor y dispositivo
    public static function consultaVehiculos()
    {
        return DB::table('vehiculos AS v')
            ->leftJoin('empleados AS e', 'v.id_empleado', '=', 'e.id')
            ->leftJoin('dispositivos AS d', 'v.id_dispositivo', '=', 'd.id')
            ->orderBy('v.numero_economico')
            ->select('v.*', 'd.codigo AS dispositivo',
                DB::raw("CASE WHEN e.id IS NULL THEN NULL ELSE e.nombre || ' ' || e.apellidos END AS conductor"),
                'e.telefono AS conductor_telefono');
    }

    // GET /api/flota?minutos=60&vehiculo=1
    public function datos(Request $request)
    {
        $f = $request->validate([
            'minutos'  => 'sometimes|integer|in:' . implode(',', array_keys(FlotaTelemetria::RANGOS)),
            'vehiculo' => 'sometimes|integer',
        ]);
        $minutos = (int) ($f['minutos'] ?? 60);
        $ahora = time();

        $vehiculos = self::consultaVehiculos()->get();
        if ($vehiculos->isEmpty()) {
            return response()->json(['mensaje' => 'No hay vehículos registrados'], 404);
        }

        $flota = [];
        $alertas = [];
        $kmHoy = 0;
        $pendientes = 0;

        foreach ($vehiculos as $v) {
            $ultima = null;
            $senal = 'apagado';

            if ($v->id_dispositivo) {
                $rec = $this->tel->recientesReales($v, 1);
                $ultima = $rec[0] ?? null;
                $edad = $ultima ? ($ahora * 1000 - $ultima['t']) / 1000 : PHP_INT_MAX;
                $senal = $edad <= 15 ? 'en_linea' : ($edad <= 60 ? 'retraso' : 'sin_senal');
                $reales = $this->tel->alertasReales($v, 6);
                $alertas = array_merge($alertas, $reales);
                $abiertas = $this->tel->pendientesReales($v);
            } else {
                if ($this->tel->transmite($v)) {
                    $ultima = $this->tel->puntoSimulado($v, intdiv($ahora, 5) * 5);
                    $senal = $v->estatus === 'En ruta' ? 'en_linea' : 'estacionado';
                }
                $sim = $this->tel->alertasSimuladas($v, $ahora);
                $alertas = array_merge($alertas, $sim);
                $abiertas = count(array_filter($sim, fn ($a) => $a['activa']));
            }

            $pendientes += $abiertas;
            $km = $this->tel->kmHoy($v, $ahora);
            $kmHoy += $km;

            $flota[] = [
                'id'          => (int) $v->id,
                'eco'         => $v->numero_economico,
                'placas'      => $v->placas,
                'vehiculo'    => "{$v->marca} {$v->modelo} {$v->anio}",
                'tipo'        => $v->tipo,
                'estatus'     => $v->estatus,
                'ruta'        => $v->ruta,
                'conductor'   => $v->conductor,
                'dispositivo' => $v->dispositivo,
                'fuente'      => $v->id_dispositivo ? 'esp32' : 'simulado',
                'senal'       => $senal,
                'ultima'      => $ultima,
                'en_alerta'   => $ultima ? $this->tel->enAlerta($ultima) : false,
                'alertas_abiertas' => $abiertas,
                'km_hoy'      => $km,
                'tanque_l'    => (float) $v->capacidad_tanque_l,
            ];
        }

        // Vehiculo seleccionado: el pedido, o el que tiene ESP32
        $sel = $vehiculos->firstWhere('id', (int) ($f['vehiculo'] ?? 0))
            ?? $vehiculos->first(fn ($v) => $v->id_dispositivo)
            ?? $vehiculos->first();

        $serie = $this->tel->serie($sel, $minutos, $ahora);
        foreach ($serie as &$p) {
            $p['alerta'] = $this->tel->enAlerta($p);
        }
        unset($p);

        $recientes = $sel->id_dispositivo
            ? $this->tel->recientesReales($sel, 12)
            : array_reverse(array_slice($this->tel->serieSimulada($sel, 15, $ahora), -12));

        // Alertas: las mas recientes primero
        usort($alertas, fn ($a, $b) => $b["t"] <=> $a["t"]);

        $enRuta = array_filter($flota, fn ($x) => $x['estatus'] === 'En ruta' && $x['ultima']);
        $conDatos = array_filter($flota, fn ($x) => $x['ultima']);

        return response()->json([
            'ahora'     => $ahora * 1000,
            'minutos'   => $minutos,
            'agrupado_seg' => $sel->id_dispositivo ? FlotaTelemetria::RANGOS[$minutos][1] : 0,
            'paso_seg'  => $sel->id_dispositivo ? 0 : FlotaTelemetria::RANGOS[$minutos][0],
            'limites'   => FlotaTelemetria::LIMITES,
            'kpis'      => [
                'total'           => count($flota),
                'en_ruta'         => count(array_filter($flota, fn ($x) => $x['estatus'] === 'En ruta')),
                'disponibles'     => count(array_filter($flota, fn ($x) => $x['estatus'] === 'Disponible')),
                'mantenimiento'   => count(array_filter($flota, fn ($x) => in_array($x['estatus'], ['Mantenimiento', 'Fuera de servicio']))),
                'velocidad_prom'  => $enRuta ? round(array_sum(array_map(fn ($x) => $x['ultima']['velocidad_kmh'], $enRuta)) / count($enRuta), 1) : null,
                'combustible_prom'=> $conDatos ? round(array_sum(array_map(fn ($x) => $x['ultima']['combustible_pct'], $conDatos)) / count($conDatos), 1) : null,
                'alertas_abiertas'=> $pendientes,
                'km_hoy'          => round($kmHoy, 1),
            ],
            'flota'     => $flota,
            'seleccionado' => [
                'id'     => (int) $sel->id,
                'serie'  => $serie,
                'recientes' => $recientes,
            ],
            'alertas'   => array_slice($alertas, 0, 12),
        ]);
    }
}
