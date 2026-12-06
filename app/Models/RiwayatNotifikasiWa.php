<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatNotifikasiWa extends Model
{
    use HasFactory;

    public const STATUS_TERKIRIM = 'Terkirim';
    public const STATUS_SIMULASI = 'Simulasi (Mode Uji)';
    public const STATUS_GAGAL    = 'Gagal';

    /**
     * Daftar status pesanan yang wajib memicu notifikasi WhatsApp otomatis pada Tahap 9.
     */
    public const STATUS_TRIGGER_WA = [
        DetailTransaksi::STATUS_DICUCI,
        DetailTransaksi::STATUS_DIKERINGKAN,
        DetailTransaksi::STATUS_DIJEMUR,
        DetailTransaksi::STATUS_DISETRIKA,
        DetailTransaksi::STATUS_DIKEMAS,
        DetailTransaksi::STATUS_SIAP_DIAMBIL,
        DetailTransaksi::STATUS_SUDAH_DIAMBIL,
    ];

    protected $table = 'riwayat_notifikasi_wa';
    protected $primaryKey = 'id_notifikasi';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'id_transaksi',
        'id_detail',
        'status_trigger',
        'nomor_tujuan',
        'isi_pesan',
        'status_pengiriman',
        'percobaan_kirim',
        'respons_fonnte',
        'pesan_error',
        'waktu_pengiriman',
    ];

    protected function casts(): array
    {
        return [
            'percobaan_kirim'  => 'integer',
            'waktu_pengiriman' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_notifikasi';
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function detailTransaksi(): BelongsTo
    {
        return $this->belongsTo(DetailTransaksi::class, 'id_detail', 'id_detail');
    }

    /**
     * Apakah notifikasi ini sudah berhasil terkirim ke WhatsApp pelanggan?
     */
    public function isTerkirim(): bool
    {
        return $this->status_pengiriman === self::STATUS_TERKIRIM;
    }

    /**
     * Apakah notifikasi ini dapat dikirim ulang (ketika statusnya Gagal atau Simulasi)?
     */
    public function canRetry(): bool
    {
        return $this->status_pengiriman !== self::STATUS_TERKIRIM;
    }

    public function getBadgeColorAttribute(): string
    {
        return match ($this->status_pengiriman) {
            self::STATUS_TERKIRIM => 'success',
            self::STATUS_SIMULASI => 'info',
            self::STATUS_GAGAL    => 'danger',
            default               => 'secondary',
        };
    }
}
