@extends('layouts.app')

@section('content')
    <div class="kura-card p-4 mb-4">
        <div class="row align-items-center g-3 mb-3">
            <div class="col-md-7">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box bg-purple-soft">
                        <i class="bi bi-cart-plus-fill"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">Riwayat Pembelian Bahan Operasional</h4>
                        <p class="text-muted small mb-0">
                            Total pengeluaran pada filter ini: <strong class="text-purple">Rp {{ number_format($totalPengeluaranFilter, 0, ',', '.') }}</strong>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-md-end d-flex flex-wrap justify-content-md-end gap-2">
                <a href="{{ route('stok.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-box-seam me-1"></i> Lihat Stok (ml)
                </a>
                <a href="{{ route('pembelian-bahan.create') }}" class="btn btn-purple px-4">
                    <i class="bi bi-plus-circle-fill me-1"></i> + Catat Pembelian Bahan
                </a>
            </div>
        </div>

        <hr class="my-3 text-secondary opacity-25">

        <form action="{{ route('pembelian-bahan.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary mb-1">Cari Kode / Nama Bahan</label>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       class="form-control"
                       placeholder="Ketik PBL-2026... atau nama bahan...">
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
                    <a href="{{ route('pembelian-bahan.index') }}" class="btn btn-light border text-muted">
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
                        <th>Kode Pembelian</th>
                        <th>Tanggal Pembelian</th>
                        <th>Nama Bahan</th>
                        <th class="text-center">Jumlah Kemasan</th>
                        <th class="text-end">Volume Masuk (Snapshot)</th>
                        <th class="text-end">Harga / Kemasan</th>
                        <th class="text-end">Total Pembelian</th>
                        <th>Dicatat Oleh</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pembelianList as $beli)
                        <tr>
                            <td>
                                <div class="fw-bold text-purple">{{ $beli->kode_pembelian }}</div>
                                <small class="text-muted">{{ $beli->catatan ?: '-' }}</small>
                            </td>
                            <td>
                                {{ $beli->tanggal_pembelian ? $beli->tanggal_pembelian->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="fw-bold text-dark">
                                {{ $beli->bahan->nama_bahan ?? '-' }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-purple-soft">{{ $beli->jumlah_kemasan }} kemasan</span>
                                <div class="small text-muted">@ {{ number_format((float) $beli->volume_per_kemasan_ml, 0, ',', '.') }} ml</div>
                            </td>
                            <td class="text-end fw-bold text-success">
                                {{ $beli->total_volume_masuk_formatted }}
                            </td>
                            <td class="text-end">
                                {{ $beli->harga_per_kemasan_formatted }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ $beli->total_harga_formatted }}
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ $beli->user->name ?? '-' }}</div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">{{ $beli->user->role ?? '' }}</small>
                            </td>
                            <td class="text-center">
                                <form action="{{ route('pembelian-bahan.destroy', $beli->id_pembelian) }}"
                                      method="POST"
                                      data-confirm-title="Hapus Riwayat Pembelian Bahan" data-confirm-message="Apakah Anda yakin ingin menghapus catatan pembelian {{ $beli->kode_pembelian }} dan menyesuaikan kembali stok bahan (ml)?" data-confirm-btn="Ya, Hapus Pembelian">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Hapus Pembelian">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted small">
                                Belum ada catatan riwayat pembelian bahan. Klik tombol <strong>+ Catat Pembelian Bahan</strong> untuk menambah stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pembelianList->hasPages())
            <div class="p-3 border-top bg-light">
                {{ $pembelianList->links() }}
            </div>
        @endif
    </div>
@endsection
