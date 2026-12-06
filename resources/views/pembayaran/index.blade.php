@extends('layouts.app')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Belum Bayar</div>
                <div class="fw-bold fs-5 text-danger">{{ $stats['belum_bayar_count'] }} Nota</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Status DP (Wajib Lunas)</div>
                <div class="fw-bold fs-5 text-warning">{{ $stats['dp_count'] }} Nota</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Sudah Lunas</div>
                <div class="fw-bold fs-5 text-success">{{ $stats['lunas_count'] }} Nota</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small">Total Sisa Piutang</div>
                <div class="fw-bold fs-5 text-purple">Rp {{ number_format($stats['total_sisa_tagihan'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card kkl-card border-0">
    <div class="card-header bg-white py-3 border-bottom">
        <form action="{{ route('pembayaran.index') }}" method="GET" class="row g-2">
            <div class="col-12 col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari No. Nota / Nama Pelanggan...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="status_pembayaran" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Status Tagihan</option>
                    @foreach($daftarStatusBayar as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-4 d-flex gap-2">
                <select name="metode_pembayaran" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Metode</option>
                    <option value="Tunai" @selected($metodeFilter === 'Tunai')>Tunai</option>
                    <option value="QRIS" @selected($metodeFilter === 'QRIS')>QRIS</option>
                </select>
                @if($search !== '' || $statusFilter !== '' || $metodeFilter !== '')
                    <a href="{{ route('pembayaran.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">No. Nota</th>
                    <th>Pelanggan</th>
                    <th class="text-end">Total Nota</th>
                    <th class="text-end">Sudah Dibayar</th>
                    <th class="text-end">Sisa Tagihan</th>
                    <th class="text-center">Status</th>
                    <th class="text-end pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksiList as $trx)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('pembayaran.show', $trx->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">{{ $trx->no_nota }}</a>
                            <div class="text-muted small">{{ $trx->tanggal_transaksi?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $trx->pelanggan->nama ?? '-' }}</div>
                            <div class="text-muted small">{{ $trx->pelanggan->no_telepon ?? '-' }}</div>
                        </td>
                        <td class="text-end fw-semibold">{{ $trx->total_harga_formatted }}</td>
                        <td class="text-end text-success">{{ $trx->total_dibayar_formatted }}</td>
                        <td class="text-end fw-bold {{ $trx->sisa_tagihan_aktual > 0 ? 'text-danger' : 'text-secondary' }}">
                            {{ $trx->sisa_tagihan_formatted }}
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $trx->status_pembayaran_badge_color }}-subtle text-{{ $trx->status_pembayaran_badge_color === 'warning' ? 'dark' : $trx->status_pembayaran_badge_color }}">
                                {{ $trx->status_pembayaran }}
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('pembayaran.show', $trx->id_transaksi) }}" class="btn btn-{{ $trx->isLunas() ? 'outline-secondary' : 'purple' }}">
                                    <i class="bi bi-{{ $trx->isLunas() ? 'eye' : 'cash-stack' }} me-1"></i>{{ $trx->isLunas() ? 'Detail' : ($trx->isDp() ? 'Lunasi' : 'Bayar') }}
                                </a>
                                <a href="{{ route('transaksi.print', $trx->id_transaksi) }}" target="_blank" class="btn btn-outline-success" title="Cetak / Download Nota WA">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Tidak ada data pembayaran yang sesuai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($transaksiList->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $transaksiList->links() }}
        </div>
    @endif
</div>
@endsection
