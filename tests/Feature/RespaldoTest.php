<?php

namespace Tests\Feature;

use App\Support\RetencionDeRespaldos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * Copias de seguridad: creacion, manifiesto, retencion, estado y ensayo de
 * restauracion en una base temporal.
 *
 * El ensayo de restauracion usa los binarios de MySQL/MariaDB. Si no estan
 * instalados en el entorno (por ejemplo un runner sin cliente mysql), esas
 * pruebas se saltan solas en lugar de fallar.
 */
class RespaldoTest extends TestCase
{
    use RefreshDatabase;

    private string $directorio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directorio = sys_get_temp_dir().DIRECTORY_SEPARATOR.'respaldos_prueba_'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->directorio);
        config(['respaldo.directorio' => $this->directorio]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directorio);

        parent::tearDown();
    }

    public function test_la_retencion_conserva_las_recientes_y_borra_las_viejas(): void
    {
        $base = now()->startOfDay();
        $nombres = [];

        for ($i = 0; $i < 40; $i++) {
            $nombre = 'respaldo_'.$base->copy()->subDays($i)->format('Y-m-d').'_020000.zip';
            File::put($this->directorio.DIRECTORY_SEPARATOR.$nombre, 'x');
            $nombres[] = $nombre;
        }

        // Un archivo que no sigue el patron no se toca.
        File::put($this->directorio.DIRECTORY_SEPARATOR.'otra_cosa.zip', 'x');

        $eliminados = RetencionDeRespaldos::depurar($this->directorio, 7, 4, 6);

        $restantes = array_map('basename', glob($this->directorio.DIRECTORY_SEPARATOR.'respaldo_*.zip') ?: []);

        $this->assertNotEmpty($eliminados);
        $this->assertContains($nombres[0], $restantes);
        $this->assertNotContains($nombres[39], $restantes);
        $this->assertLessThanOrEqual(17, count($restantes));
        $this->assertFileExists($this->directorio.DIRECTORY_SEPARATOR.'otra_cosa.zip');
    }

    public function test_el_estado_falla_sin_respaldo_y_pasa_con_uno_reciente(): void
    {
        $this->artisan('respaldo:estado')
            ->expectsOutputToContain('No hay ningun respaldo guardado')
            ->assertFailed();

        File::put(
            $this->directorio.DIRECTORY_SEPARATOR.'respaldo_'.now()->format('Y-m-d_His').'.zip',
            'x'
        );

        $this->artisan('respaldo:estado')
            ->expectsOutputToContain('Estado: al dia')
            ->assertSuccessful();
    }

    public function test_el_estado_falla_si_el_respaldo_es_viejo(): void
    {
        File::put(
            $this->directorio.DIRECTORY_SEPARATOR.'respaldo_'.now()->subDays(2)->format('Y-m-d_His').'.zip',
            'x'
        );

        $this->artisan('respaldo:estado')
            ->expectsOutputToContain('maximo permitido')
            ->assertFailed();
    }

    public function test_crea_un_respaldo_verificado_con_su_manifiesto(): void
    {
        if (! $this->hayBinario('mysqldump')) {
            $this->markTestSkipped('mysqldump no esta disponible en este entorno.');
        }

        $this->artisan('respaldo:crear')
            ->expectsOutputToContain('Respaldo creado')
            ->assertSuccessful();

        $archivos = glob($this->directorio.DIRECTORY_SEPARATOR.'respaldo_*.zip') ?: [];
        $this->assertCount(1, $archivos);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($archivos[0], ZipArchive::CHECKCONS) === true);
        $this->assertNotFalse($zip->locateName('db.sql.gz'));
        $this->assertNotFalse($zip->locateName('manifiesto.json'));
        $this->assertNotFalse($zip->locateName('env.txt'));

        $manifiesto = json_decode((string) $zip->getFromName('manifiesto.json'), true, 512, JSON_THROW_ON_ERROR);
        $sqlGz = (string) $zip->getFromName('db.sql.gz');
        $zip->close();

        $sql = gzdecode($sqlGz);
        $this->assertNotFalse($sql);
        $this->assertStringContainsString('CREATE TABLE', (string) $sql);
        $this->assertStringContainsString('Dump completed', (string) $sql);
        $this->assertStringNotContainsString('CREATE TABLE `sessions`', (string) $sql);

        $this->assertSame(hash('sha256', (string) $sql), $manifiesto['sha256_sql']);
        $this->assertContains('users', $manifiesto['tablas']);
        $this->assertContains('migrations', $manifiesto['tablas']);
        $this->assertNotContains('sessions', $manifiesto['tablas']);
        $this->assertContains('sessions', $manifiesto['tablas_ignoradas']);
        $this->assertSame(
            (string) config('database.connections.mysql.database'),
            $manifiesto['base_datos']['nombre']
        );
    }

    public function test_restaura_el_ultimo_respaldo_en_una_base_temporal_y_la_borra(): void
    {
        if (! $this->hayBinario('mysqldump') || ! $this->hayBinario('mysql')) {
            $this->markTestSkipped('Los binarios de MySQL/MariaDB no estan disponibles en este entorno.');
        }

        $this->artisan('respaldo:crear')->assertSuccessful();

        $base = (string) config('database.connections.mysql.database').'_restauracion';

        $this->artisan('respaldo:probar')
            ->expectsOutputToContain('Restauracion verificada')
            ->assertSuccessful();

        $existe = DB::selectOne(
            'SELECT COUNT(*) AS total FROM information_schema.schemata WHERE schema_name = ?',
            [$base]
        );

        $this->assertSame(0, (int) $existe->total);
    }

    public function test_probar_rechaza_una_base_que_no_sea_de_restauracion(): void
    {
        File::put(
            $this->directorio.DIRECTORY_SEPARATOR.'respaldo_'.now()->format('Y-m-d_His').'.zip',
            'no-es-un-zip-valido'
        );

        $this->artisan('respaldo:probar', ['--base' => 'ganaderia_saas_v2'])
            ->expectsOutputToContain('_restauracion')
            ->assertFailed();
    }

    private function hayBinario(string $nombre): bool
    {
        $configurado = $nombre === 'mysqldump' ? config('respaldo.mysqldump') : config('respaldo.mysql');

        if (is_string($configurado) && $configurado !== '') {
            return is_file($configurado);
        }

        $candidatos = PHP_OS_FAMILY === 'Windows'
            ? array_merge(
                ['C:\\xampp\\mysql\\bin\\'.$nombre.'.exe'],
                glob('C:\\laragon\\bin\\mysql\\*\\bin\\'.$nombre.'.exe') ?: []
            )
            : ['/usr/bin/'.$nombre, '/usr/local/bin/'.$nombre, '/usr/local/mysql/bin/'.$nombre];

        foreach ($candidatos as $candidato) {
            if (is_file($candidato)) {
                return true;
            }
        }

        return false;
    }
}
