<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Dashboard' }} — Kura Kura Laundry</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/kura-laundry.css') }}" rel="stylesheet">

    @stack('styles')
</head>
<body>
    <div class="app-wrapper">
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        @include('layouts.partials.sidebar')

        <div class="app-main">
            @include('layouts.partials.header')

            <main class="app-content">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 py-2 px-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-3 py-2 px-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('warning') }}
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 py-2 px-3" role="alert">
                        <i class="bi bi-shield-exclamation me-2"></i> {{ session('error') }}
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @yield('content')
            </main>

            @include('layouts.partials.footer')
        </div>
    </div>

    <!-- Modal Peringatan Konfirmasi Hapus / Aksi Penting Global -->
    <div class="modal fade" id="modalKonfirmasiAksi" tabindex="-1" aria-labelledby="modalKonfirmasiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-body p-4 text-center">
                    <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 56px; height: 56px; font-size: 1.5rem;" id="modalKonfirmasiIconBox">
                        <i class="bi bi-exclamation-triangle-fill" id="modalKonfirmasiIcon"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2" id="modalKonfirmasiLabel">Konfirmasi Penghapusan</h5>
                    <p class="text-muted small mb-4" id="modalKonfirmasiPesan">
                        Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-danger px-4" id="btnKonfirmasiLanjut">
                            <i class="bi bi-trash me-1"></i>Ya, Lanjutkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/kura-laundry.js') }}"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('modalKonfirmasiAksi');
        if (!modalEl || typeof bootstrap === 'undefined') return;

        const bsModal = new bootstrap.Modal(modalEl);
        const titleEl = document.getElementById('modalKonfirmasiLabel');
        const msgEl = document.getElementById('modalKonfirmasiPesan');
        const btnConfirm = document.getElementById('btnKonfirmasiLanjut');
        const iconBox = document.getElementById('modalKonfirmasiIconBox');
        const iconEl = document.getElementById('modalKonfirmasiIcon');
        let pendingForm = null;

        // Tangkap seluruh form DELETE atau form dengan atribut data-confirm-message
        document.querySelectorAll('form').forEach(function (form) {
            if (form.closest('.modal')) return;
            if (form.hasAttribute('onsubmit')) {
                form.removeAttribute('onsubmit');
            }

            const methodInput = form.querySelector('input[name="_method"]');
            const isDelete = methodInput && methodInput.value.toUpperCase() === 'DELETE';
            const hasCustomConfirm = form.hasAttribute('data-confirm-message');

            if (isDelete || hasCustomConfirm) {
                form.addEventListener('submit', function (e) {
                    if (form.dataset.confirmed === 'true') {
                        return true;
                    }
                    e.preventDefault();
                    pendingForm = form;

                    const title = form.getAttribute('data-confirm-title') || (isDelete ? 'Konfirmasi Hapus Data' : 'Konfirmasi Tindakan');
                    const message = form.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin menghapus data ini? Pastikan Anda tidak salah klik.';
                    const btnText = form.getAttribute('data-confirm-btn') || (isDelete ? 'Ya, Hapus' : 'Ya, Lanjutkan');
                    const btnVariant = form.getAttribute('data-confirm-variant') || (isDelete ? 'danger' : 'purple');

                    titleEl.textContent = title;
                    msgEl.textContent = message;
                    btnConfirm.className = 'btn btn-' + btnVariant + ' px-4';
                    btnConfirm.innerHTML = (isDelete ? '<i class="bi bi-trash me-1"></i>' : '<i class="bi bi-check2-circle me-1"></i>') + btnText;

                    if (btnVariant === 'danger') {
                        iconBox.className = 'mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger';
                        iconEl.className = 'bi bi-exclamation-triangle-fill';
                    } else {
                        iconBox.className = 'mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-dark';
                        iconEl.className = 'bi bi-question-circle-fill';
                    }

                    bsModal.show();
                });
            }
        });

        btnConfirm.addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                pendingForm.submit();
            }
        });
    });
    </script>

    @stack('scripts')
</body>
</html>
