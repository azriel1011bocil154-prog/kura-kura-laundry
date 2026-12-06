<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Pelanggan;
use App\Models\QrisTransaksi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QrisGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Konfigurasi Midtrans untuk environment test (tidak menyentuh .env asli).
        config([
            'services.midtrans.server_key'    => $this->serverKey(),
            'services.midtrans.client_key'    => 'test-client-key',
            'services.midtrans.merchant_id'   => 'MOCK123',
            'services.midtrans.is_production' => false,
            'services.midtrans.base_url'      => 'https://api.sandbox.midtrans.com',
            'services.midtrans.timeout'       => 10,
        ]);
    }

    private function serverKey(): string
    {
        return 'test-server-key-Midtrans-Sandbox';
    }

    private function createUser(string $role = 'owner'): User
    {
        return User::factory()->create([
            'role'      => $role,
            'is_active' => true,
        ]);
    }

    private function buildSignature(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    private function fakeChargeResponse(string $orderId, int $grossAmount, bool $withActions = true): array
    {
        return [
            'status_code'        => '201',
            'status_message'     => 'Transaction created',
            'transaction_id'     => 'trx-' . $orderId,
            'order_id'           => $orderId,
            'merchant_id'        => 'MOCK123',
            'gross_amount'       => (string) $grossAmount,
            'payment_type'       => 'qris',
            'transaction_time'   => now()->format('Y-m-d H:i:s'),
            'transaction_status' => 'pending',
            'fraud_status'       => 'accept',
            'qr_string'          => '000201010212' . str_repeat('A', 100),
            'actions'            => $withActions
                ? [['name' => 'generate_qr_code', 'url' => 'https://api.sandbox.midtrans.com/' . $orderId . '/qr']]
                : [],
        ];
    }

    private function fakeWebhookPayload(string $orderId, string $transactionStatus, string $fraudStatus = 'accept', string $grossAmount = '10000', bool $validSignature = true): array
    {
        $statusCode = match ($transactionStatus) {
            'settlement', 'capture' => '200',
            'pending'               => '201',
            'expire'                => '404',
            'deny', 'cancel', 'failure' => '403',
            default                 => '200',
        };

        $signatureKey = $validSignature
            ? $this->buildSignature($orderId, $statusCode, $grossAmount, $this->serverKey())
            : 'invalid-signature';

        return [
            'transaction_time'   => now()->format('Y-m-d H:i:s'),
            'transaction_status' => $transactionStatus,
            'transaction_id'     => 'trx-webhook-' . $orderId,
            'status_code'        => $statusCode,
            'status_message'     => 'Midtrans notification',
            'gross_amount'       => $grossAmount,
            'order_id'           => $orderId,
            'payment_type'       => 'qris',
            'fraud_status'       => $fraudStatus,
            'signature_key'      => $signatureKey,
        ];
    }

    private function buatQris(Transaksi $transaksi, User $user, string $suffix, float $amount = 80000, string $status = QrisTransaksi::STATUS_PENDING): QrisTransaksi
    {
        $qris = new QrisTransaksi([
            'id_transaksi' => $transaksi->id_transaksi,
            'id_user'      => $user->id,
            'order_id'     => 'QRIS-' . $transaksi->id_transaksi . '-' . $suffix,
            'amount'       => $amount,
            'qr_string'    => '000201010212' . str_repeat('B', 50),
            'qr_url'       => 'https://api.sandbox.midtrans.com/' . $suffix . '/qr',
            'expires_at'   => now()->addMinutes(15),
        ]);
        $qris->status = $status;
        $qris->save();

        return $qris;
    }

    private function createTransaksiLunas(User $user): Transaksi
    {
        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Test',
            'no_telepon' => '081234567890',
        ]);

        return Transaksi::create([
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $user->id,
            'no_nota'           => 'QRIS-TEST-LUNAS',
            'tanggal_transaksi' => now(),
            'total_harga'       => 50000,
            'total_bayar'       => 50000,
            'sisa_tagihan'      => 0,
            'status_pembayaran' => Transaksi::BAYAR_LUNAS,
            'status_pesanan'    => 'Diterima',
            'estimasi_selesai'  => now()->addDays(2),
        ]);
    }

    private function createTransaksiDp(User $user): Transaksi
    {
        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Test',
            'no_telepon' => '081234567890',
        ]);

        $transaksi = Transaksi::create([
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $user->id,
            'no_nota'           => 'QRIS-TEST-DP',
            'tanggal_transaksi' => now(),
            'total_harga'       => 100000,
            'total_bayar'       => 30000,
            'sisa_tagihan'      => 70000,
            'status_pembayaran' => Transaksi::BAYAR_DP,
            'status_pesanan'    => 'Diterima',
            'estimasi_selesai'  => now()->addDays(2),
        ]);

        Pembayaran::create([
            'kode_pembayaran'   => 'BYR-TEST-001',
            'id_transaksi'      => $transaksi->id_transaksi,
            'id_user'           => $user->id,
            'jumlah_bayar'      => 30000,
            'metode_pembayaran' => Pembayaran::METODE_TUNAI,
            'tanggal_bayar'     => now(),
            'keterangan'        => 'DP awal',
        ]);

        return $transaksi->fresh();
    }

    private function createTransaksiBelumBayar(User $user): Transaksi
    {
        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Test',
            'no_telepon' => '081234567890',
        ]);

        return Transaksi::create([
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $user->id,
            'no_nota'           => 'QRIS-TEST-BELUM',
            'tanggal_transaksi' => now(),
            'total_harga'       => 80000,
            'total_bayar'       => 0,
            'sisa_tagihan'      => 80000,
            'status_pembayaran' => Transaksi::BAYAR_BELUM_BAYAR,
            'status_pesanan'    => 'Diterima',
            'estimasi_selesai'  => now()->addDays(2),
        ]);
    }

    // --- 1. Generate QRIS sukses ---
    public function test_generate_qris_sukses(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-MOCK-ABCD', 80000),
                201
            ),
        ]);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 80000,
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['order_id', 'amount', 'qr_string', 'qr_url', 'expires_at', 'status'])
            ->assertJson([
                'amount' => 80000,
                'status' => 'pending',
            ]);

        $orderId = $response->json('order_id');

        $this->assertIsString($orderId);
        $this->assertStringStartsWith('QRIS-' . $transaksi->id_transaksi . '-', $orderId);
        $this->assertLessThanOrEqual(50, strlen($orderId));

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id'     => $orderId,
            'id_transaksi' => $transaksi->id_transaksi,
            'status'       => 'pending',
        ]);

        $this->assertSame(80000.0, (float) QrisTransaksi::first()->amount);
    }

    // --- 2. Nominal 0 ditolak ---
    public function test_nominal_nol_ditolak(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 0,
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 3. Nominal negatif ditolak ---
    public function test_nominal_negatif_ditolak(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => -5000,
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 4. Nominal melebihi sisa ditolak ---
    public function test_nominal_melebihi_sisa_ditolak(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 90000,
            ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('Nominal melebihi sisa tagihan!', $response->json('message'));
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 5. Transaksi sudah Lunas ditolak ---
    public function test_transaksi_lunas_ditolak(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiLunas($user);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 1000,
            ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('sudah LUNAS', $response->json('message'));
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 6. Generate ganda dengan amount sama mengembalikan order_id yang sama (idempoten) ---
    public function test_generate_ganda_amount_sama_idempoten(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-MOCK-IDEM', 80000),
                201
            ),
        ]);

        $response1 = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 80000,
            ]);

        $response1->assertStatus(200);
        $orderIdPertama = $response1->json('order_id');

        $response2 = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 80000,
            ]);

        $response2->assertStatus(200)->assertJson(['order_id' => $orderIdPertama]);

        $this->assertDatabaseCount('qris_transaksi', 1);
        Http::assertSentCount(1);
    }

    // --- Konfirmasi manual: hanya menghasilkan satu pembayaran untuk order QRIS ---
    public function test_manual_confirm_pending_qris_tercatat_dan_idempoten(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'MANUAL-PENDING', 3000);
        $response = $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id, 'confirmed' => true, 'reason' => 'Dana terlihat masuk',
            ]);
        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('qris_transaksi', ['order_id' => $qris->order_id, 'status' => QrisTransaksi::STATUS_PAID]);
        $this->assertDatabaseHas('pembayaran', ['id_transaksi' => $transaksi->id_transaksi, 'jumlah_bayar' => 3000]);
        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $transaksi->id_transaksi, 'total_bayar' => 3000, 'sisa_tagihan' => 77000, 'status_pembayaran' => Transaksi::BAYAR_DP]);
        $this->get(route('transaksi.show', $transaksi->id_transaksi))
            ->assertOk()
            ->assertSee('Total Nota')
            ->assertSee('Sudah Dibayar')
            ->assertSee('Sisa Tagihan')
            ->assertSee('Rp 80.000')
            ->assertSee('Rp 3.000')
            ->assertSee('Rp 77.000');
        $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
            'order_id' => $qris->order_id, 'confirmed' => true, 'reason' => 'Klik ulang tombol',
        ])->assertOk();
        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_manual_confirm_mencatat_pembayaran_satu_kali_dan_sinkron(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'MANUAL', 30000);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
                'reason' => 'Sudah cek mutasi masuk',
            ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('qris_transaksi', ['order_id' => $qris->order_id, 'status' => QrisTransaksi::STATUS_PAID]);
        $this->assertDatabaseHas('pembayaran', [
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah_bayar' => 30000,
            'metode_pembayaran' => Pembayaran::METODE_QRIS,
            'keterangan' => 'Konfirmasi kasir QRIS: Sudah cek mutasi masuk',
        ]);
        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $transaksi->id_transaksi, 'total_bayar' => 30000, 'sisa_tagihan' => 50000, 'status_pembayaran' => Transaksi::BAYAR_DP]);

        $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
                'reason' => 'Klik ulang verifikasi',
            ])->assertOk();
        $this->assertDatabaseCount('pembayaran', 1);
    }


    public function test_manual_confirm_menandai_qris_pending_lunas_dan_mencatat_audit(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'MANUAL-PENDING', 30000);
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response([
            'order_id' => $qris->order_id,
            'transaction_status' => 'pending',
            'gross_amount' => '30000',
        ], 200)]);

        $response = $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
                'reason' => 'Sudah cek mutasi masuk',
            ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status' => QrisTransaksi::STATUS_PAID,
            'id_pembayaran' => Pembayaran::where('id_transaksi', $transaksi->id_transaksi)->value('id_pembayaran'),
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah_bayar' => 30000,
            'metode_pembayaran' => Pembayaran::METODE_QRIS,
            'keterangan' => 'Konfirmasi kasir QRIS: Sudah cek mutasi masuk',
        ]);
        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'total_bayar' => 30000,
            'sisa_tagihan' => 50000,
            'status_pembayaran' => Transaksi::BAYAR_DP,
        ]);

        $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
                'reason' => 'Klik ulang verifikasi',
            ])->assertOk();
        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_konfirmasi_qris_tanpa_catatan_tetap_berhasil_karena_opsional(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'MANUAL-NO-REASON', 30000);

        $response = $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
            ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('qris_transaksi', ['order_id' => $qris->order_id, 'status' => QrisTransaksi::STATUS_PAID]);
        $this->assertDatabaseHas('pembayaran', [
            'id_transaksi' => $transaksi->id_transaksi,
            'jumlah_bayar' => 30000,
            'keterangan' => 'Konfirmasi kasir QRIS (dana diterima)',
        ]);
    }

    public function test_manual_confirm_menolak_order_id_qris_milik_transaksi_lain(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $lain = $transaksi->replicate();
        $lain->no_nota = 'QRIS-TEST-BELUM-OTHER';
        $lain->save();
        $qris = $this->buatQris($lain, $user, 'OTHER');

        $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), ['order_id' => $qris->order_id, 'confirmed' => true, 'reason' => 'Sudah cek mutasi masuk'])
            ->assertNotFound();
        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_kirim_whatsapp_memuat_ringkasan_nota_dan_url_gambar_qris(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'WA', 80000, QrisTransaksi::STATUS_PAID);
        config(['services.fonnte.token' => 'test-token', 'services.fonnte.url' => 'https://api.fonnte.com/send', 'services.fonnte.sandbox_mode' => false]);
        Http::fake(['api.fonnte.com/send' => Http::response(['status' => true], 200)]);

        $response = $this->actingAs($user)->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.whatsapp', $transaksi->id_transaksi), ['order_id' => $qris->order_id]);

        $response->assertOk()->assertJson(['success' => true]);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.fonnte.com/send'
            && $request['target'] === '6281234567890'
            && str_contains($request['message'], 'Total tagihan: Rp 80.000')
            && str_contains($request['message'], 'Nominal QRIS ini: Rp 80.000')
            && str_starts_with($request['url'], 'https://')
            && $request['filename'] === 'QRIS-' . $transaksi->no_nota . '.png');
    }

    public function test_webhook_settlement_valid_signature_mencatat_pembayaran(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'SETTLE');

        $payload = $this->fakeWebhookPayload($qris->order_id, 'settlement', 'accept', '80000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'paid',
        ]);

        $pembayaran = Pembayaran::where('id_transaksi', $transaksi->id_transaksi)
            ->where('metode_pembayaran', Pembayaran::METODE_QRIS)
            ->first();

        $this->assertNotNull($pembayaran, 'Pembayaran QRIS harus tercatat.');
        $this->assertSame(80000.0, (float) $pembayaran->jumlah_bayar);
        $this->assertStringStartsWith('BYR-' . now()->format('Ymd') . '-', $pembayaran->kode_pembayaran);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi'      => $transaksi->id_transaksi,
            'status_pembayaran' => Transaksi::BAYAR_LUNAS,
        ]);
    }

    // --- 8. Webhook settlement dengan signature invalid → 403 ---
    public function test_webhook_signature_invalid_403(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $orderId = 'QRIS-' . $transaksi->id_transaksi . '-BADSIG';

        $payload = $this->fakeWebhookPayload($orderId, 'settlement', 'accept', '80000', false);

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(403)->assertJson(['status' => 'invalid signature']);

        $this->assertDatabaseMissing('qris_transaksi', ['order_id' => $orderId]);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    // --- 9. Replay webhook settlement → tidak ada pembayaran ganda ---
    public function test_replay_webhook_tidak_ada_pembayaran_ganda(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'REPLAY');

        $payload = $this->fakeWebhookPayload($qris->order_id, 'settlement', 'accept', '80000');

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload)->assertStatus(200);
        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload)->assertStatus(200);

        $pembayaranCount = Pembayaran::where('id_transaksi', $transaksi->id_transaksi)
            ->where('metode_pembayaran', Pembayaran::METODE_QRIS)
            ->count();

        $this->assertEquals(1, $pembayaranCount, 'Tidak boleh ada pembayaran ganda.');
    }

    // --- 10. gross_amount beda dengan amount → status review ---
    public function test_webhook_gross_amount_beda_review(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'REVIEW');

        $payload = $this->fakeWebhookPayload($qris->order_id, 'settlement', 'accept', '75000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'review',
        ]);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi'      => $transaksi->id_transaksi,
            'status_pembayaran' => Transaksi::BAYAR_BELUM_BAYAR,
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    // --- 11. Webhook expire → status expired ---
    public function test_webhook_expire_ke_expired(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'EXPIRE');

        $payload = $this->fakeWebhookPayload($qris->order_id, 'expire', 'accept', '80000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'expired',
        ]);
    }

    // --- 12. Order_id tidak dikenal → 200, tidak crash ---
    public function test_webhook_order_id_tidak_dikenal_200(): void
    {
        $payload = $this->fakeWebhookPayload('QRIS-UNKNOWN-12345', 'settlement', 'accept', '10000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 13. Transaksi sudah dibayar tunai lalu webhook QRIS masuk → status review ---
    public function test_webhook_qris_setelah_tunai_review(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        app(\App\Services\PembayaranService::class)->catatPembayaran(
            $transaksi,
            [
                'jumlah_bayar'      => 80000,
                'metode_pembayaran' => Pembayaran::METODE_TUNAI,
                'tanggal_bayar'     => now()->toDateTimeString(),
                'keterangan'        => 'Pembayaran Tunai',
            ],
            (int) $user->id
        );

        $transaksi->refresh()->load('pembayaran');
        $this->assertEquals(Transaksi::BAYAR_LUNAS, $transaksi->status_pembayaran_label);

        $qris = $this->buatQris($transaksi, $user, 'TUNAI');
        $payload = $this->fakeWebhookPayload($qris->order_id, 'settlement', 'accept', '80000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'review',
        ]);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi'      => $transaksi->id_transaksi,
            'status_pembayaran' => Transaksi::BAYAR_LUNAS,
        ]);
        $this->assertSame(1, Pembayaran::where('id_transaksi', $transaksi->id_transaksi)->count());
    }

    public function test_halaman_bayar_nanti_tidak_membuat_qris_saat_metode_dipilih_sebelum_konfirmasi(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)->get(route('transaksi.show', $transaksi->id_transaksi));

        $response->assertOk()
            ->assertSee('id="btnKonfirmasiTipeBayar"', false)
            ->assertSee('id="modalKonfirmasiQris"', false)
            ->assertSee("selectMetode.addEventListener('change', syncMetodeBayar)", false)
            ->assertDontSee("if (this.value === 'QRIS' && !qrisGenerated)", false);
        $this->assertSame(1, substr_count($response->getContent(), "selectMetode.addEventListener('change'"));
        $this->assertSame(1, substr_count($response->getContent(), 'generateQris(nominalAwal);'));
    }

    public function test_redirect_qris_dp_awal_menyembunyikan_pilihan_dan_menggunakan_dom_lookup_aman(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)->withSession(['qris_amount' => 10000])
            ->get(route('transaksi.show', $transaksi->id_transaksi));

        $response->assertOk()
            ->assertDontSee('id="paymentTypeChoice"', false)
            ->assertSee('inputNominal.value = nominalAwal;', false)
            ->assertSee("document.getElementById('paymentTypeChoice')", false)
            ->assertSee('generateQris(nominalAwal);', false);
    }

    public function test_halaman_pembayaran_memakai_satu_pilihan_metode_dan_satu_nominal(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)->get(route('transaksi.show', $transaksi->id_transaksi));

        $response->assertOk()
            ->assertSee('id="inputJumlahBayar"', false)
            ->assertSee('id="selectMetodeBayar"', false)
            ->assertSee('value="QRIS"', false)
            ->assertSee('id="qrisGatewayArea"', false)
            ->assertSee('id="modalNotifikasiWa"', false)
            ->assertDontSee('Bayar dengan QRIS (Midtrans)');
    }

    public function test_setelah_dp_qris_form_pelunasan_tetap_tampil_dan_bisa_pilih_tunai_atau_qris(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiDp($user);
        $this->buatQris($transaksi, $user, 'DP-PAID', 30000, QrisTransaksi::STATUS_PAID);

        $response = $this->actingAs($user)->get(route('transaksi.show', $transaksi->id_transaksi));

        $response->assertOk()
            ->assertSee('id="formCatatBayar" class=""', false)
            ->assertSee('Pelunasan Akhir Setelah DP')
            ->assertSee('id="selectMetodeBayar"', false)
            ->assertSee('value="70000"', false)
            ->assertDontSee("alert('Berhasil dikirim ke WhatsApp pelanggan!')", false);
    }


    public function test_download_nota_memakai_nominal_qris_pending_bukan_sisa_tagihan(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'DP-PRINT', 4000);

        $response = $this->actingAs($user)
            ->get(route('transaksi.print', $transaksi->id_transaksi));

        $response->assertOk()
            ->assertSee('Tagihan QRIS Saat Ini')
            ->assertSee('Rp 4.000')
            ->assertSee('Sisa Setelah QRIS Ini')
            ->assertSee('Rp 76.000')
            ->assertSee('SCAN QRIS PEMBAYARAN')
            ->assertSee('Nominal <strong>Rp 4.000</strong>', false)
            ->assertSee($qris->qr_string, false);
    }

    public function test_download_nota_qris_demo_mengikuti_nominal_dp_dan_diberi_label(): void
    {
        config(['services.midtrans.server_key' => '']);
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)
            ->get(route('transaksi.print', $transaksi->id_transaksi) . '?jumlah_bayar=4000');

        $response->assertOk()
            ->assertSee('QR DEMO — BUKAN PEMBAYARAN')
            ->assertSee('Nominal contoh <strong>Rp 4.000</strong>', false)
            ->assertSee('KURA KURA LAUNDRY | QR DEMO | Nominal Rp 4.000 | BUKAN QRIS PEMBAYARAN');
    }

    public function test_download_setelah_dp_mengabaikan_nominal_dp_lama_dan_memakai_sisa(): void
    {
        config(['services.midtrans.server_key' => '']);
        $user = $this->createUser();
        $transaksi = $this->createTransaksiDp($user);

        $response = $this->actingAs($user)
            ->get(route('transaksi.print', $transaksi->id_transaksi) . '?jumlah_bayar=30000');

        $response->assertOk()
            ->assertSee('Nominal contoh <strong>Rp 70.000</strong>', false)
            ->assertSee('KURA KURA LAUNDRY | QR DEMO | Nominal Rp 70.000 | BUKAN QRIS PEMBAYARAN');
    }

    public function test_qris_demo_muncul_jika_midtrans_belum_dikonfigurasi(): void
    {
        config(['services.midtrans.server_key' => '']);
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $response = $this->actingAs($user)->get(route('transaksi.show', $transaksi->id_transaksi));

        $response->assertOk()
            ->assertSee('gatewayConfigured = false', false)
            ->assertSee('QR DEMO', false)
            ->assertSee('KURA KURA LAUNDRY', false)
            ->assertSee('tidak bisa dipakai untuk membayar', false);
    }

    public function test_generate_qris_dp_awal_memakai_nominal_dp_yang_diminta(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-MOCK-DP', 30000),
                201
            ),
        ]);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 30000,
            ]);

        $response->assertOk()->assertJson(['amount' => 30000]);
        $this->assertDatabaseHas('qris_transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'amount' => 30000,
            'status' => QrisTransaksi::STATUS_PENDING,
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_generate_qris_pelunasan_setelah_dp_harus_sesuai_sisa(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiDp($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-MOCK-PELUNASAN', 70000),
                201
            ),
        ]);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 70000,
            ]);

        $response->assertOk()->assertJson(['amount' => 70000]);
        $this->assertDatabaseHas('qris_transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'amount' => 70000,
            'status' => QrisTransaksi::STATUS_PENDING,
        ]);
    }

    // --- 14. Pembayaran kedua setelah DP lewat QRIS dengan amount < sisa ditolak oleh service ---
    public function test_pembayaran_kedua_setelah_dp_amount_kurang_sisa_ditolak(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiDp($user);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 30000,
            ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('wajib melunasi seluruh sisa tagihan', $response->json('message'));
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 15. Webhook pending → hanya update payload ---
    public function test_webhook_pending_hanya_update_payload(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'PENDING');

        $payload = $this->fakeWebhookPayload($qris->order_id, 'pending', 'accept', '80000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'pending',
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    // --- 16. Webhook deny → status failed ---
    public function test_webhook_deny_status_failed(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'DENY');

        $payload = $this->fakeWebhookPayload($qris->order_id, 'deny', 'deny', '80000');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(200)->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'failed',
        ]);
    }

    // --- 17. Status review tidak boleh otomatis jadi paid ---
    public function test_webhook_review_tidak_otomatis_paid(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'REVIEW-LOCK', 80000, QrisTransaksi::STATUS_REVIEW);

        $payload = $this->fakeWebhookPayload($qris->order_id, 'settlement', 'accept', '80000');

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload)->assertStatus(200);

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'review',
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    // --- 18. Tanpa server key, webhook ditolak (tidak ada bypass) ---
    public function test_webhook_tanpa_server_key_ditolak(): void
    {
        config(['services.midtrans.server_key' => '']);

        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'NOKEY');

        // Signature dihitung dengan key kosong, seperti yang bisa dilakukan penyerang.
        $payload = $this->fakeWebhookPayload($qris->order_id, 'settlement', 'accept', '80000');
        $payload['signature_key'] = hash('sha512', $qris->order_id . '200' . '80000' . '');

        $response = $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $payload);

        $response->assertStatus(403);
        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'pending',
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    // --- 19. Payload bukan JSON → 400 rapi ---
    public function test_webhook_payload_bukan_json_400(): void
    {
        $response = $this->call(
            'POST',
            route('qris.callback'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            'ini bukan json'
        );

        $response->assertStatus(400)->assertJson(['status' => 'invalid payload']);
    }

    // --- 20. Response Midtrans tanpa actions tetap jalan lewat qr_string ---
    public function test_generate_qris_tanpa_actions_pakai_qr_string(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-MOCK-NOACTION', 80000, false),
                201
            ),
        ]);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 80000,
            ]);

        $response->assertStatus(200);
        $this->assertNull($response->json('qr_url'));
        $this->assertNotEmpty($response->json('qr_string'));
    }

    // --- 21. Midtrans error → 422, tidak ada record setengah jadi ---
    public function test_generate_qris_midtrans_error_tidak_menyimpan_record(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code'    => '401',
                'status_message' => 'Unauthorized',
            ], 401),
        ]);

        $response = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 80000,
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    // --- 22. Command expire menutup QRIS pending yang lewat waktu ---
    public function test_command_expire_menutup_qris_kedaluwarsa(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        $qris = $this->buatQris($transaksi, $user, 'EXPIRED-CMD');
        $qris->expires_at = now()->subMinute();
        $qris->save();

        $this->artisan('qris:expire')->assertSuccessful();

        $this->assertDatabaseHas('qris_transaksi', [
            'order_id' => $qris->order_id,
            'status'   => 'expired',
        ]);
    }

    // --- 23. Akun nonaktif tidak bisa generate QRIS ---
    public function test_akun_nonaktif_tidak_bisa_generate(): void
    {
        $owner = $this->createUser('owner');
        $transaksi = $this->createTransaksiBelumBayar($owner);

        $nonaktif = User::factory()->create([
            'role'      => 'admin',
            'is_active' => false,
        ]);

        $response = $this->actingAs($nonaktif)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 80000,
            ]);

        // RoleMiddleware mengeluarkan akun nonaktif dan mengalihkan ke login.
        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('qris_transaksi', 0);
    }

    public function test_alur_bayar_nanti_ke_tunai_dp_lalu_qris_pelunasan(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        // 1. Bayar DP awal pakai Tunai
        $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('pembayaran.store', $transaksi->id_transaksi), [
                'jumlah_bayar' => 30000,
                'metode_pembayaran' => 'Tunai',
                'tanggal_bayar' => now()->format('Y-m-d\TH:i'),
                'keterangan' => 'DP awal tunai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'total_bayar' => 30000,
            'sisa_tagihan' => 50000,
            'status_pembayaran' => Transaksi::BAYAR_DP,
        ]);

        // 2. Pelunasan sisa pakai QRIS
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-E2E-TUNAI-DP', 50000),
                201
            ),
        ]);

        $qrisRes = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 50000,
            ]);
        $qrisRes->assertOk()->assertJson(['amount' => 50000]);

        $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qrisRes->json('order_id'),
                'confirmed' => true,
            ])
            ->assertOk();

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'total_bayar' => 80000,
            'sisa_tagihan' => 0,
            'status_pembayaran' => Transaksi::BAYAR_LUNAS,
        ]);
        $this->assertDatabaseCount('pembayaran', 2);
    }

    public function test_alur_bayar_nanti_ke_qris_dp_lalu_tunai_pelunasan(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-E2E-QRIS-DP', 30000),
                201
            ),
        ]);

        // 1. Buat QRIS DP 30.000 & konfirmasi kasir
        $qrisRes = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), [
                'jumlah_bayar' => 30000,
            ]);
        $qrisRes->assertOk();

        $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qrisRes->json('order_id'),
                'confirmed' => true,
            ])
            ->assertOk();

        // 2. Pelunasan sisa 50.000 pakai Tunai
        $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('pembayaran.store', $transaksi->id_transaksi), [
                'jumlah_bayar' => 50000,
                'metode_pembayaran' => 'Tunai',
                'tanggal_bayar' => now()->format('Y-m-d\TH:i'),
                'keterangan' => 'Pelunasan tunai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'total_bayar' => 80000,
            'sisa_tagihan' => 0,
            'status_pembayaran' => Transaksi::BAYAR_LUNAS,
        ]);
        $this->assertDatabaseCount('pembayaran', 2);
    }

    public function test_alur_qris_dp_lalu_qris_pelunasan_via_webhook(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push($this->fakeChargeResponse('QRIS-WH-DP', 30000), 201)
                ->push($this->fakeChargeResponse('QRIS-WH-LUNAS', 50000), 201),
        ]);

        $dpRes = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), ['jumlah_bayar' => 30000])
            ->assertOk();

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $this->fakeWebhookPayload($dpRes->json('order_id'), 'settlement', 'accept', '30000'))
            ->assertOk();

        $lunasRes = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), ['jumlah_bayar' => 50000])
            ->assertOk();

        $this->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('qris.callback'), $this->fakeWebhookPayload($lunasRes->json('order_id'), 'settlement', 'accept', '50000'))
            ->assertOk();

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'total_bayar' => 80000,
            'sisa_tagihan' => 0,
            'status_pembayaran' => Transaksi::BAYAR_LUNAS,
        ]);
        $this->assertDatabaseCount('pembayaran', 2);
    }

    public function test_alur_qris_expired_lalu_buat_qris_baru(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $oldQris = $this->buatQris($transaksi, $user, 'OLD-EXP', 30000, QrisTransaksi::STATUS_EXPIRED);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response(
                $this->fakeChargeResponse('QRIS-NEW-80K', 80000),
                201
            ),
        ]);

        $res = $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.generate', $transaksi->id_transaksi), ['jumlah_bayar' => 80000]);

        $res->assertOk()->assertJson(['amount' => 80000, 'status' => QrisTransaksi::STATUS_PENDING]);
        $this->assertDatabaseHas('qris_transaksi', ['order_id' => $oldQris->order_id, 'status' => QrisTransaksi::STATUS_EXPIRED]);
        $this->assertDatabaseHas('qris_transaksi', ['order_id' => $res->json('order_id'), 'status' => QrisTransaksi::STATUS_PENDING, 'amount' => 80000]);
    }

    public function test_link_nota_qris_pelanggan_terbuka_tanpa_login_dan_menolak_link_palsu(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'PUB-LINK', 30000);

        // Pelanggan tanpa login dapat membuka signed URL langsung tanpa redirect ke /login
        $signedUrl = \Illuminate\Support\Facades\URL::signedRoute('transaksi.public-nota', [
            'transaksi' => $transaksi->id_transaksi,
            'jumlah_bayar' => 30000,
        ]);

        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('Nota Resmi Pelanggan')
            ->assertSee('SCAN QRIS PEMBAYARAN')
            ->assertSee('Nominal <strong>Rp 30.000</strong>', false)
            ->assertSee($qris->qr_string, false)
            ->assertDontSee('Kembali');

        // Simulasi HTTPS di belakang reverse proxy Railway (X-Forwarded-Proto: https)
        \Illuminate\Support\Facades\URL::forceScheme('https');
        $httpsSignedUrl = \Illuminate\Support\Facades\URL::signedRoute('transaksi.public-nota', [
            'transaksi' => $transaksi->id_transaksi,
            'jumlah_bayar' => 30000,
        ]);
        \Illuminate\Support\Facades\URL::forceScheme(null);

        $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get(str_replace('https://', 'http://', $httpsSignedUrl))
            ->assertOk();

        // Link tanpa signature (atau dipalsukan) ditolak 403
        $this->get(route('transaksi.public-nota', ['transaksi' => $transaksi->id_transaksi, 'jumlah_bayar' => 30000]))
            ->assertStatus(403);
    }

    public function test_pesan_wa_status_sudah_diambil_tidak_memuat_estimasi_dan_pesan_proses(): void
    {
        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $pesan = app(\App\Services\FonnteService::class)->susunPesanStatus(
            $transaksi,
            null,
            \App\Models\DetailTransaksi::STATUS_SUDAH_DIAMBIL
        );

        $this->assertStringContainsString('SUDAH DIAMBIL', $pesan);
        $this->assertStringNotContainsString('Estimasi Selesai', $pesan);
        $this->assertStringNotContainsString('sedang kami proses', $pesan);
        $this->assertStringNotContainsString('Catatan :', $pesan);

        $pesanDenganCatatan = app(\App\Services\FonnteService::class)->susunPesanStatus(
            $transaksi,
            null,
            \App\Models\DetailTransaksi::STATUS_DICUCI,
            'Dipisah karena luntur'
        );
        $this->assertStringContainsString('• Catatan : Dipisah karena luntur', $pesanDenganCatatan);
    }

    public function test_konfirmasi_pembayaran_qris_otomatis_dan_manual_mengirim_wa_satu_kali(): void
    {
        config(['services.fonnte.token' => 'test-token', 'services.fonnte.url' => 'https://api.fonnte.com/send', 'services.fonnte.sandbox_mode' => false]);
        Http::fake(['api.fonnte.com/send' => Http::response(['status' => true], 200)]);

        $user = $this->createUser();
        $transaksi = $this->createTransaksiBelumBayar($user);
        $qris = $this->buatQris($transaksi, $user, 'WA-AUTO', 30000);

        $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
            ])
            ->assertOk();

        // Klik ulang tidak boleh mengirim WA dobel
        $this->actingAs($user)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->postJson(route('transaksi.qris.manual-confirm', $transaksi->id_transaksi), [
                'order_id' => $qris->order_id,
                'confirmed' => true,
            ])
            ->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.fonnte.com/send'
            && str_contains($request['message'], 'Pembayaran Anda di *Kura Kura Laundry* telah kami terima')
            && str_contains($request['message'], 'Rp 30.000'));
    }
}
