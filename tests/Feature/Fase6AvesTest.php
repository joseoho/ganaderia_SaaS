<?php

namespace Tests\Feature;

use App\Models\Galpon;
use App\Models\Inquilino;
use App\Models\LoteAve;
use App\Models\RegistroAve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 6: aves. Galpones, lotes y parte diario con sus indicadores.
 *
 * El módulo es opcional: apagado responde 404, como genealogía o pastoreo.
 */
class Fase6AvesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $inquilino = Inquilino::factory()->create();
        $inquilino->configurarModulos(['aves' => true]);

        return User::factory()->create([
            'inquilino_id' => $inquilino->id,
            'rol' => 'administrador',
        ]);
    }

    private function lote(User $admin, array $extra = []): LoteAve
    {
        $galpon = Galpon::create([
            'inquilino_id' => $admin->inquilino_id,
            'nombre' => 'Galpón 1',
            'capacidad' => 1000,
        ]);

        return LoteAve::create(array_merge([
            'inquilino_id' => $admin->inquilino_id,
            'galpon_id' => $galpon->id,
            'nombre' => 'Lote 1',
            'tipo' => LoteAve::POSTURA,
            'fecha_entrada' => '2026-11-01',
            'cantidad_inicial' => 500,
            'estado' => LoteAve::ACTIVO,
        ], $extra));
    }

    public function test_crea_galpon_y_lote(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/aves', [
            'galpon_nombre' => 'Galpón Norte',
            'galpon_capacidad' => 800,
            'nombre' => 'Postura A',
            'tipo' => 'postura',
            'fecha_entrada' => '2026-11-01',
            'cantidad_inicial' => 500,
        ])->assertRedirect(route('aves.index'));

        $this->assertSame(1, Galpon::count());
        $this->assertSame(1, LoteAve::count());
        $this->assertSame(500, LoteAve::firstOrFail()->cantidad_inicial);
    }

    public function test_no_permite_dos_lotes_con_el_mismo_nombre(): void
    {
        $admin = $this->admin();
        $this->lote($admin);

        $this->actingAs($admin)->post('/aves', [
            'galpon_nombre' => 'Galpón 2',
            'nombre' => 'Lote 1',
            'tipo' => 'postura',
            'fecha_entrada' => '2026-11-01',
            'cantidad_inicial' => 300,
        ])->assertSessionHasErrors('nombre');
    }

    public function test_el_parte_diario_se_guarda_y_se_corrige(): void
    {
        $admin = $this->admin();
        $lote = $this->lote($admin);

        $this->actingAs($admin)->post("/aves/{$lote->id}/parte", [
            'fecha' => '2026-11-05',
            'huevos' => 400,
            'mortalidad' => 2,
            'alimento_kg' => 55,
        ])->assertRedirect();

        $this->actingAs($admin)->post("/aves/{$lote->id}/parte", [
            'fecha' => '2026-11-05',
            'huevos' => 420,
            'mortalidad' => 2,
            'alimento_kg' => 55,
        ])->assertRedirect();

        $this->assertSame(1, RegistroAve::count());
        $this->assertSame(420, (int) RegistroAve::firstOrFail()->huevos);
    }

    public function test_calcula_aves_vivas_mortalidad_y_postura(): void
    {
        $admin = $this->admin();
        $lote = $this->lote($admin);

        // Dos días: 450 y 400 huevos con 500 aves vivas (menos una muerte).
        foreach ([['2026-11-05', 450], ['2026-11-06', 400]] as [$fecha, $huevos]) {
            $this->actingAs($admin)->post("/aves/{$lote->id}/parte", [
                'fecha' => $fecha,
                'huevos' => $huevos,
                'mortalidad' => $fecha === '2026-11-05' ? 1 : 0,
                'alimento_kg' => 50,
            ]);
        }

        $respuesta = $this->actingAs($admin)->get("/aves/{$lote->id}");

        $respuesta->assertOk();
        $respuesta->assertSee('Aves vivas');
        $respuesta->assertSee('499');       // 500 - 1
        $respuesta->assertSee('0,2%');      // mortalidad 1/500
        $respuesta->assertSee('85,2%');     // promedio 425 / 499
        $respuesta->assertSee('850');       // huevos totales
    }

    public function test_cerrar_un_lote_bloquea_el_parte(): void
    {
        $admin = $this->admin();
        $lote = $this->lote($admin);

        $this->actingAs($admin)->post("/aves/{$lote->id}/cerrar")->assertRedirect();

        $this->assertSame('cerrado', $lote->fresh()->estado);

        $this->actingAs($admin)->post("/aves/{$lote->id}/parte", [
            'fecha' => '2026-11-05', 'huevos' => 100,
        ])->assertSessionHas('warning');

        $this->assertSame(0, RegistroAve::count());
    }

    public function test_el_modulo_apagado_responde_404(): void
    {
        $inquilino = Inquilino::factory()->create();
        $inquilino->configurarModulos(['aves' => false]);
        $admin = User::factory()->create(['inquilino_id' => $inquilino->id, 'rol' => 'administrador']);

        $this->actingAs($admin)->get('/aves')->assertNotFound();
    }

    public function test_no_se_mezclan_lotes_de_otra_finca(): void
    {
        $admin = $this->admin();
        $ajeno = $this->lote(User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]));

        $this->actingAs($admin)->get("/aves/{$ajeno->id}")->assertNotFound();
    }

    public function test_el_engorde_muestra_peso_y_conversion(): void
    {
        $admin = $this->admin();
        $lote = $this->lote($admin, ['tipo' => LoteAve::ENGORDE, 'cantidad_inicial' => 100]);

        $this->actingAs($admin)->post("/aves/{$lote->id}/parte", [
            'fecha' => '2026-11-05',
            'peso_promedio' => 1.5,
            'mortalidad' => 0,
            'alimento_kg' => 150,
        ])->assertRedirect();

        $respuesta = $this->actingAs($admin)->get("/aves/{$lote->id}");

        $respuesta->assertOk();
        $respuesta->assertSee('Peso promedio');
        $respuesta->assertSee('Conversión');
        // 150 kg de alimento / (100 aves × 1,5 kg) = 1,00
        $respuesta->assertSee('1,00');
    }
}
