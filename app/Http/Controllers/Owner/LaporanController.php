<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * LaporanController (Khusus Owner)
 * Mengatur tampilan halaman Laporan & Grafik (6 Tab Terpadu) serta fitur Export ke PDF dan Excel.
 * Dilindungi oleh RoleMiddleware ('role:owner') dan pengecekan otorisasi di konstruktor/method
 * sehingga Admin tidak dapat mengakses halaman maupun URL export secara langsung.
 */
class LaporanController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService
    ) {}

    /**
     * Pastikan hanya Owner yang dapat mengakses method di controller ini.
     */
    private function ensureOwner(Request $request): void
    {
        if (!$request->user() || !$request->user()->isOwner()) {
            abort(403, 'Akses ditolak! Halaman laporan keuangan hanya dapat diakses oleh Owner.');
        }
    }

    /**
     * index: Menampilkan halaman pusat Laporan & Grafik (Transaksi, Pendapatan, Pesanan,
     * Pelanggan, Layanan Terpopuler, Stok & Pembelian Bahan, serta 5 Grafik Chart.js).
     */
    public function index(Request $request): View
    {
        $this->ensureOwner($request);

        $periode = $this->laporanService->resolvePeriode(
            $request->query('tanggal_awal'),
            $request->query('tanggal_akhir')
        );

        $activeTab = (string) $request->query('tab', 'pendapatan');
        $searchTransaksi = trim((string) $request->query('search_transaksi', ''));
        $searchPelanggan = trim((string) $request->query('search_pelanggan', ''));
        $statusPesanan = (string) $request->query('status_pesanan', '');
        $tahunBulanan = (int) $request->query('tahun', $periode['end']->year);

        $laporanTransaksi  = $this->laporanService->getLaporanTransaksi($periode['start'], $periode['end'], $searchTransaksi);
        $laporanPendapatan = $this->laporanService->getLaporanPendapatan($periode['start'], $periode['end'], $tahunBulanan);
        $laporanPesanan    = $this->laporanService->getLaporanPesanan($periode['start'], $periode['end'], $statusPesanan);
        $laporanPelanggan  = $this->laporanService->getLaporanPelanggan($periode['start'], $periode['end'], $searchPelanggan);
        $laporanLayanan    = $this->laporanService->getLaporanLayanan($periode['start'], $periode['end']);
        $laporanStok       = $this->laporanService->getLaporanStokDanPembelian($periode['start'], $periode['end']);

        $grafikData = $this->laporanService->getGrafikData(
            $periode['start'],
            $periode['end'],
            $laporanPendapatan,
            $laporanLayanan,
            $laporanStok
        );

        return view('laporan.index', [
            'pageTitle'          => 'Laporan Keuangan, Operasional, & Grafik Analitik',
            'pageSubtitle'       => 'Seluruh data laporan dan grafik dihitung langsung dari transaksi, pembayaran, pesanan, dan stok di database.',
            'periode'            => $periode,
            'activeTab'          => $activeTab,
            'searchTransaksi'    => $searchTransaksi,
            'searchPelanggan'    => $searchPelanggan,
            'statusPesanan'      => $statusPesanan,
            'tahunBulanan'       => $tahunBulanan,
            'daftarStatusFilter' => Transaksi::DAFTAR_STATUS_PESANAN,
            'laporanTransaksi'   => $laporanTransaksi,
            'laporanPendapatan'  => $laporanPendapatan,
            'laporanPesanan'     => $laporanPesanan,
            'laporanPelanggan'   => $laporanPelanggan,
            'laporanLayanan'     => $laporanLayanan,
            'laporanStok'        => $laporanStok,
            'grafikData'         => $grafikData,
        ]);
    }

    /**
     * export: Mengekspor laporan ke format PDF (Halaman Cetak / Simpan PDF Berformat Rapi)
     * atau Excel (.xls Spreadsheet dengan judul, periode laporan, tanggal pembuatan, dan tabel rapi).
     *
     * Jenis laporan yang didukung ($jenis):
     * - transaksi  : Laporan Transaksi
     * - pendapatan : Laporan Pendapatan (berdasarkan pembayaran diterima)
     * - stok       : Laporan Stok, Pembelian, dan Pemakaian Bahan
     * - pelanggan  : Laporan Data & Riwayat Transaksi Pelanggan
     */
    public function export(Request $request, string $jenis, string $format): Response|View
    {
        $this->ensureOwner($request);

        $jenis = strtolower($jenis);
        $format = strtolower($format);

        if (!in_array($jenis, ['transaksi', 'pendapatan', 'stok', 'pelanggan'], true)) {
            abort(404, 'Jenis laporan tidak dikenali.');
        }

        if (!in_array($format, ['pdf', 'excel'], true)) {
            abort(404, 'Format export tidak didukung.');
        }

        $periode = $this->laporanService->resolvePeriode(
            $request->query('tanggal_awal'),
            $request->query('tanggal_akhir')
        );

        $tanggalCetak = now();
        $pencetak = $request->user()->name;

        $judulMap = [
            'transaksi'  => 'LAPORAN TRANSAKSI LAUNDRY',
            'pendapatan' => 'LAPORAN PENDAPATAN & PENERIMAAN PEMBAYARAN',
            'stok'       => 'LAPORAN STOK, PEMBELIAN, & PEMAKAIAN BAHAN',
            'pelanggan'  => 'LAPORAN DATA & RIWAYAT TRANSAKSI PELANGGAN',
        ];

        $dataPayload = [
            'jenis'        => $jenis,
            'format'       => $format,
            'judulLaporan' => $judulMap[$jenis],
            'periode'      => $periode,
            'tanggalCetak' => $tanggalCetak,
            'pencetak'     => $pencetak,
        ];

        if ($jenis === 'transaksi') {
            $dataPayload['data'] = $this->laporanService->getLaporanTransaksi(
                $periode['start'],
                $periode['end'],
                trim((string) $request->query('search_transaksi', ''))
            );
        } elseif ($jenis === 'pendapatan') {
            $dataPayload['data'] = $this->laporanService->getLaporanPendapatan(
                $periode['start'],
                $periode['end'],
                (int) $request->query('tahun', $periode['end']->year)
            );
        } elseif ($jenis === 'stok') {
            $dataPayload['data'] = $this->laporanService->getLaporanStokDanPembelian(
                $periode['start'],
                $periode['end']
            );
        } elseif ($jenis === 'pelanggan') {
            $dataPayload['data'] = $this->laporanService->getLaporanPelanggan(
                $periode['start'],
                $periode['end'],
                trim((string) $request->query('search_pelanggan', ''))
            );
        }

        // Jika format Excel, kirimkan response file .xls dengan tabel HTML berstandar Spreadsheet
        if ($format === 'excel') {
            $fileName = sprintf(
                'Laporan_%s_KuraKuraLaundry_%s_sd_%s.xls',
                ucfirst($jenis),
                $periode['tanggal_awal'],
                $periode['tanggal_akhir']
            );

            $htmlContent = view('laporan.export_excel', $dataPayload)->render();

            return response($htmlContent, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Pragma'              => 'no-cache',
                'Expires'             => '0',
            ]);
        }

        // Jika format PDF, tampilkan halaman dokumen PDF resmi yang langsung siap disimpan sebagai PDF / dicetak
        return view('laporan.export_pdf', $dataPayload);
    }
}
