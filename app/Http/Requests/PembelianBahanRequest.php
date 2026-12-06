<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembelianBahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOwner() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $rawHarga = trim((string) $this->input('harga_per_kemasan', ''));
        if ($rawHarga !== '' && preg_match('/^[0-9.]+$/', $rawHarga) && substr_count($rawHarga, '.') >= 1) {
            $parts = explode('.', $rawHarga);
            if (strlen(end($parts)) === 3) {
                $rawHarga = str_replace('.', '', $rawHarga);
            }
        }

        $this->merge([
            'harga_per_kemasan' => $rawHarga,
        ]);
    }

    public function rules(): array
    {
        return [
            'id_bahan' => [
                'required',
                'integer',
                Rule::exists('bahan', 'id_bahan'),
            ],
            'jumlah_kemasan' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
            'harga_per_kemasan' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'tanggal_pembelian' => [
                'required',
                'date',
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'id_bahan.required'          => 'Silakan pilih bahan yang dibeli.',
            'id_bahan.exists'            => 'Bahan yang dipilih tidak ditemukan.',
            'jumlah_kemasan.required'    => 'Jumlah kemasan yang dibeli wajib diisi.',
            'jumlah_kemasan.integer'     => 'Jumlah kemasan harus berupa angka bulat.',
            'jumlah_kemasan.min'         => 'Jumlah kemasan minimal adalah 1 kemasan.',
            'harga_per_kemasan.required' => 'Harga per kemasan wajib diisi.',
            'harga_per_kemasan.gt'       => 'Harga per kemasan harus lebih besar dari Rp 0.',
            'tanggal_pembelian.required' => 'Tanggal pembelian wajib diisi.',
        ];
    }
}
