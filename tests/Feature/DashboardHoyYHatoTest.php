<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\AnimalPotrero;
use App\Models\EntregaLeche;
use App\Models\Inquilino;
use App\Models\Palpado;
use App\Models\Parto;
use App\Models\Potrero;
use App\Models\ProduccionTanque;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El panel muestra dos bloques nuevos:
 *   - HOY: lo mismo que el resumen diario (litros, litros por vaca, leche por
 *     cobrar, destetes pendientes).
 *   - EL HATO: activos, vacas en ordeño, carga animal y preñez reciente.
 */
class DashboardHoyYHatoTest extends TestCase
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

    private function tanque(string $fecha, float $litros, int $vacas): void
    {
        ProduccionTanque::create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => $fecha,
            'turno' => 'manana',
            'litros' => $litros,
            'vacas_ordenadas' => $vacas,
        ]);
    }

    public function test_bloque_hoy_muestra_litros_variacion_y_por_vaca(): void
    {
        $this->tanque(now()->toDateString(), 640, 58);
        $this->tanque(now()->subDay()->toDateString(), 600, 55);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Litros ordeñados', $html);
        $this->assertStringContainsString('640 L', $html);
        $this->assertStringContainsString('▲ 6,7 % vs ayer', $html);
        $this->assertStringContainsString('Litros por vaca', $html);
        $this->assertStringContainsString('11,03', $html);
    }

    public function test_bloque_hoy_muestra_leche_por_cobrar_y_destetes_pendientes(): void
    {
        EntregaLeche::create([
            'inquilino_id' => $this->inquilino->id,
            'fecha' => now()->toDateString(),
            'cliente' => 'Lácteos del Valle',
            'litros' => 100,
            'precio_litro' => 7.5,
            'moneda' => 'USD',
            'monto_total' => 750,
            'monto_usd' => 787.50,
            'estado' => EntregaLeche::PENDIENTE,
        ]);

        $animal = Animal::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'categoria' => 'vaca_ordeno',
            'estado' => 'activo',
        ]);

        Parto::create([
            'inquilino_id' => $this->inquilino->id,
            'animal_id' => $animal->id,
            'fecha' => now()->subDays(Parto::DIAS_PARA_DESTETE + 5)->toDateString(),
            'cria_sexo' => 'H',
        ]);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('Leche por cobrar', $html);
        $this->assertStringContainsString('787,50', $html);
        $this->assertStringContainsString('Destetes pendientes', $html);
        $this->assertStringContainsString('Crias listas para destetar', $html);
    }

    public function test_bloque_hato_muestra_activos_vacas_carga_y_prenez(): void
    {
        Animal::factory()->count(2)->create([
            'inquilino_id' => $this->inquilino->id,
            'categoria' => 'vaca_ordeno',
            'estado' => 'activo',
        ]);
        Animal::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'categoria' => 'maute',
            'estado' => 'activo',
        ]);
        Animal::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'estado' => 'vendido',
        ]);

        $potrero = Potrero::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'tamano' => 10,
        ]);

        $animales = Animal::where('inquilino_id', $this->inquilino->id)->take(2)->get();
        foreach ($animales as $animal) {
            AnimalPotrero::create([
                'inquilino_id' => $this->inquilino->id,
                'animal_id' => $animal->id,
                'potrero_id' => $potrero->id,
                'fecha_entrada' => now()->subDays(10)->toDateString(),
            ]);
        }

        $madre = $animales->first();
        Palpado::create(['inquilino_id' => $this->inquilino->id, 'animal_id' => $animales[0]->id, 'fecha' => now()->subDays(10)->toDateString(), 'resultado' => 'prenada', 'meses_prenez' => 3]);
        Palpado::create(['inquilino_id' => $this->inquilino->id, 'animal_id' => $animales[1]->id, 'fecha' => now()->subDays(12)->toDateString(), 'resultado' => 'prenada', 'meses_prenez' => 5]);
        Palpado::create(['inquilino_id' => $this->inquilino->id, 'animal_id' => $madre->id, 'fecha' => now()->subDays(14)->toDateString(), 'resultado' => 'vacia']);

        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('El hato', $html);
        $this->assertStringContainsString('Animales activos', $html);
        $this->assertStringContainsString('Vacas en ordeño', $html);
        $this->assertStringContainsString('Animales por hectárea', $html);
        $this->assertStringContainsString('0,20', $html);       // 2 animales en 10 ha
        $this->assertStringContainsString('Preñez (90 días)', $html);
        $this->assertStringContainsString('67 %', $html);       // 2 de 3 preñadas
    }

    public function test_el_usuario_sin_permiso_de_dinero_no_ve_la_leche_por_cobrar(): void
    {
        $usuario = User::factory()->create([
            'inquilino_id' => $this->inquilino->id,
            'rol' => 'usuario',
        ]);

        $html = $this->actingAs($usuario)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('Leche por cobrar', $html);
        $this->assertStringContainsString('Litros ordeñados', $html);
        $this->assertStringContainsString('El hato', $html);
    }
}
