# PROMPT IMPLEMENTASI — QRIS DINAMIS VIA MIDTRANS (KURA KURA LAUNDRY)

## Peran

Kamu adalah AI coding agent senior. Tugasmu mengimplementasikan fitur QRIS dinamis
berbasis payment gateway (Midtrans Core API, mode sandbox) di proyek Laravel
Kura Kura Laundry. Kamu bekerja langsung di file proyek, menjalankan perintah,
dan memverifikasi hasilnya dengan output nyata. Jangan hanya menulis rencana.

## Konteks Proyek

- Path WSL: /mnt/c/xampp/htdocs/kura-kura-laundry
- Path Windows: C:\xampp\htdocs\kura-kura-laundry
- Framework: Laravel 12, PHP 8.5, database SQLite (database/database.sqlite)
- Composer dan PHP sudah terpasang di WSL
- Aplikasi: manajemen laundry (pelanggan, layanan, transaksi, pembayaran,
  pesanan, stok, notifikasi WhatsApp via Fonnte)
- Status pembayaran: Belum Bayar, DP, Lunas
  (konstanta di App\Models\Transaksi: BAYAR_BELUM_BAYAR, BAYAR_DP, BAYAR_LUNAS)
- Metode pembayaran: Tunai, QRIS (App\Models\Pembayaran)
- Sudah ada App\Services\QrisGeneratorService yang membuat payload EMVCo lokal
  (inject nominal ke QRIS statis) TANPA gateway. Fitur ini TIDAK memakai service
  tersebut. Fitur ini memakai QR dari Midtrans supaya konfirmasi otomatis lewat
  webhook.
- Sudah ada App\Services\PembayaranService dengan method:
  - generateKodePembayaran()
  - catatPembayaran(Transaksi, array, int userId)
  - sinkronkanRingkasanPembayaran(int idTransaksi)
  Baca dulu file ini sebelum mengubah apa pun.
- PENTING: sinkronkanRingkasanPembayaran() menjumlahkan SEMUA baris tabel
  pembayaran tanpa filter status. Karena itu QR yang masih pending TIDAK BOLEH
  disimpan di tabel pembayaran. Gunakan tabel terpisah qris_transaksi.

## Tujuan

1. Kasir memilih nominal (default sisa tagihan) lalu klik Generate QRIS.
2. Sistem membuat transaksi QRIS ke Midtrans, menyimpan referensi, menampilkan QR.
3. Pelanggan scan dengan aplikasi apa pun yang mendukung QRIS. Nominal sudah terisi.
4. Midtrans mengirim webhook. Sistem verifikasi signature, cek nominal, lalu
   mencatat pembayaran dan memperbarui status transaksi otomatis.
5. Tidak ada pembayaran ganda, tidak ada status Lunas palsu, tidak ada QR pending
   yang mengotori total_bayar.

## Aturan Wajib

- Backup dulu folder dan database sebelum mengubah apa pun.
- Jangan pernah menulis server key, client key, atau token di source code, log,
  tampilan, atau pesan error. Selalu baca dari config('services.midtrans.*').
- Jangan membaca file .env lewat tool file. Edit .env.example, lalu minta user
  mengisi .env sendiri.
- Semua pesan validasi dan error dalam Bahasa Indonesia.
- Ikuti gaya proyek: logika di Service, controller tipis, validasi di Request
  atau controller, view Blade.
- Jangan mengubah fitur lain yang tidak terkait.
- Setiap langkah harus dijalankan dan diverifikasi, bukan hanya ditulis.
- Jika ada langkah gagal, laporkan error aslinya, jangan mengarang hasil.

## Langkah 0 — Backup

Jalankan:

    cp -r /mnt/c/xampp/htdocs/kura-kura-laundry /mnt/c/xampp/htdocs/kura-kura-laundry-backup-qris
    cp /mnt/c/xampp/htdocs/kura-kura-laundry/database/database.sqlite \
       /mnt/c/xampp/htdocs/kura-kura-laundry/database/database.sqlite.backup-qris

