@extends('layouts.app')

@section('content')
@php
    $sisaAktual = $transaksi->sisa_tagihan_aktual;
    $isDp = $transaksi->isDp();
    $isLunas = $transaksi->isLunas();
    $qrisPending = $qrisTerakhir?->status === 'pending';
    $lockedQrisAmount = session('qris_amount', $qrisPending ? $qrisTerakhir?->amount : ($isDp ? $sisaAktual : null));
    $paymentModeLocked = session()->has('qris_amount') || $qrisPending;
    $qrisAmountForDisplay = $lockedQrisAmount ?? $qrisTerakhir?->amount;
    $paymentModeLabel = ($qrisPending || session()->has('qris_amount')) && $qrisAmountForDisplay !== null && (float) $qrisAmountForDisplay < (float) $transaksi->total_harga ? 'DP awal' : 'Lunas';
@endphp

<!-- Header Bar Terpadu -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('transaksi.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i>
            <span>Daftar Transaksi</span>
        </a>
        <span class="badge bg-{{ $transaksi->status_pesanan_badge_color }}-subtle text-{{ $transaksi->status_pesanan_badge_color === 'warning' ? 'dark' : $transaksi->status_pesanan_badge_color }} px-3 py-2">
            Pesanan: {{ $transaksi->status_pesanan }}
        </span>
        <span class="badge bg-{{ $transaksi->status_pembayaran_badge_color }}-subtle text-{{ $transaksi->status_pembayaran_badge_color === 'warning' ? 'dark' : $transaksi->status_pembayaran_badge_color }} px-3 py-2">
            Bayar: {{ $transaksi->status_pembayaran }}
        </span>
    </div>

    <div class="d-flex flex-wrap gap-2">
    <a id="linkPrintNotaQris" href="{{ route('transaksi.print', $transaksi->id_transaksi) }}{{ $lockedQrisAmount !== null ? '?jumlah_bayar=' . urlencode((string) $lockedQrisAmount) : '' }}" target="_blank" class="btn btn-success">
        <i class="bi bi-whatsapp"></i>
        <span>Cetak / Download Nota &amp; QRIS (WA)</span>
    </a>
    @if ($transaksi->status_pesanan !== 'Sudah Diambil' && $transaksi->status_pesanan !== 'Dibatalkan')
        <form action="{{ route('transaksi.batalkan', $transaksi->id_transaksi) }}"
              method="POST"
              class="d-inline"
              data-confirm-title="Batalkan Transaksi"
              data-confirm-message="Yakin ingin membatalkan transaksi '{{ $transaksi->no_nota }}'? Status akan diubah ke \"Dibatalkan\", data pendapatan & riwayat tetap tercatat. Pelanggan akan mendapat notifikasi WA."
              data-confirm-btn="Ya, Batalkan"
              data-confirm-variant="warning">
            @csrf
            <button type="submit" class="btn btn-outline-warning">
                <i class="bi bi-x-circle"></i>
                <span>Batalkan Transaksi</span>
            </button>
        </form>
    @endif
    <form action="{{ route('transaksi.destroy', $transaksi->id_transaksi) }}"
          method="POST"
          class="d-inline"
          data-confirm-title="Hapus Nota Transaksi"
          data-confirm-message="Apakah Anda yakin ingin menghapus nota '{{ $transaksi->no_nota }}' secara permanen? Hanya bisa hapus jika Belum Bayar & Diterima (salah input)."
          data-confirm-btn="Ya, Hapus Nota"
          data-confirm-variant="danger">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">
            <i class="bi bi-trash"></i>
            <span>Hapus Nota</span>
        </button>
    </form>
    </div>
</div>

<div class="row g-3">
    <!-- KOLOM KIRI: Info Nota, Rincian Layanan, Jadwal Ambil & Update Progres Cucian Langsung -->
    <div class="col-12 col-lg-7">
        <div class="card kkl-card border-0 mb-3">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-purple">{{ $transaksi->no_nota }}</h6>
                    <div class="text-muted small">Masuk: {{ $transaksi->tanggal_transaksi?->format('d/m/Y H:i') }} • Kasir: {{ $transaksi->user->name ?? '-' }}</div>
                </div>
                <div class="text-md-end">
                    <div class="fw-bold text-dark">{{ $transaksi->pelanggan->nama ?? '-' }}</div>
                    <div class="small text-muted"><i class="bi bi-whatsapp text-success me-1"></i>{{ $transaksi->pelanggan->no_telepon ?? '-' }}</div>
                </div>
            </div>

            <div class="card-body p-3">
                <div class="small fw-bold text-uppercase text-muted mb-2">
                    <i class="bi bi-sliders text-purple me-1"></i>Rincian Layanan, Jadwal Ambil &amp; Update Status Pengerjaan
                </div>

                <div class="d-flex flex-column gap-3">
                    @foreach($transaksi->detailTransaksi as $dt)
                        @php
                            $nextOptions = $dt->next_status_options;
                            $jadwalItem = $dt->estimasi_selesai ?? $transaksi->estimasi_selesai;
                            $butuhLunasUntukAmbil = in_array(\App\Models\DetailTransaksi::STATUS_SUDAH_DIAMBIL, $nextOptions, true) && !$isLunas;
                        @endphp
                        <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-dark">{{ $dt->nama_layanan_display }}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <span class="badge bg-purple-soft text-purple">{{ $dt->kategori_harga_display }}</span>
                                        <span class="badge bg-white text-dark border">{{ $dt->jumlah_formatted }} {{ $dt->satuan_display }} × {{ $dt->harga_satuan_formatted }}</span>
                                        <span class="badge bg-white text-purple border fw-bold">{{ $dt->subtotal_formatted }}</span>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-{{ $dt->status_badge_color }} px-2 py-1">
                                        {{ $dt->status_proses_aktif }}
                                    </span>
                                    <div class="small text-muted mt-1">
                                        <i class="bi bi-clock-history text-purple me-1"></i>Ambil: <strong>{{ $jadwalItem?->format('d/m/Y H:i') ?? '-' }}</strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Kontrol Update Status Pengerjaan Langsung -->
                            @if($dt->isSelesaiDiambil())
                                <div class="small text-success fw-semibold mt-2 pt-2 border-top">
                                    <i class="bi bi-check-all me-1"></i>Cucian sudah diambil pelanggan ({{ $dt->waktu_diambil?->format('d/m/Y H:i') ?? 'Selesai' }}).
                                </div>
                            @elseif($butuhLunasUntukAmbil)
                                <div class="alert alert-warning py-2 px-3 small mb-0 mt-2 d-flex justify-content-between align-items-center">
                                    <span>
                                        <i class="bi bi-lock-fill me-1"></i>
                                        <strong>Cucian Siap Diambil!</strong> Lunasi sisa tagihan ({{ $transaksi->sisa_tagihan_formatted }}) di panel kanan sebelum menyerahkan cucian.
                                    </span>
                                </div>
                            @elseif(!empty($nextOptions))
                                <form action="{{ route('pesanan.detail.update-status', $dt->id_detail) }}" method="POST" class="mt-2 pt-2 border-top">
                                    @csrf
                                    @method('PATCH')
                                    <div class="row g-2 align-items-center">
                                        @if(count($nextOptions) === 2 && in_array('Dikeringkan', $nextOptions, true))
                                            <div class="col-12 col-sm-5">
                                                <select name="metode_pengeringan" class="form-select form-select-sm" required>
                                                    <option value="mesin">Mesin Pengering (Dikeringkan)</option>
                                                    <option value="jemur">Jemur Manual (Dijemur)</option>
                                                </select>
                                            </div>
                                        @endif

                                        @if(in_array(\App\Models\DetailTransaksi::STATUS_DICUCI, $nextOptions, true) && !$dt->stok_sudah_dipotong)
                                            <div class="col-12 col-sm-4">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">Siklus Cuci</span>
                                                    <input type="number" name="jumlah_siklus" value="1" min="1" max="20" class="form-control">
                                                </div>
                                            </div>
                                        @endif

                                        <div class="col">
                                            <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Catatan progres (opsional)...">
                                        </div>

                                        <div class="col-12 col-sm-auto">
                                            <button type="submit" class="btn btn-sm btn-purple w-100">
                                                <i class="bi bi-arrow-right-circle"></i>
                                                <span>Majukan ke: {{ count($nextOptions) > 1 ? 'Pengeringan' : $nextOptions[0] }}</span>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if($transaksi->catatan)
                <div class="card-footer bg-white small text-muted">
                    <strong>Catatan Nota:</strong> {{ $transaksi->catatan }}
                </div>
            @endif
        </div>

        <!-- Log Notifikasi WhatsApp Ringkas -->
        <div class="card kkl-card border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-whatsapp text-success me-2"></i>Log Notifikasi WhatsApp Otomatis</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Waktu</th>
                            <th>Layanan</th>
                            <th>Tahap</th>
                            <th>Status WA</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi->notifikasiWa ?? [] as $wa)
                            <tr>
                                <td class="ps-3 small text-muted">{{ $wa->created_at?->format('d/m H:i') }}</td>
                                <td class="small fw-medium">{{ $wa->detailTransaksi?->nama_layanan_display ?? '-' }}</td>
                                <td><span class="badge bg-purple-soft text-purple">{{ $wa->status_trigger }}</span></td>
                                <td>
                                    <span class="badge bg-{{ $wa->status_badge_color }}-subtle text-{{ $wa->status_badge_color === 'warning' ? 'dark' : $wa->status_badge_color }}">
                                        {{ $wa->status_pengiriman }}
                                    </span>
                                </td>
                                <td class="text-end pe-3">
                                    @if(!$wa->isTerkirim())
                                        <form action="{{ route('pesanan.notifikasi.resend', $wa->id_notifikasi) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-arrow-repeat"></i>
                                                <span>Kirim Ulang</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted small">
                                    Pesan WhatsApp terkirim otomatis saat status item mencapai <strong>Dikemas</strong>, <strong>Siap Diambil</strong>, atau <strong>Sudah Diambil</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- KOLOM KANAN: Pembayaran (DP Bebas / Wajib Lunas), QRIS Dinamis Otomatis, & Riwayat Pembayaran -->
    <div class="col-12 col-lg-5">
        <div class="card kkl-card border-0 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-cash-coin text-purple me-2"></i>Pembayaran &amp; QRIS Otomatis</h6>
            </div>
            <div class="card-body">
                @if(session()->has('success'))
                    <div class="alert alert-success small py-2" role="status"><i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}</div>
                @endif
                <div class="row g-2 text-center mb-3">
                    <div class="col-4">
                        <div class="p-2 rounded bg-light border">
                            <div class="text-muted" style="font-size: 0.72rem;">Total Nota</div>
                            <div class="fw-bold small">{{ $transaksi->total_harga_formatted }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded bg-success-subtle border border-success-subtle">
                            <div class="text-muted" style="font-size: 0.72rem;">Sudah Dibayar</div>
                            <div class="fw-bold small text-success" id="summaryTotalDibayar">{{ $transaksi->total_dibayar_formatted }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded {{ $sisaAktual > 0 ? 'bg-danger-subtle border border-danger-subtle' : 'bg-secondary-subtle' }}">
                            <div class="text-muted" style="font-size: 0.72rem;">Sisa Tagihan</div>
                            <div class="fw-bold small {{ $sisaAktual > 0 ? 'text-danger' : 'text-secondary' }}" id="summarySisaTagihan">{{ $transaksi->sisa_tagihan_aktual_formatted }}</div>
                        </div>
                    </div>
                </div>

                @if($isLunas)
                    <div class="alert alert-success py-2 px-3 small mb-0 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-check-circle-fill me-1"></i><strong>Tagihan Sudah Lunas!</strong></span>
                        <div class="d-flex gap-2">
                            <a href="{{ route('transaksi.print', $transaksi->id_transaksi) }}" target="_blank" class="btn btn-sm btn-success">
                                <i class="bi bi-printer"></i><span>Cetak Nota</span>
                            </a>
                            @if($qrisTerakhir?->status === \App\Models\QrisTransaksi::STATUS_PAID)
                                <button type="button" id="btnKirimWaLunas" class="btn btn-sm btn-outline-success"><i class="bi bi-whatsapp"></i> Kirim Nota &amp; QRIS</button>
                            @endif
                        </div>
                    </div>
                @else
                    @if($isDp)
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Pelunasan Akhir Setelah DP:</strong> Karena sebelumnya sudah DP, pembayaran ini dikunci untuk langsung melunasi sisa tagihan <strong>{{ $transaksi->sisa_tagihan_formatted }}</strong>.
                        </div>
                    @endif

                    @if($paymentModeLocked && !$isDp)
                        <div class="alert alert-info small py-2 mb-3">
                            <i class="bi bi-lock-fill me-1"></i>Alur pembayaran awal terkunci: <strong>{{ $paymentModeLabel }}</strong> · QRIS <strong>Rp {{ number_format((float) $lockedQrisAmount, 0, ',', '.') }}</strong>. QRIS akan ditampilkan di bawah; metode dan nominal awal tidak bisa diganti.
                        </div>
                    @endif
                    <form action="{{ route('pembayaran.store', $transaksi->id_transaksi) }}" method="POST" id="formCatatBayar" class="{{ ($qrisPending || $paymentModeLocked) ? 'd-none' : '' }}">
                        @csrf
                        @if($paymentModeLocked)
                            <input type="hidden" name="metode_pembayaran" value="QRIS">
                        @endif
                        @if(!$paymentModeLocked && !$isDp && !session()->has('qris_amount') && !$qrisTerakhir)
                            <div class="mb-3" id="paymentTypeChoice">
                                <label class="form-label small fw-semibold">Pilih Jenis Pembayaran</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="mode_bayar_ui" id="mode_lunas" value="lunas" checked>
                                    <label class="btn btn-outline-success btn-sm" for="mode_lunas">Bayar Lunas ({{ $transaksi->sisa_tagihan_formatted }})</label>

                                    <input type="radio" class="btn-check" name="mode_bayar_ui" id="mode_dp" value="dp">
                                    <label class="btn btn-outline-warning btn-sm text-dark" for="mode_dp">DP Bebas</label>
                                </div>
                                <div class="form-text small mt-2">Pilih tipe, atur nominal DP bila diperlukan, lalu tekan OK untuk mengunci pilihan dan membuat QRIS.</div>
                                <button type="button" id="btnKonfirmasiTipeBayar" class="btn btn-outline-primary btn-sm w-100 mt-2">OK — Kunci Tipe &amp; Buat QRIS</button>
                            </div>
                        @endif

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Nominal Bayar (Rp) <span class="text-danger">*</span></label>
                                <input type="number"
                                       name="jumlah_bayar"
                                       id="inputJumlahBayar"
                                       value="{{ old('jumlah_bayar', (int) round($sisaAktual)) }}"
                                       min="1"
                                       max="{{ (int) round($sisaAktual) }}"
                                       step="any"
                                       class="form-control fw-bold @error('jumlah_bayar') is-invalid @enderror"
                                       readonly
                                       required>
                                @error('jumlah_bayar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Metode <span class="text-danger">*</span></label>
                                <select name="metode_pembayaran" id="selectMetodeBayar" class="form-select" required>
                                    <option value="Tunai" selected>Tunai (Manual)</option>
                                    <option value="QRIS">{{ filled(config('services.midtrans.server_key')) ? 'QRIS (Otomatis)' : 'QR Demo' }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Waktu Bayar</label>
                                <input type="datetime-local" name="tanggal_bayar" value="{{ old('tanggal_bayar', now()->format('Y-m-d\TH:i')) }}" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Keterangan</label>
                                <input type="text" name="keterangan" id="inputKeteranganBayar" value="{{ old('keterangan', $isDp ? 'Pelunasan akhir setelah DP' : 'Pelunasan tagihan') }}" class="form-control">
                            </div>
                        </div>

                        <div id="qrisFlowNotice" class="d-none small mt-2" role="status"></div>
                        <button type="submit" id="btnSubmitPembayaran" class="btn btn-purple w-100">
                            <i class="bi bi-check2-circle"></i>
                            <span>Simpan Pembayaran</span>
                        </button>
                    </form>
                @endif

                @if(!$isLunas)
                    <!-- QRIS Gateway Area (Auto-generated when QRIS method selected) -->
                    <div id="qrisGatewayArea" class="d-none mt-3">
                        <div class="card kkl-card border-0">
                            <div class="card-header bg-white py-2">
                                <h6 class="mb-0 fw-bold small"><i class="bi bi-qr-code-scan text-purple me-1"></i>QRIS Pembayaran Otomatis (Midtrans)</h6>
                            </div>
                            <div class="card-body">
                                <div id="qrisGatewayCode" class="d-flex justify-content-center align-items-center mb-2"></div>
                                <div class="fw-bold text-center mb-1">Nominal: <span id="qrisGatewayAmount"></span></div>
                                <div id="qrisGatewayNote" class="small text-muted text-center mb-2"></div>
                                <div class="small text-muted text-center mb-2">Berlaku sampai: <span id="qrisGatewayExpires"></span></div>
                                <div id="qrisGatewayCountdown" class="fw-bold text-danger small text-center mb-2"></div>
                                <span class="badge bg-info text-dark d-block text-center mb-2" id="qrisGatewayBadge">Menunggu Pembayaran</span>

                                <!-- Manual cashier confirmation: explicit override with audit reason -->
                                <div id="qrisManualConfirm" class="d-none">
                                    <hr class="my-2">
                                    <div class="alert alert-info small py-2 mb-2">
                                        <i class="bi bi-info-circle me-1"></i>Sudah menerima pembayaran? Tandai selesai di sini. Nominal QRIS akan masuk ke riwayat dan sisa tagihan langsung dihitung ulang.
                                    </div>
                                    <button type="button" id="btnKonfirmasiQrisMasuk" class="btn btn-outline-success w-100">
                                        <i class="bi bi-check2-circle me-1"></i>Tandai QRIS Sudah Dibayar
                                    </button>
                                </div>

                                <div class="modal fade" id="modalKonfirmasiQris" tabindex="-1" aria-labelledby="modalKonfirmasiQrisLabel" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                                            <div class="modal-header border-0 text-white" style="background:linear-gradient(135deg,#198754,#20c997)">
                                                <div><div class="small opacity-75">KONFIRMASI PEMBAYARAN</div><h5 class="modal-title fw-bold" id="modalKonfirmasiQrisLabel"><i class="bi bi-qr-code me-2"></i>QRIS sudah dibayar?</h5></div>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="d-flex justify-content-between rounded-3 bg-light p-3 mb-3"><span class="text-muted">Nominal QRIS</span><strong class="text-success" id="modalQrisNominal">-</strong></div>
                                                <label for="alasanKonfirmasiQris" class="form-label fw-semibold">Catatan kasir <span class="text-muted fw-normal small">(opsional)</span></label>
                                                <textarea id="alasanKonfirmasiQris" class="form-control" rows="2" maxlength="300" placeholder="Opsional — contoh: dana sudah masuk ke mutasi QRIS"></textarea>
                                                <div class="form-text">Pembayaran akan dicatat ke riwayat nota dan sisa tagihan dihitung ulang. Pastikan dana benar-benar diterima.</div>
                                                <div id="errorKonfirmasiQris" class="alert alert-danger small mt-3 mb-0 d-none"></div>
                                            </div>
                                            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button type="button" id="btnLanjutKonfirmasiQris" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Tandai Sudah Dibayar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- WhatsApp Send Button (after payment confirmed) -->
                                <div id="qrisWhatsAppBtn" class="d-none mt-2">
                                    <button type="button" id="btnKirimWaQris" class="btn btn-success w-100">
                                        <i class="bi bi-whatsapp me-1"></i>Kirim QRIS &amp; Nota ke WhatsApp
                                    </button>
                                </div>

                                <div id="qrisResetBox" class="d-none mt-2">
                                    <button type="button" id="btnResetQrisFlow" class="btn btn-outline-primary w-100 btn-sm">
                                        <i class="bi bi-arrow-clockwise me-1"></i>Buat QRIS Baru / Pilih Metode Lain
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="qrisGatewayLoading" class="text-center d-none mt-3">Membuat QRIS...</div>
                    <div id="qrisGatewayError" class="alert alert-danger small py-2 mb-0 mt-2 d-none"></div>
                @endif
            </div>
        </div>

        <!-- Riwayat Pembayaran -->
        <div class="card kkl-card border-0">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-purple me-2"></i>Riwayat Pembayaran Nota Ini</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Kode &amp; Waktu</th>
                            <th>Metode</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-end pe-3">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi->pembayaran as $byr)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold small">{{ $byr->kode_pembayaran }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $byr->tanggal_bayar?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $byr->metode_pembayaran === 'QRIS' ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success' }}">
                                        {{ $byr->metode_pembayaran }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-success">{{ $byr->jumlah_bayar_formatted }}</td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('pembayaran.print-receipt', $byr->id_pembayaran) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted small">Belum ada pembayaran tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if(!$isLunas)
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radiosMode = document.querySelectorAll('input[name="mode_bayar_ui"]');
    const inputNominal = document.getElementById('inputJumlahBayar');
    const inputKet = document.getElementById('inputKeteranganBayar');
    const selectMetode = document.getElementById('selectMetodeBayar');
    const formBayar = document.getElementById('formCatatBayar');
    const submitBayar = document.getElementById('btnSubmitPembayaran');
    const linkPrint = document.getElementById('linkPrintNotaQris');
    const sisaAktual = {{ (int) round($sisaAktual) }};
    const gatewayConfigured = @json((bool) config('services.midtrans.server_key'));
    const paymentModeLocked = @json($paymentModeLocked);
    const initialAmount = @json($lockedQrisAmount);
    if (paymentModeLocked) {
        selectMetode.value = 'QRIS';
        selectMetode.disabled = true;
        if (initialAmount !== null) { inputNominal.value = initialAmount; inputNominal.readOnly = true; }
        if (submitBayar) submitBayar.disabled = true;
    }
    let dpLocked = false;
    const confirmTypeButton = document.getElementById('btnKonfirmasiTipeBayar');
    const typeChoice = document.getElementById('paymentTypeChoice');
    const initialQrisAmount = @json(session('qris_amount'));

    function updatePrintNominal(overrideAmount = null) {
        const targetAmount = overrideAmount !== null ? overrideAmount : inputNominal.value;
        if (!linkPrint || !targetAmount) return;
        const printUrl = new URL(linkPrint.href, window.location.origin);
        printUrl.searchParams.set('jumlah_bayar', targetAmount);
        linkPrint.href = printUrl.toString();
    }

    function syncMetodeBayar() {
        const isQris = selectMetode.value === 'QRIS';
        submitBayar.querySelector('span').textContent = isQris
            ? (gatewayConfigured ? 'Buat QRIS' : 'Buat QR Demo')
            : 'Simpan Pembayaran';
        submitBayar.classList.toggle('btn-success', isQris);
        submitBayar.classList.toggle('btn-purple', !isQris);
        if (!paymentModeLocked) {
            submitBayar.disabled = isQris && Boolean(typeChoice) && !paymentTypeLocked;
        }
    }

    let paymentTypeLocked = false;
    selectMetode.addEventListener('change', syncMetodeBayar);
    syncMetodeBayar();

    if (confirmTypeButton) {
        confirmTypeButton.addEventListener('click', function () {
            const mode = document.querySelector('input[name="mode_bayar_ui"]:checked')?.value || 'lunas';
            const amount = parseFloat(inputNominal.value);
            if (!Number.isFinite(amount) || amount <= 0 || amount > sisaAktual || (mode === 'dp' && amount >= sisaAktual)) {
                const notice = document.getElementById('qrisFlowNotice');
                if (notice) { notice.className = 'alert alert-danger small mt-2'; notice.textContent = mode === 'dp' ? 'Nominal DP harus lebih dari 0 dan kurang dari sisa tagihan.' : 'Nominal pelunasan tidak valid.'; }
                return;
            }
            const notice = document.getElementById('qrisFlowNotice');
            if (notice) { notice.className = 'd-none small mt-2'; notice.textContent = ''; }
            inputNominal.readOnly = true;
            paymentTypeLocked = true;
            if (typeChoice) typeChoice.classList.add('d-none');
            selectMetode.value = 'QRIS';
            selectMetode.disabled = true;
            syncMetodeBayar();
            const keteranganBayar = document.getElementById('inputKeteranganBayar');
            if (keteranganBayar) keteranganBayar.value = mode === 'dp' ? 'DP awal' : 'Lunas';
            updatePrintNominal(amount);
            document.getElementById('qrisGatewayArea')?.classList.remove('d-none');
            generateQris(amount);
        });
    }

    formBayar.addEventListener('submit', function (event) {
        if (selectMetode.value === 'QRIS') {
            event.preventDefault();
            updatePrintNominal();
            const nominal = parseFloat(inputNominal.value);
            if (nominal > 0) {
                generateQris(nominal);
            }
        }
        // Tunai: biarkan form submit normal
    });

    radiosMode.forEach(radio => radio.addEventListener('change', function () {
        if (paymentModeLocked) return;
        dpLocked = false;
        if (this.value === 'lunas') {
            inputNominal.value = sisaAktual;
            inputNominal.readOnly = true;
            inputNominal.max = sisaAktual;
            inputKet.value = 'Pelunasan tagihan';
        } else {
            inputNominal.readOnly = false;
            inputNominal.max = Math.max(1, sisaAktual - 1);
            inputNominal.value = Math.max(1000, Math.round(sisaAktual * 0.5));
            inputKet.value = 'Pembayaran DP awal';
        }
        updatePrintNominal();
    }));

    inputNominal.addEventListener('input', () => updatePrintNominal());

// ==========================================================
// QRIS Dinamis via Midtrans Gateway — Auto-generate on select
// ==========================================================
    const transaksiId = {{ $transaksi->id_transaksi }};
    const urlGenerate = '{{ route('transaksi.qris.generate', $transaksi->id_transaksi) }}';
    const urlStatus = '{{ route('transaksi.qris.status', $transaksi->id_transaksi) }}';
    const urlManualConfirm = '{{ route('transaksi.qris.manual-confirm', $transaksi->id_transaksi) }}';
    const whatsappUrl = '{{ route('transaksi.whatsapp', $transaksi->id_transaksi) }}';

    const areaQris = document.getElementById('qrisGatewayArea');
    const loadingQris = document.getElementById('qrisGatewayLoading');
    const errorQris = document.getElementById('qrisGatewayError');
    const qrCodeContainer = document.getElementById('qrisGatewayCode');
    const noteQris = document.getElementById('qrisGatewayNote');
    const elAmount = document.getElementById('qrisGatewayAmount');
    const elExpires = document.getElementById('qrisGatewayExpires');
    const elCountdown = document.getElementById('qrisGatewayCountdown');
    const elBadge = document.getElementById('qrisGatewayBadge');
    const manualConfirmDiv = document.getElementById('qrisManualConfirm');
    const btnManualConfirm = document.getElementById('btnKonfirmasiQrisMasuk');
    const modalConfirmEl = document.getElementById('modalKonfirmasiQris');
    const modalConfirm = modalConfirmEl && typeof bootstrap !== 'undefined' ? new bootstrap.Modal(modalConfirmEl) : null;
    const btnConfirmQris = document.getElementById('btnLanjutKonfirmasiQris');
    const amountConfirmEl = document.getElementById('modalQrisNominal');
    const reasonConfirmEl = document.getElementById('alasanKonfirmasiQris');
    const confirmErrorEl = document.getElementById('errorKonfirmasiQris');
    const whatsappBtnDiv = document.getElementById('qrisWhatsAppBtn');
    const btnWhatsApp = document.getElementById('btnKirimWaQris');
    const resetQrisBox = document.getElementById('qrisResetBox');
    const btnResetQris = document.getElementById('btnResetQrisFlow');

    let pollingTimer = null;
    let currentOrderId = null;
    let qrisGenerated = false;
    const existingQris = @json($qrisTerakhir);

    if (!areaQris) return;

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function showError(msg) {
        errorQris.textContent = msg;
        errorQris.classList.remove('d-none');
    }

    function hideError() {
        errorQris.classList.add('d-none');
    }

    function renderDemoQris(amount) {
        if (typeof QRCode === 'undefined') {
            showError('Library QR tidak termuat. Muat ulang halaman lalu coba lagi.');
            return;
        }

        const amountText = formatRupiah(amount);
        const demoPayload = `KURA KURA LAUNDRY | QR DEMO | Nominal ${amountText} | BUKAN QRIS PEMBAYARAN`;
        qrCodeContainer.innerHTML = '';
        new QRCode(qrCodeContainer, {
            text: demoPayload,
            width: 220,
            height: 220,
            correctLevel: QRCode.CorrectLevel.M,
        });
        elAmount.textContent = amountText;
        noteQris.textContent = 'QR contoh saja; bukan QRIS pembayaran dan tidak bisa dipakai untuk membayar.';
        elExpires.textContent = '';
        elCountdown.classList.add('d-none');
        elBadge.classList.add('d-none');
        areaQris.classList.remove('d-none');
        loadingQris.classList.add('d-none');
        hideError();
    }

    function setBadge(status) {
        elBadge.classList.remove('bg-info', 'bg-success', 'bg-danger', 'bg-warning', 'text-dark');
        switch (status) {
            case 'paid':
                elBadge.classList.add('bg-success', 'text-white');
                elBadge.textContent = 'Lunas';
                break;
            case 'expired':
                elBadge.classList.add('bg-danger', 'text-white');
                elBadge.textContent = 'Kedaluwarsa';
                break;
            case 'failed':
                elBadge.classList.add('bg-warning', 'text-dark');
                elBadge.textContent = 'Gagal';
                break;
            case 'review':
                elBadge.classList.add('bg-warning', 'text-dark');
                elBadge.textContent = 'Perlu Review (Admin)';
                break;
            default:
                elBadge.classList.add('bg-info', 'text-dark');
                elBadge.textContent = 'Menunggu Pembayaran';
        }
    }

    function updateCountdown(expiresAt) {
        if (!expiresAt) { elCountdown.textContent = ''; return; }
        const target = new Date(expiresAt).getTime();
        function tick() {
            const now = Date.now();
            const diff = Math.max(0, Math.round((target - now) / 1000));
            const m = String(Math.floor(diff / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            elCountdown.textContent = 'Sisa waktu: ' + m + ':' + s;
            if (diff <= 0) { elCountdown.textContent = 'QRIS kedaluwarsa'; stopPolling(); }
        }
        tick();
        if (window._qrisCountdownInterval) clearInterval(window._qrisCountdownInterval);
        window._qrisCountdownInterval = setInterval(tick, 1000);
    }

    function stopPolling() {
        if (pollingTimer) { clearInterval(pollingTimer); pollingTimer = null; }
    }

    function pollStatus() {
        if (!currentOrderId) return;
        fetch(urlStatus, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                if (!data || data.status === 'none') return;
                if (data.status === 'paid') {
                    setBadge('paid');
                    stopPolling();
                    // Show WhatsApp button, hide manual confirm
                    manualConfirmDiv.classList.add('d-none');
                    whatsappBtnDiv.classList.remove('d-none');
                    setTimeout(() => location.reload(), 2000);
                } else if (data.status === 'pending') {
                    setBadge('pending');
                    manualConfirmDiv.classList.remove('d-none');
                } else if (data.status === 'expired') {
                    setBadge('expired');
                    manualConfirmDiv.classList.add('d-none');
                    if (resetQrisBox) resetQrisBox.classList.remove('d-none');
                    stopPolling();
                } else if (data.status === 'failed') {
                    setBadge('failed');
                    manualConfirmDiv.classList.add('d-none');
                    if (resetQrisBox) resetQrisBox.classList.remove('d-none');
                    stopPolling();
                } else if (data.status === 'review') {
                    setBadge('review');
                }
            })
            .catch(() => {});
    }

    function generateQris(nominal) {
        hideError();
        const amount = parseFloat(nominal);
        if (!amount || amount <= 0 || amount > sisaAktual + 0.01) {
            showError('Nominal tidak valid. Maksimal: ' + formatRupiah(sisaAktual));
            return;
        }
        if (!gatewayConfigured) {
            renderDemoQris(amount);
            return;
        }
        qrCodeContainer.innerHTML = '';
        elBadge.classList.remove('d-none');
        elCountdown.classList.remove('d-none');
        areaQris.classList.add('d-none');
        loadingQris.classList.remove('d-none');
        manualConfirmDiv.classList.add('d-none');
        whatsappBtnDiv.classList.add('d-none');
        if (resetQrisBox) resetQrisBox.classList.add('d-none');
        fetch(urlGenerate, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ jumlah_bayar: amount }),
        })
        .then(r => r.json().catch(() => ({})))
        .then(data => {
            loadingQris.classList.add('d-none');
            if (!data || !data.order_id) {
                showError(data?.message || 'Gagal membuat QRIS. Silakan coba lagi.');
                return;
            }
            currentOrderId = data.order_id;
            qrisGenerated = true;
            areaQris.dataset.activeAmount = String(data.amount);
            const lockedForm = document.getElementById('formCatatBayar');
            if (lockedForm) lockedForm.classList.add('d-none');
            const lockedChoice = document.getElementById('paymentTypeChoice');
            if (lockedChoice) lockedChoice.classList.add('d-none');
            const visibleAmount = document.getElementById('inputJumlahBayar');
            if (visibleAmount) { visibleAmount.value = data.amount; visibleAmount.readOnly = true; }
            updatePrintNominal(data.amount);
            const amountConfirmation = document.getElementById('modalQrisNominal');
            if (amountConfirmation) amountConfirmation.textContent = formatRupiah(data.amount);
            qrCodeContainer.innerHTML = '';
            if (data.qr_string && typeof QRCode !== 'undefined') {
                new QRCode(qrCodeContainer, {
                    text: data.qr_string,
                    width: 220,
                    height: 220,
                    correctLevel: QRCode.CorrectLevel.M,
                });
            } else if (data.qr_url) {
                const qrImage = document.createElement('img');
                qrImage.src = data.qr_url;
                qrImage.alt = 'QRIS pembayaran Kura Kura Laundry';
                qrImage.width = 220;
                qrImage.height = 220;
                qrCodeContainer.appendChild(qrImage);
            }
            elAmount.textContent = formatRupiah(data.amount);
            noteQris.textContent = 'QRIS pembayaran resmi. Pembayaran tercatat setelah konfirmasi gateway.';
            elExpires.textContent = data.expires_at ? new Date(data.expires_at).toLocaleString('id-ID') : '-';
            elCountdown.classList.remove('d-none');
            elBadge.classList.remove('d-none');
            areaQris.classList.remove('d-none');
            whatsappBtnDiv.classList.remove('d-none');
            setBadge(data.status || 'pending');
            updateCountdown(data.expires_at);
            stopPolling();
            pollingTimer = setInterval(pollStatus, 4000);
            pollStatus();
        })
        .catch(() => {
            loadingQris.classList.add('d-none');
            showError('Terjadi kesalahan jaringan. Silakan coba lagi.');
        });
    }

    // Pulihkan QRIS aktif saat halaman dibuka kembali agar polling/WA tetap dapat dipakai.
    // Jika transaksi sudah DP (masih ada sisa tagihan) dan QRIS sebelumnya sudah paid, jangan kunci form pelunasan sisa.
    if (existingQris && (existingQris.status !== 'paid' || {{ (float) $transaksi->sisa_tagihan_aktual }} <= 0.01)) {
        currentOrderId = existingQris.order_id;
        qrisGenerated = true;
        qrCodeContainer.innerHTML = '';
        if (existingQris.qr_string && typeof QRCode !== 'undefined') {
            new QRCode(qrCodeContainer, { text: existingQris.qr_string, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
        } else if (existingQris.qr_url) {
            const image = document.createElement('img'); image.src = existingQris.qr_url; image.alt = 'QRIS pembayaran'; image.width = 220; image.height = 220; qrCodeContainer.appendChild(image);
        }
        elAmount.textContent = formatRupiah(existingQris.amount);
        areaQris.dataset.activeAmount = String(existingQris.amount);
        if (amountConfirmEl) amountConfirmEl.textContent = formatRupiah(existingQris.amount);
        const lockedForm = document.getElementById('formCatatBayar');
        if (lockedForm) lockedForm.classList.add('d-none');
        const lockedChoice = document.getElementById('paymentTypeChoice');
        if (lockedChoice) lockedChoice.classList.add('d-none');
        const visibleAmount = document.getElementById('inputJumlahBayar');
        if (visibleAmount) { visibleAmount.value = existingQris.amount; visibleAmount.readOnly = true; }
        const methodSelect = document.getElementById('selectMetodeBayar');
        if (methodSelect) methodSelect.value = 'QRIS';
        areaQris.classList.remove('d-none');
        setBadge(existingQris.status);
        const paidAmount = {{ (float) $transaksi->total_dibayar }};
        const remainingAmount = {{ (float) $transaksi->sisa_tagihan_aktual }};
        const paidShare = existingQris.status === 'paid' && Math.abs(paidAmount - Number(existingQris.amount)) <= 0.01;
        const nextSettlementAmount = existingQris.status === 'paid' && remainingAmount > 0.01;
        const summaryPaid = document.getElementById('summaryTotalDibayar');
        const summaryRemaining = document.getElementById('summarySisaTagihan');
        if (summaryPaid) summaryPaid.textContent = formatRupiah(paidAmount);
        if (summaryRemaining) summaryRemaining.textContent = formatRupiah(remainingAmount);
        if (existingQris.status === 'paid') {
            noteQris.textContent = paidShare
                ? 'Pembayaran QRIS ini sudah tercatat di riwayat nota.'
                : (nextSettlementAmount ? 'Pembayaran QRIS tercatat. Tagihan sekarang hanya menyisakan ' + formatRupiah(remainingAmount) + '.' : 'Pembayaran QRIS sudah selesai.');
            whatsappBtnDiv.classList.remove('d-none');
        } else {
            noteQris.textContent = 'QRIS resmi Midtrans. Konfirmasi pembayaran di aplikasi setelah menerima dana.';
            manualConfirmDiv.classList.remove('d-none');
            updateCountdown(existingQris.expires_at);
            pollingTimer = setInterval(pollStatus, 4000);
            pollStatus();
        }
    }

    // Auto-generate QRIS saat pilih metode QRIS
    // Jika sudah ada nominal di session (dari redirect), generate otomatis
    const nominalAwal = @json(session('qris_amount'));
    if (nominalAwal !== null) {
        const inputNominal = document.getElementById('inputJumlahBayar');
        inputNominal.value = nominalAwal;
        inputNominal.readOnly = true;
        const paymentTypeChoice = document.getElementById('paymentTypeChoice');
        if (paymentTypeChoice) paymentTypeChoice.classList.add('d-none');
        selectMetode.value = 'QRIS';
        areaQris.classList.remove('d-none');
        generateQris(nominalAwal);
    }

    if (btnResetQris) {
        btnResetQris.addEventListener('click', function () {
            stopPolling();
            currentOrderId = null;
            qrisGenerated = false;
            paymentTypeLocked = false;
            areaQris.classList.add('d-none');
            if (resetQrisBox) resetQrisBox.classList.add('d-none');
            if (formBayar) formBayar.classList.remove('d-none');
            if (typeChoice && !{{ $isDp ? 'true' : 'false' }}) {
                typeChoice.classList.remove('d-none');
            }
            if (selectMetode) {
                selectMetode.disabled = false;
                syncMetodeBayar();
            }
            if (inputNominal && !{{ $isDp ? 'true' : 'false' }}) {
                const mode = document.querySelector('input[name="mode_bayar_ui"]:checked')?.value || 'lunas';
                inputNominal.readOnly = (mode === 'lunas');
            }
        });
    }

    // Confirm cashier override in a clear modal; never use native browser alerts.
    if (btnManualConfirm && modalConfirm && btnConfirmQris) {
        btnManualConfirm.addEventListener('click', function () {
            if (!currentOrderId) return;
            confirmErrorEl?.classList.add('d-none');
            if (reasonConfirmEl) reasonConfirmEl.value = '';
            if (amountConfirmEl) amountConfirmEl.textContent = elAmount.textContent || '-';
            modalConfirm.show();
        });
        btnConfirmQris.addEventListener('click', async function () {
            const reason = reasonConfirmEl?.value.trim() || '';
            btnConfirmQris.disabled = true;
            btnConfirmQris.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan pembayaran...';
            try {
                const response = await fetch(urlManualConfirm, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                    body: JSON.stringify({order_id: currentOrderId, confirmed: true, reason})
                });
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.message || 'Konfirmasi tidak berhasil.');
                modalConfirm.hide();
                location.reload();
            } catch (error) {
                confirmErrorEl.textContent = error.message || 'Koneksi gagal. Coba lagi.';
                confirmErrorEl.classList.remove('d-none');
            } finally {
                btnConfirmQris.disabled = false;
                btnConfirmQris.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tandai Sudah Dibayar';
            }
        });
    }

    function showWaPopup(success, message) {
        const modalEl = document.getElementById('modalNotifikasiWa');
        const headerEl = document.getElementById('modalWaHeader');
        const iconEl = document.getElementById('modalWaIcon');
        const titleEl = document.getElementById('modalNotifikasiWaLabel');
        const bodyEl = document.getElementById('modalWaMessage');
        if (!modalEl || typeof bootstrap === 'undefined') {
            return;
        }
        if (headerEl) {
            headerEl.style.background = success
                ? 'linear-gradient(135deg,#198754,#20c997)'
                : 'linear-gradient(135deg,#dc3545,#e35d6a)';
        }
        if (iconEl) {
            iconEl.className = success ? 'bi bi-whatsapp me-2' : 'bi bi-exclamation-triangle-fill me-2';
        }
        if (titleEl) {
            titleEl.textContent = success ? 'WhatsApp Terkirim' : 'Gagal Mengirim WhatsApp';
        }
        if (bodyEl) {
            bodyEl.textContent = message;
        }
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    // WhatsApp Send Button Handler
    if (btnWhatsApp) {
        btnWhatsApp.addEventListener('click', function () {
            if (!currentOrderId) return;
            btnWhatsApp.disabled = true;
            btnWhatsApp.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...';
            fetch(whatsappUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ order_id: currentOrderId })
            }).then(r => r.json()).then(res => {
                btnWhatsApp.disabled = false;
                btnWhatsApp.innerHTML = '<i class="bi bi-whatsapp me-1"></i>Kirim QRIS &amp; Nota ke WhatsApp';
                if (res.success) {
                    showWaPopup(true, res.message || 'Nota dan QRIS berhasil dikirim ke WhatsApp pelanggan!');
                } else {
                    showWaPopup(false, res.message || 'Gagal mengirim pesan WhatsApp. Periksa konfigurasi Fonnte.');
                }
            }).catch(() => {
                btnWhatsApp.disabled = false;
                btnWhatsApp.innerHTML = '<i class="bi bi-whatsapp me-1"></i>Kirim QRIS &amp; Nota ke WhatsApp';
                showWaPopup(false, 'Tidak dapat terhubung ke server. Coba lagi.');
            });
        });
    }
});
</script>
@endpush
@endif

