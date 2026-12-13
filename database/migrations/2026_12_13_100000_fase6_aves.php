<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 6: aves (galpones, lotes y parte diario).
 *
 * Un lote de aves se maneja por grupo, no por ave: lo que se anota cada día es
 * del galpón (huevos, muertes, alimento y peso promedio). De ahí salen el
 * porcentaje de postura, la mortalidad y la conversión.
 *
 * Módulo opcional por finca: se enciende en Configuración (interruptor «aves»).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galpones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->string('nombre', 80);
            $table->unsignedInteger('capacidad')->nullable();
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            $table->unique(['inquilino_id', 'nombre']);
        });

        Schema::create('lotes_aves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->foreignId('galpon_id')->constrained('galpones')->cascadeOnDelete();
            $table->string('nombre', 80);                 // Lote 1, Postura A…
            $table->string('tipo', 20)->default('postura'); // postura | engorde
            $table->date('fecha_entrada');
            $table->unsignedInteger('cantidad_inicial');
            $table->date('fecha_salida')->nullable();
            $table->string('estado', 20)->default('activo'); // activo | cerrado
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            $table->unique(['inquilino_id', 'nombre']);
            $table->index(['inquilino_id', 'estado']);
        });

        Schema::create('registros_aves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->foreignId('lote_ave_id')->constrained('lotes_aves')->cascadeOnDelete();
            $table->date('fecha');
            $table->unsignedInteger('huevos')->default(0);          // postura
            $table->unsignedInteger('mortalidad')->default(0);
            $table->decimal('alimento_kg', 10, 2)->default(0);
            $table->decimal('peso_promedio', 8, 3)->nullable();     // engorde
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();

            // Un parte por lote y día: si se vuelve a guardar, se corrige.
            $table->unique(['lote_ave_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_aves');
        Schema::dropIfExists('lotes_aves');
        Schema::dropIfExists('galpones');
    }
};
