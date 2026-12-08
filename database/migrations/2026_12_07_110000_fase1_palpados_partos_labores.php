<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1: lo que el agrónomo usa a diario.
 *
 *  - Palpado: su control reproductivo real (cada 2-3 meses), con fecha probable
 *    de parto calculada.
 *  - Partos: fecha, cría, sexo, peso al nacer y destete.
 *  - Labores de potrero: fumigación, arreglo, fertilización, siembra.
 *  - Síntomas y diagnóstico en los tratamientos (historial clínico del animal).
 *  - Cantidad, unidad y precio unitario en las ventas (precio por litro o kilo).
 *
 * No toca leche ni arrime: eso espera la respuesta de cómo se mide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('palpados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animales')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('resultado', 20);            // prenada | vacia
            $table->unsignedTinyInteger('meses_prenez')->nullable();
            // Se calcula al guardar: fecha + lo que falta de gestación (283 días).
            $table->date('fecha_probable_parto')->nullable();
            $table->string('veterinario', 80)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['inquilino_id', 'fecha']);
        });

        Schema::create('partos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animales')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('cria_codigo', 100)->nullable();
            $table->char('cria_sexo', 1)->nullable();
            $table->decimal('peso_nacimiento', 8, 2)->nullable();
            $table->date('fecha_destete')->nullable();
            $table->decimal('peso_destete', 8, 2)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['inquilino_id', 'fecha']);
        });

        Schema::create('labores_potrero', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->foreignId('potrero_id')->constrained('potreros')->cascadeOnDelete();
            $table->string('tipo', 30);                 // fumigacion | arreglo | fertilizacion | siembra
            $table->date('fecha');
            $table->string('insumo', 120)->nullable();
            $table->decimal('costo', 12, 2)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['inquilino_id', 'fecha']);
        });

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->string('sintomas', 255)->nullable()->after('motivo');
            $table->string('diagnostico', 255)->nullable()->after('sintomas');
            $table->decimal('temperatura', 4, 1)->nullable()->after('dosis');
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('cantidad', 12, 2)->nullable()->after('descripcion');
            $table->string('unidad', 20)->nullable()->after('cantidad');
            $table->decimal('precio_unitario', 12, 2)->nullable()->after('unidad');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn(['cantidad', 'unidad', 'precio_unitario']);
        });

        Schema::table('tratamientos', function (Blueprint $table) {
            $table->dropColumn(['sintomas', 'diagnostico', 'temperatura']);
        });

        Schema::dropIfExists('labores_potrero');
        Schema::dropIfExists('partos');
        Schema::dropIfExists('palpados');
    }
};
