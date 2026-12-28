<?php

namespace App\Services;

use App\Support\RetencionDeRespaldos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Copias de seguridad de la base de datos.
 *
 * Crea un .zip con el volcado de MySQL comprimido (db.sql.gz), el .env, el
 * contenido de storage/app y un manifiesto con fecha, commit, tablas y
 * comprobacion de integridad. Los comandos `respaldo:*` son los que lo usan.
 *
 * Solo bases MySQL/MariaDB (el dump se hace con mysqldump).
 */
class RespaldoBaseDatos
{
    /**
     * Crea un respaldo, lo verifica y aplica la retencion.
     *
     * @return array{archivo: string, nombre: string, bytes: int, tablas: int, duracion: float, eliminados: array<int, string>, commit: string|null}
     */
    public function crear(): array
    {
        $inicio = microtime(true);
        $directorio = $this->directorio();

        if (! is_dir($directorio) && ! @mkdir($directorio, 0750, true) && ! is_dir($directorio)) {
            throw new RuntimeException('No se pudo crear el directorio de respaldos: '.$directorio);
        }

        $mysql = $this->datosDeConexion();
        $sql = tempnam(sys_get_temp_dir(), 'respaldo_sql_');

        if ($sql === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal del volcado.');
        }

        $sqlGz = $sql.'.gz';

        try {
            // mysqldump crea el archivo con --result-file; se borra el vacio de tempnam.
            @unlink($sql);
            $this->volcar($sql, $mysql);
            $this->validarVolcado($sql);
            $this->comprimir($sql, $sqlGz);

            $nombre = 'respaldo_'.now()->format('Y-m-d_His').'.zip';
            $destino = $directorio.DIRECTORY_SEPARATOR.$nombre;
            $commit = $this->commitActual();

            $manifiesto = [
                'generado' => now()->toIso8601String(),
                'aplicacion' => (string) config('app.name'),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'commit' => $commit,
                'base_datos' => [
                    'nombre' => $mysql['database'],
                    'host' => $mysql['host'],
                    'driver' => (string) config('database.default'),
                ],
                'tablas' => $this->tablasIncluidas(),
                'tablas_ignoradas' => $this->tablasIgnoradas(),
                'filas_clave' => $this->filasClave(),
                'sha256_sql' => hash_file('sha256', $sql),
                'bytes_sql' => (int) filesize($sql),
            ];

            $this->empaquetar($destino, $sqlGz, $manifiesto);
            $this->validarZip($destino);

            $eliminados = RetencionDeRespaldos::depurar(
                $directorio,
                (int) config('respaldo.retener.diarios', 7),
                (int) config('respaldo.retener.semanales', 4),
                (int) config('respaldo.retener.mensuales', 6),
            );

            return [
                'archivo' => $destino,
                'nombre' => $nombre,
                'bytes' => (int) filesize($destino),
                'tablas' => count($manifiesto['tablas']),
                'duracion' => round(microtime(true) - $inicio, 1),
                'eliminados' => $eliminados,
                'commit' => $commit,
            ];
        } finally {
            foreach ([$sql, $sqlGz] as $temporal) {
                if (is_file($temporal)) {
                    @unlink($temporal);
                }
            }
        }
    }

    /**
     * Datos del ultimo respaldo, o null si no hay ninguno.
     *
     * @return array{archivo: string, nombre: string, fecha: CarbonImmutable, bytes: int, horas: float}|null
     */
    public function estado(): ?array
    {
        $ultimo = null;

        foreach (glob($this->directorio().DIRECTORY_SEPARATOR.'respaldo_*.zip') ?: [] as $ruta) {
            $fecha = RetencionDeRespaldos::fechaDe($ruta);

            if ($fecha !== null && ($ultimo === null || $fecha->greaterThan($ultimo['fecha']))) {
                $ultimo = ['archivo' => $ruta, 'fecha' => $fecha];
            }
        }

        if ($ultimo === null) {
            return null;
        }

        $horas = round(abs($ultimo['fecha']->diffInSeconds(now())) / 3600, 1);

        return [
            'archivo' => $ultimo['archivo'],
            'nombre' => basename($ultimo['archivo']),
            'fecha' => $ultimo['fecha'],
            'bytes' => (int) filesize($ultimo['archivo']),
            'horas' => $horas,
        ];
    }

