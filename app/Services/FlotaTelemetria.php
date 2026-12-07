<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * TELEMETRIA DE LA FLOTILLA
 *
 * - Vehiculo con ESP32 (vehiculos.id_dispositivo): los sensores reales
 *   se traducen a datos del vehiculo.
 *     DHT11 temperatura -> temperatura de motor  (30 + 2.5 x °C)
 *     DHT11 humedad     -> humedad en cabina     (igual)
 *     HC-SR04           -> distancia frontal     (cm / 10 = metros)
 *     MQ gas            -> gases en cabina       (ADC x 0.25 = ppm)
 *     PIR               -> conductor en cabina
 *   Velocidad, combustible, bateria y GPS se simulan.
 *
 * - Vehiculos sin ESP32: todo se simula con funciones del tiempo,
 *   asi la grafica siempre es la misma para el mismo instante.
 */
class FlotaTelemetria
{
    // Limites equivalentes a los de sp_evaluar_lectura
    public const LIMITES = [
        'velocidad_kmh'   => ['tipo' => 'max', 'valor' => 110],
        'temp_motor_c'    => ['tipo' => 'max', 'valor' => 100],  // 28 °C real
        'combustible_pct' => ['tipo' => 'min', 'valor' => 15],
        'bateria_v'       => ['tipo' => 'min', 'valor' => 12],
        'distancia_m'     => ['tipo' => 'min', 'valor' => 2],    // 20 cm real
        'gases_ppm'       => ['tipo' => 'max', 'valor' => 688],  // 2755 ADC real
        'humedad_pct'     => ['tipo' => 'max', 'valor' => 70],
    ];

    // Evento que genera cada metrica fuera de limite (nombre, id_severidad)
    public const EVENTOS = [
        'velocidad_kmh'   => ['Exceso de velocidad', 3],
        'temp_motor_c'    => ['Temperatura de motor elevada', 2],
        'combustible_pct' => ['Combustible bajo', 1],
        'bateria_v'       => ['Batería baja', 2],
        'distancia_m'     => ['Riesgo de colisión frontal', 2],
        'gases_ppm'       => ['Gases peligrosos en cabina', 3],
        'humedad_pct'     => ['Humedad alta en cabina', 1],
    ];

    public const UNIDADES = [
        'velocidad_kmh' => 'km/h', 'temp_motor_c' => '°C', 'combustible_pct' => '%',
        'bateria_v' => 'V', 'distancia_m' => 'm', 'gases_ppm' => 'ppm', 'humedad_pct' => '%',
    ];

    // minutos => [segundos entre puntos simulados, segundos por grupo en datos reales]
    public const RANGOS = [
        15    => [5, 0],
        60    => [15, 0],
        1440  => [120, 120],
        10080 => [900, 900],
    ];

    // Coordenadas aproximadas de las ciudades de las rutas
    private const CIUDADES = [
        'Querétaro'         => [20.5888, -100.3899],
        'San Juan del Río'  => [20.3880, -99.9960],
        'Celaya'            => [20.5235, -100.8157],
        'León'              => [21.1250, -101.6860],
        'Ciudad de México'  => [19.4326, -99.1332],
    ];

    private const FECHA_MS =
        "extract(epoch from (l.fecha AT TIME ZONE current_setting('TimeZone'))) * 1000";

    // ---------------------------------------------------------------
    // SERIE DE TIEMPO DE UN VEHICULO
    // ---------------------------------------------------------------
    public function serie(object $v, int $minutos, int $ahora): array
    {
        return $v->id_dispositivo
            ? $this->serieReal($v, $minutos)
            : $this->serieSimulada($v, $minutos, $ahora);
    }

    public function serieSimulada(object $v, int $minutos, int $ahora): array
    {
        if (!$this->transmite($v)) {
            return [];
        }
        [$paso] = self::RANGOS[$minutos];
        $ini = (int) ceil(($ahora - $minutos * 60) / $paso) * $paso;
        $puntos = [];
        for ($t = $ini; $t <= $ahora; $t += $paso) {
            $puntos[] = $this->puntoSimulado($v, $t);
        }
        return $puntos;
    }

