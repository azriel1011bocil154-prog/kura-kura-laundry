<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * DashboardService mengambil 100% data asli dari database (tanpa data dummy/statis).
 */
class DashboardService
{
    public function getOwnerDashboardData(): array
    {
        $todayRevenue = Schema::hasTable('pembayaran')
            ? round((float) Pembayaran::whereDate('tanggal_bayar', today())->sum('jumlah_bayar'), 2)
            : 0.0;

        $yesterdayRevenue = Schema::hasTable('pembayaran')
            ? round((float) Pembayaran::whereDate('tanggal_bayar', today()->subDay())->sum('jumlah_bayar'), 2)
            : 0.0;

        $monthRevenue = Schema::hasTable('pembayaran')
            ? round((float) Pembayaran::whereYear('tanggal_bayar', now()->year)
                ->whereMonth('tanggal_bayar', now()->month)
                ->sum('jumlah_bayar'), 2)
            : 0.0;

        $activeCount = Schema::hasTable('transaksi')
            ? Transaksi::where('status_pesanan', '!=', DetailTransaksi::STATUS_SUDAH_DIAMBIL)->count()
            : 0;

        $readyCount = Schema::hasTable('transaksi')
            ? Transaksi::where('status_pesanan', DetailTransaksi::STATUS_SIAP_DIAMBIL)->count()
            : 0;

        $unpaidTotal = Schema::hasTable('transaksi')
            ? round((float) Transaksi::where('status_pembayaran', '!=', Transaksi::BAYAR_LUNAS)->sum('sisa_tagihan'), 2)
            : 0.0;

        $unpaidCount = Schema::hasTable('transaksi')
            ? Transaksi::where('status_pembayaran', '!=', Transaksi::BAYAR_LUNAS)->count()
            : 0;

        // Grafik Pendapatan 7 Hari Terakhir dari tabel pembayaran (berdasarkan tanggal_bayar)
        $chartLabels = [];
        $chartValues = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = today()->subDays($i);
            $chartLabels[] = $date->format('d M');
            $chartValues[] = Schema::hasTable('pembayaran')
                ? round((float) Pembayaran::whereDate('tanggal_bayar', $date)->sum('jumlah_bayar'), 2)
                : 0.0;
        }

        return [
            'summary' => [
                'today_revenue'         => $todayRevenue,
                'today_revenue_growth'  => $yesterdayRevenue > 0
                    ? sprintf('%+.1f%%', (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100)
                    : 'Real-time Hari Ini',
                'month_revenue'         => $monthRevenue,
                'month_revenue_growth'  => 'Periode ' . now()->format('M Y'),
                'active_orders_count'   => $activeCount,
                'ready_to_pickup_count' => $readyCount,
                'unpaid_bills_total'    => $unpaidTotal,
                'unpaid_bills_count'    => $unpaidCount,
            ],
            'revenue_chart' => [
                'labels' => $chartLabels,
                'data'   => $chartValues,
            ],
            'recent_transactions' => $this->getRecentTransactionsData(),
            'low_stock_items'     => $this->getStockItemsData(),
        ];
    }

    public function getAdminDashboardData(): array
    {
        $activeCount = Schema::hasTable('transaksi')
            ? Transaksi::where('status_pesanan', '!=', DetailTransaksi::STATUS_SUDAH_DIAMBIL)->count()
            : 0;

        $readyCount = Schema::hasTable('transaksi')
            ? Transaksi::where('status_pesanan', DetailTransaksi::STATUS_SIAP_DIAMBIL)->count()
            : 0;

        $processingCount = Schema::hasTable('transaksi')
            ? Transaksi::whereNotIn('status_pesanan', [
                DetailTransaksi::STATUS_SIAP_DIAMBIL,
                DetailTransaksi::STATUS_SUDAH_DIAMBIL,
            ])->count()
            : 0;

        $todayIncoming = Schema::hasTable('transaksi')
            ? Transaksi::whereDate('tanggal_transaksi', today())->count()
            : 0;

        return [
            'summary' => [
                'active_orders_count'     => $activeCount,
                'processing_orders_count' => $processingCount,
                'ready_to_pickup_count'   => $readyCount,
                'today_incoming_count'    => $todayIncoming,
            ],
            'processing_orders'   => $this->getProcessingOrdersData(),
            'recent_transactions' => $this->getRecentTransactionsData(),
            'stock_items'         => $this->getStockItemsData(),
        ];
    }

