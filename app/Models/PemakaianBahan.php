<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemakaianBahan extends Model
{
    use HasFactory;

    protected $table = 'pemakaian_bahan';
    protected $primaryKey = 'id_pemakaian';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'id_transaksi',
        'id_detail',
        'id_bahan',
        'id_user',
        'jumlah_siklus',
        'jumlah_tutup',
        'volume_tutup_ml',
        'volume_terpakai_ml',
        'waktu_pemakaian',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_siklus'      => 'integer',
            'jumlah_tutup'       => 'decimal:2',
            'volume_tutup_ml'    => 'decimal:2',
            'volume_terpakai_ml' => 'decimal:2',
            'waktu_pemakaian'    => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_pemakaian';
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function detailTransaksi(): BelongsTo
    {
        return $this->belongsTo(DetailTransaksi::class, 'id_detail', 'id_detail');
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function getVolumeTerpakaiFormattedAttribute(): string
    {
        return '-' . number_format((float) $this->volume_terpakai_ml, 0, ',', '.') . ' ml';
    }

    public function getJumlahTutupFormattedAttribute(): string
    {
        $val = (float) $this->jumlah_tutup;
        $formatted = floor($val) == $val
            ? number_format($val, 0, ',', '.')
            : rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');

        return $formatted . ' tutup';
    }
}
