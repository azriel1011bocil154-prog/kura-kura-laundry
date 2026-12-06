<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Services\MidtransQrisService;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(
        protected PembayaranService $pembayaranService,
        protected MidtransQrisService $midtransQrisService
    ) {}

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('transaksi.index', $request->query());
    }

    public function show(Transaksi $transaksi): RedirectResponse
    {
        return redirect()->route('transaksi.show', $transaksi->id_transaksi);
    }

    public function store(PembayaranRequest $request, Transaksi $transaksi): RedirectResponse
    {
        $pembayaran = $this->pembayaranService->catatPembayaran(
            transaksi: $transaksi,
            validatedData: $request->validated(),
            userId: (int) $request->user()->id
        );

        return redirect()
            ->route('transaksi.show', $transaksi->id_transaksi)
            ->with(
                'success',
                'Pembayaran ' . $pembayaran->jumlah_bayar_formatted . ' (' . $pembayaran->metode_pembayaran . ') berhasil dicatat (' . $pembayaran->kode_pembayaran . ').'
            );
    }

    public function printReceipt(Pembayaran $pembayaran): View
    {
        $pembayaran->load(['transaksi.pelanggan', 'transaksi.detailTransaksi.layanan', 'transaksi.pembayaran.user', 'user']);

        return view('pembayaran.print', [
            'pembayaran' => $pembayaran,
            'transaksi'  => $pembayaran->transaksi,
        ]);
    }

    /**
     * callbackQris: Webhook publik Midtrans (tanpa auth, tanpa CSRF).
     */
    public function callbackQris(Request $request): JsonResponse
    {
        $raw = $request->getContent();

        // Batasi ukuran payload: notifikasi Midtrans normal < 5 KB.
        if (strlen($raw) > 65536) {
            Log::warning('QRIS webhook: payload terlalu besar', ['bytes' => strlen($raw)]);

            return response()->json(['status' => 'payload too large'], 413);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            Log::warning('QRIS webhook: payload bukan JSON valid');

            return response()->json(['status' => 'invalid payload'], 400);
        }

        try {
            $this->midtransQrisService->handleNotification($payload);

            return response()->json(['status' => 'ok']);
        } catch (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) {
            return response()->json(['status' => 'invalid signature'], 403);
        } catch (\Throwable $e) {
            Log::error('QRIS webhook: error tak terduga', [
                'order_id' => $payload['order_id'] ?? null,
                'error'    => $e->getMessage(),
            ]);

            return response()->json(['status' => 'error'], 500);
        }
    }
}
