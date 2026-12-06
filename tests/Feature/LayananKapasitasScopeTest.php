<?php

namespace Tests\Feature;

use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayananKapasitasScopeTest extends TestCase
{
    use RefreshDatabase;

    private function buatLayanan(string $nama, ?int $max): Layanan
    {
        return Layanan::create([
            'nama_layanan'   => $nama,
            'jenis_layanan'  => 'Kiloan',
            'satuan'         => 'Kg',
            'kategori_harga' => 'Reguler (2 Hari)',
            'estimasi_jam'   => 48,
            'harga'          => 6000,
            'max_menerima'   => $max,
            'perlu_cuci'     => true,
            'perlu_setrika'  => false,
            'status_aktif'   => true,
        ]);
    }

    private function buatDetail(Layanan $layanan, string $nota, string $statusBayar, float $jumlah): void
    {
        $user = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan ' . $nota,
            'no_telepon' => '08' . random_int(1000000000, 9999999999),
        ]);

        $transaksi = Transaksi::create([
            'no_nota'           => $nota,
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $user->id,
            'tanggal_transaksi' => now(),
            'estimasi_selesai'  => now()->addHours(48),
            'total_harga'       => 6000 * $jumlah,
            'total_bayar'       => 0,
            'sisa_tagihan'      => 6000 * $jumlah,
            'status_pembayaran' => $statusBayar,
            'status_pesanan'    => 'Diterima',
        ]);

        DetailTransaksi::create([
            'id_transaksi'  => $transaksi->id_transaksi,
            'id_layanan'    => $layanan->id_layanan,
            'jumlah'        => $jumlah,
            'harga_satuan'  => 6000,
            'subtotal'      => 6000 * $jumlah,
            'status_proses' => DetailTransaksi::STATUS_DITERIMA,
        ]);
    }

    public function test_scope_kapasitas_tersedia_menyaring_layanan_penuh(): void
    {
        $tanpaBatas = $this->buatLayanan('Tanpa Batas', null);
        $penuh      = $this->buatLayanan('Penuh', 5);
        $sisa       = $this->buatLayanan('Masih Ada Sisa', 10);
        $lunas      = $this->buatLayanan('Sudah Lunas', 5);

        $this->buatDetail($penuh, 'KKL-CAP-001', Transaksi::BAYAR_BELUM_BAYAR, 5);
        $this->buatDetail($sisa, 'KKL-CAP-002', Transaksi::BAYAR_DP, 4);
        $this->buatDetail($lunas, 'KKL-CAP-003', Transaksi::BAYAR_LUNAS, 5);

        $ids = Layanan::aktif()->kapasitasTersedia()->pluck('id_layanan')->all();

        $this->assertContains($tanpaBatas->id_layanan, $ids);
        $this->assertContains($sisa->id_layanan, $ids);
        $this->assertContains($lunas->id_layanan, $ids);
        $this->assertNotContains($penuh->id_layanan, $ids);
    }
}
