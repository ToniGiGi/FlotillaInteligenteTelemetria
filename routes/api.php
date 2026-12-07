<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\LecturaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlotaController;
use App\Http\Controllers\CatalogoController;

// COMPROBAR CONEXION A LA BASE DE DATOS
Route::get('/salud', function () {
    try {
        DB::select('SELECT 1');

        return response()->json([
            'api' => 'funcionando',
            'postgresql' => 'conectado'
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'api' => 'funcionando',
            'postgresql' => 'sin conexion'
         ], 503);
    }
});

// RECIBIR DATOS DEL ESP32
Route::post(
    '/lecturas',
    [LecturaController::class, 'store']
)->middleware('throttle:60,1');

// CONSULTAR LECTURAS
Route::get(
    '/lecturas',
    [LecturaController::class, 'index']
);

// DATOS DEL DASHBOARD
Route::get(
    '/dashboard',
    [DashboardController::class, 'datos']
);

// MARCAR TODAS LAS ALERTAS DE UN DISPOSITIVO COMO ATENDIDAS
Route::patch(
    '/alertas/atender-todas',
    [DashboardController::class, 'atenderTodas']
);

// MARCAR ALERTA COMO ATENDIDA
Route::patch(
    '/alertas/{id}/atender',
    [DashboardController::class, 'atenderAlerta']
)->whereNumber('id');

// FLOTILLA INTELIGENTE
Route::get('/flota', [FlotaController::class, 'datos']);

Route::get('/vehiculos', [CatalogoController::class, 'listarVehiculos']);
Route::post('/vehiculos', [CatalogoController::class, 'guardarVehiculo']);
Route::put('/vehiculos/{id}', [CatalogoController::class, 'guardarVehiculo'])->whereNumber('id');
Route::delete('/vehiculos/{id}', [CatalogoController::class, 'eliminarVehiculo'])->whereNumber('id');

Route::get('/empleados', [CatalogoController::class, 'listarEmpleados']);
Route::post('/empleados', [CatalogoController::class, 'guardarEmpleado']);
Route::put('/empleados/{id}', [CatalogoController::class, 'guardarEmpleado'])->whereNumber('id');
Route::delete('/empleados/{id}', [CatalogoController::class, 'eliminarEmpleado'])->whereNumber('id');


# Route::get('/user', function (Request $request) {
#    return $request->user();
# })->middleware('auth:sanctum');
