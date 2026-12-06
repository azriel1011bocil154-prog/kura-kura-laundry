@extends('layouts.app')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="kura-card p-4 p-md-5">
                <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon-box bg-purple-soft">
                            <i class="bi bi-cart-plus-fill"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0 text-dark">Formulir Pencatatan Pembelian Bahan</h4>
                            <small class="text-muted">Stok bahan (ml) akan bertambah otomatis sebesar Jumlah Kemasan × Volume Kemasan</small>
                        </div>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm small mb-4">
                        <div class="fw-bold mb-1">Mohon periksa kembali input pembelian Anda:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('pembelian-bahan.store') }}" method="POST" novalidate>
                    @csrf

                    <div class="row g-3">
                        <!-- Pilih Bahan -->
                        <div class="col-md-12">
                            <label for="id_bahan" class="form-label small fw-semibold text-secondary">
                                Pilih Bahan yang Dibeli <span class="text-danger">*</span>
                            </label>
                            <select name="id_bahan"
                                    id="id_bahan"
                                    class="form-select @error('id_bahan') is-invalid @enderror"
                                    required>
                                <option value="" data-volume="0" data-stok="0">-- Pilih Bahan Operasional --</option>
                                @foreach ($daftarBahan as $b)
                                    <option value="{{ $b->id_bahan }}"
                                            data-volume="{{ (float) $b->volume_kemasan_ml }}"
                                            data-stok="{{ (float) $b->stok_ml }}"
                                            {{ (string) old('id_bahan', $selectedBahanId) === (string) $b->id_bahan ? 'selected' : '' }}>
                                        {{ $b->nama_bahan }} — Volume Kemasan: {{ $b->volume_kemasan_ml_formatted }} (Stok saat ini: {{ $b->stok_ml_formatted }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Jumlah Kemasan yang Dibeli -->
                        <div class="col-md-6">
                            <label for="jumlah_kemasan" class="form-label small fw-semibold text-secondary">
                                Jumlah Kemasan yang Dibeli <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number"
                                       name="jumlah_kemasan"
                                       id="jumlah_kemasan"
                                       min="1"
                                       step="1"
                                       class="form-control @error('jumlah_kemasan') is-invalid @enderror"
                                       value="{{ old('jumlah_kemasan', 1) }}"
                                       required>
                                <span class="input-group-text bg-light small">Kemasan</span>
                            </div>
                        </div>

                        <!-- Harga Beli per Kemasan -->
                        <div class="col-md-6">
                            <label for="harga_per_kemasan" class="form-label small fw-semibold text-secondary">
                                Harga per Kemasan (Rp) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-secondary">Rp</span>
                                <input type="number"
                                       name="harga_per_kemasan"
                                       id="harga_per_kemasan"
                                       min="100"
                                       step="any"
                                       class="form-control @error('harga_per_kemasan') is-invalid @enderror"
                                       placeholder="Contoh: 65000"
                                       value="{{ old('harga_per_kemasan') }}"
                                       required>
                            </div>
                        </div>

                        <!-- Tanggal & Waktu Pembelian -->
                        <div class="col-md-6">
                            <label for="tanggal_pembelian" class="form-label small fw-semibold text-secondary">
                                Tanggal & Waktu Pembelian <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local"
                                   name="tanggal_pembelian"
                                   id="tanggal_pembelian"
                                   class="form-control @error('tanggal_pembelian') is-invalid @enderror"
                                   value="{{ old('tanggal_pembelian', now()->format('Y-m-d\TH:i')) }}"
                                   required>
                        </div>

                        <!-- Catatan Pembelian -->
                        <div class="col-md-6">
                            <label for="catatan" class="form-label small fw-semibold text-secondary">
                                Catatan Toko / Keterangan <span class="text-muted fw-normal">(Opsional)</span>
                            </label>
                            <input type="text"
                                   name="catatan"
                                   id="catatan"
                                   class="form-control"
                                   placeholder="Contoh: Beli di Toko Grosir Berkah"
                                   value="{{ old('catatan') }}">
                        </div>

                        <!-- Kotak Preview Perhitungan Otomatis Volume Masuk & Total Pembelian -->
                        <div class="col-12 mt-4">
                            <div class="p-4 rounded-4 bg-purple-soft border border-purple border-opacity-25">
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-6">
                                        <div class="small text-muted">Tambahan Volume Stok Masuk:</div>
                                        <h4 class="fw-bold text-success mb-0" id="previewVolumeMasuk">+0 ml</h4>
                                        <small class="text-muted" id="previewStokAkhir">Total stok setelah beli: 0 ml</small>
                                    </div>
                                    <div class="col-sm-6 text-sm-end">
                                        <div class="small text-muted">Total Nominal Pembelian:</div>
                                        <h3 class="fw-bold text-purple mb-0" id="previewTotalHarga">Rp 0</h3>
                                        <small class="text-muted">Dicatat oleh: {{ auth()->user()->name }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                        <a href="{{ route('pembelian-bahan.index') }}" class="btn btn-light border px-4">Batal</a>
                        <button type="submit" class="btn btn-purple px-5 py-2">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Pembelian & Tambah Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectBahan = document.getElementById('id_bahan');
            const inputKemasan = document.getElementById('jumlah_kemasan');
            const inputHarga = document.getElementById('harga_per_kemasan');
            const previewVolume = document.getElementById('previewVolumeMasuk');
            const previewStokAkhir = document.getElementById('previewStokAkhir');
            const previewTotalHarga = document.getElementById('previewTotalHarga');

            function hitungPembelian() {
                if (!selectBahan) return;
                const opt = selectBahan.options[selectBahan.selectedIndex];
                const volumeKemasan = opt ? parseFloat(opt.getAttribute('data-volume') || '0') : 0;
                const stokAwal = opt ? parseFloat(opt.getAttribute('data-stok') || '0') : 0;

                const jmlKemasan = parseInt(inputKemasan.value || '0', 10);
                const validKemasan = (!isNaN(jmlKemasan) && jmlKemasan > 0) ? jmlKemasan : 0;

                const hargaKemasan = parseFloat(String(inputHarga.value || '0').replace(/\./g, ''));
                const validHarga = (!isNaN(hargaKemasan) && hargaKemasan > 0) ? hargaKemasan : 0;

                const totalVolumeMasuk = validKemasan * volumeKemasan;
                const totalStokAkhir = stokAwal + totalVolumeMasuk;
                const totalHarga = validKemasan * validHarga;

                if (previewVolume) {
                    previewVolume.textContent = '+' + Math.round(totalVolumeMasuk).toLocaleString('id-ID') + ' ml';
                }
                if (previewStokAkhir) {
                    previewStokAkhir.textContent = 'Estimasi total stok setelah beli: ' + Math.round(totalStokAkhir).toLocaleString('id-ID') + ' ml';
                }
                if (previewTotalHarga) {
                    previewTotalHarga.textContent = 'Rp ' + Math.round(totalHarga).toLocaleString('id-ID');
                }
            }

            if (selectBahan) selectBahan.addEventListener('change', hitungPembelian);
            if (inputKemasan) inputKemasan.addEventListener('input', hitungPembelian);
            if (inputHarga) inputHarga.addEventListener('input', hitungPembelian);

            hitungPembelian();
        });
    </script>
@endpush
