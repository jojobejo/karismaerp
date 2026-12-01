# Filter Laporan Persediaan

## Pemetaan Filter

- Laporan Kartu Stok mempertahankan filter yang sudah tersedia.
- Jurnal Persediaan menggunakan rentang tanggal dan pencarian.
- Transaksi Barang menggunakan rentang gudang, periode, status, serta pencarian lengkap.
- Jenis laporan persediaan lain menggunakan filter Produk, Kelompok Barang, Gudang, dan periode. Tab Group Barang menyediakan empat tingkat pengelompokan.
- Seluruh laporan pada tab Analisa Produk menggunakan filter Persediaan (Produk, Kelompok Barang, Gudang, serta Group Barang 1-4). Periode dinonaktifkan sesuai rancangan filter Analisa Produk dan laporan menampilkan semua periode.

## Sumber Data

- Produk dan kelompok: `tbpo_barang` (`kode_barang`, `kelompok_dagang`, `kelompok_barang`, `kategori_barang`, `grup`).
- Gudang: `tb_gudang`.
- Stok per gudang: `tberp_stock_batch`.
- Mutasi dan transaksi stok: `tberp_stock_ledger`.
- Pemasok: `tbpo_suplier`.
- Karyawan bagian pembelian dan departemen: `tbpo_detail_po.kd_user` dan `tb_karyawan`.

Filter status untuk Transaksi Barang menampilkan Posting karena data laporan bersumber dari stock ledger yang sudah diposting.
