<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\PesananService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayananBahanTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::factory()->create([
            'role'      => 'owner',
            'is_active' => true,
        ]);
    }

    private function buatBahan(string $nama, string $kategori = 'Deterjen', float $stokMl = 5000): Bahan
    {
        return Bahan::create([
            'nama_bahan'              => $nama,
            'kategori'                => $kategori,
            'volume_kemasan_ml'       => 5000,
            'volume_tutup_ml'         => 50,
            'jumlah_tutup_per_siklus' => 1,
            'stok_ml'                 => $stokMl,
            'batas_minimum_ml'        => 500,
            'digunakan_saat_cuci'     => true,
        ]);
    }

    public function test_owner_dapat_mengatur_bahan_per_layanan(): void
    {
        $owner = $this->createOwner();
        $deterjen = $this->buatBahan('Deterjen Cair', 'Deterjen');
        $pewangi = $this->buatBahan('Pewangi Mawar', 'Pewangi');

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

        $response = $this->actingAs($owner)
            ->withoutMiddleware(VerifyCsrfToken::class)
            ->put(route('layanan.update', $layanan->id_layanan), [
                'nama_layanan'   => 'Cuci Kering',
                'jenis_layanan'  => 'Kiloan',
                'satuan'         => 'Kg',
                'kategori_harga' => 'Reguler (2 Hari)',
                'estimasi_jam'   => 48,
                'harga'          => 7000,
                'perlu_cuci'     => '1',
                'status_aktif'   => '1',
                'bahan_ids'      => [$deterjen->id_bahan],
            ]);

        $response->assertRedirect(route('layanan.index'));
        $this->assertDatabaseHas('layanan_bahan', [
            'id_layanan' => $layanan->id_layanan,
            'id_bahan'   => $deterjen->id_bahan,
        ]);
        $this->assertDatabaseMissing('layanan_bahan', [
            'id_layanan' => $layanan->id_layanan,
            'id_bahan'   => $pewangi->id_bahan,
        ]);
    }

    public function test_pemakaian_stok_hanya_memotong_bahan_yang_dipilih_pada_layanan(): void
    {
        $owner = $this->createOwner();
        $deterjen = $this->buatBahan('Deterjen Cair', 'Deterjen', 1000);
        $pewangi = $this->buatBahan('Pewangi Khusus', 'Pewangi', 1000);

        $layananCuci = Layanan::create([
            'nama_layanan'   => 'Cuci Hemat',
            'jenis_layanan'  => 'Kiloan',
            'satuan'         => 'Kg',
            'kategori_harga' => 'Reguler (2 Hari)',
            'estimasi_jam'   => 48,
            'harga'          => 6000,
            'perlu_cuci'     => true,
            'perlu_setrika'  => false,
            'status_aktif'   => true,
        ]);
        $layananCuci->bahan()->sync([$deterjen->id_bahan]);

        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Uji',
            'no_telepon' => '081234567899',
        ]);

        $transaksi = Transaksi::create([
            'no_nota'           => 'KKL-BAHAN-001',
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $owner->id,
            'tanggal_transaksi' => now(),
            'estimasi_selesai'  => now()->addHours(48),
            'total_harga'       => 12000,
            'total_bayar'       => 0,
            'sisa_tagihan'      => 12000,
            'status_pembayaran' => Transaksi::BAYAR_BELUM_BAYAR,
            'status_pesanan'    => 'Diterima',
        ]);

        $detail = DetailTransaksi::create([
            'id_transaksi'  => $transaksi->id_transaksi,
            'id_layanan'    => $layananCuci->id_layanan,
            'jumlah'        => 2,
            'harga_satuan'  => 6000,
            'subtotal'      => 12000,
            'status_proses' => DetailTransaksi::STATUS_DITERIMA,
        ]);

        app(PesananService::class)->majukanStatusDetail(
            detail: $detail,
            userId: $owner->id,
            jumlahSiklus: 1
        );

        $this->assertEquals(950.0, (float) $deterjen->fresh()->stok_ml);
        $this->assertEquals(1000.0, (float) $pewangi->fresh()->stok_ml);
    }

    public function test_layanan_setrika_tanpa_bahan_tidak_memotong_deterjen(): void
    {
        $owner = $this->createOwner();
        $deterjen = $this->buatBahan('Deterjen Cair', 'Deterjen', 1000);

        $layananSetrika = Layanan::create([
            'nama_layanan'   => 'Setrika Saja',
            'jenis_layanan'  => 'Kiloan',
            'satuan'         => 'Kg',
            'kategori_harga' => 'Reguler (2 Hari)',
            'estimasi_jam'   => 48,
            'harga'          => 5000,
            'perlu_cuci'     => false,
            'perlu_setrika'  => true,
            'status_aktif'   => true,
        ]);

        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Setrika',
            'no_telepon' => '081234567898',
        ]);

        $transaksi = Transaksi::create([
            'no_nota'           => 'KKL-BAHAN-002',
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $owner->id,
            'tanggal_transaksi' => now(),
            'estimasi_selesai'  => now()->addHours(48),
            'total_harga'       => 10000,
            'total_bayar'       => 0,
            'sisa_tagihan'      => 10000,
            'status_pembayaran' => Transaksi::BAYAR_BELUM_BAYAR,
            'status_pesanan'    => 'Diterima',
        ]);

        $detail = DetailTransaksi::create([
            'id_transaksi'  => $transaksi->id_transaksi,
            'id_layanan'    => $layananSetrika->id_layanan,
            'jumlah'        => 2,
            'harga_satuan'  => 5000,
            'subtotal'      => 10000,
            'status_proses' => DetailTransaksi::STATUS_DITERIMA,
        ]);

        app(PesananService::class)->majukanStatusDetail(
            detail: $detail,
            userId: $owner->id
        );

        $this->assertEquals(1000.0, (float) $deterjen->fresh()->stok_ml);
        $this->assertDatabaseCount('pemakaian_bahan', 0);
    }

    public function test_layanan_setrika_dengan_pelicin_hanya_memotong_pelicin(): void
    {
        $owner = $this->createOwner();
        $deterjen = $this->buatBahan('Deterjen Cair', 'Deterjen', 1000);
        $pelicin = $this->buatBahan('Pelicin Setrika', 'Pewangi', 1000);

        $layananSetrika = Layanan::create([
            'nama_layanan'   => 'Setrika Wangi',
            'jenis_layanan'  => 'Kiloan',
            'satuan'         => 'Kg',
            'kategori_harga' => 'Reguler (2 Hari)',
            'estimasi_jam'   => 48,
            'harga'          => 6000,
            'perlu_cuci'     => false,
            'perlu_setrika'  => true,
            'status_aktif'   => true,
        ]);
        $layananSetrika->bahan()->sync([$pelicin->id_bahan]);

        $pelanggan = Pelanggan::create([
            'nama'       => 'Pelanggan Pelicin',
            'no_telepon' => '081234567897',
        ]);

        $transaksi = Transaksi::create([
            'no_nota'           => 'KKL-BAHAN-003',
            'id_pelanggan'      => $pelanggan->id_pelanggan,
            'id_user'           => $owner->id,
            'tanggal_transaksi' => now(),
            'estimasi_selesai'  => now()->addHours(48),
            'total_harga'       => 12000,
            'total_bayar'       => 0,
            'sisa_tagihan'      => 12000,
            'status_pembayaran' => Transaksi::BAYAR_BELUM_BAYAR,
            'status_pesanan'    => 'Diterima',
        ]);

        $detail = DetailTransaksi::create([
            'id_transaksi'  => $transaksi->id_transaksi,
            'id_layanan'    => $layananSetrika->id_layanan,
            'jumlah'        => 2,
            'harga_satuan'  => 6000,
            'subtotal'      => 12000,
            'status_proses' => DetailTransaksi::STATUS_DITERIMA,
        ]);

        app(PesananService::class)->majukanStatusDetail(
            detail: $detail,
            userId: $owner->id
        );

        $this->assertEquals(1000.0, (float) $deterjen->fresh()->stok_ml);
        $this->assertEquals(950.0, (float) $pelicin->fresh()->stok_ml);
    }
}
