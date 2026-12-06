@extends('layouts.app')

@section('content')
    @php
        $isOwner = auth()->user() && auth()->user()->isOwner();
    @endphp

    <!-- 1. Kartu Ringkasan Dashboard Stok -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Total Jenis Bahan</p>
                        <h4 class="fw-bold mb-0 text-dark">{{ $stats['total_jenis_bahan'] }} Bahan</h4>
                        <small class="text-muted">Sabun, Deterjen, & Pewangi</small>
                    </div>
                    <div class="stat-icon-box bg-purple-soft">
                        <i class="bi bi-box-seam-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Stok Status Normal</p>
                        <h4 class="fw-bold mb-0 text-success">{{ $stats['stok_normal_count'] }} Bahan</h4>
                        <small class="text-muted">Di atas batas minimum</small>
                    </div>
                    <div class="stat-icon-box bg-success-subtle text-success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kura-card p-3 h-100 {{ $stats['stok_menipis_count'] > 0 ? 'border-warning' : '' }}">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Stok Menipis / Habis</p>
                        <h4 class="fw-bold mb-0 {{ $stats['stok_menipis_count'] > 0 ? 'text-danger' : 'text-secondary' }}">
                            {{ $stats['stok_menipis_count'] }} Bahan
                        </h4>
                        <small class="text-muted">Harus segera dibeli</small>
                    </div>
                    <div class="stat-icon-box bg-warning-subtle text-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Belanja Bahan Bulan Ini</p>
                        <h4 class="fw-bold mb-0 text-purple">
                            Rp {{ number_format($stats['total_belanja_bulan_ini'], 0, ',', '.') }}
                        </h4>
                        <small class="text-muted">Total pembelian kemasan</small>
                    </div>
                    <div class="stat-icon-box bg-primary-subtle text-primary">
                        <i class="bi bi-cart-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. PERINGATAN STOK: Daftar Bahan yang Harus Dibeli -->
    @if ($bahanMenipisList->isNotEmpty())
        <div class="kura-card p-4 mb-4 border-warning bg-warning-subtle bg-opacity-10">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-bell-fill text-danger fs-4"></i>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Peringatan Stok Menipis — Daftar Bahan yang Harus Dibeli!</h5>
                        <small class="text-secondary">
                            Bahan berikut telah mencapai atau berada di bawah batas minimum stok (ml). Segera catat pembelian bahan agar proses pencucian tidak terhambat.
                        </small>
                    </div>
                </div>
                <a href="{{ route('pembelian-bahan.create') }}" class="btn btn-sm btn-purple px-3">
                    <i class="bi bi-cart-plus-fill me-1"></i> + Beli Bahan Sekarang
                </a>
            </div>

            <div class="row g-3">
                @foreach ($bahanMenipisList as $bMenipis)
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 rounded-3 bg-white border border-{{ $bMenipis->status_badge_color }} d-flex justify-content-between align-items-center">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark">{{ $bMenipis->nama_bahan }}</span>
                                    <span class="badge bg-{{ $bMenipis->status_badge_color }}">
                                        {{ $bMenipis->status_stok_label }}
                                    </span>
                                </div>
                                <div class="small text-danger fw-semibold mt-1">
                                    Sisa Stok: {{ $bMenipis->stok_ml_formatted }}
                                </div>
                                <small class="text-muted">Batas Minimum: {{ $bMenipis->batas_minimum_ml_formatted }}</small>
                            </div>
                            <a href="{{ route('pembelian-bahan.create', ['id_bahan' => $bMenipis->id_bahan]) }}"
                               class="btn btn-sm btn-outline-purple">
                                <i class="bi bi-cart-plus"></i> Beli
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 3. Navigasi Cepat & Pencarian Daftar Bahan -->
    <div class="kura-card p-4 mb-4">
        <div class="row align-items-center g-3 mb-3">
            <div class="col-lg-6">
                <h4 class="fw-bold mb-1 text-dark">Daftar Stok Bahan Operasional (Satuan ml)</h4>
                
            </div>
            <div class="col-lg-6 text-lg-end d-flex flex-wrap justify-content-lg-end gap-2">
                <a href="{{ route('stok.pemakaian') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-droplet-half me-1"></i> Riwayat Pemakaian
                </a>
                <a href="{{ route('pembelian-bahan.index') }}" class="btn btn-outline-purple">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Pembelian
                </a>
        
                @if ($isOwner)
                    <a href="{{ route('stok.create') }}" class="btn btn-dark">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Bahan Baru
                    </a>
                @endif
            </div>
        </div>

        <hr class="my-3 text-secondary opacity-25">

        <form action="{{ route('stok.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           class="form-control border-start-0"
                           placeholder="Cari nama bahan (Sabun Royal, Soklin Liquid, Pewangi)...">
                </div>
            </div>

            <div class="col-sm-6 col-md-4">
                <select name="status" class="form-select">
                    <option value="">-- Semua Status Stok --</option>
                    <option value="normal" {{ $statusFilter === 'normal' ? 'selected' : '' }}>Status: Stok Normal</option>
                    <option value="menipis" {{ $statusFilter === 'menipis' ? 'selected' : '' }}>Status: Stok Menipis / Habis</option>
                </select>
            </div>

            <div class="col-sm-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-purple w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                @if ($search !== '' || $statusFilter !== '')
                    <a href="{{ route('stok.index') }}" class="btn btn-light border text-muted">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 4. Tabel Master Bahan & Ketersediaan Stok (ml) + Tombol Hapus -->
    <div class="kura-card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-kura mb-0">
                <thead>
                    <tr>
                        <th>Nama Bahan</th>
                        <th>Volume Kemasan</th>
                        <th>Ukuran 1 Tutup</th>
                        <th>Takaran / Siklus Cuci</th>
                        <th>Stok Saat Ini (ml)</th>
                        <th>Batas Minimum</th>
                        <th class="text-center">Status Stok</th>
                        <th style="width: 245px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bahanList as $bahan)
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $bahan->nama_bahan }}</div>
                                <small class="text-muted">{{ $bahan->kategori }}</small>
                            </td>

                            <td>
                                <span class="fw-semibold text-dark">{{ $bahan->volume_kemasan_ml_formatted }}</span>
                                <div class="small text-muted">per kemasan beli</div>
                            </td>

                            <td>
                                <span class="fw-semibold text-dark">{{ $bahan->volume_tutup_ml_formatted }}</span>
                                <div class="small text-muted">per 1 tutup botol</div>
                            </td>

                            <td>
                                @if ($bahan->digunakan_saat_cuci && $bahan->jumlah_tutup_per_siklus > 0)
                                    <span class="badge bg-purple-soft">
                                        {{ $bahan->jumlah_tutup_formatted }} ({{ number_format($bahan->volume_per_siklus_ml, 0, ',', '.') }} ml / siklus)
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Tidak Dipakai Otomatis</span>
                                @endif
                            </td>

                            <td>
                                <div class="fw-bold fs-6 {{ $bahan->isStokMenipis() ? 'text-danger' : 'text-purple' }}">
                                    {{ $bahan->stok_ml_formatted }}
                                </div>
                                @if ($bahan->estimasi_sisa_siklus !== null)
                                    <small class="text-muted">Cukup ±{{ $bahan->estimasi_sisa_siklus }} siklus cuci</small>
                                @endif
                            </td>

                            <td>
                                <span class="text-secondary fw-medium">{{ $bahan->batas_minimum_ml_formatted }}</span>
                            </td>

                            <td class="text-center">
                                <span class="badge bg-{{ $bahan->status_badge_color }}-subtle text-{{ $bahan->status_badge_color }} px-3 py-1 rounded-pill">
                                    @if ($bahan->isStokMenipis())
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    @else
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                    @endif
                                    {{ $bahan->status_stok_label }}
                                </span>
                            </td>

                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('stok.show', $bahan->id_bahan) }}"
                                       class="btn btn-sm btn-light border text-purple"
                                       title="Detail & Riwayat Mutasi Bahan">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>

                                    <a href="{{ route('pembelian-bahan.create', ['id_bahan' => $bahan->id_bahan]) }}"
                                       class="btn btn-sm btn-outline-success"
                                       title="Catat Pembelian Bahan Ini">
                                        <i class="bi bi-cart-plus"></i> Beli
                                    </a>

                                    @if ($isOwner)
                                        <a href="{{ route('stok.edit', $bahan->id_bahan) }}"
                                           class="btn btn-sm btn-light border text-primary"
                                           title="Edit Pengaturan Kemasan, Tutup, & Batas Minimum">
                                            <i class="bi bi-gear-fill"></i>
                                        </a>
                                    @endif

                                    <!-- Tombol Hapus Bahan dengan Modal Konfirmasi -->
                                    <button type="button"
                                            class="btn btn-sm btn-light border text-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteBahanModal"
                                            data-action="{{ route('stok.destroy', $bahan->id_bahan) }}"
                                            data-nama="{{ $bahan->nama_bahan }}"
                                            data-stok="{{ $bahan->stok_ml_formatted }}"
                                            title="Hapus Bahan">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                Belum ada data bahan operasional.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. Ringkasan Informasi Riwayat Stok Masuk & Stok Keluar Terbaru -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="kura-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-box-arrow-in-down text-success me-1"></i> Riwayat Stok Masuk Terbaru (Pembelian)
                    </h6>
                    <a href="{{ route('pembelian-bahan.index') }}" class="btn btn-sm btn-link text-purple text-decoration-none fw-semibold">
                        Semua Pembelian &rarr;
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-kura mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Bahan</th>
                                <th>Kemasan</th>
                                <th class="text-end">Volume Masuk</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayatMasukTerbaru as $masuk)
                                <tr>
                                    <td class="small">{{ $masuk->tanggal_pembelian ? $masuk->tanggal_pembelian->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="fw-semibold text-dark">{{ $masuk->bahan->nama_bahan ?? '-' }}</td>
                                    <td class="small">{{ $masuk->jumlah_kemasan }} kemasan</td>
                                    <td class="text-end fw-bold text-success">{{ $masuk->total_volume_masuk_formatted }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">Belum ada riwayat pembelian bahan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="kura-card overflow-hidden h-100">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-box-arrow-up text-danger me-1"></i> Riwayat Stok Keluar Terbaru (Pemakaian Cuci)
                    </h6>
                    <a href="{{ route('stok.pemakaian') }}" class="btn btn-sm btn-link text-purple text-decoration-none fw-semibold">
                        Semua Pemakaian &rarr;
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-kura mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Nota</th>
                                <th>Bahan & Takaran</th>
                                <th class="text-end">Volume Keluar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayatKeluarTerbaru as $keluar)
                                <tr>
                                    <td class="small">{{ $keluar->waktu_pemakaian ? $keluar->waktu_pemakaian->format('d/m/Y H:i') : '-' }}</td>
                                    <td>
                                        <a href="{{ route('pesanan.show', $keluar->id_transaksi) }}" class="fw-bold text-purple small text-decoration-none">
                                            {{ $keluar->transaksi->no_nota ?? '-' }}
                                        </a>
                                    </td>
                                    <td class="small">
                                        <strong class="text-dark">{{ $keluar->bahan->nama_bahan ?? '-' }}</strong>
                                        <div class="text-muted">{{ $keluar->jumlah_siklus }} siklus ({{ $keluar->jumlah_tutup_formatted }})</div>
                                    </td>
                                    <td class="text-end fw-bold text-danger">{{ $keluar->volume_terpakai_formatted }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">Belum ada riwayat pemakaian bahan pencucian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Bahan -->
    <div class="modal fade" id="deleteBahanModal" tabindex="-1" aria-labelledby="deleteBahanModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 16px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <div class="d-flex align-items-center gap-2 text-danger">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                        <h5 class="modal-title fw-bold" id="deleteBahanModalLabel">Konfirmasi Hapus Bahan</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-3">
                    <p class="text-secondary mb-2">
                        Apakah Anda yakin ingin menghapus data bahan operasional berikut dari Manajemen Stok?
                    </p>
                    <div class="p-3 rounded-3 bg-light border mb-2">
                        <div class="fw-bold text-dark" id="deleteBahanNama">-</div>
                        <div class="small text-muted" id="deleteBahanStok">-</div>
                    </div>
                    <small class="text-danger d-block">
                        <i class="bi bi-info-circle me-1"></i> Menghapus bahan ini juga akan membersihkan riwayat pembelian dan pemakaian bahan terkait.
                    </small>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <form id="deleteBahanForm" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger px-4">
                            <i class="bi bi-trash3-fill me-1"></i> Ya, Hapus Bahan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const deleteModal = document.getElementById('deleteBahanModal');
            if (!deleteModal) return;

            deleteModal.addEventListener('show.bs.modal', function (event) {
                const btn = event.relatedTarget;
                if (!btn) return;

                document.getElementById('deleteBahanForm').setAttribute('action', btn.getAttribute('data-action'));
                document.getElementById('deleteBahanNama').textContent = btn.getAttribute('data-nama');
                document.getElementById('deleteBahanStok').textContent = 'Stok Saat Ini: ' + btn.getAttribute('data-stok');
            });
        });
    </script>
@endpush
