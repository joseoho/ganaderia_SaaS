<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Inquilino;
use App\Models\InventarioInsumo;
use App\Models\Notificacion;
use App\Models\Palpado;
use App\Models\Pastoreo;
use App\Models\RegistroVacuna;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bloque "Requiere tu atencion" del panel.
 *
 * Cada aviso se prueba por separado y al final que, sin pendientes, el panel
 * diga que todo esta al dia.
 */
class DashboardAtencionTest extends TestCase
{
    use RefreshDatabase;

    private Inquilino $inquilino;

    private User $admin;

    private Animal $animal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->inquilino = Inquilino::factory()->create();
        $this->admin = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'administrador',
        ]);

        $this->animal = Animal::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'codigo_interno' => 'ATN-001',
            'estado' => 'activo',
        ]);
    }

    private function palpadoEnDias(int $dias): void
    {
        Palpado::create([
            'inquilino_id' => $this->inquilino->id,
            'animal_id' => $this->animal->id,
            'fecha' => now()->subMonths(6)->toDateString(),
            'resultado' => 'prenada',
            'meses_prenez' => 6,
            'fecha_probable_parto' => now()->addDays($dias)->toDateString(),
        ]);
    }

    public function test_avisa_de_vacas_por_secar_y_partos_proximos(): void
    {
        $this->palpadoEnDias(10);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Requiere tu atención', $html);
        $this->assertStringContainsString('por dejar de ordeñar', $html);
        $this->assertStringContainsString('próximos 15 días', $html);
        $this->assertStringContainsString('ATN-001', $html);
        $this->assertStringContainsString(route('palpados.index'), $html);
    }

    public function test_avisa_de_vacunas_por_vencer(): void
    {
        RegistroVacuna::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'animal_id' => $this->animal->id,
            'nombre' => 'Fiebre Aftosa',
            'proxima_dosis' => now()->addDays(3)->toDateString(),
        ]);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('por vencer', $html);
        $this->assertStringContainsString('Fiebre Aftosa', $html);
    }

    public function test_avisa_de_stock_bajo_y_pastoreos_abiertos(): void
    {
        InventarioInsumo::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'nombre' => 'Sal mineral',
            'cantidad' => 2,
            'minimo' => 5,
        ]);

        Pastoreo::create([
            'inquilino_id' => $this->inquilino->id,
            'tercero' => 'Vecino',
            'fecha_inicio' => now()->subDays(5)->toDateString(),
            'modalidad' => Pastoreo::MODALIDAD_PORCENTAJE,
            'porcentaje_dueno' => 50,
            'estado' => Pastoreo::ABIERTO,
        ]);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('stock bajo', $html);
        $this->assertStringContainsString('ganado por pastoreo abierto', $html);
    }

    public function test_avisa_de_notificaciones_pendientes(): void
    {
        Notificacion::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'usuario_id' => $this->admin->id,
            'estado' => 'pendiente',
        ]);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('notificación pendiente', $html);
    }

    public function test_sin_pendientes_dice_que_todo_esta_al_dia(): void
    {
        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Todo al día', $html);
    }
}
