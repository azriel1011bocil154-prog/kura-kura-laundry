@extends('layouts.app')

@section('content')
<div class="card kkl-card border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Edit Layanan — {{ $layanan->nama_layanan }} ({{ $layanan->kategori_harga }})</h6>
        <a href="{{ route('layanan.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
    <div class="card-body">
        <form action="{{ route('layanan.update', $layanan->id_layanan) }}" method="POST">
            @csrf
            @method('PUT')
            
@php
    $isEdit = isset($layanan);
    $selectedJenis = old('jenis_layanan', $isEdit ? $layanan->jenis_layanan : 'Kiloan');
    $selectedSatuan = old('satuan', $isEdit ? $layanan->satuan : 'Kg');
    $selectedEstimasi = (int) old('estimasi_jam', $isEdit ? ($layanan->estimasi_jam ?? 48) : 48);
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label fw-semibold">Nama Layanan <span class="text-danger">*</span></label>
        <input type="text" name="nama_layanan" value="{{ old('nama_layanan', $isEdit ? $layanan->nama_layanan : '') }}" class="form-control @error('nama_layanan') is-invalid @enderror" placeholder="Contoh: Cuci Setrika / Bed Cover" required>
        @error('nama_layanan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Paket / Kategori Harga <span class="text-danger">*</span></label>
        <input type="text" name="kategori_harga" list="kategoriList" value="{{ old('kategori_harga', $isEdit ? $layanan->kategori_harga : '') }}" class="form-control @error('kategori_harga') is-invalid @enderror" placeholder="Contoh: Reguler (2 Hari), Express 24 Jam, Kilat 12 Jam" required>
        <datalist id="kategoriList">
            @foreach($kategoriSuggestions as $kat)
                <option value="{{ $kat }}">
            @endforeach
        </datalist>
        @error('kategori_harga')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold">Jenis Layanan <span class="text-danger">*</span></label>
        <select name="jenis_layanan" id="jenis_layanan" class="form-select @error('jenis_layanan') is-invalid @enderror" required>
            <option value="Kiloan" @selected($selectedJenis === 'Kiloan')>Kiloan</option>
            <option value="Satuan" @selected($selectedJenis === 'Satuan')>Satuan</option>
        </select>
        @error('jenis_layanan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold">Satuan Hitung <span class="text-danger">*</span></label>
        <select name="satuan" id="satuan" class="form-select @error('satuan') is-invalid @enderror" required>
            <option value="Kg" @selected($selectedSatuan === 'Kg')>Kg (Bisa Desimal)</option>
            <option value="Pcs" @selected($selectedSatuan === 'Pcs')>Pcs (Wajib Bulat)</option>
            <option value="Set" @selected($selectedSatuan === 'Set')>Set (Wajib Bulat)</option>
        </select>
        @error('satuan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold">Durasi Estimasi Otomatis <span class="text-danger">*</span></label>
        <select name="estimasi_jam" class="form-select @error('estimasi_jam') is-invalid @enderror" required>
            <option value="12" @selected($selectedEstimasi === 12)>Kilat 12 Jam (12 Jam)</option>
            <option value="24" @selected($selectedEstimasi === 24)>Express 24 Jam (1 Hari)</option>
            <option value="48" @selected($selectedEstimasi === 48)>Reguler 2 Hari (48 Jam)</option>
            <option value="72" @selected($selectedEstimasi === 72)>Reguler 3 Hari (72 Jam)</option>
        </select>
        @error('estimasi_jam')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label class="form-label fw-semibold">Harga per Satuan (Rp) <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input type="number" name="harga" min="100" step="any" value="{{ old('harga', $isEdit ? (int) $layanan->harga : '') }}" class="form-control @error('harga') is-invalid @enderror" required>
        </div>
        @error('harga')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="max_menerima" class="form-label fw-semibold">Kapasitas Maksimal Diterima <span class="text-muted fw-normal">(Opsional)</span></label>
        <input type="number" min="1" max="1000000" step="1" name="max_menerima" id="max_menerima" value="{{ old('max_menerima', $isEdit ? $layanan->max_menerima : '') }}" class="form-control @error('max_menerima') is-invalid @enderror" placeholder="Kosongkan jika tanpa batas">
        @error('max_menerima')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Batas kuantitas total layanan yang masih memiliki tagihan. Kg dihitung dalam Kg, Pcs/Set dalam unit.</div>
    </div>

    <div class="col-md-8">
        <label class="form-label fw-semibold d-block">Tahapan Pengerjaan <span class="text-danger">*</span></label>
        <div class="d-flex gap-4 pt-1">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="perlu_cuci" id="perlu_cuci" value="1" @checked(old('perlu_cuci', $isEdit ? $layanan->perlu_cuci : true))>
                <label class="form-check-label" for="perlu_cuci">Melewati Tahap Cuci & Kering</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="perlu_setrika" id="perlu_setrika" value="1" @checked(old('perlu_setrika', $isEdit ? $layanan->perlu_setrika : true))>
                <label class="form-check-label" for="perlu_setrika">Melewati Tahap Setrika</label>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <label class="form-label fw-semibold d-block">Status Layanan</label>
        <div class="form-check form-switch pt-1">
            <input class="form-check-input" type="checkbox" name="status_aktif" id="status_aktif" value="1" @checked(old('status_aktif', $isEdit ? $layanan->status_aktif : true))>
            <label class="form-check-label" for="status_aktif">Aktif di Form Transaksi</label>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold d-block">Bahan yang Digunakan Layanan Ini</label>
        @if(isset($bahanList) && $bahanList->isNotEmpty())
            @php
                $selectedBahanIds = old('bahan_ids', $layanan->relationLoaded('bahan') ? $layanan->bahan->pluck('id_bahan')->all() : []);
            @endphp
            <div class="row g-2">
                @foreach($bahanList as $bahan)
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="d-flex align-items-start gap-2 p-2 rounded border bg-light-subtle h-100" style="cursor: pointer;">
                            <input class="form-check-input mt-1" type="checkbox" name="bahan_ids[]" value="{{ $bahan->id_bahan }}" @checked(in_array($bahan->id_bahan, $selectedBahanIds))>
                            <div>
                                <div class="fw-semibold small text-dark">{{ $bahan->nama_bahan }} <span class="badge bg-secondary-subtle text-secondary">{{ $bahan->kategori }}</span></div>
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $bahan->jumlah_tutup_formatted }} ({{ number_format($bahan->volume_per_siklus_ml, 0, ',', '.') }} ml/siklus)</div>
                            </div>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="form-text mt-1">Centang bahan yang stoknya dipotong otomatis untuk layanan ini. Untuk layanan Setrika Saja, kosongkan jika tidak memakai deterjen/pewangi.</div>
        @else
            <div class="text-muted small">Belum ada data bahan di Manajemen Stok.</div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const jenisSelect = document.getElementById('jenis_layanan');
    const satuanSelect = document.getElementById('satuan');
    if (jenisSelect && satuanSelect) {
        jenisSelect.addEventListener('change', function () {
            if (this.value === 'Kiloan') {
                satuanSelect.value = 'Kg';
            } else if (satuanSelect.value === 'Kg') {
                satuanSelect.value = 'Pcs';
            }
        });
    }
});
</script>
@endpush

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('layanan.index') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-purple"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
