<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStatusPesananRequest;
use App\Models\DetailTransaksi;
use App\Models\RiwayatNotifikasiWa;
use App\Models\Transaksi;
use App\Services\FonnteService;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PesananController extends Controller
{
    public function __construct(
        protected PesananService $pesananService,
        protected FonnteService $fonnteService
    ) {}

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('transaksi.index', $request->query());
    }

    public function show(Transaksi $pesanan): RedirectResponse
    {
        return redirect()->route('transaksi.show', $pesanan->id_transaksi);
    }

    public function updateStatusDetail(
        UpdateStatusPesananRequest $request,
        DetailTransaksi $detail
    ): RedirectResponse {
        $jumlahSiklus = (int) $request->input('jumlah_siklus', 1);

        $updatedDetail = $this->pesananService->majukanStatusDetail(
            detail: $detail,
            userId: (int) $request->user()->id,
            metodePengeringan: $request->input('metode_pengeringan'),
            keterangan: $request->input('keterangan'),
            jumlahSiklus: max(1, $jumlahSiklus)
        );

        $namaLayanan = $updatedDetail->nama_layanan_display . ' (' . $updatedDetail->kategori_harga_display . ')';

        $pesanTambahan = '';
        if ($updatedDetail->status_proses_aktif === DetailTransaksi::STATUS_DICUCI && $updatedDetail->pemakaianBahan->isNotEmpty()) {
            $ringkasan = $updatedDetail->pemakaianBahan->map(function ($p) {
                return ($p->bahan->nama_bahan ?? 'Bahan') . ' (-' . number_format((float) $p->volume_terpakai_ml, 0, ',', '.') . ' ml)';
            })->implode(', ');
            $pesanTambahan .= ' Stok bahan: ' . $ringkasan . '.';
        }

        if (Schema::hasTable('riwayat_notifikasi_wa')) {
            $notifTerbaru = RiwayatNotifikasiWa::where('id_detail', $updatedDetail->id_detail)
                ->where('status_trigger', $updatedDetail->status_proses_aktif)
                ->first();

            if ($notifTerbaru) {
                if ($notifTerbaru->status_pengiriman === RiwayatNotifikasiWa::STATUS_TERKIRIM) {
                    $pesanTambahan .= ' Notifikasi WA terkirim ke ' . $notifTerbaru->nomor_tujuan . '.';
                } elseif ($notifTerbaru->status_pengiriman === RiwayatNotifikasiWa::STATUS_SIMULASI) {
                    $pesanTambahan .= ' Notifikasi WA tercatat (Mode Simulasi).';
                } else {
                    return redirect()
                        ->route('transaksi.show', $updatedDetail->id_transaksi)
                        ->with('success', 'Status "' . $namaLayanan . '" diperbarui ke ' . $updatedDetail->status_proses_aktif . '.' . $pesanTambahan)
                        ->with('warning', 'Pengiriman WA gagal (' . ($notifTerbaru->pesan_error ?: 'Cek token Fonnte') . '). Anda dapat klik Kirim Ulang.');
                }
            }
        }

        return redirect()
            ->route('transaksi.show', $updatedDetail->id_transaksi)
            ->with('success', 'Status "' . $namaLayanan . '" berhasil diperbarui ke: ' . $updatedDetail->status_proses_aktif . '.' . $pesanTambahan);
    }

    public function kirimUlangWa(RiwayatNotifikasiWa $notifikasi): RedirectResponse
    {
        if ($notifikasi->isTerkirim()) {
            return redirect()
                ->route('transaksi.show', $notifikasi->id_transaksi)
                ->with('warning', 'Notifikasi ini sudah berstatus Terkirim.');
        }

        $hasil = $this->fonnteService->kirimUlangNotifikasi($notifikasi);

        if ($hasil->status_pengiriman === RiwayatNotifikasiWa::STATUS_TERKIRIM) {
            return redirect()
                ->route('transaksi.show', $notifikasi->id_transaksi)
                ->with('success', 'Notifikasi WA berhasil dikirim ulang ke ' . $hasil->nomor_tujuan . '.');
        }

        if ($hasil->status_pengiriman === RiwayatNotifikasiWa::STATUS_SIMULASI) {
            return redirect()
                ->route('transaksi.show', $notifikasi->id_transaksi)
                ->with('success', 'Kirim ulang WA disimulasikan (Percobaan ke-' . $hasil->percobaan_kirim . ').');
        }

        return redirect()
            ->route('transaksi.show', $notifikasi->id_transaksi)
            ->with('error', 'Gagal kirim ulang WA: ' . ($hasil->pesan_error ?: 'Cek koneksi internet/token.'));
    }
}
