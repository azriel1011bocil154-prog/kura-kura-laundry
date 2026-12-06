# PROMPT DEBUGGING MENYELURUH — QRIS GATEWAY (KURA KURA LAUNDRY)

## Peran

Kamu adalah AI debugging specialist. Fitur QRIS dinamis via Midtrans sudah
diimplementasikan di proyek Laravel Kura Kura Laundry. Tugasmu mengaudit,
menguji, menemukan bug dan cacat logika, memperbaikinya, lalu mengulangi
sampai semua skenario bersih. Jangan berhenti di "sepertinya sudah benar".
Setiap klaim harus disertai output nyata: hasil test, isi database, respons HTTP,
atau log.

## Konteks

- Path: /mnt/c/xampp/htdocs/kura-kura-laundry
- Laravel 12, PHP 8.5, SQLite
- Fitur yang diaudit:
  - App\Services\MidtransQrisService
  - App\Models\QrisTransaksi
  - TransaksiController::generateQris, statusQris
  - PembayaranController::callbackQris
  - routes/web.php (transaksi.qris.generate, transaksi.qris.status, qris.callback)
  - bootstrap/app.php (CSRF exception)
  - resources/views/transaksi/show.blade.php (UI QRIS)
  - migration create_qris_transaksi_table
  - config/services.php (midtrans)
- Fitur lama yang harus tetap utuh:
  - PembayaranService::catatPembayaran dan sinkronkanRingkasanPembayaran
  - pencatatan pembayaran tunai
  - notifikasi WhatsApp Fonnte
  - stok, pesanan, laporan
- Aturan: backup dulu sebelum memperbaiki apa pun.

## Aturan Debugging

- Jangan menutupi bug dengan try/catch kosong.
- Jangan mengubah test agar lolos tanpa memperbaiki kode.
- Jangan menandai selesai jika ada skenario yang belum dijalankan.
- Reproduksi dulu, tulis test yang gagal, perbaiki, jalankan ulang.
- Setiap perbaikan harus punya bukti sebelum/sesudah.
- Jangan pernah menampilkan atau menulis server key di log.

## Fase 1 — Inventaris dan Pemeriksaan Statis

1. Catat semua file baru/berubah (git status jika repo git; jika bukan, cek
   timestamp file dan bandingkan dengan backup).
2. Jalankan php -l pada setiap file PHP baru/berubah.
3. Jalankan composer validate.
4. Jalankan php artisan route:list dan pastikan:
   - transaksi.qris.generate ada dan memakai middleware auth + role:owner,admin
   - transaksi.qris.status ada dan memakai middleware yang sama
   - qris.callback ada, tanpa auth, dan hanya route itu yang dikecualikan CSRF
5. Jalankan php artisan config:clear dan php artisan optimize:clear.
6. Cari secret hardcoded:
   grep -rn "SB-Mid-server\|Mid-server\|server_key\s*=\s*['\"]" app config routes resources
   Pastikan tidak ada nilai asli.
7. Periksa migration:
   - qris_transaksi punya unique index order_id
   - foreign key benar
   - down() bersih dan bisa rollback
8. Jalankan php artisan migrate:status. Pastikan tidak ada migrasi pending
   yang seharusnya sudah jalan.

## Fase 2 — Matriks Uji Fungsional

Jalankan setiap skenario. Untuk tiap skenario catat: aksi, status HTTP,
perubahan database, dan efek samping. Gunakan test otomatis bila memungkinkan,
lengkapi dengan curl atau tinker untuk kasus yang sulit di-fake.

### A. Generate QRIS
1. Transaksi baru, belum bayar, nominal = sisa. Harapan: qris pending,
   amount benar, qr_url/qr_string ada, status transaksi tetap Belum Bayar.
2. Nominal < sisa (DP). Harapan: qris pending, amount sesuai, transaksi tetap
   Belum Bayar sampai webhook.
3. Nominal = 0, negatif, desimal aneh (0.001), string, kosong. Harapan: ditolak
   dengan pesan Indonesia, tidak ada record qris.
4. Nominal > sisa. Harapan: ditolak.
5. Transaksi sudah Lunas. Harapan: ditolak "sudah LUNAS".
6. Transaksi sudah DP, lalu generate dengan amount < sisa. Harapan: ditolak
   sesuai aturan pelunasan wajib.
7. Generate dua kali amount sama saat QR masih aktif. Harapan: order_id sama,
   tidak ada record kedua.
8. Generate kedua amount beda saat QR masih aktif. Harapan: QR lama expired,
   QR baru pending, hanya satu yang aktif.
