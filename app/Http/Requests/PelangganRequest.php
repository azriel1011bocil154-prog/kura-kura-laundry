<?php

namespace App\Http\Requests;

use App\Models\Pelanggan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PelangganRequest extends FormRequest
{
    /**
     * Otorisasi request: Owner dan Admin sama-sama diizinkan mengelola data pelanggan.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOwner() || $user->isAdmin());
    }

    /**
     * Bersihkan spasi berlebih pada input sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('no_telepon')) {
            // Hapus spasi atau tanda hubung agar format nomor WhatsApp konsisten di database
            $cleanedPhone = preg_replace('/[\s\-]+/', '', (string) $this->input('no_telepon'));
            $this->merge([
                'no_telepon' => $cleanedPhone,
            ]);
        }

        if ($this->has('nama')) {
            $this->merge([
                'nama' => trim((string) $this->input('nama')),
            ]);
        }
    }

    /**
     * Aturan validasi untuk tambah dan edit pelanggan.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Ambil objek atau ID pelanggan saat proses update agar validasi unique mengabaikan dirinya sendiri
        $routePelanggan = $this->route('pelanggan') ?? $this->route('customer');
        $ignoreId = $routePelanggan instanceof Pelanggan
            ? $routePelanggan->id_pelanggan
            : $routePelanggan;

        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_telepon' => [
                'required',
                'string',
                'min:10',
                'max:20',
                // Format nomor telepon/WhatsApp Indonesia yang valid (contoh: 0812..., 62812..., +62812...)
                'regex:/^(\+62|62|0)8[1-9][0-9]{6,12}$/',
                Rule::unique('pelanggan', 'no_telepon')->ignore($ignoreId, 'id_pelanggan'),
            ],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Pesan kesalahan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama pelanggan wajib diisi.',
            'nama.max' => 'Nama pelanggan maksimal terdiri dari :max karakter.',
            'no_telepon.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'no_telepon.min' => 'Nomor telepon minimal terdiri dari :min digit.',
            'no_telepon.max' => 'Nomor telepon maksimal terdiri dari :max karakter.',
            'no_telepon.regex' => 'Format nomor WhatsApp tidak valid (gunakan awalan 08, 628, atau +628 dengan panjang 10–15 digit).',
            'no_telepon.unique' => 'Nomor telepon / WhatsApp ini sudah terdaftar pada pelanggan lain.',
            'alamat.max' => 'Alamat pelanggan maksimal terdiri dari :max karakter.',
        ];
    }
}
