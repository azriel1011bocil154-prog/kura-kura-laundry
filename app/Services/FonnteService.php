<?php

namespace App\Services;

use App\Models\DetailTransaksi;
use App\Models\Pembayaran;
use App\Models\RiwayatNotifikasiWa;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * FonnteService menangani pengiriman notifikasi WhatsApp otomatis maupun kirim ulang manual
 * menggunakan Fonnte API dan Laravel HTTP Client (`Http::withHeaders(...)`).
 *
 * Keamanan & Keandalan:
 * 1. Token diambil dari `config('services.fonnte.token')` (yang membaca `FONNTE_TOKEN` di `.env`)
 *    dan TIDAK PERNAH ditulis di source code maupun ditampilkan di halaman web / pesan error.
 * 2. Mendukung Mode Pengujian Aman (`FONNTE_SANDBOX_MODE=true` atau saat `FONNTE_TOKEN` belum diisi)
 *    sehingga seluruh alur pembuatan pesan, validasi nomor, dan pencatatan riwayat dapat diuji
 *    tanpa mengirim pesan WhatsApp sungguhan sebelum pengguna siap.
 * 3. Dipisahkan dari transaksi database perubahan status pesanan (`try-catch` terisolasi)
 *    agar kegagalan koneksi atau API Fonnte TIDAK PERNAH membatalkan perubahan status pesanan.
 * 4. Mencegah pengiriman duplikat untuk perubahan status yang sama.
 */
class FonnteService
{
    /**
     * Memicu pengiriman notifikasi WhatsApp otomatis ketika status detail pesanan berubah ke:
     * Dicuci, Dikeringkan, Dijemur, Disetrika, Dikemas, atau Siap Diambil.
     */
    public function kirimNotifikasiPerubahanStatus(
        Transaksi $transaksi,
        DetailTransaksi $detail,
        string $statusBaru,
        ?string $catatan = null
    ): ?RiwayatNotifikasiWa {
        if (!Schema::hasTable('riwayat_notifikasi_wa')) {
            return null;
        }

        // 1. Cek apakah statusBaru termasuk daftar status yang wajib mengirim WhatsApp
        if (!in_array($statusBaru, RiwayatNotifikasiWa::STATUS_TRIGGER_WA, true)) {
            return null;
        }

        // 2. Pastikan status tersebut memang sesuai dengan alur layanan (misal Setrika Saja tidak punya Dicuci)
        $detail->loadMissing(['layanan', 'transaksi.pelanggan']);
        $layanan = $detail->layanan;

        if ($layanan) {
            if (!$layanan->perlu_cuci && in_array($statusBaru, [
                DetailTransaksi::STATUS_DICUCI,
                DetailTransaksi::STATUS_DIKERINGKAN,
                DetailTransaksi::STATUS_DIJEMUR,
            ], true)) {
                return null;
            }

            if (!$layanan->perlu_setrika && $statusBaru === DetailTransaksi::STATUS_DISETRIKA) {
                return null;
            }
        }

        // 3. Pencegahan Duplikasi: Jangan mengirim pesan berulang untuk detail layanan & status yang sama
        $existingNotif = RiwayatNotifikasiWa::where('id_detail', $detail->id_detail)
            ->where('status_trigger', $statusBaru)
            ->first();

        if ($existingNotif) {
            return $existingNotif;
        }

        // 4. Susun format pesan WhatsApp dan simpan record awal
        $pelanggan = $transaksi->pelanggan ?? $detail->transaksi->pelanggan ?? null;
        $nomorTujuan = $pelanggan ? (string) $pelanggan->no_telepon : '';
        $isiPesan = $this->susunPesanStatus($transaksi, $detail, $statusBaru, $catatan);

        $notifikasi = RiwayatNotifikasiWa::create([
            'id_transaksi'      => $transaksi->id_transaksi,
            'id_detail'         => $detail->id_detail,
            'status_trigger'    => $statusBaru,
            'nomor_tujuan'      => $nomorTujuan,
            'isi_pesan'         => $isiPesan,
            'status_pengiriman' => RiwayatNotifikasiWa::STATUS_GAGAL,
            'percobaan_kirim'   => 0,
            'waktu_pengiriman'  => now(),
        ]);

        // 5. Eksekusi pengiriman (terisolasi agar tidak pernah melempar exception ke proses status pesanan)
        return $this->eksekusiKirimKeFonnte($notifikasi, false);
    }

