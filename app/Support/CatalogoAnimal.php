<?php

namespace App\Support;

/**
 * Catálogo del animal: una sola lista para formularios, validaciones e importación.
 *
 * La sugerencia del agrónomo destapó una confusión de fondo: `categoria` guardaba
 * la ESPECIE (bovino, ovino) y `tipo` el ROL (Madre, Padre, Maute), y la
 * plantilla metía «leche/carne» en `tipo`. Son tres cosas distintas:
 *
 *  - especie:   qué animal es (bovino, bufalino, aves...).
 *  - categoria: qué papel juega en el hato (madre, maute, escotero...).
 *  - proposito: para qué se explota (leche, carne, doble propósito).
 */
final class CatalogoAnimal
{
    /** @var array<string, string> */
    public const ESPECIES = [
        'bovino' => 'Bovino',
        'bufalino' => 'Bufalino',
        'ovino' => 'Ovino',
        'caprino' => 'Caprino',
        'porcino' => 'Porcino',
        'equino' => 'Equino',
        'aves' => 'Aves',
        'otro' => 'Otro',
    ];

    /** @var array<string, string> */
    public const CATEGORIAS = [
        'madre' => 'Madre',
        'padre' => 'Padre',
        'maute' => 'Maute',
        'novillo' => 'Novillo',
        'ternero' => 'Ternero',
        'vaca_ordeno' => 'Vaca de ordeño',
        'escotero' => 'Escotero (preñada, sin ordeño)',
        'descarte' => 'Descarte para engorde',
        'otro' => 'Otro',
    ];

    /** @var array<string, string> */
    public const PROPOSITOS = [
        'leche' => 'Leche',
        'carne' => 'Carne',
        'doble_proposito' => 'Doble propósito',
        'trabajo' => 'Trabajo',
    ];

    /** @var array<string, string> */
    public const ESTADOS = [
        'activo' => 'Activo',
        'vendido' => 'Vendido',
        'muerto' => 'Muerto',
        'en_pastoreo' => 'En pastoreo (a partir pasto)',
    ];

    /** @var array<string, string> */
    public const TIPOS_PESAJE = [
        'nacimiento' => 'Al nacer',
        'destete' => 'Al destete',
        'mensual' => 'Control mensual',
        'venta' => 'A la venta',
    ];

    /** @var array<string, string> */
    public const TIPOS_LOTE = [
        'ordeno' => 'Vacas de ordeño',
        'escotero' => 'Escoteras (preñadas)',
        'vaquera' => 'Becerrros en vaquera',
        'levante' => 'Levante / destetados',
        'descarte' => 'Descarte para engorde',
        'engorde' => 'Engorde',
        'otro' => 'Otro',
    ];

    /**
     * Traduce un valor viejo (o escrito a mano) a una clave del catálogo.
     *
     * @param  array<string, string>  $catalogo
     */
    public static function normalizar(?string $valor, array $catalogo, string $porDefecto): string
    {
        $texto = mb_strtolower(trim((string) $valor));

        if ($texto === '') {
            return $porDefecto;
        }

        // Coincidencia por clave o por etiqueta ("Vaca de ordeño" -> vaca_ordeno).
        foreach ($catalogo as $clave => $etiqueta) {
            if ($texto === $clave || $texto === mb_strtolower($etiqueta)) {
                return $clave;
            }
        }

        // Algunas variantes que aparecen escritas a mano en las plantillas.
        $alias = [
            'doble proposito' => 'doble_proposito',
            'doble-propósito' => 'doble_proposito',
            'vaca de ordeno' => 'vaca_ordeno',
            'vaca ordeño' => 'vaca_ordeno',
            'escotera' => 'escotero',
            'bucerro' => 'ternero',
            'becerro' => 'ternero',
            'ceba' => 'engorde',
        ];

        if (isset($alias[$texto])) {
            return $alias[$texto];
        }

        return $porDefecto;
    }

    /** @return array<int, string> */
    public static function claves(array $catalogo): array
    {
        return array_keys($catalogo);
    }
}
