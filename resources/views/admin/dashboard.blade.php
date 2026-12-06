@extends('layouts.app')

@section('content')
    <!-- 1. Sapaan Pengguna & Tombol Akses Cepat Buat Transaksi -->
    <div class="welcome-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <span class="badge bg-white text-purple fw-semibold mb-2 px-3 py-1 rounded-pill">
                    <i class="bi bi-person-workspace me-1"></i> Panel Operasional — Admin
                </span>
                <h3 class="fw-bold mb-1">Selamat Bertugas, {{ auth()->user()->name }}!</h3>
                <p class="mb-0 text-white text-opacity-75 small">
                    Catat transaksi pelanggan, perbarui tahapan cucian, dan pantau ketersediaan stok bahan secara real-time.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('transaksi.create') }}" class="btn btn-light text-purple fw-bold px-4 py-2 rounded-3 shadow-sm">
                    <i class="bi bi-plus-circle-fill me-1"></i> + Buat Transaksi Baru
                </a>
            </div>
        </div>
    </div>

    <!-- 2. Kartu Ringkasan Operasional Admin (100% Data Asli Database) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Total Pesanan Aktif</p>
                        <h3 class="fw-bold mb-0 text-dark">{{ $summary['active_orders_count'] }}</h3>
                        <small class="text-muted">Seluruh cucian yang belum diambil</small>
                    </div>
                    <div class="stat-icon-box bg-purple-soft">
                        <i class="bi bi-basket2-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Sedang Diproses</p>
                        <h3 class="fw-bold mb-0 text-warning">{{ $summary['processing_orders_count'] }}</h3>
                        <small class="text-muted">Tahap cuci, pengeringan, setrika, & kemas</small>
                    </div>
                    <div class="stat-icon-box bg-warning-subtle text-warning">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12 col-xl-4">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Pesanan Siap Diambil</p>
                        <h3 class="fw-bold mb-0 text-success">{{ $summary['ready_to_pickup_count'] }}</h3>
                        <small class="text-muted">Siap diserahkan ke pelanggan</small>
                    </div>
                    <div class="stat-icon-box bg-success-subtle text-success">
                        <i class="bi bi-bag-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Tombol Akses Cepat Operasional Harian -->
    <div class="kura-card p-3 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small fw-semibold text-secondary">
                <i class="bi bi-lightning-charge-fill text-purple me-1"></i> Pintasan Operasional Kasir:
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('transaksi.create') }}" class="btn btn-sm btn-purple">
                    <i class="bi bi-plus-lg me-1"></i> Input Transaksi Baru
                </a>
                <a href="{{ route('pelanggan.create') }}" class="btn btn-sm btn-outline-purple">
                    <i class="bi bi-person-plus me-1"></i> Tambah Pelanggan
                </a>
                <a href="{{ route('pesanan.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left-right me-1"></i> Update Status Pesanan
                </a>
                <a href="{{ route('pembayaran.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-cash-coin me-1"></i> Catat Pembayaran / Pelunasan
                </a>
            </div>
        </div>
    </div>

    <!-- 4. Antrean Pesanan yang Sedang Diproses & Informasi Stok Bahan (Data Asli Database) -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="kura-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">Pesanan Aktif yang Sedang Diproses</h5>
                        <small class="text-muted">Data langsung dari antrean pesanan di database</small>
                    </div>
                    <a href="{{ route('pesanan.index') }}" class="btn btn-sm btn-outline-purple">Semua Pesanan</a>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse ($processingOrders as $order)
                        <div class="p-3 rounded-3 border">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
                                <div>
                                    <span class="fw-bold text-purple small me-2">{{ $order['invoice'] }}</span>
                                    <span class="fw-semibold text-dark small">{{ $order['customer_name'] }}</span>
                                    <small class="text-muted ms-1">({{ $order['phone'] }})</small>
                                </div>
                                <span class="badge bg-purple-soft">{{ $order['stage'] }}</span>
                            </div>

                            <div class="small text-secondary mb-2">{{ $order['service'] }}</div>

                            <div class="progress mb-2" style="height: 7px;">
                                <div class="progress-bar bg-purple"
                                     role="progressbar"
                                     style="width: {{ $order['progress'] }}%"
                                     aria-valuenow="{{ $order['progress'] }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center small text-muted">
                                <span>Progres: {{ $order['progress'] }}%</span>
                                <span><i class="bi bi-clock me-1"></i> Estimasi: {{ $order['estimated_done'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">
                            Tidak ada antrean pesanan aktif saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="kura-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">Informasi Stok Bahan</h5>
                        <small class="text-muted">Status ketersediaan bahan cuci dalam ml</small>
                    </div>
                    <a href="{{ route('stok.index') }}" class="btn btn-sm btn-outline-purple">Cek Gudang</a>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse ($stockItems as $item)
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold small text-dark">{{ $item['item_name'] }}</div>
                                    <small class="text-muted">{{ $item['category'] }}</small>
                                </div>
                                <span class="badge bg-{{ $item['badge'] }}-subtle text-{{ $item['badge'] }}">
                                    {{ $item['status'] }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small mt-2 pt-2 border-top">
                                <span class="text-muted">Sisa Tersedia:</span>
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

    <!-- 5. Daftar Transaksi Terbaru dari Database -->
    <div class="kura-card overflow-hidden">
        <div class="p-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <div>
                <h5 class="fw-bold mb-0 text-dark">Daftar Transaksi Terbaru</h5>
                <small class="text-muted">5 nota pesanan terbaru yang tercatat di database</small>
            </div>
            <a href="{{ route('transaksi.create') }}" class="btn btn-sm btn-purple">
                <i class="bi bi-plus-circle me-1"></i> Buat Transaksi
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-kura mb-0">
                <thead>
                    <tr>
                        <th>No. Nota</th>
                        <th>Nama Pelanggan</th>
                        <th>Layanan & Kuantitas</th>
                        <th>Status Pesanan</th>
                        <th>Status Bayar</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentTransactions as $trx)
                        <tr>
                            <td class="fw-bold text-purple">{{ $trx['invoice'] }}</td>
                            <td class="fw-medium">{{ $trx['customer_name'] }}</td>
                            <td>{{ $trx['service_name'] }} ({{ $trx['weight_qty'] }})</td>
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
                            <td colspan="6" class="text-center py-4 text-muted small">
                                Belum ada transaksi tercatat di database.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