    /**
     * Fitur Kirim Ulang (Retry) berdasarkan tindakan pengguna (Admin / Owner).
     * Pencegahan duplikasi memastikan bahwa notifikasi yang sudah 'Terkirim' tidak dikirim ulang secara tidak sengaja.
     */
    public function kirimUlangNotifikasi(RiwayatNotifikasiWa $notifikasi): RiwayatNotifikasiWa
    {
        if ($notifikasi->isTerkirim()) {
            return $notifikasi;
        }

        // Perbarui nomor tujuan terbaru dari data pelanggan jika sebelumnya nomor pelanggan sempat diperbaiki
        $notifikasi->loadMissing(['transaksi.pelanggan', 'detailTransaksi.layanan']);
        if ($notifikasi->transaksi && $notifikasi->transaksi->pelanggan) {
            $notifikasi->nomor_tujuan = (string) $notifikasi->transaksi->pelanggan->no_telepon;
            $notifikasi->isi_pesan = $this->susunPesanStatus(
                $notifikasi->transaksi,
                $notifikasi->detailTransaksi,
                $notifikasi->status_trigger
            );
        }

        return $this->eksekusiKirimKeFonnte($notifikasi, true);
    }

    /**
     * Menyusun format pesan WhatsApp resmi Kura Kura Laundry yang memuat:
     * - Nama pelanggan
     * - Nomor nota
     * - Status terbaru
     * - Informasi singkat perkembangan pesanan
     * - Nama Kura Kura Laundry
     */
    public function susunPesanStatus(
        Transaksi $transaksi,
        ?DetailTransaksi $detail,
        string $statusTerbaru,
        ?string $catatan = null
    ): string {
        $namaPelanggan = $transaksi->pelanggan->nama ?? 'Pelanggan Yth';
        $noNota = $transaksi->no_nota;
        $namaLayanan = $detail && $detail->layanan
            ? $detail->layanan->nama_layanan . ' (' . $detail->layanan->kategori_harga . ')'
            : 'Pesanan Laundry';
        $kuantitas = $detail && $detail->layanan
            ? $detail->jumlah_formatted . ' ' . ($detail->layanan->satuan === 'm2' ? 'm²' : strtolower($detail->layanan->satuan))
            : '';

        $infoPerkembangan = match ($statusTerbaru) {
            DetailTransaksi::STATUS_DICUCI => 'Cucian Anda saat ini sedang dalam tahap *pencucian* oleh tim operasional kami.',
            DetailTransaksi::STATUS_DIKERINGKAN => 'Cucian Anda telah selesai dicuci dan saat ini sedang *dikeringkan menggunakan mesin dryer*.',
            DetailTransaksi::STATUS_DIJEMUR => 'Cucian Anda telah selesai dicuci dan saat ini sedang dalam proses *penjemuran*.',
            DetailTransaksi::STATUS_DISETRIKA => 'Cucian Anda saat ini sedang dalam tahap *penyetrikaan* agar rapi dan wangi.',
            DetailTransaksi::STATUS_DIKEMAS => 'Cucian Anda telah selesai dirapikan dan saat ini sedang *dikemas (packing)*.',
            DetailTransaksi::STATUS_SIAP_DIAMBIL => 'Kabar gembira! Pesanan laundry Anda *sudah selesai dan SIAP DIAMBIL*. Silakan datang ke outlet dengan membawa atau menunjukkan nomor nota Anda.',
            DetailTransaksi::STATUS_SUDAH_DIAMBIL => 'Pesanan laundry Anda *telah selesai dan SUDAH DIAMBIL*. Terima kasih telah mempercayakan cucian Anda kepada kami, ditunggu kedatangan Anda kembali!',
            default => 'Pesanan laundry Anda sedang kami proses.',
        };

        $estimasiText = $transaksi->estimasi_selesai
            ? $transaksi->estimasi_selesai->format('d M Y, H:i') . ' WIB'
            : '-';

        $barisLayanan = $kuantitas !== ''
            ? "{$namaLayanan} — {$kuantitas}"
            : $namaLayanan;

        $lines = [
            "Halo Kak *{$namaPelanggan}*,",
            "",
            "Berikut informasi perkembangan pesanan Anda di *Kura Kura Laundry*:",
            "• Nomor Nota : *{$noNota}*",
            "• Layanan : {$barisLayanan}",
            "• Status Terbaru : *{$statusTerbaru}*",
        ];

        if ($statusTerbaru !== DetailTransaksi::STATUS_SUDAH_DIAMBIL) {
            $lines[] = "• Estimasi Selesai : {$estimasiText}";
        }

        $catatanTrim = trim((string) $catatan);
        if ($catatanTrim !== '') {
            $lines[] = "• Catatan : {$catatanTrim}";
        }

        $lines[] = "";
        $lines[] = "{$infoPerkembangan}";
        $lines[] = "";
        $lines[] = "Terima kasih telah mempercayakan cucian Anda kepada *Kura Kura Laundry*.";

        return implode("\n", $lines);
    }

