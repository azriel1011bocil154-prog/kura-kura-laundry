@php
    $user = auth()->user();

    // Ambil data notifikasi operasional nyata dari database (Stok Menipis & Pesanan Siap Diambil)
    $notifStokMenipis = collect();
    $notifSiapDiambilCount = 0;

    if (\Illuminate\Support\Facades\Schema::hasTable('bahan')) {
        $notifStokMenipis = \App\Models\Bahan::whereColumn('stok_ml', '<=', 'batas_minimum_ml')
            ->orderBy('stok_ml')
            ->take(3)
            ->get();
    }

    if (\Illuminate\Support\Facades\Schema::hasTable('transaksi')) {
        $notifSiapDiambilCount = \App\Models\Transaksi::where('status_pesanan', 'Siap Diambil')->count();
    }

    $totalNotifCount = $notifStokMenipis->count() + ($notifSiapDiambilCount > 0 ? 1 : 0);
@endphp

<header class="app-header">
    <!-- Kiri: Tombol Hamburger (Mobile) & Judul Halaman Aktif -->
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-light d-lg-none border" id="sidebarToggleBtn" aria-label="Buka Navigasi">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div>
            <h2 class="h5 fw-bold mb-0 text-dark page-title">{{ $pageTitle ?? 'Dashboard' }}</h2>
            @if (!empty($pageSubtitle))
                <p class="text-muted small mb-0 d-none d-md-block">{{ $pageSubtitle }}</p>
            @endif
        </div>
    </div>

    <!-- Kanan: Notifikasi Real-Time dari Database & Profil Pengguna -->
    <div class="d-flex align-items-center gap-3">
        <!-- Dropdown Notifikasi Operasional -->
        <div class="dropdown">
            <button class="btn btn-light border position-relative rounded-circle p-2"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    title="Notifikasi Sistem">
                <i class="bi bi-bell text-secondary"></i>
                @if ($totalNotifCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                        <span class="visually-hidden">Notifikasi baru</span>
                    </span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow border-0 p-0" style="width: 325px; border-radius: 12px; overflow: hidden;">
                <div class="bg-purple text-white px-3 py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold small">Notifikasi Operasional</span>
                    <span class="badge bg-white text-purple">{{ $totalNotifCount }} Info</span>
                </div>
                <div class="list-group list-group-flush small">
                    @foreach ($notifStokMenipis as $itemStok)
                        <a href="{{ route('stok.index') }}" class="list-group-item list-group-item-action py-2 px-3">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-exclamation-triangle-fill text-warning mt-1"></i>
                                <div>
                                    <div class="fw-semibold text-dark">Stok {{ $itemStok->nama_bahan }} {{ $itemStok->status_stok_label }}</div>
                                    <div class="text-muted">Sisa {{ $itemStok->stok_ml_formatted }} (Min: {{ $itemStok->batas_minimum_ml_formatted }})</div>
                                </div>
                            </div>
                        </a>
                    @endforeach

                    @if ($notifSiapDiambilCount > 0)
                        <a href="{{ route('pesanan.index', ['status' => 'Siap Diambil']) }}" class="list-group-item list-group-item-action py-2 px-3">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-success mt-1"></i>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $notifSiapDiambilCount }} Pesanan Siap Diambil</div>
                                    <div class="text-muted">Menunggu diambil oleh pelanggan</div>
                                </div>
                            </div>
                        </a>
                    @endif

                    @if ($totalNotifCount === 0)
                        <div class="p-3 text-center text-muted small">
                            <i class="bi bi-check2-circle text-success d-block fs-5 mb-1"></i>
                            Semua stok bahan aman dan belum ada antrean peringatan baru.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Dropdown Profil Pengguna & Logout -->
        <div class="dropdown">
            <button class="btn btn-light border d-flex align-items-center gap-2 py-1 px-2 rounded-pill"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                <div class="rounded-circle bg-purple text-white d-flex align-items-center justify-content-center fw-bold"
                     style="width: 32px; height: 32px; font-size: 0.85rem;">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="text-start d-none d-sm-block pe-1">
                    <div class="fw-semibold small lh-1 text-dark">{{ $user->name }}</div>
                    <small class="text-muted" style="font-size: 0.7rem;">{{ $user->role_label }}</small>
                </div>
                <i class="bi bi-chevron-down small text-muted me-1"></i>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" style="border-radius: 12px; min-width: 210px;">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small text-dark">{{ $user->name }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ $user->email }}</div>
                    <span class="badge bg-purple-soft mt-1">{{ $user->role_label }}</span>
                </li>
                <li>
                    <a class="dropdown-item py-2 small"
                       href="{{ $user->isOwner() ? route('owner.dashboard') : route('admin.dashboard') }}">
                        <i class="bi bi-speedometer2 me-2 text-purple"></i> Dashboard Saya
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item py-2 small text-danger fw-semibold">
                            <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