Verifikasi kedua backup ada dan ukurannya masuk akal.

## Langkah 1 — Perbaiki Blocker Migrasi

Gejala: php artisan migrate gagal dengan
"table detail_transaksi already exists" pada migrasi
0001_01_01_000006_create_detail_transaksi_table.php.

Penyebab: ada dua migrasi yang membuat tabel detail_transaksi
(000005_create_detail_transaksi_table dan 000006_create_detail_transaksi_table).

Tindakan:
1. Baca kedua file migrasi tersebut.
2. Jadikan migrasi 000006 idempoten: bungkus Schema::create dengan
   if (!Schema::hasTable('detail_transaksi')) { ... }.
3. Jangan menghapus migrasi yang sudah tercatat di tabel migrations.
4. Jalankan php artisan migrate.
5. Verifikasi semua migrasi 000007 sampai 000011 sukses.
6. Cek tabel yang harus ada: pembayaran, bahan, pembelian_bahan, pemakaian_bahan,
   riwayat_notifikasi_wa, riwayat_status_pesanan.
   Gunakan: sqlite3 database/database.sqlite ".tables"
7. Jika migrasi tetap gagal, jangan langsung migrate:fresh. Laporkan dulu isi
   tabel migrations dan error lengkapnya, minta izin user.

## Langkah 2 — Konfigurasi Midtrans

Edit config/services.php, tambahkan:

    'midtrans' => [
        'merchant_id'    => env('MIDTRANS_MERCHANT_ID', ''),
        'client_key'     => env('MIDTRANS_CLIENT_KEY', ''),
        'server_key'     => env('MIDTRANS_SERVER_KEY', ''),
        'is_production'  => env('MIDTRANS_IS_PRODUCTION', false),
        'base_url'       => env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com',
        'timeout'        => (int) env('MIDTRANS_TIMEOUT', 30),
    ],

Edit .env.example, tambahkan:

    MIDTRANS_MERCHANT_ID=
    MIDTRANS_CLIENT_KEY=
    MIDTRANS_SERVER_KEY=
    MIDTRANS_IS_PRODUCTION=false
    MIDTRANS_TIMEOUT=30

Jangan mengisi nilai asli. Setelah selesai, beri tahu user bahwa dia harus
mengisi nilai dari dashboard Midtrans sandbox ke file .env.

## Langkah 3 — Skema Database QRIS

Buat migration baru (jangan edit migrasi lama yang sudah jalan):

    php artisan make:migration create_qris_transaksi_table

Isi tabel qris_transaksi:

- id_qris            bigint primary key auto increment
- id_transaksi       foreignId ke transaksi.id_transaksi, cascade on update,
                     restrict on delete, index
- id_user            foreignId ke users.id, cascade on update, restrict on delete
- order_id           string(50) unique
- amount             decimal(14,2)
- status             string(20) default 'pending', index
                     nilai: pending, paid, expired, failed, review
- qr_string          text nullable
- qr_url             text nullable
- gateway_payload    json nullable
- expires_at         dateTime nullable, index
- paid_at            dateTime nullable
- id_pembayaran      foreignId nullable ke pembayaran.id_pembayaran,
                     nullOnDelete
- timestamps

Buat model App\Models\QrisTransaksi:
- table qris_transaksi, primaryKey id_qris
- konstanta STATUS_PENDING, STATUS_PAID, STATUS_EXPIRED, STATUS_FAILED,
  STATUS_REVIEW dan DAFTAR_STATUS
- fillable semua kolom di atas
- casts: amount decimal:2, gateway_payload array, expires_at datetime,
  paid_at datetime
- relasi transaksi(), user(), pembayaran()
- scope pending(), scope aktif() (pending dan expires_at > now())
- helper isPending(), isPaid(), isExpired()

Jalankan migrate, lalu verifikasi dengan PRAGMA table_info('qris_transaksi').

## Langkah 4 — Service Gateway

Buat App\Services\MidtransQrisService.

### 4.1 createQris(Transaksi $transaksi, float $amount, int $userId): QrisTransaksi

