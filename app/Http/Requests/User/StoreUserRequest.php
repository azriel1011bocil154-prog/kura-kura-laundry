<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Otorisasi: Hanya Owner yang boleh menambahkan pengguna baru.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isOwner();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'  => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'phone' => trim((string) $this->input('phone', '')) ?: null,
        ]);
    }

    /**
     * Aturan validasi tambah akun Admin baru.
     * Role akun baru dikunci sebagai Admin secara default (Owner tidak membuat akun Owner baru melalui form Admin biasa).
     */
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,12}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'name.max'           => 'Nama lengkap maksimal :max karakter.',
            'email.required'     => 'Alamat email wajib diisi.',
            'email.email'        => 'Format alamat email tidak valid.',
            'email.unique'       => 'Alamat email ini sudah digunakan oleh akun pengguna lain.',
            'phone.regex'        => 'Format nomor WhatsApp/telepon tidak valid (gunakan awalan 08 atau 628, 10–15 digit).',
            'password.required'  => 'Kata sandi (password) wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'       => 'Kata sandi minimal harus terdiri dari :min karakter.',
        ];
    }
}
