# Informasi net barang pada tab Purchasing

## Tujuan dan cakupan

Purchasing dapat mencatat isi bersih barang per kemasan dan per box sebagai acuan spesifikasi pembelian. Empat input tersedia pada `master_barang` → **Informasi Purchasing**. Alias `purchase/listBarang` menggunakan halaman yang sama sehingga ikut mendapatkan fitur ini.

| Label | Field |
|---|---|
| Net (gr/ml) | `net_gr_ml` |
| Net /Pack -Btl (Kg) | `net_pack_btl_kg` |
| Net /Box | `net_box` |
| Net /Box (Kg) | `net_box_kg` |

Nilai diisi manual berdasarkan spesifikasi barang. Satuan gr atau ml mengikuti spesifikasi produk; satuan `Net /Box` mengikuti acuan net barang tersebut. Tidak ada asumsi massa jenis maupun konversi ml ke Kg. Penetapan rumus otomatis membutuhkan keputusan bisnis tersendiri. Field `berat`, `isi`, dan `kemasan` yang sudah ada tetap independen.

## Implementasi

- `application/views/content/keuangan/master_barang.php`: input numerik pada kartu Informasi Net Barang.
- `application/views/content/keuangan/ajax/ajax_master_barang.php`: memuat nilai saat memilih barang, mengirim ke endpoint simpan, serta mengunci input berdasarkan hak Purchasing. Reset form mengembalikan nilai awal 0.
- `application/controllers/keuangan/C_Keuangan.php`: validasi angka nonnegatif dengan maksimal 9 digit bilangan bulat dan 6 digit desimal; koma desimal dinormalisasi ke titik. Input negatif, teks, array, notasi eksponen, dan angka melebihi batas ditolak dengan HTTP 422. Nilai kosong menjadi 0.
- `application/models/M_Keuangan.php`: mengambil empat nilai pada query detail/master dan menyimpannya hanya jika `_include_purchasing_fields` aktif. Field yang tidak dikirim tidak ditimpa, sehingga permintaan lama tetap kompatibel. Data detail menyediakan nilai 0 bila skema belum memiliki kolom.
- `application/models/M_LaporanPurchasing.php`: menambahkan definisi kolom ke mekanisme `ensure_schema()` yang sudah dipakai halaman master barang.

Hak edit mengikuti tab Purchasing yang sudah ada: **Purchasing dan Admin**. Role lain dapat melihat; field net tidak disertakan dalam pembaruan server walaupun dikirim secara manual. Riwayat perubahan memakai pencatatan snapshot master barang yang sudah ada. Route baru tidak diperlukan. Ekspor/impor CSV dan integrasi API tidak ditambah dalam perubahan ini.

## Validasi

Jalankan `C:/xampp/php/php.exe scripts/test_master_barang_net.php`. Pengujian memeriksa batas desimal, penolakan input tidak valid, normalisasi koma, izin penyimpanan Purchasing, larangan penimpaan oleh Keuangan/Logistik, kompatibilitas permintaan tanpa field net, migrasi berulang, dan pembacaan kembali angka dari MariaDB. Penulisan data uji menggunakan tabel sementara pada koneksi khusus, tanpa mengubah data barang aplikasi.

Hasil pengujian: seluruh pemeriksaan lulus. Lint PHP pada lima file aplikasi yang diubah juga lulus. Pengujian visual melalui browser dan alur HTTP dengan sesi login belum dilakukan.

Dokumentasi terkait:

- [Migrasi database](../database/master-barang-net-purchasing-20261222.md)
- [Panduan penggunaan](../penggunaan/master-barang-net-purchasing-20261222.md)
