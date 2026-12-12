<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4: multimoneda.
 *
 * El negocio lleva los precios en dólares pero cobra y paga en bolívares y, a
 * veces, en pesos colombianos. Cada movimiento guarda **moneda, tasa y monto en
 * USD**, para que los informes sumen peras con peras aunque la tasa cambie.
 *
 * La tasa se guarda por fecha y moneda (`unidades por 1 USD`): así un movimiento
 * de ayer se valoriza con la tasa de ayer, no con la de hoy.
 *
 * Es idempotente: si una corrida anterior dejó columnas a medias, las completa.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $tablas = ['compras', 'ventas', 'gastos', 'entregas_leche'];

    public function up(): void
    {
        if (! Schema::hasTable('tasas_cambio')) {
            Schema::create('tasas_cambio', function (Blueprint $table) {
                $table->id();
                $table->string('moneda', 3);            // VES, COP
                $table->date('fecha');
                $table->decimal('valor', 14, 4);        // unidades de esa moneda por 1 USD
                $table->string('fuente', 40)->default('manual'); // bcv | manual
                $table->timestamps();

                $table->unique(['moneda', 'fecha']);
            });
        }

        foreach ($this->tablas as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                if (! Schema::hasColumn($tabla, 'moneda')) {
                    $table->string('moneda', 3)->default('USD');
                }

                if (! Schema::hasColumn($tabla, 'tasa')) {
                    $table->decimal('tasa', 14, 4)->nullable();
                }

                if (! Schema::hasColumn($tabla, 'monto_usd')) {
                    $table->decimal('monto_usd', 14, 2)->nullable();
                }
            });
        }

        // Lo que ya existe estaba en dólares (era la moneda con la que se cargó).
        foreach (['compras' => 'monto_total', 'ventas' => 'monto_total', 'gastos' => 'monto', 'entregas_leche' => 'monto_total'] as $tabla => $columna) {
            DB::table($tabla)->whereNull('monto_usd')->update([
                'moneda' => 'USD',
                'tasa' => 1,
                'monto_usd' => DB::raw($columna),
            ]);
        }
    }

    public function down(): void
    {
        foreach ($this->tablas as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                foreach (['moneda', 'tasa', 'monto_usd'] as $columna) {
                    if (Schema::hasColumn($tabla, $columna)) {
                        $table->dropColumn($columna);
                    }
                }
            });
        }

        Schema::dropIfExists('tasas_cambio');
    }
};
