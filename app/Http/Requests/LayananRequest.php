<?php

namespace App\Http\Requests;

use App\Models\Layanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LayananRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isOwner();
    }

    protected function prepareForValidation(): void
    {
        $rawHarga = (string) $this->input('harga', '');
        if ($rawHarga !== '' && preg_match('/^[0-9.]+$/', $rawHarga) && substr_count($rawHarga, '.') >= 1) {
            $parts = explode('.', $rawHarga);
            if (strlen(end($parts)) === 3) {
                $rawHarga = str_replace('.', '', $rawHarga);
            }
        }

        $this->merge([
            'nama_layanan'   => trim((string) $this->input('nama_layanan', '')),
            'kategori_harga' => trim((string) $this->input('kategori_harga', '')),
            'estimasi_jam'   => (int) $this->input('estimasi_jam', 48),
            'harga'          => $rawHarga,
            'perlu_cuci'     => $this->boolean('perlu_cuci'),
            'perlu_setrika'  => $this->boolean('perlu_setrika'),
            'status_aktif'   => $this->has('status_aktif') ? $this->boolean('status_aktif') : true,
        ]);
    }

    public function rules(): array
    {
        $routeLayanan = $this->route('layanan');
        $ignoreId = $routeLayanan instanceof Layanan
            ? $routeLayanan->id_layanan
            : $routeLayanan;

        return [
            'nama_layanan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('layanan', 'nama_layanan')
                    ->where(fn ($query) => $query
                        ->where('jenis_layanan', $this->input('jenis_layanan'))
                        ->where('kategori_harga', $this->input('kategori_harga'))
                    )
                    ->ignore($ignoreId, 'id_layanan'),
            ],
            'jenis_layanan'  => ['required', Rule::in(['Kiloan', 'Satuan'])],
            'satuan'         => ['required', Rule::in(['Kg', 'Pcs', 'Set'])],
            'kategori_harga' => ['required', 'string', 'max:50'],
            'estimasi_jam'   => ['required', 'integer', Rule::in([12, 24, 48, 72])],
            'harga'          => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'max_menerima'   => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'perlu_cuci'     => ['required', 'boolean'],
            'perlu_setrika'  => ['required', 'boolean'],
            'status_aktif'   => ['required', 'boolean'],
            'bahan_ids'      => ['nullable', 'array'],
            'bahan_ids.*'    => ['integer', 'exists:bahan,id_bahan'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $jenis = $this->input('jenis_layanan');
                $satuan = $this->input('satuan');

                if ($jenis === 'Kiloan' && $satuan !== 'Kg') {
                    $validator->errors()->add('satuan', 'Layanan Kiloan wajib menggunakan satuan Kg.');
                }

                if ($jenis === 'Satuan' && !in_array($satuan, ['Pcs', 'Set'], true)) {
                    $validator->errors()->add('satuan', 'Layanan Satuan wajib menggunakan satuan Pcs atau Set (bilangan bulat).');
                }

                if (!$this->boolean('perlu_cuci') && !$this->boolean('perlu_setrika')) {
                    $validator->errors()->add('perlu_cuci', 'Setiap layanan wajib melewati minimal satu tahapan proses (Pencucian atau Penyetrikaan).');
                }
            }
        ];
    }

    public function messages(): array
    {
        return [
            'nama_layanan.required'   => 'Nama layanan wajib diisi.',
            'nama_layanan.unique'     => 'Kombinasi nama layanan, jenis, dan kategori tersebut sudah terdaftar.',
            'jenis_layanan.required'  => 'Jenis layanan wajib dipilih.',
            'satuan.required'         => 'Satuan layanan wajib dipilih (Kg, Pcs, atau Set).',
            'satuan.in'               => 'Satuan hanya mendukung Kg, Pcs, atau Set.',
            'kategori_harga.required' => 'Kategori layanan wajib diisi.',
            'estimasi_jam.required'   => 'Paket waktu estimasi selesai wajib dipilih.',
            'estimasi_jam.in'         => 'Paket estimasi harus dipilih antara Kilat 12 Jam, Express 24 Jam, Reguler 2 Hari, atau Reguler 3 Hari.',
            'harga.required'          => 'Harga layanan wajib diisi.',
            'harga.gt'                => 'Harga layanan harus lebih besar dari Rp 0.',
        ];
    }
}
