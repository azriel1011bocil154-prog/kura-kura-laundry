<?php

namespace App\Http\Requests;

use App\Models\Layanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOwner() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items', []);

        if (is_array($items)) {
            foreach ($items as $index => $item) {
                if (isset($item['jumlah'])) {
                    $normalizedJumlah = str_replace(',', '.', trim((string) $item['jumlah']));
                    $items[$index]['jumlah'] = $normalizedJumlah;
                }
            }

            $this->merge([
                'items' => array_values($items),
            ]);
        }

        // Normalisasi metode pembayaran awal (mendukung metode_bayar_awal maupun metode_pembayaran_awal)
        $metodeAwal = $this->input('metode_bayar_awal') ?: $this->input('metode_pembayaran_awal', 'Tunai');
        $this->merge(['metode_bayar_awal' => $metodeAwal]);

        // Normalisasi input pembayaran awal opsional saat buat nota
        $tipeBayarAwal = (string) $this->input('tipe_bayar_awal', 'nanti');
        if ($tipeBayarAwal === 'nanti') {
            $this->merge(['jumlah_bayar_awal' => null]);
        } else {
            $rawBayarAwal = trim((string) $this->input('jumlah_bayar_awal', ''));
            // Hapus karakter non-angka kecuali titik/koma
            $rawBayarAwal = preg_replace('/[^0-9.,]/', '', $rawBayarAwal);
            if ($rawBayarAwal !== '' && preg_match('/^[0-9.]+$/', $rawBayarAwal) && substr_count($rawBayarAwal, '.') >= 1) {
                $parts = explode('.', $rawBayarAwal);
                if (strlen(end($parts)) === 3) {
                    $rawBayarAwal = str_replace('.', '', $rawBayarAwal);
                }
            }
            $rawBayarAwal = str_replace(',', '.', $rawBayarAwal);
            $this->merge(['jumlah_bayar_awal' => $rawBayarAwal !== '' ? $rawBayarAwal : null]);
        }
    }

    public function rules(): array
    {
        return [
            'id_pelanggan' => [
                'required',
                'integer',
                Rule::exists('pelanggan', 'id_pelanggan'),
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.id_layanan' => [
                'required',
                'integer',
                Rule::exists('layanan', 'id_layanan')->where(fn ($query) => $query->where('status_aktif', true)),
            ],
            'items.*.jumlah' => [
                'required',
                'numeric',
                'gt:0',
                'max:99999',
            ],
            'tipe_bayar_awal' => [
                'nullable',
                Rule::in(['nanti', 'dp', 'lunas']),
            ],
            'jumlah_bayar_awal' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'metode_bayar_awal' => [
                'nullable',
                Rule::in(['Tunai', 'QRIS']),
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $items = $this->input('items', []);
                if (is_array($items)) {
                    $quantities = collect($items)->filter(fn ($item) => is_array($item))
                        ->groupBy(fn ($item) => (int) ($item['id_layanan'] ?? 0));
                    foreach ($quantities as $idLayanan => $rows) {
                        $layanan = Layanan::find($idLayanan);
                        if (!$layanan || $layanan->max_menerima === null) {
                            continue;
                        }
                        $requested = (float) $rows->sum(fn ($row) => (float) ($row['jumlah'] ?? 0));
                        $active = (float) $layanan->jumlah_aktif;
                        if ($requested + $active > (float) $layanan->max_menerima + 0.00001) {
                            $sisa = max(0, (float) $layanan->max_menerima - $active);
                            $validator->errors()->add(
                                'items',
                                'Kapasitas layanan "' . $layanan->nama_layanan . '" penuh. Sisa kapasitas: ' . rtrim(rtrim(number_format($sisa, 2, ',', '.'), '0'), ',') . ' ' . $layanan->satuan . '.'
                            );
                        }
                    }
                }

                $items = $this->input('items', []);
                if (!is_array($items) || empty($items)) {
                    return;
                }

                $layananIds = collect($items)->pluck('id_layanan')->filter()->unique()->all();
                $layananMap = Layanan::whereIn('id_layanan', $layananIds)->get()->keyBy('id_layanan');

                $grandTotal = 0.0;

                foreach ($items as $idx => $item) {
                    $idLayanan = (int) ($item['id_layanan'] ?? 0);
                    $jumlahRaw = (string) ($item['jumlah'] ?? '');
                    $layanan = $layananMap->get($idLayanan);

                    if (!$layanan || $jumlahRaw === '' || !is_numeric($jumlahRaw)) {
                        continue;
                    }

                    $jumlahFloat = (float) $jumlahRaw;
                    $grandTotal += round($jumlahFloat * (float) $layanan->harga, 2);

                    if (!$layanan->allowsDecimalQuantity()) {
                        if (floor($jumlahFloat) != $jumlahFloat || str_contains($jumlahRaw, '.')) {
                            $validator->errors()->add(
                                "items.{$idx}.jumlah",
                                'Layanan "' . $layanan->nama_layanan . '" menggunakan satuan ' . $layanan->satuan . ' sehingga jumlahnya wajib bilangan bulat.'
                            );
                        } elseif ($jumlahFloat < 1) {
                            $validator->errors()->add(
                                "items.{$idx}.jumlah",
                                'Jumlah untuk satuan ' . $layanan->satuan . ' minimal adalah 1 ' . $layanan->satuan . '.'
                            );
                        }
                    }
                }

                $tipeBayarAwal = (string) $this->input('tipe_bayar_awal', 'nanti');
                if ($tipeBayarAwal === 'dp' && $grandTotal > 0) {
                    $dpNominal = (float) ($this->input('jumlah_bayar_awal') ?? 0);
                    if ($dpNominal <= 0) {
                        $validator->errors()->add('jumlah_bayar_awal', 'Masukkan nominal DP lebih besar dari Rp 0.');
                    } elseif ($dpNominal >= $grandTotal) {
                        $validator->errors()->add(
                            'jumlah_bayar_awal',
                            'Nominal DP (Rp ' . number_format($dpNominal, 0, ',', '.') . ') harus di bawah Total Tagihan (Rp ' . number_format($grandTotal, 0, ',', '.') . '). Jika ingin membayar penuh, pilih opsi Langsung Lunas.'
                        );
                    }
                }
            }
        ];
    }

    public function messages(): array
    {
        return [
            'id_pelanggan.required'       => 'Silakan pilih pelanggan terlebih dahulu.',
            'id_pelanggan.exists'         => 'Data pelanggan yang dipilih tidak terdaftar.',
            'items.required'              => 'Minimal harus ada 1 layanan yang dipilih.',
            'items.*.id_layanan.required' => 'Silakan pilih layanan pada baris ini.',
            'items.*.id_layanan.exists'   => 'Layanan yang dipilih tidak aktif atau tidak ditemukan.',
            'items.*.jumlah.required'     => 'Jumlah atau berat wajib diisi.',
            'items.*.jumlah.numeric'      => 'Jumlah harus berupa angka.',
            'items.*.jumlah.gt'           => 'Jumlah atau berat harus lebih besar dari 0.',
        ];
    }
}
