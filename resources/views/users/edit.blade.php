@extends('layouts.app')

@section('content')
    @php
        $isSelf = $targetUser->id === auth()->id();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="{{ route('users.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Manajemen Pengguna
        </a>
        <a href="{{ route('users.show', $targetUser->id) }}" class="btn btn-outline-purple">
            <i class="bi bi-eye me-1"></i> Lihat Detail &amp; Riwayat Aktivitas
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm small mb-4" role="alert">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Gagal menyimpan perubahan:
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <!-- Kolom Kiri: Form Edit Profil, Role, & Status Akun (Tanpa Wajib Ganti Password) -->
        <div class="col-lg-7">
            <div class="kura-card p-4 p-md-5 h-100">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div class="stat-icon-box bg-purple-soft">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark">Edit Profil &amp; Hak Akses Pengguna</h4>
                        <small class="text-muted">Perubahan nama, email, role, atau status tidak mengharuskan penggantian kata sandi</small>
                    </div>
                </div>

                <form action="{{ route('users.update', $targetUser->id) }}" method="POST" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label for="name" class="form-label small fw-semibold text-secondary">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="name"
                                   id="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $targetUser->name) }}"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-7">
                            <label for="email" class="form-label small fw-semibold text-secondary">
                                Alamat Email <span class="text-danger">*</span>
                            </label>
                            <input type="email"
                                   name="email"
                                   id="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $targetUser->email) }}"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="phone" class="form-label small fw-semibold text-secondary">
                                Nomor WhatsApp <span class="text-muted fw-normal">(Opsional)</span>
                            </label>
                            <input type="text"
                                   name="phone"
                                   id="phone"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone', $targetUser->phone) }}"
                                   placeholder="0812xxxxxxxx">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Pengaturan Role -->
                        <div class="col-md-6">
                            <label for="role" class="form-label small fw-semibold text-secondary">
                                Role Pengguna <span class="text-danger">*</span>
                            </label>
                            @if ($isSelf)
                                <input type="hidden" name="role" value="owner">
                                <input type="text" class="form-control bg-light fw-semibold text-purple" value="Owner (Akun Anda Sendiri)" readonly>
                                <div class="form-text small text-muted">Role akun Owner yang sedang digunakan tidak dapat diturunkan.</div>
                            @else
                                <select name="role" id="role" class="form-select @error('role') is-invalid @enderror">
                                    <option value="admin" {{ old('role', $targetUser->role) === 'admin' ? 'selected' : '' }}>
                                        Admin Operasional
                                    </option>
                                    <option value="owner" {{ old('role', $targetUser->role) === 'owner' ? 'selected' : '' }}>
                                        Owner (Pemilik Usaha)
                                    </option>
                                </select>
                            @endif
                        </div>

                        <!-- Pengaturan Status Akun -->
                        <div class="col-md-6">
                            <label for="is_active" class="form-label small fw-semibold text-secondary">
                                Status Akun <span class="text-danger">*</span>
                            </label>
                            @if ($isSelf)
                                <input type="hidden" name="is_active" value="1">
                                <input type="text" class="form-control bg-light fw-semibold text-success" value="Aktif (Sedang Digunakan)" readonly>
                                <div class="form-text small text-muted">Anda tidak dapat menonaktifkan akun yang sedang login.</div>
                            @else
                                <select name="is_active" id="is_active" class="form-select @error('is_active') is-invalid @enderror">
                                    <option value="1" {{ (string) old('is_active', $targetUser->is_active ? '1' : '0') === '1' ? 'selected' : '' }}>
                                        Aktif (Diizinkan Login)
                                    </option>
                                    <option value="0" {{ (string) old('is_active', $targetUser->is_active ? '1' : '0') === '0' ? 'selected' : '' }}>
                                        Nonaktif (Akses Login Diblokir)
                                    </option>
                                </select>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                        <a href="{{ route('users.index') }}" class="btn btn-light border px-4">Batal</a>
                        <button type="submit" class="btn btn-purple px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Kolom Kanan: Form Khusus Pengaturan Ulang (Reset) Password -->
        <div class="col-lg-5">
            <div class="kura-card p-4 p-md-5 h-100">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <div class="stat-icon-box bg-warning-subtle text-warning">
                        <i class="bi bi-key-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">Form Khusus Reset Password</h5>
                        <small class="text-muted">Gunakan form ini hanya jika ingin mengganti kata sandi {{ $targetUser->name }}</small>
                    </div>
                </div>

                <form action="{{ route('users.reset-password', $targetUser->id) }}" method="POST" novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label for="editNewPassword" class="form-label small fw-semibold text-secondary">
                            Kata Sandi Baru <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="password"
                                   name="password"
                                   id="editNewPassword"
                                   class="form-control"
                                   placeholder="Minimal 8 karakter (huruf &amp; angka)"
                                   minlength="8"
                                   required>
                            <button type="button" class="btn btn-light border" data-toggle-password="#editNewPassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="editConfirmPassword" class="form-label small fw-semibold text-secondary">
                            Konfirmasi Kata Sandi Baru <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="password"
                                   name="password_confirmation"
                                   id="editConfirmPassword"
                                   class="form-control"
                                   placeholder="Ulangi kata sandi baru"
                                   minlength="8"
                                   required>
                            <button type="button" class="btn btn-light border" data-toggle-password="#editConfirmPassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border small text-secondary mb-4">
                        <i class="bi bi-info-circle text-purple me-1"></i>
                        Kata sandi lama tidak pernah ditampilkan demi keamanan. Kata sandi baru akan langsung dienkripsi menggunakan <code>Hash::make()</code>.
                    </div>

                    <button type="submit" class="btn btn-outline-purple w-100 py-2">
                        <i class="bi bi-shield-check me-1"></i> Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
