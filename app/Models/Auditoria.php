<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Bitacora de cambios: quien creo, cambio o borro cada registro importante.
 *
 * Se llena sola desde el trait Auditable que llevan los modelos de negocio.
 * No usa el filtro de ganaderia a proposito: el controlador filtra por
 * inquilino_id al consultar, y asi tambien se pueden guardar acciones hechas
 * desde la plataforma o desde la consola (usuario "Sistema").
 */
class Auditoria extends Model
{
    protected $table = 'auditorias';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * Cuando es true, los cambios no se registran (recalculos masivos y
     * procesos automaticos que tocan cientos de filas de una vez).
     */
    private static bool $silenciada = false;

    protected function casts(): array
    {
        return [
            'cambios' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Ejecuta un proceso sin dejar fila por cada cambio que haga.
     */
    public static function sinRegistrar(callable $callback): mixed
    {
        $anterior = self::$silenciada;
        self::$silenciada = true;

        try {
            return $callback();
        } finally {
            self::$silenciada = $anterior;
        }
    }

    public static function registrar(string $accion, Model $modelo, array $cambios = []): void
    {
        if (self::$silenciada) {
            return;
        }

        $autenticado = Auth::hasUser() ? Auth::user() : null;
        $usuario = $autenticado instanceof User ? $autenticado : null;

        $inquilinoId = $modelo instanceof Inquilino
            ? $modelo->getKey()
            : $modelo->getAttribute('inquilino_id');

        self::query()->create([
            'inquilino_id' => $inquilinoId ?? $usuario?->inquilino_id,
            'usuario_id' => $usuario?->getKey(),
            'usuario_nombre' => $usuario?->name,
            'accion' => $accion,
            'modelo' => class_basename($modelo),
            'modelo_id' => $modelo->getKey(),
            'descripcion' => self::describir($modelo),
            'cambios' => $cambios !== [] ? $cambios : null,
            'ip' => app()->bound('request') ? request()->ip() : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Datos con los que se creo (o borro) un registro, sin campos sensibles.
     *
     * @return array<string, mixed>
     */
    public static function datosDe(Model $modelo): array
    {
        $datos = [];

        foreach ($modelo->getAttributes() as $campo => $valor) {
            if (in_array($campo, ['created_at', 'updated_at', 'remember_token'], true)) {
                continue;
            }

            $datos[$campo] = $campo === 'password' ? '[oculta]' : self::valor($valor);
        }

        return $datos;
    }

    /**
     * Diferencias de una actualizacion: campo => antes / despues.
     *
     * @return array<string, array{antes: mixed, despues: mixed}>
     */
    public static function cambiosDe(Model $modelo): array
    {
        $cambios = [];

        foreach ($modelo->getChanges() as $campo => $nuevo) {
            if (in_array($campo, ['created_at', 'updated_at', 'remember_token'], true)) {
                continue;
            }

            if ($campo === 'password') {
                $cambios[$campo] = ['antes' => '[oculta]', 'despues' => '[cambiada]'];

                continue;
            }

            $cambios[$campo] = [
                'antes' => self::valor($modelo->getOriginal($campo)),
                'despues' => self::valor($nuevo),
            ];
        }

        return $cambios;
    }

    private static function describir(Model $modelo): ?string
    {
        foreach (['codigo_interno', 'nombre', 'cliente', 'proveedor', 'tercero', 'email', 'motivo', 'categoria', 'descripcion'] as $campo) {
            $valor = $modelo->getAttribute($campo);

            if ($valor !== null && $valor !== '' && is_scalar($valor)) {
                return Str::limit((string) $valor, 240);
            }
        }

        return null;
    }

    private static function valor(mixed $valor): mixed
    {
        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d H:i:s');
        }

        if (is_array($valor)) {
            return $valor;
        }

        if (is_object($valor)) {
            return method_exists($valor, '__toString') ? (string) $valor : null;
        }

        return $valor;
    }
}
