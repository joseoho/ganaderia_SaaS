<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5: libro único de ingresos y egresos.
 *
 * Compras, ventas, gastos y el arrime ya existen como pantallas; este libro las
 * ve juntas para responder «¿cuánto entró y cuánto salió este mes?» sin abrir
 * tres informes. Cada fila guarda de dónde viene (`origen` + `origen_id`) para
 * no duplicarse y para poder rastrearla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->string('tipo', 10);                 // ingreso | egreso
            $table->string('categoria', 60);
            $table->string('contraparte', 120)->nullable(); // proveedor, cliente...
            $table->string('descripcion', 255)->nullable();
            $table->date('fecha');
            $table->string('moneda', 3)->default('USD');
            $table->decimal('tasa', 14, 4)->nullable();
            $table->decimal('monto', 14, 2);
            $table->decimal('monto_usd', 14, 2)->nullable();
            $table->string('origen', 20)->default('manual'); // compra | venta | gasto | arrime | manual
            $table->unsignedBigInteger('origen_id')->nullable();
            $table->timestamps();

            $table->index(['inquilino_id', 'fecha']);
            $table->index(['inquilino_id', 'tipo']);
            // Un movimiento por registro de origen: sincronizar no duplica.
            $table->unique(['origen', 'origen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