    /**
     * Mengirim notifikasi WhatsApp otomatis saat pembayaran (QRIS / konfirmasi kasir) berhasil dicatat.
     */
    public function kirimNotifikasiPembayaran(Pembayaran $pembayaran): ?RiwayatNotifikasiWa
    {
        if (!Schema::hasTable('riwayat_notifikasi_wa')) {
            return null;
        }

        $pembayaran->loadMissing(['transaksi.pelanggan', 'transaksi.pembayaran']);
        $transaksi = $pembayaran->transaksi;
        if (!$transaksi) {
            return null;
        }

        $trigger = substr('Bayar ' . $pembayaran->kode_pembayaran, 0, 30);
        $sudahAda = RiwayatNotifikasiWa::where('id_transaksi', $transaksi->id_transaksi)
            ->where('status_trigger', $trigger)
            ->first();

        if ($sudahAda) {
            return $sudahAda;
        }

        $namaPelanggan = $transaksi->pelanggan->nama ?? 'Pelanggan Yth';
        $nomorTujuan = (string) ($transaksi->pelanggan->no_telepon ?? '');
        $notaUrl = URL::signedRoute('transaksi.public-nota', [
            'transaksi' => $transaksi->id_transaksi,
        ]);

        $isiPesan = implode("\n", [
            "Halo Kak *{$namaPelanggan}*,",
            "",
            "Pembayaran Anda di *Kura Kura Laundry* telah kami terima:",
            "• Nomor Nota : *{$transaksi->no_nota}*",
            "• Kode Bayar : {$pembayaran->kode_pembayaran}",
            "• Nominal Dibayar : *Rp " . number_format((float) $pembayaran->jumlah_bayar, 0, ',', '.') . "* ({$pembayaran->metode_pembayaran})",
            "• Total Tagihan : Rp " . number_format((float) $transaksi->total_harga, 0, ',', '.'),
            "• Sudah Dibayar : Rp " . number_format((float) $transaksi->total_dibayar, 0, ',', '.'),
            "• Sisa Tagihan : Rp " . number_format((float) $transaksi->sisa_tagihan_aktual, 0, ',', '.'),
            "• Status Pembayaran : *" . strtoupper($transaksi->status_pembayaran_label) . "*",
            "• Nota Digital : {$notaUrl}",
            "",
            "Terima kasih telah menggunakan *Kura Kura Laundry* 🙏",
        ]);

        $notifikasi = RiwayatNotifikasiWa::create([
            'id_transaksi'      => $transaksi->id_transaksi,
            'id_detail'         => null,
            'status_trigger'    => $trigger,
            'nomor_tujuan'      => $nomorTujuan,
            'isi_pesan'         => $isiPesan,
            'status_pengiriman' => RiwayatNotifikasiWa::STATUS_GAGAL,
            'percobaan_kirim'   => 0,
        ]);

        return $this->eksekusiKirimKeFonnte($notifikasi, false);
    }

    /**
     * Memvalidasi dan menormalisasi nomor WhatsApp tujuan (contoh: 0812... -> 0812...).
     */
    public function validasiNomorWhatsApp(string $nomor): array
    {
        $cleaned = preg_replace('/[\s\-]+/', '', trim($nomor));

        if ($cleaned === '' || !preg_match('/^(\+62|62|0)8[1-9][0-9]{6,12}$/', $cleaned)) {
            return [
                'valid'  => false,
                'target' => $cleaned,
                'error'  => 'Format nomor WhatsApp pelanggan tidak valid (' . ($nomor ?: 'kosong') . '). Gunakan format 08xx atau 628xx (10-15 digit).',
            ];
        }

        // Normalisasi ke awalan 08 atau 628 sesuai standar Fonnte
        $target = ltrim($cleaned, '+');

        return [
            'valid'  => true,
            'target' => $target,
            'error'  => null,
        ];
    }

