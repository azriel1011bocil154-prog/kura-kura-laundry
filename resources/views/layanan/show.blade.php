@extends('layouts.app')

@section('content')
<div class="card kkl-card border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold">Detail Layanan</h6>
        <div class="d-flex gap-2">
            <a href="{{ route('layanan.edit', $layanan->id_layanan) }}" class="btn btn-sm btn-purple"><i class="bi bi-pencil-square me-1"></i>Edit</a>
            <a href="{{ route('layanan.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="text-muted small">Nama Layanan</div>
                <div class="fw-bold fs-5">{{ $layanan->nama_layanan }}</div>
                <span class="badge bg-purple-soft text-purple">{{ $layanan->kategori_harga }}</span>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Harga & Satuan</div>
                <div class="fw-bold fs-5 text-purple">{{ $layanan->harga_formatted }} / {{ $layanan->satuan }}</div>
                <div class="small text-muted">{{ $layanan->jenis_layanan }} ({{ $layanan->allowsDecimalQuantity() ? 'Bisa Desimal' : 'Wajib Bulat' }})</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Durasi Estimasi Otomatis</div>
                <div class="fw-bold fs-6"><i class="bi bi-clock-history me-1 text-purple"></i>{{ $layanan->estimasi_label }} ({{ $layanan->estimasi_jam }} Jam)</div>
                <span class="badge {{ $layanan->status_aktif ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                    {{ $layanan->status_aktif ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
        </div>
    </div>
</div>
@endsection
