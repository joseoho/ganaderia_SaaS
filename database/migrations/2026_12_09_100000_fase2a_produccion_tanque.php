<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2A: la leche se mide por tanque, una fila por turno.
 *
 * La tabla `produccion_leche` (por animal, diaria) no encajaba con la finca: en
 * el campo se mide el tanque a diario y se pesa por vaca solo 2-4 veces al mes.
 * Esa tabla se queda para el control lechero (fase 2B); esta guarda el dato
 * real de todos los días.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produccion_tanque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('turno', 10)->default('manana'); // manana | tarde | unico
            $table->decimal('litros', 10, 2);
            $table->unsignedInteger('vacas_ordenadas')->nullable();
            // Leche que no se vende: terneros, queso, autoconsumo, merma.
            $table->decimal('litros_autoconsumo', 10, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Un solo registro por turno y día: si se vuelve a guardar, se
            // corrige el mismo (no se duplica el ordeño).
            $table->unique(['inquilino_id', 'fecha', 'turno']);
            $table->index(['inquilino_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produccion_tanque');
    }
};
