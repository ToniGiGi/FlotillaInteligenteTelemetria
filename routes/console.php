<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// PROCESAR LECTURAS PENDIENTES
// Ejecuta sp_evaluar_lectura en cada lectura con procesado = FALSE
// Uso: php artisan lecturas:procesar
Artisan::command('lecturas:procesar', function () {
    $pendientes = DB::table('lecturas')
        ->where('procesado', false)
        ->orderBy('id')
        ->pluck('id');

    foreach ($pendientes as $id) {
        DB::transaction(function () use ($id) {
            DB::statement('CALL sp_evaluar_lectura(?)', [$id]);
        });
    }

    $this->info("Lecturas procesadas: {$pendientes->count()}");
})->purpose('Procesa las lecturas pendientes con sp_evaluar_lectura');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
