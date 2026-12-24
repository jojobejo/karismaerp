# Query baru kategori logistik dari Excel

File query: [update_tbpo_barang_kategori_logistik_dari_excel.sql](update_tbpo_barang_kategori_logistik_dari_excel.sql).

Sumber: C:/Users/bram/Documents/update_kategori_logistik.xlsx, Sheet1 kolom A dan B. SHA256: D8CB7AF21E7B49D5DE3138AFD6F53BF86E27BF72CF5B92F52B92C4FA032EF490.

Query memuat 8187 kode unik dalam 29 perintah UPDATE, dikelompokkan berdasarkan kategori. Seluruh pasangan kode/kategori pada file tersimpan sudah dibandingkan dengan Excel: tidak ada perbedaan atau kode duplikat.

- BENIH: 1059 kode.
- OBAT_DENGAN_LOT: 170 kode.
- OBAT_TANPA_LOT: 6958 kode.

## Cara menjalankan

Cadangkan tbpo_barang, pilih database tujuan pada phpMyAdmin, lalu impor seluruh file SQL. Query memakai transaksi dan COMMIT otomatis; gunakan tabel transaksional seperti InnoDB. Jika terjadi error, hentikan proses dan jalankan ROLLBACK pada koneksi yang sama sebelum mencoba lagi.

Hanya kolom kategori_logistik yang diperbarui berdasarkan kode_barang. Pencocokan mengikuti collation kolom kode_barang. Kode yang tidak ditemukan dilewati; kode duplikat dalam database dapat memperbarui lebih dari satu baris. Hasil total_baris_diubah menunjukkan jumlah perubahan aktual, sehingga bisa kurang dari jumlah kode Excel bila kategori sudah sesuai atau kode tidak ditemukan.

Berkas ini merupakan query UPDATE langsung tanpa tabel sementara. Tidak ada perubahan source code aplikasi atau skema database. Tidak menyinkronkan sesi ICS yang tersimpan. SQL baru ini belum dieksekusi pada database.