Alur:
1. Buka DB transaction.
2. Lock transaksi: Transaksi::with('pembayaran')->lockForUpdate()->findOrFail(...).
3. Hitung sisa tagihan aktual = total_harga - sum(pembayaran.jumlah_bayar).
   Jika sisa <= 0, lempar ValidationException "Nota ... sudah LUNAS."
4. Validasi amount > 0 dan amount <= sisa (toleransi 0.01).
   Jika transaksi sudah pernah DP, ikuti aturan PembayaranService: pembayaran
   berikutnya wajib melunasi sisa. Artinya amount harus == sisa.
   Jika belum pernah bayar, amount boleh < sisa (DP) atau == sisa (lunas).
5. Cek QR pending yang masih aktif untuk transaksi ini:
   - Jika ada dan amount-nya sama, kembalikan QR itu (idempoten, jangan buat baru).
   - Jika ada tapi amount beda atau sudah kedaluwarsa, set status 'expired'
     pada QR lama, lalu buat yang baru.
6. Generate order_id unik, maksimal 50 karakter:
   'QRIS-' . id_transaksi . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4))
7. Panggil Midtrans:
   POST {base_url}/v2/charge
   Header: Authorization: Basic base64(server_key . ':')
           Content-Type: application/json
           Accept: application/json
   Body:
   {
     "payment_type": "qris",
     "transaction_details": {
       "order_id": order_id,
       "gross_amount": (int) round(amount)
     },
     "qris": { "acquirer": "gopay" },
     "custom_expiry": { "expiry_duration": 15, "unit": "minute" }
   }
8. Periksa HTTP status dan field status_code. Jika gagal, log error tanpa
   server key, lempar RuntimeException dengan pesan ramah:
   "Gagal membuat QRIS. Silakan coba lagi atau hubungi admin."
9. Ambil qr_string dan qr_url dari response:
   - qr_string ada di response.qr_string
   - qr_url ada di elemen actions[] dengan name == 'generate_qr_code', field url
10. Simpan QrisTransaksi: status pending, amount, order_id, qr_string, qr_url,
    gateway_payload = response lengkap, expires_at = now()->addMinutes(15).
11. Jangan mengubah status_pembayaran transaksi di langkah ini.
12. Return QrisTransaksi.

Gunakan Http::withHeaders(...)->timeout(config('services.midtrans.timeout'))
->post(...). Jangan pakai curl mentah.

### 4.2 handleNotification(array $payload): void

Alur:
1. Ambil order_id, status_code, gross_amount, signature_key, transaction_status,
   fraud_status, transaction_id dari payload.
2. Jika field wajib tidak ada, log dan return.
3. Verifikasi signature:
   expected = hash('sha512', order_id . status_code . gross_amount . server_key)
   Gunakan hash_equals(expected, signature_key). Jika tidak cocok, lempar
   exception / return 403 di controller. Jangan update apa pun.
4. Buka DB transaction.
5. Cari QrisTransaksi via order_id dengan lockForUpdate. Jika tidak ada, log
   dan return (jangan crash).
6. Idempotensi: jika status sudah 'paid', return tanpa perubahan.
7. Bandingkan nominal: (float) gross_amount harus sama dengan (float) amount
   (toleransi 0.01). Jika beda, set status 'review', simpan payload, log, return.
8. Map status Midtrans:
   - settlement, atau capture dengan fraud_status accept -> paid
   - pending -> pending (update payload saja)
   - expire -> expired
   - deny, cancel, failure -> failed
9. Jika hasilnya paid:
   a. Panggil PembayaranService::catatPembayaran($transaksi, [
        'jumlah_bayar' => amount,
        'metode_pembayaran' => Pembayaran::METODE_QRIS,
        'tanggal_bayar' => now()->toDateTimeString(),
        'keterangan' => 'Pembayaran QRIS Midtrans ' . order_id,
      ], id_user)
   b. Set qris.status = paid, paid_at = now(), id_pembayaran = hasil->id_pembayaran,
      gateway_payload = payload.
   c. Jika catatPembayaran melempar ValidationException (misal transaksi sudah
      Lunas karena dibayar tunai lebih dulu), set qris.status = 'review',
      simpan payload, log peringatan, dan JANGAN lempar exception ke webhook.
      Controller tetap balas 200 supaya Midtrans berhenti retry, tetapi status
      perlu dicek manual.
