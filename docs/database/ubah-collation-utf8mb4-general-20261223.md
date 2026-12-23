# Migrasi collation database ke `utf8mb4_general_ci`

Migrasi `db/migrations/20261223_ubah_collation_utf8mb4_general.sql` mengubah
default database online `u676129830_kiuaccdev` dan menampilkan status collation
tiap tabel. Karena akun hosting menolak akses metadata dan pembuatan prosedur,
konversi tabel dilakukan dengan perintah `ALTER TABLE` langsung.

## Langkah penerapan

1. Buat backup database target.
2. Buka tab **SQL**, jalankan `ALTER DATABASE` dan `SHOW TABLE STATUS` dari file.
3. Untuk setiap tabel yang masih menunjukkan `utf8mb4_0900_ai_ci`, jalankan
   `ALTER TABLE nama_tabel CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci`.
4. Periksa halaman **Structure** untuk kolom yang masih memakai collation lama;
   bila ada, konversi tabel terkait dengan perintah yang sama.

Konversi tabel dapat memerlukan waktu dan mengunci tabel selama proses.
Perubahan ini belum diterapkan langsung ke database online; file SQL perlu
dijalankan pada database online yang dimaksud.
