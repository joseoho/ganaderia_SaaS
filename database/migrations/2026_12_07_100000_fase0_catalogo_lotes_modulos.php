<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 0: ordenar el catálogo del animal, lotes, identificadores y módulos por finca.
 *
 * Cambios:
 *  1. `animales.especie` (bovino, bufalino, aves...), separada de la categoría.
 *  2. `animales.categoria` pasa a ser la categoría productiva (madre, maute...),
 *     y se añade `proposito` (leche, carne, doble propósito).
 *  3. Se elimina `tipo`, que mezclaba las tres cosas.
 *  4. Identificadores: `hierro` y `numero_arete`. El chip no se usa: el
 *     identificador es el QR del arete.
 *  5. Fechas de compra y de salida.
 *  6. `lotes` de animales (vacas de ordeño, escotero, vaquera, levante...).
 *  7. `produccion_carne.tipo_pesaje` (nacimiento, destete, mensual, venta).
 *  8. `inquilinos.modulos`: interruptor para ocultar módulos opcionales.
 *
 * Los datos actuales son de prueba, pero la migración los conserva: la especie
 * sale de la vieja `categoria`, y de la vieja `tipo` se reparte lo que era
 * categoría (Madre, Padre, Maute) y lo que era propósito (leche, carne).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquilino_id')->constrained('inquilinos')->cascadeOnDelete();
            $table->string('nombre', 80);
            $table->string('tipo', 30)->default('otro');
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            $table->unique(['inquilino_id', 'nombre']);
        });

        Schema::table('animales', function (Blueprint $table) {
            $table->string('especie', 20)->default('bovino')->after('codigo_interno');
            $table->string('proposito', 20)->nullable()->after('categoria');
            $table->string('hierro', 60)->nullable()->after('raza');
            $table->string('numero_arete', 60)->nullable()->after('hierro');
            $table->date('fecha_compra')->nullable();
            $table->date('fecha_salida')->nullable();
            $table->foreignId('lote_id')->nullable()->after('inquilino_id')->constrained('lotes')->nullOnDelete();
        });

        // --- Traslado de datos: de las columnas viejas a las nuevas -----------
        $especies = ['bovino', 'bufalino', 'ovino', 'caprino', 'porcino', 'equino', 'aves', 'otro'];
        $categorias = ['madre', 'padre', 'maute', 'novillo', 'ternero', 'vaca_ordeno', 'escotero', 'descarte', 'otro'];
        $propositos = ['leche', 'carne', 'doble_proposito', 'doble proposito', 'trabajo'];

        foreach (DB::table('animales')->select('id', 'categoria', 'tipo')->get() as $animal) {
            $categoriaVieja = mb_strtolower(trim((string) $animal->categoria));
            $tipoViejo = mb_strtolower(trim((string) $animal->tipo));

            $especie = in_array($categoriaVieja, $especies, true) ? $categoriaVieja : 'bovino';

            // En la plantilla, `tipo` traía el propósito (leche, carne); en los
            // datos de ejemplo traía la categoría (Madre, Padre, Maute).
            $categoria = in_array($tipoViejo, $categorias, true) ? $tipoViejo : 'otro';
            $proposito = in_array($tipoViejo, $propositos, true)
                ? ($tipoViejo === 'doble proposito' ? 'doble_proposito' : $tipoViejo)
                : null;

            if ($proposito === null && in_array($categoriaVieja, ['bovino', 'bufalino'], true)) {
                $proposito = 'doble_proposito';
            }

            DB::table('animales')->where('id', $animal->id)->update([
                'especie' => $especie,
                'categoria' => $categoria,
                'proposito' => $proposito,
            ]);
        }

        Schema::table('animales', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });

        Schema::table('produccion_carne', function (Blueprint $table) {
            $table->string('tipo_pesaje', 20)->default('mensual')->after('fecha');
        });

        Schema::table('inquilinos', function (Blueprint $table) {
            // { "genealogia": true, "aves": false, ... }
            $table->json('modulos')->nullable()->after('es_demo');
        });
    }

    public function down(): void
    {
        Schema::table('inquilinos', function (Blueprint $table) {
            $table->dropColumn('modulos');
        });

        Schema::table('produccion_carne', function (Blueprint $table) {
            $table->dropColumn('tipo_pesaje');
        });

        Schema::table('animales', function (Blueprint $table) {
            $table->string('tipo', 50)->nullable();
            $table->dropConstrainedForeignId('lote_id');
            $table->dropColumn(['especie', 'proposito', 'hierro', 'numero_arete', 'fecha_compra', 'fecha_salida']);
        });

        Schema::dropIfExists('lotes');
    }
};
