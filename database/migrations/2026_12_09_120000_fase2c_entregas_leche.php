<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2C: arrime de leche, la entrega a la empresa que compra.
 *
 * Cada entrega tiene litros, empresa, precio por litro y si ya la pagaron. De
 * aquí sale lo que el dueño necesita saber de verdad: cuánto le deben.
 *
 * Cuando una entrega se marca como pagada se crea su venta (una sola vez, con
 * `venta_id`) para que el ingreso aparezca en los informes de dinero.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas_leche', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('cliente', 120);              // la empresa que compra
            $table->decimal('litros', 10, 2);
            $table->decimal('precio_litro', 12, 4);
            $table->string('moneda', 3)->default('USD');
            $table->decimal('monto_total', 12, 2);
            $table->string('estado', 20)->default('pendiente'); // pendiente | pagado
            $table->date('fecha_pago')->nullable();
            $table->string('referencia', 120)->nullable();
            $table->string('notas', 255)->nullable();
            $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();
            $table->timestamps();

            $table->index(['inquilino_id', 'fecha']);
            $table->index(['inquilino_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregas_leche');
    }
};
