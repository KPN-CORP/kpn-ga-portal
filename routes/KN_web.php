<?php

use App\Http\Controllers\KN\KN_AksesController;
use App\Http\Controllers\KN\KN_ApprovalController;
use App\Http\Controllers\KN\KN_BerkasController;
use App\Http\Controllers\KN\KN_DrafController;
use App\Http\Controllers\KN\KN_PengajuanController;
use App\Http\Controllers\KN\KN_ProsesController;
use Illuminate\Support\Facades\Route;

// Modul Kartu Nama. Hak akses: kolom KN_user / KN_admin / KN_superadmin di tb_access_menu, KN_dash di tb_access_dash.
// Jangan membuat folder di public/ yang namanya sama dengan URL modul: Apache akan membuka foldernya (403)
Route::middleware('auth')->group(function () {
    Route::get('/KN_beranda', [KN_PengajuanController::class, 'beranda'])->name('KN_beranda');

    // Gambar & detail: haknya dicek per data di controller
    Route::prefix('KN_berkas')->name('KN_berkas.')->controller(KN_BerkasController::class)->group(function () {
        Route::get('/font/{font}/{tebal}', 'font')->whereIn('tebal', ['400', '700'])->name('font');
        Route::get('/draf/{draf}/{kolom}', 'draf')->whereNumber('draf')->name('draf');
        Route::get('/pengajuan/{pengajuan}/{kunci}', 'pengajuan')->whereNumber('pengajuan')->name('pengajuan');
    });

    Route::prefix('KN_pengajuan')->name('KN_pengajuan.')->controller(KN_PengajuanController::class)->group(function () {
        Route::middleware('KN_access:user')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/buat', 'pilih')->name('pilih');
            Route::get('/buat/{draf}', 'create')->whereNumber('draf')->name('create');
            Route::post('/buat/{draf}', 'store')->whereNumber('draf')->name('store');
            Route::get('/{pengajuan}/ubah', 'edit')->whereNumber('pengajuan')->name('edit');
            Route::put('/{pengajuan}', 'update')->whereNumber('pengajuan')->name('update');
            Route::post('/qr', 'qr')->middleware('throttle:120,1')->name('qr');
        });
        // Pemilik tetap bisa menyelesaikan pengajuannya walau aksesnya sudah dicabut
        Route::get('/{pengajuan}', 'show')->whereNumber('pengajuan')->name('show');
        Route::post('/{pengajuan}/batal', 'batal')->whereNumber('pengajuan')->name('batal');
        Route::post('/{pengajuan}/terima', 'terima')->whereNumber('pengajuan')->name('terima');
    });

    // ---- Atasan L1: tanpa kolom akses, dicek dari approver_id ----
    Route::prefix('KN_approval')->name('KN_approval.')->controller(KN_ApprovalController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{pengajuan}', 'putuskan')->whereNumber('pengajuan')->name('putuskan');
    });

    // ---- Admin BU (superadmin ikut boleh, untuk semua BU) ----
    Route::middleware('KN_access:admin')->group(function () {
        Route::prefix('KN_proses')->name('KN_proses.')->controller(KN_ProsesController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{pengajuan}/putuskan', 'putuskan')->whereNumber('pengajuan')->name('putuskan');
            Route::post('/{pengajuan}/lanjut', 'lanjut')->whereNumber('pengajuan')->name('lanjut');
            Route::post('/{pengajuan}/atasan', 'atasan')->whereNumber('pengajuan')->name('atasan');
            Route::get('/{pengajuan}/pdf', 'pdf')->whereNumber('pengajuan')->name('pdf');
        });

        Route::prefix('KN_draf')->name('KN_draf.')->controller(KN_DrafController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/contoh/{kunci}/{kolom}', 'gambarContoh')->name('contoh');
            Route::post('/contoh/{kunci}/duplikat', 'duplikatContoh')->name('contoh.duplikat');
            Route::post('/{draf}/duplikat', 'duplikat')->whereNumber('draf')->name('duplikat');
            Route::get('/{draf}/ubah', 'edit')->whereNumber('draf')->name('edit');
            Route::put('/{draf}', 'update')->whereNumber('draf')->name('update');
            Route::put('/{draf}/field', 'field')->whereNumber('draf')->name('field');
            Route::delete('/{draf}', 'destroy')->whereNumber('draf')->name('destroy');
            Route::patch('/{draf}/status', 'status')->whereNumber('draf')->name('status');
        });

        Route::prefix('KN_akses')->name('KN_akses.')->controller(KN_AksesController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::delete('/{akses}', 'destroy')->whereNumber('akses')->name('destroy');
        });

        Route::view('/KN_panduan', 'KN_kartunama.KN_panduan')->name('KN_panduan.index');
    });
});
