# Perbaikan sinkronisasi otomatis PO pada hosting

Tanggal: 19 Desember 2026.

## Tujuan dan hasil

PO sumber berstatus DONE masuk ke tabel native ERP dan tampil pada Data PO serta Data PO Supplier. Data baru dimuat ulang setelah scan lengkap. PO yang sudah memiliki draft/LPB tetap mengikuti mekanisme konflik dan rekonsiliasi.

Perubahan sudah diuji pada checkout dan database lokal. Hosting belum diubah; paket upload serta langkah pemasangan tersedia pada docs/penggunaan/upload-po-hosting-20261219.md.

## Penyebab dan perbaikan

1. Route ics/(:any) berada sebelum route riwayat/rekonsiliasi. CI3 memilih kecocokan pertama, sehingga URL sinkronisasi masuk C_Logistik::ics dengan argumen yang tidak ditangani dan menghasilkan halaman kosong. Seluruh route khusus ics/po-sync-* dipindahkan sebelum wildcard. CLI tidak terkena masalah ini.
2. Konfigurasi sebelumnya selalu menggunakan fallback localhost dan po_auto_sync=false. Default sekarang memilih API online untuk web non-loopback serta CLI Linux, sedangkan localhost dan CLI Windows memakai sumber lokal. File po_sync_local.php dapat mengatur konfigurasi pemasangan; KIUPO_API_URL dan KIUPO_SYNC_TOKEN tetap memiliki prioritas tertinggi.
3. Sinkronisasi tidak lagi menghambat render Data PO. Endpoint POST ics/po-sync-auto memerlukan sesi login serta izin view data_po dan memeriksa interval lima menit. Token integrasi hanya digunakan server.
4. Sinkronisasi web menyimpan checkpoint cursor, upper_id, dan statistik pada summary run yang sama setelah setiap halaman. Ukuran halaman web 25; target jeda delapan detik diperiksa setelah satu halaman selesai. Waktu aktual satu permintaan juga dipengaruhi durasi API/database.
5. Klien melanjutkan batch setelah satu detik, memeriksa lagi setelah 60 detik ketika scan selesai, serta memuat ulang layar jika ada perubahan pada run baru. Run sukses yang sama tidak menimbulkan loop reload. Hasil cron juga dapat memicu pemuatan ulang layar yang masih terbuka.
6. Cron CLI menyelesaikan seluruh scan atau melanjutkan checkpoint yang tertunda. Advisory lock yang sama mencegah scan paralel dengan penerimaan.
7. Data tidak ditandai SOURCE_MISSING selama scan belum lengkap. Checkpoint yang tidak tersedia dari eksekusi versi lama diberi FAILED dan dipindai ulang.
8. Riwayat dan importer memeriksa keberadaan tabel/kolom integrasi. Kegagalan skema menjadi pesan yang bisa ditindaklanjuti. Detail error backend tetap dicatat pada log aplikasi.
9. Footer bersama mendapat penutup callback JavaScript yang hilang sehingga Unexpected end of input teratasi.
10. Migrator audit/prefix menggunakan mysqldump pada Linux dan mendukung MYSQLDUMP_BINARY. Migrator audit memeriksa primary key/AUTO_INCREMENT tabel importer; perubahan hanya diterapkan lewat CLI --apply setelah backup berhasil.

## Validasi

- Verifier integrasi: 29 pemeriksaan lulus; 3.860 PO DONE, 8.767 detail, 297 tanggal detail kosong tetap tercakup.
- Verifier route web/hosting/checkpoint: 12 pemeriksaan lulus, termasuk prioritas route khusus dan wildcard, resume pada run sama, pembatas interval, akumulasi statistik, dan penundaan SOURCE_MISSING sampai scan lengkap.
- Klien JavaScript: lima skenario lulus untuk pending, CSRF, reload baru, pencegahan reload berulang, lock 409, dan sesi habis.
- Konfigurasi CGI: localhost, domain hosting, IPv6 loopback, serta prioritas environment lulus.
- Browser lokal login admin: halaman riwayat terbuka, panel otomatis menyatakan data sudah diperiksa, tabel menampilkan 3.860 PO dan pencarian 057/KIU/IX/2026 menemukan satu PO PT.Bayer Indonesia; tidak ada error console pada pemeriksaan.
- PHP lint file terkait dan git diff --check lulus.
- Migrator audit dijalankan dalam mode rencana pada lokal; tidak ada DDL diterapkan pada sesi ini.

Perintah verifikasi lokal:

    C:\xampp\php\php.exe index.php po-sync/verify
    C:\xampp\php\php.exe index.php po-sync/verify-hosting

Verifier fixture dibatasi pada database kiucoid_karismaerp_local. Verifier checkpoint menambah histori scan nyata pada salinan ERP lokal; sumber tidak ditulis.

## Batas operasional

Saat halaman Data PO atau riwayat terbuka, polling berjalan tanpa tombol manual. Ketika halaman ditutup, cron hosting diperlukan untuk tetap mengambil perubahan. Interval lima menit berarti PO tidak selalu muncul tepat pada detik status sumber berubah; scan yang sedang berlangsung memakai batas upper_id tetap dan PO yang lebih baru masuk scan berikutnya.

Database hosting, cron hosting, dan hasil deploy belum dapat diverifikasi tanpa akses pemasangan. API sumber hosting telah terbukti mengekspor ketiga PO contoh; versi API sumber tersebut tidak memerlukan upload perubahan pada paket ini.

