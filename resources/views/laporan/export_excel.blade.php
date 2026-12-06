<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #861E75; color: #FFFFFF; font-weight: bold; border: 1px solid #333333; padding: 6px; }
        td { border: 1px solid #666666; padding: 5px; vertical-align: top; }
        .title { font-size: 14pt; font-weight: bold; color: #861E75; }
        .meta { font-size: 10pt; color: #333333; }
    </style>
</head>
<body>
    <div>
        <div class="title">KURA KURA LAUNDRY — {{ $judulLaporan }}</div>
        <div class="meta">Periode Laporan: {{ $periode['label_periode'] }}</div>
        <div class="meta">Tanggal Pembuatan: {{ $tanggalCetak->format('d M Y, H:i') }} WIB | Dicetak Oleh: {{ $pencetak }}</div>
        <br>
    </div>

    @if ($jenis === 'transaksi')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nomor Nota</th>
                    <th>Tanggal Transaksi</th>
                    <th>Nama Pelanggan</th>
                    <th>Nomor Telepon</th>
                    <th>Total Nilai Transaksi (Rp)</th>
                    <th>Total Sudah Dibayar (Rp)</th>
                    <th>Sisa Tagihan (Rp)</th>
                    <th>Status Pembayaran</th>
                    <th>Status Pesanan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['daftar_transaksi'] as $idx => $trx)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $trx->no_nota }}</td>
                        <td>{{ $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d/m/Y H:i') : '-' }}</td>
                        <td>{{ $trx->pelanggan->nama ?? '-' }}</td>
                        <td>'{{ $trx->pelanggan->no_telepon ?? '-' }}</td>
                        <td>{{ (float) $trx->total_harga }}</td>
                        <td>{{ (float) $trx->total_dibayar }}</td>
                        <td>{{ (float) $trx->sisa_tagihan_aktual }}</td>
                        <td>{{ $trx->status_pembayaran_label }}</td>
                        <td>{{ $trx->status_pengerjaan_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif ($jenis === 'pendapatan')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Bukti Bayar</th>
                    <th>Tanggal Pembayaran</th>
                    <th>Nomor Nota</th>
                    <th>Nama Pelanggan</th>
                    <th>Metode Pembayaran</th>
                    <th>Keterangan</th>
                    <th>Nominal Diterima (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['daftar_pembayaran'] as $idx => $byr)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $byr->kode_pembayaran }}</td>
                        <td>{{ $byr->tanggal_bayar ? $byr->tanggal_bayar->format('d/m/Y H:i') : '-' }}</td>
                        <td>{{ $byr->transaksi->no_nota ?? '-' }}</td>
                        <td>{{ $byr->transaksi->pelanggan->nama ?? '-' }}</td>
                        <td>{{ $byr->metode_pembayaran }}</td>
                        <td>{{ $byr->keterangan ?: '-' }}</td>
                        <td>{{ (float) $byr->jumlah_bayar }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif ($jenis === 'stok')
        <table>
            <thead>
                <tr>
                    <th>Nama Bahan</th>
                    <th>Kategori</th>
                    <th>Volume Kemasan (ml)</th>
                    <th>Volume 1 Tutup (ml)</th>
                    <th>Stok Saat Ini (ml)</th>
                    <th>Batas Minimum (ml)</th>
                    <th>Status Stok</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['stok_saat_ini'] as $b)
                    <tr>
                        <td>{{ $b->nama_bahan }}</td>
                        <td>{{ $b->kategori }}</td>
                        <td>{{ (float) $b->volume_kemasan_ml }}</td>
                        <td>{{ (float) $b->volume_tutup_ml }}</td>
                        <td>{{ (float) $b->stok_ml }}</td>
                        <td>{{ (float) $b->batas_minimum_ml }}</td>
                        <td>{{ $b->status_stok_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <br>
        <table>
            <thead>
                <tr>
                    <th>Kode Pembelian</th>
                    <th>Tanggal Pembelian</th>
                    <th>Nama Bahan</th>
                    <th>Jumlah Kemasan</th>
                    <th>Volume Masuk (ml)</th>
                    <th>Harga Per Kemasan (Rp)</th>
                    <th>Total Pembelian (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['riwayat_pembelian'] as $beli)
                    <tr>
                        <td>{{ $beli->kode_pembelian }}</td>
                        <td>{{ $beli->tanggal_pembelian ? $beli->tanggal_pembelian->format('d/m/Y H:i') : '-' }}</td>
                        <td>{{ $beli->bahan->nama_bahan ?? '-' }}</td>
                        <td>{{ $beli->jumlah_kemasan }}</td>
                        <td>{{ (float) $beli->total_volume_masuk_ml }}</td>
                        <td>{{ (float) $beli->harga_per_kemasan }}</td>
                        <td>{{ (float) $beli->total_harga }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif ($jenis === 'pelanggan')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pelanggan</th>
                    <th>Nomor WhatsApp</th>
                    <th>Alamat</th>
                    <th>Jumlah Transaksi (Periode)</th>
                    <th>Total Nilai Transaksi Periode (Rp)</th>
                    <th>Total Seluruh Transaksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['daftar_pelanggan'] as $idx => $plg)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $plg->nama }}</td>
                        <td>'{{ $plg->no_telepon }}</td>
                        <td>{{ $plg->alamat ?: '-' }}</td>
                        <td>{{ $plg->jumlah_transaksi_periode }}</td>
                        <td>{{ (float) ($plg->total_nilai_periode ?? 0) }}</td>
                        <td>{{ $plg->jumlah_transaksi_semua }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
