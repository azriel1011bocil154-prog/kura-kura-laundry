<?php

namespace App\Http\Requests;

use App\Models\Pembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembayaranRequest extends FormRequest
{
    /**
     * Otorisasi: Owner dan Admin berhak mengelola dan mencatat pembayaran.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOwner() || $user->isAdmin());
    }

    /**
     * Bersihkan pemisah ribuan jika pengguna mengetik angka dengan titik (contoh: 50.000).
     */
    protected function prepareForValidation(): void
    {
        $rawNominal = trim((string) $this->input('jumlah_bayar', ''));

        if ($rawNominal !== '' && preg_match('/^[0-9.]+$/', $rawNominal) && substr_count($rawNominal, '.') >= 1) {
            $parts = explode('.', $rawNominal);
            if (strlen(end($parts)) === 3) {
                $rawNominal = str_replace('.', '', $rawNominal);
            }
        }

        $this->merge([
            'jumlah_bayar' => $rawNominal,
        ]);
    }

    /**
     * Aturan validasi pencatatan pembayaran.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jumlah_bayar' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'metode_pembayaran' => [
                'required',
                Rule::in(Pembayaran::DAFTAR_METODE),
            ],
            'tanggal_bayar' => [
                'required',
                'date',
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * Pesan kesalahan dalam Bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'jumlah_bayar.required'      => 'Nominal pembayaran wajib diisi.',
            'jumlah_bayar.numeric'       => 'Nominal pembayaran harus berupa angka yang valid.',
            'jumlah_bayar.gt'            => 'Nominal pembayaran harus lebih besar dari Rp 0 (tidak boleh nol atau negatif).',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih (Tunai atau QRIS).',
            'metode_pembayaran.in'       => 'Metode pembayaran hanya mendukung Tunai atau QRIS.',
            'tanggal_bayar.required'     => 'Tanggal dan waktu pembayaran wajib diisi.',
            'tanggal_bayar.date'         => 'Format tanggal pembayaran tidak valid.',
            'keterangan.max'             => 'Keterangan pembayaran maksimal terdiri dari :max karakter.',
        ];
    }
}
