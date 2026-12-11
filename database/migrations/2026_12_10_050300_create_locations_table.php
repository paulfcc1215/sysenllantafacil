<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->nullableMorphs('locatable');   // customer | supplier; NULL = empresa propia
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
        });

        // Un solo local principal por propietario (los borrados no cuentan)
        DB::statement(
            'CREATE UNIQUE INDEX locations_one_main_per_owner
             ON locations (locatable_type, locatable_id)
             WHERE is_main AND locatable_type IS NOT NULL AND deleted_at IS NULL'
        );

        // Un solo local principal para la empresa propia (propietario NULL)
        DB::statement(
            'CREATE UNIQUE INDEX locations_one_main_own_company
             ON locations ((1))
             WHERE is_main AND locatable_type IS NULL AND deleted_at IS NULL'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
