<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\LaporanController;
use App\Http\Controllers\Owner\UserController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PembelianBahanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isOwner()
            ? redirect()->route('owner.dashboard')
            : redirect()->route('admin.dashboard');
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 1. Area Khusus Owner
    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
    });

    // 2. Area Khusus Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    });

    // 3. Menu Khusus Owner
    Route::middleware('role:owner')->group(function () {
        Route::patch('/layanan/{layanan}/toggle-status', [LayananController::class, 'toggleStatus'])
            ->name('layanan.toggle-status');
        Route::resource('layanan', LayananController::class);
        Route::get('/services', [LayananController::class, 'index'])->name('services.index');

        Route::get('/stok/create', [BahanController::class, 'create'])->name('stok.create');
        Route::post('/stok', [BahanController::class, 'store'])->name('stok.store');
        Route::get('/stok/{bahan}/edit', [BahanController::class, 'edit'])->name('stok.edit');
        Route::put('/stok/{bahan}', [BahanController::class, 'update'])->name('stok.update');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export/{jenis}/{format}', [LaporanController::class, 'export'])
            ->name('laporan.export');
        Route::get('/reports', [LaporanController::class, 'index'])->name('reports.index');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->name('users.toggle-status');
    });

    // 4. Menu Operasional Bersama (Owner & Admin)
    Route::middleware('role:owner,admin')->group(function () {
        // Rute Pelanggan (tanpa destroy)
        Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
        Route::get('/pelanggan/create', [PelangganController::class, 'create'])->name('pelanggan.create');
        Route::post('/pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
        Route::get('/pelanggan/{pelanggan}', [PelangganController::class, 'show'])->name('pelanggan.show');
        Route::get('/pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])->name('pelanggan.edit');
        Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
        Route::post('/pelanggan/ajax', [PelangganController::class, 'storeAjax'])->name('pelanggan.store.ajax');
        Route::get('/customers', [PelangganController::class, 'index'])->name('customers.index');

        // Modul Terpadu: Transaksi, Pesanan & Pembayaran
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/create', [TransaksiController::class, 'create'])->name('transaksi.create');
        Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
        Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
        Route::get('/transaksi/{transaksi}/print', [TransaksiController::class, 'print'])->name('transaksi.print');
        Route::post('/transaksi/{transaksi}/batalkan', [TransaksiController::class, 'batalkan'])->name('transaksi.batalkan');
        Route::get('/transactions', [TransaksiController::class, 'index'])->name('transactions.index');

        // Rute Proses Pesanan & WhatsApp (Disatukan ke Transaksi)
        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{pesanan}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::patch('/pesanan/detail/{detail}/status', [PesananController::class, 'updateStatusDetail'])
            ->name('pesanan.detail.update-status');
        Route::post('/pesanan/notifikasi/{notifikasi}/kirim-ulang', [PesananController::class, 'kirimUlangWa'])
            ->name('pesanan.notifikasi.resend');
        Route::post('/pesanan/notifikasi-wa/{notifikasi}/kirim-ulang', [PesananController::class, 'kirimUlangWa'])
            ->name('pesanan.notifikasi-wa.resend');
        Route::get('/orders', [PesananController::class, 'index'])->name('orders.index');

        // Rute Pembayaran, DP, Pelunasan & Kuitansi (Disatukan ke Transaksi)
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/bukti/{pembayaran}/cetak', [PembayaranController::class, 'printReceipt'])
            ->name('pembayaran.print-receipt');
        Route::get('/pembayaran/kuitansi/{pembayaran}/cetak', [PembayaranController::class, 'printReceipt'])
            ->name('pembayaran.print');
        Route::get('/pembayaran/{transaksi}', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('/pembayaran/{transaksi}', [PembayaranController::class, 'store'])->name('pembayaran.store');
        Route::get('/payments', [PembayaranController::class, 'index'])->name('payments.index');

        // --- QRIS Dinamis via Midtrans ---
        Route::post('/transaksi/{transaksi}/qris', [TransaksiController::class, 'generateQris'])
            ->middleware('throttle:60,1')
            ->name('transaksi.qris.generate');
        Route::get('/transaksi/{transaksi}/qris/status', [TransaksiController::class, 'statusQris'])
            ->middleware('throttle:120,1')
            ->name('transaksi.qris.status');
        // Kirim QRIS & Nota ke WhatsApp via Fonnte
        Route::post('/transaksi/{transaksi}/whatsapp', [TransaksiController::class, 'sendWhatsApp'])
            ->name('transaksi.whatsapp');
        Route::post('/transaksi/{transaksi}/qris/manual-confirm', [TransaksiController::class, 'manualConfirmQris'])
            ->name('transaksi.qris.manual-confirm');

        // Modul Stok & Pembelian Bahan
        Route::get('/stok', [BahanController::class, 'index'])->name('stok.index');
        Route::get('/stok/pemakaian', [BahanController::class, 'riwayatPemakaian'])->name('stok.pemakaian');
        Route::get('/stok/{bahan}', [BahanController::class, 'show'])->name('stok.show');
        Route::delete('/stok/{bahan}', [BahanController::class, 'destroy'])->name('stok.destroy');
        Route::get('/stocks', [BahanController::class, 'index'])->name('stocks.index');

        Route::get('/pembelian-bahan', [PembelianBahanController::class, 'index'])->name('pembelian-bahan.index');
        Route::get('/pembelian-bahan/create', [PembelianBahanController::class, 'create'])->name('pembelian-bahan.create');
        Route::post('/pembelian-bahan', [PembelianBahanController::class, 'store'])->name('pembelian-bahan.store');
        Route::delete('/pembelian-bahan/{pembelianBahan}', [PembelianBahanController::class, 'destroy'])->name('pembelian-bahan.destroy');
        Route::get('/purchases', [PembelianBahanController::class, 'index'])->name('purchases.index');
    });
});

// ==========================================================
// NOTA & QRIS PELANGGAN — Publik via Signed URL (tanpa login)
// ==========================================================
Route::get('/nota/{transaksi}/qris', [TransaksiController::class, 'publicNota'])
    ->middleware('signed')
    ->name('transaksi.public-nota');

// ==========================================================
// QRIS WEBHOOK (MIDTRANS) — Publik, tanpa auth, tanpa CSRF
// ==========================================================
Route::post('/qris/callback', [PembayaranController::class, 'callbackQris'])
    ->name('qris.callback');
