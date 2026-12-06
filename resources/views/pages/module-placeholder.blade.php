@extends('layouts.app')

@section('content')
    <div class="kura-card p-4 p-md-5 text-center mx-auto" style="max-width: 720px;">
        <div class="stat-icon-box bg-purple-soft mx-auto mb-3" style="width: 64px; height: 64px; font-size: 1.8rem;">
            <i class="bi {{ $moduleIcon ?? 'bi-layers-fill' }}"></i>
        </div>

        <span class="badge bg-purple-soft mb-2 px-3 py-1 rounded-pill">
            Akses Modul: {{ $moduleScope ?? 'Internal' }}
        </span>

        <h3 class="fw-bold text-dark mb-2">{{ $pageTitle }}</h3>
        <p class="text-muted mb-4">{{ $pageSubtitle }}</p>

        <div class="bg-light rounded-4 p-4 text-start border mb-4">
            <div class="fw-bold small text-uppercase text-secondary mb-2">
                <i class="bi bi-list-check text-purple me-1"></i> Rencana Fitur pada Tahap Pengembangan Berikutnya:
            </div>
            <ul class="mb-0 small text-secondary d-flex flex-column gap-2 ps-3">
                @foreach ($plannedFeatures as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
        </div>

        <div class="d-flex justify-content-center gap-2">
            <a href="{{ auth()->user()->isOwner() ? route('owner.dashboard') : route('admin.dashboard') }}"
               class="btn btn-purple px-4">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
@endsection
