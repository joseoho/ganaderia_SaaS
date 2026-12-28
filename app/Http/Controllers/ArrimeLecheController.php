<?php

namespace App\Http\Controllers;

use App\Models\EntregaLeche;
use App\Models\ProduccionTanque;
use App\Models\Venta;
use App\Services\ResumenMonetario;
use App\Support\Moneda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Arrime de leche: lo que se entrega a la empresa que compra y si ya pagaron.
 *
 * Es lo que el dueño necesita saber: cuánto le deben, a qué precio salió el
 * litro y cuánto entró a la cuenta. El ingreso se reconoce al marcar la entrega
 * como pagada (una sola vez), y de ahí queda la venta en los informes de dinero.
 */
class ArrimeLecheController extends Controller
{
    public function index(): View
    {
        $inquilino = Auth::user()->inquilino_id;
        $desde = now()->startOfMonth()->toDateString();

        $pendientes = EntregaLeche::query()
            ->where('estado', EntregaLeche::PENDIENTE)
            ->get();

        $mes = EntregaLeche::query()
            ->whereDate('fecha', '>=', $desde)
            ->get();

        // Litros disponibles del tanque en el mes (producción menos autoconsumo),
        // para comparar contra lo entregado.
        $disponibles = (float) ProduccionTanque::query()
            ->whereDate('fecha', '>=', $desde)
            ->selectRaw('COALESCE(SUM(litros - litros_autoconsumo), 0) as total')
            ->value('total');

        $resumen = app(ResumenMonetario::class);

        return view('leche.arrime', [
            'totalesPendiente' => $resumen->de($pendientes),
            'totalesCobrado' => $resumen->de($mes->where('estado', EntregaLeche::PAGADO)->values()),
            'entregas' => EntregaLeche::query()->orderByDesc('fecha')->limit(60)->get(),
            'estados' => EntregaLeche::ESTADOS,
            'monedas' => EntregaLeche::MONEDAS,
            'clientes' => EntregaLeche::query()->distinct()->orderBy('cliente')->pluck('cliente'),
            'pendienteTotal' => $pendientes->sum(fn (EntregaLeche $e): float => (float) ($e->monto_usd ?? $e->monto_total)),
            'pendienteLitros' => $pendientes->sum(fn (EntregaLeche $e): float => (float) $e->litros),
            'litrosMes' => $mes->sum(fn (EntregaLeche $e): float => (float) $e->litros),
            'cobradoMes' => $mes->where('estado', EntregaLeche::PAGADO)->sum(fn (EntregaLeche $e): float => (float) ($e->monto_usd ?? $e->monto_total)),
            'precioPromedio' => $mes->sum(fn (EntregaLeche $e): float => (float) $e->litros) > 0
                ? $mes->sum(fn (EntregaLeche $e): float => (float) ($e->monto_usd ?? $e->monto_total))
                    / $mes->sum(fn (EntregaLeche $e): float => (float) $e->litros)
                : null,
            'disponiblesMes' => $disponibles,
            'soloVista' => $inquilino === null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'cliente' => ['required', 'string', 'max:120'],
            'litros' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'precio_litro' => ['required', 'numeric', 'min:0', 'max:100000'],
            'moneda' => ['required', Rule::in(array_keys(EntregaLeche::MONEDAS))],
            'estado' => ['required', Rule::in(array_keys(EntregaLeche::ESTADOS))],
            'fecha_pago' => ['nullable', 'date', 'before_or_equal:today', 'required_if:estado,pagado'],
            'referencia' => ['nullable', 'string', 'max:120'],
            'notas' => ['nullable', 'string', 'max:255'],
        ], [
            'fecha_pago.required_if' => 'Si ya está pagada, indica la fecha en que te pagaron.',
            'litros.min' => 'Los litros deben ser mayores que cero.',
        ]);

        $monto = round((float) $datos['litros'] * (float) $datos['precio_litro'], 2);

        DB::transaction(function () use ($datos, $monto): void {
            $entrega = EntregaLeche::create([
                'inquilino_id' => Auth::user()->inquilino_id,
                'fecha' => $datos['fecha'],
                'cliente' => $datos['cliente'],
                'litros' => $datos['litros'],
                'precio_litro' => $datos['precio_litro'],
                'monto_total' => $monto,
                ...Moneda::campos($monto, $datos['moneda'], $datos['fecha']),
                'estado' => $datos['estado'],
                'fecha_pago' => $datos['estado'] === EntregaLeche::PAGADO ? $datos['fecha_pago'] : null,
                'referencia' => $datos['referencia'] ?? null,
                'notas' => $datos['notas'] ?? null,
            ]);

            if ($entrega->estaPagada()) {
                $this->registrarVenta($entrega);
            }
        });

        return back()->with('success', 'Entrega registrada: '.number_format((float) $datos['litros'], 1, ',', '.').
            ' L por '.number_format($monto, 2, ',', '.').' '.$datos['moneda'].'.');
    }

    /** Marca la entrega como pagada y crea su venta (una sola vez). */
    public function cobrar(Request $request, EntregaLeche $entrega): RedirectResponse
    {
        abort_unless((int) $entrega->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        $datos = $request->validate([
            'fecha_pago' => ['required', 'date', 'before_or_equal:today'],
        ]);

        if ($entrega->estaPagada()) {
            return back()->with('warning', 'Esa entrega ya estaba marcada como pagada.');
        }

        DB::transaction(function () use ($entrega, $datos): void {
            $entrega->update([
                'estado' => EntregaLeche::PAGADO,
                'fecha_pago' => $datos['fecha_pago'],
            ]);

            $this->registrarVenta($entrega->fresh());
        });

        return back()->with('success', 'Entrega marcada como pagada y su venta quedó registrada.');
    }

    public function destroy(EntregaLeche $entrega): RedirectResponse
    {
        abort_unless((int) $entrega->inquilino_id === (int) Auth::user()->inquilino_id, 404);

        DB::transaction(function () use ($entrega): void {
            // Si ya había generado venta, se retira también: el ingreso no debe
            // quedar si la entrega desaparece.
            $entrega->venta?->delete();
            $entrega->delete();
        });

        return back()->with('success', 'Entrega eliminada.');
    }

    /** Crea la venta de la entrega si aún no existe. */
    private function registrarVenta(EntregaLeche $entrega): void
    {
        if ($entrega->venta_id !== null) {
            return;
        }

        $venta = Venta::create([
            'inquilino_id' => $entrega->inquilino_id,
            'fecha' => $entrega->fecha_pago?->toDateString() ?? $entrega->fecha->toDateString(),
            'cliente' => $entrega->cliente,
            'descripcion' => 'Arrime de leche del '.$entrega->fecha->format('d/m/Y')
                .' ('.number_format((float) $entrega->litros, 1, ',', '.').' L)',
            'cantidad' => $entrega->litros,
            'unidad' => 'litros',
            'precio_unitario' => $entrega->precio_litro,
            'monto_total' => $entrega->monto_total,
        ]);

        $entrega->update(['venta_id' => $venta->id]);
    }
}
