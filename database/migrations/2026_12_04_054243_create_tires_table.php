<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('sku', 40)->unique();
            $table->string('model');                       // línea o modelo comercial
            $table->unsignedSmallInteger('width');         // 205
            $table->unsignedSmallInteger('aspect_ratio');  // 55
            $table->unsignedSmallInteger('rim_diameter');  // 16
            $table->string('construction', 2)->default('R'); // R radial
            $table->string('load_index', 5)->nullable();   // 91
            $table->string('speed_rating', 3)->nullable(); // V
            $table->string('type', 20)->default('car');    // car | suv | light_truck | truck | motorcycle
            $table->boolean('tubeless')->default(true);
            $table->decimal('price', 10, 2);
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['width', 'aspect_ratio', 'rim_diameter']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tires');
    }
};
