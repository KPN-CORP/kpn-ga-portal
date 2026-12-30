<?php

use App\Http\Controllers\OB\OB_AksesController;
use App\Http\Controllers\OB\OB_IzinController;
use App\Http\Controllers\OB\OB_KerjaanController;
use App\Http\Controllers\OB\OB_KpiController;
use App\Http\Controllers\OB\OB_LogController;
use App\Http\Controllers\OB\OB_MasterController;
use App\Http\Controllers\OB\OB_MonitorController;
use App\Http\Controllers\OB\OB_SabtuController;
use App\Http\Controllers\OB\OB_ShiftController;
use Illuminate\Support\Facades\Route;

// Modul Monitoring OB. Hak akses: kolom OB_user / OB_supervisor / OB_superadmin di tb_access_menu.
Route::middleware('auth')->group(function () {
    // Jangan membuat folder di public/ yang namanya sama dengan URL modul: Apache akan membuka foldernya (403)
    Route::get('/OB_beranda', [OB_MonitorController::class, 'beranda'])->name('OB_monitoring.index');

    // ---- OB ----
    Route::middleware('OB_access:user')->group(function () {
        Route::prefix('OB_shift')->name('OB_shift.')->controller(OB_ShiftController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/isi', 'isi')->name('isi');
            Route::post('/', 'store')->name('store');
        });

        Route::prefix('OB_log')->name('OB_log.')->controller(OB_LogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{log}', 'update')->whereNumber('log')->name('update');
            Route::delete('/{log}', 'destroy')->whereNumber('log')->name('destroy');
        });
    });

    // ---- Supervisor (superadmin OB ikut boleh) ----
    Route::middleware('OB_access:supervisor')->group(function () {
        Route::get('/OB_monitor', [OB_MonitorController::class, 'index'])->name('OB_monitor.index');

        Route::prefix('OB_izin')->name('OB_izin.')->controller(OB_IzinController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/penempatan', 'penempatan')->name('penempatan');
            Route::put('/jam-bawaan', 'jamBawaan')->name('jam.bawaan');
            Route::post('/jam', 'jamStore')->name('jam.store');
            Route::put('/jam/{jam}', 'jamUpdate')->whereNumber('jam')->name('jam.update');
            Route::delete('/jam/{jam}', 'jamDestroy')->whereNumber('jam')->name('jam.destroy');
            Route::post('/libur', 'liburStore')->name('libur.store');
            Route::delete('/libur/{tanggal}', 'liburDestroy')->where('tanggal', '\d{4}-\d{2}-\d{2}')->name('libur.destroy');
            Route::delete('/{izin}', 'destroy')->whereNumber('izin')->name('destroy');
        });

        Route::prefix('OB_sabtu')->name('OB_sabtu.')->controller(OB_SabtuController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/identitas', 'identitas')->name('identitas');
            Route::get('/{sabtu}/edit', 'edit')->whereNumber('sabtu')->name('edit');
            Route::put('/{sabtu}', 'update')->whereNumber('sabtu')->name('update');
            Route::delete('/{sabtu}', 'destroy')->whereNumber('sabtu')->name('destroy');
            Route::post('/{sabtu}/pekerjaan', 'tambahPekerjaan')->whereNumber('sabtu')->name('pekerjaan.store');
            Route::delete('/{sabtu}/pekerjaan/{pekerjaan}', 'hapusPekerjaan')->whereNumber(['sabtu', 'pekerjaan'])->name('pekerjaan.destroy');
            Route::post('/{sabtu}/foto', 'foto')->whereNumber('sabtu')->name('foto');
            Route::post('/{sabtu}/sync', 'sync')->whereNumber('sabtu')->name('sync');
            Route::get('/{sabtu}/pdf', 'pdf')->whereNumber('sabtu')->name('pdf');
        });

        Route::get('/OB_foto/{path}', [OB_SabtuController::class, 'lihatFoto'])
            ->where('path', '\d{4}/\d{2}/[A-Za-z0-9]+\.jpg')->name('OB_foto.show');

        Route::prefix('OB_kerjaan')->name('OB_kerjaan.')->controller(OB_KerjaanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/salin', 'salin')->name('salin');
            Route::get('/{kerjaan}/edit', 'edit')->whereNumber('kerjaan')->name('edit');
            Route::put('/{kerjaan}', 'update')->whereNumber('kerjaan')->name('update');
            Route::put('/{kerjaan}/petugas', 'petugas')->whereNumber('kerjaan')->name('petugas');
            Route::patch('/{kerjaan}/aktif', 'aktif')->whereNumber('kerjaan')->name('aktif');
            Route::delete('/{kerjaan}', 'destroy')->whereNumber('kerjaan')->name('destroy');
        });
    });

    // ---- Superadmin OB ----
    Route::middleware('OB_access:superadmin')->group(function () {
        // KPI kinerja OB hanya untuk superadmin OB
        Route::get('/OB_kpi', [OB_KpiController::class, 'index'])->name('OB_kpi.index');

        Route::prefix('OB_master')->name('OB_master.')->controller(OB_MasterController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/ga-kategori', 'gaKategori')->name('ga-kategori');
            Route::put('/kpi', 'kpi')->name('kpi');
            Route::put('/{jenis}/{id}', 'update')->whereNumber('id')->name('update');
            Route::delete('/{jenis}/{id}', 'destroy')->whereNumber('id')->name('destroy');
        });

        Route::prefix('OB_akses')->name('OB_akses.')->controller(OB_AksesController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::delete('/{user}', 'destroy')->whereNumber('user')->name('destroy');
        });
    });
});
