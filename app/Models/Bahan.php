<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    use HasFactory;

    protected $table = 'bahan';
    protected $primaryKey = 'id_bahan';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'nama_bahan',
        'kategori',
        'volume_kemasan_ml',
        'volume_tutup_ml',
        'jumlah_tutup_per_siklus',
        'stok_ml',
        'batas_minimum_ml',
        'digunakan_saat_cuci',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'volume_kemasan_ml'       => 'decimal:2',
            'volume_tutup_ml'         => 'decimal:2',
            'jumlah_tutup_per_siklus' => 'decimal:2',
            'stok_ml'                 => 'decimal:2',
            'batas_minimum_ml'        => 'decimal:2',
            'digunakan_saat_cuci'     => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_bahan';
    }

    /**
     * Relasi One-to-Many ke Riwayat Pembelian Bahan (Stok Masuk).
     */
    public function pembelianBahan(): HasMany
    {
        return $this->hasMany(PembelianBahan::class, 'id_bahan', 'id_bahan')
            ->orderByDesc('tanggal_pembelian')
            ->orderByDesc('id_pembelian');
    }

    /**
     * Relasi One-to-Many ke Riwayat Pemakaian Bahan (Stok Keluar).
     */
    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class, 'id_bahan', 'id_bahan')
            ->orderByDesc('waktu_pemakaian')
            ->orderByDesc('id_pemakaian');
    }

    public function layanan(): BelongsToMany
    {
        return $this->belongsToMany(Layanan::class, 'layanan_bahan', 'id_bahan', 'id_layanan')
            ->withTimestamps();
    }

    /**
     * Apakah stok saat ini mencapai atau kurang dari batas minimum?
     */
    public function isStokMenipis(): bool
    {
        return (float) $this->stok_ml <= (float) $this->batas_minimum_ml;
    }

    /**
     * Label status stok: 'Menipis' (jika stok <= batas_minimum) atau 'Normal'.
     */
    public function getStatusStokLabelAttribute(): string
    {
        if ((float) $this->stok_ml <= 0) {
            return 'Habis';
        }

        return $this->isStokMenipis() ? 'Menipis' : 'Normal';
    }

    /**
     * Warna badge Bootstrap sesuai status stok.
     */
    public function getStatusBadgeColorAttribute(): string
    {
        if ((float) $this->stok_ml <= 0) {
            return 'danger';
        }

        return $this->isStokMenipis() ? 'warning' : 'success';
    }

    /**
     * Volume yang dibutuhkan untuk 1 siklus pencucian (ml):
     * Rumus: jumlah_tutup_per_siklus * volume_tutup_ml
     */
    public function getVolumePerSiklusMlAttribute(): float
    {
        if (!$this->digunakan_saat_cuci) {
            return 0.0;
        }

        return round((float) $this->jumlah_tutup_per_siklus * (float) $this->volume_tutup_ml, 2);
    }

    /**
     * Perkiraan sisa berapa siklus pencucian yang masih bisa dilayani dengan stok saat ini.
     */
    public function getEstimasiSisaSiklusAttribute(): ?int
    {
        $perSiklus = $this->volume_per_siklus_ml;
        if ($perSiklus <= 0) {
            return null;
        }

        return (int) floor((float) $this->stok_ml / $perSiklus);
    }

    public function getStokMlFormattedAttribute(): string
    {
        return number_format((float) $this->stok_ml, 0, ',', '.') . ' ml';
    }

    public function getBatasMinimumMlFormattedAttribute(): string
    {
        return number_format((float) $this->batas_minimum_ml, 0, ',', '.') . ' ml';
    }

    public function getVolumeKemasanMlFormattedAttribute(): string
    {
        return number_format((float) $this->volume_kemasan_ml, 0, ',', '.') . ' ml';
    }

    public function getVolumeTutupMlFormattedAttribute(): string
    {
        $val = (float) $this->volume_tutup_ml;
        $formatted = floor($val) == $val
            ? number_format($val, 0, ',', '.')
            : rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');

        return $formatted . ' ml';
    }

    public function getJumlahTutupFormattedAttribute(): string
    {
        $val = (float) $this->jumlah_tutup_per_siklus;
        $formatted = floor($val) == $val
            ? number_format($val, 0, ',', '.')
            : rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');

        return $formatted . ' tutup';
    }
}
