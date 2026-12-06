<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\QrisTransaksi;
use App\Models\Transaksi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * MidtransQrisService — membuat dan menangani QRIS dinamis via Midtrans Core API.
 *
 * CATATAN KEAMANAN:
 * - Tidak ada secret (server key / client key) yang ditulis hardcoded di source code.
 * - Semua kredensial diambil dari config('services.midtrans.*').
 * - Jika server key belum diisi, pembuatan QRIS dan penerimaan webhook DITOLAK.
 */
class MidtransQrisService
{
    public const MASA_BERLAKU_MENIT = 15;

    private function getBaseUrl(): string
    {
        return rtrim((string) config('services.midtrans.base_url'), '/');
    }

    private function getServerKey(): string
    {
        return trim((string) config('services.midtrans.server_key', ''));
    }

    private function getTimeout(): int
    {
        return max(1, (int) config('services.midtrans.timeout', 30));
    }

    private function isConfigured(): bool
    {
        return $this->getServerKey() !== '';
    }

    private function buildBasicAuthHeader(): string
    {
        return 'Basic ' . base64_encode($this->getServerKey() . ':');
    }

    /**
     * Buat transaksi QRIS baru ke Midtrans dan simpan referensi ke qris_transaksi.
     *
     * @throws ValidationException|\RuntimeException
     */
    public function createQris(Transaksi $transaksi, float $amount, int $userId): QrisTransaksi
    {
        if (! $this->isConfigured()) {
            Log::warning('QRIS: MIDTRANS_SERVER_KEY belum diisi, pembuatan QRIS ditolak.');

            throw new \RuntimeException('Pembayaran QRIS belum dikonfigurasi. Hubungi Owner untuk mengisi kredensial Midtrans.');
        }

        return DB::transaction(function () use ($transaksi, $amount, $userId) {
            /** @var Transaksi $lockedTransaksi */
            $lockedTransaksi = Transaksi::with('pembayaran')
                ->lockForUpdate()
                ->findOrFail($transaksi->id_transaksi);

            $totalTagihan      = round((float) $lockedTransaksi->total_harga, 2);
            $totalSudahDibayar = round((float) $lockedTransaksi->pembayaran->sum('jumlah_bayar'), 2);
            $sisaTagihan       = round(max(0.0, $totalTagihan - $totalSudahDibayar), 2);

            if ($sisaTagihan <= 0.0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nota ' . $lockedTransaksi->no_nota . ' sudah LUNAS.',
                ]);
            }

            $nominalBayar = round($amount, 2);

            if ($nominalBayar <= 0.0) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
                ]);
            }

            if ($nominalBayar > $sisaTagihan + 0.01) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nominal melebihi sisa tagihan! Maksimal: Rp '
                        . number_format($sisaTagihan, 0, ',', '.') . '.',
                ]);
            }

            // Aturan proyek: jika sudah pernah DP, pembayaran berikutnya wajib melunasi sisa.
            if ($totalSudahDibayar > 0 && abs($nominalBayar - $sisaTagihan) > 0.01) {
                throw ValidationException::withMessages([
                    'jumlah_bayar' => 'Nota ini sudah berstatus DP. Pembayaran berikutnya wajib melunasi seluruh sisa tagihan sebesar Rp '
                        . number_format($sisaTagihan, 0, ',', '.') . '.',
                ]);
            }

            // Idempotensi: pakai ulang QR pending yang masih aktif dengan nominal sama.
            $qrAktif = QrisTransaksi::where('id_transaksi', $lockedTransaksi->id_transaksi)
                ->where('status', QrisTransaksi::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->orderByDesc('id_qris')
                ->first();

            if ($qrAktif) {
                if (abs((float) $qrAktif->amount - $nominalBayar) <= 0.01) {
                    return $qrAktif;
                }

                // Nominal berbeda: tutup QR lama supaya hanya satu QR aktif.
                $qrAktif->status = QrisTransaksi::STATUS_EXPIRED;
                $qrAktif->save();

                Log::info('QRIS: QR lama ditutup karena nominal berubah', [
                    'order_id_lama' => $qrAktif->order_id,
                    'amount_lama'   => (float) $qrAktif->amount,
                    'amount_baru'   => $nominalBayar,
                ]);
            }

            $orderId = $this->generateOrderId((int) $lockedTransaksi->id_transaksi);

            $payload = [
                'payment_type'        => 'qris',
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => (int) round($nominalBayar),
                ],
                'qris'          => ['acquirer' => 'gopay'],
                'custom_expiry' => [
                    'expiry_duration' => self::MASA_BERLAKU_MENIT,
                    'unit'            => 'minute',
                ],
            ];

            try {
                $response = Http::withHeaders([
                    'Authorization' => $this->buildBasicAuthHeader(),
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])
                    ->timeout($this->getTimeout())
                    ->post($this->getBaseUrl() . '/v2/charge', $payload);
            } catch (ConnectionException $e) {
                Log::error('QRIS: koneksi ke Midtrans gagal', [
                    'order_id' => $orderId,
                    'error'    => $e->getMessage(),
                ]);

                throw new \RuntimeException('Gagal membuat QRIS. Silakan coba lagi atau hubungi admin.');
            } catch (\Throwable $e) {
                Log::error('QRIS: error tak terduga saat menghubungi Midtrans', [
                    'order_id' => $orderId,
                    'error'    => $e->getMessage(),
                ]);

                throw new \RuntimeException('Gagal membuat QRIS. Silakan coba lagi atau hubungi admin.');
            }

            $body = $response->json();

            if (! $response->successful() || ! is_array($body)) {
                Log::warning('QRIS: charge ditolak Midtrans', [
                    'order_id'    => $orderId,
                    'http_status' => $response->status(),
                    'status_code' => is_array($body) ? ($body['status_code'] ?? null) : null,
                    'status_msg'  => is_array($body) ? ($body['status_message'] ?? null) : null,
                ]);

                throw new \RuntimeException('Gagal membuat QRIS. Silakan coba lagi atau hubungi admin.');
            }

            if (! in_array((string) ($body['status_code'] ?? ''), ['200', '201', '202'], true)) {
                Log::warning('QRIS: status_code Midtrans tidak sukses', [
                    'order_id'    => $orderId,
                    'status_code' => $body['status_code'] ?? null,
                    'status_msg'  => $body['status_message'] ?? null,
                ]);

                throw new \RuntimeException('Gagal membuat QRIS. Silakan coba lagi atau hubungi admin.');
            }

            $qrString = isset($body['qr_string']) && is_string($body['qr_string']) ? $body['qr_string'] : null;
            $qrUrl    = $this->extractQrUrl($body);

            // Minimal salah satu harus ada, kalau tidak kasir tidak bisa menampilkan QR.
            if ($qrString === null && $qrUrl === null) {
                Log::warning('QRIS: response Midtrans tanpa qr_string maupun qr_url', [
                    'order_id' => $orderId,
                ]);

                throw new \RuntimeException('Midtrans tidak mengembalikan kode QR. Silakan coba lagi atau hubungi admin.');
            }

            $qris = new QrisTransaksi([
                'id_transaksi'    => $lockedTransaksi->id_transaksi,
                'id_user'         => $userId,
                'order_id'        => $orderId,
                'amount'          => $nominalBayar,
                'qr_string'       => $qrString,
                'qr_url'          => $qrUrl,
                'gateway_payload' => $body,
                'expires_at'      => now()->addMinutes(self::MASA_BERLAKU_MENIT),
            ]);
            $qris->status = QrisTransaksi::STATUS_PENDING;
            $qris->save();

            Log::info('QRIS: QR baru dibuat', [
                'order_id'     => $orderId,
                'id_transaksi' => $lockedTransaksi->id_transaksi,
                'amount'       => $nominalBayar,
            ]);

            return $qris;
        });
    }

    /**
     * Tangani notifikasi (webhook) dari Midtrans.
     *
     * @throws AccessDeniedHttpException jika signature tidak valid / key belum diset
     */
    public function handleNotification(array $payload): void
    {
        $serverKey = $this->getServerKey();

        // Jangan pernah meloloskan callback saat server key kosong:
        // tanpa key, siapa pun bisa menghitung signature sendiri.
        if ($serverKey === '') {
            Log::error('QRIS webhook ditolak: MIDTRANS_SERVER_KEY belum dikonfigurasi.');

            throw new AccessDeniedHttpException('Server key belum dikonfigurasi.');
        }

        $orderId           = (string) ($payload['order_id'] ?? '');
        $statusCode        = (string) ($payload['status_code'] ?? '');
        $grossAmount       = (string) ($payload['gross_amount'] ?? '');
        $signatureKey      = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $transactionStatus === '') {
            Log::warning('QRIS webhook: field wajib tidak lengkap', [
                'order_id'   => $orderId,
                'ada_status' => $transactionStatus !== '',
            ]);

            throw new AccessDeniedHttpException('Payload webhook tidak lengkap.');
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (! hash_equals($expectedSignature, $signatureKey)) {
            Log::warning('QRIS webhook: signature tidak valid', ['order_id' => $orderId]);

            throw new AccessDeniedHttpException('Signature tidak valid.');
        }

        DB::transaction(function () use ($orderId, $payload) {
            /** @var QrisTransaksi|null $qris */
            $qris = QrisTransaksi::where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $qris) {
                Log::info('QRIS webhook: order_id tidak dikenal', ['order_id' => $orderId]);

                return;
            }

            $this->applyGatewayStatus($qris, $payload);
        });
    }

    /**
     * Terapkan status dari payload gateway ke record QRIS (tanpa verifikasi signature).
     * Dipakai oleh handleNotification (setelah verifikasi) dan checkStatus.
     */
    private function applyGatewayStatus(QrisTransaksi $qris, array $payload): void
    {
        $orderId           = (string) $qris->order_id;
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus       = (string) ($payload['fraud_status'] ?? '');
        $grossAmount       = (string) ($payload['gross_amount'] ?? '');

        // Idempoten: status final tidak boleh diubah lagi oleh webhook berikutnya.
        if ($qris->status === QrisTransaksi::STATUS_PAID) {
            Log::info('QRIS webhook: diabaikan, sudah paid', ['order_id' => $orderId]);

            return;
        }

        // Review hanya boleh diselesaikan manual oleh admin.
        if ($qris->status === QrisTransaksi::STATUS_REVIEW) {
            Log::info('QRIS webhook: diabaikan, status review menunggu tindakan admin', [
                'order_id' => $orderId,
            ]);

            return;
        }

        // Nominal harus cocok (toleransi 0.01).
        $expectedAmount = round((float) $qris->amount, 2);
        $receivedAmount = round((float) $grossAmount, 2);

        if ($grossAmount !== '' && abs($expectedAmount - $receivedAmount) > 0.01) {
            $qris->status          = QrisTransaksi::STATUS_REVIEW;
            $qris->gateway_payload = $payload;
            $qris->save();

            Log::warning('QRIS webhook: nominal tidak cocok, status review', [
                'order_id' => $orderId,
                'expected' => $expectedAmount,
                'received' => $receivedAmount,
            ]);

            return;
        }

        $newStatus = match ($transactionStatus) {
            'settlement' => QrisTransaksi::STATUS_PAID,
            'capture'    => match ($fraudStatus) {
                'accept' => QrisTransaksi::STATUS_PAID,
                default  => QrisTransaksi::STATUS_REVIEW,
            },
            'pending'    => QrisTransaksi::STATUS_PENDING,
            'expire'     => QrisTransaksi::STATUS_EXPIRED,
            'deny', 'cancel', 'failure', 'expired' => QrisTransaksi::STATUS_FAILED,
            default      => null,
        };

        if ($newStatus === null) {
            Log::info('QRIS webhook: transaction_status tidak dikenal', [
                'order_id'           => $orderId,
                'transaction_status' => $transactionStatus,
            ]);

            return;
        }

        // Jangan mundurkan status final (expired/failed) kembali ke pending.
        if ($newStatus === QrisTransaksi::STATUS_PENDING
            && in_array($qris->status, [QrisTransaksi::STATUS_EXPIRED, QrisTransaksi::STATUS_FAILED], true)) {
            $qris->gateway_payload = $payload;
            $qris->save();

            Log::info('QRIS webhook: pending diabaikan karena QR sudah final', [
                'order_id' => $orderId,
                'status'   => $qris->status,
            ]);

            return;
        }

        if ($newStatus === QrisTransaksi::STATUS_PAID) {
            try {
                $pembayaran = app(PembayaranService::class)->catatPembayaran(
                    $qris->transaksi,
                    [
                        'jumlah_bayar'      => $expectedAmount,
                        'metode_pembayaran' => Pembayaran::METODE_QRIS,
                        'tanggal_bayar'     => now()->toDateTimeString(),
                        'keterangan'        => 'Pembayaran QRIS Midtrans ' . $orderId,
                    ],
                    (int) $qris->id_user
                );
            } catch (ValidationException $e) {
                // Transaksi sudah lunas lewat pembayaran lain (tunai/dll): jangan dobel.
                $qris->status          = QrisTransaksi::STATUS_REVIEW;
                $qris->gateway_payload = $payload;
                $qris->save();

                Log::warning('QRIS webhook: transaksi sudah lunas lewat metode lain, status review', [
                    'order_id' => $orderId,
                    'message'  => $e->getMessage(),
                ]);

                return;
            }

            $qris->status          = QrisTransaksi::STATUS_PAID;
            $qris->paid_at         = now();
            $qris->id_pembayaran   = $pembayaran->id_pembayaran;
            $qris->gateway_payload = $payload;
            $qris->save();

            Log::info('QRIS webhook: pembayaran tercatat', [
                'order_id'      => $orderId,
                'id_pembayaran' => $pembayaran->id_pembayaran,
                'jumlah_bayar'  => (float) $pembayaran->jumlah_bayar,
            ]);

            try {
                app(FonnteService::class)->kirimNotifikasiPembayaran($pembayaran);
            } catch (\Throwable $e) {
                report($e);
            }

            return;
        }

        $qris->status          = $newStatus;
        $qris->gateway_payload = $payload;
        $qris->save();

        Log::info('QRIS webhook: status diperbarui', [
            'order_id'           => $orderId,
            'status'             => $newStatus,
            'transaction_status' => $transactionStatus,
        ]);
    }

    /**
     * Cek status QRIS langsung ke Midtrans (fallback bila webhook telat).
     * Response endpoint status tidak membawa signature_key, jadi tidak lewat handleNotification.
     */
    public function checkStatus(QrisTransaksi $qris): QrisTransaksi
    {
        if (! $this->isConfigured()) {
            return $qris;
        }

        $orderId = (string) $qris->order_id;

        try {
            $response = Http::withHeaders([
                'Authorization' => $this->buildBasicAuthHeader(),
                'Accept'        => 'application/json',
            ])
                ->timeout($this->getTimeout())
                ->get($this->getBaseUrl() . '/v2/' . rawurlencode($orderId) . '/status');
        } catch (\Throwable $e) {
            Log::warning('QRIS checkStatus: koneksi gagal', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
            ]);

            return $qris;
        }

        $body = $response->json();

        if (! $response->successful() || ! is_array($body)) {
            Log::warning('QRIS checkStatus: response tidak sukses', [
                'order_id'    => $orderId,
                'http_status' => $response->status(),
            ]);

            return $qris;
        }

        if ((string) ($body['order_id'] ?? '') !== $orderId) {
            Log::warning('QRIS checkStatus: order_id response tidak cocok', [
                'order_id'       => $orderId,
                'response_order' => $body['order_id'] ?? null,
            ]);

            return $qris;
        }

        DB::transaction(function () use ($orderId, $body) {
            /** @var QrisTransaksi|null $fresh */
            $fresh = QrisTransaksi::where('order_id', $orderId)->lockForUpdate()->first();

            if (! $fresh) {
                return;
            }

            $this->applyGatewayStatus($fresh, $body);
        });

        return $qris->fresh();
    }

    /**
     * Kadaluarsa-kan semua QRIS pending yang sudah melewati expires_at.
     */
    public function expirePending(): int
    {
        return QrisTransaksi::where('status', QrisTransaksi::STATUS_PENDING)
            ->where('expires_at', '<', now())
            ->update(['status' => QrisTransaksi::STATUS_EXPIRED]);
    }

    /**
     * Ambil URL gambar QR dari array actions Midtrans.
     */
    private function extractQrUrl(array $body): ?string
    {
        if (empty($body['actions']) || ! is_array($body['actions'])) {
            return null;
        }

        foreach ($body['actions'] as $action) {
            if (is_array($action)
                && ($action['name'] ?? null) === 'generate_qr_code'
                && ! empty($action['url'])) {
                return (string) $action['url'];
            }
        }

        return null;
    }

    /**
     * order_id unik maksimal 50 karakter (batas Midtrans).
     */
    private function generateOrderId(int $idTransaksi): string
    {
        $orderId = 'QRIS-' . $idTransaksi . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));

        return substr($orderId, 0, 50);
    }
}
