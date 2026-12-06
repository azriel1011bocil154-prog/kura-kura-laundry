@extends('layouts.app')

@section('content')
    @php
        $isSelf = $targetUser->id === auth()->id();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="{{ route('users.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Manajemen Pengguna
        </a>

        <div class="d-flex flex-wrap gap-2">
            @if (!$isSelf)
                <form action="{{ route('users.toggle-status', $targetUser->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="btn {{ $targetUser->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            onclick="return confirm('Ubah status aktif akun {{ $targetUser->name }}?');">
                        <i class="bi {{ $targetUser->is_active ? 'bi-person-slash' : 'bi-person-check-fill' }} me-1"></i>
                        {{ $targetUser->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Kembali' }}
                    </button>
                </form>
            @endif
            <a href="{{ route('users.edit', $targetUser->id) }}" class="btn btn-purple">
                <i class="bi bi-pencil-square me-1"></i> Edit Pengguna &amp; Password
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Profil & Status Keamanan Akun -->
        <div class="col-lg-4">
            <div class="kura-card p-4 h-100">
                <div class="text-center pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-purple text-white d-flex align-items-center justify-content-center fw-bold mx-auto mb-3 shadow-sm"
                         style="width: 72px; height: 72px; font-size: 1.75rem;">
                        {{ strtoupper(substr($targetUser->name, 0, 1)) }}
                    </div>
                    <div class="d-flex justify-content-center gap-1 mb-2">
                        <span class="badge bg-purple-soft px-3 py-1 rounded-pill">
                            {{ $targetUser->role_label }}
                        </span>
                        <span class="badge {{ $targetUser->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} px-3 py-1 rounded-pill">
                            {{ $targetUser->status_label }}
                        </span>
                    </div>
                    <h5 class="fw-bold text-dark mb-0">{{ $targetUser->name }}</h5>
                    <small class="text-muted">{{ $targetUser->email }}</small>
                </div>

                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">ID Pengguna:</span>
                        <strong class="text-dark">#USR-{{ str_pad((string) $targetUser->id, 3, '0', STR_PAD_LEFT) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Nomor Telepon / WA:</span>
                        <strong class="text-dark">{{ $targetUser->phone ?: 'Belum diisi' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Tanggal Dibuat:</span>
                        <strong class="text-dark">{{ $targetUser->created_at ? $targetUser->created_at->format('d M Y, H:i') : '-' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Terakhir Diperbarui:</span>
                        <strong class="text-dark">{{ $targetUser->updated_at ? $targetUser->updated_at->format('d M Y, H:i') : '-' }}</strong>
                    </div>
                </div>

                <div class="mt-4 p-3 rounded-3 bg-light border small text-secondary">
                    <div class="fw-bold text-dark mb-1">
                        <i class="bi bi-shield-check text-purple me-1"></i> Perlindungan Data Riwayat
                    </div>
                    Akun pengguna yang memiliki riwayat transaksi tidak pernah dihapus dari database agar jejak audit keuangan dan operasional tetap akurat.
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rekapitulasi Aktivitas & Riwayat Operasional Pengguna -->
        <div class="col-lg-8">
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-md-3">
                    <div class="kura-card p-3 text-center h-100">
                        <div class="small text-muted">Nota Dibuat</div>
                        <h4 class="fw-bold text-purple mb-0">{{ $targetUser->transaksi_count }}</h4>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="kura-card p-3 text-center h-100">
                        <div class="small text-muted">Pembayaran Dicatat</div>
                        <h4 class="fw-bold text-success mb-0">{{ $targetUser->pembayaran_count }}</h4>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="kura-card p-3 text-center h-100">
                        <div class="small text-muted">Update Status</div>
                        <h4 class="fw-bold text-dark mb-0">{{ $targetUser->riwayat_status_pesanan_count }}</h4>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="kura-card p-3 text-center h-100">
                        <div class="small text-muted">Belanja Bahan</div>
                        <h4 class="fw-bold text-primary mb-0">{{ $targetUser->pembelian_bahan_count }}</h4>
                    </div>
                </div>
            </div>

            <!-- Daftar Transaksi Terbaru yang Dicatat oleh Pengguna Ini -->
            <div class="kura-card overflow-hidden mb-4">
                <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-receipt text-purple me-1"></i> Transaksi Terbaru yang Dicatat oleh {{ $targetUser->name }}
                    </h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-kura mb-0">
                        <thead>
                            <tr>
                                <th>No. Nota</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentTransaksi as $trx)
                                <tr>
                                    <td>
                                        <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">
                                            {{ $trx->no_nota }}
                                        </a>
                                    </td>
                                    <td class="small">{{ $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d M Y, H:i') : '-' }}</td>
                                    <td>{{ $trx->pelanggan->nama ?? '-' }}</td>
                                    <td class="text-end fw-semibold">{{ $trx->total_harga_formatted }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-purple-soft">{{ $trx->status_pengerjaan_label }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">Belum ada transaksi yang dicatat oleh pengguna ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Riwayat Perubahan Status Pesanan Terakhir oleh Pengguna Ini -->
            <div class="kura-card overflow-hidden">
                <div class="p-3 px-4 border-bottom">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-clock-history text-purple me-1"></i> Aktivitas Update Status Pesanan Terakhir
                    </h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-kura mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Nota</th>
                                <th>Perubahan Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentStatusLogs as $log)
                                <tr>
                                    <td class="small">{{ $log->waktu_perubahan ? $log->waktu_perubahan->format('d M Y, H:i') : '-' }}</td>
                                    <td class="fw-bold text-purple small">{{ $log->transaksi->no_nota ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-purple-soft">{{ $log->status_baru }}</span>
                                    </td>
                                    <td class="small text-secondary">{{ $log->keterangan ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">Belum ada aktivitas perubahan status pesanan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
