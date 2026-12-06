@extends('layouts.app')

@section('content')
    @php
        $currentUserId = auth()->id();
    @endphp

    <!-- 1. Kartu Ringkasan Statistik Akun Internal -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Total Pengguna Internal</p>
                        <h4 class="fw-bold mb-0 text-dark">{{ $stats['total'] }} Akun</h4>
                        <small class="text-muted">Terdaftar di sistem</small>
                    </div>
                    <div class="stat-icon-box bg-purple-soft">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Komposisi Role</p>
                        <h5 class="fw-bold mb-0 text-dark">
                            {{ $stats['owner_count'] }} <span class="text-muted fw-normal small">Owner</span> /
                            {{ $stats['admin_count'] }} <span class="text-muted fw-normal small">Admin</span>
                        </h5>
                        <small class="text-muted">Hak akses terpisah</small>
                    </div>
                    <div class="stat-icon-box bg-primary-subtle text-primary">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Akun Status Aktif</p>
                        <h4 class="fw-bold mb-0 text-success">{{ $stats['active_count'] }} Akun</h4>
                        <small class="text-muted">Diizinkan masuk (Login)</small>
                    </div>
                    <div class="stat-icon-box bg-success-subtle text-success">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kura-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted small fw-medium mb-1">Akun Nonaktif</p>
                        <h4 class="fw-bold mb-0 text-secondary">{{ $stats['inactive_count'] }} Akun</h4>
                        <small class="text-muted">Akses login dibekukan</small>
                    </div>
                    <div class="stat-icon-box bg-secondary-subtle text-secondary">
                        <i class="bi bi-person-slash"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Error Validasi (Misal jika gagal reset password dari modal) -->
    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm small mb-4" role="alert">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon periksa kembali input Anda:
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 2. Header Modul, Tombol Tambah Pengguna, Pencarian, & Filter -->
    <div class="kura-card p-4 mb-4">
        <div class="row align-items-center g-3 mb-3">
            <div class="col-md-7">
                <h4 class="fw-bold mb-1 text-dark">Manajemen Pengguna</h4>
                <p class="text-muted small mb-0">
                    Kelola akun akses internal untuk Owner dan staf Admin Operasional. Akun yang dinonaktifkan otomatis ditolak saat login tanpa menghapus riwayat transaksinya.
                </p>
            </div>
            <div class="col-md-5 text-md-end">
                <a href="{{ route('users.create') }}" class="btn btn-purple px-4 py-2 rounded-3">
                    <i class="bi bi-person-plus-fill me-1"></i> + Tambah Pengguna (Admin)
                </a>
            </div>
        </div>

        <hr class="my-3 text-secondary opacity-25">

        <form action="{{ route('users.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           class="form-control border-start-0"
                           placeholder="Cari berdasarkan nama lengkap, email, atau nomor telepon...">
                </div>
            </div>

            <div class="col-sm-6 col-md-3">
                <select name="role" class="form-select">
                    <option value="">Semua Role (Owner &amp; Admin)</option>
                    <option value="owner" {{ $roleFilter === 'owner' ? 'selected' : '' }}>Role: Owner (Pemilik Usaha)</option>
                    <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Role: Admin Operasional</option>
                </select>
            </div>

            <div class="col-sm-6 col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="1" {{ $statusFilter === '1' ? 'selected' : '' }}>Status: Aktif</option>
                    <option value="0" {{ $statusFilter === '0' ? 'selected' : '' }}>Status: Nonaktif</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-outline-purple w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                @if ($search !== '' || $roleFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('users.index') }}" class="btn btn-light border text-muted" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- 3. Tabel Daftar Pengguna -->
    <div class="kura-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-kura mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;" class="text-center">No</th>
                        <th>Nama Pengguna</th>
                        <th>Email &amp; Kontak</th>
                        <th class="text-center">Role</th>
                        <th class="text-center">Status Akun</th>
                        <th>Aktivitas Tercatat</th>
                        <th>Tanggal Dibuat</th>
                        <th style="width: 265px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $index => $item)
                        @php
                            $isSelf = $item->id === $currentUserId;
                        @endphp
                        <tr class="{{ !$item->is_active ? 'table-light text-muted' : '' }}">
                            <td class="text-center fw-semibold text-muted">
                                {{ $users->firstItem() + $index }}
                            </td>

                            <!-- Nama Pengguna -->
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle {{ $item->isOwner() ? 'bg-purple text-white' : 'bg-secondary-subtle text-dark' }} d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                         style="width: 36px; height: 36px; font-size: 0.85rem;">
                                        {{ strtoupper(substr($item->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold {{ $item->is_active ? 'text-dark' : 'text-muted' }}">
                                            {{ $item->name }}
                                            @if ($isSelf)
                                                <span class="badge bg-purple-soft ms-1" style="font-size: 0.68rem;">Anda (Sedang Login)</span>
                                            @endif
                                        </div>
                                        <small class="text-muted">ID: #USR-{{ str_pad((string) $item->id, 3, '0', STR_PAD_LEFT) }}</small>
                                    </div>
                                </div>
                            </td>

                            <!-- Email & Telepon -->
                            <td>
                                <div class="fw-medium text-dark">{{ $item->email }}</div>
                                @if ($item->phone)
                                    <small class="text-muted"><i class="bi bi-telephone me-1"></i>{{ $item->phone }}</small>
                                @else
                                    <small class="text-muted fst-italic">No. telepon belum diisi</small>
                                @endif
                            </td>

                            <!-- Badge Role Owner / Admin -->
                            <td class="text-center">
                                @if ($item->isOwner())
                                    <span class="badge bg-purple-soft px-3 py-1 rounded-pill">
                                        <i class="bi bi-shield-check me-1"></i> Owner
                                    </span>
                                @else
                                    <span class="badge bg-info-subtle text-info-emphasis px-3 py-1 rounded-pill">
                                        <i class="bi bi-person-workspace me-1"></i> Admin
                                    </span>
                                @endif
                            </td>

                            <!-- Badge Status Aktif / Nonaktif -->
                            <td class="text-center">
                                @if ($item->is_active)
                                    <span class="badge bg-success-subtle text-success px-3 py-1 rounded-pill">
                                        <i class="bi bi-check-circle-fill me-1"></i> Aktif
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger px-3 py-1 rounded-pill">
                                        <i class="bi bi-slash-circle me-1"></i> Nonaktif
                                    </span>
                                @endif
                            </td>

                            <!-- Ringkasan Aktivitas -->
                            <td class="small">
                                <div><strong class="text-dark">{{ $item->transaksi_count }}</strong> Nota Transaksi</div>
                                <div class="text-muted">{{ $item->pembayaran_count }} Pembayaran • {{ $item->riwayat_status_pesanan_count }} Log Status</div>
                            </td>

                            <!-- Tanggal Akun Dibuat -->
                            <td class="small text-muted">
                                <div>{{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}</div>
                                <small>{{ $item->created_at ? $item->created_at->format('H:i') . ' WIB' : '' }}</small>
                            </td>

                            <!-- Tombol Aksi: Detail, Edit, Reset Password, & Nonaktifkan/Aktifkan -->
                            <td class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <!-- Detail -->
                                    <a href="{{ route('users.show', $item->id) }}"
                                       class="btn btn-sm btn-light border text-purple"
                                       title="Detail &amp; Riwayat Aktivitas Pengguna">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>

                                    <!-- Edit -->
                                    <a href="{{ route('users.edit', $item->id) }}"
                                       class="btn btn-sm btn-light border text-primary"
                                       title="Edit Data &amp; Role Pengguna">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>

                                    <!-- Reset Password via Modal Khusus -->
                                    <button type="button"
                                            class="btn btn-sm btn-light border text-dark"
                                            data-bs-toggle="modal"
                                            data-bs-target="#resetPasswordModal"
                                            data-action="{{ route('users.reset-password', $item->id) }}"
                                            data-nama="{{ $item->name }}"
                                            data-email="{{ $item->email }}"
                                            title="Atur Ulang Password">
                                        <i class="bi bi-key-fill"></i>
                                    </button>

                                    <!-- Nonaktifkan / Aktifkan Akun -->
                                    @if ($isSelf)
                                        <button type="button"
                                                class="btn btn-sm btn-light border text-muted"
                                                disabled
                                                title="Akun yang sedang Anda gunakan tidak dapat dinonaktifkan">
                                            <i class="bi bi-lock-fill"></i>
                                        </button>
                                    @else
                                        <button type="button"
                                                class="btn btn-sm btn-light border {{ $item->is_active ? 'text-danger' : 'text-success' }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#toggleUserStatusModal"
                                                data-action="{{ route('users.toggle-status', $item->id) }}"
                                                data-nama="{{ $item->name }}"
                                                data-email="{{ $item->email }}"
                                                data-role="{{ strtoupper($item->role) }}"
                                                data-active="{{ $item->is_active ? '1' : '0' }}"
                                                title="{{ $item->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Kembali Akun' }}">
                                            <i class="bi {{ $item->is_active ? 'bi-person-slash' : 'bi-person-check-fill' }}"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="stat-icon-box bg-purple-soft mx-auto mb-3" style="width: 56px; height: 56px;">
                                    <i class="bi bi-people fs-4"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Data Pengguna Tidak Ditemukan</h6>
                                <p class="text-muted small mb-3">
                                    Tidak ada akun pengguna yang sesuai dengan kata kunci pencarian atau filter yang dipilih.
                                </p>
                                <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-purple">
                                    Tampilkan Semua Pengguna
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-3 border-top bg-light bg-opacity-50 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $users->firstItem() }}</strong> sampai <strong>{{ $users->lastItem() }}</strong> dari total <strong>{{ $users->total() }}</strong> pengguna
                </div>
                <div>
                    {{ $users->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Khusus Reset Password Pengguna -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 16px;">
                <form id="resetPasswordForm" method="POST" action="">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-bottom-0 pb-0">
                        <div class="d-flex align-items-center gap-2 text-purple">
                            <i class="bi bi-key-fill fs-4"></i>
                            <h5 class="modal-title fw-bold" id="resetPasswordModalLabel">Atur Ulang Kata Sandi</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body py-3">
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="fw-bold text-dark" id="resetModalNama">-</div>
                            <div class="small text-muted" id="resetModalEmail">-</div>
                        </div>

                        <div class="mb-3">
                            <label for="modalNewPassword" class="form-label small fw-semibold text-secondary">
                                Kata Sandi Baru <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="password"
                                       name="password"
                                       id="modalNewPassword"
                                       class="form-control"
                                       placeholder="Minimal 8 karakter (huruf &amp; angka)"
                                       minlength="8"
                                       required>
                                <button type="button" class="btn btn-light border" data-toggle-password="#modalNewPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="modalConfirmPassword" class="form-label small fw-semibold text-secondary">
                                Konfirmasi Kata Sandi Baru <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="password"
                                       name="password_confirmation"
                                       id="modalConfirmPassword"
                                       class="form-control"
                                       placeholder="Ulangi kata sandi baru"
                                       minlength="8"
                                       required>
                                <button type="button" class="btn btn-light border" data-toggle-password="#modalConfirmPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <small class="text-muted d-block">
                            <i class="bi bi-shield-lock me-1"></i> Kata sandi akan langsung di-hash secara aman menggunakan bcrypt Laravel.
                        </small>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-purple px-4">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Kata Sandi Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Nonaktifkan / Aktifkan Akun Pengguna -->
    <div class="modal fade" id="toggleUserStatusModal" tabindex="-1" aria-labelledby="toggleUserStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 16px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <div class="d-flex align-items-center gap-2 text-purple">
                        <i class="bi bi-shield-exclamation fs-4"></i>
                        <h5 class="modal-title fw-bold" id="toggleUserStatusModalLabel">Konfirmasi Status Akun</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-3">
                    <p class="text-secondary mb-2" id="toggleUserModalDesc">
                        Apakah Anda yakin ingin mengubah status akun pengguna berikut?
                    </p>
                    <div class="p-3 rounded-3 bg-light border mb-2">
                        <div class="fw-bold text-dark" id="toggleUserModalNama">-</div>
                        <div class="small text-muted" id="toggleUserModalEmail">-</div>
                    </div>
                    <small class="text-muted d-block" id="toggleUserModalHint">
                        Akun yang dinonaktifkan tidak dapat login ke sistem, namun seluruh data transaksi dan riwayat aktivitasnya tetap dipertahankan.
                    </small>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <form id="toggleUserStatusForm" method="POST" action="">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-danger px-4" id="toggleUserModalSubmitBtn">
                            Ya, Ubah Status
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
            // 1. Modal Reset Password
            const resetModal = document.getElementById('resetPasswordModal');
            if (resetModal) {
                resetModal.addEventListener('show.bs.modal', function (event) {
                    const btn = event.relatedTarget;
                    if (!btn) return;

                    document.getElementById('resetPasswordForm').setAttribute('action', btn.getAttribute('data-action'));
                    document.getElementById('resetModalNama').textContent = btn.getAttribute('data-nama');
                    document.getElementById('resetModalEmail').textContent = btn.getAttribute('data-email');
                    document.getElementById('modalNewPassword').value = '';
                    document.getElementById('modalConfirmPassword').value = '';
                });
            }

            // 2. Modal Toggle Status Aktif / Nonaktifkan
            const toggleModal = document.getElementById('toggleUserStatusModal');
            if (toggleModal) {
                toggleModal.addEventListener('show.bs.modal', function (event) {
                    const btn = event.relatedTarget;
                    if (!btn) return;

                    const isActive = btn.getAttribute('data-active') === '1';
                    document.getElementById('toggleUserStatusForm').setAttribute('action', btn.getAttribute('data-action'));
                    document.getElementById('toggleUserModalNama').textContent = btn.getAttribute('data-nama') + ' (' + btn.getAttribute('data-role') + ')';
                    document.getElementById('toggleUserModalEmail').textContent = btn.getAttribute('data-email');

                    const descEl = document.getElementById('toggleUserModalDesc');
                    const submitBtn = document.getElementById('toggleUserModalSubmitBtn');

                    if (isActive) {
                        descEl.textContent = 'Apakah Anda yakin ingin MENONAKTIFKAN akun pengguna ini? Pengguna ini tidak akan bisa login kembali sampai diaktifkan oleh Owner.';
                        submitBtn.textContent = 'Ya, Nonaktifkan Akun';
                        submitBtn.className = 'btn btn-danger px-4';
                    } else {
                        descEl.textContent = 'Apakah Anda yakin ingin MENGAKTIFKAN KEMBALI akun pengguna ini agar dapat login ke sistem?';
                        submitBtn.textContent = 'Ya, Aktifkan Akun';
                        submitBtn.className = 'btn btn-success px-4';
                    }
                });
            }
        });
    </script>
@endpush
