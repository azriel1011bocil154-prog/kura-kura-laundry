<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    public const METODE_TUNAI = 'Tunai';
    public const METODE_QRIS  = 'QRIS';

    public const DAFTAR_METODE = [
        self::METODE_TUNAI,
        self::METODE_QRIS,
    ];

    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'kode_pembayaran',
        'id_transaksi',
        'id_user',
        'jumlah_bayar',
        'metode_pembayaran',
        'tanggal_bayar',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar'  => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_pembayaran';
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function getJumlahBayarFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->jumlah_bayar, 0, ',', '.');
    }
}
