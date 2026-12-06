@extends('layouts.app')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3 d-flex align-items-center gap-3">
                <div class="kkl-stat-icon bg-purple-soft text-purple"><i class="bi bi-tags-fill"></i></div>
                <div>
                    <div class="text-muted small">Total Layanan</div>
                    <div class="fw-bold fs-5">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3 d-flex align-items-center gap-3">
                <div class="kkl-stat-icon bg-primary-subtle text-primary"><i class="bi bi-speedometer2"></i></div>
                <div>
                    <div class="text-muted small">Kiloan (Kg)</div>
                    <div class="fw-bold fs-5">{{ $stats['kiloan'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3 d-flex align-items-center gap-3">
                <div class="kkl-stat-icon bg-info-subtle text-info"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="text-muted small">Satuan (Pcs/Set)</div>
                    <div class="fw-bold fs-5">{{ $stats['satuan'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3 d-flex align-items-center gap-3">
                <div class="kkl-stat-icon bg-success-subtle text-success"><i class="bi bi-check-circle-fill"></i></div>
                <div>
                    <div class="text-muted small">Aktif / Nonaktif</div>
                    <div class="fw-bold fs-5">{{ $stats['aktif'] }} <span class="text-muted fw-normal fs-6">/ {{ $stats['nonaktif'] }}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card kkl-card border-0">
    <div class="card-header bg-white py-3 border-bottom">
        <div class="row g-2 align-items-center justify-content-between">
            <div class="col-12 col-lg-8">
                <form action="{{ route('layanan.index') }}" method="GET" class="row g-2">
                    <div class="col-12 col-sm-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari layanan / paket...">
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <select name="jenis_layanan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Jenis</option>
                            <option value="Kiloan" @selected($jenisFilter === 'Kiloan')>Kiloan (Kg)</option>
                            <option value="Satuan" @selected($jenisFilter === 'Satuan')>Satuan (Pcs/Set)</option>
                        </select>
                    </div>
                    <div class="col-6 col-sm-4 d-flex gap-2">
                        <select name="status_aktif" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="1" @selected($statusFilter === '1')>Aktif</option>
                            <option value="0" @selected($statusFilter === '0')>Nonaktif</option>
                        </select>
                        @if($search !== '' || $jenisFilter !== '' || $statusFilter !== '')
                            <a href="{{ route('layanan.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="col-12 col-lg-4 text-lg-end">
                <a href="{{ route('layanan.create') }}" class="btn btn-purple">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Layanan</span>
                </a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3" style="width: 50px;">No</th>
                    <th>Layanan &amp; Paket</th>
                    <th>Jenis &amp; Satuan</th>
                    <th>Estimasi Selesai</th>
                    <th>Tahap Proses</th>
                    <th class="text-end">Harga</th>
                    <th class="text-center">Status</th>
                    <th class="text-end pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($layananList as $index => $item)
                    <tr>
                        <td class="ps-3 text-muted small">{{ $layananList->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $item->nama_layanan }}</div>
                            @if($item->max_menerima !== null)
                                <div class="small text-muted">Kapasitas: {{ $item->jumlah_aktif }}/{{ $item->max_menerima }} {{ $item->satuan }} aktif</div>
                            @endif
                            <span class="badge bg-purple-soft text-purple">{{ $item->kategori_harga }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $item->jenis_layanan === 'Kiloan' ? 'bg-primary-subtle text-primary' : 'bg-info-subtle text-info' }}">
                                {{ $item->jenis_layanan }} ({{ $item->satuan }})
                            </span>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                {{ $item->allowsDecimalQuantity() ? 'Bisa Desimal (Kg)' : 'Wajib Bulat (Integer)' }}
                            </div>
                        </td>
                        <td>
                            @php
                                $jam = (int) ($item->estimasi_jam ?? 48);
                                $badgeDurasi = match($jam) {
                                    12 => 'bg-danger-subtle text-danger',
                                    24 => 'bg-warning-subtle text-dark',
                                    48 => 'bg-primary-subtle text-primary',
                                    default => 'bg-secondary-subtle text-secondary',
                                };
                            @endphp
                            <span class="badge {{ $badgeDurasi }}">
                                <i class="bi bi-clock-history me-1"></i>{{ $item->estimasi_label }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                @if($item->perlu_cuci)
                                    <span class="badge bg-info-subtle text-info">Cuci</span>
                                @endif
                                @if($item->perlu_setrika)
                                    <span class="badge bg-warning-subtle text-dark">Setrika</span>
                                @endif
                            </div>
                            @if($item->relationLoaded('bahan'))
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    @if($item->bahan->isNotEmpty())
                                        <i class="bi bi-droplet-half me-1"></i>{{ $item->bahan->pluck('nama_bahan')->implode(', ') }}
                                    @else
                                        <span class="text-secondary">Tanpa bahan</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-end fw-bold text-purple">
                            {{ $item->harga_formatted }}<span class="text-muted fw-normal small">/{{ strtolower($item->satuan) }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $item->status_aktif ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('layanan.edit', $item->id_layanan) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil-square"></i>
                                    <span>Edit</span>
                                </a>

                                <form action="{{ route('layanan.toggle-status', $item->id_layanan) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm-title="{{ $item->status_aktif ? 'Nonaktifkan Layanan' : 'Aktifkan Layanan' }}"
                                      data-confirm-message="Apakah Anda yakin ingin {{ $item->status_aktif ? 'menonaktifkan' : 'mengaktifkan kembali' }} layanan '{{ $item->nama_layanan }} ({{ $item->kategori_harga }})'?"
                                      data-confirm-btn="Ya, {{ $item->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}"
                                      data-confirm-variant="warning">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $item->status_aktif ? 'warning' : 'success' }}">
                                        <i class="bi bi-{{ $item->status_aktif ? 'pause-circle' : 'play-circle' }}"></i>
                                    </button>
                                </form>

                                <form action="{{ route('layanan.destroy', $item->id_layanan) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm-title="Hapus Layanan Laundry"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus layanan '{{ $item->nama_layanan }} ({{ $item->kategori_harga }})'? Data transaksi lama yang pernah memakai layanan ini tetap aman."
                                      data-confirm-btn="Ya, Hapus Layanan"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada data layanan yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($layananList->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $layananList->links() }}
        </div>
    @endif
</div>
@endsection
