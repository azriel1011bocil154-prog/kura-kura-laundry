<?php

namespace App\Services;

use App\Models\DetailTransaksi;
use App\Models\RiwayatStatusPesanan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

class PesananService
{
    public function __construct(
        protected ?StokService $stokService = null,
        protected ?FonnteService $fonnteService = null
    ) {
        $this->stokService = $stokService ?: new StokService();
        $this->fonnteService = $this->fonnteService ?: new FonnteService();
    }

    /**
     * Memperbarui status pengerjaan satu detail layanan ke tahap berikutnya yang sah.
     * Mendukung pengambilan terpisah untuk nota multi-layanan (misal Kilat 12 Jam diambil lebih dulu
     * dibanding Reguler 3 Hari), serta memvalidasi pelunasan pembayaran sebelum pengambilan selesai.
     */
    public function majukanStatusDetail(
        DetailTransaksi $detail,
        int $userId,
        ?string $metodePengeringan = null,
        ?string $keterangan = null,
        int $jumlahSiklus = 1
    ): DetailTransaksi {
        $statusBaruTerpilih = null;
        $transaksiTerbaru = null;

        $updatedDetail = DB::transaction(function () use (
            $detail,
            $userId,
            $metodePengeringan,
            $keterangan,
            $jumlahSiklus,
            &$statusBaruTerpilih,
            &$transaksiTerbaru
        ) {
            $detail = DetailTransaksi::with(['layanan', 'transaksi.pelanggan', 'transaksi.pembayaran'])
                ->lockForUpdate()
                ->findOrFail($detail->id_detail);

            $statusLama = $detail->status_proses_aktif;
            $tahapBerikutnya = $detail->tahap_berikutnya;

            if ($tahapBerikutnya === null) {
                throw ValidationException::withMessages([
                    'status' => 'Item layanan ini sudah berstatus "Sudah Diambil".',
                ]);
            }

            $statusBaru = $tahapBerikutnya;
            $metodeSimpan = $detail->metode_pengeringan;

            if ($tahapBerikutnya === 'PILIH_PENGERINGAN') {
                if (!in_array($metodePengeringan, [DetailTransaksi::METODE_MESIN, DetailTransaksi::METODE_JEMUR], true)) {
                    throw ValidationException::withMessages([
                        'metode_pengeringan' => 'Pilih metode pengeringan: Mesin (Dikeringkan) atau Dijemur.',
                    ]);
                }

                $metodeSimpan = $metodePengeringan;
                $statusBaru = $metodePengeringan === DetailTransaksi::METODE_MESIN
                    ? DetailTransaksi::STATUS_DIKERINGKAN
                    : DetailTransaksi::STATUS_DIJEMUR;
            }

            // PROTEKSI ANTI-CACAT LOGIKA: Jika status akan diubah menjadi 'Sudah Diambil',
            // pastikan tagihan nota sudah LUNAS! Pelanggan tidak boleh mengambil cucian jika masih Belum Bayar / DP.
            if ($statusBaru === DetailTransaksi::STATUS_SUDAH_DIAMBIL && $detail->transaksi && !$detail->transaksi->isLunas()) {
                $sisa = $detail->transaksi->sisa_tagihan_formatted;
                throw ValidationException::withMessages([
                    'pembayaran' => 'Cucian belum dapat diserahkan ("Sudah Diambil") karena nota ini masih memiliki sisa tagihan ' . $sisa . ' (Status: ' . $detail->transaksi->status_pembayaran_label . '). Silakan lunasi pembayaran terlebih dahulu.',
                ]);
            }

            // Pengurangan Stok Bahan Otomatis saat masuk proses Dicuci (atau Disetrika untuk layanan Setrika Saja jika memiliki bahan)
            $ringkasanBahanTerpakai = '';
            $harusKurangiStok = $this->stokService && (
                $statusBaru === DetailTransaksi::STATUS_DICUCI
                || ($statusBaru === DetailTransaksi::STATUS_DISETRIKA && $detail->layanan && !$detail->layanan->perlu_cuci)
            );
            if ($harusKurangiStok) {
                $jumlahSiklusValid = max(1, $jumlahSiklus);
                $pemakaianList = $this->stokService->gunakanBahanUntukPencucian(
                    detail: $detail,
                    jumlahSiklus: $jumlahSiklusValid,
                    userId: $userId
                );

                if (!empty($pemakaianList)) {
                    $detailBahanText = collect($pemakaianList)->map(function ($p) {
                        return ($p->bahan->nama_bahan ?? 'Bahan') . ' -' . number_format((float) $p->volume_terpakai_ml, 0, ',', '.') . ' ml';
                    })->implode(', ');

                    $ringkasanBahanTerpakai = sprintf(' [%d siklus: %s]', $jumlahSiklusValid, $detailBahanText);
                }
            }

            $waktuSekarang = now();

            $updateData = [
                'status_proses'      => $statusBaru,
                'metode_pengeringan' => $metodeSimpan,
            ];

            if ($statusBaru === DetailTransaksi::STATUS_SIAP_DIAMBIL && !$detail->waktu_siap_diambil) {
                $updateData['waktu_siap_diambil'] = $waktuSekarang;
            }

            if ($statusBaru === DetailTransaksi::STATUS_SUDAH_DIAMBIL && !$detail->waktu_diambil) {
                $updateData['waktu_diambil'] = $waktuSekarang;
            }

            $detail->update($updateData);

            $namaLayanan = $detail->layanan
                ? $detail->layanan->nama_layanan . ' (' . $detail->layanan->kategori_harga . ')'
                : 'Item Layanan';

            $catatanLog = ($keterangan ?: $this->buatKeteranganOtomatis($namaLayanan, $statusLama, $statusBaru, $metodeSimpan)) . $ringkasanBahanTerpakai;

            if (Schema::hasTable('riwayat_status_pesanan')) {
                RiwayatStatusPesanan::create([
                    'id_transaksi'       => $detail->id_transaksi,
                    'id_detail'          => $detail->id_detail,
                    'id_user'            => $userId,
                    'status_sebelumnya'  => $statusLama,
                    'status_baru'        => $statusBaru,
                    'metode_pengeringan' => $tahapBerikutnya === 'PILIH_PENGERINGAN' ? $metodeSimpan : null,
                    'keterangan'         => $catatanLog,
                    'waktu_perubahan'    => $waktuSekarang,
                ]);
            }

            $transaksiTerbaru = $this->sinkronkanStatusNota($detail->id_transaksi, $waktuSekarang);
            $statusBaruTerpilih = $statusBaru;

            return $detail->fresh(['layanan', 'transaksi.pelanggan', 'pemakaianBahan.bahan']);
        });

        if ($transaksiTerbaru && $statusBaruTerpilih) {
            $this->siapkanHookNotifikasiTahap9($transaksiTerbaru, $updatedDetail, $statusBaruTerpilih, $keterangan);
        }

        return $updatedDetail->fresh(['layanan', 'transaksi.pelanggan', 'pemakaianBahan.bahan', 'notifikasiWa']);
    }

