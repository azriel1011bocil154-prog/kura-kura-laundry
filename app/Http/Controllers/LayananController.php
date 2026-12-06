<?php

namespace App\Http\Controllers;

use App\Http\Requests\LayananRequest;
use App\Models\Bahan;
use App\Models\Layanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LayananController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $jenis = (string) $request->query('jenis_layanan', '');
        $status = (string) $request->query('status_aktif', '');

        $layananList = Layanan::query()
            ->when(Schema::hasTable('layanan_bahan'), fn ($q) => $q->with('bahan'))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama_layanan', 'like', "%{$search}%")
                        ->orWhere('kategori_harga', 'like', "%{$search}%");
                });
            })
            ->when(in_array($jenis, ['Kiloan', 'Satuan'], true), function ($query) use ($jenis) {
                $query->where('jenis_layanan', $jenis);
            })
            ->when($status !== '' && in_array($status, ['1', '0'], true), function ($query) use ($status) {
                $query->where('status_aktif', $status === '1');
            })
            ->orderByRaw("CASE jenis_layanan WHEN 'Kiloan' THEN 0 WHEN 'Satuan' THEN 1 ELSE 2 END")
            ->orderBy('nama_layanan')
            ->orderBy('harga')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total'    => Layanan::count(),
            'kiloan'   => Layanan::where('jenis_layanan', 'Kiloan')->count(),
            'satuan'   => Layanan::where('jenis_layanan', 'Satuan')->count(),
            'aktif'    => Layanan::where('status_aktif', true)->count(),
            'nonaktif' => Layanan::where('status_aktif', false)->count(),
        ];

        return view('layanan.index', [
            'pageTitle'    => 'Manajemen Layanan & Harga',
            'pageSubtitle' => 'Kelola daftar layanan kiloan (Kg) dan satuan (Pcs/Set), durasi estimasi, serta tarif.',
            'layananList'  => $layananList,
            'stats'        => $stats,
            'search'       => $search,
            'jenisFilter'  => $jenis,
            'statusFilter' => $status,
        ]);
    }

    public function create(): View
    {
        $bahanList = Schema::hasTable('bahan') ? Bahan::orderBy('nama_bahan')->get() : collect();

        return view('layanan.create', [
            'pageTitle'           => 'Tambah Layanan Baru',
            'pageSubtitle'        => 'Tentukan nama layanan, satuan (Kg/Pcs/Set), durasi estimasi, dan harga.',
            'kategoriSuggestions' => Layanan::KATEGORI_SUGGESTIONS,
            'bahanList'           => $bahanList,
        ]);
    }

    public function store(LayananRequest $request): RedirectResponse
    {
        $layanan = Layanan::create(Arr::except($request->validated(), ['bahan_ids']));

        if (Schema::hasTable('layanan_bahan')) {
            $layanan->bahan()->sync($request->input('bahan_ids', []));
        }

        return redirect()
            ->route('layanan.index')
            ->with('success', 'Layanan "' . $layanan->nama_layanan . ' (' . $layanan->kategori_harga . ')" berhasil ditambahkan.');
    }

    public function show(Layanan $layanan): View
    {
        if (Schema::hasTable('layanan_bahan')) {
            $layanan->load('bahan');
        }

        return view('layanan.show', [
            'pageTitle'      => 'Detail Layanan',
            'pageSubtitle'   => 'Rincian spesifikasi layanan dan durasi estimasi.',
            'layanan'        => $layanan,
            'sudahDigunakan' => $layanan->isUsedInTransaksi(),
        ]);
    }

    public function edit(Layanan $layanan): View
    {
        if (Schema::hasTable('layanan_bahan')) {
            $layanan->load('bahan');
        }
        $bahanList = Schema::hasTable('bahan') ? Bahan::orderBy('nama_bahan')->get() : collect();

        return view('layanan.edit', [
            'pageTitle'           => 'Edit Layanan & Harga',
            'pageSubtitle'        => 'Perbarui harga, durasi estimasi, atau tahapan proses layanan.',
            'layanan'             => $layanan,
            'kategoriSuggestions' => Layanan::KATEGORI_SUGGESTIONS,
            'bahanList'           => $bahanList,
        ]);
    }

    public function update(LayananRequest $request, Layanan $layanan): RedirectResponse
    {
        $layanan->update(Arr::except($request->validated(), ['bahan_ids']));

        if (Schema::hasTable('layanan_bahan')) {
            $layanan->bahan()->sync($request->input('bahan_ids', []));
        }

        return redirect()
            ->route('layanan.index')
            ->with('success', 'Layanan "' . $layanan->nama_layanan . ' (' . $layanan->kategori_harga . ')" berhasil diperbarui.');
    }

    public function toggleStatus(Layanan $layanan): RedirectResponse
    {
        $layanan->status_aktif = !$layanan->status_aktif;
        $layanan->save();

        $statusText = $layanan->status_aktif ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with(
            'success',
            'Layanan "' . $layanan->nama_layanan . ' (' . $layanan->kategori_harga . ')" berhasil ' . $statusText . '.'
        );
    }

    /**
     * destroy: Menghapus layanan dari sistem.
     * Jika layanan pernah digunakan pada detail_transaksi lama, sistem menyimpan snapshot nama & satuannya
     * dan melepaskan relasi id_layanan agar layanan tetap bisa dihapus tanpa merusak histori nota lama.
     */
    public function destroy(Layanan $layanan): RedirectResponse
    {
        $namaLengkap = $layanan->nama_layanan . ' (' . $layanan->kategori_harga . ')';

        try {
            DB::transaction(function () use ($layanan) {
                if (Schema::hasTable('detail_transaksi')) {
                    if (Schema::hasColumn('detail_transaksi', 'nama_layanan_snapshot')) {
                        DB::table('detail_transaksi')
                            ->where('id_layanan', $layanan->id_layanan)
                            ->update([
                                'nama_layanan_snapshot'   => $layanan->nama_layanan,
                                'kategori_harga_snapshot' => $layanan->kategori_harga,
                                'satuan_snapshot'         => $layanan->satuan,
                            ]);
                    }

                    // Lepaskan relasi agar histori nota tetap ada (id_layanan nullable, dijamin oleh migrasi).
                    DB::table('detail_transaksi')
                        ->where('id_layanan', $layanan->id_layanan)
                        ->update(['id_layanan' => null]);
                }

                if (Schema::hasTable('layanan_bahan')) {
                    $layanan->bahan()->detach();
                }

                $layanan->delete();
            });

            return redirect()
                ->route('layanan.index')
                ->with('success', 'Layanan "' . $namaLengkap . '" berhasil dihapus dari daftar layanan.');
        } catch (\Throwable $e) {
            report($e);
            Log::error('Gagal menghapus layanan', [
                'id_layanan' => $layanan->id_layanan,
                'message'    => $e->getMessage(),
            ]);

            $isIntegrityViolation = $e instanceof QueryException
                && (string) $e->getCode() === '23000';

            $pesan = $isIntegrityViolation
                ? 'Layanan "' . $namaLengkap . '" masih terhubung dengan data lain dan tidak bisa dihapus. Gunakan "Nonaktifkan" sebagai gantinya.'
                : 'Gagal menghapus layanan. Silakan coba lagi atau hubungi admin.';

            return redirect()
                ->route('layanan.index')
                ->with('error', $pesan);
        }
    }
}