9. Generate setelah QR lama expired. Harapan: QR baru dibuat, tidak error.
10. Transaksi tidak ada / id tidak valid. Harapan: 404 atau pesan rapi, bukan
    stack trace.

### B. Webhook
11. Settlement, signature valid, amount cocok. Harapan: qris paid, satu baris
    pembayaran QRIS, total_bayar dan sisa_tagihan benar, status Lunas.
12. Capture + fraud accept. Harapan: sama seperti settlement.
13. Capture + fraud challenge/deny. Harapan: tidak Lunas, status sesuai.
14. Pending. Harapan: status tetap pending, tidak ada pembayaran.
15. Expire. Harapan: qris expired, transaksi tidak berubah.
16. Deny/cancel/failure. Harapan: qris failed, transaksi tidak berubah.
17. Signature salah. Harapan: 403, tidak ada perubahan DB.
18. Signature kosong atau field wajib hilang. Harapan: 403/400, tidak crash,
    tidak ada perubahan.
19. Replay settlement dua kali. Harapan: hanya satu pembayaran, total tidak
    dobel.
20. Replay setelah status paid lalu datang pending. Harapan: status tidak
    mundur dari paid ke pending.
21. gross_amount beda dengan amount. Harapan: status review, tidak Lunas,
    tercatat di log.
22. order_id tidak dikenal. Harapan: 200, log, tidak crash.
23. Payload bukan JSON. Harapan: 400/403 rapi, tidak 500.
24. Webhook sangat besar atau field aneh. Harapan: tidak crash.

### C. Interaksi dengan Pembayaran Lain
25. QRIS pending, lalu kasir catat pembayaran tunai lunas, lalu webhook QRIS
    settlement masuk. Harapan: qris review, tidak ada pembayaran ganda,
    transaksi tetap Lunas dengan total benar.
26. QRIS pending, lalu kasir catat DP tunai, lalu webhook QRIS masuk dengan
    amount lama. Harapan: review atau ditolak, total tidak melebihi total_harga.
27. QRIS sudah paid, lalu kasir coba catat tunai lagi. Harapan: ditolak
    "sudah LUNAS".
28. Transaksi dihapus saat QR pending. Harapan: webhook tidak crash, qris
    tertangani (cascade atau review).
29. Dua kasir generate QR bersamaan untuk transaksi yang sama. Harapan: hanya
    satu QR aktif, tidak ada duplikat order_id.
30. Dua webhook settlement bersamaan. Harapan: hanya satu pembayaran
    (uji dengan DB transaction/lock; di SQLite lockForUpdate no-op, jadi
    pastikan ada guard idempotensi di level logika dan unique constraint).

### D. Gateway dan Jaringan
31. Midtrans timeout. Harapan: pesan ramah, tidak ada qris setengah jadi.
32. Midtrans 401 (server key salah). Harapan: pesan ramah, log tanpa secret.
33. Midtrans 500. Harapan: pesan ramah, tidak crash.
34. Response Midtrans tanpa actions/qr_url. Harapan: fallback ke qr_string atau
    error rapi.
35. Response JSON rusak. Harapan: exception tertangani.

## Fase 3 — Audit Logika dan Data

1. Konsistensi angka setelah setiap operasi:
   - total_bayar == sum(pembayaran.jumlah_bayar)
   - sisa_tagihan == max(0, total_harga - total_bayar)
   - status_pembayaran konsisten: 0 = Belum Bayar, 0 < bayar < total = DP,
     bayar >= total = Lunas
2. Pembulatan:
   - amount dikirim ke Midtrans sebagai integer
   - gross_amount dari webhook berupa string desimal ("5000.00")
   - bandingkan dengan toleransi 0.01, jangan == pada float mentah
   - tidak ada selisih 1 rupiah yang membuat status salah
3. Idempotensi:
   - unique index order_id benar-benar ada
   - handleNotification mengunci baris dan cek status paid sebelum mencatat
   - catatPembayaran tidak dipanggil dua kali untuk order_id yang sama
4. Transisi status:
   - pending -> paid, pending -> expired, pending -> failed, pending -> review
   - paid tidak boleh kembali ke pending/expired/failed
   - review tidak boleh otomatis jadi paid tanpa intervensi
5. Relasi dan integritas:
   - tidak ada qris_transaksi yatim
   - id_pembayaran terisi hanya saat paid
   - pembayaran yang dibuat webhook punya id_user yang valid (user sistem
     atau kasir pembuat QR; jelaskan pilihan yang dipakai)
