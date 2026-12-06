@extends('layouts.app')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0">
            <div class="card-body py-3">
                <div class="text-muted small">Pesanan Aktif</div>
                <div class="fw-bold fs-5 text-purple">{{ $stats['total_aktif'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0">
            <div class="card-body py-3">
                <div class="text-muted small">Sedang Diproses</div>
                <div class="fw-bold fs-5 text-primary">{{ $stats['diproses'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0">
            <div class="card-body py-3">
                <div class="text-muted small">Siap / Sebagian Siap</div>
                <div class="fw-bold fs-5 text-success">{{ $stats['siap_diambil'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0">
            <div class="card-body py-3">
                <div class="text-muted small">Selesai Diambil</div>
                <div class="fw-bold fs-5 text-secondary">{{ $stats['sudah_diambil'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card kkl-card border-0">
    <div class="card-header bg-white py-3 border-bottom">
        <form action="{{ route('pesanan.index') }}" method="GET" class="row g-2">
            <div class="col-12 col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari No. Nota / Nama / WA Pelanggan...">
                </div>
            </div>
            <div class="col-8 col-md-4">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Status Pengerjaan</option>
                    @foreach($daftarStatusFilter as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-4 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-purple w-100">Filter</button>
                @if($search !== '' || $statusFilter !== '')
                    <a href="{{ route('pesanan.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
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
                    <th>Item Layanan & Jadwal Ambil Masing-Masing</th>
                    <th class="text-center">Status Bayar</th>
                    <th class="text-center">Status Nota</th>
                    <th class="text-end pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesananList as $psn)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('pesanan.show', $psn->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">{{ $psn->no_nota }}</a>
                            <div class="text-muted small">{{ $psn->tanggal_transaksi?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $psn->pelanggan->nama ?? '-' }}</div>
                            <div class="text-muted small">{{ $psn->pelanggan->no_telepon ?? '-' }}</div>
                        </td>
                        <td>
                            @foreach($psn->detailTransaksi as $dt)
                                <div class="d-flex align-items-center justify-content-between gap-2 small py-1 border-bottom">
                                    <div>
                                        <span class="fw-medium">{{ $dt->layanan->nama_layanan ?? 'Layanan' }}</span>
                                        <span class="text-muted">({{ $dt->jumlah_formatted }} {{ $dt->layanan->satuan ?? '' }})</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge bg-light text-dark border">
                                            {{ ($dt->estimasi_selesai ?? $psn->estimasi_selesai)?->format('d/m H:i') }}
                                        </span>
                                        <span class="badge bg-{{ $dt->status_badge_color }}-subtle text-{{ $dt->status_badge_color === 'warning' ? 'dark' : $dt->status_badge_color }}">
                                            {{ $dt->status_proses_aktif }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $psn->status_pembayaran_badge_color }}-subtle text-{{ $psn->status_pembayaran_badge_color === 'warning' ? 'dark' : $psn->status_pembayaran_badge_color }}">
                                {{ $psn->status_pembayaran }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-{{ $psn->status_pesanan_badge_color }}-subtle text-{{ $psn->status_pesanan_badge_color === 'warning' ? 'dark' : $psn->status_pesanan_badge_color }}">
                                {{ $psn->status_pesanan }}
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('pesanan.show', $psn->id_transaksi) }}" class="btn btn-sm btn-purple">
                                <i class="bi bi-sliders me-1"></i>Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Tidak ada pesanan yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pesananList->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $pesananList->links() }}
        </div>
    @endif
</div>
@endsection
