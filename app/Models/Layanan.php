<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use App\Models\Transaksi;

class Layanan extends Model
{
    use HasFactory;

    protected $table = 'layanan';
    protected $primaryKey = 'id_layanan';
    public $incrementing = true;
    protected $keyType = 'int';

    public const JENIS_KILOAN = 'Kiloan';
    public const JENIS_SATUAN = 'Satuan';

    /**
     * Satuan yang diizinkan (m2 telah dihapus sesuai revisi).
     * Kg: Mendukung angka desimal (contoh 0.2 kg atau 2.5 kg).
     * Pcs & Set: Wajib bilangan bulat (integer).
     */
    public const SATUAN_LIST = ['Kg', 'Pcs', 'Set'];

    /**
     * Pilihan Paket Durasi Estimasi Selesai Otomatis.
     */
    public const ESTIMASI_OPTIONS = [
        12 => 'Kilat 12 Jam',
        24 => 'Express 24 Jam',
        48 => 'Reguler 2 Hari (48 Jam)',
        72 => 'Reguler 3 Hari (72 Jam)',
    ];

    public const KATEGORI_SUGGESTIONS = [
        'Reguler (2 Hari)',
        'Reguler (3 Hari)',
        'Express 24 Jam',
        'Kilat 12 Jam',
        'Premium',
        'Ekonomi',
    ];

    protected $fillable = [
        'nama_layanan',
        'jenis_layanan',
        'satuan',
        'kategori_harga',
        'estimasi_jam',
        'harga',
        'max_menerima',
        'perlu_cuci',
        'perlu_setrika',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_jam'  => 'integer',
            'harga'         => 'decimal:2',
            'max_menerima'  => 'integer',
            'perlu_cuci'    => 'boolean',
            'perlu_setrika' => 'boolean',
            'status_aktif'  => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id_layanan';
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    /**
     * Layanan yang masih dapat menerima pesanan: tanpa batas (max_menerima NULL)
     * atau sisa kapasitas > 0. Jumlah aktif dihitung dari detail transaksi yang
     * belum lunas, konsisten dengan accessor jumlah_aktif.
     */
    public function scopeKapasitasTersedia(Builder $query): Builder
    {
        $layanan = $this->getTable();

        return $query->where(function (Builder $q) use ($layanan) {
            $q->whereNull("{$layanan}.max_menerima")
                ->orWhereRaw(
                    "({$layanan}.max_menerima - COALESCE((
                        SELECT SUM(dt.jumlah)
                        FROM detail_transaksi AS dt
                        INNER JOIN transaksi AS t ON t.id_transaksi = dt.id_transaksi
                        WHERE dt.id_layanan = {$layanan}.id_layanan
                          AND t.status_pembayaran != ?
                    ), 0)) > 0",
                    [Transaksi::BAYAR_LUNAS]
                );
        });
    }

    public function detailTransaksi(): ?HasMany
    {
        if (class_exists(\App\Models\DetailTransaksi::class)) {
            return $this->hasMany(\App\Models\DetailTransaksi::class, 'id_layanan', 'id_layanan');
        }

        return null;
    }

    public function bahan(): BelongsToMany
    {
        return $this->belongsToMany(Bahan::class, 'layanan_bahan', 'id_layanan', 'id_bahan')
            ->withTimestamps();
    }

    public function isUsedInTransaksi(): bool
    {
        if (Schema::hasTable('detail_transaksi')) {
            return \Illuminate\Support\Facades\DB::table('detail_transaksi')
                ->where('id_layanan', $this->id_layanan)
                ->exists();
        }

        return false;
    }

    /**
     * Apakah satuan layanan ini mengizinkan input desimal?
     * Hanya satuan 'Kg' yang boleh desimal; 'Pcs' dan 'Set' wajib bilangan bulat.
     */
    public function getJumlahAktifAttribute(): float
    {
        if (!Schema::hasTable('detail_transaksi')) {
            return 0.0;
        }

        return (float) \App\Models\DetailTransaksi::query()
            ->where('id_layanan', $this->id_layanan)
            ->whereHas('transaksi', fn (Builder $query) => $query
                ->where('status_pembayaran', '!=', Transaksi::BAYAR_LUNAS))
            ->sum('jumlah');
    }

    public function getSisaKapasitasAttribute(): ?float
    {
        if ($this->max_menerima === null) {
            return null;
        }

        return max(0.0, (float) $this->max_menerima - $this->jumlah_aktif);
    }

    public function getKapasitasPenuhAttribute(): bool
    {
        return $this->max_menerima !== null && $this->sisa_kapasitas <= 0;
    }

    public function allowsDecimalQuantity(): bool
    {
        return $this->satuan === 'Kg';
    }

    /**
     * Label paket estimasi pengerjaan (Contoh: "Kilat 12 Jam", "Express 24 Jam", "Reguler 2 Hari", "Reguler 3 Hari").
     */
    public function getEstimasiLabelAttribute(): string
    {
        $jam = (int) ($this->estimasi_jam ?: 48);

        return match ($jam) {
            12      => 'Kilat 12 Jam',
            24      => 'Express 24 Jam',
            48      => 'Reguler 2 Hari',
            72      => 'Reguler 3 Hari',
            default => $jam >= 24 && $jam % 24 === 0 ? ('Reguler ' . ($jam / 24) . ' Hari') : ($jam . ' Jam'),
        };
    }

    public function getHargaFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->harga, 0, ',', '.') . ' / ' . strtolower($this->satuan);
    }

    public function getTahapanProsesLabelAttribute(): string
    {
        if ($this->perlu_cuci && $this->perlu_setrika) {
            return 'Cuci + Setrika';
        }
        if ($this->perlu_cuci && !$this->perlu_setrika) {
            return 'Cuci Kering';
        }
        if (!$this->perlu_cuci && $this->perlu_setrika) {
            return 'Setrika Saja';
        }

        return 'Proses Khusus';
    }
}
