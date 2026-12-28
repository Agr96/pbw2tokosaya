<?php

use App\Http\Controllers\BackOffice\AuthController;
use App\Http\Controllers\BackOffice\DashboardController;
use App\Http\Controllers\BackOffice\KategoriController;
use App\Http\Controllers\BackOffice\PesananController;
use App\Http\Controllers\BackOffice\ProdukController as ProdukBackOffice;
use App\Http\Controllers\BahasaController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MidtransNotifikasiController;
use App\Http\Controllers\ProdukController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OngkirController;
use App\Http\Controllers\BackOffice\PesanWhatsappController;
use App\Mail\PembayaranLunas;
use App\Mail\PesananDiterima;
use App\Models\Pesanan;
use App\Http\Controllers\BackOffice\PesanEmailController;
use App\Http\Controllers\BackOffice\AgendaController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\BackOffice\PengaturanTokoController;

Route::get('/pengaturan-toko', [PengaturanTokoController::class, 'edit'])
    ->name('pengaturan_toko.edit');
Route::get('/pengaturan-toko', [PengaturanTokoController::class, 'edit'])->name('pengaturan_toko.edit');
Route::put('/pengaturan-toko', [PengaturanTokoController::class, 'update'])->name('pengaturan_toko.update');


Route::get('/kontak', [KontakController::class, 'index'])->name('kontak');

Route::controller(OngkirController::class)
    ->prefix('ongkir')
    ->name('ongkir.')
    ->middleware('throttle:30,1')
    ->group(function () {
        Route::get('/kota/{provinsi}', 'kota')->whereNumber('provinsi')->name('kota');
        Route::get('/kecamatan/{kota}', 'kecamatan')->whereNumber('kota')->name('kecamatan');
        Route::post('/hitung', 'hitung')->name('hitung');
    });

// Webhook Midtrans (di luar grup locale dan admin)
Route::post('/midtrans/notifikasi', MidtransNotifikasiController::class)
    ->middleware('throttle:120,1')
    ->name('midtrans.notifikasi');

// Route untuk mengubah bahasa
Route::get('/bahasa/{kode}', [BahasaController::class, 'ganti'])->name('bahasa.ganti');

// =========================
// HALAMAN PUBLIK
// =========================

Route::get('/', [HalamanController::class, 'home'])
    ->name('home');

Route::get('/kontak', [HalamanController::class, 'kontak'])
    ->name('kontak');

Route::get('/produk', [ProdukController::class, 'index'])
    ->name('produk.index');

// Detail produk berdasarkan slug
Route::get('/produk/{produk:slug}', [ProdukController::class, 'show'])
    ->name('produk.show');


// =========================
// KERANJANG & CHECKOUT
// =========================

Route::controller(KeranjangController::class)->prefix('keranjang')->name('keranjang.')->group(function () {
    Route::get('/',                 'index')->name('index');
    Route::post('/tambah/{produk}', 'tambah')->name('tambah');
    Route::patch('/{produk}',       'ubah')->name('ubah');
    Route::delete('/{produk}',      'hapus')->name('hapus');
    Route::delete('/',              'kosongkan')->name('kosongkan');
});

Route::controller(CheckoutController::class)->prefix('checkout')->name('checkout.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'proses')->name('proses');
    Route::get('/selesai/{pesanan:kode_pesanan}', 'selesai')->name('selesai');

    // ---- baru di Pertemuan 9 ----
    Route::get('/belum-bayar/{pesanan:kode_pesanan}', 'belumBayar')->name('belum_bayar');
    Route::post('/bayar/{pesanan:kode_pesanan}', 'bayar')
        ->middleware('throttle:5,1')
        ->name('bayar');

    // ---- baru di Pertemuan 10 (G.6) ----
    Route::post('/periksa-bayar/{pesanan:kode_pesanan}', 'periksaBayar')
        ->middleware('throttle:5,1')
        ->name('periksa');
});


// =========================
// BACK OFFICE
// =========================

Route::prefix('back-office')
    ->name('back_office.')
    ->group(function () {

        // Login
        Route::get('/login', [AuthController::class, 'tampilkanForm'])
            ->name('login');

        Route::post('/login', [AuthController::class, 'proses'])
            ->name('login.proses');

        // Hanya admin yang sudah login
        Route::middleware('admin')->group(function () {
            Route::get('/pesanan',                    [PesananController::class, 'index'])->name('pesanan.index');
            Route::get('/pesanan/{pesanan}',          [PesananController::class, 'show'])->name('pesanan.show');
            Route::patch('/pesanan/{pesanan}/status', [PesananController::class, 'ubahStatus'])->name('pesanan.status');
            Route::get('/whatsapp', [PesanWhatsappController::class, 'index'])->name('whatsapp.index');
            Route::post('/whatsapp/{pesan}/kirim-ulang', [PesanWhatsappController::class, 'kirimUlang'])
                ->middleware('throttle:10,1')
                ->name('whatsapp.kirim_ulang');
            Route::post('/whatsapp/uji', [PesanWhatsappController::class, 'kirimUji'])
                ->middleware('throttle:5,1')
                ->name('whatsapp.uji');
            Route::get('/email/pratinjau/{jenis}/{pesanan}', function (string $jenis, Pesanan $pesanan) {
                return match ($jenis) {
                    'diterima' => new PesananDiterima($pesanan),
                    'lunas'    => new PembayaranLunas($pesanan),
                    default    => abort(404),
                };
            })->name('email.pratinjau');
            Route::get('/email', [PesanEmailController::class, 'index'])->name('email.index');
            Route::post('/email/{email}/kirim-ulang', [PesanEmailController::class, 'kirimUlang'])
                ->middleware('throttle:10,1')
                ->name('email.kirim_ulang');
            Route::controller(AgendaController::class)->prefix('agenda')->name('agenda.')->group(function () {
                Route::get('/data', 'data')->name('data');
                Route::post('/', 'store')->name('store');
                Route::put('/{agenda}', 'update')->name('update');
                Route::patch('/{agenda}/geser', 'geser')->name('geser');
                Route::delete('/{agenda}', 'destroy')->name('destroy');
            });




            // Dashboard
            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            // Logout
            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('logout');

            // CRUD Kategori
            Route::resource('kategori', KategoriController::class)
                ->except(['show']);

            // CRUD Produk Back Office
            Route::resource('produk', ProdukBackOffice::class)
                ->except(['show']);
        });
    });
