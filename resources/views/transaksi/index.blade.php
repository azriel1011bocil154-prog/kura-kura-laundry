@extends('layouts.app')

@section('content')
@php
    $statsData = $stats ?? [
        'aktif_count'       => 0,
        'siap_count'        => 0,
        'belum_lunas_count' => 0,
        'total_piutang'     => 0,
    ];
    $statusPesananFilter = $statusPesanan ?? '';
@endphp

<!-- 4 Kartu Ringkasan Terpadu (Transaksi, Pesanan, & Pembayaran) -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-basket2-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Pesanan Aktif</div>
                    <div class="stat-value">{{ $statsData['aktif_count'] }} Nota</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-bag-check-fill"></i>
                </div>
                <div>
                    <div class="text-muted small">Siap / Sebagian Siap</div>
                    <div class="stat-value {{ $statsData['siap_count'] > 0 ? 'text-success' : '' }}">{{ $statsData['siap_count'] }} Nota</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <div class="text-muted small">Belum Lunas / DP</div>
                    <div class="stat-value {{ $statsData['belum_lunas_count'] > 0 ? 'text-danger' : '' }}">{{ $statsData['belum_lunas_count'] }} Nota</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kura-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box purple">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Sisa Piutang</div>
                    <div class="stat-value {{ $statsData['total_piutang'] > 0 ? 'text-purple' : 'text-dark' }}">Rp {{ number_format($statsData['total_piutang'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card kura-card border-0">
    <div class="card-header bg-white py-3 border-bottom">
        <div class="row g-2 align-items-center justify-content-between">
            <div class="col-12 col-xl-9">
                <form action="{{ route('transaksi.index') }}" method="GET" class="row g-2">
                    <div class="col-12 col-md-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="No. Nota / Nama / WA...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="status_pesanan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Status Pesanan</option>
                            @foreach(\App\Models\Transaksi::DAFTAR_STATUS_PESANAN as $sp)
                                <option value="{{ $sp }}" @selected($statusPesananFilter === $sp)>{{ $sp }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="status_pembayaran" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Bayar</option>
                            @foreach(\App\Models\Transaksi::DAFTAR_STATUS_PEMBAYARAN as $st)
                                <option value="{{ $st }}" @selected($statusBayar === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <input type="date" name="tanggal_dari" value="{{ $tanggalDari }}" class="form-control form-control-sm" title="Dari Tanggal">
                    </div>
                    <div class="col-6 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-outline-purple w-100">Filter</button>
                        @if($search !== '' || $tanggalDari !== '' || $tanggalSampai !== '' || $statusBayar !== '' || $statusPesananFilter !== '')
                            <a href="{{ route('transaksi.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="col-12 col-xl-3 text-xl-end">
                <a href="{{ route('transaksi.create') }}" class="btn btn-purple">
                    <i class="bi bi-plus-circle"></i>
                    <span>Buat Nota Baru</span>
                </a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-kura table-transaksi mb-0">
            <colgroup>
                <col style="width: 20%">
                <col style="width: 19%">
                <col style="width: 31%">
                <col style="width: 16%">
                <col style="width: 14%">
            </colgroup>
            <thead>
                <tr>
                    <th class="ps-3">Nota</th>
                    <th>Pelanggan</th>
                    <th>Layanan &amp; Progres</th>
                    <th class="text-end">Tagihan</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksiList as $trx)
                    <tr>
                        <td class="ps-3 cell-nowrap">
                            <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">
                                {{ $trx->no_nota }}
                            </a>
                            <div class="text-muted small">{{ $trx->tanggal_transaksi?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-truncate">{{ $trx->pelanggan->nama ?? '-' }}</div>
                            <div class="text-muted small text-truncate"><i class="bi bi-whatsapp text-success me-1"></i>{{ $trx->pelanggan->no_telepon ?? '-' }}</div>
                        </td>
                        <td>
                            @foreach($trx->detailTransaksi as $dt)
                                <div class="svc-row small">
                                    <span class="svc-name fw-medium">{{ $dt->nama_layanan_display }}
                                        <span class="text-muted text-nowrap">({{ $dt->jumlah_formatted }}&nbsp;{{ $dt->satuan_display }})</span>
                                    </span>
                                    <span class="badge bg-{{ $dt->status_badge_color }}-subtle text-{{ $dt->status_badge_color === 'warning' ? 'dark' : $dt->status_badge_color }}">
                                        {{ $dt->status_proses_aktif }}
                                    </span>
                                </div>
                            @endforeach
                        </td>
                        <td class="text-end cell-nowrap">
                            <div class="fw-bold">{{ $trx->total_harga_formatted }}</div>
                            <div class="small {{ $trx->isLunas() ? 'text-success' : 'text-danger' }}">
                                {{ $trx->isLunas() ? 'Lunas' : 'Sisa ' . $trx->sisa_tagihan_formatted }}
                            </div>
                            <span class="badge bg-{{ $trx->pembayaran_badge_color }}-subtle text-{{ $trx->pembayaran_badge_color === 'warning' ? 'dark' : $trx->pembayaran_badge_color }}">{{ $trx->status_pembayaran }}</span>
                            <span class="badge bg-{{ $trx->status_badge_color }}-subtle text-{{ $trx->status_badge_color === 'warning' ? 'dark' : $trx->status_badge_color }}">{{ $trx->status_pesanan }}</span>
                        </td>
                        <td class="text-center cell-actions">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="btn btn-sm btn-outline-purple btn-table-action" title="Kelola nota">
                                    <i class="bi bi-sliders"></i>
                                </a>
                                <a href="{{ route('transaksi.print', $trx->id_transaksi) }}" target="_blank" class="btn btn-sm btn-outline-secondary btn-table-action" title="Cetak / Download Nota">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-success btn-table-action btn-kirim-wa-status" data-url="{{ route('transaksi.whatsapp', $trx->id_transaksi) }}" data-customer="{{ $trx->pelanggan->nama ?? 'Pelanggan' }}" data-status="{{ $trx->status_pembayaran_label }}" title="Kirim nota dan status pembayaran via WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </button>
                                <form action="{{ route('transaksi.destroy', $trx->id_transaksi) }}"
                                      method="POST"
                                      data-confirm-title="Hapus Nota Transaksi"
                                      data-confirm-message="Apakah Anda yakin ingin menghapus nota '{{ $trx->no_nota }}' milik {{ $trx->pelanggan->nama ?? 'Pelanggan' }} beserta seluruh rinciannya?"
                                      data-confirm-btn="Ya, Hapus Nota"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-table-action" title="Hapus nota">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Belum ada data transaksi yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($transaksiList->hasPages())
    <div class="card-footer bg-white py-2">
        {{ $transaksiList->links() }}
    </div>
@endif

<div class="modal fade" id="modalWhatsAppNota" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-whatsapp text-success me-2"></i>Kirim Ringkasan Nota</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Pelanggan: <strong id="waNamaPelanggan">-</strong></p>
                <p class="mb-2">Status pembayaran saat ini: <strong id="waStatusBayar">-</strong></p>
                <div class="alert alert-info small mb-2">Pesan WA akan menyertakan total, jumlah dibayar, sisa tagihan, status yang benar, dan link nota. QRIS hanya dilampirkan jika dikirim dari panel QRIS aktif.</div>
                <div class="mb-2">
                    <label for="waCatatan" class="form-label small fw-semibold">Catatan Tambahan (Opsional)</label>
                    <textarea class="form-control form-control-sm" id="waCatatan" rows="2" placeholder="Contoh: Pakai deterjen wangi,antar ke alamat X..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success" id="btnKonfirmasiKirimWa"><i class="bi bi-send me-1"></i>Kirim WhatsApp</button>
            </div>
        </div>
    </div>
</div>
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1090">
    <div class="toast" id="toastWaNota" role="status" aria-live="polite" aria-atomic="true">
        <div class="toast-header"><i class="bi bi-whatsapp text-success me-2"></i><strong class="me-auto">WhatsApp</strong><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button></div>
        <div class="toast-body" id="toastWaNotaPesan"></div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalWhatsAppNota');
    const modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
    const btnSend = document.getElementById('btnKonfirmasiKirimWa');
    let targetUrl = null;
    document.querySelectorAll('.btn-kirim-wa-status').forEach((btn) => {
        btn.addEventListener('click', function () {
            targetUrl = btn.dataset.url;
            document.getElementById('waNamaPelanggan').textContent = btn.dataset.customer || 'Pelanggan';
            document.getElementById('waStatusBayar').textContent = btn.dataset.status || 'Belum Bayar';
            if (modal) modal.show();
        });
    });
    if (btnSend) btnSend.addEventListener('click', async function () {
        if (!targetUrl) return;
        btnSend.disabled = true;
        try {
            const catatan = document.getElementById('waCatatan')?.value?.trim() || '';
            const response = await fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ catatan }),
            });
            const result = await response.json();
            modal?.hide();
            const toastEl = document.getElementById('toastWaNota');
            document.getElementById('toastWaNotaPesan').textContent = result.message || (result.success ? 'Pesan diterima Fonnte.' : 'Pengiriman gagal.');
            if (toastEl && window.bootstrap) new bootstrap.Toast(toastEl).show();
        } catch (error) {
            document.getElementById('toastWaNotaPesan').textContent = 'Koneksi gagal. Status pembayaran tidak berubah.';
            const toastEl = document.getElementById('toastWaNota');
            if (toastEl && window.bootstrap) new bootstrap.Toast(toastEl).show();
        } finally {
            btnSend.disabled = false;
        }
    });
});
</script>
@endpush
@endsection