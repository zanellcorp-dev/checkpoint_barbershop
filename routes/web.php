<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\OwnerController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// {kasir} hanya cocok dengan akun ber-role kasir
Route::bind('kasir', fn ($id) => User::where('role', 'kasir')->findOrFail($id));

Route::get('/', HomeController::class)->name('home');

// Autentikasi
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Pelanggan
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');
Route::middleware('role:customer,kasir')->group(function () {
    Route::get('/booking', [BookingController::class, 'form'])->name('booking');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
});
Route::get('/riwayat', [BookingController::class, 'riwayat'])->middleware('role:customer')->name('riwayat');
// Hanya untuk booking hari ini yang kapsternya berhalangan
Route::middleware('role:customer')->prefix('riwayat')->name('riwayat.')->group(function () {
    Route::post('/{id}/ganti-kapster', [BookingController::class, 'gantiKapster'])->name('ganti-kapster');
    Route::post('/{id}/batalkan', [BookingController::class, 'batalkanBerhalangan'])->name('batalkan');
});

// Kasir (khusus peran kasir; admin mengelola data master lewat dashboard admin)
Route::middleware('role:kasir')->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', [KasirController::class, 'dashboard'])->name('dashboard');
    Route::get('/riwayat', [KasirController::class, 'riwayat'])->name('riwayat');
    Route::get('/stok', [KasirController::class, 'stok'])->name('stok');
    Route::post('/walkin', [KasirController::class, 'walkin'])->name('walkin');
    Route::post('/antrean/{id}/mulai', [KasirController::class, 'mulai'])->name('mulai');
    Route::post('/antrean/{id}/batalkan', [KasirController::class, 'batalkan'])->name('batalkan');
    Route::post('/antrean/{id}/ganti-kapster', [KasirController::class, 'gantiKapster'])->name('ganti-kapster');
    Route::post('/antrean/{id}/selesai', [KasirController::class, 'selesaikan'])->name('selesai');
});

// Admin
Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');

    Route::post('/kapster', [AdminController::class, 'kapsterStore'])->name('kapster.store');
    Route::put('/kapster/{kapster}', [AdminController::class, 'kapsterUpdate'])->name('kapster.update');

    Route::post('/kasir', [AdminController::class, 'kasirStore'])->name('kasir.store');
    Route::put('/kasir/{kasir}', [AdminController::class, 'kasirUpdate'])->name('kasir.update');

    Route::post('/layanan', [AdminController::class, 'layananStore'])->name('layanan.store');
    Route::put('/layanan/{layanan}', [AdminController::class, 'layananUpdate'])->name('layanan.update');

    Route::post('/produk', [AdminController::class, 'produkStore'])->name('produk.store');
    Route::put('/produk/{produk}', [AdminController::class, 'produkUpdate'])->name('produk.update');
    Route::delete('/produk/{produk}', [AdminController::class, 'produkDestroy'])->name('produk.destroy');
});

// Owner: satu halaman per topik (menu sidebar). Nama rute owner.dashboard tetap untuk halaman ringkasan.
Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', [OwnerController::class, 'ringkasan'])->name('dashboard');
    Route::get('/laporan-harian', [OwnerController::class, 'harian'])->name('harian');
    Route::get('/layanan-produk', [OwnerController::class, 'layanan'])->name('layanan');
    Route::get('/stok-produk', [OwnerController::class, 'stok'])->name('stok');
    Route::get('/kinerja-barber', [OwnerController::class, 'barber'])->name('barber');
    Route::get('/riwayat', [OwnerController::class, 'riwayat'])->name('riwayat');
});