    /**
     * Restaura un respaldo en una base temporal y comprueba que quedo bien.
     *
     * La base temporal tiene que terminar en `_restauracion` para que nadie
     * sobrescriba por error la base de produccion.
     *
     * @return array{base: string, tablas: int, filas: array<string, int>}
     */
    public function restaurar(string $ruta, string $base, bool $conservar = false): array
    {
        $base = trim($base);

        if (! preg_match('/^[A-Za-z0-9_]+_restauracion$/', $base)) {
            throw new RuntimeException('Por seguridad, la base de prueba tiene que terminar en _restauracion (ejemplo: ganaderia_restauracion).');
        }

        if (strlen($base) > 64) {
            throw new RuntimeException('El nombre de la base de prueba es demasiado largo.');
        }

        $mysql = $this->datosDeConexion();

        if ($base === $mysql['database']) {
            throw new RuntimeException('La base de prueba no puede ser la misma de la aplicacion.');
        }

        if (! is_file($ruta)) {
            throw new RuntimeException('No existe el respaldo: '.$ruta);
        }

        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('El respaldo no es un zip valido: '.$ruta);
        }

        $gzTmp = tempnam(sys_get_temp_dir(), 'respaldo_restaura_');
        $sqlTmp = tempnam(sys_get_temp_dir(), 'respaldo_restaura_');

        if ($gzTmp === false || $sqlTmp === false) {
            $zip->close();
            throw new RuntimeException('No se pudieron crear los archivos temporales de la restauracion.');
        }

        $zipAbierto = true;

