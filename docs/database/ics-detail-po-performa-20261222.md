# Indeks untuk mempercepat Detail PO

## Perubahan

Tidak ada perubahan kolom atau nilai transaksi. [SQL migrasi indeks](../../db/migrations/2026_12_22_ics_detail_po_performance_indexes.sql) menambahkan indeks berikut:

| Tabel | Indeks | Kolom |
|---|---|---|
| tbpo_detail_po | idx_ics_detail_no_po_supplier | no_po, kd_suplier |
| tbpo_detail_po | idx_ics_detail_po_barang_supplier | kd_po, kd_barang, kd_suplier |
| tb_lpb | idx_ics_lpb_no_po_kd_po | no_po, kd_po |
| tb_tmp_po_received | idx_ics_tmp_po_supplier_barang | kd_po, kd_suplier, kd_barang |

Indeks kode_barang pada tbpo_barang dan `(id_lpb,kd_barang)` pada tb_lpb_detail sudah tersedia di database lokal sehingga tidak ditambah ulang. Indeks lama dengan awalan kd_po lalu source_system tidak menggantikan pencarian kombinasi kd_po/barang/supplier.

## Pelaksanaan lokal

Migrasi sudah dijalankan pada `kiucoid_karismaerp_local` (MariaDB 10.4.27). Pemeriksaan indeks dilakukan sebelum penambahan. SQL menggunakan `ADD INDEX IF NOT EXISTS` sehingga dapat diulang berdasarkan nama indeks. Jumlah data dan nilai net/qty/harga tidak diubah oleh migrasi ini.

Pada server tujuan lain:

1. Periksa `SHOW INDEX` pada empat tabel agar tidak membuat indeks ekuivalen dengan nama berbeda.
2. Jalankan file migrasi pada database aplikasi. Pembuatan indeks memerlukan hak ALTER dan dapat menunggu kunci tabel; pilih waktu yang sesuai untuk tabel besar.
3. Verifikasi keberadaan empat indeks, lalu deploy perubahan aplikasi.
4. Jalankan benchmark sebelum/sesudah menggunakan snapshot data yang sama. Bedakan waktu query/model dengan waktu total browser.

SQL ditujukan untuk MariaDB. Jika server menggunakan MySQL, sesuaikan sintaks `IF NOT EXISTS` dengan dukungan versi yang digunakan.

## Pembatalan

Perintah DROP INDEX tersedia sebagai komentar pada SQL migrasi. Hapus hanya indeks yang dibuat oleh migrasi ini jika pembatalan diperlukan. Pembatalan indeks tidak menghapus data transaksi. Pada server dengan indeks ekuivalen yang sudah ada, jangan menghapus indeks yang dimiliki deployment lain.
