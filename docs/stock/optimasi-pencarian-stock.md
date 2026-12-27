# Optimasi Pencarian Halaman Stock

Halaman `/stock` sebelumnya mengagregasi seluruh `tberp_stock_ledger` sebelum filter pencarian nama atau kode barang diterapkan. Setiap perubahan teks juga memuat ulang ringkasan semua gudang, padahal ringkasan tersebut tidak berubah akibat kata pencarian.

Perubahan kode:

- Filter pencarian barang sekarang diterapkan di subquery ledger sebelum `GROUP BY`, sehingga ledger hanya diagregasi untuk barang yang cocok.
- Pencarian dan reset pencarian hanya memuat ulang daftar barang. Ringkasan gudang tetap dimuat saat halaman dibuka atau saat gudang dipilih.
- Controller stock tidak lagi menjalankan pemeriksaan/perubahan skema modul purchasing pada setiap request. Pemeriksaan tersebut tidak dipakai oleh endpoint halaman maupun pencarian stock.
- File migrasi menambahkan indeks gabungan `kd_barang, gudang_id` untuk tabel ledger.

## Penerapan di server

Jalankan `db/migrations/20261227_optimasi_pencarian_stock.sql` satu kali pada database server. Pembuatan indeks pada tabel ledger besar dapat memerlukan waktu dan ruang sementara, jadi jalankan pada periode beban rendah. Bila nama indeks tersebut sudah ada, migrasi tidak perlu dijalankan ulang.

Optimasi mempercepat pencarian item dan mengurangi request yang dikirim browser. Lama respons akhir tetap dipengaruhi ukuran ledger, kapasitas database server, dan latensi jaringan.
