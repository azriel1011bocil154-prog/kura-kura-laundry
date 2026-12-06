<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Konstanta role pengguna untuk mencegah salah ketik (hardcode).
     */
    public const ROLE_OWNER = 'owner';
    public const ROLE_ADMIN = 'admin';

    /**
     * Kolom yang dapat diisi secara massal (mass assignable).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'phone',
        'is_active',
        'password',
    ];

    /**
     * Kolom yang disembunyikan saat serialisasi JSON/Array.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe data atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    /**
     * Cek apakah pengguna memiliki role Owner.
     */
    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    /**
     * Cek apakah pengguna memiliki role Admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Mendapatkan label role yang rapi untuk ditampilkan di antarmuka.
     */
    public function getRoleLabelAttribute(): string
    {
        return $this->isOwner() ? 'Owner (Pemilik Usaha)' : 'Admin Operasional';
    }

    /**
     * Mendapatkan label status akun.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->is_active ? 'Aktif' : 'Nonaktif';
    }

    /**
     * Relasi ke Transaksi yang dicatat oleh pengguna ini.
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_user', 'id');
    }

    /**
     * Relasi ke Pembayaran yang diterima/dicatat oleh pengguna ini.
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_user', 'id');
    }

    /**
     * Relasi ke Riwayat Perubahan Status Pesanan yang dilakukan oleh pengguna ini.
     */
    public function riwayatStatusPesanan(): HasMany
    {
        return $this->hasMany(RiwayatStatusPesanan::class, 'id_user', 'id');
    }

    /**
     * Relasi ke Pembelian Bahan yang dicatat oleh pengguna ini.
     */
    public function pembelianBahan(): HasMany
    {
        return $this->hasMany(PembelianBahan::class, 'id_user', 'id');
    }

    /**
     * Relasi ke Pemakaian Bahan yang dilakukan oleh pengguna ini.
     */
    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class, 'id_user', 'id');
    }

    /**
     * Memeriksa apakah akun pengguna sudah memiliki riwayat transaksi atau aktivitas operasional.
     * Digunakan untuk melindungi data riwayat agar pengguna yang pernah beraktivitas tidak dihapus.
     */
    public function hasActivityHistory(): bool
    {
        if (Schema::hasTable('transaksi') && $this->transaksi()->exists()) {
            return true;
        }
        if (Schema::hasTable('pembayaran') && $this->pembayaran()->exists()) {
            return true;
        }
        if (Schema::hasTable('riwayat_status_pesanan') && $this->riwayatStatusPesanan()->exists()) {
            return true;
        }
        if (Schema::hasTable('pembelian_bahan') && $this->pembelianBahan()->exists()) {
            return true;
        }
        if (Schema::hasTable('pemakaian_bahan') && $this->pemakaianBahan()->exists()) {
            return true;
        }

        return false;
    }
}
