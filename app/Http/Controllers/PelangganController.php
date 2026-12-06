<?php

namespace App\Http\Controllers;

use App\Http\Requests\PelangganRequest;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $pelangganList = Pelanggan::query()
            ->withCount('transaksi')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->latest('id_pelanggan')
            ->paginate(10)
            ->withQueryString();

        return view('pelanggan.index', [
            'pageTitle'     => 'Data Pelanggan',
            'pageSubtitle'  => 'Kelola informasi pelanggan dan nomor WhatsApp aktif.',
            'pelangganList' => $pelangganList,
            'search'        => $search,
        ]);
    }

    public function create(): View
    {
        return view('pelanggan.create', [
            'pageTitle'    => 'Tambah Pelanggan Baru',
            'pageSubtitle' => 'Masukkan nama, nomor WhatsApp aktif, dan alamat pelanggan.',
        ]);
    }

    public function store(PelangganRequest $request): RedirectResponse
    {
        $pelanggan = Pelanggan::create($request->validated());

        return redirect()
            ->route('pelanggan.index')
            ->with('success', 'Data pelanggan "' . $pelanggan->nama . '" berhasil ditambahkan.');
    }

    public function storeAjax(PelangganRequest $request): JsonResponse
    {
        $pelanggan = Pelanggan::create($request->validated());

        return response()->json([
            'success'   => true,
            'message'   => 'Data pelanggan "' . $pelanggan->nama . '" berhasil ditambahkan.',
            'pelanggan' => [
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'nama'         => $pelanggan->nama,
                'no_telepon'   => $pelanggan->no_telepon,
            ],
        ]);
    }

    public function show(Pelanggan $pelanggan): View
    {
        $riwayatTransaksi = collect();
        $transaksiTersedia = false;

        if (class_exists(\App\Models\Transaksi::class) && Schema::hasTable('transaksi')) {
            $transaksiTersedia = true;
            $riwayatTransaksi = $pelanggan->transaksi()->latest('tanggal_transaksi')->get();
        }

        return view('pelanggan.show', [
            'pageTitle'         => 'Detail Pelanggan — ' . $pelanggan->nama,
            'pageSubtitle'      => 'Informasi pelanggan dan riwayat transaksi laundry.',
            'pelanggan'         => $pelanggan,
            'riwayatTransaksi'  => $riwayatTransaksi,
            'transaksiTersedia' => $transaksiTersedia,
        ]);
    }

    public function edit(Pelanggan $pelanggan): View
    {
        return view('pelanggan.edit', [
            'pageTitle'    => 'Edit Data Pelanggan',
            'pageSubtitle' => 'Perbarui nama, nomor WhatsApp, atau alamat pelanggan.',
            'pelanggan'    => $pelanggan,
        ]);
    }

    public function update(PelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $pelanggan->update($request->validated());

        return redirect()
            ->route('pelanggan.index')
            ->with('success', 'Data pelanggan "' . $pelanggan->nama . '" berhasil diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan): RedirectResponse
    {
        $namaPelanggan = $pelanggan->nama;

        try {
            DB::transaction(function () use ($pelanggan) {
                // Hapus transaksi terkait jika pelanggan dihapus setelah dikonfirmasi lewat modal peringatan
                foreach ($pelanggan->transaksi()->get() as $trx) {
                    $trx->delete();
                }
                $pelanggan->delete();
            });

            return redirect()
                ->route('pelanggan.index')
                ->with('success', 'Data pelanggan "' . $namaPelanggan . '" berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('pelanggan.index')
                ->with('error', 'Gagal menghapus data pelanggan "' . $namaPelanggan . '".');
        }
    }
}
