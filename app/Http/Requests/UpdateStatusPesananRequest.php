<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isOwner() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $metode = $this->input('metode_pengeringan');
        if ($metode === 'Dikeringkan') {
            $this->merge(['metode_pengeringan' => 'mesin']);
        } elseif ($metode === 'Dijemur') {
            $this->merge(['metode_pengeringan' => 'jemur']);
        }
    }

    public function rules(): array
    {
        return [
            'jumlah_siklus' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],
            'metode_pengeringan' => [
                'nullable',
                Rule::in(['mesin', 'jemur']),
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah_siklus.integer' => 'Jumlah siklus pencucian harus berupa angka bulat.',
            'jumlah_siklus.min'     => 'Jumlah siklus pencucian minimal adalah 1 siklus.',
            'jumlah_siklus.max'     => 'Jumlah siklus pencucian maksimal adalah 50 siklus.',
            'metode_pengeringan.in' => 'Metode pengeringan hanya boleh dipilih: Mesin Pengering atau Dijemur.',
            'keterangan.max'        => 'Catatan perubahan status maksimal :max karakter.',
        ];
    }
}
