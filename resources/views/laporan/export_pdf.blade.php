<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judulLaporan }} ({{ $periode['label_periode'] }}) — Kura Kura Laundry</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --kura-purple: #861E75;
        }
        body {
            font-family: 'Segoe UI', Roboto, Arial, sans-serif;
            color: #1E293B;
            background: #F1F5F9;
            padding: 1.5rem;
            font-size: 12px;
        }
        .pdf-toolbar {
            max-width: 980px;
            margin: 0 auto 1rem;
            background: #ffffff;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .pdf-sheet {
            max-width: 980px;
            margin: 0 auto;
            background: #ffffff;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border-top: 6px solid var(--kura-purple);
        }
        .table-pdf th {
            background-color: #861E75 !important;
            color: #ffffff !important;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            padding: 8px;
            border: 1px solid #CBD5E1;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .table-pdf td {
            padding: 7px 8px;
            border: 1px solid #CBD5E1;
            vertical-align: top;
        }
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #ffffff !important; padding: 0 !important; }
            .no-print { display: none !important; }
            .pdf-sheet { box-shadow: none !important; max-width: 100% !important; padding: 0 !important; border-top: none !important; }
        }
    </style>
</head>
<body>
    <div class="pdf-toolbar no-print">
        <a href="{{ route('laporan.index', ['tanggal_awal' => $periode['tanggal_awal'], 'tanggal_akhir' => $periode['tanggal_akhir'], 'tab' => $jenis]) }}"
           class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Laporan
        </a>
        <div class="d-flex gap-2">
            <button type="button" onclick="window.print()" class="btn btn-sm btn-danger px-3">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak / Simpan sebagai PDF
            </button>
        </div>
    </div>

    <div class="pdf-sheet">
        <!-- Kop Laporan Resmi -->
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('assets/images/logo.png') }}"
                     alt="Logo Kura Kura Laundry"
                     style="width: 54px; height: 54px; object-fit: contain; border-radius: 50%;">
                <div>
                    <h4 class="fw-bold mb-0" style="color: #861E75;">KURA KURA LAUNDRY</h4>
                    <div class="fw-bold text-dark fs-6">{{ $judulLaporan }}</div>
                </div>
            </div>
            <div class="text-end small">
                <div><strong>Periode Laporan:</strong> {{ $periode['label_periode'] }}</div>
                <div><strong>Tanggal Pembuatan:</strong> {{ $tanggalCetak->format('d M Y, H:i') }} WIB</div>
                <div><strong>Dicetak Oleh:</strong> {{ $pencetak }} (Owner)</div>
            </div>
        </div>

        @if ($jenis === 'transaksi')
            <div class="mb-3">
                <strong>Ringkasan:</strong> Jumlah Transaksi: <strong>{{ $data['jumlah_transaksi'] }} Nota</strong> |
                Total Nilai Transaksi: <strong>Rp {{ number_format($data['total_nilai_transaksi'], 0, ',', '.') }}</strong> |
                Total Dibayar: <strong>Rp {{ number_format($data['total_sudah_dibayar'], 0, ',', '.') }}</strong> |
                Sisa Tagihan: <strong>Rp {{ number_format($data['total_sisa_piutang'], 0, ',', '.') }}</strong>
            </div>

            <table class="table table-pdf w-100">
                <thead>
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>Nomor Nota</th>
                        <th>Tanggal Masuk</th>
                        <th>Pelanggan & WA</th>
                        <th>Rincian Layanan</th>
                        <th class="text-end">Total Tagihan</th>
                        <th class="text-end">Sudah Dibayar</th>
                        <th class="text-center">Status Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['daftar_transaksi'] as $idx => $trx)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="fw-bold">{{ $trx->no_nota }}</td>
                            <td>{{ $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d/m/Y H:i') : '-' }}</td>
                            <td>
                                <strong>{{ $trx->pelanggan->nama ?? '-' }}</strong><br>
                                {{ $trx->pelanggan->no_telepon ?? '-' }}
                            </td>
                            <td>
                                @foreach ($trx->detailTransaksi as $dt)
                                    <div>• {{ $dt->layanan->nama_layanan ?? 'Layanan' }} ({{ $dt->jumlah_formatted }} {{ strtolower($dt->layanan->satuan ?? '') }}) = {{ $dt->subtotal_formatted }}</div>
                                @endforeach
                            </td>
                            <td class="text-end fw-bold">{{ $trx->total_harga_formatted }}</td>
                            <td class="text-end">{{ $trx->total_dibayar_formatted }}</td>
                            <td class="text-center">{{ $trx->status_pembayaran_label }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-3">Tidak ada transaksi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @elseif ($jenis === 'pendapatan')
            <div class="mb-3">
                <strong>Ringkasan Penerimaan:</strong>
                Total Pendapatan Diterima: <strong>Rp {{ number_format($data['total_pendapatan_diterima'], 0, ',', '.') }}</strong>
                (Tunai: <strong>Rp {{ number_format($data['rincian_tunai'], 0, ',', '.') }}</strong> |
                QRIS: <strong>Rp {{ number_format($data['rincian_qris'], 0, ',', '.') }}</strong>) |
                Biaya Pembelian Bahan: <strong>Rp {{ number_format($data['total_biaya_pembelian_bahan'], 0, ',', '.') }}</strong> |
                Selisih Kas Sederhana: <strong>Rp {{ number_format($data['selisih_kas_sederhana'], 0, ',', '.') }}</strong>
            </div>

            <table class="table table-pdf w-100">
                <thead>
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>Kode Bukti</th>
                        <th>Tanggal Pembayaran</th>
                        <th>Nomor Nota</th>
                        <th>Nama Pelanggan</th>
                        <th class="text-center">Metode</th>
                        <th>Keterangan</th>
                        <th class="text-end">Nominal Diterima</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['daftar_pembayaran'] as $idx => $byr)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="fw-bold">{{ $byr->kode_pembayaran }}</td>
                            <td>{{ $byr->tanggal_bayar ? $byr->tanggal_bayar->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $byr->transaksi->no_nota ?? '-' }}</td>
                            <td>{{ $byr->transaksi->pelanggan->nama ?? '-' }}</td>
                            <td class="text-center">{{ $byr->metode_pembayaran }}</td>
                            <td>{{ $byr->keterangan ?: '-' }}</td>
                            <td class="text-end fw-bold">{{ $byr->jumlah_bayar_formatted }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-3">Tidak ada pembayaran yang diterima pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @elseif ($jenis === 'stok')
            <h6 class="fw-bold mb-2">1. Posisi Stok Bahan Saat Ini</h6>
            <table class="table table-pdf w-100 mb-4">
                <thead>
                    <tr>
                        <th>Nama Bahan</th>
                        <th>Kategori</th>
                        <th class="text-end">Volume Kemasan</th>
                        <th class="text-end">Ukuran 1 Tutup</th>
                        <th class="text-end">Stok Saat Ini (ml)</th>
                        <th class="text-end">Batas Minimum (ml)</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['stok_saat_ini'] as $b)
                        <tr>
                            <td class="fw-bold">{{ $b->nama_bahan }}</td>
                            <td>{{ $b->kategori }}</td>
                            <td class="text-end">{{ $b->volume_kemasan_ml_formatted }}</td>
                            <td class="text-end">{{ $b->volume_tutup_ml_formatted }}</td>
                            <td class="text-end fw-bold">{{ $b->stok_ml_formatted }}</td>
                            <td class="text-end">{{ $b->batas_minimum_ml_formatted }}</td>
                            <td class="text-center">{{ $b->status_stok_label }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <h6 class="fw-bold mb-2">2. Riwayat Pembelian Bahan pada Periode (Total Biaya: Rp {{ number_format($data['total_biaya_pembelian'], 0, ',', '.') }})</h6>
            <table class="table table-pdf w-100 mb-4">
                <thead>
                    <tr>
                        <th>Kode Pembelian</th>
                        <th>Tanggal</th>
                        <th>Nama Bahan</th>
                        <th class="text-center">Jumlah Kemasan</th>
                        <th class="text-end">Volume Masuk</th>
                        <th class="text-end">Total Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['riwayat_pembelian'] as $beli)
                        <tr>
                            <td>{{ $beli->kode_pembelian }}</td>
                            <td>{{ $beli->tanggal_pembelian ? $beli->tanggal_pembelian->format('d/m/Y H:i') : '-' }}</td>
                            <td class="fw-bold">{{ $beli->bahan->nama_bahan ?? '-' }}</td>
                            <td class="text-center">{{ $beli->jumlah_kemasan }} kemasan</td>
                            <td class="text-end">{{ $beli->total_volume_masuk_formatted }}</td>
                            <td class="text-end fw-bold">{{ $beli->total_harga_formatted }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-2">Tidak ada pembelian bahan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <h6 class="fw-bold mb-2">3. Rekap Pemakaian Bahan Pencucian pada Periode</h6>
            <table class="table table-pdf w-100">
                <thead>
                    <tr>
                        <th>Nama Bahan</th>
                        <th class="text-center">Frekuensi Pakai</th>
                        <th class="text-center">Total Siklus</th>
                        <th class="text-center">Total Tutup</th>
                        <th class="text-end">Total Volume Terpakai (ml)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['rekap_pemakaian_per_bahan'] as $pakai)
                        <tr>
                            <td class="fw-bold">{{ $pakai->nama_bahan }}</td>
                            <td class="text-center">{{ $pakai->frekuensi_pakai }}x</td>
                            <td class="text-center">{{ $pakai->total_siklus }} siklus</td>
                            <td class="text-center">{{ number_format((float) $pakai->total_tutup, 0, ',', '.') }} tutup</td>
                            <td class="text-end fw-bold">-{{ number_format((float) $pakai->total_volume_terpakai_ml, 0, ',', '.') }} ml</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-2">Tidak ada pemakaian bahan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        @elseif ($jenis === 'pelanggan')
            <table class="table table-pdf w-100">
                <thead>
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor WhatsApp</th>
                        <th>Alamat</th>
                        <th class="text-center">Jml Transaksi (Periode)</th>
                        <th class="text-end">Total Nilai Transaksi (Periode)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data['daftar_pelanggan'] as $idx => $plg)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="fw-bold">{{ $plg->nama }}</td>
                            <td>{{ $plg->no_telepon }}</td>
                            <td>{{ $plg->alamat ?: '-' }}</td>
                            <td class="text-center">{{ $plg->jumlah_transaksi_periode }}</td>
                            <td class="text-end fw-bold">Rp {{ number_format((float) ($plg->total_nilai_periode ?? 0), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-3">Belum ada data pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
