<?php

namespace App\Http\Requests;

use App\Models\Bahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BahanRequest extends FormRequest
{
    /**
     * Otorisasi: Hanya Owner yang dapat menambah, mengedit pengaturan volume kemasan/tutup, dan batas minimum bahan.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isOwner();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_bahan'          => trim((string) $this->input('nama_bahan', '')),
            'kategori'            => trim((string) $this->input('kategori', 'Bahan Cuci')),
            'digunakan_saat_cuci' => $this->boolean('digunakan_saat_cuci'),
        ]);
    }

    public function rules(): array
    {
        $routeBahan = $this->route('bahan');
        $ignoreId = $routeBahan instanceof Bahan ? $routeBahan->id_bahan : $routeBahan;

        $rules = [
            'nama_bahan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bahan', 'nama_bahan')->ignore($ignoreId, 'id_bahan'),
            ],
            'kategori'                => ['required', 'string', 'max:50'],
            'volume_kemasan_ml'       => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'volume_tutup_ml'         => ['required', 'numeric', 'gt:0', 'max:5000'],
            'jumlah_tutup_per_siklus' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_minimum_ml'        => ['required', 'numeric', 'min:0', 'max:10000000'],
            'digunakan_saat_cuci'     => ['required', 'boolean'],
            'keterangan'              => ['nullable', 'string', 'max:500'],
        ];

        // Saat tambah bahan baru, Owner boleh mengisi stok awal (ml), default 0
        if ($this->isMethod('POST')) {
            $rules['stok_ml'] = ['nullable', 'numeric', 'min:0', 'max:10000000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama_bahan.required'              => 'Nama bahan wajib diisi.',
            'nama_bahan.unique'                => 'Nama bahan tersebut sudah terdaftar di sistem.',
            'volume_kemasan_ml.required'       => 'Volume setiap kemasan (dalam ml) wajib diisi.',
            'volume_kemasan_ml.gt'             => 'Volume kemasan harus lebih besar dari 0 ml.',
            'volume_tutup_ml.required'         => 'Volume satu tutup botol (dalam ml) wajib diisi.',
            'volume_tutup_ml.gt'               => 'Volume satu tutup botol harus lebih besar dari 0 ml.',
            'jumlah_tutup_per_siklus.required' => 'Jumlah tutup per siklus pencucian wajib diisi.',
            'jumlah_tutup_per_siklus.min'      => 'Jumlah tutup per siklus tidak boleh negatif.',
            'batas_minimum_ml.required'        => 'Batas minimum stok (dalam ml) wajib diisi.',
            'batas_minimum_ml.min'             => 'Batas minimum stok tidak boleh negatif.',
        ];
    }
}
