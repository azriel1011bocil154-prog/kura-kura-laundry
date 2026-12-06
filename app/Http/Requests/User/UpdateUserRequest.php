<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    /**
     * Otorisasi: Hanya Owner yang boleh mengubah data pengguna.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isOwner();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'      => trim((string) $this->input('name', '')),
            'email'     => strtolower(trim((string) $this->input('email', ''))),
            'phone'     => trim((string) $this->input('phone', '')) ?: null,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    /**
     * Aturan validasi edit pengguna.
     * Tidak mewajibkan penggantian password ketika hanya mengubah nama, email, role, atau status.
     */
    public function rules(): array
    {
        $targetUser = $this->route('user');
        $ignoreId = $targetUser instanceof User ? $targetUser->id : $targetUser;

        return [
            'name'      => ['required', 'string', 'max:100'],
            'email'     => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($ignoreId),
            ],
            'phone'     => ['nullable', 'string', 'max:25', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,12}$/'],
            'role'      => ['required', Rule::in([User::ROLE_OWNER, User::ROLE_ADMIN])],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Validasi aturan keamanan Role & Status Akun Owner:
     * 1. Owner tidak boleh menonaktifkan akunnya sendiri yang sedang login.
     * 2. Owner tidak boleh menurunkan role akunnya sendiri menjadi Admin.
     * 3. Sistem wajib selalu memiliki minimal satu akun Owner yang aktif.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var User|null $targetUser */
                $targetUser = $this->route('user');
                $currentUser = $this->user();

                if (!$targetUser instanceof User || !$currentUser instanceof User) {
                    return;
                }

                $newRole = (string) $this->input('role');
                $newIsActive = $this->boolean('is_active');

                // Proteksi akun Owner yang sedang digunakan login saat ini
                if ($targetUser->id === $currentUser->id) {
                    if (!$newIsActive) {
                        $validator->errors()->add(
                            'is_active',
                            'Anda tidak dapat menonaktifkan akun Owner yang sedang Anda gunakan saat ini.'
                        );
                    }

                    if ($newRole !== User::ROLE_OWNER) {
                        $validator->errors()->add(
                            'role',
                            'Anda tidak dapat mengubah role akun Owner Anda sendiri menjadi Admin.'
                        );
                    }
                }

                // Pastikan sistem tidak kehilangan seluruh Owner aktif
                if ($targetUser->isOwner() && ($newRole !== User::ROLE_OWNER || !$newIsActive)) {
                    $otherActiveOwnersCount = User::where('role', User::ROLE_OWNER)
                        ->where('is_active', true)
                        ->where('id', '!=', $targetUser->id)
                        ->count();

                    if ($otherActiveOwnersCount < 1) {
                        $validator->errors()->add(
                            'role',
                            'Tindakan ditolak! Sistem wajib memiliki minimal satu akun Owner yang berstatus Aktif.'
                        );
                    }
                }
            }
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email'    => 'Format alamat email tidak valid.',
            'email.unique'   => 'Alamat email ini sudah digunakan oleh pengguna lain.',
            'phone.regex'    => 'Format nomor WhatsApp/telepon tidak valid (gunakan awalan 08 atau 628).',
            'role.required'  => 'Role pengguna wajib dipilih.',
            'role.in'        => 'Role pengguna hanya boleh bernilai Owner atau Admin.',
        ];
    }
}
