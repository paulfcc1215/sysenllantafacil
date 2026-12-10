<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Catálogo de productos de un local
    |--------------------------------------------------------------------------
    | Modelo y tabla de los productos (neumáticos) que puede proveer un local.
    | Ajustar si en el proyecto se llaman distinto ANTES de ejecutar las migraciones.
    */
    'producto_model' => \App\Models\Tire::class,
    'producto_tabla' => 'tires',
];
