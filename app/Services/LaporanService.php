<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Pelanggan;
use App\Models\PemakaianBahan;
use App\Models\Pembayaran;
use App\Models\PembelianBahan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * LaporanService menghimpun seluruh query laporan dan visualisasi grafik Kura Kura Laundry
 * langsung dari tabel database asli (transaksi, detail_transaksi, pembayaran, pelanggan, layanan,
 * bahan, pembelian_bahan, dan pemakaian_bahan) tanpa membuat tabel laporan baru dan tanpa data dummy.
 *
 * Prinsip Perhitungan:
 * 1. Pendapatan = Uang yang benar-benar diterima berdasarkan tabel `pembayaran` (kolom `tanggal_bayar`),
 *    sehingga pembayaran DP maupun pelunasan dihitung tepat sesuai nominal uang masuk pada tanggal bayar
 *    dan tidak pernah dihitung ganda.
 * 2. Nilai Transaksi = Total tagihan pelanggan pada tabel `transaksi` (berdasarkan `tanggal_transaksi`).
 * 3. Biaya Pembelian Bahan = Total pengeluaran belanja bahan pada tabel `pembelian_bahan` (`tanggal_pembelian`).
 * 4. Selisih Kas Sederhana = Total Pendapatan Diterima - Total Biaya Pembelian Bahan pada periode yang sama
 *    (disertai catatan bahwa angka ini adalah gambaran arus kas sederhana, bukan laba bersih akuntansi).
 */
class LaporanService
{
    /**
     * Normalisasi rentang tanggal filter (Default: Awal bulan ini s/d Hari ini).
     *
     * @return array{start: Carbon, end: Carbon, tanggal_awal: string, tanggal_akhir: string, label_periode: string}
     */
    public function resolvePeriode(?string $tanggalAwal, ?string $tanggalAkhir): array
    {
        $start = !empty($tanggalAwal)
            ? Carbon::parse($tanggalAwal)->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $end = !empty($tanggalAkhir)
            ? Carbon::parse($tanggalAkhir)->endOfDay()
            : now()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [
            'start'         => $start,
            'end'           => $end,
            'tanggal_awal'  => $start->format('Y-m-d'),
            'tanggal_akhir' => $end->format('Y-m-d'),
            'label_periode' => $start->format('d M Y') . ' s/d ' . $end->format('d M Y'),
        ];
    }

