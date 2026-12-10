<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_contactos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_id')->constrained('locales')->cascadeOnDelete();
            $table->string('tipo', 20); // telefono | correo | whatsapp
            $table->string('valor', 150);
            $table->string('responsable', 150)->nullable();
            $table->timestamps();

            $table->index(['local_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_contactos');
    }
};
