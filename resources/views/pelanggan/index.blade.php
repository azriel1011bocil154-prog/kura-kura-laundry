@extends('layouts.app')

@section('content')
    <!-- Baris Atas: Ringkasan Modul & Tombol Tambah Pelanggan -->
    <div class="kura-card p-4 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box bg-purple-soft">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1 text-dark">Daftar Pelanggan</h4>
                        <p class="text-muted small mb-0">
                            Total terdaftar: <strong class="text-purple">{{ $pelangganList->total() }} pelanggan</strong>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tombol Tambah Pelanggan -->
            <div class="col-md-6 text-md-end">
                <a href="{{ route('pelanggan.create') }}" class="btn btn-purple px-4 py-2 rounded-3 shadow-sm">
                    <i class="bi bi-person-plus-fill me-1"></i> + Tambah Pelanggan
                </a>
            </div>
        </div>

        <hr class="my-3 text-secondary opacity-25">

        <!-- Kolom Pencarian Pelanggan -->
        <form action="{{ route('pelanggan.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-sm-8 col-md-9 col-lg-10">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           class="form-control border-start-0"
                           placeholder="Cari berdasarkan nama pelanggan, nomor WhatsApp, atau alamat...">
                    @if ($search !== '')
                        <a href="{{ route('pelanggan.index') }}"
                           class="btn btn-light border text-muted"
                           title="Reset Pencarian">
                            <i class="bi bi-x-lg"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
            <div class="col-sm-4 col-md-3 col-lg-2">
                <button type="submit" class="btn btn-outline-purple w-100">
                    <i class="bi bi-search me-1"></i> Cari Data
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Data Pelanggan -->
    <div class="kura-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-kura mb-0">
                <thead>
                    <tr>
                        <th style="width: 65px;" class="text-center">No</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor Telepon / WhatsApp</th>
                        <th>Alamat</th>
                        <th style="width: 130px;">Terdaftar</th>
                        <th style="width: 128px;" class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pelangganList as $index => $item)
                        <tr>
                            <!-- Nomor Urut Berkelanjutan sesuai Pagination -->
                            <td class="text-center fw-semibold text-muted">
                                {{ $pelangganList->firstItem() + $index }}
                            </td>

                            <!-- Nama Pelanggan -->
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->nama }}</div>
                                <small class="text-muted">ID: #PLG-{{ str_pad((string) $item->id_pelanggan, 4, '0', STR_PAD_LEFT) }}</small>
                            </td>

                            <!-- Nomor Telepon / WhatsApp -->
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success-subtle text-success px-2 py-1">
                                        <i class="bi bi-whatsapp me-1"></i> {{ $item->no_telepon }}
                                    </span>
                                </div>
                            </td>

                            <!-- Alamat Pelanggan -->
                            <td>
                                @if (!empty($item->alamat))
                                    <span class="text-secondary">{{ \Illuminate\Support\Str::limit($item->alamat, 65) }}</span>
                                @else
                                    <span class="text-muted fst-italic small">Belum diisi</span>
                                @endif
                            </td>

                            <!-- Tanggal Terdaftar -->
                            <td class="text-muted small">
                                {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}
                            </td>

                            <!-- Tombol Detail, Edit, dan Hapus -->
                            <td class="text-end pe-3">
                                <div class="cell-actions d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('pelanggan.show', $item->id_pelanggan) }}"
                                       class="btn btn-table-action btn-outline-purple"
                                       title="Lihat Detail Pelanggan">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>

                                    <a href="{{ route('pelanggan.edit', $item->id_pelanggan) }}"
                                       class="btn btn-table-action btn-outline-purple"
                                       title="Edit Pelanggan">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <button type="button"
                                            class="btn btn-table-action btn-outline-danger btn-delete-pelanggan"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deletePelangganModal"
                                            data-action="{{ route('pelanggan.destroy', $item->id_pelanggan) }}"
                                            data-nama="{{ $item->nama }}"
                                            data-telepon="{{ $item->no_telepon }}"
                                            title="Hapus Pelanggan">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="stat-icon-box bg-purple-soft mx-auto mb-3" style="width: 56px; height: 56px;">
                                    <i class="bi bi-person-x fs-4"></i>
                                </div>
                                @if ($search !== '')
                                    <h6 class="fw-bold text-dark mb-1">Data Pelanggan Tidak Ditemukan</h6>
                                    <p class="text-muted small mb-3">
                                        Tidak ada pelanggan yang cocok dengan kata kunci pencarian <strong>"{{ $search }}"</strong>.
                                    </p>
                                    <a href="{{ route('pelanggan.index') }}" class="btn btn-sm btn-outline-purple">
                                        <i class="bi bi-arrow-clockwise me-1"></i> Tampilkan Semua Pelanggan
                                    </a>
                                @else
                                    <h6 class="fw-bold text-dark mb-1">Belum Ada Data Pelanggan</h6>
                                    <p class="text-muted small mb-3">
                                        Silakan tambahkan data pelanggan pertama untuk mulai mencatat pesanan laundry.
                                    </p>
                                    <a href="{{ route('pelanggan.create') }}" class="btn btn-sm btn-purple">
                                        <i class="bi bi-person-plus-fill me-1"></i> + Tambah Pelanggan Pertama
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($pelangganList->hasPages())
            <div class="p-3 border-top bg-light bg-opacity-50 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $pelangganList->firstItem() }}</strong> sampai <strong>{{ $pelangganList->lastItem() }}</strong> dari total <strong>{{ $pelangganList->total() }}</strong> pelanggan
                </div>
                <div>
                    {{ $pelangganList->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Konfirmasi Hapus Pelanggan -->
    <div class="modal fade" id="deletePelangganModal" tabindex="-1" aria-labelledby="deletePelangganModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 16px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <div class="d-flex align-items-center gap-2 text-danger">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                        <h5 class="modal-title fw-bold" id="deletePelangganModalLabel">Konfirmasi Hapus Pelanggan</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-3">
                    <p class="text-secondary mb-2">
                        Apakah Anda yakin ingin menghapus data pelanggan berikut?
                    </p>
                    <div class="p-3 rounded-3 bg-light border mb-2">
                        <div class="fw-bold text-dark" id="modalPelangganNama">-</div>
                        <div class="small text-muted" id="modalPelangganTelepon">-</div>
                    </div>
                    <small class="text-muted d-block">
                        <i class="bi bi-info-circle me-1"></i> Catatan: Pelanggan yang sudah memiliki riwayat transaksi otomatis dilindungi sistem dan tidak dapat dihapus.
                    </small>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <form id="deletePelangganForm" method="POST" action="">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger px-4">
                            <i class="bi bi-trash3-fill me-1"></i> Ya, Hapus Data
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
            const deleteModal = document.getElementById('deletePelangganModal');
            if (!deleteModal) return;

            deleteModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                if (!button) return;

                const actionUrl = button.getAttribute('data-action');
                const nama = button.getAttribute('data-nama');
                const telepon = button.getAttribute('data-telepon');

                const form = document.getElementById('deletePelangganForm');
                const namaEl = document.getElementById('modalPelangganNama');
                const teleponEl = document.getElementById('modalPelangganTelepon');

                if (form) form.setAttribute('action', actionUrl);
                if (namaEl) namaEl.textContent = nama;
                if (teleponEl) teleponEl.textContent = 'No. WhatsApp: ' + telepon;
            });
        });
    </script>
@endpush
