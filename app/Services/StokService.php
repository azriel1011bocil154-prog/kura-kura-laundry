<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\PemakaianBahan;
use App\Models\PembelianBahan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * StokService mengelola seluruh logika bisnis inventaris bahan Kura Kura Laundry:
 * 1. Pencatatan pembelian bahan: menghitung total_volume_masuk_ml = jumlah_kemasan * volume_kemasan_ml,
 *    total_harga = jumlah_kemasan * harga_per_kemasan, menyimpan snapshot volume & harga,
 *    dan menambah stok_ml secara atomik di dalam DB::transaction().
 * 2. Pengurangan stok otomatis ketika pesanan mulai masuk proses pencucian (Dicuci):
 *    - Rumus pemakaian: jumlah_tutup_per_siklus * volume_tutup_ml * jumlah_siklus.
 *    - Ukuran tutup dan volume kemasan diambil dinamis dari tabel bahan (tidak di-hardcode).
 *    - Layanan Setrika Saja (perlu_cuci = false) tidak menggunakan bahan pencucian.
 *    - Menolak proses pencucian apabila ada bahan aktif yang stoknya tidak mencukupi.
 *    - Mencegah pengurangan stok dua kali (idempoten) menggunakan flag stok_cuci_dikurangi & unique constraint.
 */
