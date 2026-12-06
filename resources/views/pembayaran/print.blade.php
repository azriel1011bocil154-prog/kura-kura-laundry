<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi {{ $pembayaran->kode_pembayaran }} — Kura Kura Laundry</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4eef6; font-family: 'Inter', sans-serif; color: #273036; }
        .receipt-toolbar { max-width: 440px; margin: 18px auto 12px; }
        .receipt-card {
            max-width: 440px; margin: 0 auto 30px; background: #fff;
            border-radius: 14px; box-shadow: 0 10px 28px rgba(134,30,117,0.12);
            border: 1px solid #eadcef; overflow: hidden;
        }
        .receipt-header {
            background: linear-gradient(135deg, #861E75 0%, #631356 100%);
            color: #fff; padding: 16px 20px; text-align: center;
        }
        .dashed-line { border-top: 1px dashed #cbd5e1; margin: 12px 0; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt-card { box-shadow: none; border: none; margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="receipt-toolbar no-print d-flex justify-content-between align-items-center px-2">
    <a href="{{ route('transaksi.show', $transaksi->id_transaksi) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
    <div class="d-flex gap-2">
        <button type="button" id="btnDownloadKuitansi" class="btn btn-sm btn-success">
            <i class="bi bi-download me-1"></i>Download PNG (WA)
        </button>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-dark">
            <i class="bi bi-printer me-1"></i>Cetak
        </button>
    </div>
</div>

<div class="receipt-card" id="areaKuitansi">
    <div class="receipt-header">
        <h6 class="mb-0 fw-bold">BUTI PEMBAYARAN • KURA KURA LAUNDRY</h6>
        <div class="small opacity-75">{{ $pembayaran->kode_pembayaran }}</div>
    </div>
    <div class="p-3 small">
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">No. Nota</span>
            <span class="fw-bold">{{ $transaksi->no_nota }}</span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Pelanggan</span>
            <span class="fw-semibold">{{ $transaksi->pelanggan->nama ?? '-' }}</span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Waktu Bayar</span>
            <span>{{ $pembayaran->tanggal_bayar?->format('d/m/Y H:i') }}</span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Metode</span>
            <span class="fw-semibold">{{ $pembayaran->metode_pembayaran }}</span>
        </div>
        <div class="dashed-line"></div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Nominal Dibayar</span>
            <span class="fw-bold fs-5 text-success">{{ $pembayaran->jumlah_bayar_formatted }}</span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Jenis Pembayaran</span>
            <span class="fw-semibold badge bg-{{ ($pembayaran->keterangan && str_contains($pembayaran->keterangan, 'DP')) ? 'warning' : 'success' }} text-white px-2 py-1" style="font-size: 0.75rem;">
                {{ $pembayaran->keterangan ?: ($transaksi->pembayaran->first()->id_pembayaran == $pembayaran->id_pembayaran ? 'DP / Pembayaran Awal' : 'Pelunasan') }}
            </span>
        </div>
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Sisa Tagihan Nota</span>
            <span class="fw-semibold">{{ $transaksi->sisa_tagihan_formatted }}</span>
        </div>
        <div class="d-flex justify-content-between">
            <span class="text-muted">Status Nota</span>
            <span class="badge bg-{{ $transaksi->status_pembayaran_badge_color }}">{{ $transaksi->status_pembayaran }}</span>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
document.getElementById('btnDownloadKuitansi')?.addEventListener('click', function () {
    const el = document.getElementById('areaKuitansi');
    html2canvas(el, { scale: 2, backgroundColor: '#ffffff' }).then(function (canvas) {
        const a = document.createElement('a');
        a.download = 'Kuitansi-{{ $pembayaran->kode_pembayaran }}.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    });
});
</script>
</body>
</html>
