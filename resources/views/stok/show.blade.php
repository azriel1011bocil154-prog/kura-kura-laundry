@extends('layouts.app')

@section('content')
    @php
        $isOwner = auth()->user() && auth()->user()->isOwner();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="{{ route('stok.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard Stok
        </a>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pembelian-bahan.create', ['id_bahan' => $bahan->id_bahan]) }}" class="btn btn-purple">
                <i class="bi bi-cart-plus-fill me-1"></i> + Catat Pembelian {{ $bahan->nama_bahan }}
            </a>
            @if ($isOwner)
                <a href="{{ route('stok.edit', $bahan->id_bahan) }}" class="btn btn-outline-purple">
                    <i class="bi bi-gear-fill me-1"></i> Edit Pengaturan Bahan
                </a>
            @endif
        </div>
    </div>

    <!-- 1. Kartu Spesifikasi Bahan & Status Stok -->
    <div class="kura-card p-4 mb-4">
        <div class="row align-items-center justify-content-between g-3 pb-3 mb-3 border-bottom">
            <div class="col-md-7">
                <span class="badge bg-purple-soft mb-1">{{ $bahan->kategori }}</span>
                <h3 class="fw-bold text-dark mb-1">{{ $bahan->nama_bahan }}</h3>
                <p class="text-muted small mb-0">{{ $bahan->keterangan ?: 'Bahan operasional pencucian Kura Kura Laundry.' }}</p>
            </div>
            <div class="col-md-5 text-md-end">
                <span class="badge bg-{{ $bahan->status_badge_color }} fs-6 px-3 py-2 rounded-pill">
                    Status Stok: {{ $bahan->status_stok_label }}
                </span>
            </div>
        </div>

        <div class="row g-3 small">
            <div class="col-sm-6 col-lg-3">
                <div class="p-3 rounded-3 bg-purple-soft border h-100">
                    <div class="text-muted mb-1">Stok Saat Ini (ml)</div>
                    <div class="fw-bold text-purple fs-4">{{ $bahan->stok_ml_formatted }}</div>
                    <small class="text-muted">Batas Minimum: {{ $bahan->batas_minimum_ml_formatted }}</small>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="text-muted mb-1">Volume Setiap Kemasan</div>
                    <div class="fw-bold text-dark fs-5">{{ $bahan->volume_kemasan_ml_formatted }}</div>
                    <small class="text-muted">Stok masuk per 1 kemasan beli</small>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="text-muted mb-1">Ukuran 1 Tutup Botol</div>
                    <div class="fw-bold text-dark fs-5">{{ $bahan->volume_tutup_ml_formatted }}</div>
                    <small class="text-muted">Digunakan untuk rumus takaran</small>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="p-3 rounded-3 bg-light border h-100">
                    <div class="text-muted mb-1">Pemakaian per 1 Siklus Cuci</div>
                    <div class="fw-bold text-dark fs-5">
                        {{ number_format($bahan->volume_per_siklus_ml, 0, ',', '.') }} ml
                    </div>
                    <small class="text-muted">
                        {{ $bahan->jumlah_tutup_formatted }} × {{ $bahan->volume_tutup_ml_formatted }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Riwayat Stok Masuk (Pembelian) & Stok Keluar (Pemakaian) untuk Bahan Ini -->
    <div class="row g-4">
        <!-- Tabel Riwayat Stok Masuk -->
        <div class="col-lg-6">
            <div class="kura-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-box-arrow-in-down text-success me-1"></i> Riwayat Stok Masuk (Pembelian)
                    </h6>
                    <span class="badge bg-success-subtle text-success">{{ $riwayatPembelian->total() }} Catatan</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-kura mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jml Kemasan</th>
                                <th class="text-end">Volume Masuk</th>
                                <th class="text-end">Total Harga</th>
                                <th>Pencatat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayatPembelian as $beli)
                                <tr>
                                    <td class="small">{{ $beli->tanggal_pembelian ? $beli->tanggal_pembelian->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="small">
                                        <strong>{{ $beli->jumlah_kemasan }}</strong> × {{ number_format((float) $beli->volume_per_kemasan_ml, 0, ',', '.') }} ml
                                    </td>
                                    <td class="text-end fw-bold text-success">{{ $beli->total_volume_masuk_formatted }}</td>
                                    <td class="text-end small fw-semibold">{{ $beli->total_harga_formatted }}</td>
                                    <td class="small text-muted">{{ $beli->user->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">Belum ada riwayat pembelian untuk bahan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($riwayatPembelian->hasPages())
                    <div class="p-2 border-top bg-light">
                        {{ $riwayatPembelian->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Tabel Riwayat Stok Keluar -->
        <div class="col-lg-6">
            <div class="kura-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-box-arrow-up text-danger me-1"></i> Riwayat Stok Keluar (Pemakaian Pencucian)
                    </h6>
                    <span class="badge bg-danger-subtle text-danger">{{ $riwayatPemakaian->total() }} Catatan</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-kura mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Nota & Layanan</th>
                                <th>Siklus & Tutup</th>
                                <th class="text-end">Volume Keluar</th>
                                <th>Operator</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayatPemakaian as $pakai)
                                <tr>
                                    <td class="small">{{ $pakai->waktu_pemakaian ? $pakai->waktu_pemakaian->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="small">
                                        <a href="{{ route('pesanan.show', $pakai->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">
                                            {{ $pakai->transaksi->no_nota ?? '-' }}
                                        </a>
                                        <div class="text-muted">{{ $pakai->detailTransaksi->layanan->nama_layanan ?? '-' }}</div>
                                    </td>
                                    <td class="small">
                                        {{ $pakai->jumlah_siklus }} siklus ({{ $pakai->jumlah_tutup_formatted }} × {{ number_format((float) $pakai->volume_tutup_ml, 0, ',', '.') }} ml)
                                    </td>
                                    <td class="text-end fw-bold text-danger">{{ $pakai->volume_terpakai_formatted }}</td>
                                    <td class="small text-muted">{{ $pakai->user->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">Belum ada riwayat pemakaian untuk bahan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($riwayatPemakaian->hasPages())
                    <div class="p-2 border-top bg-light">
                        {{ $riwayatPemakaian->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
