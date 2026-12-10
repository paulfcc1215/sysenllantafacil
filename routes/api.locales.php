<?php

// Agregar al final de routes/api.php (o dentro de su grupo auth:api existente):

use App\Http\Controllers\Api\CiudadController;
use App\Http\Controllers\Api\LocalController;
use App\Http\Controllers\Api\PaisController;
use App\Http\Controllers\Api\ProvinciaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {
    // Catálogos de ubicación
    Route::apiResource('paises', PaisController::class)->parameters(['paises' => 'pais']);
    Route::apiResource('provincias', ProvinciaController::class)->parameters(['provincias' => 'provincia']);
    Route::apiResource('ciudades', CiudadController::class)->parameters(['ciudades' => 'ciudad']);

    // Locales
    Route::apiResource('locales', LocalController::class)->parameters(['locales' => 'local']);
});
