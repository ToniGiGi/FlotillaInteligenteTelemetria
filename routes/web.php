<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FlotaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/dashboard');
});

// FLOTILLA INTELIGENTE
Route::get('/dashboard', [FlotaController::class, 'dashboard']);
Route::get('/vehiculos', [FlotaController::class, 'vehiculos']);
Route::get('/empleados', [FlotaController::class, 'empleados']);

// MONITOREO DEL AULA (dashboard anterior)
Route::get('/aula', [DashboardController::class, 'index']);
