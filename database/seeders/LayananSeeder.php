<?php

namespace Database\Seeders;

use App\Models\Layanan;
use Illuminate\Database\Seeder;

class LayananSeeder extends Seeder
{
    /**
     * Seeder data awal layanan Kura Kura Laundry:
     * - Tanpa layanan Karpet dan tanpa satuan m2.
     * - Setiap layanan memiliki `estimasi_jam` otomatis:
     *   * Kilat 12 Jam   = 12 jam
     *   * Express 24 Jam = 24 jam
     *   * Reguler 2 Hari = 48 jam
     *   * Reguler 3 Hari = 72 jam
     */
    public function run(): void
    {
        // Bersihkan layanan Karpet jika masih ada dari seeder lama
        Layanan::where('nama_layanan', 'like', '%Karpet%')->delete();

        $daftarLayanan = [
            // =================================================================
            // A. LAYANAN KILOAN (9 Layanan — Satuan Kg, Boleh Desimal)
            // =================================================================
            [
                'nama_layanan'   => 'Cuci Kering',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Reguler (2 Hari)',
                'estimasi_jam'   => 48,
                'satuan'         => 'Kg',
                'harga'          => 8000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Cuci Kering',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Express 24 Jam',
                'estimasi_jam'   => 24,
                'satuan'         => 'Kg',
                'harga'          => 14000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Cuci Setrika',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Reguler (2 Hari)',
                'estimasi_jam'   => 48,
                'satuan'         => 'Kg',
                'harga'          => 9000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Cuci Setrika',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Express 24 Jam',
                'estimasi_jam'   => 24,
                'satuan'         => 'Kg',
                'harga'          => 15000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Cuci Setrika',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Kilat 12 Jam',
                'estimasi_jam'   => 12,
                'satuan'         => 'Kg',
                'harga'          => 20000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Setrika',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Reguler (2 Hari)',
                'estimasi_jam'   => 48,
                'satuan'         => 'Kg',
                'harga'          => 8000,
                'perlu_cuci'     => false,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Setrika',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Express 24 Jam',
                'estimasi_jam'   => 24,
                'satuan'         => 'Kg',
                'harga'          => 14000,
                'perlu_cuci'     => false,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Setrika',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Kilat 12 Jam',
                'estimasi_jam'   => 12,
                'satuan'         => 'Kg',
                'harga'          => 19000,
                'perlu_cuci'     => false,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Gorden',
                'jenis_layanan'  => 'Kiloan',
                'kategori_harga' => 'Reguler (3 Hari)',
                'estimasi_jam'   => 72,
                'satuan'         => 'Kg',
                'harga'          => 20000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],

            // =================================================================
            // B. LAYANAN SATUAN (14 Layanan — Satuan Pcs & Set, Wajib Bulat)
            // =================================================================
            [
                'nama_layanan'   => 'Bed Cover',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Premium',
                'estimasi_jam'   => 72,
                'satuan'         => 'Pcs',
                'harga'          => 40000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Bed Cover',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Ekonomi',
                'estimasi_jam'   => 72,
                'satuan'         => 'Pcs',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Bed Cover Set',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Premium',
                'estimasi_jam'   => 72,
                'satuan'         => 'Set',
                'harga'          => 50000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Bed Cover Set',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Ekonomi',
                'estimasi_jam'   => 72,
                'satuan'         => 'Set',
                'harga'          => 40000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Sprei Set',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Premium',
                'estimasi_jam'   => 48,
                'satuan'         => 'Set',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Sprei Set',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Ekonomi',
                'estimasi_jam'   => 48,
                'satuan'         => 'Set',
                'harga'          => 20000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Selimut',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Premium',
                'estimasi_jam'   => 48,
                'satuan'         => 'Pcs',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Selimut',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Ekonomi',
                'estimasi_jam'   => 48,
                'satuan'         => 'Pcs',
                'harga'          => 20000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Boneka',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Premium',
                'estimasi_jam'   => 72,
                'satuan'         => 'Pcs',
                'harga'          => 50000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Boneka',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Ekonomi',
                'estimasi_jam'   => 72,
                'satuan'         => 'Pcs',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Tas',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Premium',
                'estimasi_jam'   => 72,
                'satuan'         => 'Pcs',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Tas',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Ekonomi',
                'estimasi_jam'   => 72,
                'satuan'         => 'Pcs',
                'harga'          => 20000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => false,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Dress',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Reguler (2 Hari)',
                'estimasi_jam'   => 48,
                'satuan'         => 'Pcs',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
            [
                'nama_layanan'   => 'Jas/Jaket',
                'jenis_layanan'  => 'Satuan',
                'kategori_harga' => 'Reguler (2 Hari)',
                'estimasi_jam'   => 48,
                'satuan'         => 'Pcs',
                'harga'          => 30000,
                'perlu_cuci'     => true,
                'perlu_setrika'  => true,
                'status_aktif'   => true,
            ],
        ];

        foreach ($daftarLayanan as $item) {
            Layanan::updateOrCreate(
                [
                    'nama_layanan'   => $item['nama_layanan'],
                    'jenis_layanan'  => $item['jenis_layanan'],
                    'kategori_harga' => $item['kategori_harga'],
                ],
                [
                    'estimasi_jam'  => $item['estimasi_jam'],
                    'satuan'        => $item['satuan'],
                    'harga'         => $item['harga'],
                    'perlu_cuci'    => $item['perlu_cuci'],
                    'perlu_setrika' => $item['perlu_setrika'],
                    'status_aktif'  => $item['status_aktif'],
                ]
            );
        }
    }
}