    private function getProcessingOrdersData(): array
    {
        if (!Schema::hasTable('transaksi')) {
            return [];
        }

        return Transaksi::with(['pelanggan', 'detailTransaksi.layanan'])
            ->where('status_pesanan', '!=', DetailTransaksi::STATUS_SUDAH_DIAMBIL)
            ->latest('tanggal_transaksi')
            ->take(5)
            ->get()
            ->map(function (Transaksi $trx) {
                $firstDetail = $trx->detailTransaksi->first();
                $avgProgress = (int) round($trx->detailTransaksi->avg(fn (DetailTransaksi $d) => $d->persentase_progres) ?? 20);

                $serviceDesc = $firstDetail && $firstDetail->layanan
                    ? $firstDetail->layanan->nama_layanan . ' (' . $firstDetail->jumlah_formatted . ' ' . $firstDetail->layanan->satuan . ')'
                    : 'Pesanan Laundry';

                if ($trx->detailTransaksi->count() > 1) {
                    $serviceDesc .= ' +' . ($trx->detailTransaksi->count() - 1) . ' layanan';
                }

                return [
                    'invoice'        => $trx->no_nota,
                    'customer_name'  => $trx->pelanggan->nama ?? '-',
                    'phone'          => $trx->pelanggan->no_telepon ?? '-',
                    'service'        => $serviceDesc,
                    'stage'          => $trx->status_pengerjaan_label,
                    'progress'       => max(15, $avgProgress),
                    'estimated_done' => $trx->estimasi_selesai ? $trx->estimasi_selesai->format('d M Y, H:i') : '-',
                ];
            })
            ->all();
    }

    private function getRecentTransactionsData(): array
    {
        if (!Schema::hasTable('transaksi')) {
            return [];
        }

        return Transaksi::with(['pelanggan', 'detailTransaksi.layanan', 'pembayaran'])
            ->latest('tanggal_transaksi')
            ->take(5)
            ->get()
            ->map(function (Transaksi $trx) {
                $firstDetail = $trx->detailTransaksi->first();
                $extraCount = max(0, $trx->detailTransaksi->count() - 1);

                $serviceName = $firstDetail && $firstDetail->layanan
                    ? $firstDetail->layanan->nama_layanan . ' (' . $firstDetail->layanan->kategori_harga . ')'
                    : 'Layanan Laundry';

                if ($extraCount > 0) {
                    $serviceName .= ' +' . $extraCount . ' layanan lainnya';
                }

                $weightQty = $firstDetail && $firstDetail->layanan
                    ? $firstDetail->jumlah_formatted . ' ' . ($firstDetail->layanan->satuan === 'm2' ? 'm²' : $firstDetail->layanan->satuan)
                    : '-';

                return [
                    'invoice'        => $trx->no_nota,
                    'customer_name'  => $trx->pelanggan->nama ?? '-',
                    'source'         => 'Tercatat di Sistem',
                    'service_name'   => $serviceName,
                    'weight_qty'     => $weightQty,
                    'total_price'    => (float) $trx->total_harga,
                    'order_status'   => $trx->status_pengerjaan_label,
                    'order_badge'    => $trx->status_badge_color === 'purple' ? 'primary' : $trx->status_badge_color,
                    'payment_status' => $trx->status_pembayaran_label,
                    'payment_badge'  => $trx->pembayaran_badge_color,
                    'created_at'     => $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d M Y, H:i') : '-',
                ];
            })
            ->all();
    }

    private function getStockItemsData(): array
    {
        if (!Schema::hasTable('bahan')) {
            return [];
        }

        return Bahan::orderByRaw('CASE WHEN stok_ml <= batas_minimum_ml THEN 0 ELSE 1 END')
            ->orderBy('id_bahan')
            ->get()
            ->map(function (Bahan $b) {
                return [
                    'item_name'     => $b->nama_bahan,
                    'category'      => $b->kategori,
                    'current_stock' => number_format((float) $b->stok_ml, 0, ',', '.'),
                    'min_stock'     => number_format((float) $b->batas_minimum_ml, 0, ',', '.'),
                    'unit'          => 'ml',
                    'status'        => $b->status_stok_label,
                    'badge'         => $b->status_badge_color,
                ];
            })
            ->all();
    }
}
