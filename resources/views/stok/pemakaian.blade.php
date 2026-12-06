@extends('layouts.app')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="{{ route('stok.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard Stok
        </a>
        <a href="{{ route('pesanan.index') }}" class="btn btn-outline-purple">
            <i class="bi bi-basket2-fill me-1"></i> Buka Daftar Pesanan
        </a>
    </div>

    <div class="kura-card p-4 mb-4">
        <h4 class="fw-bold mb-1 text-dark">Riwayat Pemakaian Bahan Pencucian (Stok Keluar)</h4>
        <p class="text-muted small mb-3">
            Mencatat setiap pengurangan stok otomatis ketika pesanan mulai masuk ke proses <strong>Dicuci</strong>.
        </p>

        <form action="{{ route('stok.pemakaian') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary mb-1">Cari Nomor Nota / Pelanggan</label>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       class="form-control"
                       placeholder="Ketik KKL-2026... atau nama pelanggan...">
            </div>

            <div class="col-sm-4 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Filter Bahan</label>
                <select name="id_bahan" class="form-select">
                    <option value="">Semua Bahan</option>
                    @foreach ($daftarBahan as $b)
                        <option value="{{ $b->id_bahan }}" {{ (string) $idBahan === (string) $b->id_bahan ? 'selected' : '' }}>
                            {{ $b->nama_bahan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-sm-4 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Dari Tanggal</label>
                <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" class="form-control">
            </div>

            <div class="col-sm-4 col-md-2">
                <label class="form-label small fw-semibold text-secondary mb-1">Sampai Tanggal</label>
                <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}" class="form-control">
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-purple w-100">Filter</button>
                @if ($search !== '' || $idBahan !== '' || $tanggalDari !== '' || $tanggalSampai !== '')
                    <a href="{{ route('stok.pemakaian') }}" class="btn btn-light border text-muted">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="kura-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-kura mb-0">
                <thead>
                    <tr>
                        <th>Waktu Pemakaian</th>
                        <th>Nomor Nota & Pelanggan</th>
                        <th>Layanan Dicuci</th>
                        <th>Nama Bahan</th>
                        <th class="text-center">Jumlah Siklus</th>
                        <th class="text-center">Takaran Tutup</th>
                        <th class="text-end">Volume Digunakan</th>
                        <th>Pengguna</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pemakaianList as $item)
                        <tr>
                            <td class="small">{{ $item->waktu_pemakaian ? $item->waktu_pemakaian->format('d M Y, H:i') : '-' }}</td>
                            <td>
                                <a href="{{ route('pesanan.show', $item->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">
                                    {{ $item->transaksi->no_nota ?? '-' }}
                                </a>
                                <div class="small text-muted">{{ $item->transaksi->pelanggan->nama ?? '-' }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small">
                                    {{ $item->detailTransaksi->layanan->nama_layanan ?? '-' }}
                                </div>
                                <small class="text-muted">{{ $item->detailTransaksi->layanan->kategori_harga ?? '' }}</small>
                            </td>
                            <td class="fw-bold text-dark">{{ $item->bahan->nama_bahan ?? '-' }}</td>
                            <td class="text-center">
                                <span class="badge bg-purple-soft">{{ $item->jumlah_siklus }} siklus</span>
                            </td>
                            <td class="text-center small">
                                {{ $item->jumlah_tutup_formatted }} × {{ number_format((float) $item->volume_tutup_ml, 0, ',', '.') }} ml
                            </td>
                            <td class="text-end fw-bold text-danger">
                                {{ $item->volume_terpakai_formatted }}
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-dark">{{ $item->user->name ?? '-' }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted small">
                                Belum ada catatan riwayat pemakaian bahan pencucian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pemakaianList->hasPages())
            <div class="p-3 border-top bg-light">
                {{ $pemakaianList->links() }}
            </div>
        @endif
    </div>
@endsection