    public function serieReal(object $v, int $minutos): array
    {
        [, $grupo] = self::RANGOS[$minutos];
        $desde = "LOCALTIMESTAMP - make_interval(mins => ?)";

        if ($grupo === 0) {
            $filas = DB::select(
                "SELECT " . self::FECHA_MS . " AS t,
                        (l.datos->>'temperatura_c')::numeric AS temperatura_c,
                        (l.datos->>'humedad_pct')::numeric   AS humedad_pct,
                        (l.datos->>'distancia_cm')::numeric  AS distancia_cm,
                        (l.datos->>'gas_adc')::numeric       AS gas_adc,
                        (l.datos->>'movimiento')::boolean    AS movimiento,
                        1 AS n
                 FROM lecturas l
                 WHERE l.id_dispositivo = ? AND l.fecha >= $desde
                 ORDER BY l.fecha",
                [$v->id_dispositivo, $minutos]
            );
        } else {
            $filas = DB::select(
                "SELECT extract(epoch from (b.inicio AT TIME ZONE current_setting('TimeZone'))) * 1000 AS t,
                        b.*
                 FROM (
                    SELECT date_bin(make_interval(secs => ?), l.fecha, TIMESTAMP '2000-01-01') AS inicio,
                           avg((l.datos->>'temperatura_c')::numeric) AS temperatura_c,
                           avg((l.datos->>'humedad_pct')::numeric)   AS humedad_pct,
                           avg((l.datos->>'distancia_cm')::numeric)  AS distancia_cm,
                           avg((l.datos->>'gas_adc')::numeric)       AS gas_adc,
                           bool_or((l.datos->>'movimiento')::boolean) AS movimiento,
                           count(*) AS n
                    FROM lecturas l
                    WHERE l.id_dispositivo = ? AND l.fecha >= $desde
                    GROUP BY 1
                 ) b
                 ORDER BY b.inicio",
                [$grupo, $v->id_dispositivo, $minutos]
            );
        }

        return array_map(fn ($f) => $this->desdeSensores($v, $f), $filas);
    }

    // Ultimas lecturas reales, con el dato crudo del sensor
    public function recientesReales(object $v, int $limite = 12): array
    {
        $filas = DB::select(
            "SELECT l.id, " . self::FECHA_MS . " AS t, l.datos, e.nombre AS estatus
             FROM lecturas l
             JOIN estatus e ON e.id = l.id_estatus
             WHERE l.id_dispositivo = ?
             ORDER BY l.id DESC
             LIMIT $limite",
            [$v->id_dispositivo]
        );

        return array_map(function ($f) use ($v) {
            $crudo = json_decode($f->datos, true) ?: [];
            $p = $this->desdeSensores($v, (object) ($crudo + ['t' => $f->t, 'n' => 1]));
            $p['estatus'] = $f->estatus;
            $p['sensores'] = $crudo;
            return $p;
        }, $filas);
    }

    // ---------------------------------------------------------------
    // TRADUCCION SENSOR -> VEHICULO
    // ---------------------------------------------------------------
    public function desdeSensores(object $v, object $f): array
    {
        $t = (int) round(((float) $f->t) / 1000);
        $p = $this->puntoSimulado($v, $t, true);

        $temp = $f->temperatura_c ?? null;
        $hum  = $f->humedad_pct ?? null;
        $dist = $f->distancia_cm ?? null;
        $gas  = $f->gas_adc ?? null;

        $p['temp_motor_c'] = $temp === null ? null : round(30 + 2.5 * (float) $temp, 1);
        $p['humedad_pct']  = $hum  === null ? null : round((float) $hum, 0);
        $p['distancia_m']  = $dist === null ? null : round((float) $dist / 10, 2);
        $p['gases_ppm']    = $gas  === null ? null : round((float) $gas * 0.25, 0);
        $p['conductor']    = $this->booleano($f->movimiento ?? false);

        // Si hay algo cerca del ultrasonico el vehiculo frena
        if ($dist !== null && (float) $dist < 100) {
            $p['velocidad_kmh'] = round(max(0, ((float) $dist - 10) * 0.95), 1);
        }

        $p['t'] = (int) round((float) $f->t);
        $p['n'] = (int) ($f->n ?? 1);
        $p['real'] = true;
        return $p;
    }

    // ---------------------------------------------------------------
    // SIMULACION
    // ---------------------------------------------------------------
    public function transmite(object $v): bool
    {
        return in_array($v->estatus, ['En ruta', 'Disponible'], true);
    }