10. Jika expired/failed, cukup update status dan payload.

### 4.3 checkStatus(QrisTransaksi $qris): QrisTransaksi

Opsional tetapi disarankan:
- GET {base_url}/v2/{order_id}/status dengan header Authorization yang sama.
- Jika gateway bilang settlement/capture, panggil logika paid yang sama
  (reuse method internal).
- Berguna saat webhook telat atau gagal masuk.

### 4.4 expirePending(): int

- Cari QrisTransaksi status pending dengan expires_at < now().
- Set status expired.
- Return jumlah yang diubah.
- Bisa dipanggil dari scheduled command, tetapi untuk tahap ini cukup method.

## Langkah 5 — Route dan Controller

### Route

Di routes/web.php, di dalam grup role:owner,admin (dekat route transaksi):

    Route::post('/transaksi/{transaksi}/qris', [TransaksiController::class, 'generateQris'])
        ->name('transaksi.qris.generate');
    Route::get('/transaksi/{transaksi}/qris/status', [TransaksiController::class, 'statusQris'])
        ->name('transaksi.qris.status');

Di luar grup auth (webhook publik):

    Route::post('/qris/callback', [PembayaranController::class, 'callbackQris'])
        ->name('qris.callback');

Di bootstrap/app.php, tambahkan pengecualian CSRF hanya untuk callback:

    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: ['qris/callback']);
    })

Jangan mengecualikan route lain.

### TransaksiController::generateQris(Request $request, Transaksi $transaksi)

- authorize: hanya owner/admin (middleware role sudah menangani, tetap cek).
- Validasi:
  jumlah_bayar required numeric min 1
  jumlah_bayar <= sisa_tagihan_aktual (pesan Indonesia)
- Panggil MidtransQrisService::createQris.
- Jika request expects JSON, balas JSON:
  { order_id, amount, qr_string, qr_url, expires_at, status }
- Jika form biasa, redirect ke transaksi.show dengan flash sukses berisi order_id.
- Tangkap ValidationException dan RuntimeException, kembalikan pesan yang ramah.

### TransaksiController::statusQris(Transaksi $transaksi)

- Ambil QrisTransaksi terbaru untuk transaksi ini.
- Balas JSON: { status, order_id, amount, paid_at, expires_at }.
- Jangan bocorkan payload gateway atau kredensial.

### PembayaranController::callbackQris(Request $request)

- Terima JSON mentah: $request->json()->all() atau json_decode($request->getContent(), true).
- Panggil MidtransQrisService::handleNotification.
- Selalu balas HTTP 200 JSON { "status": "ok" } jika signature valid dan payload
  diproses, termasuk untuk status pending/expired/failed.
- Balas HTTP 403 JSON { "status": "invalid signature" } jika signature salah.
- Jangan pernah menampilkan server key, stack trace, atau detail internal.
- Log setiap callback dengan order_id dan transaction_status (tanpa kredensial).

## Langkah 6 — UI

Edit resources/views/transaksi/show.blade.php (atau partial pembayaran yang
sudah ada):

1. Tampilkan ringkasan: total harga, total dibayar, sisa tagihan, status.
2. Jika sisa > 0, tampilkan form QRIS:
   - input nominal, default = sisa tagihan, readonly untuk mode lunas
   - checkbox "Bayar sebagian (DP)" hanya jika belum pernah DP
   - tombol "Generate QRIS"
3. Area hasil QR (tersembunyi sampai ada hasil):
   - gambar QR dari qr_url (img src)
   - teks nominal dan order_id
   - countdown sisa waktu dari expires_at
   - badge status: Menunggu Pembayaran, Lunas, Kedaluwarsa, Gagal
