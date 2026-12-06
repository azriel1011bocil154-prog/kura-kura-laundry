@extends('layouts.app')

@section('content')
@php
    $statsData = $stats ?? [
        'aktif_count'       => 0,
        'siap_count'        => 0,
        'belum_lunas_count' => 0,
        'total_piutang'     => 0,
    ];
    $statusPesananFilter = $statusPesanan ?? '';
@endphp

<!-- 4 Kartu Ringkasan Terpadu (Transaksi, Pesanan, & Pembayaran) -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-basket2-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Pesanan Aktif</div>
                    <div class="stat-value">{{ $statsData['aktif_count'] }} Nota</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-bag-check-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Siap / Sebagian Siap</div>
                    <div class="stat-value {{ $statsData['siap_count'] > 0 ? 'text-success' : '' }}">{{ $statsData['siap_count'] }} Nota</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="text-muted small">Belum Lunas / DP</div>
                    <div class="stat-value {{ $statsData['belum_lunas_count'] > 0 ? 'text-danger' : '' }}">{{ $statsData['belum_lunas_count'] }} Nota</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Sisa Piutang</div>
                    <div class="stat-value {{ $statsData['total_piutang'] > 0 ? 'text-purple' : 'text-dark' }}">Rp {{ number_format($statsData['total_piutang'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card kura-card border-0">
    <div class="card-header bg-white py-3 border-bottom">
        <div class="row g-2 align-items-center justify-content-between">
            <div class="col-12 col-xl-9">
                <form action="{{ route('transaksi.index') }}" method="GET" class="row g-2">
                    <div class="col-12 col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. Nota / Nama / WA...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="status_pesanan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Status Pesanan</option>
                            @foreach(\App\Models\Transaksi::DAFTAR_STATUS_PESANAN as $sp)
                                <option value="{{ $sp }}" @selected($statusPesananFilter === $sp)>{{ $sp }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="status_pembayaran" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Bayar</option>
                            @foreach(\App\Models\Transaksi::DAFTAR_STATUS_PEMBAYARAN as $st)
                                <option value="{{ $st }}" @selected($statusBayar === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" class="form-control form-control-sm" title="Dari Tanggal">
                    </div>
                    <div class="col-6 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-outline-purple w-100">Filter</button>
                        @if($search !== '' || $tanggalDari !== '' || $tanggalSampai !== '' || $statusBayar !== '' || $statusPesananFilter !== '')
                            <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="col-12 col-xl-3 text-xl-end">
                <a href="{{ route('transaksi.create') }}" class="btn btn-purple">
                    <i class="bi bi-plus-circle"></i>
                    <span>Buat Nota Baru</span>
                </a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-kura table-transaksi mb-0">
            <colgroup>
                <col style="width: 20%">
                <col style="width: 19%">
                <col style="width: 31%">
                <col style="width: 16%">
                <col style="width: 14%">
            </colgroup>
            <thead>
                <tr>
                    <th class="ps-3">Nota</th>
                    <th>Pelanggan</th>
                    <th>Layanan &amp; Progres</th>
                    <th class="text-end">Tagihan</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksiList as $trx)
                    <tr>
                        <td class="ps-3 cell-nowrap">
                            <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">
                                {{ $trx->no_nota }}
                            </a>
                            <div class="text-muted small">{{ $trx->tanggal_transaksi?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-truncate">{{ $trx->pelanggan->nama ?? '-' }}</div>
                            <div class="text-muted small text-truncate"><i class="bi bi-whatsapp text-success me-1"></i>{{ $trx->pelanggan->no_telepon ?? '-' }}</div>
                        </td>
                        <td>
                            @foreach($trx->detailTransaksi as $dt)
                                <div class="svc-row small">
                                    <span class="svc-name fw-medium">{{ $dt->nama_layanan_display }}
                                        <span class="text-muted text-nowrap">({{ $dt->jumlah_formatted }}&nbsp;{{ $dt->satuan_display }})</span>
                                    </span>
                                    <span class="badge bg-{{ $dt->status_badge_color }}-subtle text-{{ $dt->status_badge_color === 'warning' ? 'dark' : $dt->status_badge_color }}">
                                        {{ $dt->status_proses_aktif }}
                                    </span>
                                </div>
                            @endforeach
                        </td>
                        <td class="text-end cell-nowrap">
                            <div class="fw-bold">{{ $trx->total_harga_formatted }}</div>
                            <div class="small {{ $trx->isLunas() ? 'text-success' : 'text-danger' }}">
                                {{ $trx->isLunas() ? 'Lunas' : 'Sisa ' . $trx->sisa_tagihan_formatted }}
                            </div>
                            <span class="badge bg-{{ $trx->pembayaran_badge_color }}-subtle text-{{ $trx->pembayaran_badge_color === 'warning' ? 'dark' : $trx->pembayaran_badge_color }}">{{ $trx->status_pembayaran }}</span>
                            <span class="badge bg-{{ $trx->status_badge_color }}-subtle text-{{ $trx->status_badge_color === 'warning' ? 'dark' : $trx->status_badge_color }}">{{ $trx->status_pesanan }}</span>
                        </td>
                        <td class="text-center cell-actions">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="btn btn-sm btn-outline-purple btn-table-action" title="Kelola nota">
                                    <i class="bi bi-sliders"></i>
                                </a>
                                <a href="{{ route('transaksi.print', $trx->id_transaksi) }}" target="_blank" class="btn btn-sm btn-outline-success btn-table-action" title="Cetak / Download Nota & QRIS WA">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                                <form action="{{ route('transaksi.destroy', $trx->id_transaksi) }}"
                                      method="POST"
                                      data-confirm-title="Hapus Nota Transaksi"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus nota '{{ $trx->no_nota }}' milik {{ $trx->pelanggan->nama ?? 'Pelanggan' }} beserta seluruh rinciannya?"
                                      data-confirm-btn="Ya, Hapus Nota"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-table-action" title="Hapus nota">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Belum ada data transaksi yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($transaksiList->hasPages())
    <div class="card-footer bg-white py-2">
        {{ $transaksiList->links() }}
    </div>
@endif
@endsection