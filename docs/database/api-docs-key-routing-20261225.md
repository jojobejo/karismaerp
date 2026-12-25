# Perbaikan struktur tabel API client

Migrasi: `db/migrations/2026_12_25_repair_api_clients_keys.sql`.

Database lokal yang diperiksa: `kiucoid_karismaerp_local`. Tabel `tb_api_clients` tidak mempunyai indeks dan kolom `id` belum otomatis. Perbaikan menambahkan primary key `id`, indeks unik `client_code` dan `api_key`, serta `AUTO_INCREMENT` pada `id`. Nama client, kode, key, scope, IP, dan data audit lama tidak diganti.

## Pelaksanaan lokal

Cadangan sebelum perubahan disimpan di `C:/Users/bram/.codex/backups/karismaerp/tb_api_clients_before_repair_20261225.sql`, di luar Git karena memuat key. Migrasi telah diterapkan pada database lokal dan dijalankan ulang dengan sukses. Satu client lama dengan ID nol tetap terjaga memakai mode sesi `NO_AUTO_VALUE_ON_ZERO` selama perubahan kolom; mode sesi dikembalikan setelahnya. Jumlah client setelah uji integrasi tetap satu. Pengujian dapat menaikkan penghitung AUTO_INCREMENT meskipun transaksi di-rollback; celah nomor ID wajar terjadi.

## Pelaksanaan production

Pilih database yang benar di phpMyAdmin lalu impor migrasi, atau gunakan klien MariaDB/MySQL yang mendukung `DELIMITER`. Dibutuhkan izin membuat/menghapus procedure dan ALTER TABLE. Procedure hanya dipakai selama migrasi dan dihapus setelah berhasil.

Migrasi berhenti sebelum ALTER bila ada duplikasi ID/kode/key atau primary key berbeda. Jika berhenti, tinjau dan selesaikan data tersebut secara manual sebelum mengulang; migrasi tidak menghapus duplikasi otomatis. Perubahan DDL tidak mengikuti rollback transaksi: gunakan cadangan jika perlu pemulihan. Hindari penyimpanan key bersamaan saat migrasi berjalan.

Verifikasi:

```sql
SHOW CREATE TABLE tb_api_clients;
SELECT COUNT(*) AS total_clients FROM tb_api_clients;
```

Pastikan `id` mempunyai `AUTO_INCREMENT`, primary key hanya pada `id`, dan kedua kolom identitas memiliki unique index. Jangan menyalin API key ke log atau dokumentasi.

## Pelaksanaan online pada kiuaccdev

Tanggal 25 Desember 2026, perbaikan diterapkan melalui phpMyAdmin pada database `u676129830_kiuaccdev`, sesuai folder dan domain yang ditentukan pengguna. Konfigurasi `application/config/database.php` online telah dicocokkan dengan nama database tersebut.

Sebelum perubahan, jumlah client satu, ID tidak otomatis, dan `SHOW INDEX` tidak mengembalikan indeks. Pemeriksaan jumlah ID/kode/key unik semuanya satu. Cadangan struktur dan data dibuat sebagai tabel `tb_api_clients_backup_20261225` di database yang sama; jumlah cadangan satu.

Perubahan dijalankan sebagai satu ALTER TABLE dengan nama database eksplisit: menambahkan PRIMARY KEY (id), UNIQUE KEY uniq_api_client_code (client_code), UNIQUE KEY uniq_api_client_key (api_key), dan MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT. Mode sesi NO_AUTO_VALUE_ON_ZERO dipasang sementara dan dikembalikan setelah ALTER. Ini menerapkan perbaikan yang sama dengan migrasi yang disiapkan, setelah struktur dan duplikasi diverifikasi langsung.

Hasil `SHOW COLUMNS` dan `SHOW INDEX` mengonfirmasi ID otomatis serta ketiga indeks. Join terhadap cadangan mengonfirmasi satu client lama mempunyai ID, kode, dan key yang sama. Uji insert client nonaktif di dalam transaksi menghasilkan ID positif, lalu di-rollback; jumlah client kembali satu.

Setelah itu, uji form `api_docs` menambahkan satu client verifikasi sesuai persetujuan pengguna. Akses baca berhasil HTTP 200. Client uji sudah dinonaktifkan dan akses berikutnya ditolak HTTP 403. SELECT akhir mengonfirmasi dua client: satu aktif dan satu nonaktif. Join ke cadangan kembali mengonfirmasi satu client lama tetap sama. Cadangan dipertahankan untuk pemulihan dan tidak masuk Git.
