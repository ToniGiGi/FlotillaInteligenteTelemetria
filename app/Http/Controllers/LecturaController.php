<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LecturaController extends Controller
{
    // POST /api/lecturas
    // RECIBIR DATOS DEL ESP32

    public function store(Request $request)
    {
        // 1. VALIDAR DATOS RECIBIDOS
        $entrada = $request->validate([
            'codigo' => 'required|string|max:40',

            'datos' => 'required|array:temperatura_c,humedad_pct,distancia_cm,movimiento,gas_adc',

            'datos.temperatura_c' => 'present|nullable|numeric|between:-40,80',

            'datos.humedad_pct' => 'present|nullable|numeric|between:0,100',

            'datos.distancia_cm' => 'present|nullable|numeric|between:2,400',

            'datos.movimiento' => 'required|boolean',

            'datos.gas_adc' => 'required|integer|between:0,4095'
        ]);

        // 2. BUSCAR EL ESP32 REGISTRADO
        $dispositivo = DB::table('dispositivos')
            ->where('codigo', $entrada['codigo'])
            ->where('id_estatus', 1)
            ->first(['id', 'codigo']);

        if (!$dispositivo) {
            return response()->json([
                'mensaje' => 'Dispositivo no registrado o inactivo'
            ], 422);
        }

        try {
            return DB::transaction(function () use (
                $entrada,
                $dispositivo
            ) {
                // 3. PREPARAR JSONB
                $datos = $entrada['datos'];

                $datos['temperatura_c'] =
                    $datos['temperatura_c'] === null
                        ? null
                        : (float) $datos['temperatura_c'];

                $datos['humedad_pct'] =
                    $datos['humedad_pct'] === null
                        ? null
                        : (float) $datos['humedad_pct'];

                $datos['distancia_cm'] =
                    $datos['distancia_cm'] === null
                        ? null
                        : (float) $datos['distancia_cm'];

                $datos['movimiento'] =
                    (bool) $datos['movimiento'];

                $datos['gas_adc'] =
                    (int) $datos['gas_adc'];

                $json = json_encode(
                    $datos,
                    JSON_THROW_ON_ERROR
                );

                // 4. INSERTAR LECTURA
                $registro = DB::selectOne(
                    "INSERT INTO lecturas
                        (id_dispositivo, datos)
                    VALUES (?, CAST(? AS JSONB))
                    RETURNING id",
                    [
                        $dispositivo->id,
                        $json
                    ]
                );

                // 4.1 PROCESAR LECTURA
                // No se llama nada desde aqui: el trigger
                // trg_evaluar_lectura (AFTER INSERT) ejecuta
                // fn_procesar_lectura(), que llama a
                // sp_evaluar_lectura. Este crea las alertas y
                // cambia el estatus a Normal (4) o Alerta (5)
                // con procesado = TRUE.
                // Ver database/sql/trigger_lecturas.sql

                // 5. CONSULTAR RESULTADO
                $lectura = DB::table('lecturas AS l')
                    ->join(
                        'estatus AS e',
                        'l.id_estatus',
                        '=',
                        'e.id'
                    )
                    ->where('l.id', $registro->id)
                    ->first([
                        'l.id',
                        'l.fecha',
                        'l.procesado',
                        'l.id_estatus',
                        'e.nombre AS estatus'
                    ]);

                // 6. CONSULTAR ALERTAS
                $alertas = DB::table('alertas AS a')
                    ->join(
                        'severidades AS s',
                        'a.id_severidad',
                        '=',
                        's.id'
                    )
                    ->where(
                        'a.id_lectura',
                        $registro->id
                    )
                    ->get([
                        'a.descripcion',
                        'a.atendida',
                        's.nombre AS severidad'
                    ]);

                // 7. RESPUESTA
                return response()->json([
                    'mensaje' => 'Lectura registrada',
                    'id_lectura' => (int) $lectura->id,
                    'codigo' => $dispositivo->codigo,
                    'estatus' => $lectura->estatus,
                    'procesado' => in_array(
                        $lectura->procesado,
                        [true, 1, '1', 't', 'true'],
                        true
                    ),
                    'alertas' => $alertas
                ], 201);
            });
        } catch (Throwable $e) {
            Log::error(
                'Error al registrar lectura',
                ['error' => $e->getMessage()]
            );

            return response()->json([
                'mensaje' => 'Error al registrar lectura'
            ], 500);
        }
    }

    // GET /api/lecturas
    // CONSULTAR REGISTROS

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'codigo' => 'sometimes|string|max:40',

            'limite' => 'sometimes|integer|between:1,100'
        ]);

        $consulta = DB::table('lecturas AS l')
            ->join(
                'dispositivos AS d',
                'l.id_dispositivo',
                '=',
                'd.id'
            )
            ->join(
                'estatus AS e',
                'l.id_estatus',
                '=',
                'e.id'
            )
            ->select([
                'l.id',
                'l.fecha',
                'l.datos',
                'l.procesado',
                'd.codigo',
                'e.nombre AS estatus'
            ]);

        if (!empty($filtros['codigo'])) {
            $consulta->where(
                'd.codigo',
                $filtros['codigo']
            );
        }

        $lecturas = $consulta
            ->orderByDesc('l.id')
            ->limit($filtros['limite'] ?? 20)
            ->get()
            ->map(function ($fila) {
                return [
                    'id' => (int) $fila->id,

                    'codigo' => $fila->codigo,

                    'fecha' => $fila->fecha,

                    'datos' => json_decode(
                        $fila->datos,
                        true
                    ),

                    'estatus' => $fila->estatus,

                    'procesado' => in_array(
                        $fila->procesado,
                        [true, 1, '1', 't', 'true'],
                        true
                    )
                ];
            });

        return response()->json([
            'lecturas' => $lecturas
        ]);
    }
}
