@extends('layouts.app')

@section('content')
@php
    $sisaAktual = $transaksi->sisa_tagihan_aktual;
    $isDp = $transaksi->isDp();
    $isLunas = $transaksi->isLunas();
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
        <a href="{{ route('transaksi.print', $transaksi->id_transaksi) }}" target="_blank" class="btn btn-success">
            <i class="bi bi-whatsapp"></i>
            <span>Cetak / Download Nota &amp; QRIS (WA)</span>
        </a>
        <form action="{{ route('transaksi.destroy', $transaksi->id_transaksi) }}"
              method="POST"
              class="d-inline"
              data-confirm-title="Hapus Nota Transaksi"
              data-confirm-message="Apakah Anda yakin ingin menghapus nota '{{ $transaksi->no_nota }}' secara permanen?"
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
                            <div class="fw-bold small text-success">{{ $transaksi->total_dibayar_formatted }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded {{ $sisaAktual > 0 ? 'bg-danger-subtle border border-danger-subtle' : 'bg-secondary-subtle' }}">
                            <div class="text-muted" style="font-size: 0.72rem;">Sisa Tagihan</div>
                            <div class="fw-bold small {{ $sisaAktual > 0 ? 'text-danger' : 'text-secondary' }}">{{ $transaksi->sisa_tagihan_formatted }}</div>
                        </div>
                    </div>
                </div>

                @if($isLunas)
                    <div class="alert alert-success py-2 px-3 small mb-0 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-check-circle-fill me-1"></i><strong>Tagihan Sudah Lunas!</strong></span>
                        <a href="{{ route('transaksi.print', $transaksi->id_transaksi) }}" target="_blank" class="btn btn-sm btn-success">
                            <i class="bi bi-printer"></i>
                            <span>Cetak Nota</span>
                        </a>
                    </div>
                @else
                    @if($isDp)
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            <strong>Pelunasan Akhir Setelah DP:</strong> Karena sebelumnya sudah DP, pembayaran ini dikunci untuk langsung melunasi sisa tagihan <strong>{{ $transaksi->sisa_tagihan_formatted }}</strong>.
                        </div>
                    @endif

                    <form action="{{ route('pembayaran.store', $transaksi->id_transaksi) }}" method="POST" id="formCatatBayar">
                        @csrf
                        @if(!$isDp)
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Pilih Jenis Pembayaran</label>
                                <div class="btn-group w-100" role="group">
                                    <input type="radio" class="btn-check" name="mode_bayar_ui" id="mode_lunas" value="lunas" checked>
                                    <label class="btn btn-outline-success btn-sm" for="mode_lunas">Bayar Lunas ({{ $transaksi->sisa_tagihan_formatted }})</label>

                                    <input type="radio" class="btn-check" name="mode_bayar_ui" id="mode_dp" value="dp">
                                    <label class="btn btn-outline-warning btn-sm text-dark" for="mode_dp">DP Bebas</label>
                                </div>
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
                                    <option value="QRIS" @selected(old('metode_pembayaran', 'QRIS') === 'QRIS')>QRIS Otomatis</option>
                                    <option value="Tunai" @selected(old('metode_pembayaran') === 'Tunai')>Tunai (Cash)</option>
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

                        <!-- Kotak QRIS Dinamis Otomatis -->
                        <div id="boxQrisDinamis" class="border rounded-3 p-3 text-center bg-light mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-purple text-white"><i class="bi bi-qr-code-scan me-1"></i>QRIS DINAMIS OTOMATIS</span>
                                <span class="small fw-bold text-purple" id="labelNominalQris">{{ $transaksi->sisa_tagihan_formatted }}</span>
                            </div>
                            <div id="qrisCanvasContainer" class="d-inline-block bg-white p-2 rounded border my-1"></div>
                            <div class="text-muted" style="font-size: 0.74rem;">
                                Pelanggan cukup scan QRIS ini — <strong>nominal langsung muncul otomatis</strong> tanpa mengetik angka.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-purple w-100">
                            <i class="bi bi-check2-circle"></i>
                            <span>Simpan Pembayaran</span>
                        </button>
                    </form>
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
    const sisaAktual = {{ (int) round($sisaAktual) }};
    const noNota = @json($transaksi->no_nota);

    const inputNominal = document.getElementById('inputJumlahBayar');
    const selectMetode = document.getElementById('selectMetodeBayar');
    const inputKet = document.getElementById('inputKeteranganBayar');
    const boxQris = document.getElementById('boxQrisDinamis');
    const labelNominalQris = document.getElementById('labelNominalQris');
    const qrisContainer = document.getElementById('qrisCanvasContainer');
    const radiosMode = document.querySelectorAll('input[name="mode_bayar_ui"]');

    function crc16Ccitt(str) {
        let crc = 0xFFFF;
        for (let i = 0; i < str.length; i++) {
            crc ^= (str.charCodeAt(i) << 8);
            for (let b = 0; b < 8; b++) {
                crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) & 0xFFFF : (crc << 1) & 0xFFFF;
            }
        }
        return crc.toString(16).toUpperCase().padStart(4, '0');
    }

    function tlv(tag, val) {
        const len = String(val.length).padStart(2, '0');
        return `${tag}${len}${val}`;
    }

    function buildDynamicQris(amount, ref) {
        const cleanRef = (ref || 'KKL').replace(/[^A-Za-z0-9-]/g, '').substring(0, 20);
        const body = '000201010212'
            + tlv('26', tlv('00', 'ID.CO.KURAKURALAUNDRY.WWW') + tlv('01', '936009143106030410') + tlv('02', 'KKL-SUBANG-001'))
            + '520472105303360'
            + tlv('54', String(Math.max(1, Math.round(amount))))
            + '5802ID'
            + tlv('59', 'KURA KURA LAUNDRY')
            + tlv('60', 'SUBANG')
            + tlv('61', '41211')
            + tlv('62', tlv('01', cleanRef))
            + '6304';
        return body + crc16Ccitt(body);
    }

    function renderQris() {
        const nominal = Math.max(1, Math.round(parseFloat(inputNominal.value || sisaAktual)));
        labelNominalQris.textContent = 'Rp ' + nominal.toLocaleString('id-ID');
        qrisContainer.innerHTML = '';
        if (typeof QRCode !== 'undefined') {
            new QRCode(qrisContainer, {
                text: buildDynamicQris(nominal, noNota),
                width: 165,
                height: 165,
                colorDark: '#273036',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }

    function syncVisibility() {
        if (selectMetode.value === 'QRIS') {
            boxQris.classList.remove('d-none');
            renderQris();
        } else {
            boxQris.classList.add('d-none');
        }
    }

    radiosMode.forEach(r => {
        r.addEventListener('change', function () {
            if (this.value === 'lunas') {
                inputNominal.value = sisaAktual;
                inputNominal.readOnly = true;
                inputNominal.max = sisaAktual;
                inputKet.value = 'Pelunasan tagihan';
            } else {
                inputNominal.readOnly = false;
                inputNominal.max = Math.max(1, sisaAktual - 1);
                inputNominal.value = Math.max(1000, Math.round(sisaAktual * 0.5));
                inputNominal.focus();
                inputKet.value = 'Pembayaran DP awal';
            }
            renderQris();
        });
    });

    inputNominal.addEventListener('input', renderQris);
    selectMetode.addEventListener('change', syncVisibility);

    syncVisibility();
});
</script>
@endpush
@endif
@endsection
