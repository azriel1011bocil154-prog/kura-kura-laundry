<?php

namespace App\Http\Controllers;

use App\Http\Requests\BahanRequest;
use App\Models\Bahan;
use App\Models\PemakaianBahan;
use App\Models\PembelianBahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BahanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');

        $semuaBahan = Bahan::orderBy('id_bahan')->get();
        $bahanMenipisList = $semuaBahan->filter(fn (Bahan $b) => $b->isStokMenipis())->values();

        $bahanList = Bahan::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where('nama_bahan', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            })
            ->when($statusFilter === 'menipis', function ($q) {
                $q->whereColumn('stok_ml', '<=', 'batas_minimum_ml');
            })
            ->when($statusFilter === 'normal', function ($q) {
                $q->whereColumn('stok_ml', '>', 'batas_minimum_ml');
            })
            ->orderBy('id_bahan')
            ->get();

        $riwayatMasukTerbaru = PembelianBahan::with(['bahan', 'user'])
            ->latest('tanggal_pembelian')
            ->take(5)
            ->get();

        $riwayatKeluarTerbaru = PemakaianBahan::with(['bahan', 'transaksi', 'detailTransaksi.layanan', 'user'])
            ->latest('waktu_pemakaian')
            ->take(5)
            ->get();

        $stats = [
            'total_jenis_bahan'       => $semuaBahan->count(),
            'stok_normal_count'       => $semuaBahan->filter(fn (Bahan $b) => !$b->isStokMenipis())->count(),
            'stok_menipis_count'      => $bahanMenipisList->count(),
            'total_belanja_bulan_ini' => (float) PembelianBahan::whereYear('tanggal_pembelian', now()->year)
                ->whereMonth('tanggal_pembelian', now()->month)
                ->sum('total_harga'),
        ];

        return view('stok.index', [
            'pageTitle'            => 'Dashboard & Manajemen Stok Bahan',
            'pageSubtitle'         => 'Pantau ketersediaan Sabun Royal, Soklin Liquid, dan Pewangi dalam satuan mililiter (ml) beserta peringatan stok minimum.',
            'bahanList'            => $bahanList,
            'bahanMenipisList'     => $bahanMenipisList,
            'riwayatMasukTerbaru'  => $riwayatMasukTerbaru,
            'riwayatKeluarTerbaru' => $riwayatKeluarTerbaru,
            'stats'                => $stats,
            'search'               => $search,
            'statusFilter'         => $statusFilter,
        ]);
    }

    public function create(): View
    {
        return view('stok.create', [
            'pageTitle'    => 'Tambah Data Bahan Operasional',
            'pageSubtitle' => 'Atur nama bahan, volume kemasan (ml), ukuran tutup botol (ml), takaran per siklus, dan batas minimum stok.',
        ]);
    }

    public function store(BahanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['stok_ml'] = round((float) ($data['stok_ml'] ?? 0), 2);

        $bahan = Bahan::create($data);

        return redirect()
            ->route('stok.index')
            ->with('success', 'Data bahan "' . $bahan->nama_bahan . '" berhasil ditambahkan.');
    }

    public function show(Bahan $bahan): View
    {
        $riwayatPembelian = $bahan->pembelianBahan()->with('user')->paginate(8, ['*'], 'page_masuk');
        $riwayatPemakaian = $bahan->pemakaianBahan()->with(['transaksi.pelanggan', 'detailTransaksi.layanan', 'user'])->paginate(8, ['*'], 'page_keluar');

        return view('stok.show', [
            'pageTitle'        => 'Detail Bahan — ' . $bahan->nama_bahan,
            'pageSubtitle'     => 'Spesifikasi takaran kemasan & tutup botol serta kartu mutasi stok masuk dan keluar.',
            'bahan'            => $bahan,
            'riwayatPembelian' => $riwayatPembelian,
            'riwayatPemakaian' => $riwayatPemakaian,
        ]);
    }

    public function edit(Bahan $bahan): View
    {
        return view('stok.edit', [
            'pageTitle'    => 'Edit Pengaturan Bahan — ' . $bahan->nama_bahan,
            'pageSubtitle' => 'Perbarui volume kemasan, volume tutup botol, takaran per siklus pencucian, atau batas minimum stok.',
            'bahan'        => $bahan,
        ]);
    }

    public function update(BahanRequest $request, Bahan $bahan): RedirectResponse
    {
        $bahan->update($request->validated());

        return redirect()
            ->route('stok.index')
            ->with('success', 'Pengaturan bahan "' . $bahan->nama_bahan . '" berhasil diperbarui.');
    }

    /**
     * destroy: Menghapus data bahan dari Manajemen Stok beserta riwayat terkaitnya di dalam DB::transaction().
     */
    public function destroy(Bahan $bahan): RedirectResponse
    {
        $nama = $bahan->nama_bahan;

        DB::transaction(function () use ($bahan) {
            // Hapus riwayat pemakaian dan pembelian bahan ini terlebih dahulu agar foreign key tidak menghalangi penghapusan
            $bahan->pemakaianBahan()->delete();
            $bahan->pembelianBahan()->delete();
            $bahan->delete();
        });

        return redirect()
            ->route('stok.index')
            ->with('success', 'Data bahan "' . $nama . '" berhasil dihapus dari Manajemen Stok.');
    }

    public function riwayatPemakaian(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $idBahan = (string) $request->query('id_bahan', '');
        $tanggalDari = (string) $request->query('tanggal_dari', '');
        $tanggalSampai = (string) $request->query('tanggal_sampai', '');

        $pemakaianList = PemakaianBahan::with(['bahan', 'transaksi.pelanggan', 'detailTransaksi.layanan', 'user'])
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('transaksi', function ($trx) use ($search) {
                    $trx->where('no_nota', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when($idBahan !== '', function ($q) use ($idBahan) {
                $q->where('id_bahan', (int) $idBahan);
            })
            ->when($tanggalDari !== '', function ($q) use ($tanggalDari) {
                $q->whereDate('waktu_pemakaian', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function ($q) use ($tanggalSampai) {
                $q->whereDate('waktu_pemakaian', '<=', $tanggalSampai);
            })
            ->latest('waktu_pemakaian')
            ->latest('id_pemakaian')
            ->paginate(12)
            ->withQueryString();

        $daftarBahan = Bahan::orderBy('nama_bahan')->get();

        return view('stok.pemakaian', [
            'pageTitle'     => 'Riwayat Pemakaian Bahan Pencucian',
            'pageSubtitle'  => 'Catatan pengurangan stok otomatis berdasarkan transaksi, jumlah siklus, jumlah tutup, dan volume (ml).',
            'pemakaianList' => $pemakaianList,
            'daftarBahan'   => $daftarBahan,
            'search'        => $search,
            'idBahan'       => $idBahan,
            'tanggalDari'   => $tanggalDari,
            'tanggalSampai' => $tanggalSampai,
        ]);
    }
}
