<?php

namespace App\Models;

use App\Models\QrisTransaksi;
use App\Services\QrisGeneratorService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    public $incrementing = true;
    protected $keyType = 'int';

    public const BAYAR_BELUM_BAYAR = 'Belum Bayar';
    public const BAYAR_DP          = 'DP';
    public const BAYAR_LUNAS       = 'Lunas';

    public const DAFTAR_STATUS_PEMBAYARAN = [
        self::BAYAR_BELUM_BAYAR,
        self::BAYAR_DP,
        self::BAYAR_LUNAS,
    ];

    public const DAFTAR_STATUS_PESANAN = [
        'Diterima',
        'Sedang Diproses',
        'Dicuci',
        'Dikeringkan',
        'Dijemur',
        'Disetrika',
        'Dikemas',
        'Sebagian Siap',
        'Siap Diambil',
        'Sebagian Diambil',
        'Sudah Diambil',
        'Dibatalkan',
    ];

    protected $fillable = [
        'id_pelanggan',
        'id_user',
        'no_nota',
        'tanggal_transaksi',
        'estimasi_selesai',
        'total_harga',
        'total_bayar',
        'sisa_tagihan',
        'status_pembayaran',
        'status_pesanan',
        'waktu_siap_diambil',
        'waktu_diambil',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi'  => 'datetime',
            'estimasi_selesai'   => 'datetime',
            'waktu_siap_diambil' => 'datetime',
            'waktu_diambil'      => 'datetime',
            'total_harga'        => 'decimal:2',
            'total_bayar'        => 'decimal:2',
            'sisa_tagihan'       => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_transaksi';
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusPesanan::class, 'id_transaksi', 'id_transaksi')
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_transaksi', 'id_transaksi')
            ->orderBy('tanggal_bayar')
            ->orderBy('id_pembayaran');
    }

    public function notifikasiWa(): HasMany
    {
        return $this->hasMany(RiwayatNotifikasiWa::class, 'id_transaksi', 'id_transaksi')
            ->orderByDesc('waktu_pengiriman')
            ->orderByDesc('id_notifikasi');
    }

    public function qrisTransaksi(): HasMany
    {
        return $this->hasMany(QrisTransaksi::class, 'id_transaksi', 'id_transaksi')
            ->orderByDesc('id_qris');
    }

    public function getTotalDibayarAttribute(): float
    {
        if ($this->relationLoaded('pembayaran')) {
            return round((float) $this->pembayaran->sum('jumlah_bayar'), 2);
        }

        return round((float) ($this->attributes['total_bayar'] ?? 0), 2);
    }

    public function getSisaTagihanAktualAttribute(): float
    {
        $totalTagihan = round((float) $this->total_harga, 2);
        $sisa = round($totalTagihan - $this->total_dibayar, 2);

        return max(0.0, $sisa);
    }

    public function getStatusPembayaranLabelAttribute(): string
    {
        $totalTagihan = round((float) $this->total_harga, 2);
        $dibayar = $this->total_dibayar;

        if ($dibayar <= 0) {
            return self::BAYAR_BELUM_BAYAR;
        }

        if ($dibayar < $totalTagihan) {
            return self::BAYAR_DP;
        }

        return self::BAYAR_LUNAS;
    }

    public function getPembayaranBadgeColorAttribute(): string
    {
        return match ($this->status_pembayaran_label) {
            self::BAYAR_LUNAS       => 'success',
            self::BAYAR_DP          => 'warning',
            self::BAYAR_BELUM_BAYAR => 'danger',
            default                 => 'secondary',
        };
    }

    public function isLunas(): bool
    {
        return $this->status_pembayaran_label === self::BAYAR_LUNAS;
    }

    public function isDp(): bool
    {
        return $this->status_pembayaran_label === self::BAYAR_DP;
    }

    /**
     * Menghasilkan string payload QRIS Dinamis EMVCo sesuai sisa tagihan (atau total harga jika sudah lunas).
     */
    public function getQrisPayloadAttribute(): string
    {
        $nominalTarget = $this->sisa_tagihan_aktual > 0
            ? $this->sisa_tagihan_aktual
            : (float) $this->total_harga;

        return app(QrisGeneratorService::class)->generateDynamicPayload($nominalTarget, $this->no_nota);
    }

    public function getTotalHargaFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->total_harga, 0, ',', '.');
    }

    public function getTotalDibayarFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->total_dibayar, 0, ',', '.');
    }

    public function getSisaTagihanFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->sisa_tagihan_aktual, 0, ',', '.');
    }

    public function getSisaTagihanAktualFormattedAttribute(): string
    {
        return $this->sisa_tagihan_formatted;
    }

    public function getStatusPengerjaanLabelAttribute(): string
    {
        return $this->attributes['status_pesanan'] ?: 'Diterima';
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status_pengerjaan_label) {
            'Diterima'         => 'secondary',
            'Dicuci'           => 'info',
            'Dikeringkan'      => 'primary',
            'Dijemur'          => 'primary',
            'Disetrika'        => 'warning',
            'Dikemas'          => 'purple',
            'Sedang Diproses'  => 'warning',
            'Sebagian Siap'    => 'info',
            'Siap Diambil'     => 'success',
            'Sebagian Diambil' => 'primary',
            'Sudah Diambil'    => 'dark',
            'Dibatalkan'       => 'danger',
            default            => 'secondary',
        };
    }

    /**
     * Alias yang dipakai view (status_pesanan_badge_color).
     * Tanpa ini, badge status pesanan di seluruh halaman ter-render kosong.
     */
    public function getStatusPesananBadgeColorAttribute(): string
    {
        return $this->status_badge_color;
    }

    /**
     * Alias yang dipakai view (status_pembayaran_badge_color).
     * Tanpa ini, badge status pembayaran di seluruh halaman ter-render kosong.
     */
    public function getStatusPembayaranBadgeColorAttribute(): string
    {
        return $this->pembayaran_badge_color;
    }
}
