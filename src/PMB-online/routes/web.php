<?php

use App\Http\Controllers\all;
use App\Http\Controllers\crud_admin;
use App\Http\Controllers\crud_pendaftaran;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [all::class, 'landing_page'])->name('landing');

Auth::routes();
Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::middleware(['role:pendaftar'])->group(function () {
    Route::get('/dashboard', [crud_pendaftaran::class, 'dashboard'])->name('dashboard');

    Route::get('/dashboard/biodata', [crud_pendaftaran::class, 'input_biodata'])->name('biodata.input');
    Route::post('/dashboard/biodata/store', [crud_pendaftaran::class, 'store_biodata'])->name('biodata.store');

    Route::get('/dashboard/seleksi', [crud_pendaftaran::class, 'daftar_seleksi'])->name('daftar.seleksi');
    Route::post('/dashboard/seleksi/store', [crud_pendaftaran::class, 'simpan_pendaftaran'])->name('store.seleksi');

    Route::get('/dashboard/konfirmasi', [crud_pendaftaran::class, 'askconfirmation'])->name('konfirmasi');
    Route::post('/dashboard/konfirmasi/store', [crud_pendaftaran::class, 'confirmation'])->name('store.konfirmasi');

    Route::get('/dashboard/pembayaran', [crud_pendaftaran::class, 'pembayaran'])->name('pembayaran');
    Route::post('/dashboard/pembayaran/input', [crud_pendaftaran::class, 'store_pembayaran'])->name('store.pembayaran');

    Route::get('/dashboard/kelulusan', [crud_pendaftaran::class, 'kelulusan'])->name('kelulusan');

    Route::get('/dashboard/daftar-ulang/{langkah?}', [crud_pendaftaran::class, 'daftar_ulang'])->where('langkah', '[1-6]')->name('daftar.ulang');
    Route::post('/dashboard/daftar-ulang/{langkah}/store', [crud_pendaftaran::class, 'store_daftar_ulang'])->where('langkah', '[1-6]')->name('store.daftar.ulang');
});

Route::middleware(['role:admin'])->group(function () {
    Route::get('/dashboard/admin', [crud_admin::class, 'dashboard'])->name('dashboard.admin');
    Route::post('/dashboard/admin/verifikasi/{id}', [crud_admin::class, 'verify'])->name('admin.verifikasi.verify');

    Route::get('/dashboard/admin/nilai', [crud_admin::class, 'nilai'])->name('dashboard.penilaian');
    Route::post('/dashboard/admin/nilai/storeall', [crud_admin::class, 'store_nilai'])->name('store.nilai');

    Route::get('/dashboard/admin/prodi', [crud_admin::class, 'konfirmasi_prodi'])->name('konfirmasi.prodi');
    Route::post('/dashboard/admin/prodi/finish', [crud_admin::class, 'tentukan_prodi'])->name('store.prodi');

    Route::get('/dashboard/admin/daftar-ulang', [crud_admin::class, 'daftar_ulang'])->name('admin.daftar.ulang');
    Route::post('/dashboard/admin/daftar-ulang/{id}/verifikasi', [crud_admin::class, 'verify_daftar_ulang'])->name('admin.daftar.ulang.verify');

    Route::get('/dashboard/admin/siakad', [crud_admin::class, 'siakad'])->name('admin.siakad');
    Route::post('/dashboard/admin/siakad/kirim', [crud_admin::class, 'kirim_siakad'])->name('admin.siakad.kirim');
});
