<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Compra;
use App\Models\Gastos;
use App\Models\Inquilino;
use App\Models\ProduccionCarne;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mejoras del tablero de reportes y los reportes mensuales:
 *   - el tablero es un indice de informes (sin totales viejos mezclados);
 *   - los reportes sin fechas usan el mes en curso;
 *   - el reporte general informa kilos ganados, no la suma de ganancias diarias.
 */
class ReportesMensualesTest extends TestCase
{
    use RefreshDatabase;

    private Inquilino $inquilino;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inquilino = Inquilino::factory()->create();
        $this->admin = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_el_tablero_de_reportes_es_un_indice_de_informes(): void
    {
        $html = $this->actingAs($this->admin)->get('/dashboard-reportes')->assertOk()->getContent();

        foreach ([
            route('reportes.leche_tanque'), route('reportes.leche'), route('reportes.carne'),
            route('reportes.potreros'), route('reportes.compras'), route('reportes.ventas'),
            route('reportes.financiero'), route('reporte.general'), route('reporte.general.animal.select'),
        ] as $enlace) {
            $this->assertStringContainsString($enlace, $html, 'Falta el enlace '.$enlace);
        }

        $this->assertStringContainsString('Reporte de leche del mes', $html);
        // El ranking que mezclaba kilos con litros ya no existe.
        $this->assertStringNotContainsString('Producción Total por Animal', $html);
    }

    public function test_el_reporte_de_gastos_tiene_ruta_y_respeta_el_permiso(): void
    {
        Gastos::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => now()->toDateString(),
            'categoria' => 'Combustible',
            'descripcion' => 'Diésel del tractor',
            'monto' => 80,
            'monto_usd' => 80,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $this->actingAs($this->admin)->get('/reportes/gastos')->assertOk();

        $html = $this->actingAs($this->admin)->get('/reportes/gastos/generar')->assertOk()->getContent();
        $this->assertStringContainsString('Diésel del tractor', $html);
        $this->assertStringContainsString('Combustible', $html);
        $this->assertStringContainsString('monto-triple', $html);

        // El tablero de reportes ya enlaza al reporte de gastos.
        $this->assertStringContainsString(
            route('reportes.gastos'),
            $this->actingAs($this->admin)->get('/dashboard-reportes')->getContent()
        );

        // Un usuario sin permiso de dinero no entra.
        $usuario = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'usuario',
        ]);
        $this->actingAs($usuario)->get('/reportes/gastos')->assertForbidden();
        $this->actingAs($usuario)->get('/reportes/gastos/generar')->assertForbidden();
    }

    public function test_sin_fechas_el_reporte_usa_el_mes_en_curso(): void
    {
        Compra::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => now()->toDateString(),
            'proveedor' => 'Proveedor del Mes',
            'monto_total' => 100,
            'monto_usd' => 100,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);
        Compra::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => now()->startOfMonth()->subMonth()->addDay()->toDateString(),
            'proveedor' => 'Proveedor Viejo',
            'monto_total' => 777,
            'monto_usd' => 777,
            'moneda' => 'USD',
            'tasa' => 1,
        ]);

        $html = $this->actingAs($this->admin)->get('/reportes/compras/generar')->assertOk()->getContent();

        $this->assertStringContainsString('Proveedor del Mes', $html);
        $this->assertStringNotContainsString('Proveedor Viejo', $html);
    }

    public function test_el_reporte_general_informa_kilos_ganados(): void
    {
        $animal = Animal::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'estado' => 'activo',
        ]);

        ProduccionCarne::create([
            'inquilino_id' => $this->inquilino->id,
            'animal_id' => $animal->id,
            'fecha' => now()->subDays(30)->toDateString(),
            'tipo_pesaje' => 'control',
            'peso' => 100,
        ]);
        ProduccionCarne::create([
            'inquilino_id' => $this->inquilino->id,
            'animal_id' => $animal->id,
            'fecha' => now()->toDateString(),
            'tipo_pesaje' => 'control',
            'peso' => 130,
        ]);

        $html = $this->actingAs($this->admin)->get('/reporte-general')->assertOk()->getContent();

        // 30 kg ganados: no 1,00 (que es la suma de las ganancias diarias).
        $this->assertStringContainsString('30,00 kg', $html);
    }
}
