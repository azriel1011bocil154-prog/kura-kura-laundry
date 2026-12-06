@extends('layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="kura-card p-4 p-md-5">
                <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-purple-soft">
                            <i class="bi bi-person-plus-fill"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">Tambah Pengguna (Akun Admin Baru)</h4>
                            <small class="text-muted">Buat akun akses operasional untuk staf kasir / Admin Kura Kura Laundry</small>
                        </div>
                    </div>
                </div>

                <!-- Informasi Kebijakan Role Default -->
                <div class="alert bg-purple-soft border-0 small mb-4">
                    <i class="bi bi-shield-lock-fill me-1"></i>
                    <strong>Kebijakan Keamanan Role:</strong> Setiap akun baru yang dibuat melalui formulir ini secara otomatis ditetapkan sebagai <strong>Admin Operasional</strong> dan berstatus <strong>Aktif</strong>.
                </div>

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

                <form action="{{ route('users.store') }}" method="POST" novalidate>
                    @csrf

                    <div class="row g-3">
                        <!-- Nama Lengkap -->
                        <div class="col-md-12">
                            <label for="name" class="form-label small fw-semibold text-secondary">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                <input type="text"
                                       name="name"
                                       id="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       placeholder="Contoh: Dinda Permata"
                                       value="{{ old('name') }}"
                                       required
                                       autofocus>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="col-md-7">
                            <label for="email" class="form-label small fw-semibold text-secondary">
                                Alamat Email Login <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email"
                                       name="email"
                                       id="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       placeholder="contoh: dinda@kurakuralaundry.com"
                                       value="{{ old('email') }}"
                                       required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Nomor Telepon / WhatsApp (Opsional) -->
                        <div class="col-md-5">
                            <label for="phone" class="form-label small fw-semibold text-secondary">
                                Nomor WhatsApp <span class="text-muted fw-normal">(Opsional)</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-success"><i class="bi bi-whatsapp"></i></span>
                                <input type="text"
                                       name="phone"
                                       id="phone"
                                       class="form-control @error('phone') is-invalid @enderror"
                                       placeholder="0812xxxxxxxx"
                                       value="{{ old('phone') }}">
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Role (Terkunci sebagai Admin pada form pembuatan Admin biasa) -->
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold text-secondary">
                                Role Hak Akses Default
                            </label>
                            <input type="text"
                                   class="form-control bg-light text-secondary fw-semibold"
                                   value="Admin Operasional (Kasir, Pelanggan, Transaksi, Pesanan, Pembayaran, &amp; Stok)"
                                   readonly>
                        </div>

                        <!-- Password -->
                        <div class="col-md-6">
                            <label for="createPassword" class="form-label small fw-semibold text-secondary">
                                Kata Sandi (Password) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-key"></i></span>
                                <input type="password"
                                       name="password"
                                       id="createPassword"
                                       class="form-control @error('password') is-invalid @enderror"
                                       placeholder="Minimal 8 karakter (huruf &amp; angka)"
                                       minlength="8"
                                       required>
                                <button type="button" class="btn btn-light border" data-toggle-password="#createPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Konfirmasi Password -->
                        <div class="col-md-6">
                            <label for="createPasswordConfirm" class="form-label small fw-semibold text-secondary">
                                Konfirmasi Kata Sandi <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-check2-square"></i></span>
                                <input type="password"
                                       name="password_confirmation"
                                       id="createPasswordConfirm"
                                       class="form-control"
                                       placeholder="Ketik ulang kata sandi"
                                       minlength="8"
                                       required>
                                <button type="button" class="btn btn-light border" data-toggle-password="#createPasswordConfirm">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-4 mt-4 border-top">
                        <a href="{{ route('users.index') }}" class="btn btn-light border px-4">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-purple px-4">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Akun Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