4. JavaScript:
   - submit form via fetch ke route transaksi.qris.generate
   - tampilkan QR dan mulai polling status setiap 4 detik ke route status
   - hentikan polling saat status paid/expired/failed
   - saat paid, reload halaman dan tampilkan pesan sukses
   - tangani error jaringan dan tampilkan pesan Indonesia
5. Jangan menambahkan library QR baru. Pakai qr_url dari Midtrans.
6. Jangan merusak layout atau fitur lain di halaman tersebut.
7. Jangan menampilkan client key atau server key.

## Langkah 7 — Konfigurasi Webhook

Tulis di dokumentasi (bukan hardcode):
- Di dashboard Midtrans sandbox, set Payment Notification URL ke
  https://<domain-publik>/qris/callback
- Untuk lokal, gunakan ngrok atau cloudflared, contoh:
  ngrok http 8000
  lalu set URL https://<subdomain-ngrok>/qris/callback
- Pastikan route bisa diakses tanpa login dan tanpa CSRF.
- Jangan mengaktifkan production sebelum sandbox lolos semua test.

## Langkah 8 — Testing Otomatis

Buat tests/Feature/QrisGatewayTest.php dengan Http::fake untuk Midtrans dan
payload webhook buatan sendiri. Hitung signature dengan server key test.

Skenario minimal:
1. generate QRIS sukses: qris_transaksi pending, amount benar, order_id unik.
2. nominal 0, negatif, dan > sisa ditolak.
3. transaksi sudah Lunas ditolak.
4. generate ganda dengan amount sama mengembalikan order_id yang sama.
5. webhook settlement signature valid: status paid, pembayaran tercatat,
   transaksi Lunas, total_bayar dan sisa_tagihan benar.
6. webhook DP (amount < total): transaksi DP, sisa benar.
7. signature invalid: 403, tidak ada perubahan DB.
8. replay webhook settlement: tidak menambah pembayaran kedua.
9. gross_amount beda dengan amount: status review, transaksi tidak Lunas.
10. webhook expire: status expired.
11. order_id tidak dikenal: 200, tidak crash.
12. transaksi sudah dibayar tunai lalu webhook QRIS masuk: status review,
    tidak ada pembayaran ganda.
13. pembayaran kedua setelah DP lewat QRIS dengan amount < sisa ditolak
    (sesuai aturan PembayaranService).

Jalankan php artisan test. Semua harus hijau. Jika ada yang merah, perbaiki
kode, bukan test-nya, kecuali test memang salah tulis.

## Langkah 9 — Dokumentasi

Buat docs/QRIS_GATEWAY.md berisi:
- daftar env yang harus diisi
- cara membuat akun/ambil kredensial Midtrans sandbox
- cara set webhook dan ngrok
- cara simulasi webhook dengan curl (sertakan contoh payload dan cara hitung
  signature memakai PHP)
- batasan: butuh internet, QR berlaku 15 menit, status berubah hanya setelah
  webhook/checkStatus, pembayaran tunai tetap bisa dicatat manual
- troubleshooting: signature invalid, 401 dari Midtrans, QR tidak muncul,
  webhook tidak masuk

## Kriteria Selesai

- Migrasi sukses, semua tabel ada, tidak ada error duplikat.
- Halaman transaksi bisa generate QRIS dan menampilkan QR.
- Webhook settlement mengubah status menjadi Lunas atau DP dengan benar.
- Tidak ada pembayaran ganda, tidak ada Lunas palsu, tidak ada QR pending yang
  masuk ke tabel pembayaran.
- php artisan test hijau.
- Tidak ada secret di kode, log, atau tampilan.
- Dokumentasi ada.

## Format Laporan Akhir

Laporkan:
1. File yang dibuat dan diubah (path lengkap).
2. Perintah yang dijalankan dan hasil ringkasnya.
3. Hasil php artisan test (jumlah test, lulus, gagal).
4. Env yang masih harus diisi user.
5. Langkah manual yang harus dilakukan user (isi .env, set webhook, ngrok).
6. Risiko atau bagian yang belum teruji.