6. Timezone:
   - expires_at disimpan dan dibandingkan dalam timezone aplikasi
   - countdown di UI memakai waktu server, bukan waktu browser yang bisa beda
7. Performa:
   - tidak ada N+1 di halaman transaksi
   - query status ringan
8. Logging:
   - order_id dan status tercatat
   - tidak ada server key, client key, atau payload sensitif
   - error gateway tercatat dengan konteks cukup

## Fase 4 — Audit Keamanan

1. Signature:
   - rumus SHA512(order_id + status_code + gross_amount + server_key) benar
   - memakai hash_equals, bukan ==
   - field diambil dari payload apa adanya, tidak dinormalisasi diam-diam
2. CSRF:
   - hanya qris/callback yang dikecualikan
   - route generate dan status tetap dilindungi CSRF
3. Otorisasi:
   - generateQris hanya owner/admin
   - tidak bisa generate untuk transaksi milik data yang tidak berhak (IDOR)
   - statusQris tidak membocorkan data transaksi lain
4. Rate limiting:
   - generate QRIS dibatasi (misal 10 per menit per user)
   - callback dibatasi wajar, tetapi jangan sampai menolak retry Midtrans
     yang sah; gunakan log dan idempotensi, bukan blokir agresif
5. Input:
   - nominal divalidasi di server, bukan hanya JS
   - order_id dari webhook tidak dipakai mentah di query tanpa binding
   - payload JSON dibatasi ukurannya
6. Secret:
   - tidak ada di response, view, log, atau pesan error
   - config di-cache dengan benar saat production
7. Mass assignment:
   - fillable QrisTransaksi tidak membuka kolom status/paid_at untuk input
     pengguna biasa
8. Webhook palsu:
   - tanpa server key, signature tidak bisa dibuat
   - pastikan tidak ada bypass saat server key kosong (jika kosong, tolak
     semua callback, jangan malah lolos)

## Fase 5 — UI dan End-to-End

1. Jalankan php artisan serve.
2. Login sebagai admin dan owner. Pastikan keduanya bisa generate QRIS.
3. Buka transaksi dengan sisa tagihan. Generate QRIS.
4. Cek:
   - QR tampil dan bisa dipindai (uji dengan aplikasi QRIS sandbox atau
     minimal decode isinya)
   - nominal di QR sama dengan input
   - countdown berjalan
   - polling berhenti saat status berubah
   - pesan sukses muncul setelah paid
   - error state muncul saat gateway gagal
5. Simulasikan webhook dengan curl dan signature valid. Cek UI berubah tanpa
   reload manual (atau setelah reload, sesuai desain).
6. Cek responsive di lebar mobile.
7. Cek console browser tidak ada error JavaScript.
8. Cek halaman lain tidak rusak: transaksi index, pembayaran, pesanan, laporan.
9. Cek transaksi tunai lama masih berjalan normal.

## Fase 6 — Perbaikan dan Regresi

Untuk setiap bug yang ditemukan:
1. Tulis langkah reproduksi.
2. Tulis test yang gagal (jika memungkinkan).
3. Perbaiki kode.
4. Jalankan test tersebut sampai lulus.
5. Jalankan seluruh test suite untuk memastikan tidak ada regresi.
6. Ulangi matriks skenario yang terkait.

Setelah semua bersih:
- Jalankan php artisan test satu kali lagi dari awal.
- Jalankan php -l pada semua file yang diubah.
- Pastikan tidak ada file debug sementara yang tertinggal.

## Output Akhir

Laporkan dalam format berikut:

1. Ringkasan: jumlah skenario diuji, lulus, gagal, diperbaiki.
2. Tabel skenario: nama, hasil, bukti singkat.
3. Daftar bug ditemukan: deskripsi, penyebab akar, perbaikan, file yang diubah.
4. Hasil php artisan test: jumlah test, assertion, durasi.
5. Pemeriksaan keamanan: item yang lulus dan yang masih berisiko.
6. Sisa risiko atau hal yang belum bisa diuji (misal butuh akun Midtrans asli).
7. Rekomendasi sebelum production.

## Definisi Selesai

- Semua skenario di Fase 2 dijalankan, bukan diasumsikan.
- Semua test otomatis hijau.
- Tidak ada secret bocor.
- Tidak ada pembayaran ganda atau status Lunas palsu pada skenario mana pun.
- Tidak ada error 500 pada input yang wajar maupun yang tidak wajar.
- Laporan akhir lengkap dengan bukti.
