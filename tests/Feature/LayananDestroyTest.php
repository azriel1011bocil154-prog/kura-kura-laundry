<?php

namespace Tests\Feature;

use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayananDestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_hapus_layanan_yang_dipakai_detail_transaksi_menyimpan_snapshot(): void
    {
        $owner = User::factory()->create([
            'role'      => 'owner',
            'is_active' => true,
        ]);

        $layanan = Layanan::create([
            'nama_layanan'   => 'Cuci Kering',
            'jenis_layanan'  => 'Kiloan',
            'satuan'         => 'Kg',
            'kategori_harga' => 'Reguler (2 Hari)',
            'estimasi_jam'   => 48,
            'harga'          => 7000,
            'perlu_cuci'     => true,
            'perlu_setrika'  => false,
            'status_aktif'   => true,
        ]);

        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Hapus',
            'no_telepon' => '081234567811',
        ]);

        $transaksi = Transaksi::create([
            'no_nota'           => 'KKL-HAPUS-001',
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $owner->id,
            'tanggal_transaksi' => now(),
            'estimasi_selesai'  => now()->addHours(48),
            'total_harga'       => 14000,
            'total_bayar'       => 0,
            'sisa_tagihan'      => 14000,
            'status_pembayaran' => Transaksi::BAYAR_BELUM_BAYAR,
            'status_pesanan'    => 'Diterima',
        ]);

        $detail = DetailTransaksi::create([
            'id_transaksi'  => $transaksi->id_transaksi,
            'id_layanan'    => $layanan->id_layanan,
            'jumlah'        => 2,
            'harga_satuan'  => 7000,
            'subtotal'      => 14000,
            'status_proses' => DetailTransaksi::STATUS_DITERIMA,
        ]);

        $response = $this->actingAs($owner)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->delete(route('layanan.destroy', $layanan->id_layanan));

        $response->assertRedirect(route('layanan.index'));
        $response->assertSessionHas('success');
        $response->assertSessionMissing('error');

        $this->assertDatabaseMissing('layanan', ['id_layanan' => $layanan->id_layanan]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_detail'               => $detail->id_detail,
            'id_layanan'              => null,
            'nama_layanan_snapshot'   => 'Cuci Kering',
            'kategori_harga_snapshot' => 'Reguler (2 Hari)',
            'satuan_snapshot'         => 'Kg',
        ]);
    }
}
