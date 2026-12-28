# Pemulihan Database Salinan Online ke Lokal

## Pelaksanaan

- Tanggal: 28 Desember 2026.
- Database aktif aplikasi: `u676129830_kiuaccdev_bck`.
- Sumber: `u676129830_kiuaccdev (6).sql`, dump phpMyAdmin dari MariaDB 12.3.4.
- Hasil: 342 tabel dan 2 view dipulihkan pada MySQL lokal 8.0.30.
- `FOREIGN_KEY_CHECKS` aktif setelah impor.

## Backup

Dump penuh database aktif sebelum pemulihan disimpan di:

`backups/u676129830_kiuaccdev_bck_sebelum_restore_online_20261228.sql`

Dump sumber asli tetap berada di folder Downloads pengguna. Salinan impor yang sudah disesuaikan untuk kompatibilitas MySQL lokal disimpan di:

`backups/u676129830_kiuaccdev_6_kompatibel_mysql8.sql`

Penyesuaian kompatibilitas: collation MariaDB `utf8mb4_uca1400_ai_ci` diganti dengan `utf8mb4_unicode_ci`; `DEFAULT curdate()` menjadi `DEFAULT (CURRENT_DATE)`; definer view remote dihilangkan dan view dijalankan sebagai invoker. Data baris tidak diubah oleh penyesuaian ini.

## Hasil Pemeriksaan

- `tb_customer`: 8.221 baris; kolom `kategori` ikut dipulihkan karena ada pada dump sumber.
- `tbso_sales_order`: 470 baris.
- `tbkeu_jurnal`: 400 baris.
- `tberp_stock_batch`: 3.093 baris.
- View `v_stockbarangnk` dapat dibaca; view supplier berisi 304 baris.
- `tbkeu_kelompok_dagang` pada dump sumber kosong dan dipulihkan sesuai sumber.
- Dump sumber memiliki 493 akun dengan `parent_id` yang tidak memiliki pasangan pada `tbkeu_akun`. Data dipertahankan sesuai sumber; foreign key dibuat saat pemeriksaan dinonaktifkan selama impor, lalu kembali aktif sesudah impor.

Transaksi baru yang masuk setelah pemulihan berjalan normal dan akan membuat database lokal berbeda dari snapshot sumber seiring waktu.
