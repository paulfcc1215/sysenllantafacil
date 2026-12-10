<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_id')->constrained('locales')->cascadeOnDelete();
            $table->unsignedSmallInteger('dia'); // 1 = lunes ... 7 = domingo
            $table->time('hora_apertura');
            $table->time('hora_cierre');
            $table->timestamps();

            $table->index(['local_id', 'dia']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_horarios');
    }
};
