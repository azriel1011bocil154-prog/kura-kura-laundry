<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota {{ $transaksi->no_nota }} — Kura Kura Laundry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4eef6;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #273036;
        }
        .receipt-toolbar {
            max-width: 440px;
            margin: 18px auto 12px;
        }
        .receipt-card {
            max-width: 440px;
            margin: 0 auto 30px;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 10px 28px rgba(134, 30, 117, 0.12);
            overflow: hidden;
            border: 1px solid #eadcef;
        }
        .receipt-header {
            background: linear-gradient(135deg, #861E75 0%, #631356 100%);
            color: #ffffff;
            padding: 18px 20px;
            text-align: center;
        }
        .receipt-header img {
            width: 54px;
            height: 54px;
            object-fit: contain;
            background: #fff;
            border-radius: 50%;
            padding: 4px;
            margin-bottom: 6px;
        }
        .receipt-body {
            padding: 18px 20px;
        }
        .dashed-line {
            border-top: 1px dashed #cbd5e1;
            margin: 12px 0;
        }
        .item-row {
            padding: 6px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .item-row:last-child {
            border-bottom: none;
        }
        .qris-box {
            background: #fdf8fc;
            border: 1.5px dashed #861E75;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            margin-top: 12px;
        }
        @media print {
            body { background: #ffffff; }
            .no-print { display: none !important; }
            .receipt-card {
                box-shadow: none;
                border: none;
                margin: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
@php
    $sisaAktual = $transaksi->sisa_tagihan_aktual;
@endphp

<div class="receipt-toolbar no-print d-flex flex-wrap justify-content-between align-items-center gap-2 px-2">
    @if(empty($isPublicCustomerView))
        <a href="{{ route('transaksi.show', $transaksi->id_transaksi) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    @else
        <span class="small fw-semibold text-muted"><i class="bi bi-shield-check text-success me-1"></i>Nota Resmi Pelanggan</span>
    @endif
    <div class="d-flex gap-2">
        <button type="button" id="btnDownloadNotaWa" class="btn btn-sm btn-success">
            <i class="bi bi-download me-1"></i>Download Nota (PNG untuk WA)
        </button>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-dark">
            <i class="bi bi-printer me-1"></i>Cetak / PDF
        </button>
    </div>
</div>

<div class="receipt-card" id="areaNotaCetak">
    <div class="receipt-header">
        <img src="{{ asset('assets/images/logo.png') }}" alt="Kura Kura Laundry" onerror="this.style.display='none'">
        <h5 class="mb-0 fw-bold">KURA KURA LAUNDRY</h5>
        <div class="small opacity-75">Subang, Jawa Barat • Layanan Laundry Profesional</div>
        <div class="mt-2">
            <span class="badge bg-white text-dark fw-bold px-3 py-1">{{ $transaksi->no_nota }}</span>
        </div>
    </div>

    <div class="receipt-body">
        <div class="row small g-1">
            <div class="col-5 text-muted">Pelanggan</div>
            <div class="col-7 text-end fw-semibold">{{ $transaksi->pelanggan->nama ?? '-' }}</div>

            <div class="col-5 text-muted">No. WhatsApp</div>
            <div class="col-7 text-end">{{ $transaksi->pelanggan->no_telepon ?? '-' }}</div>

            <div class="col-5 text-muted">Waktu Masuk</div>
            <div class="col-7 text-end">{{ $transaksi->tanggal_transaksi?->format('d/m/Y H:i') }}</div>

            <div class="col-5 text-muted">Kasir</div>
            <div class="col-7 text-end">{{ $transaksi->user->name ?? '-' }}</div>
        </div>

        <div class="dashed-line"></div>
        <div class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 0.72rem;">Rincian Layanan & Jadwal Ambil</div>

        @foreach($transaksi->detailTransaksi as $dt)
            @php $jadwalItem = $dt->estimasi_selesai ?? $transaksi->estimasi_selesai; @endphp
            <div class="item-row small">
                <div class="d-flex justify-content-between fw-semibold">
                    <span>{{ $dt->layanan->nama_layanan ?? 'Layanan' }} ({{ $dt->layanan->kategori_harga ?? '-' }})</span>
                    <span>{{ $dt->subtotal_formatted }}</span>
                </div>
                <div class="d-flex justify-content-between text-muted" style="font-size: 0.76rem;">
                    <span>{{ $dt->jumlah_formatted }} {{ $dt->layanan->satuan ?? '' }} x {{ $dt->harga_satuan_formatted }}</span>
                    <span class="text-dark fw-medium"><i class="bi bi-clock me-1"></i>Ambil: {{ $jadwalItem?->format('d/m/Y H:i') }}</span>
                </div>
            </div>
        @endforeach

        <div class="dashed-line"></div>

        <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Total Tagihan</span>
            <span class="fw-bold fs-6">{{ $transaksi->total_harga_formatted }}</span>
        </div>
        <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Sudah Dibayar</span>
            <span class="text-success fw-semibold">{{ $transaksi->total_dibayar_formatted }}</span>
        </div>

        @if($transaksi->pembayaran->count() > 1 || ($transaksi->pembayaran->count() == 1 && $transaksi->pembayaran->first()->keterangan))
            <div class="dashed-line"></div>
            <div class="small fw-bold text-uppercase text-muted mb-1" style="font-size: 0.72rem;">Rincian Pembayaran</div>
            @foreach($transaksi->pembayaran as $byr)
                <div class="item-row small">
                    <div class="d-flex justify-content-between">
                        <span>{{ $byr->keterangan ?? ($loop->first ? 'Pembayaran Awal' : 'Pelunasan') }} <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">{{ $byr->metode_pembayaran }}</span></span>
                        <span class="fw-semibold">{{ $byr->jumlah_bayar_formatted }}</span>
                    </div>
                    <div class="d-flex justify-content-between text-muted" style="font-size: 0.7rem;">
                        <span>{{ $byr->kode_pembayaran }} • {{ $byr->tanggal_bayar?->format('d/m/Y H:i') }}</span>
                        <span>{{ $byr->user->name ?? '-' }}</span>
                    </div>
                </div>
            @endforeach
        @endif

        <div class="d-flex justify-content-between small mb-2">
            <span class="text-muted">Sisa Tagihan</span>
            <span class="fw-bold {{ $sisaAktual > 0 ? 'text-danger' : 'text-secondary' }}">{{ $transaksi->sisa_tagihan_formatted }}</span>
        </div>

        @if(($hasJumlahBayar || $qrisAktif) && $nominalQris > 0 && $nominalQris < $sisaAktual)
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Tagihan QRIS Saat Ini</span>
                <span class="fw-bold" style="color: #861E75;">Rp {{ number_format($nominalQris, 0, ',', '.') }}</span>
            </div>
            <div class="d-flex justify-content-between small mb-2">
                <span class="text-muted">Sisa Setelah QRIS Ini</span>
                <span class="fw-semibold text-dark">Rp {{ number_format(max(0, $sisaAktual - $nominalQris), 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded small">
            <span class="text-muted">Status Pembayaran</span>
            <span class="badge bg-{{ $transaksi->status_pembayaran_badge_color }}">{{ strtoupper($transaksi->status_pembayaran) }}</span>
        </div>

        @php
            $statusNotaCetak = $transaksi->status_pembayaran_label;
        @endphp
        @if($statusNotaCetak === \App\Models\Transaksi::BAYAR_LUNAS)
            <div class="text-center mt-3 p-2 rounded bg-success-subtle text-success small fw-semibold">
                <i class="bi bi-patch-check-fill me-1"></i>LUNAS — Terima kasih atas kepercayaan Anda!
            </div>
        @elseif($hasJumlahBayar || $qrisAktif)
            <div class="qris-box">
                @if($isDemoQris)
                    <div class="fw-bold small text-warning-emphasis">
                        <i class="bi bi-info-circle me-1"></i>QR DEMO — BUKAN PEMBAYARAN
                    </div>
                    <div class="small text-muted mb-2" style="font-size: 0.74rem;">
                        Nominal contoh <strong>Rp {{ number_format($nominalQris, 0, ',', '.') }}</strong>; tidak dapat dipindai untuk membayar.
                    </div>
                @else
                    <div class="fw-bold small" style="color: #861E75;">
                        <i class="bi bi-qr-code-scan me-1"></i>SCAN QRIS PEMBAYARAN
                    </div>
                    <div class="small text-muted mb-2" style="font-size: 0.74rem;">
                        Nominal <strong>Rp {{ number_format($nominalQris, 0, ',', '.') }}</strong>
                    </div>
                @endif
                @if($qrisUrl)
                    <img src="{{ $qrisUrl }}" alt="QRIS pembayaran Kura Kura Laundry" width="165" height="165">
                @elseif($qrisPayload)
                    <div id="notaQrisCode" class="d-inline-flex justify-content-center align-items-center bg-white p-2 rounded border"></div>
                @else
                    <div class="alert alert-warning small mb-0">QR pembayaran belum dibuat. Kembali ke nota dan buat QRIS sebelum mengunduh nota.</div>
                @endif
                <div class="small text-muted mt-1" style="font-size: 0.7rem;">
                    KURA KURA LAUNDRY • Ref: {{ $transaksi->no_nota }}
                </div>
            </div>
        @else
            <div class="qris-box">
                @if($transaksi->isDp())
                    <div class="fw-bold small text-warning-emphasis">DP TERCATAT — BELUM LUNAS</div>
                    <div class="small text-muted">Sisa tagihan Rp {{ number_format($sisaAktual, 0, ',', '.') }} harus dilunasi sebelum cucian diambil.</div>
                @else
                    <div class="fw-bold small text-danger">BELUM BAYAR</div>
                    <div class="small text-muted">Tagihan Rp {{ number_format($sisaAktual, 0, ',', '.') }} belum dibayar. Harap melunasi sebelum pengambilan.</div>
                @endif
            </div>
        @endif

        <div class="text-center text-muted mt-3" style="font-size: 0.72rem;">
            Harap membawa nota digital/cetak ini saat pengambilan cucian.<br>
            Cucian dengan estimasi berbeda dapat diambil sesuai jadwal masing-masing.
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrisEl = document.getElementById('notaQrisCode');
    if (qrisEl && typeof QRCode !== 'undefined') {
        new QRCode(qrisEl, {
            text: @json($qrisPayload),
            width: 165,
            height: 165,
            colorDark: '#273036',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }

    const btnDownload = document.getElementById('btnDownloadNotaWa');
    const areaNota = document.getElementById('areaNotaCetak');
    if (btnDownload && areaNota) {
        btnDownload.addEventListener('click', function () {
            btnDownload.disabled = true;
            const originalHtml = btnDownload.innerHTML;
            btnDownload.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan PNG...';

            html2canvas(areaNota, { scale: 2, useCORS: true, backgroundColor: '#ffffff' }).then(function (canvas) {
                const link = document.createElement('a');
                link.download = 'Nota-{{ $transaksi->no_nota }}.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
                btnDownload.disabled = false;
                btnDownload.innerHTML = originalHtml;
            }).catch(function () {
                btnDownload.disabled = false;
                btnDownload.innerHTML = originalHtml;
                window.print();
            });
        });
    }
});
</script>
</body>
</html>
