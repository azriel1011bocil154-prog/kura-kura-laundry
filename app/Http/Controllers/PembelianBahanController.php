<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembelianBahanRequest;
use App\Models\Bahan;
use App\Models\PembelianBahan;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PembelianBahanController extends Controller
{
    public function __construct(
        protected StokService $stokService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $idBahan = (string) $request->query('id_bahan', '');
        $tanggalDari = (string) $request->query('tanggal_dari', '');
        $tanggalSampai = (string) $request->query('tanggal_sampai', '');

        $pembelianList = PembelianBahan::with(['bahan', 'user'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_pembelian', 'like', "%{$search}%")
                        ->orWhere('catatan', 'like', "%{$search}%")
                        ->orWhereHas('bahan', fn ($b) => $b->where('nama_bahan', 'like', "%{$search}%"));
                });
            })
            ->when($idBahan !== '', function ($q) use ($idBahan) {
                $q->where('id_bahan', (int) $idBahan);
            })
            ->when($tanggalDari !== '', function ($q) use ($tanggalDari) {
                $q->whereDate('tanggal_pembelian', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function ($q) use ($tanggalSampai) {
                $q->whereDate('tanggal_pembelian', '<=', $tanggalSampai);
            })
            ->latest('tanggal_pembelian')
            ->latest('id_pembelian')
            ->paginate(10)
            ->withQueryString();

        $daftarBahan = Bahan::orderBy('nama_bahan')->get();

        $totalPengeluaranFilter = (float) PembelianBahan::query()
            ->when($idBahan !== '', fn ($q) => $q->where('id_bahan', (int) $idBahan))
            ->when($tanggalDari !== '', fn ($q) => $q->whereDate('tanggal_pembelian', '>=', $tanggalDari))
            ->when($tanggalSampai !== '', fn ($q) => $q->whereDate('tanggal_pembelian', '<=', $tanggalSampai))
            ->sum('total_harga');

        return view('pembelian_bahan.index', [
            'pageTitle'              => 'Riwayat Pembelian Bahan Operasional',
            'pageSubtitle'           => 'Daftar belanja Sabun Royal, Soklin Liquid, dan Pewangi beserta penambahan volume stok otomatis.',
            'pembelianList'          => $pembelianList,
            'daftarBahan'            => $daftarBahan,
            'totalPengeluaranFilter' => $totalPengeluaranFilter,
            'search'                 => $search,
            'idBahan'                => $idBahan,
            'tanggalDari'            => $tanggalDari,
            'tanggalSampai'          => $tanggalSampai,
        ]);
    }

    public function create(Request $request): View
    {
        $daftarBahan = Bahan::orderBy('id_bahan')->get();
        $selectedBahanId = $request->query('id_bahan');

        return view('pembelian_bahan.create', [
            'pageTitle'       => 'Catat Pembelian Bahan Baru',
            'pageSubtitle'    => 'Pilih bahan, masukkan jumlah kemasan & harga beli per kemasan. Stok (ml) bertambah otomatis.',
            'daftarBahan'     => $daftarBahan,
            'selectedBahanId' => $selectedBahanId,
        ]);
    }

    public function store(PembelianBahanRequest $request): RedirectResponse
    {
        $pembelian = $this->stokService->catatPembelian(
            validatedData: $request->validated(),
            userId: (int) $request->user()->id
        );

        return redirect()
            ->route('pembelian-bahan.index')
            ->with(
                'success',
                'Pembelian ' . $pembelian->jumlah_kemasan . ' kemasan "' . ($pembelian->bahan->nama_bahan ?? 'Bahan') . '" berhasil dicatat (' . $pembelian->kode_pembelian . '). Stok bertambah +' . number_format((float) $pembelian->total_volume_masuk_ml, 0, ',', '.') . ' ml.'
            );
    }

    /**
     * destroy: Menghapus catatan pembelian bahan dan menyesuaikan kembali stok_ml bahan terkait.
     */
    public function destroy(PembelianBahan $pembelianBahan): RedirectResponse
    {
        $kode = $pembelianBahan->kode_pembelian;

        DB::transaction(function () use ($pembelianBahan) {
            $bahan = Bahan::lockForUpdate()->find($pembelianBahan->id_bahan);
            if ($bahan) {
                $stokBaru = max(0.0, round((float) $bahan->stok_ml - (float) $pembelianBahan->total_volume_masuk_ml, 2));
                $bahan->update(['stok_ml' => $stokBaru]);
            }
            $pembelianBahan->delete();
        });

        return redirect()
            ->route('pembelian-bahan.index')
            ->with('success', 'Catatan pembelian "' . $kode . '" berhasil dihapus dan stok bahan telah disesuaikan.');
    }
}
