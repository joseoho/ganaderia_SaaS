<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La ganancia diaria necesita tres decimales.
 *
 * Con dos, una ganancia real de 0,004 kg/día se guardaba como 0,00 y el animal
 * parecía no ganar nada. El peso sigue con dos decimales (gramos no hacen falta).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produccion_carne', function (Blueprint $table) {
            $table->decimal('ganancia_diaria', 7, 3)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('produccion_carne', function (Blueprint $table) {
            $table->decimal('ganancia_diaria', 6, 2)->nullable()->change();
        });
    }
};
