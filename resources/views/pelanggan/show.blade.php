@extends('layouts.app')

@section('content')
    <!-- Baris Navigasi Atas -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <a href="{{ route('pelanggan.index') }}" class="btn btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pelanggan
        </a>

        <div class="d-flex gap-2">
            <a href="{{ route('transaksi.create', ['id_pelanggan' => $pelanggan->id_pelanggan]) }}" class="btn btn-outline-purple">
                <i class="bi bi-plus-circle me-1"></i> Buat Transaksi untuk Pelanggan Ini
            </a>
            <a href="{{ route('pelanggan.edit', $pelanggan->id_pelanggan) }}" class="btn btn-purple">
                <i class="bi bi-pencil-square me-1"></i> Edit Pelanggan
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Kartu Profil Informasi Pelanggan -->
        <div class="col-lg-4">
            <div class="kura-card p-4 h-100">
                <div class="text-center pb-3 mb-3 border-bottom">
                    <div class="rounded-circle bg-purple text-white d-flex align-items-center justify-content-center fw-bold mx-auto mb-3 shadow-sm"
                         style="width: 68px; height: 68px; font-size: 1.65rem;">
                        {{ strtoupper(substr($pelanggan->nama, 0, 1)) }}
                    </div>
                    <span class="badge bg-purple-soft mb-1">
                        ID #PLG-{{ str_pad((string) $pelanggan->id_pelanggan, 4, '0', STR_PAD_LEFT) }}
                    </span>
                    <h5 class="fw-bold text-dark mb-0">{{ $pelanggan->nama }}</h5>
                    <small class="text-muted">Pelanggan Kura Kura Laundry</small>
                </div>

                <!-- Detail Kontak & Alamat -->
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="small text-muted mb-1">
                            <i class="bi bi-whatsapp text-success me-1"></i> Nomor Telepon / WhatsApp
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="fw-semibold text-dark">{{ $pelanggan->no_telepon }}</span>
                            <a href="{{ $pelanggan->whatsapp_link }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-sm btn-success-subtle text-success fw-semibold">
                                <i class="bi bi-chat-dots-fill me-1"></i> Hubungi WA
                            </a>
                        </div>
                    </div>

                    <div>
                        <div class="small text-muted mb-1">
                            <i class="bi bi-geo-alt-fill text-purple me-1"></i> Alamat Pelanggan
                        </div>
                        <div class="p-3 rounded-3 bg-light border small text-secondary">
                            @if (!empty($pelanggan->alamat))
                                {{ $pelanggan->alamat }}
                            @else
                                <span class="fst-italic text-muted">Alamat belum dicantumkan.</span>
                            @endif
                        </div>
                    </div>

                    <div class="pt-2 border-top small text-muted d-flex flex-column gap-1">
                        <div class="d-flex justify-content-between">
                            <span>Terdaftar sejak:</span>
                            <strong class="text-dark">{{ $pelanggan->created_at ? $pelanggan->created_at->format('d M Y, H:i') : '-' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Terakhir diperbarui:</span>
                            <strong class="text-dark">{{ $pelanggan->updated_at ? $pelanggan->updated_at->format('d M Y, H:i') : '-' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Riwayat Transaksi Pelanggan -->
        <div class="col-lg-8">
            <div class="kura-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">Riwayat Transaksi Pelanggan</h5>
                        <small class="text-muted">Daftar seluruh cucian yang pernah dipesan oleh {{ $pelanggan->nama }}</small>
                    </div>
                    <span class="badge bg-purple-soft">
                        {{ $riwayatTransaksi->count() }} Transaksi
                    </span>
                </div>

                @if ($transaksiTersedia && $riwayatTransaksi->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-kura mb-0">
                            <thead>
                                <tr>
                                    <th>No. Nota</th>
                                    <th>Tanggal Masuk</th>
                                    <th>Estimasi Selesai</th>
                                    <th>Total Harga</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($riwayatTransaksi as $trx)
                                    <tr>
                                        <td class="fw-bold text-purple">{{ $trx->no_nota }}</td>
                                        <td>{{ $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d M Y, H:i') : '-' }}</td>
                                        <td>{{ $trx->estimasi_selesai ? $trx->estimasi_selesai->format('d M Y, H:i') : '-' }}</td>
                                        <td class="fw-bold">{{ $trx->total_harga_formatted }}</td>
                                        <td>
                                            <span class="badge bg-purple-soft">{{ $trx->status_pengerjaan_label }}</span>
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('transaksi.show', $trx->id_transaksi) }}"
                                               class="btn btn-sm btn-light border text-purple"
                                               title="Lihat Detail Nota">
                                                <i class="bi bi-eye-fill"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-5">
                        <div class="stat-icon-box bg-purple-soft mx-auto mb-3" style="width: 56px; height: 56px;">
                            <i class="bi bi-receipt-cutoff fs-4"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">Belum Ada Riwayat Transaksi</h6>
                        <p class="text-muted small mb-3 mx-auto" style="max-width: 440px;">
                            Pelanggan ini belum memiliki catatan transaksi laundry. Klik tombol di bawah untuk membuat nota pertama.
                        </p>
                        <a href="{{ route('transaksi.create', ['id_pelanggan' => $pelanggan->id_pelanggan]) }}" class="btn btn-sm btn-purple">
                            <i class="bi bi-plus-circle me-1"></i> + Buat Transaksi Sekarang
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
