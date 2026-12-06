<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Sistem Internal — Kura Kura Laundry</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom CSS Kura Kura Laundry -->
    <link href="{{ asset('assets/css/kura-laundry.css') }}" rel="stylesheet">
</head>
<body>
    <div class="login-page-wrapper">
        <!-- Latar Gelembung Laundry Mengambang Halus (Animated Ambient Background) -->
        <div class="laundry-ambient-bg" aria-hidden="true">
            <span class="laundry-bubble"></span>
            <span class="laundry-bubble"></span>
            <span class="laundry-bubble"></span>
            <span class="laundry-bubble"></span>
            <span class="laundry-bubble"></span>
            <span class="laundry-bubble"></span>
        </div>

        <div class="login-card" id="interactiveLoginCard">
            <div class="row g-0">
                <!-- Kolom Kiri: Identitas Brand & Mesin Cuci Interaktif -->
                <div class="col-lg-5 login-hero-side d-none d-lg-flex">
                    <div class="w-100">
                        <div class="d-flex align-items-center justify-content-center mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ asset('assets/images/logo.png') }}"
                                     alt="Logo Kura Kura Laundry"
                                     class="login-logo-img">
                                <div>
                                    <h1 class="h5 fw-bold mb-0 text-white">Kura Kura Laundry</h1>
                                    <span class="small text-white text-opacity-75">
                                        Laundry &amp; Babyshop Management
                                    </span>
                                </div>
                            </div>
                        </div>

                        <h2 class="h5 fw-bold mb-3 text-white text-center" style="letter-spacing: -0.02em;">
                            Kendali Operasional Laundry<br>dalam Satu Panel Presisi.
                        </h2>
                        <p class="small text-white text-opacity-75 mb-4 text-center">
                            Dirancang khusus untuk <strong>Owner</strong> dan <strong>Admin Operasional</strong>.<br>
                            Pencatatan nota, pelacakan cucian, stok bahan (ml), hingga notifikasi WhatsApp otomatis.
                        </p>

                        <!-- Widget Interaktif Mesin Cuci Berputar (Bereaksi saat user mengetik) -->
                        <div class="washer-showcase mx-auto" style="max-width: 320px;">
                            <div class="washer-drum-outer" title="Indikator Aktivitas Sistem">
                                <div class="washer-drum-inner">
                                    <i class="bi bi-droplet-half text-white fs-5"></i>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                                    <span class="live-status-dot"></span>
                                    <span class="small fw-bold text-white" id="washerStatusText">
                                        Sistem Siap • Menunggu Otorisasi
                                    </span>
                                </div>
                                <div class="text-white text-opacity-75 text-center" style="font-size: 0.74rem;">
                                    Ketik email &amp; kata sandi atau klik pintasan akun uji di samping untuk masuk.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-top border-white border-opacity-15 small text-white text-opacity-75 d-flex justify-content-center align-items-center">
                        <span><i class="bi bi-shield-check me-1"></i> Proteksi Role &amp; Status Aktif</span>
                        <span class="badge bg-white bg-opacity-10 text-white ms-3">v1.10 MVC</span>
                    </div>
                </div>

                <!-- Kolom Kanan: Formulir Login -->
                <div class="col-lg-7 p-4 p-md-5 bg-white">
                    <div class="d-flex justify-content-center align-items-center flex-column text-center mb-4">
                        <span class="badge bg-purple-soft px-3 py-1 rounded-pill mb-3">
                            <i class="bi bi-lock-fill me-1"></i> Portal Internal Staf &amp; Owner
                        </span>
                        <h3 class="h4 fw-bold text-dark mb-1">Masuk ke Akun Anda</h3>
                        <p class="text-muted small mb-0">
                            Gunakan email terdaftar yang berstatus aktif untuk melanjutkan.
                        </p>
                    </div>

                    <!-- Pesan Sukses Logout / Status -->
                    @if (session('status'))
                        <div class="alert alert-success py-2 px-3 small border-0 shadow-sm mb-3" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger py-2 px-3 small border-0 shadow-sm mb-3" role="alert">
                            <i class="bi bi-exclamation-octagon-fill me-1"></i> {{ session('error') }}
                        </div>
                    @endif

                    <!-- Pesan Kesalahan Validasi / Login Gagal / Akun Nonaktif -->
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 px-3 small border-0 shadow-sm mb-3" role="alert">
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Autentikasi Gagal:
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('login.submit') }}" method="POST" id="loginFormElement" novalidate>
                        @csrf

                        <!-- Input Email -->
                        <div class="mb-3">
                            <label for="emailInput" class="form-label small fw-semibold text-secondary">
                                Alamat Email <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email"
                                       name="email"
                                       id="emailInput"
                                       class="form-control border-start-0 @error('email') is-invalid @enderror"
                                       placeholder="nama@kurakuralaundry.com"
                                       value="{{ old('email') }}"
                                       required
                                       autofocus>
                            </div>
                        </div>

                        <!-- Input Password + Tombol Lihat/Sembunyikan Password -->
                        <div class="mb-3">
                            <label for="passwordInput" class="form-label small fw-semibold text-secondary">
                                Kata Sandi (Password) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted">
                                    <i class="bi bi-key"></i>
                                </span>
                                <input type="password"
                                       name="password"
                                       id="passwordInput"
                                       class="form-control border-start-0 border-end-0 @error('password') is-invalid @enderror"
                                       placeholder="Masukkan kata sandi akun"
                                       required>
                                <button type="button"
                                        class="btn btn-light border border-start-0 text-muted"
                                        id="togglePasswordBtn"
                                        title="Lihat / Sembunyikan Kata Sandi">
                                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Ingat Saya -->
                        <div class="d-flex justify-content-center align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="rememberCheck" value="1">
                                <label class="form-check-label small text-muted" for="rememberCheck">
                                    Tetap masuk di perangkat ini
                                </label>
                            </div>
                        </div>

                        <!-- Tombol Login -->
                        <button type="submit" class="btn btn-purple w-100 py-2 rounded-3 mb-4" id="loginSubmitBtn">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
                        </button>
                    </form>

                    <!-- Panel Pintasan Pengujian Role -->
                    <div class="pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <span class="small fw-bold text-secondary">
                                <i class="bi bi-terminal-fill text-purple me-1"></i> Pintasan Pengujian Akun (Klik untuk Isi Otomatis)
                            </span>
                        </div>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <button type="button"
                                        class="quick-role-btn"
                                        data-role-name="Owner"
                                        data-fill-email="owner@kurakuralaundry.com"
                                        data-fill-password="password123">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fw-bold small text-dark"><i class="bi bi-person-vcard text-purple me-1"></i> Akun Owner</span>
                                        <span class="badge bg-purple-soft" style="font-size: 0.65rem;">Full Akses</span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">owner@kurakuralaundry.com</div>
                                </button>
                            </div>
                            <div class="col-sm-6">
                                <button type="button"
                                        class="quick-role-btn"
                                        data-role-name="Admin Operasional"
                                        data-fill-email="admin@kurakuralaundry.com"
                                        data-fill-password="password123">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fw-bold small text-dark"><i class="bi bi-person-gear text-secondary me-1"></i> Akun Admin</span>
                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">Operasional</span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">admin@kurakuralaundry.com</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/kura-laundry.js') }}"></script>
</body>
</html>