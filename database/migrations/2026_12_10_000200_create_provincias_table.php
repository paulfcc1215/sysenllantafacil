<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provincias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pais_id')->constrained('paises')->restrictOnDelete();
            $table->string('nombre', 100);
            // Región a la que pertenece la provincia (Costa, Sierra, Oriente, Insular).
            $table->string('region', 30)->nullable();
            $table->timestamps();

            $table->unique(['pais_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provincias');
    }
};
