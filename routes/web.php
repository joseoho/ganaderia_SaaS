<?php

use App\Http\Controllers\AnimalController;
use App\Http\Controllers\AnimalEtiquetaController;
use App\Http\Controllers\AnimalQrController;
use App\Http\Controllers\ArrimeLecheController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AvesController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\ControlLecheroController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\ExportacionController;
use App\Http\Controllers\GastosController;
use App\Http\Controllers\GenealogiController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InventarioInsumoController;
use App\Http\Controllers\LaborPotreroController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MovilizacionController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\PalpadoController;
use App\Http\Controllers\PartoController;
use App\Http\Controllers\PastoreoController;
use App\Http\Controllers\PlataformaController;
use App\Http\Controllers\PotreroController;
use App\Http\Controllers\ProduccionCarneController;
use App\Http\Controllers\ProduccionLecheController;
use App\Http\Controllers\ProduccionTanqueController;
use App\Http\Controllers\RegistroVacunaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ReporteLecheTanqueController;
use App\Http\Controllers\ReproduccionController;
use App\Http\Controllers\ResumenController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\TasaCambioController;
use App\Http\Controllers\TratamientoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Portada: redirige al panel si hay sesion y al login si no.
//
// NO se usa la vista `welcome` de Laravel: pide `resources/css/app.css`, que es
// Tailwind v4 y no esta en los inputs de Vite (la interfaz de este proyecto es
// Bootstrap), asi que en produccion devolvia un error 500. Era el unico test en
// rojo de la suite. Si algun dia se quiere una portada publica de verdad, se
// crea una vista propia y se cambia solo esta ruta.
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('inicio');

// =============================
//   AUTENTICACIÓN
// Alta publica de ganaderias. Las rutas existen siempre, pero el middleware
// `registro-abierto` responde 404 si REGISTRO_PUBLICO esta desactivado; asi el
// interruptor se decide en cada peticion (y se puede probar) en vez de al
// arrancar la aplicacion. El limite de intentos frena las altas automatizadas.
Auth::routes(['register' => false, 'verify' => true]);

Route::get('register', [RegisterController::class, 'showRegistrationForm'])
    ->middleware(['guest', 'registro-abierto'])
    ->name('register');

Route::post('register', [RegisterController::class, 'register'])
    ->middleware(['guest', 'registro-abierto', 'throttle:10,1']);

// El middleware se declara en la ruta (estilo Laravel 11+) en lugar del
// constructor del controlador, que es la forma antigua.
//
// `verified` en /home es lo que cierra el circulo: recien registrado, el usuario
// cae en /home y desde ahi se le manda a verificar el correo.
Route::get('/home', [HomeController::class, 'index'])
    ->middleware(['auth', 'usuario-activo', 'auth.session', 'verified', 'tenant'])
    ->name('home');

