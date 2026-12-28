<?php

namespace App\Http\Controllers;

use App\Enums\Permiso;
use App\Exports\TablaExport;
use App\Models\Animal;
use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Movimiento;
use App\Models\ProduccionCarne;
use App\Models\ProduccionTanque;
use App\Models\Venta;
use App\Support\CatalogoAnimal;
use App\Support\Formato;
use App\Support\Moneda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exportación a Excel de las pantallas con tabla.
 *
 * Los informes se imprimen o se guardan como PDF desde el navegador; esto es
 * para el contador y para el dueño que pide «mándame el Excel».
 *
 * Los montos salen con su moneda, la tasa usada y el equivalente en dólares;
 * los que son dinero exigen el permiso `dinero.ver`.
 */
class ExportacionController extends Controller
{
    /** @var array<string, string> */
    private const NOMBRES = [
        'compras' => 'Compras',
        'ventas' => 'Ventas',
        'gastos' => 'Gastos',
        'movimientos' => 'Ingresos y egresos',
        'animales' => 'Animales',
        'leche-tanque' => 'Produccion de leche',
        'carne' => 'Pesajes de carne',
    ];

    /** Tipos que solo puede bajar quien ve dinero. */
    private const CON_DINERO = ['compras', 'ventas', 'gastos', 'movimientos'];

    public function descargar(Request $request, string $tipo): BinaryFileResponse
    {
        abort_unless(array_key_exists($tipo, self::NOMBRES), 404);

        if (in_array($tipo, self::CON_DINERO, true)) {
            abort_unless(Auth::user()?->puede(Permiso::DineroVer), 403);
        }

        [$encabezados, $filas] = match ($tipo) {
            'compras' => $this->compras($request),
            'ventas' => $this->ventas($request),
            'gastos' => $this->gastos($request),
            'movimientos' => $this->movimientos($request),
            'animales' => $this->animales(),
            'leche-tanque' => $this->lecheTanque($request),
            'carne' => $this->carne($request),
        };

        $archivo = self::NOMBRES[$tipo].' '.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new TablaExport($encabezados, $filas, self::NOMBRES[$tipo]), $archivo);
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function compras(Request $request): array
    {
        $compras = Compra::query()
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->get();

        return [
            ['Fecha', 'Proveedor', 'Descripción', 'Moneda', 'Monto', 'Tasa', 'USD'],
            $compras->map(fn (Compra $c): array => [
                Formato::fechaHumana($c->fecha),
                $c->proveedor,
                $c->descripcion,
                $c->moneda,
                (float) $c->monto_total,
                $c->tasa !== null ? (float) $c->tasa : null,
                $c->monto_usd !== null ? (float) $c->monto_usd : null,
            ])->all(),
        ];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function ventas(Request $request): array
    {
        $ventas = Venta::query()
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->get();

        return [
            ['Fecha', 'Cliente', 'Descripción', 'Cantidad', 'Unidad', 'Precio unitario', 'Moneda', 'Monto', 'Tasa', 'USD'],
            $ventas->map(fn (Venta $v): array => [
                Formato::fechaHumana($v->fecha),
                $v->cliente,
                $v->descripcion,
                $v->cantidad !== null ? (float) $v->cantidad : null,
                $v->unidad,
                $v->precio_unitario !== null ? (float) $v->precio_unitario : null,
                $v->moneda,
                (float) $v->monto_total,
                $v->tasa !== null ? (float) $v->tasa : null,
                $v->monto_usd !== null ? (float) $v->monto_usd : null,
            ])->all(),
        ];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function gastos(Request $request): array
    {
        $gastos = Gastos::query()
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->get();

        return [
            ['Fecha', 'Categoría', 'Descripción', 'Moneda', 'Monto', 'Tasa', 'USD'],
            $gastos->map(fn (Gastos $g): array => [
                Formato::fechaHumana($g->fecha),
                $g->categoria,
                $g->descripcion,
                $g->moneda,
                (float) $g->monto,
                $g->tasa !== null ? (float) $g->tasa : null,
                $g->monto_usd !== null ? (float) $g->monto_usd : null,
            ])->all(),
        ];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function movimientos(Request $request): array
    {
        $movimientos = Movimiento::query()
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->input('tipo')))
            ->when($request->filled('origen'), fn ($q) => $q->where('origen', $request->input('origen')))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->get();

        return [
            ['Fecha', 'Tipo', 'Categoría', 'Origen', 'Contraparte', 'Descripción', 'Moneda', 'Monto', 'Tasa', 'USD'],
            $movimientos->map(fn (Movimiento $m): array => [
                Formato::fechaHumana($m->fecha),
                $m->esIngreso() ? 'Ingreso' : 'Egreso',
                $m->categoria,
                Movimiento::ORIGENES[$m->origen] ?? $m->origen,
                $m->contraparte,
                $m->descripcion,
                $m->moneda,
                (float) $m->monto,
                $m->tasa !== null ? (float) $m->tasa : null,
                $m->monto_usd !== null ? (float) $m->monto_usd : null,
            ])->all(),
        ];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function animales(): array
    {
        $animales = Animal::query()->with('lote:id,nombre')->orderBy('codigo_interno')->get();

        return [
            ['Código', 'Especie', 'Categoría', 'Propósito', 'Raza', 'Sexo', 'Nacimiento', 'Peso actual (kg)', 'Estado', 'Lote', 'Hierro', 'Arete'],
            $animales->map(fn (Animal $a): array => [
                $a->codigo_interno,
                $a->especie,
                CatalogoAnimal::CATEGORIAS[$a->categoria] ?? $a->categoria,
                $a->proposito,
                $a->raza,
                $a->sexo,
                Formato::fechaHumana($a->fecha_nacimiento),
                $a->ultimoPeso(),
                $a->estado,
                $a->lote?->nombre,
                $a->hierro,
                $a->numero_arete,
            ])->all(),
        ];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function lecheTanque(Request $request): array
    {
        $registros = ProduccionTanque::query()
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->get();

        return [
            ['Fecha', 'Turno', 'Litros', 'Vacas', 'Litros por vaca', 'Autoconsumo', 'Para vender'],
            $registros->map(fn (ProduccionTanque $r): array => [
                Formato::fechaHumana($r->fecha),
                $r->etiquetaTurno(),
                (float) $r->litros,
                $r->vacas_ordenadas,
                $r->litrosPorVaca(),
                (float) $r->litros_autoconsumo,
                $r->litrosDisponibles(),
            ])->all(),
        ];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, mixed>>} */
    private function carne(Request $request): array
    {
        $pesajes = ProduccionCarne::query()
            ->with('animal:id,codigo_interno')
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')
            ->get();

        return [
            ['Fecha', 'Animal', 'Tipo', 'Peso (kg)', 'Peso anterior', 'Ganancia diaria'],
            $pesajes->map(fn (ProduccionCarne $p): array => [
                Formato::fechaHumana($p->fecha),
                $p->animal?->codigo_interno,
                CatalogoAnimal::TIPOS_PESAJE[$p->tipo_pesaje] ?? $p->tipo_pesaje,
                (float) $p->peso,
                $p->peso_anterior !== null ? (float) $p->peso_anterior : null,
                $p->ganancia_diaria !== null ? (float) $p->ganancia_diaria : null,
            ])->all(),
        ];
    }
}
