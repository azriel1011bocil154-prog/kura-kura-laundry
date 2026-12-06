@php
    $user = auth()->user();
    $isOwner = $user && $user->isOwner();
@endphp

<aside class="app-sidebar" id="appSidebar">
    <div class="d-flex align-items-center justify-content-between pe-3">
        <a href="{{ $isOwner ? route('owner.dashboard') : route('admin.dashboard') }}" class="sidebar-brand flex-grow-1">
            <img src="{{ asset('assets/images/logo.png') }}" alt="Logo Kura Kura Laundry" class="brand-logo-img">
            <div>
                <h1 class="brand-title">Kura Kura Laundry</h1>
                <p class="brand-subtitle">{{ $isOwner ? 'Panel Owner' : 'Panel Admin Operasional' }}</p>
            </div>
        </a>
        <button type="button" class="btn btn-sm btn-light d-lg-none" id="sidebarCloseBtn" aria-label="Tutup Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="sidebar-menu">
        <div class="sidebar-section-label">Menu Operasional</div>

        @if ($isOwner)
            <a href="{{ route('owner.dashboard') }}"
               class="sidebar-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>
        @else
            <a href="{{ route('admin.dashboard') }}"
               class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>
        @endif

        <a href="{{ route('transaksi.index') }}"
           class="sidebar-link {{ request()->routeIs('transaksi.*', 'transactions.*', 'pesanan.*', 'orders.*', 'pembayaran.*', 'payments.*') ? 'active' : '' }}">
            <i class="bi bi-receipt-cutoff"></i>
            <span>Transaksi &amp; Pesanan</span>
        </a>

        <a href="{{ route('pelanggan.index') }}"
           class="sidebar-link {{ request()->routeIs('pelanggan.*', 'customers.*') ? 'active' : '' }}">
            <i class="bi bi-people-fill"></i>
            <span>Data Pelanggan</span>
        </a>

        <div class="sidebar-section-label mt-2">Inventaris &amp; Bahan</div>

        <a href="{{ route('stok.index') }}"
           class="sidebar-link {{ request()->routeIs('stok.*', 'stocks.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam-fill"></i>
            <span>Manajemen Stok</span>
        </a>

        <a href="{{ route('pembelian-bahan.index') }}"
           class="sidebar-link {{ request()->routeIs('pembelian-bahan.*', 'purchases.*') ? 'active' : '' }}">
            <i class="bi bi-cart-plus-fill"></i>
            <span>Pembelian Bahan</span>
        </a>

        @if ($isOwner)
            <div class="sidebar-section-label mt-2">Manajemen &amp; Owner</div>

            <a href="{{ route('layanan.index') }}"
               class="sidebar-link {{ request()->routeIs('layanan.*', 'services.*') ? 'active' : '' }}">
                <i class="bi bi-tags-fill"></i>
                <span>Layanan &amp; Harga</span>
            </a>

            <a href="{{ route('laporan.index') }}"
               class="sidebar-link {{ request()->routeIs('laporan.*', 'reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line-fill"></i>
                <span>Laporan Ringkas</span>
            </a>

            <a href="{{ route('users.index') }}"
               class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-person-badge-fill"></i>
                <span>Manajemen Pengguna</span>
            </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
            <div class="text-truncate pe-2">
                <div class="fw-semibold small text-dark text-truncate">{{ $user->name }}</div>
                <div class="text-muted" style="font-size: 0.75rem;">{{ $user->email }}</div>
            </div>
            <span class="badge bg-purple-soft text-uppercase" style="font-size: 0.68rem;">
                {{ $user->role }}
            </span>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar (Logout)</span>
            </button>
        </form>
    </div>
</aside>
