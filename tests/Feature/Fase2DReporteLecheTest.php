<?php

namespace Tests\Feature;

use App\Models\EntregaLeche;
use App\Models\Inquilino;
use App\Models\ProduccionLeche;
use App\Models\ProduccionTanque;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 2D: reporte de leche del mes. Produccion del tanque, controles y arrime,
 * con el detalle por dia y la serie de 6 meses.
 */
class Fase2DReporteLecheTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    public function test_el_reporte_suma_produccion_y_muestra_el_detalle_por_dia(): void
    {
        $admin = $this->admin();
        $mes = now()->format('Y-m');

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 600,
            'vacas_ordenadas' => 50,
            'litros_autoconsumo' => 10,
        ]);
        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'tarde',
            'litros' => 400,
            'vacas_ordenadas' => 50,
        ]);

        $respuesta = $this->actingAs($admin)->get('/reportes/leche-tanque?mes='.$mes);

        $respuesta->assertOk();
        $respuesta->assertSee('1.000 L');        // total producido
        $respuesta->assertSee('990 L');          // disponible sin autoconsumo
        $respuesta->assertSee('10,00');          // litros por vaca (1000/100)
        $respuesta->assertSee('Detalle por día');
    }

    public function test_el_reporte_muestra_arrime_para_quien_ve_dinero(): void
    {
        $admin = $this->admin();

        EntregaLeche::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'cliente' => 'Lácteos del Sur',
            'litros' => 500,
            'precio_litro' => 0.45,
            'moneda' => 'USD',
            'monto_total' => 225,
            'estado' => 'pendiente',
        ]);

        $respuesta = $this->actingAs($admin)->get('/reportes/leche-tanque');

        $respuesta->assertOk();
        $respuesta->assertSee('Arrime y cobros');
        $respuesta->assertSee('225,00');
        $respuesta->assertSee('Pendiente de cobro');
    }

    public function test_un_usuario_sin_dinero_ve_la_produccion_pero_no_el_arrime(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => now()->toDateString(),
            'turno' => 'manana',
            'litros' => 300,
            'vacas_ordenadas' => 30,
        ]);

        $respuesta = $this->actingAs($usuario)->get('/reportes/leche-tanque');

        $respuesta->assertOk();
        $respuesta->assertSee('300 L');
        $respuesta->assertDontSee('Arrime y cobros');
        $respuesta->assertDontSee('Pendiente de cobro');
    }

    public function test_cuenta_los_controles_del_mes(): void
    {
        $admin = $this->admin();

        foreach ([10.0, 20.0] as $i => $litros) {
            ProduccionLeche::create([
                'inquilino_id' => $admin->inquilino_id,
                'fecha' => now()->startOfMonth()->addDays($i)->toDateString(),
                'turno' => 'control',
                'tipo_registro' => ProduccionLeche::TIPO_CONTROL,
                'litros' => $litros,
            ]);
        }

        $respuesta = $this->actingAs($admin)->get('/reportes/leche-tanque');

        $respuesta->assertOk();
        $respuesta->assertSee('Controles lecheros');
        $respuesta->assertSee('15,00'); // promedio (10+20)/2
    }

    public function test_un_mes_invalido_o_futuro_cae_en_el_actual(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/reportes/leche-tanque?mes=no-es-mes')->assertOk();
        $this->actingAs($admin)->get('/reportes/leche-tanque?mes=2099-12')
            ->assertOk()
            ->assertSee(now()->format('Y'));
    }

    public function test_el_dashboard_de_reportes_lleva_al_reporte_de_leche_del_mes(): void
    {
        $admin = $this->admin();

        $respuesta = $this->actingAs($admin)->get('/dashboard-reportes');

        $respuesta->assertOk();
        $respuesta->assertSee('Reporte de leche del mes');
        $respuesta->assertSee(route('reportes.leche_tanque'), false);
    }

    public function test_el_rango_de_fechas_filtra_produccion_y_entregas(): void
    {
        $admin = $this->admin();

        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-11-10', 'turno' => 'manana', 'litros' => 700, 'vacas_ordenadas' => 60,
        ]);
        ProduccionTanque::create([
            'inquilino_id' => $admin->inquilino_id,
            'fecha' => '2026-11-20', 'turno' => 'manana', 'litros' => 100, 'vacas_ordenadas' => 60,
        ]);

        $respuesta = $this->actingAs($admin)
            ->get('/reportes/leche-tanque?desde=2026-11-01&hasta=2026-11-15');

        $respuesta->assertOk();
        $respuesta->assertSee('700 L');
    }

    public function test_filtra_las_entregas_por_empresa(): void
    {
        $admin = $this->admin();

        foreach ([['Lácteos del Sur', 500, 225], ['Quesera El Valle', 300, 150]] as [$empresa, $litros, $monto]) {
            EntregaLeche::create([
                'inquilino_id' => $admin->inquilino_id,
                'fecha' => now()->toDateString(),
                'cliente' => $empresa,
                'litros' => $litros,
                'precio_litro' => 0.45,
                'moneda' => 'USD',
                'monto_total' => $monto,
                'estado' => 'pendiente',
            ]);
        }

        $respuesta = $this->actingAs($admin)
            ->get('/reportes/leche-tanque?cliente='.urlencode('Quesera El Valle'));

        $respuesta->assertOk();
        $respuesta->assertSee('<td>Quesera El Valle</td>', false);
        $respuesta->assertDontSee('<td>Lácteos del Sur</td>', false);
    }

    public function test_solo_pendientes_de_cobro(): void
    {
        $admin = $this->admin();

        EntregaLeche::create([
            'inquilino_id' => $admin->inquilino_id, 'fecha' => now()->toDateString(),
            'cliente' => 'Pagada SA', 'litros' => 100, 'precio_litro' => 0.5,
            'moneda' => 'USD', 'monto_total' => 50, 'estado' => 'pagado', 'fecha_pago' => now()->toDateString(),
        ]);
        EntregaLeche::create([
            'inquilino_id' => $admin->inquilino_id, 'fecha' => now()->toDateString(),
            'cliente' => 'Debe SA', 'litros' => 200, 'precio_litro' => 0.5,
            'moneda' => 'USD', 'monto_total' => 100, 'estado' => 'pendiente',
        ]);

        $respuesta = $this->actingAs($admin)->get('/reportes/leche-tanque?solo_pendientes=1');

        $respuesta->assertOk();
        $respuesta->assertSee('<td>Debe SA</td>', false);
        $respuesta->assertDontSee('<td>Pagada SA</td>', false);
    }
}
