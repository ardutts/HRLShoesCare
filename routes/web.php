<?php

use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\LayananController as AdminLayananController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PesananController as AdminPesananController;
use App\Http\Controllers\Admin\StatusPencucianController as AdminStatusPencucianController;
use App\Http\Controllers\Admin\UlasanController as AdminUlasanController;
use App\Http\Controllers\Admin\VoucherController as AdminVoucherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\CartController as CustomerCartController;
use App\Http\Controllers\Customer\PembayaranController as CustomerPembayaranController;
use App\Http\Controllers\Customer\PesananController as CustomerPesananController;
use App\Http\Controllers\Customer\UlasanController as CustomerUlasanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LayananController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Beranda menampilkan katalog layanan HRLShoesCare.
Route::get('/', [LayananController::class, 'index'])->name('home');

// Halaman layanan (katalog) & detail layanan HRLShoesCare.
Route::get('/layanan', [LayananController::class, 'index'])->name('layanan.index');
Route::get('/layanan/{layanan}', [LayananController::class, 'show'])->name('layanan.show');

/* -------------------------------------------------------------------------- */
/* Autentikasi (hanya untuk tamu / belum login) */
/* -------------------------------------------------------------------------- */
Route::middleware('guest')->group(function () {
    // Satu halaman login untuk seluruh akun; tujuan ditentukan berdasarkan role.
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    // Registrasi akun customer
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

/* -------------------------------------------------------------------------- */
/* Perlu login (Customer maupun Admin/Owner) */
/* -------------------------------------------------------------------------- */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [DashboardController::class, 'profile'])->name('profile');
});

/* -------------------------------------------------------------------------- */
/* Area Customer (keranjang & pemesanan) */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'role:customer'])->group(function () {
    // Keranjang (AJAX)
    Route::get('/keranjang', [CustomerCartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang', [CustomerCartController::class, 'store'])->name('cart.store');
    Route::put('/keranjang/{idLayanan}', [CustomerCartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{idLayanan}', [CustomerCartController::class, 'destroy'])->name('cart.destroy');
    Route::delete('/keranjang', [CustomerCartController::class, 'clear'])->name('cart.clear');

    // Pesanan - form pemesanan baru (menggunakan keranjang)
    Route::get('/pesanan/create', [CustomerPesananController::class, 'create'])->name('customer.pesanan.create');
    Route::post('/pesanan', [CustomerPesananController::class, 'store'])->name('customer.pesanan.store');
    Route::get('/pesanan', [CustomerPesananController::class, 'index'])->name('customer.pesanan.index');
    Route::get('/pesanan/{pesanan}', [CustomerPesananController::class, 'show'])->name('customer.pesanan.show');

    // Legacy route: add to cart and redirect to order form
    Route::get('/layanan/{layanan}/pesan', function (App\Models\Layanan $layanan) {
        if ((float) $layanan->harga <= 0) {
            return redirect()
                ->route('layanan.show', $layanan->id_layanan)
                ->with('error', 'Harga layanan ini belum ditentukan, sehingga belum dapat dipesan.');
        }
        // Add to cart
        $cart = session()->get('cart', []);
        $cart[$layanan->id_layanan] = [
            'id_layanan' => $layanan->id_layanan,
            'nama_layanan' => $layanan->nama_layanan,
            'harga' => (float) $layanan->harga,
            'jumlah' => 1,
        ];
        session()->put('cart', $cart);

        return redirect()->route('customer.pesanan.create');
    })->name('customer.pesanan.create.legacy');

    // Pembayaran oleh customer.
    Route::get('/pesanan/{pesanan}/bayar', [CustomerPembayaranController::class, 'create'])->name('customer.pembayaran.create');
    Route::post('/pesanan/{pesanan}/bayar/midtrans', [CustomerPembayaranController::class, 'createSnapTransaction'])
        ->name('customer.pembayaran.midtrans');
    Route::post('/pesanan/{pesanan}/bayar/midtrans/konfirmasi', [CustomerPembayaranController::class, 'konfirmasiMidtrans'])
        ->name('customer.pembayaran.midtrans.confirm');
    Route::post('/pesanan/{pesanan}/bayar/tunai', [CustomerPembayaranController::class, 'bayarDiTempat'])
        ->name('customer.pembayaran.cod');

    // Riwayat pesanan (nota) & ulasan/rating.
    Route::get('/pesanan/{pesanan}/nota', [CustomerPesananController::class, 'nota'])->name('customer.pesanan.nota');
    Route::get('/pesanan/{pesanan}/ulasan', [CustomerUlasanController::class, 'create'])->name('customer.ulasan.create');
    Route::post('/pesanan/{pesanan}/ulasan', [CustomerUlasanController::class, 'store'])->name('customer.ulasan.store');
});

/* -------------------------------------------------------------------------- */
/* Area Admin/Owner */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'role:Admin/Owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Kelola layanan (tambah, ubah, hapus, lihat) oleh Admin/Owner.
        Route::resource('layanan', AdminLayananController::class);

        // Riwayat pembayaran (status diperbarui melalui notifikasi Midtrans).
        Route::get('/pembayaran', [AdminPembayaranController::class, 'index'])->name('pembayaran.index');

        // Kelola pesanan & status pencucian (tracking pengerjaan).
        Route::get('/pesanan', [AdminPesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{pesanan}', [AdminPesananController::class, 'show'])->name('pesanan.show');
        Route::post('/detail-pesanan/{detail_pesanan}/status', [AdminStatusPencucianController::class, 'store'])->name('status-pencucian.store');
        Route::post('/pesanan/{pesanan}/selesai', [AdminPesananController::class, 'selesaikan'])->name('pesanan.selesai');

        // Ulasan & rating.
        Route::get('/ulasan', [AdminUlasanController::class, 'index'])->name('ulasan.index');

        // Kelola voucher promo (tambah, ubah, hapus, lihat).
        Route::resource('voucher', AdminVoucherController::class);

        // Laporan transaksi.
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
    });
