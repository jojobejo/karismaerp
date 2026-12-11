# Tabel Sinkronisasi PO

## Fungsi

`tb_pre_po` menyimpan cache baris PO yang diterima dari integrasi PO eksternal. Halaman ICS PO membaca tabel ini untuk menampilkan riwayat sinkronisasi, sementara proses sinkronisasi menggunakannya untuk membandingkan dan memperbarui data.

## Instalasi pada database

Jalankan migrasi `db/migrations/20261211_tb_pre_po.sql` pada database aplikasi. Migrasi memakai `CREATE TABLE IF NOT EXISTS`, sehingga aman dijalankan pada database yang tabelnya sudah tersedia dan tidak menghapus data.

## Struktur data utama

- `id_pre_po`: identitas otomatis setiap baris cache.
- `no_po`, `kd_po`, `kd_suplier`, `kd_barang`: identitas PO, supplier, dan barang.
- `tgl_transaksi`, `satuan`, `qty`, `hrg_satuan`, `harga_total`: rincian transaksi yang disinkronkan.
- `status`: status pemrosesan cache.
- `create_at`: waktu baris cache dibuat.
