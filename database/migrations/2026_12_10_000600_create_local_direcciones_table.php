<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_direcciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_id')->constrained('locales')->cascadeOnDelete();
            $table->foreignId('pais_id')->constrained('paises')->restrictOnDelete();
            $table->foreignId('provincia_id')->constrained('provincias')->restrictOnDelete();
            $table->foreignId('ciudad_id')->constrained('ciudades')->restrictOnDelete();
            $table->string('sector', 150)->nullable();
            $table->string('calle_principal', 150);
            $table->string('numero', 20)->nullable();
            $table->string('calle_secundaria', 150)->nullable();
            $table->timestamps();

            $table->index('local_id');
            $table->index('ciudad_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_direcciones');
    }
};
