<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Controller untuk menangani navigasi menu sidebar yang akan dikembangkan pada Tahap Berikutnya.
 * Hal ini memastikan seluruh menu pada Sidebar Owner & Admin memiliki rute yang valid,
 * tidak menghasilkan error 404, serta menandai navigasi aktif dengan benar pada Tahap 1.
 */
class ModulePlaceholderController extends Controller
{
    public function customers(): View
    {
        return $this->renderModule(
            title: 'Data Pelanggan',
            subtitle: 'Kelola daftar pelanggan tetap dan riwayat kontak WhatsApp.',
            icon: 'bi-people-fill',
            scope: 'Owner & Admin',
            features: [
                'Pencatatan nama, nomor WhatsApp, dan alamat pelanggan.',
                'Pencarian cepat data pelanggan saat input transaksi baru.',
                'Riwayat transaksi per pelanggan (tanpa akun login pelanggan).',
            ]
        );
    }

    public function transactions(): View
    {
        return $this->renderModule(
            title: 'Transaksi Laundry',
            subtitle: 'Pencatatan transaksi masuk dari pelanggan di tempat maupun via WhatsApp.',
            icon: 'bi-receipt-cutoff',
            scope: 'Owner & Admin',
            features: [
                'Formulir pembuatan nota transaksi baru (Kiloan & Satuan).',
                'Kalkulasi otomatis total biaya berdasarkan layanan dan berat/jumlah.',
                'Cetak struk / kirim rincian nota melalui WhatsApp.',
            ]
        );
    }

    public function orders(): View
    {
        return $this->renderModule(
            title: 'Manajemen Pesanan',
            subtitle: 'Pemantauan progres cucian mulai dari diterima hingga selesai diambil.',
            icon: 'bi-basket2-fill',
            scope: 'Owner & Admin',
            features: [
                'Update status pengerjaan: Diterima, Dicuci, Disetrika, Siap Diambil, Selesai.',
                'Filter pesanan berdasarkan status dan estimasi waktu selesai.',
                'Notifikasi pengingat pesanan yang sudah siap diambil pelanggan.',
            ]
        );
    }

    public function payments(): View
    {
        return $this->renderModule(
            title: 'Pembayaran & Pelunasan',
            subtitle: 'Kelola status pembayaran lunas, DP, maupun bayar saat ambil.',
            icon: 'bi-wallet2',
            scope: 'Owner & Admin',
            features: [
                'Pencatatan pembayaran tunai (Cash), QRIS, dan Transfer Bank.',
                'Daftar tagihan pelanggan yang belum lunas (Piutang Laundry).',
                'Pembaruan status pelunasan saat cucian diambil.',
            ]
        );
    }

    public function stocks(): View
    {
        return $this->renderModule(
            title: 'Manajemen Stok Bahan',
            subtitle: 'Pantau ketersediaan deterjen, parfum, pelembut, dan plastik kemasan.',
            icon: 'bi-box-seam-fill',
            scope: 'Owner & Admin',
            features: [
                'Pencatatan stok masuk dan pemakaian bahan harian.',
                'Indikator peringatan otomatis ketika stok berada di bawah batas minimum.',
                'Kartu riwayat mutasi stok bahan operasional.',
            ]
        );
    }

    public function purchases(): View
    {
        return $this->renderModule(
            title: 'Pembelian Bahan',
            subtitle: 'Catat pengeluaran belanja kebutuhan operasional laundry.',
            icon: 'bi-cart-plus-fill',
            scope: 'Owner & Admin',
            features: [
                'Input transaksi pembelian deterjen, pewangi, dan perlengkapan.',
                'Penambahan stok otomatis setelah pembelian bahan dicatat.',
                'Rekapitulasi biaya belanja bahan bulanan.',
            ]
        );
    }

    public function services(): View
    {
        return $this->renderModule(
            title: 'Manajemen Layanan & Harga',
            subtitle: 'Pengaturan daftar paket layanan laundry kiloan, satuan, dan ekspres.',
            icon: 'bi-tags-fill',
            scope: 'Khusus Owner',
            features: [
                'Tambah, ubah, dan nonaktifkan jenis layanan laundry.',
                'Pengaturan harga per kilogram (Kg) atau per potong (Pcs).',
                'Pengaturan estimasi durasi pengerjaan tiap layanan.',
            ]
        );
    }

    public function reports(): View
    {
        return $this->renderModule(
            title: 'Laporan Keuangan & Operasional',
            subtitle: 'Analisis pendapatan, pengeluaran belanja bahan, dan laba bersih.',
            icon: 'bi-bar-chart-line-fill',
            scope: 'Khusus Owner',
            features: [
                'Laporan pendapatan harian, mingguan, dan bulanan.',
                'Perbandingan pemasukan transaksi dengan pengeluaran pembelian bahan.',
                'Ekspor laporan ke format cetak / PDF / Excel.',
            ]
        );
    }

    public function users(): View
    {
        return $this->renderModule(
            title: 'Manajemen Pengguna',
            subtitle: 'Kelola akun acesso internal untuk Owner dan staf Admin Operasional.',
            icon: 'bi-person-badge-fill',
            scope: 'Khusus Owner',
            features: [
                'Tambah akun staf Admin baru beserta pengaturan kata sandi.',
                'Pengaturan hak akses role (Owner / Admin).',
                'Fitur menonaktifkan akses akun staf yang sudah tidak bekerja.',
            ]
        );
    }

    /**
     * Render tampilan informasi modul tahap selanjutnya.
     */
    private function renderModule(
        string $title,
        string $subtitle,
        string $icon,
        string $scope,
        array $features
    ): View {
        return view('pages.module-placeholder', [
            'pageTitle' => $title,
            'pageSubtitle' => $subtitle,
            'moduleIcon' => $icon,
            'moduleScope' => $scope,
            'plannedFeatures' => $features,
        ]);
    }
}
