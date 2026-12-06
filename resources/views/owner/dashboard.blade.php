@extends('layouts.app')

@section('content')
    <!-- 1. Sapaan Pengguna (Welcome Banner) -->
    <div class="welcome-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <span class="badge bg-purple-soft fw-semibold mb-2 px-3 py-1 rounded-pill">
                    <i class="bi bi-stars me-1"></i> Hak Akses Penuh — Owner
                </span>
                <h3 class="fw-bold mb-1">Halo, {{ auth()->user()->name }}!</h3>
                <p class="mb-0 text-white text-opacity-75 small">
                    Seluruh metrik pendapatan, pesanan aktif, tagihan belum lunas, dan stok bahan di bawah ini dihitung <strong>secara real-time dari database</strong> Kura Kura Laundry.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('laporan.index') }}" class="btn btn-light btn-sm px-3 py-2 shadow-sm me-2">
                    <i class="bi bi-bar-chart-line me-1"></i> Buka Laporan
                </a>
                <a href="{{ route('transaksi.create') }}" class="btn btn-outline-light btn-sm px-3 py-2">
                    <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
                </a>
            </div>
        </div>
    </div>

    <!-- 2. Kartu Ringkasan Utama (Real-Time dari Database) -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-4">
        <!-- Pendapatan Hari Ini -->
        <div class="col">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Pendapatan Diterima Hari Ini</p>
                        <h4 class="fw-bold mb-1 text-dark">
                            Rp {{ number_format($summary['today_revenue'], 0, ',', '.') }}
                        </h4>
                        @php
                            $growth = $summary['today_revenue_growth'];
                            $growthPositive = str_starts_with($growth, '+');
                            $growthNegative = str_starts_with($growth, '-');
                        @endphp
                        <span class="badge small {{ $growthNegative ? 'bg-status-danger' : ($growthPositive ? 'bg-status-success' : 'bg-purple-soft') }}">
                            <i class="bi {{ $growthNegative ? 'bi-arrow-down-circle' : ($growthPositive ? 'bi-arrow-up-circle' : 'bi-broadcast') }} me-1"></i> {{ $growth }}
                        </span>
                    </div>
                    <div class="stat-icon-box purple">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pendapatan Bulan Ini -->
        <div class="col">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Pendapatan Diterima Bulan Ini</p>
                        <h4 class="fw-bold mb-1 text-dark">
                            Rp {{ number_format($summary['month_revenue'], 0, ',', '.') }}
                        </h4>
                        <span class="badge bg-purple-soft small">
                            <i class="bi bi-calendar-check me-1"></i> {{ $summary['month_revenue_growth'] }}
                        </span>
                    </div>
                    <div class="stat-icon-box purple">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Tagihan Belum Lunas -->
        <div class="col">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Total Sisa Tagihan Belum Lunas</p>
                        <h4 class="fw-bold mb-1 {{ $summary['unpaid_bills_total'] > 0 ? 'text-danger' : 'text-dark' }}">
                            Rp {{ number_format($summary['unpaid_bills_total'], 0, ',', '.') }}
                        </h4>
                        <span class="badge small {{ $summary['unpaid_bills_count'] > 0 ? 'bg-status-danger' : 'bg-secondary-subtle text-secondary' }}">
                            <i class="bi bi-exclamation-circle me-1"></i> Dari {{ $summary['unpaid_bills_count'] }} nota belum lunas
                        </span>
                    </div>
                    <div class="stat-icon-box purple">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jumlah Pesanan Aktif -->
        <div class="col">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Jumlah Pesanan Aktif</p>
                        <h4 class="fw-bold mb-1 text-dark">{{ $summary['active_orders_count'] }} Pesanan</h4>
                        <span class="badge small bg-secondary-subtle text-secondary">
                            <i class="bi bi-bag me-1"></i> Belum diambil
                        </span>
                    </div>
                    <div class="stat-icon-box purple">
                        <i class="bi bi-basket2-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jumlah Pesanan Siap Diambil -->
        <div class="col">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Pesanan Siap Diambil</p>
                        <h4 class="fw-bold mb-1 {{ $summary['ready_to_pickup_count'] > 0 ? 'text-success' : 'text-dark' }}">{{ $summary['ready_to_pickup_count'] }} Pesanan</h4>
                        <span class="badge small {{ $summary['ready_to_pickup_count'] > 0 ? 'bg-status-success' : 'bg-secondary-subtle text-secondary' }}">
                            <i class="bi bi-bag-check me-1"></i> Siap diambil
                        </span>
                    </div>
                    <div class="stat-icon-box purple">
                        <i class="bi bi-bag-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Grafik Pendapatan 7 Hari Terakhir & Status Stok Bahan dari Database -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="kura-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">Grafik Pendapatan 7 Hari Terakhir</h5>
                        <small class="text-muted">Uang nyata diterima berdasarkan tabel pembayaran</small>
                    </div>
                    <span class="badge bg-purple-soft">Data Asli Database</span>
                </div>
                <div style="height: 270px;">
                    <canvas id="ownerRevenueChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="kura-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">Status Stok Bahan Operasional</h5>
                        <small class="text-muted">Posisi stok bahan saat ini dalam satuan ml</small>
                    </div>
                    <a href="{{ route('stok.index') }}" class="btn btn-outline-purple btn-sm">
                        Kelola Stok
                    </a>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse ($lowStockItems as $item)
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div>
                                    <div class="fw-semibold small text-dark">{{ $item['item_name'] }}</div>
                                    <small class="text-muted">{{ $item['category'] }} • Min. {{ $item['min_stock'] }} {{ $item['unit'] }}</small>
                                </div>
                                <span class="badge bg-{{ $item['badge'] }}-subtle text-{{ $item['badge'] === 'warning' ? 'dark' : $item['badge'] }}">
                                    {{ $item['status'] }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between small mt-2">
                                <span class="text-secondary">Sisa Stok Saat Ini:</span>
                                <strong class="text-dark">{{ $item['current_stock'] }} {{ $item['unit'] }}</strong>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">
                            Belum ada data bahan operasional di database.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Daftar Transaksi Terbaru dari Database -->
    <div class="kura-card overflow-hidden">
        <div class="p-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">Daftar Transaksi Terbaru</h5>
                <small class="text-muted">5 nota transaksi terakhir yang tercatat di database</small>
            </div>
            <a href="{{ route('transaksi.index') }}" class="btn btn-purple btn-sm">Lihat Semua Transaksi</a>
        </div>

        <div class="table-responsive">
            <table class="table table-kura mb-0">
                <thead>
                    <tr>
                        <th>No. Nota</th>
                        <th>Pelanggan</th>
                        <th>Layanan & Kuantitas</th>
                        <th>Total Tagihan</th>
                        <th>Status Cucian</th>
                        <th>Pembayaran</th>
                        <th>Waktu Masuk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentTransactions as $trx)
                        <tr>
                            <td class="fw-bold text-purple">{{ $trx['invoice'] }}</td>
                            <td class="fw-medium">{{ $trx['customer_name'] }}</td>
                            <td>
                                <div>{{ $trx['service_name'] }}</div>
                                <small class="text-muted">{{ $trx['weight_qty'] }}</small>
                            </td>
                            <td class="fw-semibold">Rp {{ number_format($trx['total_price'], 0, ',', '.') }}</td>
                            <td>
                                <span class="badge bg-{{ $trx['order_badge'] }}-subtle text-{{ $trx['order_badge'] }}">
                                    {{ $trx['order_status'] }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $trx['payment_badge'] }}-subtle text-{{ $trx['payment_badge'] }}">
                                    {{ $trx['payment_status'] }}
                                </span>
                            </td>
                            <td class="text-muted small">{{ $trx['created_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted small">
                                Belum ada transaksi yang tercatat di database. Klik <strong>Transaksi Baru</strong> untuk membuat nota pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('ownerRevenueChart');
            if (!ctx) return;

            const labels = @json($revenueChart['labels']);
            const values = @json($revenueChart['data']);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Pendapatan Diterima (Rp)',
                        data: values,
                        borderColor: '#861E75',
                        backgroundColor: 'rgba(134, 30, 117, 0.12)',
                        borderWidth: 3,
                        pointBackgroundColor: '#861E75',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return ' Rp ' + Number(context.raw).toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#F1F5F9' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        });
    </script>
@endpush