class StokService
{
    /**
     * Menghasilkan kode pembelian unik berformat: PBL-YYYYMMDD-001.
     */
    public function generateKodePembelian(?Carbon $tanggal = null): string
    {
        $tanggal = $tanggal ?: now();
        $prefix = 'PBL-' . $tanggal->format('Ymd') . '-';

        $last = PembelianBahan::where('kode_pembelian', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('kode_pembelian')
            ->first();

        $nextNumber = 1;
        if ($last) {
            $lastSeq = (int) substr($last->kode_pembelian, strlen($prefix));
            $nextNumber = $lastSeq + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = PembelianBahan::where('kode_pembelian', $candidate)->lockForUpdate()->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Mencatat pembelian bahan baru dan menambah stok bahan dalam ml secara otomatis.
     *
     * @param  array<string, mixed>  $validatedData
     * @param  int  $userId
     * @return PembelianBahan
     */
    public function catatPembelian(array $validatedData, int $userId): PembelianBahan
    {
        return DB::transaction(function () use ($validatedData, $userId) {
            /** @var Bahan $bahan */
            $bahan = Bahan::lockForUpdate()->findOrFail((int) $validatedData['id_bahan']);

            $jumlahKemasan = (int) $validatedData['jumlah_kemasan'];
            $hargaPerKemasan = round((float) $validatedData['harga_per_kemasan'], 2);

            // Ambil snapshot volume setiap kemasan dalam ml dari pengaturan bahan saat ini
            $volumePerKemasanMl = round((float) $bahan->volume_kemasan_ml, 2);

            // Rumus penambahan stok: jumlah_kemasan * volume_kemasan_ml
            $totalVolumeMasukMl = round($jumlahKemasan * $volumePerKemasanMl, 2);

            // Rumus total harga pembelian: jumlah_kemasan * harga_per_kemasan
            $totalHarga = round($jumlahKemasan * $hargaPerKemasan, 2);

            $tanggalPembelian = !empty($validatedData['tanggal_pembelian'])
                ? Carbon::parse($validatedData['tanggal_pembelian'])
                : now();

            $kodePembelian = $this->generateKodePembelian($tanggalPembelian);

            // Simpan riwayat pembelian dengan snapshot volume dan harga
            $pembelian = PembelianBahan::create([
                'kode_pembelian'        => $kodePembelian,
                'id_bahan'              => $bahan->id_bahan,
                'id_user'               => $userId,
                'jumlah_kemasan'        => $jumlahKemasan,
                'volume_per_kemasan_ml' => $volumePerKemasanMl,
                'total_volume_masuk_ml' => $totalVolumeMasukMl,
                'harga_per_kemasan'     => $hargaPerKemasan,
                'total_harga'           => $totalHarga,
                'tanggal_pembelian'     => $tanggalPembelian,
                'catatan'               => $validatedData['catatan'] ?? null,
            ]);

            // Tambahkan stok bahan dalam ml
            $bahan->stok_ml = round((float) $bahan->stok_ml + $totalVolumeMasukMl, 2);
            $bahan->save();

            return $pembelian->load(['bahan', 'user']);
        });
    }

    /**
     * Mengurangi stok bahan secara otomatis ketika detail pesanan mulai masuk ke proses pencucian (Dicuci).
     * Dipanggil di dalam DB::transaction() dari PesananService.
     *
     * @param  DetailTransaksi  $detail
     * @param  int  $jumlahSiklus
     * @param  int  $userId
     * @return list<PemakaianBahan>
     *
     * @throws ValidationException
     */
    public function gunakanBahanUntukPencucian(
        DetailTransaksi $detail,
        int $jumlahSiklus,
        int $userId
    ): array {
        if (!Schema::hasTable('bahan') || !Schema::hasTable('pemakaian_bahan')) {
            return [];
        }

        $detail->loadMissing(['layanan', 'transaksi']);

        // 1. Aturan Anti-Dobel: Jangan kurangi stok dua kali apabila sudah pernah dikurangi untuk detail_transaksi ini
        if ($detail->stok_cuci_dikurangi || PemakaianBahan::where('id_detail', $detail->id_detail)->exists()) {
            return [];
        }

        $jumlahSiklus = max(1, $jumlahSiklus);

        // 2. Ambil daftar bahan sesuai konfigurasi layanan jika tabel layanan_bahan tersedia;
        // fallback ke aturan lama (perlu_cuci + digunakan_saat_cuci) jika belum dimigrasi.
        if (Schema::hasTable('layanan_bahan') && $detail->layanan) {
            $bahanCuciList = $detail->layanan->bahan()
                ->where('jumlah_tutup_per_siklus', '>', 0)
                ->lockForUpdate()
                ->orderBy('bahan.id_bahan')
                ->get();

            if ($bahanCuciList->isEmpty()) {
                return [];
            }
        } else {
            if ($detail->layanan && !$detail->layanan->perlu_cuci) {
                return [];
            }

            $bahanCuciList = Bahan::where('digunakan_saat_cuci', true)
                ->where('jumlah_tutup_per_siklus', '>', 0)
                ->lockForUpdate()
                ->orderBy('id_bahan')
                ->get();

            if ($bahanCuciList->isEmpty()) {
                throw ValidationException::withMessages([
                    'stok' => 'Belum ada data bahan pencucian yang aktif di sistem. Silakan tambahkan atau aktifkan bahan pencucian terlebih dahulu di menu Manajemen Stok.',
                ]);
            }
        }

        // 4. Tahap Validasi Kecukupan Stok untuk SELURUH bahan sebelum memotong stok
        $rencanaPemakaian = [];
        $pesanKurangStok = [];

        foreach ($bahanCuciList as $bahan) {
            $tutupPerSiklus = round((float) $bahan->jumlah_tutup_per_siklus, 2);
            $volumeSatuTutupMl = round((float) $bahan->volume_tutup_ml, 2);

            // Rumus Pemakaian: jumlah_tutup_per_siklus * volume_satu_tutup * jumlah_siklus
            $totalTutupDipakai = round($tutupPerSiklus * $jumlahSiklus, 2);
            $volumeTerpakaiMl = round($tutupPerSiklus * $volumeSatuTutupMl * $jumlahSiklus, 2);

            $stokTersediaMl = round((float) $bahan->stok_ml, 2);

            if ($stokTersediaMl < $volumeTerpakaiMl) {
                $pesanKurangStok[] = sprintf(
                    '%s (Butuh: %s ml [%s tutup × %s ml × %d siklus], Sisa stok tersedia: %s ml)',
                    $bahan->nama_bahan,
                    number_format($volumeTerpakaiMl, 0, ',', '.'),
                    rtrim(rtrim(number_format($tutupPerSiklus, 2, ',', '.'), '0'), ','),
                    rtrim(rtrim(number_format($volumeSatuTutupMl, 2, ',', '.'), '0'), ','),
                    $jumlahSiklus,
                    number_format($stokTersediaMl, 0, ',', '.')
                );
            }

            $rencanaPemakaian[] = [
                'bahan'              => $bahan,
                'jumlah_siklus'      => $jumlahSiklus,
                'total_tutup'        => $totalTutupDipakai,
                'volume_tutup_ml'    => $volumeSatuTutupMl,
                'volume_terpakai_ml' => $volumeTerpakaiMl,
            ];
        }

        // 5. Tolak proses pencucian jika ada salah satu bahan yang stoknya tidak mencukupi
        if (!empty($pesanKurangStok)) {
            throw ValidationException::withMessages([
                'stok' => 'Proses pencucian ditolak karena stok bahan tidak mencukupi: ' . implode('; ', $pesanKurangStok) . '. Silakan catat pembelian bahan terlebih dahulu.',
            ]);
        }

        // 6. Kurangi stok masing-masing bahan dan catat riwayat pemakaian bahan
        $waktuSekarang = now();
        $records = [];
        $namaLayanan = $detail->layanan
            ? $detail->layanan->nama_layanan . ' (' . $detail->layanan->kategori_harga . ')'
            : 'Cucian';
        $noNota = $detail->transaksi->no_nota ?? ('#' . $detail->id_transaksi);

        foreach ($rencanaPemakaian as $item) {
            /** @var Bahan $bahan */
            $bahan = $item['bahan'];

            $bahan->stok_ml = round((float) $bahan->stok_ml - $item['volume_terpakai_ml'], 2);
            $bahan->save();

            $records[] = PemakaianBahan::create([
                'id_transaksi'       => $detail->id_transaksi,
                'id_detail'          => $detail->id_detail,
                'id_bahan'           => $bahan->id_bahan,
                'id_user'            => $userId,
                'jumlah_siklus'      => $item['jumlah_siklus'],
                'jumlah_tutup'       => $item['total_tutup'],
                'volume_tutup_ml'    => $item['volume_tutup_ml'],
                'volume_terpakai_ml' => $item['volume_terpakai_ml'],
                'waktu_pemakaian'    => $waktuSekarang,
                'keterangan'         => sprintf(
                    'Pemakaian otomatis pencucian %s (%s) — %d siklus (%s tutup × %s ml)',
                    $noNota,
                    $namaLayanan,
                    $item['jumlah_siklus'],
                    rtrim(rtrim(number_format($item['total_tutup'], 2, ',', '.'), '0'), ','),
                    rtrim(rtrim(number_format($item['volume_tutup_ml'], 2, ',', '.'), '0'), ',')
                ),
            ]);
        }

        // 7. Tandai detail_transaksi bahwa stok pencuciannya sudah dikurangi agar tidak pernah terpotong dua kali
        $detail->update([
            'jumlah_siklus_cuci'  => $jumlahSiklus,
            'stok_cuci_dikurangi' => true,
        ]);

        return $records;
    }
}
