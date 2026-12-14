<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\LaborPotrero;
use App\Models\Notificacion;
use App\Models\Palpado;
use App\Models\Parto;
use App\Models\Potrero;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Fase 1: palpado con fecha de parto calculada, partos con cría, destete,
 * avisos de preñez, labores de potrero y síntomas en tratamientos.
 */
class Fase1ReproduccionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function vaca(User $admin): Animal
    {
        return Animal::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'sexo' => 'H',
            'categoria' => 'vaca_ordeno',
        ]);
    }

    public function test_el_palpado_calcula_la_fecha_probable_de_parto(): void
    {
        $admin = $this->admin();
        $vaca = $this->vaca($admin);

        // 4 meses de preñez: faltan ~5 meses (152 días) para el parto.
        $this->actingAs($admin)->post('/palpados', [
            'animal_id' => $vaca->id,
            'fecha' => '2026-12-01',
            'resultado' => 'prenada',
            'meses_prenez' => 4,
        ])->assertRedirect();

        $palpado = Palpado::where('animal_id', $vaca->id)->firstOrFail();

        $this->assertNotNull($palpado->fecha_probable_parto);

        // Con 4 meses de preñez faltan ~5 meses: entre 150 y 170 dias.
        $dias = (int) $palpado->fecha->diffInDays($palpado->fecha_probable_parto);
        $this->assertGreaterThanOrEqual(150, $dias);
        $this->assertLessThanOrEqual(170, $dias);

        // Ya se deja de ordeñar 70 dias antes del parto (mes 7 de preñez).
        $this->assertSame(
            $palpado->fecha_probable_parto->copy()->subDays(70)->toDateString(),
            $palpado->fechaDejarDeOrdenar()->toDateString()
        );
    }

    public function test_una_vacia_no_calcula_parto(): void
    {
        $admin = $this->admin();
        $vaca = $this->vaca($admin);

        $this->actingAs($admin)->post('/palpados', [
            'animal_id' => $vaca->id,
            'fecha' => '2026-12-01',
            'resultado' => 'vacia',
        ])->assertRedirect();

        $this->assertNull(Palpado::where('animal_id', $vaca->id)->firstOrFail()->fecha_probable_parto);
    }

    public function test_el_parto_crea_la_cria_como_animal(): void
    {
        $admin = $this->admin();
        $vaca = $this->vaca($admin);

        $this->actingAs($admin)->post('/partos', [
            'animal_id' => $vaca->id,
            'fecha' => '2026-11-20',
            'cria_codigo' => 'CRIA-001',
            'cria_sexo' => 'H',
            'peso_nacimiento' => 38,
        ])->assertRedirect();

        $this->assertDatabaseHas('partos', ['animal_id' => $vaca->id, 'cria_codigo' => 'CRIA-001']);

        $cria = Animal::where('codigo_interno', 'CRIA-001')->firstOrFail();
        $this->assertSame('ternero', $cria->categoria);
        $this->assertSame('2026-11-20', $cria->fecha_nacimiento->toDateString());
        $this->assertSame('38.00', (string) $cria->peso_entrada);
    }

    public function test_el_destete_se_registra_con_fecha_y_peso(): void
    {
        $admin = $this->admin();
        $vaca = $this->vaca($admin);
        $parto = Parto::create([
            'inquilino_id' => $admin->inquilino_id,
            'animal_id' => $vaca->id,
            'fecha' => '2026-03-01',
            'cria_codigo' => 'CRIA-002',
        ]);

        $this->actingAs($admin)->post("/partos/{$parto->id}/destetar", [
            'fecha_destete' => '2026-11-01',
            'peso_destete' => 190,
        ])->assertRedirect();

        $parto->refresh();
        $this->assertTrue($parto->estaDestetado());
        $this->assertSame('190.00', (string) $parto->peso_destete);
    }

    public function test_el_aviso_de_7_meses_llega_y_no_se_duplica(): void
    {
        $admin = $this->admin();
        $vaca = $this->vaca($admin);

        // Parto previsto en 60 días: ya pasó la marca de los 7 meses.
        Palpado::create([
            'inquilino_id' => $admin->inquilino_id,
            'animal_id' => $vaca->id,
            'fecha' => now()->subDays(220)->toDateString(),
            'resultado' => 'prenada',
            'meses_prenez' => 7,
            'fecha_probable_parto' => now()->addDays(60)->toDateString(),
        ]);

        Artisan::call('avisos:reproduccion');

        $avisos = Notificacion::withoutTenantScope()
            ->where('inquilino_id', $admin->inquilino_id)
            ->where('tipo', 'reproduccion')
            ->where('mensaje', 'like', '%dejar de ordeñarla%')
            ->get();

        $this->assertCount(1, $avisos);
        $this->assertStringContainsString($vaca->codigo_interno, $avisos->first()->mensaje);

        Artisan::call('avisos:reproduccion');

        $this->assertSame(1, Notificacion::withoutTenantScope()
            ->where('tipo', 'reproduccion')
            ->where('mensaje', 'like', '%dejar de ordeñarla%')
            ->count());
    }

    public function test_el_aviso_de_destete_sale_cuando_toca(): void
    {
        $admin = $this->admin();
        $vaca = $this->vaca($admin);
        Parto::create([
            'inquilino_id' => $admin->inquilino_id,
            'animal_id' => $vaca->id,
            'fecha' => now()->subDays(Parto::DIAS_PARA_DESTETE + 5)->toDateString(),
        ]);

        Artisan::call('avisos:reproduccion');

        $this->assertSame(1, Notificacion::withoutTenantScope()
            ->where('tipo', 'reproduccion')
            ->where('mensaje', 'like', '%toca destetarlo%')
            ->count());
    }

    public function test_la_labor_de_potrero_se_registra_y_cuenta_para_la_carga_animal(): void
    {
        $admin = $this->admin();
        $potrero = Potrero::create([
            'inquilino_id' => $admin->inquilino_id,
            'nombre' => 'Potrero Norte',
            'tamano' => 10,
            'tipo_pasto' => 'Brachiaria',
            'estado' => 'disponible',
        ]);

        $this->actingAs($admin)->post("/potreros/{$potrero->id}/labores", [
            'tipo' => 'fumigacion',
            'fecha' => '2026-11-01',
            'insumo' => 'Glifosato',
            'costo' => 120,
        ])->assertRedirect();

        $this->assertSame(1, LaborPotrero::where('potrero_id', $potrero->id)->count());

        // Las labores viven en la ficha del potrero; el listado muestra la carga animal.
        $this->actingAs($admin)->get("/potreros/{$potrero->id}")
            ->assertOk()
            ->assertSee('Historial de labores')
            ->assertSee('Fumigación');

        $this->actingAs($admin)->get('/potreros')
            ->assertOk()
            ->assertSee('Animales/ha');
    }

    public function test_el_tratamiento_guarda_sintomas_y_temperatura(): void
    {
        $admin = $this->admin();
        $animal = Animal::factory()->create(['inquilino_id' => $admin->inquilino_id]);

        $this->actingAs($admin)->post('/tratamientos', [
            'animal_id' => $animal->id,
            'motivo' => 'Mastitis',
            'sintomas' => 'Ubre caliente y leche con grumos',
            'diagnostico' => 'Mastitis clínica',
            'medicamento' => 'Penicilina',
            'via' => 'intramuscular',
            'dosis' => '10 ml',
            'temperatura' => 40.5,
            'fecha' => '2026-11-15',
        ])->assertRedirect();

        $this->assertDatabaseHas('tratamientos', [
            'animal_id' => $animal->id,
            'sintomas' => 'Ubre caliente y leche con grumos',
            'temperatura' => 40.5,
        ]);
    }

    public function test_la_venta_guarda_cantidad_precio_unitario_y_total(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/ventas', [
            'fecha' => '2026-11-20',
            'cliente' => 'Lácteos del Sur',
            'descripcion' => 'Leche del mes',
            'cantidad' => 1200,
            'unidad' => 'litros',
            'precio_unitario' => 0.45,
            'monto_total' => 540,
        ])->assertRedirect();

        $this->assertDatabaseHas('ventas', [
            'cliente' => 'Lácteos del Sur',
            'cantidad' => 1200,
            'unidad' => 'litros',
            'precio_unitario' => 0.45,
        ]);
    }
}