        try {
            $origen = $zip->getStream('db.sql.gz');
            if ($origen === false) {
                throw new RuntimeException('El respaldo no trae db.sql.gz.');
            }

            $salida = fopen($gzTmp, 'wb');
            if ($salida === false) {
                throw new RuntimeException('No se pudo escribir el archivo temporal de la restauracion.');
            }

            stream_copy_to_stream($origen, $salida);
            fclose($salida);
            fclose($origen);
            $zip->close();
            $zipAbierto = false;

            $this->descomprimir($gzTmp, $sqlTmp);
            $this->validarVolcado($sqlTmp);

            $credenciales = $this->archivoCredenciales($mysql);
            $binario = $this->buscarBinario('mysql');

            try {
                $this->mysql($binario, $credenciales, ['-e', 'CREATE DATABASE IF NOT EXISTS `'.$base.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci']);
                $this->importar($binario, $credenciales, $base, $sqlTmp);

                try {
                    $verificacion = $this->verificarRestauracion($binario, $credenciales, $base);
                } catch (\Throwable $e) {
                    throw new RuntimeException('La restauracion no paso la verificacion: '.$e->getMessage(), 0, $e);
                }

                return [
                    'base' => $base,
                    'tablas' => count($verificacion['tablas']),
                    'filas' => $verificacion['filas'],
                ];
            } finally {
                if (! $conservar) {
                    try {
                        $this->mysql($binario, $credenciales, ['-e', 'DROP DATABASE IF EXISTS `'.$base.'`']);
                    } catch (\Throwable) {
                        // Se ignora: si no se pudo borrar, la verificacion ya informo.
                    }
                }

                @unlink($credenciales);
            }
        } finally {
            if ($zipAbierto) {
                $zip->close();
            }

            foreach ([$gzTmp, $sqlTmp] as $temporal) {
                @unlink($temporal);
            }
        }
    }

    /**
     * Conexion MySQL/MariaDB activa como arreglo.
     *
     * @return array{host: string, port: string, database: string, username: string, password: string}
     */
    private function datosDeConexion(): array
    {
        $conexion = (string) config('database.default');
        $datos = config('database.connections.'.$conexion);

        if (! is_array($datos) || ($datos['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Los respaldos solo estan implementados para bases MySQL/MariaDB.');
        }

        $base = (string) ($datos['database'] ?? '');
        if ($base === '') {
            throw new RuntimeException('La conexion no tiene nombre de base de datos.');
        }

        return [
            'host' => (string) ($datos['host'] ?? '127.0.0.1'),
            'port' => (string) ($datos['port'] ?? '3306'),
            'database' => $base,
            'username' => (string) ($datos['username'] ?? 'root'),
            'password' => (string) ($datos['password'] ?? ''),
        ];
    }

    /**
     * @param  array{host: string, port: string, database: string, username: string, password: string}  $mysql
     */
    private function volcar(string $destino, array $mysql): void
    {
        $binario = $this->buscarBinario('mysqldump');
        $credenciales = $this->archivoCredenciales($mysql);

        try {
            $argumentos = [
                $binario,
                '--defaults-extra-file='.$credenciales,
                '--single-transaction',
                '--quick',
                '--no-tablespaces',
                '--routines',
                '--triggers',
                '--default-character-set=utf8mb4',
                '--result-file='.$destino,
            ];

            foreach ($this->tablasIgnoradas() as $tabla) {
                if (Schema::hasTable($tabla)) {
                    $argumentos[] = '--ignore-table='.$mysql['database'].'.'.$tabla;
                }
            }

            $argumentos[] = $mysql['database'];

            $proceso = new Process($argumentos);
            $proceso->setTimeout(900);
            $proceso->run();

            if (! $proceso->isSuccessful()) {
                throw new RuntimeException('mysqldump fallo: '.trim($proceso->getErrorOutput()));
            }
        } finally {
            @unlink($credenciales);
        }
    }

    private function validarVolcado(string $sql): void
    {
        $tamano = is_file($sql) ? (int) filesize($sql) : 0;

        if ($tamano <= 0) {
            throw new RuntimeException('El volcado de la base salio vacio.');
        }

        $handle = fopen($sql, 'rb');
        if ($handle === false) {
            throw new RuntimeException('No se pudo leer el volcado para verificar.');
        }

        $salto = min(65536, $tamano);
        fseek($handle, -$salto, SEEK_END);
        $cola = (string) fread($handle, $salto);
        fclose($handle);

        if (! str_contains($cola, 'Dump completed')) {
            throw new RuntimeException('El volcado de la base esta incompleto (no trae la marca final de mysqldump).');
        }

        $tablas = 0;
        $handle = fopen($sql, 'rb');
        if ($handle !== false) {
            while (! feof($handle)) {
                $tablas += substr_count((string) fread($handle, 1048576), 'CREATE TABLE ');
            }
            fclose($handle);
        }

        if ($tablas === 0) {
            throw new RuntimeException('El volcado no contiene tablas.');
        }
    }

    private function comprimir(string $sql, string $destinoGz): void
    {
        $entrada = fopen($sql, 'rb');
        $salida = gzopen($destinoGz, 'wb6');

        if ($entrada === false || $salida === false) {
            throw new RuntimeException('No se pudo comprimir el volcado.');
        }

        while (! feof($entrada)) {
            gzwrite($salida, (string) fread($entrada, 1048576));
        }

        fclose($entrada);
        gzclose($salida);
    }

    private function descomprimir(string $origenGz, string $destino): void
    {
        $entrada = gzopen($origenGz, 'rb');
        $salida = fopen($destino, 'wb');

        if ($entrada === false || $salida === false) {
            throw new RuntimeException('No se pudo descomprimir el respaldo.');
        }

        while (! gzeof($entrada)) {
            fwrite($salida, (string) gzread($entrada, 1048576));
        }

        fclose($salida);
        gzclose($entrada);
    }

    /**
     * @param  array<string, mixed>  $manifiesto
     */
    private function empaquetar(string $destino, string $sqlGz, array $manifiesto): void
    {
        $zip = new ZipArchive;
        if ($zip->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de respaldo.');
        }

        $zip->addFile($sqlGz, 'db.sql.gz');

        if (is_file(base_path('.env'))) {
            $zip->addFile(base_path('.env'), 'env.txt');
        } else {
            $zip->addFromString('env.txt', '(sin .env en este entorno)');
        }

        $raizStorage = storage_path('app');
        $directorioRespaldos = realpath($this->directorio());

        if (is_dir($raizStorage)) {
            $iterador = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($raizStorage, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterador as $archivo) {
                if (! $archivo->isFile()) {
                    continue;
                }

                $ruta = $archivo->getPathname();
                $real = realpath($ruta);

                if ($directorioRespaldos !== false && $real !== false
                    && ($real === $directorioRespaldos || str_starts_with($real, $directorioRespaldos.DIRECTORY_SEPARATOR))) {
                    continue;
                }

                $relativa = 'storage/app/'.str_replace('\\', '/', substr($ruta, strlen($raizStorage) + 1));
                $zip->addFile($ruta, $relativa);
            }
        }

        $json = json_encode($manifiesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $zip->addFromString('manifiesto.json', $json === false ? '{}' : $json);

        if (! $zip->close()) {
            throw new RuntimeException('No se pudo cerrar el archivo de respaldo.');
        }
    }

    private function validarZip(string $ruta): void
    {
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('El respaldo creado no abre como zip valido.');
        }

        $ok = $zip->locateName('db.sql.gz') !== false && $zip->locateName('manifiesto.json') !== false;
        $zip->close();

        if (! $ok) {
            throw new RuntimeException('El respaldo creado no trae lo minimo esperado.');
        }
    }

    public function directorio(): string
    {
        return rtrim((string) config('respaldo.directorio'), '/\\');
    }

    /**
     * @return array<int, string>
     */
    private function tablasIgnoradas(): array
    {
        return array_values(array_filter((array) config('respaldo.ignorar_tablas', []), 'is_string'));
    }

    /**
     * @return array<int, string>
     */
    private function tablasIncluidas(): array
    {
        // getTables() devuelve las tablas de TODAS las bases del servidor;
        // solo cuentan las de la conexion actual.
        $base = (string) DB::connection()->getDatabaseName();
        $tablas = [];

        foreach (Schema::getTables() as $tabla) {
            if (($tabla['schema'] ?? null) === $base) {
                $tablas[] = (string) $tabla['name'];
            }
        }

        return array_values(array_diff($tablas, $this->tablasIgnoradas()));
    }

    /**
     * @return array<string, int>
     */
    private function filasClave(): array
    {
        $filas = [];

        foreach (['users', 'animales', 'migrations', 'compras', 'ventas', 'gastos', 'movimientos'] as $tabla) {
            if (Schema::hasTable($tabla)) {
                $filas[$tabla] = (int) DB::table($tabla)->count();
            }
        }

        return $filas;
    }

    private function commitActual(): ?string
    {
        $cabeza = base_path('.git/HEAD');
        if (! is_file($cabeza)) {
            return null;
        }

        $contenido = trim((string) file_get_contents($cabeza));

        if (str_starts_with($contenido, 'ref:')) {
            $archivo = base_path('.git/'.trim(substr($contenido, 4)));

            return is_file($archivo) ? substr(trim((string) file_get_contents($archivo)), 0, 40) : null;
        }

        return substr($contenido, 0, 40);
    }

    private function buscarBinario(string $nombre): string
    {
        $configurado = $nombre === 'mysqldump' ? config('respaldo.mysqldump') : config('respaldo.mysql');

        if (is_string($configurado) && $configurado !== '') {
            if (! is_file($configurado)) {
                throw new RuntimeException('La ruta configurada para '.$nombre.' no existe: '.$configurado);
            }

            return $configurado;
        }

        $candidatos = [];

        if (PHP_OS_FAMILY === 'Windows') {
            $candidatos[] = 'C:\\xampp\\mysql\\bin\\'.$nombre.'.exe';
            foreach (glob('C:\\laragon\\bin\\mysql\\*\\bin\\'.$nombre.'.exe') ?: [] as $ruta) {
                $candidatos[] = $ruta;
            }
        } else {
            $candidatos = [
                '/usr/bin/'.$nombre,
                '/usr/local/bin/'.$nombre,
                '/usr/local/mysql/bin/'.$nombre,
                '/usr/local/mariadb/bin/'.$nombre,
            ];
        }

        foreach (array_unique($candidatos) as $candidato) {
            if (is_file($candidato)) {
                return $candidato;
            }
        }

        throw new RuntimeException(
            'No se encontro '.$nombre.'. Define RESPALDO_'.strtoupper($nombre).' en el .env con la ruta completa.'
        );
    }

    /**
     * @param  array{host: string, port: string, database: string, username: string, password: string}  $mysql
     */
    private function archivoCredenciales(array $mysql): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'respaldo_my_');

        if ($ruta === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de credenciales.');
        }

        $contenido = "[client]\n"
            .'user='.$this->valorOpcion($mysql['username'])."\n"
            .'password='.$this->valorOpcion($mysql['password'])."\n"
            .'host='.$this->valorOpcion($mysql['host'])."\n"
            .'port='.$this->valorOpcion($mysql['port'])."\n";

        file_put_contents($ruta, $contenido);
        @chmod($ruta, 0600);

        return $ruta;
    }

