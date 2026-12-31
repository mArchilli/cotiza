<?php

use App\Enums\Rol;
use App\Http\Controllers\Admin\ContratistaController;
use App\Http\Controllers\Admin\ImportacionController;
use App\Http\Controllers\Admin\PreciarioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PresupuestoAjusteController;
use App\Http\Controllers\PresupuestoAprobacionController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\PresupuestoExportacionController;
use App\Http\Controllers\PresupuestoHonorariosController;
use App\Http\Controllers\PresupuestoItemController;
use App\Http\Controllers\PresupuestoPreciarioController;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

// Las rutas de contratistas nunca alcanzan al superadmin.
Route::bind('contratista', fn (string $id) => User::where('rol', Rol::Contratista)->findOrFail($id));

Route::middleware(['auth', 'rol:superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => Inertia::render('Admin/Panel'))->name('panel');

    Route::controller(ContratistaController::class)->prefix('contratistas')->group(function () {
        Route::get('/', 'index')->name('contratistas');
        Route::get('crear', 'create')->name('contratistas.create');
        Route::post('/', 'store')->middleware('envio-unico')->name('contratistas.store');
        Route::get('{contratista}', 'edit')->name('contratistas.edit');
        Route::put('{contratista}', 'update')->name('contratistas.update');
        Route::post('{contratista}/invitacion', 'invitar')->name('contratistas.invitar');
        Route::post('{contratista}/desactivar', 'desactivar')->name('contratistas.desactivar');
        Route::post('{contratista}/reactivar', 'reactivar')->name('contratistas.reactivar');
    });

    Route::controller(PreciarioController::class)->group(function () {
        Route::get('preciarios', 'index')->name('preciarios');
        Route::post('versiones/{version}/vigente', 'marcarVigente')->name('versiones.vigente');
        Route::delete('versiones/{version}', 'eliminar')->name('versiones.eliminar');
    });

    Route::controller(ImportacionController::class)->prefix('importaciones')->name('importaciones.')->group(function () {
        Route::get('crear', 'create')->name('create');
        Route::post('/', 'store')->middleware('envio-unico')->name('store');
        Route::get('{importacion}/configurar', 'configurar')->name('configurar');
        Route::patch('{importacion}/configurar', 'guardarConfiguracion')->name('guardar-configuracion');
        Route::get('{importacion}', 'show')->name('show');
        Route::patch('{importacion}/decisiones', 'decisiones')->name('decisiones');
        Route::post('{importacion}/confirmar', 'confirmar')->middleware('envio-unico')->name('confirmar');
        Route::delete('{importacion}', 'descartar')->name('descartar');
    });
});

// "envio-unico" va en todo lo que crea registros: repetirlo no duplica nada.
// El acceso a cada presupuesto lo decide PresupuestoPolicy.
Route::middleware('auth')->controller(PresupuestoController::class)->prefix('presupuestos')->name('presupuestos.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('crear', 'create')->name('create');
    Route::post('/', 'store')->middleware('envio-unico')->name('store');
    Route::get('{presupuesto}', 'show')->name('show');
    Route::get('{presupuesto}/editar', 'edit')->name('edit');
    Route::get('{presupuesto}/vista-previa', 'vistaPrevia')->name('vista-previa');
    Route::put('{presupuesto}', 'update')->name('update');
    Route::post('{presupuesto}/duplicar', 'duplicar')->middleware('envio-unico')->name('duplicar');
    Route::delete('{presupuesto}', 'destroy')->name('destroy');
});

Route::middleware('auth')->middleware('solo-modo:preciario')->controller(PresupuestoPreciarioController::class)->prefix('presupuestos/{presupuesto}/preciario')->name('presupuestos.preciario.')->group(function () {
    Route::get('vista-previa', 'vistaPrevia')->name('vista-previa');
    Route::post('/', 'aplicar')->name('aplicar');
});

Route::middleware('auth')->prefix('presupuestos/{presupuesto}')->name('presupuestos.')->group(function () {
    Route::post('aprobar', [PresupuestoAprobacionController::class, 'aprobar'])->name('aprobar');
    Route::post('reabrir', [PresupuestoAprobacionController::class, 'reabrir'])->name('reabrir');
    Route::get('pdf', [PresupuestoExportacionController::class, 'pdf'])->name('pdf');
    Route::get('excel', [PresupuestoExportacionController::class, 'excel'])->name('excel');
    Route::get('ajuste', [PresupuestoAjusteController::class, 'probar'])->name('ajuste.probar');
    Route::post('ajuste', [PresupuestoAjusteController::class, 'aplicar'])->name('ajuste.aplicar');
    Route::delete('ajuste', [PresupuestoAjusteController::class, 'quitar'])->name('ajuste.quitar');
    Route::get('honorarios', [PresupuestoHonorariosController::class, 'probar'])->name('honorarios.probar');
    Route::post('honorarios', [PresupuestoHonorariosController::class, 'aplicar'])->name('honorarios.aplicar');
    Route::delete('honorarios', [PresupuestoHonorariosController::class, 'quitar'])->name('honorarios.quitar');
});

// Editor de ítems: responde JSON. {item} se busca dentro del presupuesto.
Route::middleware('auth')->controller(PresupuestoItemController::class)->prefix('presupuestos/{presupuesto}')->name('presupuestos.')->scopeBindings()->group(function () {
    Route::delete('items/{item}', 'destroy')->name('items.destroy');

    Route::middleware('solo-modo:preciario')->group(function () {
        Route::get('catalogo', 'catalogo')->middleware('throttle:catalogo')->name('catalogo');
        Route::post('items', 'store')->middleware('envio-unico')->name('items.store');
        Route::post('items/libre', 'libre')->middleware('envio-unico')->name('items.libre');
        Route::patch('items/{item}', 'update')->name('items.update');
        Route::post('items/{item}/revisado', 'revisado')->name('items.revisado');
    });

    // Cargados a mano. La posición es el destino: repetirlo deja todo igual.
    Route::middleware('solo-modo:manual')->group(function () {
        Route::get('items/manual/cuenta', 'cuentaManual')->name('items.manual.cuenta');
        Route::post('items/manual', 'agregarManual')->middleware('envio-unico')->name('items.manual');
        Route::patch('items/{item}/manual', 'actualizarManual')->name('items.manual.update');
        Route::patch('items/{item}/posicion', 'mover')->name('items.posicion');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
