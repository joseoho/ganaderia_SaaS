<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 0: catálogo del animal (especie / categoría / propósito), lotes,
 * identificadores y módulos opcionales por finca.
 *
 * Sale de la revisión del agrónomo: «tipo no veo bufalino», «se maneja por
 * animal y por lotes», «la genealogía solo para fincas de genética».
 */
class Fase0CatalogoYLotesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function animal(string $codigo, array $extra = []): array
    {
        return array_merge([
            'codigo_interno' => $codigo,
            'especie' => 'bovino',
            'categoria' => 'madre',
            'proposito' => 'leche',
            'raza' => 'Holstein',
            'fecha_nacimiento' => '2023-04-15',
            'sexo' => 'H',
            'estado' => 'activo',
        ], $extra);
    }

    public function test_se_crea_un_bufalino_con_su_categoria_y_proposito(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/animales', $this->animal('BUF-001', [
                'especie' => 'bufalino',
                'categoria' => 'vaca_ordeno',
                'proposito' => 'leche',
                'raza' => 'Murrah',
                'hierro' => 'El Roble',
                'numero_arete' => 'A-001',
                'fecha_compra' => '2025-02-01',
            ]))
            ->assertRedirect();

        $animal = Animal::where('codigo_interno', 'BUF-001')->firstOrFail();

        $this->assertSame('bufalino', $animal->especie);
        $this->assertSame('vaca_ordeno', $animal->categoria);
        $this->assertSame('El Roble', $animal->hierro);
        $this->assertSame('2025-02-01', $animal->fecha_compra?->toDateString());
    }

    public function test_una_categoria_fuera_del_catalogo_se_rechaza(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/animales', $this->animal('MAL-001', ['categoria' => 'inventada']))
            ->assertSessionHasErrors('categoria');

        $this->assertDatabaseMissing('animales', ['codigo_interno' => 'MAL-001']);
    }

    public function test_se_crea_un_lote_y_se_le_asigna_un_animal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/lotes', ['nombre' => 'Ordeño 1', 'tipo' => 'ordeno'])
            ->assertRedirect();

        $lote = Lote::where('nombre', 'Ordeño 1')->firstOrFail();

        $this->actingAs($admin)
            ->post('/animales', $this->animal('LOT-001', ['lote_id' => $lote->id]))
            ->assertRedirect();

        $this->assertSame($lote->id, Animal::where('codigo_interno', 'LOT-001')->firstOrFail()->lote_id);
    }

    public function test_al_borrar_el_lote_los_animales_quedan_sin_lote(): void
    {
        $admin = $this->admin();
        $lote = Lote::create([
            'inquilino_id' => $admin->inquilino_id,
            'nombre' => 'Levante',
            'tipo' => 'levante',
        ]);
        $animal = Animal::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'lote_id' => $lote->id,
        ]);

        $this->actingAs($admin)->delete("/lotes/{$lote->id}")->assertRedirect();

        $this->assertDatabaseMissing('lotes', ['id' => $lote->id]);
        $this->assertNull($animal->fresh()->lote_id);
    }

    public function test_no_se_puede_usar_un_lote_de_otra_finca(): void
    {
        $admin = $this->admin();
        $ajeno = Lote::create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'nombre' => 'Ajeno',
            'tipo' => 'otro',
        ]);

        $this->actingAs($admin)->delete("/lotes/{$ajeno->id}")->assertNotFound();

        $this->assertDatabaseHas('lotes', ['id' => $ajeno->id]);
    }

    public function test_el_administrador_apaga_la_genealogia_y_deja_de_existir(): void
    {
        $admin = $this->admin();

        // Encendida por defecto.
        $this->actingAs($admin)->get('/genealogia')->assertOk();

        $this->actingAs($admin)
            ->put('/configuracion', ['genealogia' => '0', 'aves' => '0', 'pastoreo' => '0', 'arrime' => '0'])
            ->assertRedirect();

        $this->actingAs($admin)->get('/genealogia')->assertNotFound();
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('Genealogía');

        // Y se vuelve a encender.
        $this->actingAs($admin)
            ->put('/configuracion', ['genealogia' => '1'])
            ->assertRedirect();

        $this->actingAs($admin)->get('/genealogia')->assertOk();
    }

    public function test_un_usuario_normal_no_entra_a_configuracion(): void
    {
        $admin = $this->admin();
        $usuario = User::factory()->create([
            'inquilino_id' => $admin->inquilino_id,
            'rol' => 'usuario',
        ]);

        $this->actingAs($usuario)->get('/configuracion')->assertForbidden();
    }

    public function test_el_pesaje_lleva_su_tipo_nacimiento_destete_o_venta(): void
    {
        $admin = $this->admin();
        $animal = Animal::factory()->create(['inquilino_id' => $admin->inquilino_id]);

        $this->actingAs($admin)->post('/produccion', [
            'animal_id' => $animal->id,
            'fecha' => '2026-01-10',
            'tipo_pesaje' => 'destete',
            'peso' => 180,
        ])->assertRedirect();

        $this->assertDatabaseHas('produccion_carne', [
            'animal_id' => $animal->id,
            'tipo_pesaje' => 'destete',
        ]);
    }
}
