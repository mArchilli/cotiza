<?php

use App\Http\Controllers\Admin\ImportacionController;
use App\Http\Controllers\Admin\PreciarioController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'rol:superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => Inertia::render('Admin/Panel'))->name('panel');

    Route::controller(PreciarioController::class)->group(function () {
        Route::get('preciarios', 'index')->name('preciarios');
        Route::post('versiones/{version}/vigente', 'marcarVigente')->name('versiones.vigente');
        Route::delete('versiones/{version}', 'eliminar')->name('versiones.eliminar');
    });

    Route::controller(ImportacionController::class)->prefix('importaciones')->name('importaciones.')->group(function () {
        Route::get('crear', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{importacion}/configurar', 'configurar')->name('configurar');
        Route::patch('{importacion}/configurar', 'guardarConfiguracion')->name('guardar-configuracion');
        Route::get('{importacion}', 'show')->name('show');
        Route::patch('{importacion}/decisiones', 'decisiones')->name('decisiones');
        Route::post('{importacion}/confirmar', 'confirmar')->name('confirmar');
        Route::delete('{importacion}', 'descartar')->name('descartar');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
