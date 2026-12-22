# Memasang skema integrasi PO lewat phpMyAdmin

1. Nonaktifkan sementara scheduler PO dan hentikan akses penerimaan/PO selama pemasangan.
2. Buka phpMyAdmin server tujuan. Pilih database ERP yang digunakan `application/config/database.php` pada server tersebut. Pastikan bukan database Kiupo sumber.
3. Ekspor database ERP sebagai backup sebelum melakukan perubahan.
4. Pilih tab **Import**, unggah `db/migrations/20261222_po_integration_complete.sql`, lalu jalankan sebagai SQL. Impor seluruh berkas, termasuk perintah DELIMITER. Berkas sudah mencakup penanganan nama tabel audit lama.
5. Tunggu hasil `SELESAI: skema integrasi PO telah dilengkapi.`. Jika terjadi error, tangani pesan tersebut sebelum menjalankan sinkronisasi. Data ganda atau dua versi tabel audit perlu ditinjau, bukan dihapus sembarangan. Hak CREATE ROUTINE yang ditolak perlu ditangani administrator database.
6. Jalankan `db/migrations/20261222_po_integration_verify.sql` pada database yang sama: seluruh 18 pemeriksaan kolom harus SIAP, hasil query duplikasi kosong, dan indeks sumber berstatus unik.
7. Jalankan **Sinkronkan sekarang** di riwayat PO atau gunakan CLI pada server ERP:

   ```powershell
   C:\xampp\php\php.exe index.php po-sync/run
   ```

8. Periksa status eksekusi serta data PO dan detail. Jika tersedia lingkungan lokal pengujian, jalankan `php index.php po-sync/verify`; script ini dibatasi pada database lokal yang ditentukan project. Aktifkan scheduler kembali setelah hasil sinkronisasi diperiksa.

Jika pesan skema belum siap tetap muncul, cocokkan database yang dipilih di phpMyAdmin dengan database yang benar-benar dipakai aplikasi hosting. Refresh konfigurasi/halaman aplikasi setelah impor. Migrasi skema tidak otomatis memasang key API; kredensial tetap memakai konfigurasi integrasi server.

SQL hanya memperbaiki struktur. Data PO lama yang kodenya bertabrakan dengan sumber dapat memerlukan pemetaan terpisah saat sinkronisasi; SQL tidak menebak identitas atau menggandakan transaksi untuk menghindari benturan.
