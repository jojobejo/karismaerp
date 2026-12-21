# Kolom NIK/Paspor Customer

## Perubahan database

Kolom `nik_paspor` ditambahkan ke tabel `tb_customer` dengan tipe `VARCHAR(50)` agar angka panjang dan angka nol di depan tidak berubah saat disimpan.

## Penerapan

Jalankan file migrasi `db/migrations/20261221_tb_customer_nik_paspor.sql` pada database aplikasi. Migrasi memeriksa keberadaan kolom terlebih dahulu sehingga aman dijalankan ulang.

Setelah migrasi diterapkan, template CSV Data Customers menyertakan `nik_paspor` dan proses impor dapat menyimpan nilainya.
