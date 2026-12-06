@extends('layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="kura-card p-4 p-md-5">
                <!-- Header Form -->
                <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-purple-soft">
                            <i class="bi bi-person-plus-fill"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">Formulir Tambah Pelanggan</h4>
                            <small class="text-muted">Lengkapi data pelanggan untuk mempermudah pencatatan nota & notifikasi WhatsApp</small>
                        </div>
                    </div>
                </div>

                <!-- Alert Ringkasan Validasi Jika Ada Error -->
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

                <!-- Form Tambah Pelanggan -->
                <form action="{{ route('pelanggan.store') }}" method="POST" novalidate>
                    @csrf

                    <!-- Input Nama Pelanggan -->
                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold small text-secondary">
                            Nama Lengkap Pelanggan <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-person"></i>
                            </span>
                            <input type="text"
                                   name="nama"
                                   id="nama"
                                   class="form-control @error('nama') is-invalid @enderror"
                                   placeholder="Contoh: Ibu Rina Kartika"
                                   value="{{ old('nama') }}"
                                   maxlength="100"
                                   required
                                   autofocus>
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Input Nomor Telepon / WhatsApp -->
                    <div class="mb-3">
                        <label for="no_telepon" class="form-label fw-semibold small text-secondary">
                            Nomor Telepon / WhatsApp <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-success">
                                <i class="bi bi-whatsapp"></i>
                            </span>
                            <input type="text"
                                   name="no_telepon"
                                   id="no_telepon"
                                   class="form-control @error('no_telepon') is-invalid @enderror"
                                   placeholder="Contoh: 081234567890"
                                   value="{{ old('no_telepon') }}"
                                   maxlength="20"
                                   required>
                            @error('no_telepon')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text small text-muted">
                            Gunakan nomor WhatsApp aktif (diawali <code>08</code> atau <code>628</code>, 10–15 digit, dan belum terdaftar sebelumnya).
                        </div>
                    </div>

                    <!-- Input Alamat Pelanggan (Opsional) -->
                    <div class="mb-4">
                        <label for="alamat" class="form-label fw-semibold small text-secondary">
                            Alamat Lengkap <span class="text-muted fw-normal">(Opsional / Boleh Kosong)</span>
                        </label>
                        <textarea name="alamat"
                                  id="alamat"
                                  rows="3"
                                  class="form-control @error('alamat') is-invalid @enderror"
                                  placeholder="Contoh: Jl. Melati No. 14, RT 02/RW 05 (Sebelah Minimarket)">{{ old('alamat') }}</textarea>
                        @error('alamat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tombol Aksi: Kembali & Simpan -->
                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('pelanggan.index') }}" class="btn btn-light border px-4">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-purple px-4">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Pelanggan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
