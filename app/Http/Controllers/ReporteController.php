<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\AnimalPotrero;
use App\Models\Compra;
use App\Models\EntregaLeche;
use App\Models\Gastos;
use App\Models\Genealogia;
use App\Models\InventarioInsumo;
use App\Models\Movilizacion;
use App\Models\Potrero;
use App\Models\ProduccionCarne;
use App\Models\ProduccionLeche;
use App\Models\ProduccionTanque;
use App\Models\RegistroVacuna;
use App\Models\Reproduccion;
use App\Models\Tratamiento;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    public function index(Request $request)
    {
        $inquilino = Auth::user()->inquilino_id;
        $desde = $request->desde;
        $hasta = $request->hasta;

        $total_animales = Animal::where('inquilino_id', $inquilino)->count();
        $machos = Animal::where('inquilino_id', $inquilino)->where('sexo', 'M')->count();
        $hembras = Animal::where('inquilino_id', $inquilino)->where('sexo', 'H')->count();
        $madres = Animal::where('inquilino_id', $inquilino)->where('categoria', 'madre')->count();
        $padres = Animal::where('inquilino_id', $inquilino)->where('categoria', 'padre')->count();
        $mautes = Animal::where('inquilino_id', $inquilino)->where('categoria', 'maute')->count();

        $produccion_leche_total = ProduccionLeche::where('inquilino_id', $inquilino)
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->sum('litros');

        $produccion_carne_total = ProduccionCarne::where('inquilino_id', $inquilino)
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->sum('ganancia_diaria');

        $compras = Compra::where('inquilino_id', $inquilino)->count();
        $ventas = Venta::where('inquilino_id', $inquilino)->count();

        $total_gastos_operativos = Gastos::where('inquilino_id', $inquilino)
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->sum('monto');

        $movilizaciones = Movilizacion::where('inquilino_id', $inquilino)->count();
        $reproducciones = Reproduccion::where('inquilino_id', $inquilino)->count();
        $inventario_insumos = InventarioInsumo::where('inquilino_id', $inquilino)->get();

        $tratamientos_activos = Tratamiento::where('inquilino_id', $inquilino)
            ->where(function ($q) {
                $q->whereNull('fecha_fin')
                    ->orWhere('fecha_fin', '>=', now()->toDateString());
            })
            ->with('animal')
            ->get();

        $tratamientos_historico = Tratamiento::where('inquilino_id', $inquilino)
            ->with('animal')
            ->get();

        $vacunas = RegistroVacuna::where('inquilino_id', $inquilino)
            ->with('animal')
            ->get();

        $genealogia = Genealogia::where('inquilino_id', $inquilino)->get();

        return view('reportes.general', compact(
            'total_animales', 'machos', 'hembras', 'madres', 'padres', 'mautes',
            'produccion_leche_total', 'produccion_carne_total',
            'compras', 'ventas', 'total_gastos_operativos',
            'movilizaciones', 'reproducciones', 'inventario_insumos',
            'tratamientos_activos', 'tratamientos_historico', 'vacunas', 'genealogia',
            'desde', 'hasta'
        ));
    }

    public function porAnimal(Request $request)
    {
        $request->validate(['animal_id' => 'required']);

        $animal = Animal::where('id', $request->animal_id)
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->firstOrFail();

        $produccion_leche = ProduccionLeche::where('animal_id', $animal->id)->get();
        $produccion_carne = ProduccionCarne::where('animal_id', $animal->id)->get();
        $tratamientos = Tratamiento::where('animal_id', $animal->id)->get();
        $vacunas = RegistroVacuna::where('animal_id', $animal->id)->get();
        $reproduccion = Reproduccion::where('animal_id', $animal->id)->get();
        $genealogia = Genealogia::where('animal_id', $animal->id)->first();

        return view('reportes.poranimal', compact(
            'animal', 'produccion_leche', 'produccion_carne',
            'tratamientos', 'vacunas', 'reproduccion', 'genealogia'
        ));
    }

    public function porFechas(Request $request)
    {
        // Similar a index con filtros obligatorios
        return $this->index($request);
    }

    public function seleccionarAnimal()
    {
        $animales = Animal::where('inquilino_id', Auth::user()->inquilino_id)->get();

        return view('reportes.seleccionaranimal', compact('animales'));
    }

    public function reportePotreros()
    {
        return view('reportes.potreros.form');
    }

    public function reporteCompras()
    {
        return view('reportes.compras.form');
    }

    public function reporteVentas()
    {
        return view('reportes.ventas.form');
    }

    public function reporteCarne()
    {
        return view('reportes.carne.form');
    }

    public function reporteLeche()
    {
        return view('reportes.leche.form');
    }

    public function generarPotreros(Request $request)
    {
        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date',
        ]);

        $registros = AnimalPotrero::with('animal', 'potrero')
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->whereBetween('fecha_entrada', [$request->desde, $request->hasta])
            ->get();

        $totalAnimales = $registros->count();
        $totalPotreros = $registros->groupBy('potrero_id')->count();

        return view('reportes.potreros.reporte', compact('registros', 'totalAnimales', 'totalPotreros'));
    }

    public function generarCompras(Request $request)
    {
        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date',
        ]);

        // Las compras a proveedores viven en `compras`, no en `gastos`. Esta
        // consulta leia Gastos, asi que el "reporte de compras" mostraba la
        // nomina y el mantenimiento, con una columna "Categoria" que una compra
        // no tiene.
        $compras = Compra::where('inquilino_id', Auth::user()->inquilino_id)
            ->whereBetween('fecha', [$request->desde, $request->hasta])
            ->orderBy('fecha')
            ->get();

        $totalCompras = $compras->count();
        $montoTotal = $compras->sum('monto_total');

        return view('reportes.compras.reporte', compact('compras', 'totalCompras', 'montoTotal'));
    }

    public function generarVentas(Request $request)
    {
        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date',
        ]);

        $ventas = Venta::where('inquilino_id', Auth::user()->inquilino_id)
            ->whereBetween('fecha', [$request->desde, $request->hasta])
            ->get();

        $totalVentas = $ventas->count();
        $montoTotal = $ventas->sum('monto_total');

        return view('reportes.ventas.reporte', compact('ventas', 'totalVentas', 'montoTotal'));
    }

    public function generarCarne(Request $request)
    {
        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date',
        ]);

        $carne = ProduccionCarne::with('animal')
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->whereBetween('fecha', [$request->desde, $request->hasta])
            ->get();

        $totalRegistros = $carne->count();
        $totalGanado = $carne->sum('ganancia_diaria');
        $promedioGanancia = $totalRegistros > 0 ? $totalGanado / $totalRegistros : 0;

        return view('reportes.carne.reporte', compact('carne', 'totalRegistros', 'totalGanado', 'promedioGanancia'));
    }

    public function generarLeche(Request $request)
    {
        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date',
        ]);

        $leche = ProduccionLeche::with('animal')
            ->where('inquilino_id', Auth::user()->inquilino_id)
            ->whereBetween('fecha', [$request->desde, $request->hasta])
            ->get();

        $totalRegistros = $leche->count();
        $totalLitros = $leche->sum('litros');
        $promedioLitros = $totalRegistros > 0 ? $totalLitros / $totalRegistros : 0;

        return view('reportes.leche.reporte', compact('leche', 'totalRegistros', 'totalLitros', 'promedioLitros'));
    }

    public function reporteFinanciero()
    {
        $inquilino = Auth::user()->inquilino_id;
        $anioActual = now()->year;

        $totalCompras = Compra::where('inquilino_id', $inquilino)->sum('monto_total');
        $totalVentas = Venta::where('inquilino_id', $inquilino)->sum('monto_total');
        $totalGastos = Gastos::where('inquilino_id', $inquilino)->sum('monto');
        $balance = $totalVentas - ($totalCompras + $totalGastos);

        $ventasMes = Venta::where('inquilino_id', $inquilino)
            ->whereYear('fecha', $anioActual)
            ->select(DB::raw('MONTH(fecha) as mes'), DB::raw('SUM(monto_total) as total'))
            ->groupBy('mes')->pluck('total', 'mes')->all();

        $comprasMes = Compra::where('inquilino_id', $inquilino)
            ->whereYear('fecha', $anioActual)
            ->select(DB::raw('MONTH(fecha) as mes'), DB::raw('SUM(monto_total) as total'))
            ->groupBy('mes')->pluck('total', 'mes')->all();

        $gastosOpMes = Gastos::where('inquilino_id', $inquilino)
            ->whereYear('fecha', $anioActual)
            ->select(DB::raw('MONTH(fecha) as mes'), DB::raw('SUM(monto) as total'))
            ->groupBy('mes')->pluck('total', 'mes')->all();

        $labels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $dataVentas = [];
        $dataGastos = [];

        for ($i = 1; $i <= 12; $i++) {
            $dataVentas[] = $ventasMes[$i] ?? 0;
            $dataGastos[] = ($comprasMes[$i] ?? 0) + ($gastosOpMes[$i] ?? 0);
        }

        return view('reportes.financiero', compact(
            'totalCompras', 'totalVentas', 'totalGastos', 'balance',
            'labels', 'dataVentas', 'dataGastos'
        ));
    }

    public function dashboard()
    {
        $inquilino = Auth::user()->inquilino_id;

        $totalCompras = Compra::where('inquilino_id', $inquilino)->count();
        $totalVentas = Venta::where('inquilino_id', $inquilino)->count();
        $totalCarne = ProduccionCarne::where('inquilino_id', $inquilino)->sum('ganancia_diaria');
        $totalLeche = ProduccionLeche::where('inquilino_id', $inquilino)->sum('litros');
        // Leche del mes medida en el tanque y lo que falta por cobrar del arrime.
        $litrosTanqueMes = (float) ProduccionTanque::query()
            ->whereBetween('fecha', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('litros');

        $entregadosMes = (float) EntregaLeche::query()
            ->whereBetween('fecha', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('litros');

        $pendienteCobro = (float) EntregaLeche::query()
            ->where('estado', EntregaLeche::PENDIENTE)
            ->sum('monto_total');

        $totalPotreros = Potrero::where('inquilino_id', $inquilino)->count();
        $totalAnimales = Animal::where('inquilino_id', $inquilino)->count();

        $produccionTotal = Animal::where('inquilino_id', $inquilino)
            ->with([
                'produccionCarne' => function ($q) {
                    $q->select('animal_id', DB::raw('SUM(ganancia_diaria) as total_carne'))
                        ->groupBy('animal_id');
                },
                'produccionLeche' => function ($q) {
                    $q->select('animal_id', DB::raw('SUM(litros) as total_leche'))
                        ->groupBy('animal_id');
                },
            ])
            ->get()
            ->map(function ($animal) {
                return [
                    'codigo' => $animal->codigo_interno,
                    'total_carne' => $animal->produccionCarne->first()->total_carne ?? 0,
                    'total_leche' => $animal->produccionLeche->first()->total_leche ?? 0,
                    'total_general' => ($animal->produccionCarne->first()->total_carne ?? 0) +
                                       ($animal->produccionLeche->first()->total_leche ?? 0),
                ];
            })
            ->sortByDesc('total_general')
            ->take(10);

        return view('reportes.dashboard', compact(
            'totalCompras', 'totalVentas', 'totalCarne', 'totalLeche',
            'totalPotreros', 'produccionTotal', 'totalAnimales',
            'litrosTanqueMes', 'entregadosMes', 'pendienteCobro'
        ));
    }
}