    public function catatRiwayatAwalTransaksi(Transaksi $transaksi, int $userId): void
    {
        if (!Schema::hasTable('riwayat_status_pesanan')) {
            return;
        }

        $transaksi->loadMissing('detailTransaksi.layanan');
        $waktu = $transaksi->tanggal_transaksi ?: now();

        foreach ($transaksi->detailTransaksi as $detail) {
            $namaLayanan = $detail->layanan
                ? $detail->layanan->nama_layanan . ' (' . $detail->layanan->kategori_harga . ')'
                : 'Item Layanan';

            RiwayatStatusPesanan::create([
                'id_transaksi'       => $transaksi->id_transaksi,
                'id_detail'          => $detail->id_detail,
                'id_user'            => $userId,
                'status_sebelumnya'  => null,
                'status_baru'        => DetailTransaksi::STATUS_DITERIMA,
                'metode_pengeringan' => null,
                'keterangan'         => 'Pesanan "' . $namaLayanan . '" diterima.',
                'waktu_perubahan'    => $waktu,
            ]);
        }
    }

    /**
     * Menyinkronkan status utama nota berdasarkan seluruh item di dalamnya,
     * termasuk mendukung status 'Sebagian Diambil' atau 'Sebagian Siap' jika pelanggan
     * memesan beberapa layanan dengan durasi estimasi yang berbeda dalam 1 nota.
     */
    public function sinkronkanStatusNota(int $idTransaksi, $waktuSekarang = null): Transaksi
    {
        $waktuSekarang = $waktuSekarang ?: now();

        /** @var Transaksi $transaksi */
        $transaksi = Transaksi::with('detailTransaksi')->lockForUpdate()->findOrFail($idTransaksi);
        $details = $transaksi->detailTransaksi;

        if ($details->isEmpty()) {
            return $transaksi;
        }

        $statuses = $details->pluck('status_proses')->map(fn ($s) => $s ?: DetailTransaksi::STATUS_DITERIMA)->all();
        $uniqueStatuses = array_values(array_unique($statuses));

        $allSudahDiambil = count($uniqueStatuses) === 1 && $uniqueStatuses[0] === DetailTransaksi::STATUS_SUDAH_DIAMBIL;
        $someSudahDiambil = in_array(DetailTransaksi::STATUS_SUDAH_DIAMBIL, $statuses, true);
        $someSiapDiambil = in_array(DetailTransaksi::STATUS_SIAP_DIAMBIL, $statuses, true);

        $allReadyOrTaken = collect($statuses)->every(fn ($s) => in_array($s, [
            DetailTransaksi::STATUS_SIAP_DIAMBIL,
            DetailTransaksi::STATUS_SUDAH_DIAMBIL,
        ], true));

        if ($allSudahDiambil) {
            $statusNota = DetailTransaksi::STATUS_SUDAH_DIAMBIL;
        } elseif ($allReadyOrTaken) {
            $statusNota = DetailTransaksi::STATUS_SIAP_DIAMBIL;
        } elseif ($someSudahDiambil) {
            $statusNota = 'Sebagian Diambil';
        } elseif ($someSiapDiambil) {
            $statusNota = 'Sebagian Siap';
        } elseif (count($uniqueStatuses) === 1) {
            $statusNota = $uniqueStatuses[0];
        } else {
            $statusNota = 'Sedang Diproses';
        }

        $updateTransaksi = [
            'status_pesanan' => $statusNota,
        ];

        if (in_array($statusNota, [DetailTransaksi::STATUS_SIAP_DIAMBIL, 'Sebagian Siap'], true) && !$transaksi->waktu_siap_diambil) {
            $updateTransaksi['waktu_siap_diambil'] = $waktuSekarang;
        }

        if ($statusNota === DetailTransaksi::STATUS_SUDAH_DIAMBIL) {
            if (!$transaksi->waktu_siap_diambil) {
                $updateTransaksi['waktu_siap_diambil'] = $waktuSekarang;
            }
            if (!$transaksi->waktu_diambil) {
                $updateTransaksi['waktu_diambil'] = $waktuSekarang;
            }
        }

        $transaksi->update($updateTransaksi);

        return $transaksi->fresh(['pelanggan', 'user', 'detailTransaksi.layanan']);
    }

