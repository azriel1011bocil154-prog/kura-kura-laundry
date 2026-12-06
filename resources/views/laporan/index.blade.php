@extends('layouts.app')

@section('content')
@php
    $queryExport = [
        'tanggal_awal'  => $periode['tanggal_awal'],
        'tanggal_akhir' => $periode['tanggal_akhir'],
    ];
@endphp

<!-- 1. Filter Periode & Tombol Export Ringkas -->
<div class="card kkl-card border-0 mb-3">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end justify-content-between">
            <div class="col-12 col-lg-7">
                <form action="{{ route('laporan.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_awal" value="{{ $periode['tanggal_awal'] }}" class="form-control">
                    </div>
                    <div class="col-6 col-sm-4">
                        <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_akhir" value="{{ $periode['tanggal_akhir'] }}" class="form-control">
                    </div>
                    <div class="col-12 col-sm-4 d-flex gap-2">
                        <button type="submit" class="btn btn-purple w-100">
                            <i class="bi bi-funnel"></i>
                            <span>Tampilkan</span>
                        </button>
                        <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary" title="Reset Bulan Ini">Reset</a>
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg-5 d-flex flex-wrap justify-content-lg-end gap-2">
                <a href="{{ route('laporan.export', array_merge(['jenis' => 'transaksi', 'format' => 'pdf'], $queryExport)) }}" target="_blank" class="btn btn-outline-danger">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>Cetak / PDF Transaksi</span>
                </a>
                <a href="{{ route('laporan.export', array_merge(['jenis' => 'pendapatan', 'format' => 'excel'], $queryExport)) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel"></i>
                    <span>Export Excel (.xls)</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- 2. Empat Kartu Ringkasan Eksekutif -->
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small mb-1">Total Nilai Transaksi ({{ $laporanTransaksi['jumlah_transaksi'] }} Nota)</div>
                <div class="fw-bold fs-5 text-dark">Rp {{ number_format($laporanTransaksi['total_nilai_transaksi'], 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">Periode {{ $periode['label_periode'] }}</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small mb-1">Kas Masuk Diterima (Lunas + DP)</div>
                <div class="fw-bold fs-5 text-success">Rp {{ number_format($laporanPendapatan['total_pendapatan_diterima'], 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">
                    Tunai: Rp {{ number_format($laporanPendapatan['rincian_tunai'], 0, ',', '.') }} • QRIS: Rp {{ number_format($laporanPendapatan['rincian_qris'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small mb-1">Sisa Piutang Belum Lunas</div>
                <div class="fw-bold fs-5 {{ $laporanTransaksi['total_sisa_piutang'] > 0 ? 'text-danger' : 'text-dark' }}">Rp {{ number_format($laporanTransaksi['total_sisa_piutang'], 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">
                    Belum Bayar: {{ $laporanPendapatan['jumlah_belum_dibayar'] }} • DP: {{ $laporanPendapatan['jumlah_status_dp'] }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kkl-card border-0 h-100">
            <div class="card-body py-3">
                <div class="text-muted small mb-1">Belanja Bahan &amp; Kas Bersih</div>
                <div class="fw-bold fs-5 text-purple">Rp {{ number_format($laporanPendapatan['selisih_kas_sederhana'], 0, ',', '.') }}</div>
                <div class="small text-muted mt-1">
                    Belanja Bahan: Rp {{ number_format($laporanPendapatan['total_biaya_pembelian_bahan'], 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3. Grafik Tren Pendapatan & Ringkasan Layanan Terlaris -->
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-7">
        <div class="card kkl-card border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-graph-up-arrow text-purple me-2"></i>Tren Kas Masuk Harian</h6>
                <span class="badge bg-purple-soft text-purple">{{ $periode['label_periode'] }}</span>
            </div>
            <div class="card-body">
                <div style="height: 250px;">
                    <canvas id="chartPendapatanRingkas"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card kkl-card border-0 h-100">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-award text-purple me-2"></i>Rekap Layanan Terlaris</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Layanan</th>
                            <th class="text-center">Order</th>
                            <th class="text-center">Kuantitas</th>
                            <th class="text-end pe-3">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(collect($laporanLayanan['daftar_layanan_populer'])->take(7) as $lyn)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold small">{{ $lyn->nama_layanan }}</div>
                                    <span class="text-muted" style="font-size: 0.72rem;">{{ $lyn->kategori_harga }}</span>
                                </td>
                                <td class="text-center small fw-semibold">{{ $lyn->jumlah_pemesanan }}x</td>
                                <td class="text-center small">{{ number_format((float) $lyn->total_kuantitas, 0, ',', '.') }} {{ $lyn->satuan }}</td>
                                <td class="text-end pe-3 small fw-bold text-purple">Rp {{ number_format((float) $lyn->total_nilai_layanan, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted small">Belum ada data layanan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- 4. Tabel Detail Transaksi & Pembayaran Periode Ini -->
<div class="card kkl-card border-0 mb-3">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="mb-0 fw-bold"><i class="bi bi-receipt text-purple me-2"></i>Rincian Transaksi &amp; Pembayaran ({{ $laporanTransaksi['jumlah_transaksi'] }} Nota)</h6>
        <a href="{{ route('laporan.export', array_merge(['jenis' => 'transaksi', 'format' => 'excel'], $queryExport)) }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-download"></i>
            <span>Unduh Tabel Transaksi (.xls)</span>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">No. Nota &amp; Waktu</th>
                    <th>Pelanggan</th>
                    <th>Rincian Layanan</th>
                    <th class="text-end">Total Nota</th>
                    <th class="text-end">Sudah Dibayar</th>
                    <th class="text-end">Sisa</th>
                    <th class="text-center">Bayar</th>
                    <th class="text-center pe-3">Pesanan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporanTransaksi['daftar_transaksi'] as $trx)
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="fw-bold text-purple text-decoration-none">{{ $trx->no_nota }}</a>
                            <div class="text-muted small">{{ $trx->tanggal_transaksi?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold small">{{ $trx->pelanggan->nama ?? '-' }}</div>
                            <div class="text-muted small">{{ $trx->pelanggan->no_telepon ?? '-' }}</div>
                        </td>
                        <td class="small">
                            @foreach($trx->detailTransaksi as $dt)
                                <div>• {{ $dt->nama_layanan_display }} ({{ $dt->jumlah_formatted }} {{ $dt->satuan_display }})</div>
                            @endforeach
                        </td>
                        <td class="text-end fw-bold small">{{ $trx->total_harga_formatted }}</td>
                        <td class="text-end text-success small fw-semibold">{{ $trx->total_dibayar_formatted }}</td>
                        <td class="text-end {{ $trx->sisa_tagihan_aktual > 0 ? 'text-danger fw-bold' : 'text-muted' }} small">{{ $trx->sisa_tagihan_formatted }}</td>
                        <td class="text-center">
                            <span class="badge bg-{{ $trx->status_pembayaran_badge_color }}-subtle text-{{ $trx->status_pembayaran_badge_color === 'warning' ? 'dark' : $trx->status_pembayaran_badge_color }}">
                                {{ $trx->status_pembayaran }}
                            </span>
                        </td>
                        <td class="text-center pe-3">
                            <span class="badge bg-{{ $trx->status_pesanan_badge_color }}-subtle text-{{ $trx->status_pesanan_badge_color === 'warning' ? 'dark' : $trx->status_pesanan_badge_color }}">
                                {{ $trx->status_pesanan }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted small">Tidak ada transaksi pada rentang tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($laporanTransaksi['daftar_transaksi']) > 0)
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="3" class="ps-3">TOTAL PERIODE INI</td>
                        <td class="text-end">Rp {{ number_format($laporanTransaksi['total_nilai_transaksi'], 0, ',', '.') }}</td>
                        <td class="text-end text-success">Rp {{ number_format($laporanTransaksi['total_sudah_dibayar'], 0, ',', '.') }}</td>
                        <td class="text-end text-danger">Rp {{ number_format($laporanTransaksi['total_sisa_piutang'], 0, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<!-- 5. Ringkasan Stok & Pembelian Bahan -->
<div class="card kkl-card border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold"><i class="bi bi-box-seam text-purple me-2"></i>Ringkasan Stok &amp; Pemakaian Bahan Operasional</h6>
        <a href="{{ route('laporan.export', array_merge(['jenis' => 'stok', 'format' => 'pdf'], $queryExport)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-printer"></i>
            <span>Cetak Laporan Stok</span>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Nama Bahan</th>
                    <th>Kategori</th>
                    <th class="text-end">Sisa Stok (ml)</th>
                    <th class="text-end">Batas Minimum</th>
                    <th class="text-center pe-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporanStok['stok_saat_ini'] as $bhn)
                    <tr>
                        <td class="ps-3 fw-semibold">{{ $bhn->nama_bahan }}</td>
                        <td class="text-muted small">{{ $bhn->kategori }}</td>
                        <td class="text-end fw-bold">{{ number_format((float) $bhn->stok_ml, 0, ',', '.') }} ml</td>
                        <td class="text-end text-muted small">{{ number_format((float) $bhn->batas_minimum_ml, 0, ',', '.') }} ml</td>
                        <td class="text-center pe-3">
                            <span class="badge {{ $bhn->isStokMenipis() ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }}">
                                {{ $bhn->isStokMenipis() ? 'Stok Menipis' : 'Normal' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-3 text-muted small">Belum ada data bahan operasional.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('chartPendapatanRingkas');
    if (!ctx || typeof Chart === 'undefined') return;

    const labels = @json($grafikData['pendapatan_harian']['labels'] ?? []);
    const values = @json($grafikData['pendapatan_harian']['values'] ?? []);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels.length ? labels : ['Belum Ada Data'],
            datasets: [{
                label: 'Kas Masuk (Rp)',
                data: values.length ? values : [0],
                backgroundColor: 'rgba(134, 30, 117, 0.78)',
                borderColor: '#861E75',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
});
</script>
@endpush