// =============================
//   RUTAS PROTEGIDAS
// =============================
// `solo-admin` limita los borrados (verbo DELETE) al administrador de la
// ganaderia; el resto del panel queda abierto al operario.
Route::middleware(['auth', 'usuario-activo', 'auth.session', 'verified', 'tenant', 'suscripcion', 'solo-admin'])->group(function () {

    Route::resource('notificaciones', NotificacionController::class)
        ->parameters(['notificaciones' => 'notificacion']);

    // Baja el contador del menú: marca como leídos los avisos del usuario.
    Route::post('notificaciones/leer-todas', [NotificacionController::class, 'marcarTodasLeidas'])
        ->name('notificaciones.leer.todas');
    // =============================
    //   ETIQUETAS QR
    // =============================
    Route::get('/animales/etiquetas', [AnimalEtiquetaController::class, 'index'])
        ->name('animales.etiquetas');

    Route::post('/animales/etiquetas/generar', [AnimalEtiquetaController::class, 'generar'])
        ->name('animales.etiquetas.generar');

    Route::resource('animales', AnimalController::class)
        ->parameters(['animales' => 'animal']);

    // Compras, ventas y gastos son DINERO: solo con el permiso `dinero.ver`
    // (ver la matriz en app/Support/MatrizDePermisos.php).
    Route::resource('compras', CompraController::class)
        ->parameters(['compras' => 'compra'])
        ->middleware('can:dinero.ver');

    Route::resource('ventas', VentaController::class)
        ->parameters(['ventas' => 'venta'])
        ->middleware('can:dinero.ver');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // =============================
    //   SUSCRIPCIÓN Y COBRO
    // =============================
    // El estado lo ve cualquiera de la finca (también cuando está vencida: es la
    // pantalla a la que se redirige). Subir el pago, solo el administrador: es
    // dinero y compromete a la finca.
    Route::get('suscripcion', [SuscripcionController::class, 'index'])->name('suscripcion.index');
    Route::post('suscripcion/pagos', [SuscripcionController::class, 'storePago'])
        ->middleware('can:usuarios.gestionar')
        ->name('suscripcion.pagos.store');

    // Vaciar los datos de ejemplo de una ganaderia demo. Es un borrado masivo:
    // la comprobacion de permiso va dentro del controlador (`registros.eliminar`)
    // porque ademas exige que la ganaderia este marcada como demo.
    Route::post('demo/vaciar', [DemoController::class, 'vaciar'])->name('demo.vaciar');

    // =============================
    //   USUARIOS DE LA GANADERIA
    // =============================
    // Alta, cambio de rol y activacion/desactivacion de la gente. No hay
    // `destroy` a proposito: las cuentas se desactivan, porque el historico
    // (quien registro una venta, quien hizo un pesaje) apunta a ellas.
    Route::middleware('can:usuarios.gestionar')->group(function () {
        Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy']);
        Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])
            ->name('usuarios.estado');
    });

    // Bitacora de cambios: solo el administrador de la finca.
    Route::middleware('can:auditoria.ver')->group(function () {
        Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
    });

    // Genealogia: modulo opcional. Si la finca lo apaga, responde 404.
    Route::resource('genealogia', GenealogiController::class)
        ->parameters(['genealogia' => 'genealogium'])
        ->middleware('modulo:genealogia');

    // Fase 5: libro unico de ingresos y egresos.
    Route::middleware('can:dinero.ver')->group(function () {
        Route::get('movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
        Route::post('movimientos', [MovimientoController::class, 'store'])
            ->middleware('can:usuarios.gestionar')
            ->name('movimientos.store');
        Route::delete('movimientos/{movimiento}', [MovimientoController::class, 'destroy'])
            ->middleware('solo-admin')
            ->name('movimientos.destroy');
    });
    // Fase 4: tasas de cambio (lo administra el dueno).
    Route::middleware('can:usuarios.gestionar')->group(function () {
        Route::get('tasas', [TasaCambioController::class, 'index'])->name('tasas.index');
        Route::post('tasas', [TasaCambioController::class, 'store'])->name('tasas.store');
        Route::delete('tasas/{tasa}', [TasaCambioController::class, 'destroy'])->name('tasas.destroy');
    });
    // Fase 7: resumen diario y exportacion a Excel.
    Route::get('resumen', [ResumenController::class, 'index'])->name('resumen.index');
    Route::get('exportar/{tipo}', [ExportacionController::class, 'descargar'])->name('exportar');
    // Fase 6: aves (galpones, lotes y parte diario). Modulo opcional por finca.
    Route::middleware('modulo:aves')->group(function () {
        Route::get('aves', [AvesController::class, 'index'])->name('aves.index');
        Route::get('aves/nuevo', [AvesController::class, 'create'])->name('aves.create');
        Route::post('aves', [AvesController::class, 'store'])->name('aves.store');
        Route::get('aves/{lote}', [AvesController::class, 'show'])->name('aves.show');
        Route::post('aves/{lote}/parte', [AvesController::class, 'registrar'])->name('aves.registrar');
        Route::post('aves/{lote}/cerrar', [AvesController::class, 'cerrar'])->name('aves.cerrar');
        Route::delete('aves/{lote}', [AvesController::class, 'destroy'])
            ->middleware('solo-admin')
            ->name('aves.destroy');
    });
    // Fase 3: ganado por negocio («a partir pasto»). Modulo opcional por finca.
    Route::middleware('modulo:pastoreo')->group(function () {
        Route::get('pastoreos', [PastoreoController::class, 'index'])->name('pastoreos.index');
        Route::get('pastoreos/nuevo', [PastoreoController::class, 'create'])->name('pastoreos.create');
        Route::post('pastoreos', [PastoreoController::class, 'store'])->name('pastoreos.store');
        Route::get('pastoreos/{pastoreo}', [PastoreoController::class, 'show'])->name('pastoreos.show');
        Route::post('pastoreos/{pastoreo}/animales', [PastoreoController::class, 'agregarAnimales'])->name('pastoreos.agregar');
        Route::post('pastoreos/{pastoreo}/cerrar', [PastoreoController::class, 'cerrar'])->name('pastoreos.cerrar');
        Route::post('pastoreos/animales/{pastoreoAnimal}/salida', [PastoreoController::class, 'salida'])->name('pastoreos.salida');
        Route::delete('pastoreos/{pastoreo}', [PastoreoController::class, 'destroy'])
            ->middleware('solo-admin')
            ->name('pastoreos.destroy');
    });
    // Fase 2C: arrime de leche (entrega a la empresa y su cobro). Es dinero.
    Route::middleware('can:dinero.ver')->group(function () {
        Route::get('leche/arrime', [ArrimeLecheController::class, 'index'])->name('leche.arrime.index');
        Route::post('leche/arrime', [ArrimeLecheController::class, 'store'])->name('leche.arrime.store');
        Route::post('leche/arrime/{entrega}/cobrar', [ArrimeLecheController::class, 'cobrar'])->name('leche.arrime.cobrar');
        Route::delete('leche/arrime/{entrega}', [ArrimeLecheController::class, 'destroy'])->name('leche.arrime.destroy');
    });
    // Fase 2B: control lechero (pesaje por vaca 2-4 veces al mes).
    Route::get('leche/control', [ControlLecheroController::class, 'index'])->name('leche.control.index');
    Route::get('leche/control/nuevo', [ControlLecheroController::class, 'crear'])->name('leche.control.crear');
    Route::post('leche/control', [ControlLecheroController::class, 'store'])->name('leche.control.store');
    Route::get('leche/control/{fecha}', [ControlLecheroController::class, 'show'])->name('leche.control.show');
    // Fase 2A: la leche se mide por tanque, una fila por turno.
    Route::get('leche/tanque', [ProduccionTanqueController::class, 'index'])->name('leche.tanque.index');
    Route::post('leche/tanque', [ProduccionTanqueController::class, 'store'])->name('leche.tanque.store');
    Route::delete('leche/tanque/{tanque}', [ProduccionTanqueController::class, 'destroy'])->name('leche.tanque.destroy');
    // Fase 1: lo que el agronomo usa a diario.
    Route::get('palpados', [PalpadoController::class, 'index'])->name('palpados.index');
    Route::post('palpados', [PalpadoController::class, 'store'])->name('palpados.store');
    Route::delete('palpados/{palpado}', [PalpadoController::class, 'destroy'])->name('palpados.destroy');

    Route::get('partos', [PartoController::class, 'index'])->name('partos.index');
    Route::post('partos', [PartoController::class, 'store'])->name('partos.store');
    Route::post('partos/{parto}/destetar', [PartoController::class, 'destetar'])->name('partos.destetar');
    Route::delete('partos/{parto}', [PartoController::class, 'destroy'])->name('partos.destroy');

    Route::post('potreros/{potrero}/labores', [LaborPotreroController::class, 'store'])->name('labores.store');
    Route::delete('labores/{labor}', [LaborPotreroController::class, 'destroy'])->name('labores.destroy');
    // Lotes de animales (ordeno, escotero, vaquera, levante...).
    Route::get('lotes', [LoteController::class, 'index'])->name('lotes.index');
    Route::post('lotes', [LoteController::class, 'store'])->name('lotes.store');
    Route::put('lotes/{lote}', [LoteController::class, 'update'])->name('lotes.update');
    Route::delete('lotes/{lote}', [LoteController::class, 'destroy'])->name('lotes.destroy');

    // Configuracion de la finca: que modulos opcionales se usan.
    Route::middleware('can:usuarios.gestionar')->group(function () {
        Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
        Route::put('configuracion', [ConfiguracionController::class, 'actualizar'])->name('configuracion.actualizar');
    });

    Route::resource('inventario', InventarioInsumoController::class)
        ->parameters(['inventario' => 'inventario']);

    Route::resource('movilizaciones', MovilizacionController::class)
        ->parameters(['movilizaciones' => 'movilizacione']);

    Route::resource('produccion', ProduccionCarneController::class)
        ->parameters(['produccion' => 'produccion']);

    Route::resource('produccion_leche', ProduccionLecheController::class)
        ->parameters(['produccion_leche' => 'produccion_leche']);

    Route::resource('registro_vacunas', RegistroVacunaController::class)
        ->parameters(['registro_vacunas' => 'registro_vacuna']);

    Route::resource('reproduccion', ReproduccionController::class)
        ->parameters(['reproduccion' => 'reproduccion']);

    Route::resource('tratamientos', TratamientoController::class)
        ->parameters(['tratamientos' => 'tratamiento']);

    Route::resource('potreros', PotreroController::class);

    Route::post('potreros/{id}/asignar', [PotreroController::class, 'asignarAnimales'])
        ->name('potreros.asignar');

    Route::post('potreros/{id}/salida', [PotreroController::class, 'salidaAnimales'])
        ->name('potreros.salida');

    Route::resource('gastos', GastosController::class)
        ->middleware('can:dinero.ver');

    // =============================
    //   REPORTES
    // =============================
    Route::get('reporte-general', [ReporteController::class, 'index'])
        ->name('reporte.general');

    Route::get('reporte-general/animal', [ReporteController::class, 'seleccionarAnimal'])
        ->name('reporte.general.animal.select');

    Route::get('reporte-general/animal/generar', [ReporteController::class, 'porAnimal'])
        ->name('reporte.general.animal');

    Route::get('reporte-porfecha', [ReporteController::class, 'porFechas'])
        ->name('reporte.porfechas');

    // Reportes generales
    Route::get('reportes', [ReporteController::class, 'index'])->name('reportes.index');

    // Reporte animales en potreros
    Route::get('reportes/potreros', [ReporteController::class, 'reportePotreros'])->name('reportes.potreros');
    Route::get('reportes/potreros/generar', [ReporteController::class, 'generarPotreros'])->name('reportes.potreros.generar');

    // Reportes de DINERO: mismo permiso que las pantallas de las que salen.
    // Los de produccion, potreros y animales no son dinero y quedan abiertos.
    Route::get('reportes/compras', [ReporteController::class, 'reporteCompras'])->name('reportes.compras')->middleware('can:dinero.ver');
    Route::get('reportes/compras/generar', [ReporteController::class, 'generarCompras'])->name('reportes.compras.generar')->middleware('can:dinero.ver');

    Route::get('reportes/gastos', [ReporteController::class, 'reporteGastos'])->name('reportes.gastos')->middleware('can:dinero.ver');
    Route::get('reportes/gastos/generar', [ReporteController::class, 'generarGastos'])->name('reportes.gastos.generar')->middleware('can:dinero.ver');

    // Reporte ventas
    Route::get('reportes/ventas', [ReporteController::class, 'reporteVentas'])->name('reportes.ventas')->middleware('can:dinero.ver');
    Route::get('reportes/ventas/generar', [ReporteController::class, 'generarVentas'])->name('reportes.ventas.generar')->middleware('can:dinero.ver');

    // Reporte producción carne
    Route::get('reportes/carne', [ReporteController::class, 'reporteCarne'])->name('reportes.carne');
    Route::get('reportes/carne/generar', [ReporteController::class, 'generarCarne'])->name('reportes.carne.generar');

    // Reporte producción leche
    Route::get('reportes/leche', [ReporteController::class, 'reporteLeche'])->name('reportes.leche');
    // Reporte de leche del tanque: produccion, controles y arrime del mes.
    Route::get('reportes/leche-tanque', [ReporteLecheTanqueController::class, 'index'])
        ->middleware('can:reportes.ver')
        ->name('reportes.leche_tanque');
    Route::get('reportes/leche/generar', [ReporteController::class, 'generarLeche'])->name('reportes.leche.generar');

    // Reporte Financiero
    Route::get('reportes/financiero', [ReporteController::class, 'reporteFinanciero'])
        ->name('reportes.financiero')
        ->middleware('can:dinero.ver');

    // =============================
    //   QR DE ANIMALES
    // =============================
    Route::get('animales/{animal}/qr', [AnimalController::class, 'qr'])
        ->name('animales.qr');

    Route::get('animal/qr/{id}', [AnimalQrController::class, 'show'])
        ->name('animal.qr.show');

    // =============================
    //   QR PARA EDITAR LOS DATOS DEL ANIMAL
    // =============================

    Route::get('animal/qr/{id}/editar-todo', [AnimalQrController::class, 'editarTodo'])
        ->name('animal.qr.editar.todo');

    Route::post('animal/qr/{id}/actualizar-todo', [AnimalQrController::class, 'actualizarTodo'])
        ->name('animal.qr.actualizar.todo');

    // //////dashboad reportes
    Route::get('dashboard-reportes', [ReporteController::class, 'dashboard'])
        ->name('reportes.dashboard');

    // /////Import Controller
    // La importacion escribe en masa y puede PISAR datos (animales por codigo):
    // exige `datos.importar`, que hoy solo tiene el administrador.
    Route::prefix('importar')->middleware('can:datos.importar')->group(function () {

        // Dashboard de importación
        Route::get('/', [ImportController::class, 'index'])->name('import.index');

        // Animales
        Route::get('/animales', [ImportController::class, 'animalesForm'])->name('import.animales.form');
        Route::post('/animales/upload', [ImportController::class, 'animalesUpload'])->name('import.animales.upload');
        Route::post('/animales/preview', [ImportController::class, 'animalesPreview'])->name('import.animales.preview');
        Route::post('/animales/import', [ImportController::class, 'animalesImport'])->name('import.animales.import');

        // Producción: DOS pantallas, una por tipo.
        //
        // Antes era una sola que adivinaba por fila si aquello era leche o carne.
        // Al separarlas, cada tabla tiene sus propias columnas obligatorias y ya
        // no hay que rellenar media plantilla con celdas vacías.
        Route::prefix('produccion/{tipo}')
            ->whereIn('tipo', ['leche', 'carne'])
            ->group(function () {
                Route::get('/', [ImportController::class, 'produccionForm'])->name('import.produccion.form');
                Route::post('/upload', [ImportController::class, 'produccionUpload'])->name('import.produccion.upload');
                Route::post('/preview', [ImportController::class, 'produccionPreview'])->name('import.produccion.preview');
                Route::post('/import', [ImportController::class, 'produccionImport'])->name('import.produccion.import');
            });

        // Compras
        Route::get('/compras', [ImportController::class, 'comprasForm'])->name('import.compras.form');
        Route::post('/compras/upload', [ImportController::class, 'comprasUpload'])->name('import.compras.upload');
        Route::post('/compras/preview', [ImportController::class, 'comprasPreview'])->name('import.compras.preview');
        Route::post('/compras/import', [ImportController::class, 'comprasImport'])->name('import.compras.import');

        // Ventas
        Route::get('/ventas', [ImportController::class, 'ventasForm'])->name('import.ventas.form');
        Route::post('/ventas/upload', [ImportController::class, 'ventasUpload'])->name('import.ventas.upload');
        Route::post('/ventas/preview', [ImportController::class, 'ventasPreview'])->name('import.ventas.preview');
        Route::post('/ventas/import', [ImportController::class, 'ventasImport'])->name('import.ventas.import');
    });
}); // ← ESTE ES EL ÚNICO CIERRE CORRECTO

// =============================
//   PLATAFORMA (el operador que cobra)
// =============================
// Fuera del grupo de la finca a proposito: el operador no tiene ganaderia, asi
// que no pasa por `tenant` ni por la comprobacion de suscripcion.
Route::middleware(['auth', 'usuario-activo', 'auth.session', 'verified', 'can:plataforma.ver_pagos'])
    ->prefix('plataforma')
    ->name('plataforma.')
    ->group(function () {
        Route::get('pagos', [PlataformaController::class, 'pagos'])->name('pagos');
        Route::get('planes', [PlataformaController::class, 'planes'])->name('planes');
        Route::put('planes/{plan}', [PlataformaController::class, 'actualizarPlan'])
            ->middleware('can:plataforma.editar_planes')
            ->name('planes.update');
        Route::get('pagos/{pago}/comprobante', [PlataformaController::class, 'comprobante'])->name('comprobante');
        Route::post('pagos/{pago}/aprobar', [PlataformaController::class, 'aprobar'])->name('aprobar');
        Route::post('pagos/{pago}/rechazar', [PlataformaController::class, 'rechazar'])->name('rechazar');
    });
