@extends('layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="kura-card p-4 p-md-5">
                <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-purple-soft">
                            <i class="bi bi-gear-fill"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">Edit Pengaturan Bahan — {{ $bahan->nama_bahan }}</h4>
                            <small class="text-muted">Perubahan volume kemasan atau tutup botol tidak akan mengubah riwayat pembelian/pemakaian lama</small>
                        </div>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm small mb-4">
                        <div class="fw-bold mb-1">Gagal menyimpan perubahan:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('stok.update', $bahan->id_bahan) }}" method="POST" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold text-secondary">
                                Nama Bahan <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="nama_bahan"
                                   class="form-control @error('nama_bahan') is-invalid @enderror"
                                   value="{{ old('nama_bahan', $bahan->nama_bahan) }}"
                                   required>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-secondary">
                                Kategori Bahan <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="kategori"
                                   class="form-control @error('kategori') is-invalid @enderror"
                                   value="{{ old('kategori', $bahan->kategori) }}"
                                   required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">
                                Volume Setiap Kemasan (ml) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       name="volume_kemasan_ml"
                                       step="any"
                                       min="1"
                                       class="form-control @error('volume_kemasan_ml') is-invalid @enderror"
                                       value="{{ old('volume_kemasan_ml', (float) $bahan->volume_kemasan_ml) }}"
                                       required>
                                <span class="input-group-text bg-light small">ml</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">
                                Volume 1 Tutup Botol (ml) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       name="volume_tutup_ml"
                                       step="any"
                                       min="1"
                                       class="form-control @error('volume_tutup_ml') is-invalid @enderror"
                                       value="{{ old('volume_tutup_ml', (float) $bahan->volume_tutup_ml) }}"
                                       required>
                                <span class="input-group-text bg-light small">ml</span>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-secondary">
                                Jumlah Tutup / Siklus Cuci <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       name="jumlah_tutup_per_siklus"
                                       step="any"
                                       min="0"
                                       class="form-control @error('jumlah_tutup_per_siklus') is-invalid @enderror"
                                       value="{{ old('jumlah_tutup_per_siklus', (float) $bahan->jumlah_tutup_per_siklus) }}"
                                       required>
                                <span class="input-group-text bg-light small">tutup</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">
                                Stok Tersedia Saat Ini
                            </label>
                            <input type="text"
                                   class="form-control bg-light fw-bold text-purple"
                                   value="{{ $bahan->stok_ml_formatted }}"
                                   readonly>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-secondary">
                                Batas Minimum Stok (ml) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       name="batas_minimum_ml"
                                       step="any"
                                       min="0"
                                       class="form-control @error('batas_minimum_ml') is-invalid @enderror"
                                       value="{{ old('batas_minimum_ml', (float) $bahan->batas_minimum_ml) }}"
                                       required>
                                <span class="input-group-text bg-light small">ml</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-dark small">Gunakan Otomatis Saat Siklus Pencucian Dimulai?</div>
                                    <small class="text-muted">Owner dapat mengaktifkan/menonaktifkan pemakaian otomatis bahan ini (misalnya mengatur pemakaian Soklin Liquid).</small>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           role="switch"
                                           name="digunakan_saat_cuci"
                                           id="digunakan_saat_cuci"
                                           value="1"
                                           {{ old('digunakan_saat_cuci', $bahan->digunakan_saat_cuci) ? 'checked' : '' }}>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Keterangan</label>
                            <textarea name="keterangan" rows="2" class="form-control">{{ old('keterangan', $bahan->keterangan) }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                        <a href="{{ route('stok.index') }}" class="btn btn-light border px-4">Kembali</a>
                        <button type="submit" class="btn btn-purple px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
