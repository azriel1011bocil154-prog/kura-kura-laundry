<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Pelanggan extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'pelanggan';

    /**
     * Primary key kustom untuk tabel pelanggan.
     *
     * @var string
     */
    protected $primaryKey = 'id_pelanggan';

    /**
     * Tipe data primary key dan auto-increment.
     */
    public $incrementing = true;
    protected $keyType = 'int';

    /**
     * Kolom yang diizinkan untuk diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'no_telepon',
        'alamat',
    ];

    /**
     * Gunakan id_pelanggan untuk Route Model Binding otomatis di Laravel.
     */
    public function getRouteKeyName(): string
    {
        return 'id_pelanggan';
    }

    /**
     * Relasi One-to-Many dengan model Transaksi (untuk Tahap Berikutnya).
     * Apabila model App\Models\Transaksi sudah dibuat pada tahap selanjutnya,
     * relasi ini akan langsung menghubungkan pelanggan dengan seluruh riwayat transaksinya
     * menggunakan foreign key 'id_pelanggan'.
     */
    public function transaksi(): ?HasMany
    {
        if (class_exists(\App\Models\Transaksi::class)) {
            return $this->hasMany(\App\Models\Transaksi::class, 'id_pelanggan', 'id_pelanggan');
        }

        return null;
    }

    /**
     * Pemeriksaan aman apakah pelanggan sudah memiliki data transaksi terkait.
     * Mencegah penghapusan pelanggan apabila nantinya sudah memiliki riwayat transaksi,
     * sekaligus tetap aman dijalankan pada Tahap 2 ketika tabel transaksi belum dibuat.
     */
    public function hasTransaksi(): bool
    {
        if (class_exists(\App\Models\Transaksi::class) && Schema::hasTable('transaksi')) {
            return $this->hasMany(\App\Models\Transaksi::class, 'id_pelanggan', 'id_pelanggan')->exists();
        }

        return false;
    }

    /**
     * Helper untuk memformat nomor telepon ke tautan WhatsApp (628xxx).
     */
    public function getWhatsappLinkAttribute(): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $this->no_telepon);

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return 'https://wa.me/' . $digits;
    }
}