    private function valorOpcion(string $valor): string
    {
        return '"'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], $valor).'"';
    }

    /**
     * @param  array<int, string>  $argumentos
     */
    private function mysql(string $binario, string $credenciales, array $argumentos): void
    {
        $proceso = new Process(array_merge(
            [$binario, '--defaults-extra-file='.$credenciales],
            $argumentos
        ));
        $proceso->setTimeout(120);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            throw new RuntimeException('mysql fallo: '.trim($proceso->getErrorOutput()));
        }
    }

    private function importar(string $binario, string $credenciales, string $base, string $sql): void
    {
        $entrada = fopen($sql, 'rb');
        if ($entrada === false) {
            throw new RuntimeException('No se pudo abrir el volcado para importar.');
        }

        try {
            $proceso = new Process([$binario, '--defaults-extra-file='.$credenciales, '--default-character-set=utf8mb4', $base]);
            $proceso->setTimeout(900);
            $proceso->setInput($entrada);
            $proceso->run();

            if (! $proceso->isSuccessful()) {
                throw new RuntimeException('No se pudo importar el respaldo: '.trim($proceso->getErrorOutput()));
            }
        } finally {
            fclose($entrada);
        }
    }

    /**
     * Comprueba la base restaurada con el cliente mysql.
     *
     * Se hace por el cliente y no por la conexion de Laravel para no leer
     * dentro de una transaccion abierta (en pruebas, RefreshDatabase).
     *
     * @return array{tablas: array<int, string>, filas: array<string, int>}
     */
    private function verificarRestauracion(string $binario, string $credenciales, string $base): array
    {
        $listado = $this->mysqlSalida($binario, $credenciales, [
            '-N', '-B', '-e',
            "SELECT table_name FROM information_schema.tables WHERE table_schema = '".$base."' ORDER BY table_name",
        ]);

        $tablas = array_values(array_filter(
            array_map('trim', explode("\n", $listado)),
            fn (string $tabla): bool => $tabla !== ''
        ));

        foreach (['users', 'migrations', 'animales'] as $esperada) {
            if (! in_array($esperada, $tablas, true)) {
                throw new RuntimeException('falta la tabla '.$esperada);
            }
        }

        $filas = [];
        foreach (['users', 'animales', 'migrations'] as $tabla) {
            $salida = $this->mysqlSalida($binario, $credenciales, [
                '-N', '-B', '-e',
                'SELECT COUNT(*) FROM `'.$base.'`.`'.$tabla.'`',
            ]);
            $filas[$tabla] = (int) trim($salida);
        }

        return ['tablas' => $tablas, 'filas' => $filas];
    }

    /**
     * @param  array<int, string>  $argumentos
     */
    private function mysqlSalida(string $binario, string $credenciales, array $argumentos): string
    {
        $proceso = new Process(array_merge(
            [$binario, '--defaults-extra-file='.$credenciales, '--default-character-set=utf8mb4'],
            $argumentos
        ));
        $proceso->setTimeout(120);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            throw new RuntimeException('mysql fallo: '.trim($proceso->getErrorOutput()));
        }

        return $proceso->getOutput();
    }
}
