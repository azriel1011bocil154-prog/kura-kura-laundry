@extends('layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="kura-card p-4 p-md-5">
                <!-- Header Form Edit -->
                <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-purple-soft">
                            <i class="bi bi-pencil-square"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">Edit Data Pelanggan</h4>
                            <small class="text-muted">
                                Perbarui informasi untuk <strong>{{ $pelanggan->nama }}</strong> (ID #PLG-{{ str_pad((string) $pelanggan->id_pelanggan, 4, '0', STR_PAD_LEFT) }})
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Alert Ringkasan Validasi Jika Ada Error -->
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

                <!-- Form Edit Pelanggan -->
                <form action="{{ route('pelanggan.update', $pelanggan->id_pelanggan) }}" method="POST" novalidate>
                    @csrf
                    @method('PUT')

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
                                   placeholder="Masukkan nama lengkap pelanggan"
                                   value="{{ old('nama', $pelanggan->nama) }}"
                                   maxlength="100"
                                   required>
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
                                   value="{{ old('no_telepon', $pelanggan->no_telepon) }}"
                                   maxlength="20"
                                   required>
                            @error('no_telepon')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-text small text-muted">
                            Pastikan nomor WhatsApp aktif dan tidak sama dengan milik pelanggan lain.
                        </div>
                    </div>

                    <!-- Input Alamat Pelanggan -->
                    <div class="mb-4">
                        <label for="alamat" class="form-label fw-semibold small text-secondary">
                            Alamat Lengkap <span class="text-muted fw-normal">(Opsional / Boleh Kosong)</span>
                        </label>
                        <textarea name="alamat"
                                  id="alamat"
                                  rows="3"
                                  class="form-control @error('alamat') is-invalid @enderror"
                                  placeholder="Masukkan alamat lengkap pelanggan (boleh dikosongkan)">{{ old('alamat', $pelanggan->alamat) }}</textarea>
                        @error('alamat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tombol Aksi: Kembali & Simpan Perubahan -->
                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('pelanggan.index') }}" class="btn btn-light border px-4">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-purple px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
