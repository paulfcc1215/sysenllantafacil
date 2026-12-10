<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            // Propietario polimórfico (customer / supplier). NULL = empresa propia.
            $table->nullableMorphs('propietario');
            $table->boolean('es_principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index('nombre');
        });

        // Un solo local principal por propietario (ignorando los borrados).
        DB::statement(
            'CREATE UNIQUE INDEX locales_un_principal_por_propietario
             ON locales (propietario_type, propietario_id)
             WHERE es_principal AND propietario_type IS NOT NULL AND deleted_at IS NULL'
        );

        // Un solo local principal para la empresa propia (propietario NULL).
        DB::statement(
            'CREATE UNIQUE INDEX locales_un_principal_empresa
             ON locales ((1))
             WHERE es_principal AND propietario_type IS NULL AND deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('locales');
    }
};
