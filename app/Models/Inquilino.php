<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property bool $es_demo
 * @property array<string, bool>|null $modulos
 */
class Inquilino extends Model
{
    use Auditable;
    use HasFactory;

    protected $fillable = [
        'nombre',
        'plan_suscripcion',
        'fecha_registro',
        'es_demo',
        'modulos',
    ];

    /**
     * Una ganadería marcada como demo enseña un aviso en el panel y se puede
     * vaciar de un botón cuando el dueño cargue sus datos reales.
     */
    public function esDemo(): bool
    {
        return (bool) $this->es_demo;
    }

    protected function casts(): array
    {
        return [
            'fecha_registro' => 'date',
            'es_demo' => 'boolean',
            'modulos' => 'array',
        ];
    }

    // Relación: Un inquilino tiene muchos usuarios
    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasmany(User::class, 'inquilino_id'); // 👈 corregido
    }

    // Relación: Un inquilino tiene muchos animales
    /** @return HasMany<Animal, $this> */
    public function animales(): HasMany
    {
        return $this->hasmany(Animal::class, 'inquilino_id');
    }

    // Relación: Un inquilino tiene muchas compras
    /** @return HasMany<Compra, $this> */
    public function compras(): HasMany
    {
        return $this->hasmany(Compra::class, 'inquilino_id');
    }

    // Relación: Un inquilino tiene muchas ventas
    /** @return HasMany<Venta, $this> */
    public function ventas(): HasMany
    {
        return $this->hasmany(Venta::class, 'inquilino_id');
    }

    // Relación: Un inquilino tiene muchos insumos
    /** @return HasMany<InventarioInsumo, $this> */
    public function inventarioInsumos(): HasMany
    {
        return $this->hasmany(InventarioInsumo::class, 'inquilino_id');
    }

    // Relación: Un inquilino tiene muchos reportes
    /** @return HasMany<Reporte, $this> */
    public function reportes(): HasMany
    {
        return $this->hasmany(Reporte::class, 'inquilino_id');
    }

    // =============================
    //   SUSCRIPCIÓN Y PAGOS
    // =============================

    /** @return HasMany<Suscripcion, $this> */
    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class, 'inquilino_id');
    }

    /** @return HasMany<Pago, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'inquilino_id');
    }

    /** La suscripción que manda: la que termina más tarde. */
    public function suscripcionActual(): ?Suscripcion
    {
        return $this->suscripciones()->orderByDesc('fin')->first();
    }

    public function planActual(): ?Plan
    {
        return $this->suscripcionActual()?->plan;
    }

    /** Sin suscripción se considera vencida: ante la duda, no dar servicio. */
    public function tieneSuscripcionVigente(): bool
    {
        return $this->suscripcionActual()?->estaVigente() ?? false;
    }

    /**
     * Módulos opcionales que esta finca tiene encendidos.
     *
     * Se guardan como JSON en la finca para poder ocultar módulos que el cliente
     * no usa (genealogía, aves) sin desinstalarlos. Lo que no esté en la lista
     * se considera apagado salvo que esté en los valores por defecto.
     *
     * @var array<string, bool>
     */
    public const MODULOS_POR_DEFECTO = [
        'genealogia' => true,
        'aves' => false,
        'pastoreo' => false,
        'arrime' => false,
    ];

    /** @var array<string, string> */
    public const MODULOS_ETIQUETAS = [
        'genealogia' => 'Genealogía (solo fincas de genética)',
        'aves' => 'Aves (galpones y postura)',
        'pastoreo' => 'Ganado por negocio / a partir pasto',
        'arrime' => 'Arrime de leche',
    ];

    public function tieneModulo(string $clave): bool
    {
        $configurados = $this->modulos ?? [];

        if (array_key_exists($clave, $configurados)) {
            return (bool) $configurados[$clave];
        }

        return self::MODULOS_POR_DEFECTO[$clave] ?? false;
    }

    /** @param array<string, bool> $cambios */
    public function configurarModulos(array $cambios): void
    {
        $this->modulos = array_merge($this->modulos ?? [], $cambios);
        $this->save();
    }
}