    /**
     * A. LAPORAN TRANSAKSI
     * Mengambil daftar transaksi, jumlah transaksi, dan total nilai transaksi berdasarkan periode & pencarian.
     */
    public function getLaporanTransaksi(Carbon $start, Carbon $end, string $search = ''): array
    {
        $baseQuery = Transaksi::with(['pelanggan', 'user', 'detailTransaksi.layanan', 'pembayaran'])
            ->whereBetween('tanggal_transaksi', [$start, $end])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('no_nota', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($plg) use ($search) {
                            $plg->where('nama', 'like', "%{$search}%")
                                ->orWhere('no_telepon', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id_transaksi');

        $daftarTransaksi = $baseQuery->get();

        return [
            'jumlah_transaksi'      => $daftarTransaksi->count(),
            'total_nilai_transaksi' => round((float) $daftarTransaksi->sum('total_harga'), 2),
            'total_sudah_dibayar'   => round((float) $daftarTransaksi->sum('total_bayar'), 2),
            'total_sisa_piutang'    => round((float) $daftarTransaksi->sum('sisa_tagihan'), 2),
            'daftar_transaksi'      => $daftarTransaksi,
        ];
    }

    /**
     * B. LAPORAN PENDAPATAN
     * Menggunakan tabel `pembayaran` berdasarkan `tanggal_bayar` sebagai sumber pendapatan yang benar-benar diterima.
     * Menghindari perhitungan DP dua kali karena setiap termin pembayaran dicatat terpisah sesuai nominal uang masuk.
     */
    public function getLaporanPendapatan(Carbon $start, Carbon $end, ?int $tahunBulanan = null): array
    {
        $tahunBulanan = $tahunBulanan ?: (int) $end->year;

        // Seluruh pembayaran yang diterima pada periode filter
        $daftarPembayaran = Pembayaran::with(['transaksi.pelanggan', 'user'])
            ->whereBetween('tanggal_bayar', [$start, $end])
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id_pembayaran')
            ->get();

        $totalPendapatanDiterima = round((float) $daftarPembayaran->sum('jumlah_bayar'), 2);

        $totalTunai = round((float) $daftarPembayaran
            ->where('metode_pembayaran', Pembayaran::METODE_TUNAI)
            ->sum('jumlah_bayar'), 2);

        $totalQris = round((float) $daftarPembayaran
            ->where('metode_pembayaran', Pembayaran::METODE_QRIS)
            ->sum('jumlah_bayar'), 2);

        // Pendapatan Hari Ini & Bulan Ini (Real-time dari tabel pembayaran)
        $pendapatanHariIni = round((float) Pembayaran::whereDate('tanggal_bayar', today())->sum('jumlah_bayar'), 2);
        $pendapatanBulanIni = round((float) Pembayaran::whereYear('tanggal_bayar', now()->year)
            ->whereMonth('tanggal_bayar', now()->month)
            ->sum('jumlah_bayar'), 2);

        // Rekap Harian dalam periode filter (berdasarkan tanggal_bayar)
        $rekapHarian = Pembayaran::selectRaw("
                DATE(tanggal_bayar) as tanggal,
                COUNT(id_pembayaran) as jumlah_pembayaran,
                SUM(CASE WHEN metode_pembayaran = 'Tunai' THEN jumlah_bayar ELSE 0 END) as nominal_tunai,
                SUM(CASE WHEN metode_pembayaran = 'QRIS' THEN jumlah_bayar ELSE 0 END) as nominal_qris,
                SUM(jumlah_bayar) as total_pendapatan
            ")
            ->whereBetween('tanggal_bayar', [$start, $end])
            ->groupBy(DB::raw('DATE(tanggal_bayar)'))
            ->orderByDesc('tanggal')
            ->get();

        // Rekap Bulanan sepanjang tahun terpilih (Januari - Desember).
        // Agregasi dilakukan di PHP agar portabel di MySQL maupun SQLite
        // (SQLite tidak punya fungsi MONTH()).
        $rekapBulananRaw = Pembayaran::query()
            ->whereBetween('tanggal_bayar', [
                Carbon::create($tahunBulanan, 1, 1)->startOfYear(),
                Carbon::create($tahunBulanan, 12, 31)->endOfYear(),
            ])
            ->get(['tanggal_bayar', 'jumlah_bayar', 'metode_pembayaran'])
            ->groupBy(fn ($pembayaran) => (int) Carbon::parse($pembayaran->tanggal_bayar)->month)
            ->map(function ($rows) {
                return (object) [
                    'jumlah_pembayaran' => $rows->count(),
                    'nominal_tunai'     => $rows->where('metode_pembayaran', Pembayaran::METODE_TUNAI)->sum('jumlah_bayar'),
                    'nominal_qris'      => $rows->where('metode_pembayaran', Pembayaran::METODE_QRIS)->sum('jumlah_bayar'),
                    'total_pendapatan'  => $rows->sum('jumlah_bayar'),
                ];
            });

        $namaBulanList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $rekapBulanan = collect($namaBulanList)->map(function ($namaBulan, $nomorBulan) use ($rekapBulananRaw) {
            $row = $rekapBulananRaw->get($nomorBulan);
            return [
                'bulan_angka'       => $nomorBulan,
                'nama_bulan'        => $namaBulan,
                'jumlah_pembayaran' => $row ? (int) $row->jumlah_pembayaran : 0,
                'nominal_tunai'     => $row ? round((float) $row->nominal_tunai, 2) : 0.0,
                'nominal_qris'      => $row ? round((float) $row->nominal_qris, 2) : 0.0,
                'total_pendapatan'  => $row ? round((float) $row->total_pendapatan, 2) : 0.0,
            ];
        })->values();

        // Jumlah transaksi berdasarkan status pembayaran pada periode filter
        $transaksiPeriode = Transaksi::whereBetween('tanggal_transaksi', [$start, $end]);
        $jumlahBelumDibayar = (clone $transaksiPeriode)->where('status_pembayaran', Transaksi::BAYAR_BELUM_BAYAR)->count();
        $jumlahStatusDp     = (clone $transaksiPeriode)->where('status_pembayaran', Transaksi::BAYAR_DP)->count();
        $jumlahSudahLunas   = (clone $transaksiPeriode)->where('status_pembayaran', Transaksi::BAYAR_LUNAS)->count();

        // Total biaya pembelian bahan pada periode yang sama (untuk gambaran selisih sederhana)
        $totalBiayaPembelianBahan = round((float) PembelianBahan::whereBetween('tanggal_pembelian', [$start, $end])->sum('total_harga'), 2);
        $selisihSederhana = round($totalPendapatanDiterima - $totalBiayaPembelianBahan, 2);

        return [
            'total_pendapatan_diterima'   => $totalPendapatanDiterima,
            'pendapatan_hari_ini'         => $pendapatanHariIni,
            'pendapatan_bulan_ini'        => $pendapatanBulanIni,
            'rincian_tunai'               => $totalTunai,
            'rincian_qris'                => $totalQris,
            'jumlah_belum_dibayar'        => $jumlahBelumDibayar,
            'jumlah_status_dp'            => $jumlahStatusDp,
            'jumlah_sudah_lunas'          => $jumlahSudahLunas,
            'total_biaya_pembelian_bahan' => $totalBiayaPembelianBahan,
            'selisih_kas_sederhana'       => $selisihSederhana,
            'daftar_pembayaran'           => $daftarPembayaran,
            'rekap_harian'                => $rekapHarian,
            'rekap_bulanan'               => $rekapBulanan,
            'tahun_bulanan'               => $tahunBulanan,
        ];
    }

    /**
     * C. LAPORAN PESANAN
     * Menampilkan jumlah pesanan aktif (belum selesai), pesanan siap diambil, dan daftar pesanan berdasarkan periode & status.
     */
    public function getLaporanPesanan(Carbon $start, Carbon $end, string $statusPesanan = ''): array
    {
        $pesananPeriodeQuery = Transaksi::with(['pelanggan', 'user', 'detailTransaksi.layanan'])
            ->whereBetween('tanggal_transaksi', [$start, $end]);

        $jumlahPesananAktif = (clone $pesananPeriodeQuery)
            ->where('status_pesanan', '!=', DetailTransaksi::STATUS_SUDAH_DIAMBIL)
            ->count();

        $jumlahSiapDiambil = (clone $pesananPeriodeQuery)
            ->where('status_pesanan', DetailTransaksi::STATUS_SIAP_DIAMBIL)
            ->count();

        $jumlahSedangDiproses = (clone $pesananPeriodeQuery)
            ->whereNotIn('status_pesanan', [
                DetailTransaksi::STATUS_SIAP_DIAMBIL,
                DetailTransaksi::STATUS_SUDAH_DIAMBIL,
            ])
            ->count();

        // Rekapitulasi jumlah pesanan per status dalam periode
        $rekapPerStatus = Transaksi::select('status_pesanan', DB::raw('COUNT(id_transaksi) as total'))
            ->whereBetween('tanggal_transaksi', [$start, $end])
            ->groupBy('status_pesanan')
            ->pluck('total', 'status_pesanan')
            ->all();

        $daftarPesanan = (clone $pesananPeriodeQuery)
            ->when($statusPesanan !== '', function ($q) use ($statusPesanan) {
                $q->where(function ($sub) use ($statusPesanan) {
                    $sub->where('status_pesanan', $statusPesanan)
                        ->orWhereHas('detailTransaksi', fn ($dt) => $dt->where('status_proses', $statusPesanan));
                });
            })
            ->orderByDesc('tanggal_transaksi')
            ->get();

        // Daftar khusus pesanan yang saat ini berstatus Siap Diambil
        $daftarSiapDiambil = (clone $pesananPeriodeQuery)
            ->where('status_pesanan', DetailTransaksi::STATUS_SIAP_DIAMBIL)
            ->orderByDesc('waktu_siap_diambil')
            ->get();

        return [
            'jumlah_pesanan_aktif'   => $jumlahPesananAktif,
            'jumlah_sedang_diproses' => $jumlahSedangDiproses,
            'jumlah_siap_diambil'    => $jumlahSiapDiambil,
            'rekap_per_status'       => $rekapPerStatus,
            'daftar_pesanan'         => $daftarPesanan,
            'daftar_siap_diambil'    => $daftarSiapDiambil,
        ];
    }

    /**
     * D. LAPORAN PELANGGAN
     * Menampilkan daftar pelanggan, nomor telepon, jumlah transaksi setiap pelanggan, total nilai transaksi,
     * serta riwayat transaksi pelanggan.
     */
    public function getLaporanPelanggan(Carbon $start, Carbon $end, string $search = ''): array
    {
        $daftarPelanggan = Pelanggan::with([
                'transaksi' => function ($q) use ($start, $end) {
                    $q->whereBetween('tanggal_transaksi', [$start, $end])
                      ->orderByDesc('tanggal_transaksi');
                }
            ])
            ->withCount([
                'transaksi as jumlah_transaksi_periode' => function ($q) use ($start, $end) {
                    $q->whereBetween('tanggal_transaksi', [$start, $end]);
                },
                'transaksi as jumlah_transaksi_semua',
            ])
            ->withSum([
                'transaksi as total_nilai_periode' => function ($q) use ($start, $end) {
                    $q->whereBetween('tanggal_transaksi', [$start, $end]);
                },
                'transaksi as total_nilai_semua',
            ], 'total_harga')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('total_nilai_periode')
            ->orderByDesc('jumlah_transaksi_periode')
            ->orderBy('nama')
            ->get();

        return [
            'total_pelanggan'  => $daftarPelanggan->count(),
            'daftar_pelanggan' => $daftarPelanggan,
        ];
    }

    /**
     * E. LAPORAN LAYANAN
     * Menggunakan tabel `detail_transaksi` sebagai sumber data.
     * Definisi popularitas layanan dijelaskan secara eksplisit:
     * 1. Frekuensi Pemesanan (`jumlah_pemesanan` = berapa kali layanan tersebut dipilih dalam nota transaksi).
     * 2. Total Kuantitas/Berat (`total_kuantitas` = akumulasi berat kg / jumlah pcs/set/m2 yang dipesan).
     * 3. Total Nilai Layanan (`total_nilai_layanan` = akumulasi subtotal Rupiah dari layanan tersebut).
     */
    public function getLaporanLayanan(Carbon $start, Carbon $end): array
    {
        $laporanLayanan = DetailTransaksi::query()
            ->join('transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->leftJoin('layanan', 'detail_transaksi.id_layanan', '=', 'layanan.id_layanan')
            ->whereBetween('transaksi.tanggal_transaksi', [$start, $end])
            ->selectRaw("
                detail_transaksi.id_layanan,
                COALESCE(layanan.nama_layanan, detail_transaksi.nama_layanan_snapshot, 'Layanan Dihapus') as nama_layanan,
                COALESCE(layanan.jenis_layanan, 'Layanan') as jenis_layanan,
                COALESCE(layanan.kategori_harga, detail_transaksi.kategori_harga_snapshot, '-') as kategori_harga,
                COALESCE(layanan.satuan, detail_transaksi.satuan_snapshot, 'Kg') as satuan,
                COUNT(detail_transaksi.id_detail) as jumlah_pemesanan,
                SUM(detail_transaksi.jumlah) as total_kuantitas,
                SUM(detail_transaksi.subtotal) as total_nilai_layanan
            ")
            ->groupBy(
                'detail_transaksi.id_layanan',
                DB::raw("COALESCE(layanan.nama_layanan, detail_transaksi.nama_layanan_snapshot, 'Layanan Dihapus')"),
                DB::raw("COALESCE(layanan.jenis_layanan, 'Layanan')"),
                DB::raw("COALESCE(layanan.kategori_harga, detail_transaksi.kategori_harga_snapshot, '-')"),
                DB::raw("COALESCE(layanan.satuan, detail_transaksi.satuan_snapshot, 'Kg')")
            )
            ->orderByDesc('jumlah_pemesanan')
            ->orderByDesc('total_nilai_layanan')
            ->get();

        return [
            'daftar_layanan_populer' => $laporanLayanan,
            'total_frekuensi_item'   => (int) $laporanLayanan->sum('jumlah_pemesanan'),
            'total_nilai_semua'      => round((float) $laporanLayanan->sum('total_nilai_layanan'), 2),
        ];
    }

    /**
     * F. LAPORAN STOK DAN PEMBELIAN BAHAN
     * Menampilkan stok bahan saat ini, daftar bahan yang mencapai batas minimum,
     * riwayat & total biaya pembelian bahan, serta riwayat & total pemakaian setiap bahan.
     */
    public function getLaporanStokDanPembelian(Carbon $start, Carbon $end): array
    {
        $stokSaatIni = Bahan::orderBy('id_bahan')->get();
        $bahanMenipis = $stokSaatIni->filter(fn (Bahan $b) => $b->isStokMenipis())->values();

        // Riwayat Pembelian Bahan dalam periode
        $riwayatPembelian = PembelianBahan::with(['bahan', 'user'])
            ->whereBetween('tanggal_pembelian', [$start, $end])
            ->orderByDesc('tanggal_pembelian')
            ->orderByDesc('id_pembelian')
            ->get();

        $totalBiayaPembelian = round((float) $riwayatPembelian->sum('total_harga'), 2);
        $totalVolumeMasukMl  = round((float) $riwayatPembelian->sum('total_volume_masuk_ml'), 2);

        // Rekap Pembelian per Bahan dalam periode
        $rekapPembelianPerBahan = PembelianBahan::query()
            ->join('bahan', 'pembelian_bahan.id_bahan', '=', 'bahan.id_bahan')
            ->whereBetween('pembelian_bahan.tanggal_pembelian', [$start, $end])
            ->selectRaw("
                bahan.id_bahan,
                bahan.nama_bahan,
                SUM(pembelian_bahan.jumlah_kemasan) as total_kemasan,
                SUM(pembelian_bahan.total_volume_masuk_ml) as total_volume_masuk_ml,
                SUM(pembelian_bahan.total_harga) as total_biaya_pembelian
            ")
            ->groupBy('bahan.id_bahan', 'bahan.nama_bahan')
            ->orderByDesc('total_biaya_pembelian')
            ->get();

        // Riwayat Pemakaian Bahan dalam periode
        $riwayatPemakaian = PemakaianBahan::with(['bahan', 'transaksi.pelanggan', 'detailTransaksi.layanan', 'user'])
            ->whereBetween('waktu_pemakaian', [$start, $end])
            ->orderByDesc('waktu_pemakaian')
            ->orderByDesc('id_pemakaian')
            ->get();

        // Rekap Total Pemakaian per Bahan dalam periode
        $rekapPemakaianPerBahan = PemakaianBahan::query()
            ->join('bahan', 'pemakaian_bahan.id_bahan', '=', 'bahan.id_bahan')
            ->whereBetween('pemakaian_bahan.waktu_pemakaian', [$start, $end])
            ->selectRaw("
                bahan.id_bahan,
                bahan.nama_bahan,
                COUNT(pemakaian_bahan.id_pemakaian) as frekuensi_pakai,
                SUM(pemakaian_bahan.jumlah_siklus) as total_siklus,
                SUM(pemakaian_bahan.jumlah_tutup) as total_tutup,
                SUM(pemakaian_bahan.volume_terpakai_ml) as total_volume_terpakai_ml
            ")
            ->groupBy('bahan.id_bahan', 'bahan.nama_bahan')
            ->orderByDesc('total_volume_terpakai_ml')
            ->get();

        return [
            'stok_saat_ini'              => $stokSaatIni,
            'bahan_menipis'              => $bahanMenipis,
            'riwayat_pembelian'          => $riwayatPembelian,
            'total_biaya_pembelian'      => $totalBiayaPembelian,
            'total_volume_masuk_ml'      => $totalVolumeMasukMl,
            'rekap_pembelian_per_bahan'  => $rekapPembelianPerBahan,
            'riwayat_pemakaian'          => $riwayatPemakaian,
            'rekap_pemakaian_per_bahan'  => $rekapPemakaianPerBahan,
            'total_volume_terpakai_ml'   => round((float) $riwayatPemakaian->sum('volume_terpakai_ml'), 2),
        ];
    }

    /**
     * G. DATA VISUALISASI 5 GRAFIK (Chart.js)
     * Seluruh grafik mengambil data asli dari database dan mengikuti filter periode yang dipilih:
     * 1. Grafik Pendapatan Harian (dalam periode filter).
     * 2. Grafik Pendapatan Bulanan (Januari - Desember pada tahun periode).
     * 3. Grafik Layanan Paling Populer (berdasarkan frekuensi pemesanan & nilai di detail_transaksi).
     * 4. Grafik Penggunaan Bahan (total volume ml yang digunakan per bahan dalam periode).
     * 5. Grafik Pembelian Bahan (total biaya Rp dan volume ml pembelian per bahan dalam periode).
     */
    public function getGrafikData(
        Carbon $start,
        Carbon $end,
        array $laporanPendapatan,
        array $laporanLayanan,
        array $laporanStok
    ): array {
        // 1. Grafik Pendapatan Harian (Urut kronologis dari tanggal awal ke akhir)
        $harianChronological = collect($laporanPendapatan['rekap_harian'])->sortBy('tanggal')->values();

        $grafikPendapatanHarian = [
            'labels' => $harianChronological->map(fn ($r) => Carbon::parse($r->tanggal)->format('d M Y'))->all(),
            'values' => $harianChronological->map(fn ($r) => (float) $r->total_pendapatan)->all(),
            'tunai'  => $harianChronological->map(fn ($r) => (float) $r->nominal_tunai)->all(),
            'qris'   => $harianChronological->map(fn ($r) => (float) $r->nominal_qris)->all(),
        ];

        // 2. Grafik Pendapatan Bulanan (Jan - Des)
        $bulananCollection = collect($laporanPendapatan['rekap_bulanan']);
        $grafikPendapatanBulanan = [
            'labels' => $bulananCollection->pluck('nama_bulan')->all(),
            'values' => $bulananCollection->pluck('total_pendapatan')->map(fn ($v) => (float) $v)->all(),
        ];

        // 3. Grafik Layanan Paling Populer (Top 8 Layanan berdasarkan frekuensi pemesanan)
        $topLayanan = collect($laporanLayanan['daftar_layanan_populer'])->take(8)->values();
        $grafikLayananPopuler = [
            'labels'    => $topLayanan->map(fn ($l) => $l->nama_layanan . ' (' . $l->kategori_harga . ')')->all(),
            'frekuensi' => $topLayanan->map(fn ($l) => (int) $l->jumlah_pemesanan)->all(),
            'nilai'     => $topLayanan->map(fn ($l) => (float) $l->total_nilai_layanan)->all(),
        ];

        // 4. Grafik Penggunaan Bahan (Volume ml per Bahan)
        $rekapPakai = collect($laporanStok['rekap_pemakaian_per_bahan']);
        $grafikPenggunaanBahan = [
            'labels' => $rekapPakai->pluck('nama_bahan')->all(),
            'values' => $rekapPakai->map(fn ($b) => (float) $b->total_volume_terpakai_ml)->all(),
        ];

        // 5. Grafik Pembelian Bahan (Total Biaya Rp & Volume Masuk ml per Bahan)
        $rekapBeli = collect($laporanStok['rekap_pembelian_per_bahan']);
        $grafikPembelianBahan = [
            'labels' => $rekapBeli->pluck('nama_bahan')->all(),
            'biaya'  => $rekapBeli->map(fn ($b) => (float) $b->total_biaya_pembelian)->all(),
            'volume' => $rekapBeli->map(fn ($b) => (float) $b->total_volume_masuk_ml)->all(),
        ];

        return [
            'pendapatan_harian'  => $grafikPendapatanHarian,
            'pendapatan_bulanan' => $grafikPendapatanBulanan,
            'layanan_populer'    => $grafikLayananPopuler,
            'penggunaan_bahan'   => $grafikPenggunaanBahan,
            'pembelian_bahan'    => $grafikPembelianBahan,
        ];
    }
}
