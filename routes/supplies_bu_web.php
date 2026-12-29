<?php

use App\Http\Controllers\SuppliesBu\ApprovalAdminController;
use App\Http\Controllers\SuppliesBu\ApprovalL1Controller;
use App\Http\Controllers\SuppliesBu\BarangController;
use App\Http\Controllers\SuppliesBu\BerandaController;
use App\Http\Controllers\SuppliesBu\GrafikController;
use App\Http\Controllers\SuppliesBu\LaporanController;
use App\Http\Controllers\SuppliesBu\PengelolaController;
use App\Http\Controllers\SuppliesBu\PermintaanController;
use App\Http\Controllers\SuppliesBu\StokController;
use Illuminate\Support\Facades\Route;

// E-Supplies Bisnis Unit. Data dan aksesnya terpisah dari E-Supplies GA (/supplies). Hak akses: App\Support\SuppliesBuAkses
Route::middleware('auth')->group(function () {
    // Tujuan kotak E-Supplies di dashboard
    Route::get('/supplies', [BerandaController::class, 'pilih'])->name('supplies.beranda');

    Route::prefix('supplies-bu')->name('supplies-bu.')->middleware('supplies_bu.access')->group(function () {
        Route::get('/', [BerandaController::class, 'masuk'])->name('beranda');

        Route::middleware('supplies_bu.access:pemohon')->controller(PermintaanController::class)->group(function () {
            Route::get('/permintaan', 'index')->name('permintaan.index');
            Route::post('/permintaan', 'store')->name('permintaan.store');
            Route::post('/permintaan/{id}/batalkan', 'batalkan')->whereNumber('id')->name('permintaan.batalkan');
        });

        // Atasan: tanpa kolom akses, dicek dari atasan pemohon
        Route::prefix('approval/l1')->name('approval.l1.')->controller(ApprovalL1Controller::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('approve');
            Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('reject');
        });

        Route::middleware('supplies_bu.access:pengelola')->group(function () {
            Route::prefix('approval/admin')->name('approval.admin.')->controller(ApprovalAdminController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/{id}/approve', 'approve')->whereNumber('id')->name('approve');
                Route::post('/{id}/reject', 'reject')->whereNumber('id')->name('reject');
            });
            Route::prefix('stok')->name('stok.')->controller(StokController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::put('/{id}/minimum', 'minimum')->whereNumber('id')->name('minimum');
                Route::get('/{jenis}', 'form')->whereIn('jenis', ['awal', 'masuk'])->name('form');
                Route::post('/{jenis}', 'simpan')->whereIn('jenis', ['awal', 'masuk'])->name('simpan');
            });
            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
            Route::get('/laporan/grafik', [GrafikController::class, 'index'])->name('laporan.grafik');
            Route::get('/laporan/grafik/{id}', [GrafikController::class, 'area'])->whereNumber('id')->name('laporan.grafik.area');
        });

        Route::middleware('supplies_bu.access:superunit')->group(function () {
            Route::resource('barang', BarangController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::prefix('pengelola/{jenis}')->name('pengelola.')->whereIn('jenis', ['superadmin', 'admin'])
                ->controller(PengelolaController::class)->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
                });
        });
    });
});
