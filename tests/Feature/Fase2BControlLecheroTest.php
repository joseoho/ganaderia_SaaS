<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\Lote;
use App\Models\ProduccionLeche;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 2B: control lechero. Pesaje por vaca 2-4 veces al mes, ranking y
 * comparacion contra el control anterior.
 */
class Fase2BControlLecheroTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'rol' => 'administrador',
        ]);
    }

    private function vacasEnOrdeno(User $admin, int $cuantas = 3): array
    {
        $lote = Lote::create([
            'inquilino_id' => $admin->inquilino_id,
            'nombre' => 'Ordeño 1',
            'tipo' => 'ordeno',
        ]);

        $vacas = [];
        for ($i = 1; $i <= $cuantas; $i++) {
            $vacas[] = Animal::factory()->create([
                'inquilino_id' => $admin->inquilino_id,
                'lote_id' => $lote->id,
                'sexo' => 'H',
                'categoria' => 'vaca_ordeno',
                'estado' => 'activo',
                'codigo_interno' => 'V-00'.$i,
            ]);
        }

        return $vacas;
    }

    public function test_guarda_el_control_de_todas_las_vacas_del_lote(): void
    {
        $admin = $this->admin();
        [$v1, $v2, $v3] = $this->vacasEnOrdeno($admin);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [
                $v1->id => 12.5,
                $v2->id => 9.0,
                $v3->id => 14.0,
            ],
        ])->assertRedirect(route('leche.control.show', ['fecha' => '2026-12-05']));

        $this->assertSame(3, ProduccionLeche::where('tipo_registro', 'control')->count());
        $this->assertEquals(35.5, (float) ProduccionLeche::sum('litros'));
    }

    public function test_corregir_un_control_reemplaza_y_no_duplica(): void
    {
        $admin = $this->admin();
        [$v1] = $this->vacasEnOrdeno($admin);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$v1->id => 10],
        ]);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$v1->id => 12],
        ]);

        $this->assertSame(1, ProduccionLeche::where('tipo_registro', 'control')->count());
        $this->assertEquals(12, (float) ProduccionLeche::first()->litros);
    }

    public function test_el_detalle_muestra_variacion_contra_el_control_anterior(): void
    {
        $admin = $this->admin();
        [$v1, $v2] = $this->vacasEnOrdeno($admin, 2);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-01',
            'litros' => [$v1->id => 10, $v2->id => 10],
        ]);
        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$v1->id => 12, $v2->id => 6],
        ]);

        $respuesta = $this->actingAs($admin)->get('/leche/control/2026-12-05');

        $respuesta->assertOk();
        $respuesta->assertSee('V-001');
        $respuesta->assertSee('+20%');   // 10 -> 12
        $respuesta->assertSee('-40%');   // 10 -> 6
        // El control anterior queda identificado.
        $respuesta->assertSee('01/12/2026');
    }

    public function test_el_ranking_ordena_de_mayor_a_menor(): void
    {
        $admin = $this->admin();
        [$v1, $v2, $v3] = $this->vacasEnOrdeno($admin);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$v1->id => 8, $v2->id => 15, $v3->id => 11],
        ]);

        $html = $this->actingAs($admin)->get('/leche/control')->getContent();

        $posV2 = mb_strpos($html, 'V-002');
        $posV3 = mb_strpos($html, 'V-003');
        $posV1 = mb_strpos($html, 'V-001');

        $this->assertNotFalse($posV2);
        $this->assertTrue($posV2 < $posV3 && $posV3 < $posV1, 'El ranking no va de mayor a menor.');
    }

    public function test_sin_litros_anotados_no_guarda_nada(): void
    {
        $admin = $this->admin();
        [$v1] = $this->vacasEnOrdeno($admin);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$v1->id => null],
        ])->assertSessionHas('warning');

        $this->assertSame(0, ProduccionLeche::where('tipo_registro', 'control')->count());
    }

    public function test_no_se_pueden_medir_animales_de_otra_finca(): void
    {
        $admin = $this->admin();
        $this->vacasEnOrdeno($admin);

        $ajena = Animal::factory()->create([
            'inquilino_id' => Inquilino::factory()->create()->id,
            'sexo' => 'H',
        ]);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$ajena->id => 50],
        ])->assertSessionHas('warning');

        $this->assertSame(0, ProduccionLeche::where('tipo_registro', 'control')->count());
    }

    public function test_el_control_no_pisa_los_registros_sueltos(): void
    {
        $admin = $this->admin();
        [$v1] = $this->vacasEnOrdeno($admin);

        ProduccionLeche::create([
            'inquilino_id' => $admin->inquilino_id,
            'animal_id' => $v1->id,
            'fecha' => '2026-12-05',
            'turno' => 'manana',
            'tipo_registro' => ProduccionLeche::TIPO_INDIVIDUAL,
            'litros' => 7,
        ]);

        $this->actingAs($admin)->post('/leche/control', [
            'fecha' => '2026-12-05',
            'litros' => [$v1->id => 12],
        ]);

        // El registro suelto del mismo día sigue ahí.
        $this->assertDatabaseHas('produccion_leche', [
            'animal_id' => $v1->id,
            'tipo_registro' => ProduccionLeche::TIPO_INDIVIDUAL,
            'litros' => 7,
        ]);
    }
}
