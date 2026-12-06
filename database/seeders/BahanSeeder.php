<?php

namespace Database\Seeders;

use App\Models\Bahan;
use Illuminate\Database\Seeder;

class BahanSeeder extends Seeder
{
    /**
     * Memasukkan 3 bahan operasional utama Kura Kura Laundry:
     * 1. Sabun Royal (Default: 2 tutup per siklus pencucian)
     * 2. Soklin Liquid (Dapat dikonfigurasi oleh Owner: aktif/nonaktif & jumlah tutup per siklus)
     * 3. Pewangi (Default: 2 tutup per siklus pencucian)
     * Seluruh ukuran volume kemasan, volume tutup botol, dan batas minimum disimpan di database (tidak di-hardcode)
     * sehingga dapat diubah kapan saja oleh Owner melalui halaman Manajemen Bahan.
     */
    public function run(): void
    {
        $daftarBahan = [
            [
                'nama_bahan'              => 'Sabun Royal',
                'kategori'                => 'Deterjen Utama',
                'volume_kemasan_ml'       => 5000, // 1 Jerigen = 5.000 ml (5 Liter)
                'volume_tutup_ml'         => 25,   // 1 Tutup botol = 25 ml
                'jumlah_tutup_per_siklus' => 2,    // Aturan: 1 siklus pencucian menggunakan 2 tutup sabun
                'stok_ml'                 => 5000, // Stok awal 5.000 ml
                'batas_minimum_ml'        => 1000, // Peringatan menipis jika <= 1.000 ml
                'digunakan_saat_cuci'     => true,
                'keterangan'              => 'Sabun cuci utama untuk setiap siklus pencucian mesin (2 tutup per siklus).',
            ],
            [
                'nama_bahan'              => 'Soklin Liquid',
                'kategori'                => 'Deterjen Pendukung',
                'volume_kemasan_ml'       => 1600, // 1 Pouch Besar = 1.600 ml
                'volume_tutup_ml'         => 20,   // 1 Tutup takar = 20 ml
                'jumlah_tutup_per_siklus' => 1,    // Dapat dikonfigurasi oleh Owner (misal: 1 atau 2 tutup, atau dinonaktifkan)
                'stok_ml'                 => 3200, // Stok awal 3.200 ml
                'batas_minimum_ml'        => 800,  // Peringatan menipis jika <= 800 ml
                'digunakan_saat_cuci'     => true,
                'keterangan'              => 'Deterjen cair tambahan yang takaran tutup dan penggunaannya dapat dikonfigurasi oleh Owner.',
            ],
            [
                'nama_bahan'              => 'Pewangi',
                'kategori'                => 'Pewangi & Pelembut',
                'volume_kemasan_ml'       => 5000, // 1 Jerigen = 5.000 ml
                'volume_tutup_ml'         => 25,   // 1 Tutup botol = 25 ml
                'jumlah_tutup_per_siklus' => 2,    // Aturan: 1 siklus pencucian menggunakan 2 tutup pewangi
                'stok_ml'                 => 5000, // Stok awal 5.000 ml
                'batas_minimum_ml'        => 1000, // Peringatan menipis jika <= 1.000 ml
                'digunakan_saat_cuci'     => true,
                'keterangan'              => 'Pewangi pakaian untuk setiap siklus pencucian (2 tutup per siklus).',
            ],
        ];

        foreach ($daftarBahan as $item) {
            Bahan::firstOrCreate(
                ['nama_bahan' => $item['nama_bahan']],
                $item
            );
        }
    }
}
