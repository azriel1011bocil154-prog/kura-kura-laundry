<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembelianBahan extends Model
{
    use HasFactory;

    protected $table = 'pembelian_bahan';
    protected $primaryKey = 'id_pembelian';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'kode_pembelian',
        'id_bahan',
        'id_user',
        'jumlah_kemasan',
        'volume_per_kemasan_ml',
        'total_volume_masuk_ml',
        'harga_per_kemasan',
        'total_harga',
        'tanggal_pembelian',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kemasan'        => 'integer',
            'volume_per_kemasan_ml' => 'decimal:2',
            'total_volume_masuk_ml' => 'decimal:2',
            'harga_per_kemasan'     => 'decimal:2',
            'total_harga'           => 'decimal:2',
            'tanggal_pembelian'     => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_pembelian';
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function getHargaPerKemasanFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->harga_per_kemasan, 0, ',', '.');
    }

    public function getTotalHargaFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->total_harga, 0, ',', '.');
    }

    public function getTotalVolumeMasukFormattedAttribute(): string
    {
        return '+' . number_format((float) $this->total_volume_masuk_ml, 0, ',', '.') . ' ml';
    }
}