    /**
     * Mengirim HTTP POST ke Fonnte API menggunakan Laravel HTTP Client (`Http::withHeaders`).
     * Jika `FONNTE_SANDBOX_MODE=true` atau `FONNTE_TOKEN` kosong, sistem tidak melakukan panggilan keluar
     * yang mengirim pesan sungguhan, melainkan memvalidasi konfigurasi & menyimpan log secara aman.
     */
    protected function eksekusiKirimKeFonnte(RiwayatNotifikasiWa $notifikasi, bool $isManualRetry = false): RiwayatNotifikasiWa
    {
        $token = trim((string) config('services.fonnte.token', ''));
        $apiUrl = trim((string) config('services.fonnte.url', 'https://api.fonnte.com/send'));
        $sandboxMode = (bool) config('services.fonnte.sandbox_mode', true);
        $timeout = max(5, (int) config('services.fonnte.timeout', 15));

        $notifikasi->percobaan_kirim = ((int) $notifikasi->percobaan_kirim) + 1;
        $notifikasi->waktu_pengiriman = now();

        // 1. Validasi format nomor WhatsApp pelanggan terlebih dahulu
        $cekNomor = $this->validasiNomorWhatsApp((string) $notifikasi->nomor_tujuan);
        if (!$cekNomor['valid']) {
            $notifikasi->update([
                'status_pengiriman' => RiwayatNotifikasiWa::STATUS_GAGAL,
                'pesan_error'       => $cekNomor['error'],
                'respons_fonnte'    => json_encode(['status' => false, 'reason' => 'Invalid target phone number']),
            ]);

            return $notifikasi;
        }

        // 2. Jika berada dalam Mode Pengujian Aman (FONNTE_SANDBOX_MODE=true)
        // Tidak mengirim pesan sungguhan sebelum pengguna menyetujui & mengatur FONNTE_SANDBOX_MODE=false di .env
        if ($sandboxMode) {
            $ketToken = $token !== '' ? 'Token .env terdeteksi' : 'Token .env belum diisi';
            $notifikasi->update([
                'status_pengiriman' => RiwayatNotifikasiWa::STATUS_SIMULASI,
                'pesan_error'       => null,
                'respons_fonnte'    => json_encode([
                    'status'  => true,
                    'mode'    => 'SANDBOX_DRY_RUN',
                    'info'    => "Simulasi berhasil ({$ketToken}). Pesan tidak dikirim ke nomor asli karena FONNTE_SANDBOX_MODE=true.",
                    'target'  => $cekNomor['target'],
                ]),
            ]);

            return $notifikasi;
        }

        // 3. Jika FONNTE_SANDBOX_MODE=false namun FONNTE_TOKEN di .env masih kosong
        if ($token === '') {
            $notifikasi->update([
                'status_pengiriman' => RiwayatNotifikasiWa::STATUS_GAGAL,
                'pesan_error'       => 'Konfigurasi FONNTE_TOKEN pada file .env belum diisi.',
                'respons_fonnte'    => json_encode(['status' => false, 'reason' => 'Missing FONNTE_TOKEN in .env']),
            ]);

            return $notifikasi;
        }

        // 4. Kirim request menggunakan Laravel HTTP Client ke Fonnte API
        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->asForm()
                ->post($apiUrl, [
                    'target'      => $cekNomor['target'],
                    'message'     => $notifikasi->isi_pesan,
                    'countryCode' => '62',
                ]);

            $jsonBody = $response->json();
            $rawBody = $this->sanitasiTeksSensitif($response->body(), $token);

            // Fonnte mengembalikan JSON dengan key 'status' => true jika berhasil
            $isSuccess = $response->successful() && is_array($jsonBody) && !empty($jsonBody['status']);

            if ($isSuccess) {
                $notifikasi->update([
                    'status_pengiriman' => RiwayatNotifikasiWa::STATUS_TERKIRIM,
                    'pesan_error'       => null,
                    'respons_fonnte'    => $rawBody,
                ]);
            } else {
                $alasanGagal = is_array($jsonBody) && isset($jsonBody['reason'])
                    ? (string) $jsonBody['reason']
                    : ('HTTP Status ' . $response->status());

                $notifikasi->update([
                    'status_pengiriman' => RiwayatNotifikasiWa::STATUS_GAGAL,
                    'pesan_error'       => 'Pengiriman ditolak oleh Fonnte API: ' . $this->sanitasiTeksSensitif($alasanGagal, $token),
                    'respons_fonnte'    => $rawBody,
                ]);
            }
        } catch (Throwable $e) {
            // Tangkap error jaringan/timeout tanpa membocorkan token dan tanpa menggagalkan proses utama
            $safeMessage = $this->sanitasiTeksSensitif($e->getMessage(), $token);

            $notifikasi->update([
                'status_pengiriman' => RiwayatNotifikasiWa::STATUS_GAGAL,
                'pesan_error'       => 'Gagal terhubung ke server Fonnte API: ' . \Illuminate\Support\Str::limit($safeMessage, 160),
                'respons_fonnte'    => json_encode(['status' => false, 'exception' => 'Connection/Request Error']),
            ]);
        }

        return $notifikasi;
    }

    /**
     * Memastikan token API tidak pernah bocor di dalam teks pesan kesalahan atau respons yang disimpan.
     */
    private function sanitasiTeksSensitif(string $text, string $token): string
    {
        if ($token !== '' && strlen($token) >= 4) {
            $text = str_replace($token, '[REDACTED_FONNTE_TOKEN]', $text);
        }

        return $text;
    }
}
