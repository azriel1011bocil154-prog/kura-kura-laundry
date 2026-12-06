<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrisTransaksi extends Model
{
    use HasFactory;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_PAID     = 'paid';
    public const STATUS_EXPIRED  = 'expired';
    public const STATUS_FAILED   = 'failed';
    public const STATUS_REVIEW   = 'review';

    public const DAFTAR_STATUS = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_EXPIRED,
        self::STATUS_FAILED,
        self::STATUS_REVIEW,
    ];

    protected $table = 'qris_transaksi';
    protected $primaryKey = 'id_qris';
    public $incrementing = true;
    protected $keyType = 'int';

    /**
     * Hanya kolom yang diisi dari response gateway.
     * status / paid_at / id_pembayaran sengaja TIDAK fillable:
     * kolom itu hanya boleh diubah lewat alur internal service.
     */
    protected $fillable = [
        'id_transaksi',
        'id_user',
        'order_id',
        'amount',
        'qr_string',
        'qr_url',
        'gateway_payload',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'           => 'decimal:2',
            'gateway_payload'  => 'array',
            'expires_at'       => 'datetime',
            'paid_at'          => 'datetime',
        ];
    }

    // --- Relasi ---
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    // --- Scope ---
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeAktif($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('expires_at', '>', now());
    }

    // --- Helper ---
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }
}
