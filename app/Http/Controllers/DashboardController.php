<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // LIMITES USADOS EN LAS GRAFICAS
    // Deben coincidir con las constantes de sp_evaluar_lectura
    private const LIMITES = [
        'temperatura_c' => ['tipo' => 'max', 'valor' => 28],
        'humedad_pct'   => ['tipo' => 'max', 'valor' => 70],
        'distancia_cm'  => ['tipo' => 'min', 'valor' => 20],
        'gas_adc'       => ['tipo' => 'max', 'valor' => 2755],
    ];

    // RANGOS DISPONIBLES (minutos => segundos por grupo)
    // 0 = sin agrupar (cada lectura es un punto)
    private const RANGOS = [
        15    => 0,
        60    => 0,
        1440  => 120,
        10080 => 900,
    ];

    // Expresion SQL que convierte "fecha" (guardada en la zona
    // horaria de la sesion) a milisegundos desde 1970 (UTC)
    private const FECHA_MS =
        "extract(epoch from (l.fecha AT TIME ZONE current_setting('TimeZone'))) * 1000";

    // GET /dashboard
    public function index()
    {
        return view('dashboard');
    }

    // GET /api/dashboard
    public function datos(Request $request)
    {
        $filtros = $request->validate([
            'codigo'  => 'sometimes|string|max:40',
            'minutos' => 'sometimes|integer|in:' . implode(',', array_keys(self::RANGOS)),
        ]);

        // DISPOSITIVOS
        $dispositivos = DB::table('dispositivos AS d')
            ->join('ubicaciones AS u', 'd.id_ubicacion', '=', 'u.id')
            ->join('estatus AS e', 'd.id_estatus', '=', 'e.id')
            ->orderBy('d.id')
            ->get(['d.id', 'd.codigo', 'u.nombre AS ubicacion', 'e.nombre AS estatus']);

        $dispositivo = $dispositivos->firstWhere('codigo', $filtros['codigo'] ?? null)
            ?? $dispositivos->first();

        if (!$dispositivo) {
            return response()->json(['mensaje' => 'No hay dispositivos registrados'], 404);
        }

        $minutos = (int) ($filtros['minutos'] ?? 60);
        $grupo = self::RANGOS[$minutos];

        // LECTURAS DEL RANGO
        $desde = "LOCALTIMESTAMP - make_interval(mins => ?)";

        if ($grupo === 0) {
            $serie = DB::select(
                "SELECT " . self::FECHA_MS . " AS t,
                        (l.datos->>'temperatura_c')::numeric AS temperatura_c,
                        (l.datos->>'humedad_pct')::numeric   AS humedad_pct,
                        (l.datos->>'distancia_cm')::numeric  AS distancia_cm,
                        (l.datos->>'gas_adc')::int           AS gas_adc,
                        (l.datos->>'movimiento')::boolean    AS movimiento,
                        l.id_estatus = 5                     AS alerta,
                        1                                    AS n
                 FROM lecturas l
                 WHERE l.id_dispositivo = ? AND l.fecha >= $desde
                 ORDER BY l.fecha",
                [$dispositivo->id, $minutos]
            );
        } else {
            // Rangos largos: promedio por grupo de tiempo
            $serie = DB::select(
                "SELECT extract(epoch from (b.inicio AT TIME ZONE current_setting('TimeZone'))) * 1000 AS t,
                        b.temperatura_c, b.humedad_pct, b.distancia_cm, b.gas_adc,
                        b.movimiento, b.alerta, b.n
                 FROM (
                    SELECT date_bin(make_interval(secs => ?), l.fecha, TIMESTAMP '2000-01-01') AS inicio,
                           round(avg((l.datos->>'temperatura_c')::numeric), 2) AS temperatura_c,
                           round(avg((l.datos->>'humedad_pct')::numeric), 2)   AS humedad_pct,
                           round(avg((l.datos->>'distancia_cm')::numeric), 2)  AS distancia_cm,
                           round(avg((l.datos->>'gas_adc')::int))              AS gas_adc,
                           bool_or((l.datos->>'movimiento')::boolean)          AS movimiento,
                           bool_or(l.id_estatus = 5)                           AS alerta,
                           count(*)                                            AS n
                    FROM lecturas l
                    WHERE l.id_dispositivo = ? AND l.fecha >= $desde
                    GROUP BY 1
                 ) b
                 ORDER BY b.inicio",
                [$grupo, $dispositivo->id, $minutos]
            );
        }

        $serie = array_map(fn ($p) => [
            't'             => (int) round((float) $p->t),
            'temperatura_c' => $this->numero($p->temperatura_c),
            'humedad_pct'   => $this->numero($p->humedad_pct),
            'distancia_cm'  => $this->numero($p->distancia_cm),
            'gas_adc'       => $this->numero($p->gas_adc),
            'movimiento'    => $this->booleano($p->movimiento),
            'alerta'        => $this->booleano($p->alerta),
            'n'             => (int) $p->n,
        ], $serie);

        // RESUMEN DEL RANGO
        $resumen = DB::selectOne(
            "SELECT count(*) AS lecturas,
                    count(*) FILTER (WHERE l.id_estatus = 5) AS en_alerta
             FROM lecturas l
             WHERE l.id_dispositivo = ? AND l.fecha >= $desde",
            [$dispositivo->id, $minutos]
        );

        $pendientes = DB::table('alertas AS a')
            ->join('lecturas AS l', 'a.id_lectura', '=', 'l.id')
            ->where('l.id_dispositivo', $dispositivo->id)
            ->where('a.atendida', false)
            ->count();

        // ULTIMA LECTURA (sin importar el rango)
        $ultima = DB::selectOne(
            "SELECT l.id, " . self::FECHA_MS . " AS t, l.datos, e.nombre AS estatus
             FROM lecturas l
             JOIN estatus e ON e.id = l.id_estatus
             WHERE l.id_dispositivo = ?
             ORDER BY l.id DESC
             LIMIT 1",
            [$dispositivo->id]
        );

        $alertasUltima = $ultima
            ? DB::table('alertas AS a')
                ->join('severidades AS s', 'a.id_severidad', '=', 's.id')
                ->where('a.id_lectura', $ultima->id)
                ->orderBy('a.id_severidad', 'desc')
                ->get(['a.descripcion', 's.nombre AS severidad'])
            : [];

        // ULTIMAS LECTURAS (tabla)
        $recientes = DB::select(
            "SELECT l.id, " . self::FECHA_MS . " AS t, l.datos, e.nombre AS estatus
             FROM lecturas l
             JOIN estatus e ON e.id = l.id_estatus
             WHERE l.id_dispositivo = ?
             ORDER BY l.id DESC
             LIMIT 15",
            [$dispositivo->id]
        );

        // ALERTAS RECIENTES
        $alertas = DB::select(
            "SELECT a.id, extract(epoch from (a.fecha AT TIME ZONE current_setting('TimeZone'))) * 1000 AS t,
                    a.descripcion, a.atendida, s.id AS id_severidad, s.nombre AS severidad,
                    a.id_lectura
             FROM alertas a
             JOIN severidades s ON s.id = a.id_severidad
             JOIN lecturas l ON l.id = a.id_lectura
             WHERE l.id_dispositivo = ?
             ORDER BY a.atendida ASC, a.id DESC
             LIMIT 10",
            [$dispositivo->id]
        );

        return response()->json([
            'ahora'        => (int) round((float) DB::selectOne(
                "SELECT extract(epoch from now()) * 1000 AS t"
            )->t),
            'dispositivos' => $dispositivos,
            'dispositivo'  => $dispositivo,
            'minutos'      => $minutos,
            'agrupado_seg' => $grupo,
            'limites'      => self::LIMITES,
            'resumen'      => [
                'lecturas'           => (int) $resumen->lecturas,
                'en_alerta'          => (int) $resumen->en_alerta,
                'alertas_pendientes' => $pendientes,
            ],
            'ultima' => $ultima ? [
                'id'      => (int) $ultima->id,
                't'       => (int) round((float) $ultima->t),
                'datos'   => json_decode($ultima->datos, true),
                'estatus' => $ultima->estatus,
                'alertas' => $alertasUltima,
            ] : null,
            'serie'     => $serie,
            'recientes' => array_map(fn ($r) => [
                'id'      => (int) $r->id,
                't'       => (int) round((float) $r->t),
                'datos'   => json_decode($r->datos, true),
                'estatus' => $r->estatus,
            ], $recientes),
            'alertas' => array_map(fn ($a) => [
                'id'           => (int) $a->id,
                't'            => (int) round((float) $a->t),
                'descripcion'  => $a->descripcion,
                'atendida'     => $this->booleano($a->atendida),
                'id_severidad' => (int) $a->id_severidad,
                'severidad'    => $a->severidad,
                'id_lectura'   => (int) $a->id_lectura,
            ], $alertas),
        ]);
    }

    // PATCH /api/alertas/{id}/atender
    public function atenderAlerta(int $id)
    {
        $filas = DB::table('alertas')
            ->where('id', $id)
            ->update(['atendida' => true]);

        if ($filas === 0) {
            return response()->json(['mensaje' => 'Alerta no encontrada'], 404);
        }

        return response()->json(['mensaje' => 'Alerta atendida']);
    }

    // PATCH /api/alertas/atender-todas?codigo=ESP32-Aula-01
    public function atenderTodas(Request $request)
    {
        $filtros = $request->validate([
            'codigo' => 'required|string|max:40',
        ]);

        $filas = DB::update(
            "UPDATE alertas a
             SET atendida = TRUE
             FROM lecturas l
             JOIN dispositivos d ON d.id = l.id_dispositivo
             WHERE a.id_lectura = l.id
               AND d.codigo = ?
               AND a.atendida = FALSE",
            [$filtros['codigo']]
        );

        return response()->json([
            'mensaje'   => 'Alertas atendidas',
            'atendidas' => $filas,
        ]);
    }

    private function numero($valor): ?float
    {
        return $valor === null ? null : (float) $valor;
    }

    private function booleano($valor): bool
    {
        return in_array($valor, [true, 1, '1', 't', 'true'], true);
    }
}
