<?php

use App\Http\Controllers\BukuTamu\AdminController as BukuTamuAdminController;
use App\Http\Controllers\BukuTamu\PublicController as BukuTamuPublicController;
use Illuminate\Support\Facades\Route;

// Modul Buku Tamu. Hak akses admin: kolom bukutamu_dash di tb_access_dash.

// ---------------- PUBLIK (tanpa login) ----------------
// QR cetak -> /tamu/{kode} membuat token sekali pakai yang terkunci ke browser yang scan.
Route::prefix('tamu')->name('bukutamu.public.')->controller(BukuTamuPublicController::class)->group(function () {
    Route::get('/selesai', 'selesai')->name('selesai');
    Route::get('/isi/{token}', 'form')->where('token', '[A-Za-z0-9]{48}')->name('form');
    Route::post('/isi/{token}', 'store')->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:10,1')->name('store');
    Route::get('/{kode}', 'scan')->where('kode', '[a-z0-9]{6,16}')->middleware('throttle:20,1')->name('scan');
});

// ---------------- ADMIN / RESEPSIONIS ----------------
Route::prefix('buku-tamu')->name('bukutamu.')->middleware(['auth', 'bukutamu.access'])
    ->controller(BukuTamuAdminController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/export', 'export')->name('export');
        Route::get('/terbaru', 'terbaru')->name('terbaru');
        Route::get('/tambah', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/{tamu}/keluar', 'keluar')->whereNumber('tamu')->name('keluar');

        Route::post('/buka', 'buka')->name('buka');

        Route::get('/jenis', 'jenis')->name('jenis');
        Route::post('/jenis', 'jenisStore')->name('jenis.store');
        Route::put('/jenis/{jenis}', 'jenisUpdate')->whereNumber('jenis')->name('jenis.update');
        Route::patch('/jenis/{jenis}/toggle', 'jenisToggle')->whereNumber('jenis')->name('jenis.toggle');
        Route::delete('/jenis/{jenis}', 'jenisDestroy')->whereNumber('jenis')->name('jenis.destroy');

        Route::get('/lokasi', 'lokasi')->name('lokasi');
        Route::post('/lokasi', 'lokasiStore')->name('lokasi.store');
        Route::patch('/lokasi/{lokasi}/toggle', 'lokasiToggle')->name('lokasi.toggle');
        Route::patch('/lokasi/{lokasi}/kode-baru', 'lokasiKodeBaru')->name('lokasi.kode-baru');
        Route::patch('/lokasi/{lokasi}/batas', 'lokasiBatas')->name('lokasi.batas');
        Route::get('/lokasi/{lokasi}/qr', 'qr')->name('lokasi.qr');
    });
