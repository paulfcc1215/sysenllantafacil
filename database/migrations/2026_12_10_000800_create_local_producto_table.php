<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo (opcional) de productos que provee cada local.
        Schema::create('local_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_id')->constrained('locales')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained(config('locales.producto_tabla'))->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['local_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_producto');
    }
};
