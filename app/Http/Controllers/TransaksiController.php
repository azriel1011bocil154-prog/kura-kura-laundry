<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransaksiRequest;
use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\QrisTransaksi;
use App\Models\Transaksi;
use App\Services\MidtransQrisService;
use App\Services\TransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function __construct(
        protected TransaksiService $transaksiService
    ) {}

    /**
     * index: Halaman Terpadu Transaksi, Proses Pesanan, & Pembayaran.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $tanggalDari = (string) $request->query('tanggal_dari', '');
        $tanggalSampai = (string) $request->query('tanggal_sampai', '');
        $statusBayar = (string) $request->query('status_pembayaran', '');
        $statusPesanan = (string) $request->query('status_pesanan', (string) $request->query('status', ''));

        $transaksiList = Transaksi::with(['pelanggan', 'user', 'pembayaran', 'detailTransaksi.layanan'])
            ->withCount('detailTransaksi')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('no_nota', 'like', "%{$search}%")
                        ->orWhereHas('pelanggan', function ($pelangganQuery) use ($search) {
                            $pelangganQuery->where('nama', 'like', "%{$search}%")
                                ->orWhere('no_telepon', 'like', "%{$search}%");
                        });
                });
            })
            ->when($tanggalDari !== '', function ($query) use ($tanggalDari) {
                $query->whereDate('tanggal_transaksi', '>=', $tanggalDari);
            })
            ->when($tanggalSampai !== '', function ($query) use ($tanggalSampai) {
                $query->whereDate('tanggal_transaksi', '<=', $tanggalSampai);
            })
            ->when(in_array($statusBayar, Transaksi::DAFTAR_STATUS_PEMBAYARAN, true), function ($query) use ($statusBayar) {
                $query->where('status_pembayaran', $statusBayar);
            })
            ->when($statusPesanan !== '', function ($query) use ($statusPesanan) {
                $query->where(function ($sub) use ($statusPesanan) {
                    $sub->where('status_pesanan', $statusPesanan)
                        ->orWhereHas('detailTransaksi', function ($dt) use ($statusPesanan) {
                            $dt->where('status_proses', $statusPesanan);
                        });
                });
            })
            ->latest('tanggal_transaksi')
            ->latest('id_transaksi')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'aktif_count'       => Transaksi::where('status_pesanan', '!=', DetailTransaksi::STATUS_SUDAH_DIAMBIL)->count(),
            'siap_count'        => Transaksi::whereIn('status_pesanan', [
                DetailTransaksi::STATUS_SIAP_DIAMBIL,
                'Sebagian Siap',
                'Sebagian Diambil',
            ])->count(),
            'belum_lunas_count' => Transaksi::where('status_pembayaran', '!=', Transaksi::BAYAR_LUNAS)->count(),
            'total_piutang'     => (float) Transaksi::where('status_pembayaran', '!=', Transaksi::BAYAR_LUNAS)->sum('sisa_tagihan'),
        ];

        return view('transaksi.index', [
            'pageTitle'     => 'Transaksi, Pesanan & Pembayaran',
            'pageSubtitle'  => 'Kelola nota cucian, jadwal ambil per layanan, progres pengerjaan, dan pelunasan dalam satu halaman.',
            'transaksiList' => $transaksiList,
            'stats'         => $stats,
            'search'        => $search,
            'tanggalDari'   => $tanggalDari,
            'tanggalSampai' => $tanggalSampai,
            'statusBayar'   => $statusBayar,
            'statusPesanan' => $statusPesanan,
        ]);
    }

    public function create(Request $request): View
    {
        $pelangganList = Pelanggan::orderBy('nama')->get();

        $layananAktifList = Layanan::aktif()
            ->kapasitasTersedia()
            ->orderByRaw("CASE jenis_layanan WHEN 'Kiloan' THEN 0 WHEN 'Satuan' THEN 1 ELSE 2 END")
            ->orderBy('nama_layanan')
            ->orderBy('harga')
            ->get();

        $selectedPelangganId = $request->query('id_pelanggan');

        return view('transaksi.create', [
            'pageTitle'           => 'Buat Transaksi & Nota Baru',
            'pageSubtitle'        => 'Pilih pelanggan, layanan, dan opsi pembayaran awal (Bayar Nanti / DP Bebas / Langsung Lunas).',
            'pelangganList'       => $pelangganList,
            'layananAktifList'    => $layananAktifList,
            'selectedPelangganId' => $selectedPelangganId,
        ]);
    }

    public function store(TransaksiRequest $request): RedirectResponse
    {
        $transaksi = $this->transaksiService->simpanTransaksi(
            validatedData: $request->validated(),
            userId: (int) $request->user()->id
        );

        $redirect = redirect()
            ->route('transaksi.show', $transaksi->id_transaksi)
            ->with('success', 'Nota ' . $transaksi->no_nota . ' berhasil disimpan.');

        $dataBayarAwal = $request->validated();
        if (in_array($dataBayarAwal['tipe_bayar_awal'] ?? 'nanti', ['dp', 'lunas'], true)
            && ($dataBayarAwal['metode_bayar_awal'] ?? 'Tunai') === 'QRIS') {
            $nominalQris = ($dataBayarAwal['tipe_bayar_awal'] ?? '') === 'lunas'
                ? (float) $transaksi->total_harga
                : (float) ($dataBayarAwal['jumlah_bayar_awal'] ?? 0);

            return $redirect->with('qris_amount', $nominalQris);
        }

        return $redirect;
    }

    /**
     * show: Halaman Terpadu Detail Nota, Progres Pengerjaan Cucian, Pembayaran (DP/Lunas), & QRIS Otomatis.
     */
    public function show(Transaksi $transaksi): View
    {
        $relations = [
            'pelanggan',
            'user',
            'detailTransaksi.layanan',
            'detailTransaksi.pemakaianBahan.bahan',
            'detailTransaksi.riwayatStatus.user',
            'pembayaran.user',
            'riwayatStatus.user',
            'riwayatStatus.detailTransaksi.layanan',
        ];

        if (Schema::hasTable('riwayat_notifikasi_wa')) {
            $relations[] = 'detailTransaksi.notifikasiWa';
            $relations[] = 'notifikasiWa.detailTransaksi.layanan';
        }

        $transaksi->load($relations);
        $qrisTerakhir = $transaksi->qrisTransaksi()->whereIn('status', [QrisTransaksi::STATUS_PENDING, QrisTransaksi::STATUS_PAID])->orderByDesc('id_qris')->first();

        $bahanCuciAktif = Schema::hasTable('bahan')
            ? Bahan::where('digunakan_saat_cuci', true)->where('jumlah_tutup_per_siklus', '>', 0)->orderBy('id_bahan')->get()
            : collect();

        return view('transaksi.show', [
            'pageTitle'      => 'Kelola Nota — ' . $transaksi->no_nota,
            'pageSubtitle'   => 'Perbarui tahapan cucian per item, catat pembayaran DP/Lunas, dan cetak nota/QRIS WA.',
            'transaksi'      => $transaksi,
            'pesanan'        => $transaksi,
            'bahanCuciAktif' => $bahanCuciAktif,
            'qrisTerakhir'   => $qrisTerakhir,
        ]);
    }

    public function print(Request $request, Transaksi $transaksi): View
    {
        return view('transaksi.print', $this->buildPrintViewData($request, $transaksi, false));
    }

    public function publicNota(Request $request, Transaksi $transaksi): View
    {
        return view('transaksi.print', $this->buildPrintViewData($request, $transaksi, true));
    }

    private function buildPrintViewData(Request $request, Transaksi $transaksi, bool $isPublicCustomerView): array
    {
        $transaksi->load(['pelanggan', 'user', 'detailTransaksi.layanan', 'pembayaran.user']);

        $sisa = round((float) $transaksi->sisa_tagihan_aktual, 2);

        // Primary: nominal dari query parameter jumlah_bayar (dari form pembayaran)
        $requestedAmount = $request->query('jumlah_bayar');
        $hasJumlahBayar = $request->has('jumlah_bayar');

        $nominalQris = $sisa; // default: sisa tagihan
        $qrisAktif = null;
        $qrisPayload = null;
        $qrisUrl = null;
        $isDemoQris = false;

        // Ambil satu QRIS terbaru dari database; relasi berupa Collection tidak mendukung query builder.
        $qrisQuery = QrisTransaksi::where('id_transaksi', $transaksi->id_transaksi);
        if (! $transaksi->isDp() && $hasJumlahBayar && is_numeric($requestedAmount)) {
            $requestedAmount = round((float) $requestedAmount, 2);
            if ($requestedAmount > 0 && $requestedAmount <= $sisa + 0.01) {
                $nominalQris = $requestedAmount;
                $qrisAktif = (clone $qrisQuery)
                    ->where('amount', $nominalQris)
                    ->where(function ($query) {
                        $query->where(function ($pending) {
                            $pending->where('status', QrisTransaksi::STATUS_PENDING)
                                ->where(function ($expires) {
                                    $expires->whereNull('expires_at')->orWhere('expires_at', '>', now());
                                });
                        })->orWhere('status', QrisTransaksi::STATUS_PAID);
                    })
                    ->orderByDesc('id_qris')
                    ->first();
            }
        }

        if (! $qrisAktif) {
            $qrisAktif = (clone $qrisQuery)
                ->where('status', QrisTransaksi::STATUS_PENDING)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->orderByDesc('id_qris')
                ->first();
        }

        if ($qrisAktif) {
            $nominalQris = (float) $qrisAktif->amount;
            $qrisPayload = $qrisAktif->qr_string;
            $qrisUrl = $qrisAktif->qr_url;
            $isDemoQris = false;
        } else {
            $isDemoQris = ! filled(config('services.midtrans.server_key'));
            $qrisPayload = $isDemoQris
                ? 'KURA KURA LAUNDRY | QR DEMO | Nominal Rp ' . number_format($nominalQris, 0, ',', '.') . ' | BUKAN QRIS PEMBAYARAN'
                : null;
            $qrisUrl = null;
        }

        return [
            'transaksi'            => $transaksi,
            'nominalQris'          => $nominalQris,
            'qrisPayload'          => $qrisPayload,
            'qrisUrl'              => $qrisUrl,
            'isDemoQris'           => $isDemoQris,
            'hasJumlahBayar'       => $hasJumlahBayar,
            'qrisAktif'            => $qrisAktif,
            'isPublicCustomerView' => $isPublicCustomerView,
        ];
    }

    /**
     * destroy: Menghapus nota transaksi hanya jika BELUM BAYAR & DITERIMA (salah input).
     * Transaksi yang sudah DP/Lunas atau status pesanan berjalan TIDAK BISA dihapus
     * agar data pendapatan & riwayat tetap utuh. Gunakan status "Dibatalkan" sebagai gantinya.
     */
    public function destroy(Transaksi $transaksi): RedirectResponse
    {
        // Cek apakah boleh dihapus: hanya Belum Bayar + Diterima (baru dibuat, belum bayar, belum proses)
        $bolehHapus = $transaksi->status_pembayaran === self::BAYAR_BELUM_BAYAR
            && $transaksi->status_pesanan === 'Diterima'
            && $transaksi->pembayaran()->count() === 0;

        if (! $bolehHapus) {
            $alasan = [];
            if ($transaksi->status_pembayaran !== self::BAYAR_BELUM_BAYAR) {
                $alasan[] = 'sudah ada pembayaran (DP/Lunas)';
            }
            if ($transaksi->status_pesanan !== 'Diterima') {
                $alasan[] = 'status pesanan sudah berjalan (' . $transaksi->status_pesanan . ')';
            }
            if ($transaksi->pembayaran()->count() > 0) {
                $alasan[] = 'punya riwayat pembayaran';
            }

            return back()->with('error', 'Nota ' . $transaksi->no_nota . ' tidak bisa dihapus: ' . implode(', ', $alasan) . '. Gunakan status "Dibatalkan" jika ingin membatalkan.');
        }

        $noNota = $transaksi->no_nota;

        DB::transaction(function () use ($transaksi) {
            $idTransaksi = $transaksi->id_transaksi;
            $idDetail = $transaksi->detailTransaksi()->pluck('id_detail');

            // Hapus relasi yang memakai foreign key RESTRICT sebelum menghapus nota.
            QrisTransaksi::where('id_transaksi', $idTransaksi)->delete();
            \App\Models\Pembayaran::where('id_transaksi', $idTransaksi)->delete();
            \App\Models\RiwayatNotifikasiWa::where('id_transaksi', $idTransaksi)->delete();
            \App\Models\PemakaianBahan::where('id_transaksi', $idTransaksi)->delete();
            \App\Models\RiwayatStatusPesanan::where('id_transaksi', $idTransaksi)->delete();
            \App\Models\RiwayatStatusPesanan::whereIn('id_detail', $idDetail)->delete();
            $transaksi->delete();
        });

        return redirect()
            ->route('transaksi.index')
            ->with('success', 'Nota transaksi ' . $noNota . ' berhasil dihapus (hanya nota baru yang belum bayar & belum proses).');
    }

    /**
     * batalkan: Set status transaksi ke "Dibatalkan".
     * Hanya boleh dibatalkan jika belum "Sudah Diambil" (selesai total).
     * Mencatat riwayat status & kirim notifikasi WA ke pelanggan.
     */
    public function batalkan(Request $request, Transaksi $transaksi): RedirectResponse
    {
        if ($transaksi->status_pesanan === 'Sudah Diambil') {
            return back()->with('error', 'Transaksi ' . $transaksi->no_nota . ' sudah "Sudah Diambil", tidak bisa dibatalkan.');
        }

        if ($transaksi->status_pesanan === 'Dibatalkan') {
            return back()->with('warning', 'Transaksi ' . $transaksi->no_nota . ' sudah berstatus "Dibatalkan".');
        }

        $oldStatus = $transaksi->status_pesanan;

        DB::transaction(function () use ($transaksi, $oldStatus) {
            $transaksi->status_pesanan = 'Dibatalkan';
            $transaksi->save();

            // Catat riwayat status untuk setiap detail
            foreach ($transaksi->detailTransaksi as $detail) {
                \App\Models\RiwayatStatusPesanan::create([
                    'id_detail'   => $detail->id_detail,
                    'id_transaksi' => $transaksi->id_transaksi,
                    'status_sebelum' => $detail->status_proses_aktif,
                    'status_sesudah' => 'Dibatalkan',
                    'diubah_oleh'   => auth()->id(),
                    'keterangan'    => 'Transaksi dibatalkan oleh ' . (auth()->user()->name ?? 'Owner/Admin'),
                ]);
            }
        });

        // Kirim notifikasi WA ke pelanggan (opsional, non-blocking)
        try {
            if ($transaksi->pelanggan?->no_telepon && config('services.fonnte.token')) {
                $pesan = "Halo *{$transaksi->pelanggan->nama}*, pesanan *{$transaksi->no_nota}* telah *DIBATALKAN*.\n"
                    . "Status sebelumnya: *{$oldStatus}*\n"
                    . "Alasan: Dibatalkan oleh admin/owner.\n"
                    . "Jika ada pertanyaan, hubungi kami. Terima kasih.\n"
                    . "— *Kura Kura Laundry*";

                $this->fonnteService->kirimWhatsApp(
                    nomorTujuan: $transaksi->pelanggan->no_telepon,
                    pesan: $pesan,
                    idTransaksi: $transaksi->id_transaksi,
                    statusTrigger: 'Dibatalkan'
                );
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim WA batalkan: ' . $e->getMessage());
        }

        return back()->with('success', 'Transaksi ' . $transaksi->no_nota . ' berhasil dibatalkan (status: Dibatalkan). Data pendapatan & riwayat tetap tercatat.');
    }

    /**
     * generateQris: Membuat QRIS dinamis via Midtrans untuk transaksi yang dipilih.
     */
    public function generateQris(Request $request, Transaksi $transaksi, MidtransQrisService $midtransQrisService): JsonResponse|RedirectResponse
    {
        $sisa = round((float) $transaksi->sisa_tagihan_aktual, 2);

        // Nota yang sudah lunas tidak boleh dibuatkan QRIS baru.
        if ($sisa <= 0.0) {
            $pesanLunas = 'Nota ' . $transaksi->no_nota . ' sudah LUNAS.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $pesanLunas], 422);
            }

            return redirect()
                ->back()
                ->withErrors(['jumlah_bayar' => $pesanLunas])
                ->withInput();
        }

        $validated = $request->validate([
            'jumlah_bayar' => ['required', 'numeric', 'min:1'],
        ], [
            'jumlah_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'jumlah_bayar.numeric'  => 'Nominal harus berupa angka.',
            'jumlah_bayar.min'      => 'Nominal minimal Rp 1.',
        ]);

        $amount = round((float) $validated['jumlah_bayar'], 2);

        if ($amount > $sisa + 0.01) {
            $sisaFormatted = 'Rp ' . number_format($sisa, 0, ',', '.');

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Nominal melebihi sisa tagihan! Maksimal: ' . $sisaFormatted,
                ], 422);
            }

            return redirect()
                ->back()
                ->withErrors(['jumlah_bayar' => 'Nominal melebihi sisa tagihan! Maksimal: ' . $sisaFormatted])
                ->withInput();
        }

        if ($transaksi->isDp() && abs($amount - $sisa) > 0.01) {
            $pesanPelunasan = 'Nota sudah DP. Pembayaran kedua wajib melunasi seluruh sisa tagihan, yaitu Rp ' . number_format($sisa, 0, ',', '.') . '.';

            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json(['message' => $pesanPelunasan], 422);
            }

            return redirect()->back()->withErrors(['jumlah_bayar' => $pesanPelunasan])->withInput();
        }

        try {
            /** @var QrisTransaksi $qris */
            $qris = $midtransQrisService->createQris($transaksi, $amount, (int) $request->user()->id);

            $payload = [
                'order_id'   => $qris->order_id,
                'amount'     => (float) $qris->amount,
                'qr_string'  => $qris->qr_string,
                'qr_url'     => $qris->qr_url,
                'expires_at' => $qris->expires_at?->toIso8601String(),
                'status'     => $qris->status,
            ];
        } catch (ValidationException $e) {
            $errors = $e->errors();

            if ($request->wantsJson()) {
                return response()->json(['message' => $errors['jumlah_bayar'][0] ?? 'Data tidak valid.'], 422);
            }

            return redirect()
                ->back()
                ->withErrors($errors)
                ->withInput();
        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()
            ->route('transaksi.show', $transaksi->id_transaksi)
            ->with('success', 'QRIS berhasil dibuat. Order ID: ' . $qris->order_id);
    }

    /**
     * statusQris: Mengambil status terbaru QRIS untuk transaksi (polling via JS).
     */
    public function statusQris(Transaksi $transaksi, MidtransQrisService $midtransQrisService): JsonResponse
    {
        $qris = $transaksi->qrisTransaksi()
            ->orderByDesc('id_qris')
            ->first();

        if (! $qris) {
            return response()->json([
                'status'    => 'none',
                'order_id'  => null,
                'amount'    => null,
                'paid_at'   => null,
                'expires_at'=> null,
            ]);
        }

        // Polling mengecek gateway selama QR masih pending, bukan hanya setelah kadaluarsa.
        // Dengan demikian settlement tercatat meski webhook Midtrans terlambat.
        if ($qris->status === QrisTransaksi::STATUS_PENDING) {
            $qris = $midtransQrisService->checkStatus($qris);
        }

        return response()->json([
            'status'     => $qris->status,
            'order_id'   => $qris->order_id,
            'amount'     => (float) $qris->amount,
            'paid_at'    => $qris->paid_at?->toIso8601String(),
            'expires_at' => $qris->expires_at?->toIso8601String(),
            'qr_url'     => $qris->qr_url,
            'qr_string'  => $qris->qr_string,
        ]);
    }

    /**
     * sendWhatsApp: Kirim QRIS & Nota ke WhatsApp pelanggan via Fonnte.
     */
    public function sendWhatsApp(Request $request, Transaksi $transaksi): JsonResponse
    {
        $request->validate([
            'order_id' => 'nullable|string',
            'catatan' => 'nullable|string|max:500',
        ]);

        $qris = null;
        if ($request->filled('order_id')) {
            $qris = $transaksi->qrisTransaksi()->where('order_id', $request->order_id)->first();

            if (! $qris) {
                return response()->json(['success' => false, 'message' => 'QRIS tidak ditemukan.'], 404);
            }

            $midtrans = app(MidtransQrisService::class);
            if ($qris->status === QrisTransaksi::STATUS_PENDING) {
                $qris = $midtrans->checkStatus($qris);
            }
            if (! in_array($qris->status, [QrisTransaksi::STATUS_PENDING, QrisTransaksi::STATUS_PAID], true)
                || ($qris->status === QrisTransaksi::STATUS_PENDING && $qris->expires_at?->isPast())) {
                return response()->json(['success' => false, 'message' => 'QRIS sudah kedaluwarsa atau tidak aktif. Buat QRIS baru.'], 422);
            }
        }

        $pelanggan = $transaksi->pelanggan;
        $noTelepon = $pelanggan->no_telepon ?? '';

        if (! $noTelepon) {
            return response()->json(['success' => false, 'message' => 'Nomor telepon pelanggan tidak tersedia.'], 400);
        }

        // Format nomor ke format internasional (62xxx)
        $phone = $this->formatPhoneNumber($noTelepon);

        $qrImageUrl = null;
        $caption = '';
        if ($qris) {
            // Kirim QRIS + Nota
            $qrImageUrl = $qris->qr_url ?: ($qris->qr_string
                ? 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=' . rawurlencode($qris->qr_string)
                : null);
            $caption = $this->buildWhatsAppCaption($transaksi, $qris);
        } else {
            // Kirim status update nota saja (tanpa QRIS)
            $caption = $this->buildStatusWhatsAppCaption($transaksi, $request->catatan);
        }

        $fonnteToken = trim((string) config('services.fonnte.token'));
        $fonnteUrl = trim((string) config('services.fonnte.url', 'https://api.fonnte.com/send'));

        if ((bool) config('services.fonnte.sandbox_mode', true)) {
            return response()->json(['success' => true, 'simulated' => true, 'message' => 'Mode sandbox aktif; pesan' . ($qrImageUrl ? ' dan lampiran QRIS' : '') . ' tidak dikirim ke WhatsApp asli.']);
        }
        if ($fonnteToken === '') {
            return response()->json(['success' => false, 'message' => 'FONNTE_TOKEN belum dikonfigurasi.'], 503);
        }

        $payload = [
            'target' => $phone,
            'message' => $caption,
            'countryCode' => '62',
        ];

        if ($qrImageUrl && filter_var($qrImageUrl, FILTER_VALIDATE_URL) && str_starts_with($qrImageUrl, 'https://')) {
            $payload['url'] = $qrImageUrl;
            $payload['filename'] = 'QRIS-' . $transaksi->no_nota . '.png';
        }

        try {
            $response = Http::withHeaders(['Authorization' => $fonnteToken])
                ->asForm()->timeout(max(5, (int) config('services.fonnte.timeout', 15)))
                ->post($fonnteUrl, $payload);
            $data = $response->json();
            if ($response->successful() && is_array($data) && ! empty($data['status'])) {
                return response()->json(['success' => true, 'message' => 'Ringkasan nota' . ($qrImageUrl ? ' dan gambar QRIS' : ' status') . ' berhasil diterima Fonnte untuk dikirim.']);
            }
            return response()->json(['success' => false, 'message' => 'Fonnte menolak pengiriman (HTTP ' . $response->status() . '): ' . (is_array($data) ? ($data['reason'] ?? 'status tidak sukses') : 'respons bukan JSON')], 502);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'Koneksi ke Fonnte gagal. Periksa konfigurasi jaringan dan coba lagi.'], 502);
        }
    }

    private function formatPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (! str_starts_with($phone, '62')) {
            $phone = '62' . $phone;
        }
        return $phone;
    }

    private function buildWhatsAppCaption(Transaksi $transaksi, QrisTransaksi $qris): string
    {
        $transaksi->loadMissing(['pelanggan', 'detailTransaksi.layanan', 'pembayaran']);
        $layanan = $transaksi->detailTransaksi->map(function ($detail) {
            $nama = $detail->layanan?->nama_layanan ?? 'Layanan';
            return '• ' . $nama . ': ' . $detail->jumlah_formatted . ' x ' . $detail->harga_satuan_formatted . ' = ' . $detail->subtotal_formatted;
        })->implode("\n");
        $totalTerbayar = (float) $transaksi->total_dibayar;
        $sisa = (float) $transaksi->sisa_tagihan_aktual;
        $status = $transaksi->status_pembayaran_label;
        $notaUrl = URL::signedRoute('transaksi.public-nota', [
            'transaksi' => $transaksi->id_transaksi,
            'jumlah_bayar' => $qris->amount,
        ]);

        return implode("\n", [
            '🧺 *KURA KURA LAUNDRY*',
            'Nota: *' . $transaksi->no_nota . '*',
            'Pelanggan: ' . ($transaksi->pelanggan?->nama ?? '-'),
            'Rincian layanan:', $layanan ?: '• -',
            'Total tagihan: Rp ' . number_format((float) $transaksi->total_harga, 0, ',', '.'),
            'Sudah dibayar: Rp ' . number_format($totalTerbayar, 0, ',', '.'),
            'Nominal QRIS ini: Rp ' . number_format((float) $qris->amount, 0, ',', '.'),
            'Sisa tagihan: Rp ' . number_format($sisa, 0, ',', '.'),
            'Status pembayaran: *' . strtoupper($status) . '*',
            'Tanggal: ' . ($transaksi->tanggal_transaksi?->format('d/m/Y H:i') ?? '-'),
            'Nota lengkap: ' . $notaUrl,
            'Terima kasih telah menggunakan Kura Kura Laundry 🙏',
        ]);
    }

    private function buildStatusWhatsAppCaption(Transaksi $transaksi, ?string $catatan = null): string
    {
        $transaksi->loadMissing(['pelanggan', 'detailTransaksi.layanan', 'pembayaran']);
        $layanan = $transaksi->detailTransaksi->map(function ($detail) {
            $nama = $detail->layanan?->nama_layanan ?? 'Layanan';
            return '• ' . $nama . ': ' . $detail->jumlah_formatted . ' x ' . $detail->harga_satuan_formatted . ' = ' . $detail->subtotal_formatted;
        })->implode("\n");
        $totalTerbayar = (float) $transaksi->total_dibayar;
        $sisa = (float) $transaksi->sisa_tagihan_aktual;
        $status = $transaksi->status_pembayaran_label;
        $notaUrl = URL::signedRoute('transaksi.public-nota', [
            'transaksi' => $transaksi->id_transaksi,
        ]);

        $lines = [
            '🧺 *KURA KURA LAUNDRY*',
            'Nota: *' . $transaksi->no_nota . '*',
            'Pelanggan: ' . ($transaksi->pelanggan?->nama ?? '-'),
            'Rincian layanan:', $layanan ?: '• -',
            'Total tagihan: Rp ' . number_format((float) $transaksi->total_harga, 0, ',', '.'),
            'Sudah dibayar: Rp ' . number_format($totalTerbayar, 0, ',', '.'),
            'Sisa tagihan: Rp ' . number_format($sisa, 0, ',', '.'),
            'Status pembayaran: *' . strtoupper($status) . '*',
            'Tanggal: ' . ($transaksi->tanggal_transaksi?->format('d/m/Y H:i') ?? '-'),
            'Nota lengkap: ' . $notaUrl,
        ];

        if ($catatan) {
            $lines[] = '📝 Catatan: ' . $catatan;
        }

        $lines[] = 'Terima kasih telah menggunakan Kura Kura Laundry 🙏';

        return implode("\n", $lines);
    }

    /**
     * manualConfirmQris: Konfirmasi manual pembayaran QRIS (untuk kasus webhook tertunda).
     */
    public function manualConfirmQris(Request $request, Transaksi $transaksi): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'string'],
            'confirmed' => ['required', 'accepted'],
            'reason' => ['nullable', 'string', 'max:300'],
        ], [
            'reason.max' => 'Catatan maksimal 300 karakter.',
        ]);

        $qris = $transaksi->qrisTransaksi()->where('order_id', $validated['order_id'])->first();

        if (! $qris) {
            return response()->json(['success' => false, 'message' => 'QRIS tidak ditemukan untuk nota ini.'], 404);
        }

        try {
            $pembayaran = DB::transaction(function () use ($qris, $transaksi, $validated, $request) {
                $lockedQris = QrisTransaksi::whereKey($qris->getKey())->lockForUpdate()->firstOrFail();
                if ($lockedQris->status === QrisTransaksi::STATUS_PAID) {
                    return $lockedQris->pembayaran;
                }

                $previousStatus = $lockedQris->status;
                $reason = trim((string) ($validated['reason'] ?? ''));
                $keterangan = $reason !== ''
                    ? 'Konfirmasi kasir QRIS: ' . $reason
                    : 'Konfirmasi kasir QRIS (dana diterima)';

                // Tindakan ini adalah override kasir yang eksplisit, bukan verifikasi gateway.
                // Pembayaran dicatat lewat service bersama dan catatan opsional disimpan untuk audit.
                $pembayaran = app(\App\Services\PembayaranService::class)->catatPembayaran(
                    $transaksi,
                    [
                        'jumlah_bayar' => (float) $lockedQris->amount,
                        'metode_pembayaran' => Pembayaran::METODE_QRIS,
                        'tanggal_bayar' => now()->toDateTimeString(),
                        'keterangan' => $keterangan,
                    ],
                    (int) $request->user()->id
                );

                $lockedQris->status = QrisTransaksi::STATUS_PAID;
                $lockedQris->paid_at = now();
                $lockedQris->id_pembayaran = $pembayaran->id_pembayaran;
                $lockedQris->gateway_payload = array_merge($lockedQris->gateway_payload ?? [], [
                    'manual_override' => [
                        'confirmed_by' => (int) $request->user()->id,
                        'confirmed_at' => now()->toIso8601String(),
                        'reason' => $reason !== '' ? $reason : null,
                        'gateway_status_at_confirmation' => $previousStatus,
                    ],
                ]);
                $lockedQris->save();

                return $pembayaran;
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->errors()['jumlah_bayar'][0] ?? 'Pembayaran QRIS tidak dapat dicatat untuk nota ini.',
            ], 409);
        }

        if ($pembayaran) {
            try {
                app(\App\Services\FonnteService::class)->kirimNotifikasiPembayaran($pembayaran);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Pembayaran QRIS ditandai selesai dan tercatat pada riwayat nota.',
            'payment_code' => $pembayaran?->kode_pembayaran,
        ]);
    }

    /**
     * Process QRIS payment: create Pembayaran record and sync transaksi
     */
    private function processQrisPayment(Transaksi $transaksi, QrisTransaksi $qris): void
    {
        $qris->status = QrisTransaksi::STATUS_PAID;
        $qris->paid_at = now();
        $qris->save();

        // Create Pembayaran record
        $pembayaran = Pembayaran::create([
            'id_transaksi'      => $transaksi->id_transaksi,
            'jumlah_bayar'      => $qris->amount,
            'metode_pembayaran' => 'QRIS',
            'keterangan'        => 'Pembayaran QRIS (Order ID: ' . $qris->order_id . ')',
            'kode_pembayaran'   => 'QRIS-' . $qris->order_id,
            'tanggal_bayar'     => $qris->paid_at,
            'id_user'           => $qris->id_user,
        ]);

        // Sync transaksi totals
        $transaksi->loadMissing('pembayaran');
        $totalBayar = $transaksi->pembayaran->sum('jumlah_bayar');
        $transaksi->total_bayar = $totalBayar;

        // Update status_pembayaran
        if ($totalBayar >= $transaksi->total_harga) {
            $transaksi->status_pembayaran = Transaksi::STATUS_LUNAS;
        } elseif ($totalBayar > 0) {
            $transaksi->status_pembayaran = Transaksi::STATUS_DP;
        } else {
            $transaksi->status_pembayaran = Transaksi::STATUS_BELUM_BAYAR;
        }

        $transaksi->save();
    }
}
