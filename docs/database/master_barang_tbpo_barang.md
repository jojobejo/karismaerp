# Development Database Master Barang Komersil

## Sumber Data
Modul `master_barang` sekarang membaca dan menulis ke tabel `tbpo_barang`.

## Tabel Utama
`tbpo_barang`

## Field yang Dipakai Modul
- `id_barang`
- `kode_barang`
- `kd_suplier`
- `nama_barang`
- `satuan`
- `kubikasi`
- `berat`
- `isi`
- `kemasan`
- `stock_minimum`
- `merk_barang`
- `kelompok_barang`
- `kategori_barang`
- `bhn_aktif`
- `produk_fokus`
- `is_active`
- `is_lot`

## Relasi Referensi
- `tbpo_barang.kd_suplier` direlasikan ke `tb_suplier.kd_suplier` untuk menampilkan `nama_suplier`.

## Dampak Database
- Migrasi `db/migrations/2026_12_14_tbpo_barang_kubikasi_tanpa_dimensi.sql` menghapus kolom panjang, lebar, dan tinggi.
- Tidak ada penambahan tabel.
- Tidak ada index baru.
- Tab `Kode Akun dan HPP` sudah memiliki kolom penyimpanan pada `tbpo_barang` melalui migration `docs/database/master_barang_persediaan_akun_hpp_20260717.sql`.

## Validasi Data
- `kode_barang` divalidasi unik di level aplikasi saat proses simpan dan update.
- `kd_suplier` wajib terisi untuk proses tambah dan edit penuh.
- Status barang tetap memakai field lama `tbpo_barang.is_active`, dengan nilai `T` untuk `Aktif` dan `F` untuk `Tidak Aktif`.
- Untuk user `LOGISTIK`, update informasi tambahan mencakup kubikasi, berat, isi, dan kemasan.
