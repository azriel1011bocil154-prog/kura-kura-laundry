<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailTransaksi extends Model
{
    use HasFactory;

    public const STATUS_DITERIMA      = 'Diterima';
    public const STATUS_DICUCI        = 'Dicuci';
    public const STATUS_DIKERINGKAN   = 'Dikeringkan';
    public const STATUS_DIJEMUR       = 'Dijemur';
    public const STATUS_DISETRIKA     = 'Disetrika';
    public const STATUS_DIKEMAS       = 'Dikemas';
    public const STATUS_SIAP_DIAMBIL  = 'Siap Diambil';
    public const STATUS_SUDAH_DIAMBIL = 'Sudah Diambil';

    public const METODE_MESIN = 'mesin';
    public const METODE_JEMUR = 'jemur';

    protected $table = 'detail_transaksi';
    protected $primaryKey = 'id_detail';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'id_transaksi',
        'id_layanan',
        'nama_layanan_snapshot',
        'kategori_harga_snapshot',
        'satuan_snapshot',
        'jumlah',
        'harga_satuan',
        'subtotal',
        'status_proses',
        'estimasi_selesai',
        'metode_pengeringan',
        'jumlah_siklus_cuci',
        'stok_cuci_dikurangi',
        'waktu_siap_diambil',
        'waktu_diambil',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'              => 'decimal:2',
            'harga_satuan'        => 'decimal:2',
            'subtotal'            => 'decimal:2',
            'estimasi_selesai'    => 'datetime',
            'jumlah_siklus_cuci'  => 'integer',
            'stok_cuci_dikurangi' => 'boolean',
            'waktu_siap_diambil'  => 'datetime',
            'waktu_diambil'       => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_detail';
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'id_layanan', 'id_layanan');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusPesanan::class, 'id_detail', 'id_detail')
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat');
    }

    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class, 'id_detail', 'id_detail')
            ->orderByDesc('waktu_pemakaian')
            ->orderByDesc('id_pemakaian');
    }

    public function notifikasiWa(): HasMany
    {
        return $this->hasMany(RiwayatNotifikasiWa::class, 'id_detail', 'id_detail')
            ->orderByDesc('waktu_pengiriman')
            ->orderByDesc('id_notifikasi');
    }

    public function getNamaLayananDisplayAttribute(): string
    {
        return $this->layanan?->nama_layanan
            ?: ($this->attributes['nama_layanan_snapshot'] ?? 'Layanan Laundry');
    }

    public function getKategoriHargaDisplayAttribute(): string
    {
        return $this->layanan?->kategori_harga
            ?: ($this->attributes['kategori_harga_snapshot'] ?? 'Reguler');
    }

    public function getSatuanDisplayAttribute(): string
    {
        return $this->layanan?->satuan
            ?: ($this->attributes['satuan_snapshot'] ?? 'Kg');
    }

    public function getStatusProsesAktifAttribute(): string
    {
        return $this->attributes['status_proses'] ?: self::STATUS_DITERIMA;
    }

    public function isSelesaiDiambil(): bool
    {
        return $this->status_proses_aktif === self::STATUS_SUDAH_DIAMBIL;
    }

    public function getStokSudahDipotongAttribute(): bool
    {
        return (bool) ($this->attributes['stok_cuci_dikurangi'] ?? false);
    }

    public function getJadwalEstimasiItemAttribute()
    {
        if ($this->estimasi_selesai) {
            return $this->estimasi_selesai;
        }

        return $this->transaksi ? $this->transaksi->estimasi_selesai : null;
    }

    public function getAlurTahapanAttribute(): array
    {
        $perluCuci = $this->layanan ? (bool) $this->layanan->perlu_cuci : true;
        $perluSetrika = $this->layanan ? (bool) $this->layanan->perlu_setrika : true;

        $tahapan = [self::STATUS_DITERIMA];

        if ($perluCuci) {
            $tahapan[] = self::STATUS_DICUCI;

            if ($this->metode_pengeringan === self::METODE_MESIN || $this->status_proses_aktif === self::STATUS_DIKERINGKAN) {
                $tahapan[] = self::STATUS_DIKERINGKAN;
            } elseif ($this->metode_pengeringan === self::METODE_JEMUR || $this->status_proses_aktif === self::STATUS_DIJEMUR) {
                $tahapan[] = self::STATUS_DIJEMUR;
            } else {
                $tahapan[] = 'Dikeringkan / Dijemur';
            }
        }

        if ($perluSetrika) {
            $tahapan[] = self::STATUS_DISETRIKA;
        }

        $tahapan[] = self::STATUS_DIKEMAS;
        $tahapan[] = self::STATUS_SIAP_DIAMBIL;
        $tahapan[] = self::STATUS_SUDAH_DIAMBIL;

        return $tahapan;
    }

    public function isMenungguPilihanPengeringan(): bool
    {
        $perluCuci = $this->layanan ? (bool) $this->layanan->perlu_cuci : true;

        return $perluCuci && $this->status_proses_aktif === self::STATUS_DICUCI;
    }

    public function getTahapBerikutnyaAttribute(): ?string
    {
        $current = $this->status_proses_aktif;
        $perluCuci = $this->layanan ? (bool) $this->layanan->perlu_cuci : true;
        $perluSetrika = $this->layanan ? (bool) $this->layanan->perlu_setrika : true;

        if ($current === self::STATUS_DITERIMA) {
            if ($perluCuci) {
                return self::STATUS_DICUCI;
            }
            if ($perluSetrika) {
                return self::STATUS_DISETRIKA;
            }
            return self::STATUS_DIKEMAS;
        }

        if ($current === self::STATUS_DICUCI) {
            return 'PILIH_PENGERINGAN';
        }

        if (in_array($current, [self::STATUS_DIKERINGKAN, self::STATUS_DIJEMUR], true)) {
            return $perluSetrika ? self::STATUS_DISETRIKA : self::STATUS_DIKEMAS;
        }

        if ($current === self::STATUS_DISETRIKA) {
            return self::STATUS_DIKEMAS;
        }

        if ($current === self::STATUS_DIKEMAS) {
            return self::STATUS_SIAP_DIAMBIL;
        }

        if ($current === self::STATUS_SIAP_DIAMBIL) {
            return self::STATUS_SUDAH_DIAMBIL;
        }

        return null;
    }

    public function getNextStatusOptionsAttribute(): array
    {
        $next = $this->tahap_berikutnya;
        if ($next === null) {
            return [];
        }
        if ($next === 'PILIH_PENGERINGAN') {
            return [self::STATUS_DIKERINGKAN, self::STATUS_DIJEMUR];
        }
        return [$next];
    }

    public function getPersentaseProgresAttribute(): int
    {
        $alur = $this->alur_tahapan;
        $current = $this->status_proses_aktif;

        $index = array_search($current, $alur, true);
        if ($index === false) {
            return 15;
        }

        $totalSteps = count($alur) - 1;
        if ($totalSteps <= 0) {
            return 100;
        }

        return (int) round(($index / $totalSteps) * 100);
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status_proses_aktif) {
            self::STATUS_DITERIMA      => 'secondary',
            self::STATUS_DICUCI        => 'info',
            self::STATUS_DIKERINGKAN   => 'primary',
            self::STATUS_DIJEMUR       => 'primary',
            self::STATUS_DISETRIKA     => 'warning',
            self::STATUS_DIKEMAS       => 'purple',
            self::STATUS_SIAP_DIAMBIL  => 'success',
            self::STATUS_SUDAH_DIAMBIL => 'dark',
            default                    => 'secondary',
        };
    }

    public function getJumlahFormattedAttribute(): string
    {
        $val = (float) $this->jumlah;

        if (floor($val) == $val) {
            return number_format($val, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
    }

    public function getHargaSatuanFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->harga_satuan, 0, ',', '.');
    }

    public function getSubtotalFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->subtotal, 0, ',', '.');
    }
}