<div class="modal fade" id="modalNotifikasiWa" tabindex="-1" aria-labelledby="modalNotifikasiWaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div id="modalWaHeader" class="modal-header border-0 text-white" style="background:linear-gradient(135deg,#198754,#20c997)">
                <h6 class="modal-title fw-bold mb-0"><i id="modalWaIcon" class="bi bi-whatsapp me-2"></i><span id="modalNotifikasiWaLabel">WhatsApp Terkirim</span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p id="modalWaMessage" class="mb-0 small text-dark"></p>
            </div>
            <div class="modal-footer border-0 justify-content-center pt-0 pb-4">
                <button type="button" class="btn btn-success px-4 rounded-pill" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

@if($isLunas && $qrisTerakhir?->status === \App\Models\QrisTransaksi::STATUS_PAID)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('btnKirimWaLunas');
    if (!button) return;
    button.addEventListener('click', async function () {
        button.disabled = true;
        const modalEl = document.getElementById('modalNotifikasiWa');
        const headerEl = document.getElementById('modalWaHeader');
        const iconEl = document.getElementById('modalWaIcon');
        const titleEl = document.getElementById('modalNotifikasiWaLabel');
        const bodyEl = document.getElementById('modalWaMessage');
        const showPopup = (success, message) => {
            if (!modalEl || typeof bootstrap === 'undefined') return;
            if (headerEl) headerEl.style.background = success ? 'linear-gradient(135deg,#198754,#20c997)' : 'linear-gradient(135deg,#dc3545,#e35d6a)';
            if (iconEl) iconEl.className = success ? 'bi bi-whatsapp me-2' : 'bi bi-exclamation-triangle-fill me-2';
            if (titleEl) titleEl.textContent = success ? 'WhatsApp Terkirim' : 'Gagal Mengirim WhatsApp';
            if (bodyEl) bodyEl.textContent = message;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        };
        try {
            const response = await fetch('{{ route('transaksi.whatsapp', $transaksi->id_transaksi) }}', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
                body: JSON.stringify({order_id: @json($qrisTerakhir->order_id)})
            });
            const result = await response.json();
            showPopup(Boolean(result.success), result.message || (result.success ? 'Nota dan QRIS berhasil dikirim ke WhatsApp pelanggan!' : 'Pengiriman gagal.'));
        } catch (error) {
            showPopup(false, 'Tidak dapat terhubung ke server. Coba lagi.');
        } finally {
            button.disabled = false;
        }
    });
});
</script>
@endpush
@endif
@endsection