    public function puntoSimulado(object $v, int $t, bool $forzarRuta = false): array
    {
        $s = $v->id * 1.7;
        [$a, $b] = $this->extremosRuta($v);

        if ($v->estatus !== 'En ruta' && !$forzarRuta) {
            // Estacionado en la base, motor apagado
            return [
                't'               => $t * 1000,
                'velocidad_kmh'   => 0.0,
                'temp_motor_c'    => round(24 + 1.5 * sin($t / 900 + $s), 1),
                'combustible_pct' => 78.0,
                'bateria_v'       => round(12.6 + 0.05 * sin($t / 700 + $s), 2),
                'distancia_m'     => 8.0,
                'gases_ppm'       => round(80 + 10 * sin($t / 500 + $s)),
                'humedad_pct'     => round(48 + 5 * sin($t / 1800 + $s)),
                'conductor'       => false,
                'motor'           => false,
                'lat'             => $a[0],
                'lon'             => $a[1],
                'progreso'        => null,
                'n'               => 1,
                'real'            => false,
            ];
        }

        // Velocidad de crucero con variaciones
        $vel = 78 + 12 * sin($t / 240 + $s) + 6 * sin($t / 37 + 2 * $s) + 3 * sin($t / 11 + 3 * $s);
        if ($v->id % 2 === 0) {
            // Algunos conductores aceleran de mas de vez en cuando
            $vel += 42 * max(0, sin($t / 1300 + $s)) ** 12;
        }
        $alto = sin($t / 1700 + $s) > 0.95;    // semaforo / trafico
        if ($alto) {
            $vel *= 0.05;
        }

        $temp = 88 + 4 * sin($t / 500 + $s) + 1.5 * sin($t / 53 + $s);
        if ($v->id % 3 === 0) {
            // Este vehiculo tiene problemas de enfriamiento
            $temp += 18 * max(0, sin($t / 2100 + $s)) ** 14;
        }

        // Combustible: se carga cada 6 horas
        $fase = fmod($t + $v->id * 5400, 21600) / 21600;
        $comb = 96 - $fase * 86;

        $dist = $alto ? 4 : max(3, 28 + 14 * sin($t / 90 + $s) + 6 * sin($t / 19 + $s));

        // Posicion: va y regresa por la ruta cada 3 horas
        $ciclo = fmod($t + $v->id * 2000, 10800) / 10800;
        $prog = $ciclo < 0.5 ? $ciclo * 2 : (1 - $ciclo) * 2;
        $curva = 0.02 * sin($prog * M_PI * 3);

        return [
            't'               => $t * 1000,
            'velocidad_kmh'   => round(max(0, $vel), 1),
            'temp_motor_c'    => round($temp, 1),
            'combustible_pct' => round($comb, 1),
            'bateria_v'       => round(13.9 + 0.12 * sin($t / 300 + $s) + 0.05 * sin($t / 17 + $s), 2),
            'distancia_m'     => round($dist, 1),
            'gases_ppm'       => round(150 + 35 * sin($t / 400 + $s) + 8 * sin($t / 31 + $s)),
            'humedad_pct'     => round(46 + 7 * sin($t / 1800 + $s) + 2 * sin($t / 97 + $s)),
            'conductor'       => true,
            'motor'           => true,
            'lat'             => round($a[0] + ($b[0] - $a[0]) * $prog + $curva, 5),
            'lon'             => round($a[1] + ($b[1] - $a[1]) * $prog - $curva, 5),
            'progreso'        => round($prog * 100),
            'sentido'         => $ciclo < 0.5 ? 'ida' : 'regreso',
            'n'               => 1,
            'real'            => false,
        ];
    }

    private function extremosRuta(object $v): array
    {
        $base = self::CIUDADES['Querétaro'];
        $destino = $base;
        foreach (self::CIUDADES as $nombre => $coord) {
            if ($nombre !== 'Querétaro' && $v->ruta && mb_stripos($v->ruta, $nombre) !== false) {
                $destino = $coord;
            }
        }
        return [$base, $destino];
    }

    // ---------------------------------------------------------------
    // ALERTAS
    // ---------------------------------------------------------------

    // Alertas reales (de la tabla alertas) traducidas al vehiculo
    public function alertasReales(object $v, int $limite = 10): array
    {
        $filas = DB::select(
            "SELECT a.id, extract(epoch from (a.fecha AT TIME ZONE current_setting('TimeZone'))) * 1000 AS t,
                    a.descripcion, a.atendida, a.id_severidad, s.nombre AS severidad, l.datos
             FROM alertas a
             JOIN severidades s ON s.id = a.id_severidad
             JOIN lecturas l ON l.id = a.id_lectura
             WHERE l.id_dispositivo = ?
             ORDER BY a.atendida ASC, a.id DESC
             LIMIT $limite",
            [$v->id_dispositivo]
        );

        return array_map(function ($a) use ($v) {
            $d = json_decode($a->datos, true) ?: [];
            $texto = mb_strtolower($a->descripcion);
            [$metrica, $valor] = match (true) {
                str_contains($texto, 'temperatura') => ['temp_motor_c', isset($d['temperatura_c']) ? 30 + 2.5 * $d['temperatura_c'] : null],
                str_contains($texto, 'humedad')     => ['humedad_pct', $d['humedad_pct'] ?? null],
                str_contains($texto, 'cerca')       => ['distancia_m', isset($d['distancia_cm']) ? $d['distancia_cm'] / 10 : null],
                str_contains($texto, 'gas')         => ['gases_ppm', isset($d['gas_adc']) ? $d['gas_adc'] * 0.25 : null],
                default                             => [null, null],
            };
            return [
                'id'           => (int) $a->id,
                'vehiculo'     => $v->numero_economico,
                'id_vehiculo'  => (int) $v->id,
                't'            => (int) round((float) $a->t),
                'evento'       => $metrica ? self::EVENTOS[$metrica][0] : $a->descripcion,
                'metrica'      => $metrica,
                'valor'        => $valor === null ? null : round((float) $valor, 1),
                'unidad'       => $metrica ? self::UNIDADES[$metrica] : null,
                'id_severidad' => (int) $a->id_severidad,
                'severidad'    => $a->severidad,
                'atendida'     => $this->booleano($a->atendida),
                'simulada'     => false,
            ];
        }, $filas);
    }

