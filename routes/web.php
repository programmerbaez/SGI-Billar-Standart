<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\ConfiguracionComercialController;
use App\Http\Controllers\FinanzasController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\MesaController;
use App\Http\Controllers\PlanoController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Middleware\RecoveryNoCache;
use Illuminate\Support\Facades\Route;

Route::view('/', 'portada')->name('portada');

Route::middleware('guest')->group(function () {
    Route::view('/ingresar', 'login')->name('login');
    Route::post('/ingresar', [AccesoController::class, 'entrar'])->middleware('throttle:8,1')->name('entrar');
    Route::prefix('recuperar-clave')->middleware(RecoveryNoCache::class)->group(function () {
        Route::get('/', [PasswordRecoveryController::class, 'create'])->name('password.request');
        Route::post('/', [PasswordRecoveryController::class, 'store'])->name('password.email');
        Route::get('/codigo', [PasswordRecoveryController::class, 'code'])->name('password.code');
        Route::post('/codigo', [PasswordRecoveryController::class, 'verify'])->middleware('throttle:recovery-verify')->name('password.verify');
        Route::post('/reenviar', [PasswordRecoveryController::class, 'resend'])->middleware('throttle:recovery-resend')->name('password.resend');
        Route::get('/nueva', [PasswordRecoveryController::class, 'edit'])->name('password.reset');
        Route::post('/nueva', [PasswordRecoveryController::class, 'update'])->name('password.update');
    });
});
Route::post('/salir', [AccesoController::class, 'salir'])->middleware('auth')->name('salir');

Route::middleware(['auth', 'session.current', 'rol:admin,mesero'])->group(function () {
    Route::get('/planos/operativo', [PlanoController::class, 'operativo'])->name('planos.operativo');
    Route::get('/tablero', [MesaController::class, 'index'])->name('tablero');
    Route::get('/tablero/datos', [MesaController::class, 'datos'])->name('tablero.datos');
    Route::post('/mesas/{mesa}/abrir', [MesaController::class, 'abrir'])->name('mesas.abrir');
    Route::get('/cuentas/{cuenta}', [MesaController::class, 'ver'])->name('cuentas.ver');
    Route::post('/cuentas/{cuenta}/partidas', [MesaController::class, 'partidas'])->name('cuentas.partidas');
    Route::post('/cuentas/{cuenta}/pedidos', [MesaController::class, 'pedido'])->name('cuentas.pedido');
    Route::post('/cuentas/{cuenta}/cronometro', [MesaController::class, 'cronometro'])->name('cuentas.cronometro');
    Route::post('/cuentas/{cuenta}/transferir', [MesaController::class, 'transferir'])->name('cuentas.transferir');
    Route::post('/cuentas/{cuenta}/precuenta', [CobroController::class, 'preparar'])->name('cuentas.preparar');
    Route::get('/cuentas/{cuenta}/tirilla', [CobroController::class, 'tirilla'])->name('cuentas.tirilla');
    Route::post('/cuentas/{cuenta}/pagar', [CobroController::class, 'pagar'])->name('cuentas.pagar');
});

Route::prefix('admin')->middleware(['auth', 'session.current', 'rol:admin'])->group(function () {
    Route::get('/establecimiento', [ConfiguracionComercialController::class, 'edit'])->name('establecimiento');
    Route::put('/establecimiento', [ConfiguracionComercialController::class, 'update'])->name('establecimiento.actualizar');
    Route::get('/planos/editor/{plano?}', [PlanoController::class, 'editor'])->name('planos.editor');
    Route::post('/planos', [PlanoController::class, 'create'])->name('planos.create');
    Route::post('/planos/{plano}/activar', [PlanoController::class, 'activate'])->name('planos.activate');
    Route::post('/planos/{plano}/mover-mesa', [PlanoController::class, 'moveMesa'])->name('planos.move-mesa');
    Route::get('/planos/{plano}', [PlanoController::class, 'show'])->name('planos.show');
    Route::put('/planos/{plano}', [PlanoController::class, 'update'])->name('planos.update');
    Route::post('/detalles/{detalle}/anular', [MesaController::class, 'anular'])->name('detalles.anular');
    Route::post('/cuentas/{cuenta}/cancelar', [MesaController::class, 'cancelar'])->name('cuentas.cancelar');
    Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario');
    Route::post('/productos', [InventarioController::class, 'crear'])->name('productos.crear');
    Route::put('/productos/{producto}', [InventarioController::class, 'editar'])->name('productos.editar');
    Route::delete('/productos/{producto}', [InventarioController::class, 'archivar'])->name('productos.archivar');
    Route::post('/productos/{producto}/movimientos', [InventarioController::class, 'movimiento'])->name('productos.movimiento');
    Route::get('/gestion', [GestionController::class, 'index'])->name('gestion');
    Route::post('/mesas', [GestionController::class, 'crearMesa'])->name('gestion.mesa');
    Route::put('/mesas/{mesa}', [GestionController::class, 'editarMesa'])->name('gestion.mesa.editar');
    Route::post('/usuarios', [GestionController::class, 'crearUsuario'])->name('gestion.usuario');
    Route::put('/usuarios/{usuario}', [GestionController::class, 'editarUsuario'])->name('gestion.usuario.editar');
    Route::get('/finanzas', [FinanzasController::class, 'index'])->name('finanzas');
    Route::post('/gastos', [FinanzasController::class, 'gasto'])->name('gastos.crear');
    Route::get('/caja', [FinanzasController::class, 'caja'])->name('caja');
    Route::post('/caja/abrir', [FinanzasController::class, 'abrir'])->name('caja.abrir');
    Route::post('/caja/{turno}/cerrar', [FinanzasController::class, 'cerrar'])->name('caja.cerrar');
});