    private function buatKeteranganOtomatis(
        string $namaLayanan,
        string $statusLama,
        string $statusBaru,
        ?string $metodePengeringan
    ): string {
        if ($statusLama === DetailTransaksi::STATUS_DICUCI && in_array($statusBaru, [DetailTransaksi::STATUS_DIKERINGKAN, DetailTransaksi::STATUS_DIJEMUR], true)) {
            $metodeLabel = $metodePengeringan === DetailTransaksi::METODE_MESIN
                ? 'Mesin Pengering'
                : 'Dijemur';

            return sprintf('"%s": %s -> %s (%s).', $namaLayanan, $statusLama, $statusBaru, $metodeLabel);
        }

        return sprintf('"%s": %s -> %s.', $namaLayanan, $statusLama, $statusBaru);
    }

    protected function siapkanHookNotifikasiTahap9(
        Transaksi $transaksi,
        DetailTransaksi $detail,
        string $statusBaru,
        ?string $catatan = null
    ): void {
        try {
            if ($this->fonnteService) {
                $this->fonnteService->kirimNotifikasiPerubahanStatus($transaksi, $detail, $statusBaru, $catatan);
            }
        } catch (Throwable $e) {
            // Perubahan status tetap tersimpan, tetapi kegagalan notifikasi harus terlihat di log.
            report($e);
        }
    }
}
