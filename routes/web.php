<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AntreanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmasiController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PasienController;
use App\Http\Controllers\RekamMedisController;
use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\CekPeran;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware(['auth', AkunAktif::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    // Laporan (FR-18 s.d. FR-21): hanya pimpinan
    Route::get('/laporan', [LaporanController::class, 'index'])->middleware(CekPeran::class.':pimpinan')->name('laporan.index');
    Route::get('/laporan/csv', [LaporanController::class, 'csv'])->middleware(CekPeran::class.':pimpinan')->name('laporan.csv');

    // Jadwal dokter (FR-04) dan akun pengguna (FR-24): hanya admin
    Route::middleware(CekPeran::class.':admin')->group(function () {
        Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
        Route::put('/jadwal/{id}', [JadwalController::class, 'update'])->name('jadwal.update');
        Route::post('/jadwal/{id}/status', [JadwalController::class, 'status'])->name('jadwal.status');
        Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
        Route::post('/akun', [AkunController::class, 'store'])->name('akun.store');
        Route::put('/akun/{id}', [AkunController::class, 'update'])->name('akun.update');
    });

    // Pendaftaran (FR-01 s.d. FR-03)
    Route::middleware(CekPeran::class.':admin')->group(function () {
        Route::get('/pasien', [PasienController::class, 'index'])->name('pasien.index');
        Route::get('/pasien/baru', [PasienController::class, 'create'])->name('pasien.create');
        Route::post('/pasien', [PasienController::class, 'store'])->name('pasien.store');
        Route::post('/antrean', [AntreanController::class, 'store'])->name('antrean.store');
    });

    Route::get('/antrean', [AntreanController::class, 'index'])
        ->middleware(CekPeran::class.':admin,perawat,dokter')->name('antrean.index');

    // Rekam medis (FR-06, FR-07, FR-09, FR-10). Admin tidak diberi akses.
    Route::get('/rekam/{id}', [RekamMedisController::class, 'show'])
        ->middleware(CekPeran::class.':perawat,dokter')->name('rekam.show');
    Route::post('/rekam/{id}/vital', [RekamMedisController::class, 'vital'])
        ->middleware(CekPeran::class.':perawat')->name('rekam.vital');
    Route::post('/rekam/{id}/periksa', [RekamMedisController::class, 'periksa'])
        ->middleware(CekPeran::class.':dokter')->name('rekam.periksa');

    // Farmasi (FR-11 s.d. FR-14)
    Route::middleware(CekPeran::class.':apoteker')->group(function () {
        Route::get('/resep', [FarmasiController::class, 'resep'])->name('resep.index');
        Route::post('/resep/{id}/serah', [FarmasiController::class, 'serah'])->name('resep.serah');
        Route::get('/stok', [FarmasiController::class, 'stok'])->name('stok.index');
        Route::post('/stok', [FarmasiController::class, 'masuk'])->name('stok.masuk');
    });

    // Kasir (FR-15 s.d. FR-17)
    Route::middleware(CekPeran::class.':kasir')->group(function () {
        Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
        Route::post('/kasir/kunjungan/{id}', [KasirController::class, 'buat'])->name('kasir.buat');
        Route::get('/kasir/tagihan/{id}', [KasirController::class, 'show'])->name('kasir.show');
        Route::post('/kasir/tagihan/{id}', [KasirController::class, 'bayar'])->name('kasir.bayar');
    });
});