    public function pendientesReales(object $v): int
    {
        return DB::table('alertas AS a')
            ->join('lecturas AS l', 'a.id_lectura', '=', 'l.id')
            ->where('l.id_dispositivo', $v->id_dispositivo)
            ->where('a.atendida', false)
            ->count();
    }

    // Alertas simuladas: cada vez que una metrica sale de su limite
    // en las ultimas $horas horas cuenta como un evento
    public function alertasSimuladas(object $v, int $ahora, int $horas = 24): array
    {
        if ($v->id_dispositivo || $v->estatus !== 'En ruta') {
            return [];
        }
        $paso = 60;
        $ini = (int) ceil(($ahora - $horas * 3600) / $paso) * $paso;
        $abiertos = [];
        $eventos = [];

        for ($t = $ini; $t <= $ahora; $t += $paso) {
            $p = $this->puntoSimulado($v, $t);
            foreach (self::LIMITES as $m => $lim) {
                $fuera = $this->fueraDeLimite($m, $p[$m]);
                if ($fuera && !isset($abiertos[$m])) {
                    $abiertos[$m] = ['t' => $t, 'pico' => $p[$m]];
                } elseif ($fuera) {
                    $abiertos[$m]['pico'] = $lim['tipo'] === 'max'
                        ? max($abiertos[$m]['pico'], $p[$m])
                        : min($abiertos[$m]['pico'], $p[$m]);
                } elseif (isset($abiertos[$m])) {
                    $eventos[] = $this->eventoSimulado($v, $m, $abiertos[$m], false);
                    unset($abiertos[$m]);
                }
            }
        }
        foreach ($abiertos as $m => $e) {
            $eventos[] = $this->eventoSimulado($v, $m, $e, true);
        }
        return $eventos;
    }

    private function eventoSimulado(object $v, string $m, array $e, bool $activa): array
    {
        [$nombre, $sev] = self::EVENTOS[$m];
        return [
            'id'           => null,
            'vehiculo'     => $v->numero_economico,
            'id_vehiculo'  => (int) $v->id,
            't'            => $e['t'] * 1000,
            'evento'       => $nombre,
            'metrica'      => $m,
            'valor'        => $e['pico'],
            'unidad'       => self::UNIDADES[$m],
            'id_severidad' => $sev,
            'severidad'    => [1 => 'Baja', 2 => 'Media', 3 => 'Alta'][$sev],
            'atendida'     => !$activa,
            'simulada'     => true,
            'activa'       => $activa,
        ];
    }

    // Km aproximados recorridos hoy (hora de Mexico)
    public function kmHoy(object $v, int $ahora): float
    {
        if ($v->estatus !== 'En ruta') {
            return 0;
        }
        $medianoche = (new \DateTimeImmutable('today', new \DateTimeZone('America/Mexico_City')))->getTimestamp() + 6 * 3600; // jornada desde las 6:00
        $paso = 300;
        $km = 0;
        for ($t = $medianoche; $t < $ahora; $t += $paso) {
            $km += $this->puntoSimulado($v, $t)['velocidad_kmh'] * $paso / 3600;
        }
        return round($km, 1);
    }

    public function fueraDeLimite(string $m, $valor): bool
    {
        $l = self::LIMITES[$m] ?? null;
        if (!$l || $valor === null) {
            return false;
        }
        return $l['tipo'] === 'max' ? $valor > $l['valor'] : $valor < $l['valor'];
    }

    public function enAlerta(array $p): bool
    {
        foreach (array_keys(self::LIMITES) as $m) {
            if ($this->fueraDeLimite($m, $p[$m] ?? null)) {
                return true;
            }
        }
        return false;
    }

    private function booleano($valor): bool
    {
        return in_array($valor, [true, 1, '1', 't', 'true'], true);
    }
}
