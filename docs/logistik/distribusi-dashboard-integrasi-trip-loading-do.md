# Integrasi Dashboard Distribusi dengan Trip, Loading, dan DO

## Tujuan

Dashboard `/logistik/distibusi` menggunakan data dari alur penjualan dan logistik aktif. Sumber ringkasan faktur dan tonase sebelumnya masih `tb_pre_do`, sehingga angka dapat berbeda dari faktur SO, trip, loading, dan DO yang dibuat sistem sekarang.

## Sumber dan aturan status

- Faktur berasal dari `tbso_faktur_penjualan` dan detail barang dari `tbso_faktur_detail`.
- Rute faktur mengikuti rute SO; jika rute SO kosong, rute customer dipakai.
- Baris DO mengacu ke `tb_detail_do`; `id_pre_do` pada alur faktur SO menyimpan ID baris `tbso_faktur_detail`.
- Detail DO berstatus `4` dihitung sudah berangkat/On Delivery. Status header DO `5` adalah On Delivery, sedangkan `6` menandai menunggu muatan tambahan.
- Faktur `selesai_do` dihitung selesai langsung (misalnya alur faktur loby).
- Trip aktif dihitung dari status operasional yang belum ditutup/selesai. Loading menggabungkan `tb_loading_lk` dan `tb_loading_kk`, tidak menghitung arsip, dan mengecualikan status `DONE`.

## Perubahan

- Ringkasan persentase faktur dan tabel tonase per rute membaca faktur SO serta DO berjalan.
- Grafik tren, ranking rute, produktivitas driver, matriks driver, dan laporan jumlah kirim DO memakai status/tanggal DO aktif.
- Kartu dashboard menampilkan trip aktif, loading berjalan, dan DO On Delivery sesuai periode dan filter rute.
- Halaman detail tonase rute menampilkan faktur SO/faktur baru dan mengelompokkan status terkirim atau belum terkirim dari detail DO.
- Tidak ada perubahan skema database.

## Batasan

Laporan historis legacy lain yang tidak ditampilkan pada dashboard utama, seperti daftar faktur `tb_pre_do`, masih memakai alur lama. Untuk migrasi seluruh laporan logistik lama, audit terpisah diperlukan agar arti status dan sumber datanya dapat dipastikan per halaman.
