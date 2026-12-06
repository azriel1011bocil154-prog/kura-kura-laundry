<?php

namespace App\Services;

use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class TransaksiService
{
    public function __construct(
        protected ?PesananService $pesananService = null,
        protected ?PembayaranService $pembayaranService = null
    ) {
        $this->pesananService = $pesananService ?: new PesananService();
        $this->pembayaranService = $pembayaranService ?: new PembayaranService();
    }

    public function generateNomorNota(?Carbon $tanggal = null): string
    {
        $tanggal = $tanggal ?: now();
        $datePrefix = 'KKL-' . $tanggal->format('Ymd') . '-';

        $lastTransaksi = Transaksi::where('no_nota', 'like', $datePrefix . '%')
            ->lockForUpdate()
            ->orderByDesc('no_nota')
            ->first();

        $nextNumber = 1;

        if ($lastTransaksi) {
            $lastSequence = (int) substr($lastTransaksi->no_nota, strlen($datePrefix));
            $nextNumber = $lastSequence + 1;
        }

        do {
            $candidateNota = $datePrefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = Transaksi::where('no_nota', $candidateNota)->lockForUpdate()->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidateNota;
    }

    public function simpanTransaksi(array $validatedData, int $userId): Transaksi
    {
        return DB::transaction(function () use ($validatedData, $userId) {
            $itemsInput = $validatedData['items'] ?? [];

            if (empty($itemsInput)) {
                throw ValidationException::withMessages([
                    'items' => 'Minimal harus ada 1 layanan yang dipilih dalam nota transaksi.',
                ]);
            }

            $layananIds = collect($itemsInput)->pluck('id_layanan')->unique()->values()->all();

            $layananMap = Layanan::whereIn('id_layanan', $layananIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_layanan');
            $jumlahDimintaPerLayanan = collect($itemsInput)
                ->groupBy(fn ($item) => (int) ($item['id_layanan'] ?? 0))
                ->map(fn ($rows) => round((float) $rows->sum(fn ($row) => (float) ($row['jumlah'] ?? 0)), 2));

            foreach ($jumlahDimintaPerLayanan as $idLayanan => $jumlahDiminta) {
                $layanan = $layananMap->get((int) $idLayanan);
                if (!$layanan || $layanan->max_menerima === null) {
                    continue;
                }
                $jumlahAktif = (float) DetailTransaksi::query()
                    ->where('id_layanan', $idLayanan)
                    ->whereHas('transaksi', fn ($query) => $query->where('status_pembayaran', '!=', Transaksi::BAYAR_LUNAS))
                    ->sum('jumlah');
                if ($jumlahAktif + (float) $jumlahDiminta > (float) $layanan->max_menerima + 0.00001) {
                    $sisa = max(0, (float) $layanan->max_menerima - $jumlahAktif);
                    throw ValidationException::withMessages([
                        'items' => 'Kapasitas layanan "' . $layanan->nama_layanan . '" penuh. Sisa kapasitas: ' . rtrim(rtrim(number_format($sisa, 2, ',', '.'), '0'), ',') . ' ' . $layanan->satuan . '.',
                    ]);
                }
            }

            $waktuTransaksi = now();
            $preparedDetails = [];
            $totalTransaksi = 0.0;
            $estimasiTerakhirNota = null;

            foreach ($itemsInput as $idx => $item) {
                $idLayanan = (int) $item['id_layanan'];
                $jumlah = round((float) $item['jumlah'], 2);

                /** @var Layanan|null $layanan */
                $layanan = $layananMap->get($idLayanan);

                if (!$layanan || !$layanan->status_aktif) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.id_layanan" => 'Layanan pada baris ke-' . ($idx + 1) . ' sudah tidak aktif.',
                    ]);
                }

                if ($layanan->max_menerima !== null) {
                    $totalAktif = (float) $layanan->jumlah_aktif;
                    $jumlahDiminta = (float) ($jumlahDimintaPerLayanan[$idLayanan] ?? $jumlah);
                    if ($totalAktif + $jumlahDiminta > (float) $layanan->max_menerima + 0.00001) {
                        $sisa = max(0, (float) $layanan->max_menerima - $totalAktif);
                        throw ValidationException::withMessages([
                            "items.{$idx}.id_layanan" => 'Kapasitas layanan "' . $layanan->nama_layanan . '" penuh. Sisa kapasitas: ' . rtrim(rtrim(number_format($sisa, 2, ',', '.'), '0'), ',') . ' ' . $layanan->satuan . '.',
                        ]);
                    }
                }

                if ($jumlah <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.jumlah" => 'Jumlah atau berat pada baris ke-' . ($idx + 1) . ' harus lebih dari 0.',
                    ]);
                }

                if (!$layanan->allowsDecimalQuantity() && floor($jumlah) != $jumlah) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.jumlah" => 'Layanan "' . $layanan->nama_layanan . '" (' . $layanan->satuan . ') wajib menggunakan angka bulat.',
                    ]);
                }

                $hargaSatuan = round((float) $layanan->harga, 2);
                $subtotal = round($jumlah * $hargaSatuan, 2);
                $totalTransaksi = round($totalTransaksi + $subtotal, 2);

                $durasiJam = max(1, (int) ($layanan->estimasi_jam ?: 48));
                $estimasiItem = $waktuTransaksi->copy()->addHours($durasiJam);

                if ($estimasiTerakhirNota === null || $estimasiItem->gt($estimasiTerakhirNota)) {
                    $estimasiTerakhirNota = $estimasiItem->copy();
                }

                $preparedDetails[] = [
                    'id_layanan'              => $layanan->id_layanan,
                    'nama_layanan_snapshot'   => $layanan->nama_layanan,
                    'kategori_harga_snapshot' => $layanan->kategori_harga,
                    'satuan_snapshot'         => $layanan->satuan,
                    'jumlah'                  => $jumlah,
                    'harga_satuan'            => $hargaSatuan,
                    'subtotal'                => $subtotal,
                    'estimasi_selesai'        => $estimasiItem,
                ];
            }

            $noNota = $this->generateNomorNota($waktuTransaksi);

            $transaksiData = [
                'id_pelanggan'      => (int) $validatedData['id_pelanggan'],
                'id_user'           => $userId,
                'no_nota'           => $noNota,
                'tanggal_transaksi' => $waktuTransaksi,
                'estimasi_selesai'  => $estimasiTerakhirNota ?: $waktuTransaksi->copy()->addHours(48),
                'total_harga'       => $totalTransaksi,
                'catatan'           => $validatedData['catatan'] ?? null,
            ];

            if (Schema::hasColumn('transaksi', 'status_pesanan')) {
                $transaksiData['status_pesanan'] = DetailTransaksi::STATUS_DITERIMA;
            }

            if (Schema::hasColumn('transaksi', 'total_bayar')) {
                $transaksiData['total_bayar'] = 0;
                $transaksiData['sisa_tagihan'] = $totalTransaksi;
                $transaksiData['status_pembayaran'] = Transaksi::BAYAR_BELUM_BAYAR;
            }

            $transaksi = Transaksi::create($transaksiData);

            $hasSnapshotCols = Schema::hasColumn('detail_transaksi', 'nama_layanan_snapshot');
            $hasStatusCol = Schema::hasColumn('detail_transaksi', 'status_proses');
            $hasEstimasiCol = Schema::hasColumn('detail_transaksi', 'estimasi_selesai');

            foreach ($preparedDetails as $detail) {
                $detailData = [
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_layanan'   => $detail['id_layanan'],
                    'jumlah'       => $detail['jumlah'],
                    'harga_satuan' => $detail['harga_satuan'],
                    'subtotal'     => $detail['subtotal'],
                ];

                if ($hasSnapshotCols) {
                    $detailData['nama_layanan_snapshot'] = $detail['nama_layanan_snapshot'];
                    $detailData['kategori_harga_snapshot'] = $detail['kategori_harga_snapshot'];
                    $detailData['satuan_snapshot'] = $detail['satuan_snapshot'];
                }

                if ($hasStatusCol) {
                    $detailData['status_proses'] = DetailTransaksi::STATUS_DITERIMA;
                }

                if ($hasEstimasiCol) {
                    $detailData['estimasi_selesai'] = $detail['estimasi_selesai'];
                }

                DetailTransaksi::create($detailData);
            }

            if ($this->pesananService) {
                $this->pesananService->catatRiwayatAwalTransaksi($transaksi, $userId);
            }

            $tipeBayarAwal = (string) ($validatedData['tipe_bayar_awal'] ?? 'nanti');
            if (in_array($tipeBayarAwal, ['dp', 'lunas'], true) && $this->pembayaranService) {
                $nominalBayarAwal = $tipeBayarAwal === 'lunas'
                    ? $totalTransaksi
                    : round((float) ($validatedData['jumlah_bayar_awal'] ?? 0), 2);

                if ($nominalBayarAwal > 0 && ($validatedData['metode_bayar_awal'] ?? 'Tunai') !== 'QRIS') {
                    $metodeAwal = 'Tunai';

                    $this->pembayaranService->catatPembayaran($transaksi, [
                        'jumlah_bayar'      => $nominalBayarAwal,
                        'metode_pembayaran' => $metodeAwal,
                        'tanggal_bayar'     => $waktuTransaksi->format('Y-m-d H:i:s'),
                        'keterangan'        => $nominalBayarAwal >= $totalTransaksi ? 'Pembayaran Lunas Saat Buat Nota' : 'Pembayaran DP Awal Saat Buat Nota',
                    ], $userId);
                }
            }

            // Kirim notifikasi WhatsApp otomatis ke pelanggan saat transaksi dibuat
            $this->kirimWhatsAppOtomatis($transaksi);

            return $transaksi->fresh(['pelanggan', 'user', 'detailTransaksi.layanan', 'pembayaran']);
        });
    }

    protected function kirimWhatsAppOtomatis(Transaksi $transaksi): void
    {
        try {
            $transaksi->loadMissing(['pelanggan', 'detailTransaksi.layanan', 'pembayaran']);
            $pelanggan = $transaksi->pelanggan;
            $noTelepon = $pelanggan?->no_telepon ?? '';

            if (! $noTelepon) {
                return;
            }

            $phone = $this->formatPhoneNumber($noTelepon);
            $caption = $this->buildStatusWhatsAppCaption($transaksi);
            $fonnteToken = trim((string) config('services.fonnte.token'));
            $fonnteUrl = trim((string) config('services.fonnte.url', 'https://api.fonnte.com/send'));

            if ((bool) config('services.fonnte.sandbox_mode', true)) {
                return;
            }
            if ($fonnteToken === '') {
                return;
            }

            Http::withHeaders(['Authorization' => $fonnteToken])
                ->asForm()
                ->timeout(max(5, (int) config('services.fonnte.timeout', 15)))
                ->post($fonnteUrl, [
                    'target' => $phone,
                    'message' => $caption,
                    'countryCode' => '62',
                ]);
        } catch (\Throwable $e) {
            // Log error tapi jangan gagal transaksi
            report($e);
        }
    }

    protected function formatPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '08')) {
            return '62' . substr($phone, 1);
        }
        if (str_starts_with($phone, '628')) {
            return $phone;
        }
        if (str_starts_with($phone, '8')) {
            return '62' . $phone;
        }
        return $phone;
    }

    protected function buildStatusWhatsAppCaption(Transaksi $transaksi): string
    {
        $layanan = $transaksi->detailTransaksi->map(function ($detail) {
            $nama = $detail->layanan?->nama_layanan ?? 'Layanan';
            return '• ' . $nama . ': ' . $detail->jumlah_formatted . ' x ' . $detail->harga_satuan_formatted . ' = ' . $detail->subtotal_formatted;
        })->implode("\n");
        $totalTerbayar = (float) $transaksi->total_dibayar;
        $sisa = (float) $transaksi->sisa_tagihan_aktual;
        $status = $transaksi->status_pembayaran_label;
        $notaUrl = URL::signedRoute('transaksi.public-nota', [
            'transaksi' => $transaksi->id_transaksi,
        ]);

        return implode("\n", [
            '🧺 *KURA KURA LAUNDRY*',
            'Nota: *' . $transaksi->no_nota . '*',
            'Pelanggan: ' . ($transaksi->pelanggan?->nama ?? '-'),
            'Rincian layanan:', $layanan ?: '• -',
            'Total tagihan: Rp ' . number_format((float) $transaksi->total_harga, 0, ',', '.'),
            'Sudah dibayar: Rp ' . number_format($totalTerbayar, 0, ',', '.'),
            'Sisa tagihan: Rp ' . number_format($sisa, 0, ',', '.'),
            'Status pembayaran: *' . strtoupper($status) . '*',
            'Tanggal: ' . ($transaksi->tanggal_transaksi?->format('d/m/Y H:i') ?? '-'),
            'Nota lengkap: ' . $notaUrl,
            'Terima kasih telah menggunakan Kura Kura Laundry 🙏',
        ]);
    }
}
