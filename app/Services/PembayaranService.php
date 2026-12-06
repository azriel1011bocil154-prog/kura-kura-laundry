<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * PembayaranService menangani aturan pembayaran Kura Kura Laundry:
 * 1. Saat status masih 'Belum Bayar' (Termin 1): Pelanggan bebas membayar DP berapa saja (> Rp 0) atau langsung Lunas.
 * 2. Saat status sudah 'DP' (Termin 2 / Pelunasan): Pembayaran berikutnya WAJIB langsung melunasi seluruh sisa tagihan
 *    (`jumlah_bayar == sisa_tagihan`). Sistem menolak cicilan bertahap kedua yang masih menyisakan hutang.
 * 3. Menolak pembayaran melebihi tagihan atau nominal <= 0.
 */
class PembayaranService
{
    public function generateKodePembayaran(?Carbon $tanggal = null): string
    {
        $tanggal = $tanggal ?: now();
        $prefix = 'BYR-' . $tanggal->format('Ymd') . '-';

        $last = Pembayaran::where('kode_pembayaran', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('kode_pembayaran')
            ->first();

        $nextNumber = 1;
        if ($last) {
            $lastSeq = (int) substr($last->kode_pembayaran, strlen($prefix));
            $nextNumber = $lastSeq + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = Pembayaran::where('kode_pembayaran', $candidate)->lockForUpdate()->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    public function catatPembayaran(Transaksi $transaksi, array $validatedData, int $userId): Pembayaran
    {
        return DB::transaction(function () use ($transaksi, $validatedData, $userId) {
            /** @var Transaksi $lockedTransaksi */
            $lockedTransaksi = Transaksi::with('pembayaran')
                ->lockForUpdate()
                ->findOrFail($transaksi->id_transaksi);

            $totalTagihan = round((float) $lockedTransaksi->total_harga, 2);
            $totalSudahDibayar = round((float) $lockedTransaksi->pembayaran->sum('jumlah_bayar'), 2);
            $sisaTagihanSaatIni = round(max(0.0, $totalTagihan - $totalSudahDibayar), 2);

            if ($sisaTagihanSaatIni <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nota transaksi ' . $lockedTransaksi->no_nota . ' sudah LUNAS.',
                ]);
            }

            $nominalBayar = round((float) $validatedData['jumlah_bayar'], 2);

            if ($nominalBayar <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
                ]);
            }

            if ($nominalBayar > $sisaTagihanSaatIni) {
                $sisaFormatted = 'Rp ' . number_format($sisaTagihanSaatIni, 0, ',', '.');
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nominal pembayaran melebihi sisa tagihan! Maksimal yang dapat dibayar adalah ' . $sisaFormatted . '.',
                ]);
            }

            // ATURAN REVISI: Jika sebelumnya sudah pernah bayar DP (totalSudahDibayar > 0),
            // maka pembayaran berikutnya WAJIB langsung LUNAS sebesar sisa tagihan!
            if ($totalSudahDibayar > 0 && abs($nominalBayar - $sisaTagihanSaatIni) > 0.01) {
                $sisaFormatted = 'Rp ' . number_format($sisaTagihanSaatIni, 0, ',', '.');
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nota ini sudah berstatus DP. Pembayaran tahap kedua wajib langsung melunasi seluruh sisa tagihan sebesar ' . $sisaFormatted . '.',
                ]);
            }

            $tanggalBayar = !empty($validatedData['tanggal_bayar'])
                ? Carbon::parse($validatedData['tanggal_bayar'])
                : now();

            $kodePembayaran = $this->generateKodePembayaran($tanggalBayar);
            $totalBayarBaru = round($totalSudahDibayar + $nominalBayar, 2);
            $sisaTagihanBaru = round(max(0.0, $totalTagihan - $totalBayarBaru), 2);

            $keteranganInput = trim((string) ($validatedData['keterangan'] ?? ''));
            if ($keteranganInput === '') {
                if ($sisaTagihanBaru == 0.0 && $totalSudahDibayar == 0.0) {
                    $keteranganInput = 'Pembayaran Lunas Langsung';
                } elseif ($sisaTagihanBaru == 0.0) {
                    $keteranganInput = 'Pelunasan Sisa Tagihan (Setelah DP)';
                } else {
                    $keteranganInput = 'Pembayaran DP (Uang Muka)';
                }
            }

            $pembayaran = Pembayaran::create([
                'kode_pembayaran'   => $kodePembayaran,
                'id_transaksi'      => $lockedTransaksi->id_transaksi,
                'id_user'           => $userId,
                'jumlah_bayar'      => $nominalBayar,
                'metode_pembayaran' => $validatedData['metode_pembayaran'],
                'tanggal_bayar'     => $tanggalBayar,
                'keterangan'        => $keteranganInput,
            ]);

            $this->sinkronkanRingkasanPembayaran($lockedTransaksi->id_transaksi);

            return $pembayaran->load(['transaksi.pelanggan', 'user']);
        });
    }

    public function sinkronkanRingkasanPembayaran(int $idTransaksi): Transaksi
    {
        /** @var Transaksi $transaksi */
        $transaksi = Transaksi::with('pembayaran')->lockForUpdate()->findOrFail($idTransaksi);

        $totalTagihan = round((float) $transaksi->total_harga, 2);
        $totalDibayar = round((float) $transaksi->pembayaran->sum('jumlah_bayar'), 2);
        $sisaTagihan = round(max(0.0, $totalTagihan - $totalDibayar), 2);

        if ($totalDibayar <= 0) {
            $statusPembayaran = Transaksi::BAYAR_BELUM_BAYAR;
        } elseif ($sisaTagihan > 0) {
            $statusPembayaran = Transaksi::BAYAR_DP;
        } else {
            $statusPembayaran = Transaksi::BAYAR_LUNAS;
        }

        $transaksi->update([
            'total_bayar'       => $totalDibayar,
            'sisa_tagihan'      => $sisaTagihan,
            'status_pembayaran' => $statusPembayaran,
        ]);

        return $transaksi->fresh(['pelanggan', 'user', 'pembayaran.user', 'detailTransaksi.layanan']);
    }
}
