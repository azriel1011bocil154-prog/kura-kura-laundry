@extends('layouts.app')

@section('content')
<form action="{{ route('transaksi.store') }}" method="POST" id="formTransaksi">
    @csrf
    <div class="row g-3">
        <!-- Kolom Kiri: Pelanggan & Pembayaran Awal -->
        <div class="col-12 col-lg-4">
            <div class="card kkl-card border-0 mb-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-person-check text-purple me-2"></i>1. Data Pelanggan</h6>
                    <button type="button" class="btn btn-sm btn-outline-purple" data-bs-toggle="modal" data-bs-target="#modalTambahPelanggan">
                        <i class="bi bi-person-plus"></i>
                        <span>Pelanggan Baru</span>
                    </button>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Pelanggan <span class="text-danger">*</span></label>
                        <select name="id_pelanggan" class="form-select @error('id_pelanggan') is-invalid @enderror" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            @foreach($pelangganList as $plg)
                                <option value="{{ $plg->id_pelanggan }}" @selected(old('id_pelanggan', $selectedPelangganId) == $plg->id_pelanggan)>
                                    {{ $plg->nama }} ({{ $plg->no_telepon }})
                                </option>
                            @endforeach
                        </select>
                        @error('id_pelanggan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Catatan Nota (Opsional)</label>
                        <textarea name="catatan" rows="2" class="form-control" placeholder="Contoh: Pisahkan pakaian putih, pewangi sakura...">{{ old('catatan') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Kartu Pembayaran Awal (Bayar Nanti / DP Bebas / Langsung Lunas) -->
            <div class="card kkl-card border-0">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-wallet2 text-purple me-2"></i>2. Pembayaran Awal</h6>
                </div>
                <div class="card-body">
                    @php $oldTipeBayar = old('tipe_bayar_awal', 'nanti'); @endphp
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="tipe_bayar_awal" id="bayar_nanti" value="nanti" @checked($oldTipeBayar === 'nanti')>
                        <label class="btn btn-outline-secondary btn-sm" for="bayar_nanti">Bayar Nanti</label>

                        <input type="radio" class="btn-check" name="tipe_bayar_awal" id="bayar_dp" value="dp" @checked($oldTipeBayar === 'dp')>
                        <label class="btn btn-outline-warning btn-sm text-dark" for="bayar_dp">DP Bebas</label>

                        <input type="radio" class="btn-check" name="tipe_bayar_awal" id="bayar_lunas" value="lunas" @checked($oldTipeBayar === 'lunas')>
                        <label class="btn btn-outline-success btn-sm" for="bayar_lunas">Langsung Lunas</label>
                    </div>

                    <div id="boxInputBayarAwal" class="{{ $oldTipeBayar === 'nanti' ? 'd-none' : '' }}">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Metode Pembayaran</label>
                            <select name="metode_bayar_awal" id="metode_bayar_awal" class="form-select">
                                <option value="Tunai" @selected(old('metode_bayar_awal') === 'Tunai')>Tunai (Cash)</option>
                                <option value="QRIS" @selected(old('metode_bayar_awal') === 'QRIS')>QRIS Otomatis (Langsung Scan)</option>
                            </select>
                        </div>

                        <div class="mb-2" id="wrapNominalDp">
                            <label class="form-label small fw-semibold" id="labelNominalAwal">Nominal Dibayar (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number"
                                       name="jumlah_bayar_awal"
                                       id="jumlah_bayar_awal"
                                       value="{{ old('jumlah_bayar_awal') }}"
                                       class="form-control fw-bold @error('jumlah_bayar_awal') is-invalid @enderror"
                                       min="0"
                                       step="any"
                                       placeholder="Ketik nominal DP (cth: 10000)">
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 p-2 rounded bg-light small" id="boxInfoSisaDp">
                                <span class="text-muted">Sisa Tagihan Nanti:</span>
                                <strong class="text-danger" id="labelSisaDpLive">Rp 0</strong>
                            </div>
                            <div class="form-text small mt-1" id="hintDpRule">
                                DP bebas berapapun di bawah total harga. Sisa tagihan wajib dilunasi penuh pada pembayaran berikutnya.
                            </div>
                            @error('jumlah_bayar_awal')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div id="infoQrisOtomatis" class="alert alert-purple-soft small py-2 px-3 mb-0 d-none">
                            <i class="bi bi-qr-code-scan me-1"></i>
                            @if(filled(config('services.midtrans.server_key')))
                                <strong>QRIS Midtrans:</strong> QR pembayaran sesuai nominal DP atau lunas akan dibuat setelah nota tersimpan.
                            @else
                                <strong>Mode QR:</strong>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Daftar Layanan & Jadwal Estimasi Otomatis -->
        <div class="col-12 col-lg-8">
            <div class="card kkl-card border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold"><i class="bi bi-basket2 text-purple me-2"></i>3. Daftar Layanan &amp; Jadwal Ambil Otomatis</h6>
                        <div class="text-muted small">Estimasi selesai dihitung otomatis per layanan (Kilat 12 Jam, Express 24 Jam, Reguler 2/3 Hari).</div>
                    </div>
                    <button type="button" id="btnTambahBaris" class="btn btn-purple">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Baris</span>
                    </button>
                </div>

                <div class="card-body p-0">
                    @error('items')
                        <div class="alert alert-danger m-3 py-2 small">{{ $message }}</div>
                    @enderror

                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="tabelItemLayanan">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="min-width: 240px;">Layanan &amp; Paket</th>
                                    <th style="width: 155px;">Estimasi Ambil</th>
                                    <th style="width: 145px;">Jumlah / Berat</th>
                                    <th class="text-end" style="width: 135px;">Subtotal</th>
                                    <th class="text-center pe-3" style="width: 65px;">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="containerBarisLayanan"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer bg-white py-3 border-top">
                    <div class="alert alert-danger small d-none" id="capacityNotice" role="alert"></div>
                    <div class="row align-items-center g-2">
                        <div class="col-md-6">
                            <div class="small text-muted" id="ringkasanJadwalMulti">
                                Pilih layanan untuk melihat jadwal pengambilan otomatis.
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="text-muted small">Total Tagihan Nota</div>
                            <div class="fs-4 fw-bold text-purple" id="grandTotalDisplay">Rp 0</div>
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('transaksi.index') }}" class="btn btn-light">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali</span>
                        </a>
                        <button type="submit" id="btnSubmitTransaksi" class="btn btn-purple">
                            <i class="bi bi-check2-circle"></i>
                            <span>Simpan Nota &amp; Lanjutkan</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal Tambah Pelanggan -->
<div class="modal fade" id="modalTambahPelanggan" tabindex="-1" aria-labelledby="modalTambahPelangganLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form id="formTambahPelanggan" action="{{ route('pelanggan.store.ajax') }}" method="POST">
                @csrf
                <div class="modal-header bg-purple-soft border-0">
                    <h5 class="fw-bold text-purple mb-0" id="modalTambahPelangganLabel">
                        <i class="bi bi-person-plus-fill me-2"></i>Tambah Pelanggan Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="modal_nama" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                            <input type="text" name="nama" id="modal_nama" class="form-control" placeholder="Contoh: Ibu Rina Kartika" maxlength="100" required autofocus>
                        </div>
                        <div class="invalid-feedback d-block" id="error_nama"></div>
                    </div>
                    <div class="mb-3">
                        <label for="modal_no_telepon" class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-success"><i class="bi bi-whatsapp"></i></span>
                            <input type="text" name="no_telepon" id="modal_no_telepon" class="form-control" placeholder="Contoh: 081234567890" maxlength="20" required>
                        </div>
                        <div class="form-text small text-muted">Gunakan nomor WhatsApp aktif (diawali <code>08</code> atau <code>628</code>, 10–15 digit, belum terdaftar).</div>
                        <div class="invalid-feedback d-block" id="error_no_telepon"></div>
                    </div>
                    <div class="mb-0">
                        <label for="modal_alamat" class="form-label small fw-semibold">Alamat <span class="text-muted fw-normal">(Opsional)</span></label>
                        <textarea name="alamat" id="modal_alamat" rows="2" class="form-control" placeholder="Contoh: Jl. Melati No. 14, RT 02/RW 05" maxlength="500"></textarea>
                        <div class="invalid-feedback d-block" id="error_alamat"></div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-purple" id="btnSimpanPelangganModal">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="templateBarisLayanan">
    <tr class="baris-layanan">
        <td class="ps-3">
            <select class="form-select select-layanan" required>
                <option value="">-- Pilih Layanan --</option>
                @foreach($layananAktifList as $lyn)
                    <option value="{{ $lyn->id_layanan }}"
                            data-harga="{{ (float) $lyn->harga }}"
                            data-satuan="{{ $lyn->satuan }}"
                            data-decimal="{{ $lyn->allowsDecimalQuantity() ? '1' : '0' }}"
                            data-estimasi-jam="{{ (int) ($lyn->estimasi_jam ?? 48) }}"
                            data-estimasi-label="{{ $lyn->estimasi_label }}"
                            data-max-menerima="{{ $lyn->max_menerima ?? '' }}"
                            data-sisa-kapasitas="{{ $lyn->sisa_kapasitas ?? '' }}">
                        [{{ $lyn->jenis_layanan }}] {{ $lyn->nama_layanan }} — {{ $lyn->kategori_harga }} ({{ $lyn->harga_formatted }}/{{ $lyn->satuan }})@if($lyn->max_menerima !== null) — Tersisa {{ rtrim(rtrim(number_format($lyn->sisa_kapasitas, 2, ',', '.'), '0'), ',') }} {{ $lyn->satuan }} dari {{ $lyn->max_menerima }}@endif
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <div class="badge bg-purple-soft text-purple badge-durasi">-</div>
            <div class="text-muted small mt-1 jadwal-selesai-text" style="font-size: 0.74rem;">-</div>
        </td>
        <td>
            <div class="input-group input-group-sm">
                <input type="number" class="form-control input-jumlah" value="1" min="1" step="any" required>
                <span class="input-group-text label-satuan">Kg</span>
            </div>
            <div class="text-muted mt-1 info-aturan-jumlah" style="font-size: 0.7rem;">-</div>
        </td>
        <td class="text-end fw-bold text-dark label-subtotal">Rp 0</td>
        <td class="text-center pe-3">
            <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-baris" title="Hapus Baris">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('containerBarisLayanan');
    const template = document.getElementById('templateBarisLayanan');
    const btnTambah = document.getElementById('btnTambahBaris');
    const grandTotalEl = document.getElementById('grandTotalDisplay');
    const ringkasanJadwalEl = document.getElementById('ringkasanJadwalMulti');

    const radioBayar = document.querySelectorAll('input[name="tipe_bayar_awal"]');
    const boxInputBayar = document.getElementById('boxInputBayarAwal');
    const inputNominalAwal = document.getElementById('jumlah_bayar_awal');
    const labelSisaDpLive = document.getElementById('labelSisaDpLive');
    const hintDpRule = document.getElementById('hintDpRule');
    const selectMetodeAwal = document.getElementById('metode_bayar_awal');
    const infoQrisOtomatis = document.getElementById('infoQrisOtomatis');

    let currentGrandTotal = 0;

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function hitungTargetWaktu(jam) {
        const d = new Date(Date.now() + jam * 3600 * 1000);
        const tgl = String(d.getDate()).padStart(2, '0');
        const bln = String(d.getMonth() + 1).padStart(2, '0');
        const thn = d.getFullYear();
        const hh = String(d.getHours()).padStart(2, '0');
        const mm = String(d.getMinutes()).padStart(2, '0');
        return `${tgl}/${bln}/${thn} ${hh}:${mm}`;
    }

    function reindexRows() {
        const rows = container.querySelectorAll('.baris-layanan');
        rows.forEach((row, idx) => {
            row.querySelector('.select-layanan').setAttribute('name', `items[${idx}][id_layanan]`);
            row.querySelector('.input-jumlah').setAttribute('name', `items[${idx}][jumlah]`);
            row.querySelector('.btn-hapus-baris').disabled = (rows.length === 1);
        });
    }

    function updateRow(row) {
        const select = row.querySelector('.select-layanan');
        const inputJumlah = row.querySelector('.input-jumlah');
        const labelSatuan = row.querySelector('.label-satuan');
        const infoAturan = row.querySelector('.info-aturan-jumlah');
        const badgeDurasi = row.querySelector('.badge-durasi');
        const jadwalText = row.querySelector('.jadwal-selesai-text');
        const labelSubtotal = row.querySelector('.label-subtotal');

        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) {
            badgeDurasi.textContent = '-';
            jadwalText.textContent = '-';
            labelSubtotal.textContent = 'Rp 0';
            infoAturan.textContent = '-';
            return 0;
        }

        const harga = parseFloat(opt.dataset.harga || '0');
        const satuan = opt.dataset.satuan || 'Kg';
        const allowsDecimal = opt.dataset.decimal === '1';
        const maxMenerima = opt.dataset.maxMenerima !== '' ? Number.parseFloat(opt.dataset.maxMenerima) : null;
        const kapasitasTersisa = opt.dataset.sisaKapasitas !== '' ? Number.parseFloat(opt.dataset.sisaKapasitas) : null;
        const estimasiJam = parseInt(opt.dataset.estimasiJam || '48', 10);
        const estimasiLabel = opt.dataset.estimasiLabel || 'Reguler';

        labelSatuan.textContent = satuan;
        badgeDurasi.textContent = estimasiLabel;
        jadwalText.textContent = 'Ambil: ' + hitungTargetWaktu(estimasiJam);

        if (allowsDecimal) {
            inputJumlah.setAttribute('step', 'any');
            inputJumlah.setAttribute('min', '0.01');
            infoAturan.textContent = maxMenerima === null
                ? 'Kg: Bisa desimal (cth 2.5)'
                : `Batas layanan: ${kapasitasTersisa ?? 0} ${satuan} tersedia`;
        } else {
            inputJumlah.setAttribute('step', '1');
            inputJumlah.setAttribute('min', '1');
            const valNow = parseFloat(inputJumlah.value || '1');
            if (!Number.isInteger(valNow) || valNow < 1) {
                inputJumlah.value = Math.max(1, Math.round(valNow));
            }
            infoAturan.textContent = maxMenerima === null
                ? satuan + ': Wajib angka bulat'
                : `Batas layanan: ${kapasitasTersisa ?? 0} ${satuan} tersedia`;
        }

        const qty = Math.max(0, parseFloat(inputJumlah.value || '0'));
        inputJumlah.setCustomValidity('');
        if (maxMenerima !== null) {
            inputJumlah.max = String(Math.max(0, kapasitasTersisa || 0));
        } else {
            inputJumlah.removeAttribute('max');
            infoAturan.classList.remove('text-danger', 'fw-semibold');
        }
        const subtotal = Math.round(harga * qty);
        labelSubtotal.textContent = formatRupiah(subtotal);
        return subtotal;
    }

    function recalculateAll() {
        let total = 0;
        const durasiSet = new Set();
        const rows = Array.from(container.querySelectorAll('.baris-layanan'));
        const perServiceQuantity = new Map();
        rows.forEach((row) => {
            const id = row.querySelector('.select-layanan').value;
            const quantity = Number.parseFloat(row.querySelector('.input-jumlah').value || '0') || 0;
            if (id) perServiceQuantity.set(id, (perServiceQuantity.get(id) || 0) + quantity);
        });
        const overCapacityIds = new Set();
        rows.forEach((row) => {
            const select = row.querySelector('.select-layanan');
            const id = select.value;
            if (!id) return;
            const option = select.selectedOptions[0];
            const cap = option.dataset.maxMenerima !== '' ? Number.parseFloat(option.dataset.maxMenerima) : null;
            const available = Number.parseFloat(option.dataset.sisaKapasitas || '0');
            if (cap !== null && !Number.isNaN(cap) && (perServiceQuantity.get(id) || 0) > available + 0.00001) {
                overCapacityIds.add(id);
            }
        });
        const form = container.closest('form');
        const submitButton = form?.querySelector('button[type="submit"]');
        if (submitButton) submitButton.disabled = overCapacityIds.size > 0;
        const capacityNotice = document.getElementById('capacityNotice');
        if (capacityNotice) {
            capacityNotice.classList.toggle('d-none', overCapacityIds.size === 0);
            capacityNotice.textContent = overCapacityIds.size ? 'Kapasitas layanan terlampaui. Kurangi jumlah atau hapus baris layanan.' : '';
        }
        const usedByService = new Map();
        rows.forEach((row) => {
            const select = row.querySelector('.select-layanan');
            const input = row.querySelector('.input-jumlah');
            const id = select.value;
            if (!id) return;
            const option = select.selectedOptions[0];
            const cap = option.dataset.maxMenerima !== '' ? Number.parseFloat(option.dataset.maxMenerima) : null;
            if (cap === null || Number.isNaN(cap)) return;
            const available = Number.parseFloat(option.dataset.sisaKapasitas || '0');
            const usedByEarlierRows = usedByService.get(id) || 0;
            const remaining = Math.max(0, available - usedByEarlierRows);
            input.max = String(remaining);
            const current = Number.parseFloat(input.value || '0') || 0;
            if (current > remaining) input.value = remaining > 0 ? String(remaining) : '';
            const accepted = Number.parseFloat(input.value || '0') || 0;
            input.setCustomValidity(current > remaining ? `Kapasitas tersisa ${remaining} ${option.dataset.satuan}.` : '');
            usedByService.set(id, usedByEarlierRows + accepted);
        });

        rows.forEach(row => {
            total += updateRow(row);
            const select = row.querySelector('.select-layanan');
            const opt = select.selectedOptions[0];
            if (opt && opt.value) {
                durasiSet.add(opt.dataset.estimasiLabel);
                const cap = opt.dataset.maxMenerima !== '' ? Number.parseFloat(opt.dataset.maxMenerima) : null;
                if (cap !== null && !Number.isNaN(cap)) {
                    const input = row.querySelector('.input-jumlah');
                    const selectedTotal = rows.filter(r => r.querySelector('.select-layanan').value === select.value)
                        .reduce((sum, r) => sum + (Number.parseFloat(r.querySelector('.input-jumlah').value || '0') || 0), 0);
                    const available = Number.parseFloat(opt.dataset.sisaKapasitas || '0');
                    const oversubscribed = selectedTotal > available + 0.00001;
                    input.setCustomValidity(oversubscribed ? `Total baris layanan ini melebihi kapasitas tersedia ${available} ${opt.dataset.satuan}.` : '');
                    row.querySelector('.info-aturan-jumlah').classList.toggle('text-danger', oversubscribed);
                }
            }
        });

        currentGrandTotal = total;
        grandTotalEl.textContent = formatRupiah(total);

        if (durasiSet.size > 1) {
            ringkasanJadwalEl.innerHTML = '<i class="bi bi-info-circle text-purple me-1"></i>Nota memiliki <strong>' + durasiSet.size + ' jadwal ambil berbeda</strong>. Pelanggan bisa mengambil cucian bertahap per layanan.';
        } else if (durasiSet.size === 1) {
            ringkasanJadwalEl.textContent = 'Jadwal layanan: ' + Array.from(durasiSet)[0] + '.';
        } else {
            ringkasanJadwalEl.textContent = 'Pilih layanan untuk melihat jadwal pengambilan otomatis.';
        }

        syncPaymentBox();
    }

    function updateLiveSisaDp() {
        const checked = document.querySelector('input[name="tipe_bayar_awal"]:checked');
        const tipe = checked ? checked.value : 'nanti';

        if (tipe === 'lunas') {
            labelSisaDpLive.textContent = 'Rp 0 (Lunas)';
            labelSisaDpLive.className = 'text-success fw-bold';
            inputNominalAwal.setCustomValidity('');
            return;
        }

        if (tipe === 'dp') {
            const dpVal = parseFloat(inputNominalAwal.value || '0');
            const sisa = Math.max(0, currentGrandTotal - dpVal);
            labelSisaDpLive.textContent = formatRupiah(sisa);
            labelSisaDpLive.className = 'text-danger fw-bold';

            if (currentGrandTotal > 0 && dpVal >= currentGrandTotal) {
                inputNominalAwal.setCustomValidity('Nominal DP harus di bawah Total Tagihan (' + formatRupiah(currentGrandTotal) + '). Gunakan opsi Langsung Lunas jika membayar penuh.');
            } else if (dpVal <= 0) {
                inputNominalAwal.setCustomValidity('Masukkan nominal DP lebih dari Rp 0.');
            } else {
                inputNominalAwal.setCustomValidity('');
            }
        } else {
            inputNominalAwal.setCustomValidity('');
        }
    }

    function syncPaymentBox() {
        const checked = document.querySelector('input[name="tipe_bayar_awal"]:checked');
        const tipe = checked ? checked.value : 'nanti';

        if (tipe === 'nanti') {
            boxInputBayar.classList.add('d-none');
            inputNominalAwal.required = false;
            inputNominalAwal.disabled = true;
            inputNominalAwal.setCustomValidity('');
        } else {
            boxInputBayar.classList.remove('d-none');
            inputNominalAwal.disabled = false;
            if (tipe === 'lunas') {
                inputNominalAwal.value = currentGrandTotal > 0 ? currentGrandTotal : 0;
                inputNominalAwal.readOnly = true;
                inputNominalAwal.required = false;
                hintDpRule.textContent = 'Tagihan langsung tercatat Lunas sesuai total nota.';
            } else {
                if (inputNominalAwal.readOnly) {
                    inputNominalAwal.value = currentGrandTotal > 1000 ? Math.round(currentGrandTotal / 2) : '';
                }
                inputNominalAwal.readOnly = false;
                inputNominalAwal.required = true;
                hintDpRule.textContent = 'DP bebas berapapun di bawah total harga. Pelunasan berikutnya wajib langsung lunas.';
            }
            updateLiveSisaDp();
        }

        if (tipe !== 'nanti' && selectMetodeAwal.value === 'QRIS') {
            infoQrisOtomatis.classList.remove('d-none');
        } else {
            infoQrisOtomatis.classList.add('d-none');
        }
    }

    function addRow() {
        const clone = template.content.cloneNode(true);
        const row = clone.querySelector('.baris-layanan');

        row.querySelector('.select-layanan').addEventListener('change', recalculateAll);
        row.querySelector('.input-jumlah').addEventListener('input', function () {
            const opt = row.querySelector('.select-layanan').selectedOptions[0];
            if (opt && opt.dataset.decimal === '0' && this.value.includes('.')) {
                this.value = Math.max(1, Math.floor(parseFloat(this.value) || 1));
            }
            recalculateAll();
        });
        row.querySelector('.btn-hapus-baris').addEventListener('click', function () {
            if (container.querySelectorAll('.baris-layanan').length > 1) {
                row.remove();
                reindexRows();
                recalculateAll();
            }
        });

        container.appendChild(row);
        reindexRows();
        recalculateAll();
    }

    btnTambah.addEventListener('click', addRow);
    radioBayar.forEach(r => r.addEventListener('change', syncPaymentBox));
    selectMetodeAwal.addEventListener('change', syncPaymentBox);
    inputNominalAwal.addEventListener('input', updateLiveSisaDp);

    // ===== Modal Tambah Pelanggan (AJAX) =====
    const modalPelanggan = document.getElementById('modalTambahPelanggan');
    const formPelanggan = document.getElementById('formTambahPelanggan');
    const btnSimpanPelanggan = document.getElementById('btnSimpanPelangganModal');
    const selectPelanggan = document.querySelector('select[name="id_pelanggan"]');
    const errorNama = document.getElementById('error_nama');
    const errorTelepon = document.getElementById('error_no_telepon');
    const errorAlamat = document.getElementById('error_alamat');

    if (modalPelanggan && formPelanggan) {
        // Reset error saat modal dibuka
        modalPelanggan.addEventListener('show.bs.modal', function () {
            formPelanggan.reset();
            [errorNama, errorTelepon, errorAlamat].forEach(el => { if (el) el.textContent = ''; });
            formPelanggan.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            const namaInput = document.getElementById('modal_nama');
            if (namaInput) setTimeout(() => namaInput.focus(), 100);
        });

        // Handle submit via AJAX
        formPelanggan.addEventListener('submit', async function (e) {
            e.preventDefault();

            // Reset error
            [errorNama, errorTelepon, errorAlamat].forEach(el => { if (el) el.textContent = ''; });
            formPelanggan.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

            btnSimpanPelanggan.disabled = true;
            const originalHtml = btnSimpanPelanggan.innerHTML;
            btnSimpanPelanggan.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

            try {
                const formData = new FormData(formPelanggan);
                const response = await fetch(formPelanggan.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // Tambah option baru ke dropdown
                    const newOption = new Option(
                        `${data.pelanggan.nama} (${data.pelanggan.no_telepon})`,
                        data.pelanggan.id_pelanggan,
                        false,
                        true
                    );
                    selectPelanggan.appendChild(newOption);

                    // Tampilkan sukses
                    const successAlert = document.createElement('div');
                    successAlert.className = 'alert alert-success alert-dismissible fade show border-0 shadow-sm small mt-2';
                    successAlert.setAttribute('role', 'alert');
                    successAlert.innerHTML = `
                        <i class="bi bi-check-circle-fill me-2"></i> ${data.message}
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    `;
                    const cardBody = document.querySelector('.card-body');
                    if (cardBody) {
                        cardBody.insertBefore(successAlert, cardBody.firstChild);
                        setTimeout(() => successAlert.remove(), 3000);
                    }

                    // Tutup modal
                    const bsModal = bootstrap.Modal.getInstance(modalPelanggan) || new bootstrap.Modal(modalPelanggan);
                    bsModal.hide();
                } else {
                    // Tampilkan error validasi
                    if (data.errors) {
                        if (data.errors.nama) {
                            errorNama.textContent = data.errors.nama[0];
                            document.getElementById('modal_nama').classList.add('is-invalid');
                        }
                        if (data.errors.no_telepon) {
                            errorTelepon.textContent = data.errors.no_telepon[0];
                            document.getElementById('modal_no_telepon').classList.add('is-invalid');
                        }
                        if (data.errors.alamat) {
                            errorAlamat.textContent = data.errors.alamat[0];
                            document.getElementById('modal_alamat').classList.add('is-invalid');
                        }
                    } else if (data.message) {
                        alert(data.message);
                    }
                }
            } catch (err) {
                console.error('Error tambah pelanggan:', err);
                alert('Terjadi kesalahan saat menyimpan pelanggan. Silakan coba lagi.');
            } finally {
                btnSimpanPelanggan.disabled = false;
                btnSimpanPelanggan.innerHTML = originalHtml;
            }
        });
    }

    addRow();
});
</script>
@endpush
@endsection
