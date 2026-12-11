<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3: ganado por negocio («a partir pasto»).
 *
 * El dueño entrega animales a un tercero que los ceba. Al cerrar el negocio se
 * compara el peso de entrega con el de salida, se valoriza la ganancia y se
 * reparte. El animal sale de la finca pero no se vende: queda «en pastoreo».
 *
 * Dos formas de repartir, que son las que se usan en el campo:
 *  - porcentaje: la ganancia valorizada se parte entre dueño y cuidador.
 *  - precio por kilo: el cuidador cobra un precio fijo por kilo ganado y el
 *    dueño se queda con el resto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pastoreos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->string('tercero', 120);              // quien ceba
            $table->string('telefono', 40)->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_cierre')->nullable();
            $table->string('modalidad', 20)->default('porcentaje'); // porcentaje | precio_kilo
            $table->decimal('porcentaje_dueno', 5, 2)->default(50);
            $table->decimal('precio_kilo_servicio', 12, 4)->nullable(); // solo precio_kilo
            $table->decimal('precio_kilo_cierre', 12, 4)->nullable();   // valor de venta al cerrar
            $table->string('estado', 20)->default('abierto');           // abierto | cerrado
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            $table->index(['inquilino_id', 'estado']);
        });

        Schema::create('pastoreo_animales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->foreignId('pastoreo_id')->constrained('pastoreos')->cascadeOnDelete();
            $table->foreignId('animal_id')->constrained('animales')->cascadeOnDelete();
            $table->decimal('peso_inicial', 8, 2);
            $table->decimal('valor_inicial', 12, 2)->nullable();
            $table->decimal('peso_final', 8, 2)->nullable();
            $table->date('fecha_salida')->nullable();
            $table->string('resultado', 20)->nullable(); // vuelve | vendido
            $table->timestamps();

            // Un animal no puede estar en dos negocios a la vez.
            $table->unique(['animal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pastoreo_animales');
        Schema::dropIfExists('pastoreos');
    }
};
