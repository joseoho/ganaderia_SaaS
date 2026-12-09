<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2B: el registro por vaca pasa a ser el control lechero.
 *
 * La finca pesa por vaca 2-4 veces al mes (todas el mismo día, un ordeño
 * completo) para decidir descartes y ver quién baja. El resto de los días se
 * mide el tanque (fase 2A).
 *
 * `tipo_registro` distingue las filas del control de las que se hayan cargado a
 * mano antes, así los informes viejos siguen funcionando.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produccion_leche', function (Blueprint $table) {
            $table->string('tipo_registro', 20)->default('individual')->after('turno');
            $table->index(['inquilino_id', 'tipo_registro', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::table('produccion_leche', function (Blueprint $table) {
            $table->dropIndex(['inquilino_id', 'tipo_registro', 'fecha']);
            $table->dropColumn('tipo_registro');
        });
    }
};
