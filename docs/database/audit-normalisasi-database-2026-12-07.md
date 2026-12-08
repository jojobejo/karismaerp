# Audit Normalisasi Database KARISMA ERP

Tanggal audit: 7 Desember 2026  
Sumber skema: `db/kiucoid_karismaerp_local-2.sql` (dump lokal yang tersedia)  
Catatan: file acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` yang disebut dalam `AGENTS.md` tidak ditemukan di workspace. Audit ini perlu dibandingkan ulang dengan dump acuan sebelum deployment produksi.

## Status eksekusi lokal

Pada 7 Desember 2026, migrasi telah dijalankan ke database lokal `kiucoid_karismaerp_local` (MySQL 8.0.30). Sebelum perubahan, tabel memiliki 14 baris; seluruh `produk_id` kosong dan seluruh `qty_delivered` bernilai 0. Tidak ditemukan foreign key atau indeks pada kedua kolom. Sesudah migrasi, tabel tetap memiliki 14 baris dan kedua kolom sudah tidak ada.

Salinan penuh tabel sebelum perubahan tersimpan di `backups/tbso_sales_order_detail_before_normalisasi_20261207.sql`. Migrasi juga menyimpan nilai kolom yang dihapus ke tabel `z_mig_20261207_so_detail_legacy_backup` (14 baris). Pertahankan backup sampai alur SO dan faktur diverifikasi di aplikasi.

## Ringkasan perubahan yang sudah dijalankan

Kolom `tbso_sales_order_detail.qty_delivered` tidak memiliki referensi di kode PHP aktif. Referensi yang ditemukan hanya dokumentasi desain lama. Semantik pengiriman kini ditangani melalui reservation, detail faktur/DO, serta modul checker/logistik. Kolom ini dapat dihapus.

Kolom `tbso_sales_order_detail.produk_id` hanya ikut payload form dan controller. Relasi barang serta pemrosesan transaksi menggunakan `kd_barang`; contoh data dalam dump memiliki `produk_id` kosong. Kode insert SO dan SO Loby telah dibuat kompatibel bila kolom ini dihapus. Kolom dapat dihapus setelah memastikan tidak ada konsumen eksternal (API, ekspor, integrasi pihak ketiga) yang membaca nilainya.

Migrasi `db/migrations/20261207_normalisasi_kolom_so_tidak_terpakai.sql` menyalin nilai `produk_id` dan `qty_delivered` ke tabel backup sebelum menghapusnya. Migrasi sudah dijalankan di database lokal.

## Audit seluruh kolom detail SO dan migrasi lanjutan

Pemetaan seluruh kolom terhadap alur aktif menunjukkan empat kandidat tambahan yang sudah diverifikasi di database lokal: `approve_by`, `is_nego`, `no_faktur`, dan `qty_outstanding`. Tiga kolom pertama tidak dipakai pada tabel detail SO dan tidak berisi nilai pada 14 baris lokal. Referensi `approve_by` yang ada di aplikasi mengarah ke tabel permintaan/approval lain; `no_faktur` faktur aktif disimpan pada tabel header/detail faktur.

`qty_outstanding` tidak dipakai sebagai sumber nilai oleh query aktif. Aplikasi menghitung sisa qty dari `qty - qty_faktur`. Kolom database bertipe integer biasa, bukan generated column, dan pada 10 dari 14 baris nilainya tidak sama dengan hasil perhitungan; karena itu menyimpannya berisiko menghasilkan data usang. Migrasi `db/migrations/20261207_normalisasi_kolom_so_detail_lanjutan.sql` menyimpan nilai sebelum menghapus empat kolom tersebut dan sudah dijalankan di database lokal.

Audit lokal pasca migrasi: tabel tetap memiliki 14 baris; kolom `approve_by`, `is_nego`, `no_faktur`, dan `qty_outstanding` sudah tidak ada. Nilai sebelum penghapusan tersimpan di `z_mig_20261207_so_detail_lanjutan_backup` (14 baris). Salinan tabel sebelum migrasi lanjutan: `backups/tbso_sales_order_detail_before_normalisasi_lanjutan_20261207.sql`.

## Kolom pada detail SO yang jangan dihapus hanya karena bernilai nol

| Kolom | Fungsi yang terlihat di kode | Rekomendasi |
|---|---|---|
| `qty_faktur` | Akumulasi jumlah yang sudah masuk faktur dan perhitungan outstanding | Pertahankan |
| `qty_siap_faktur` | Jumlah yang disetujui/siap diproses untuk faktur | Pertahankan |
| `qty_tidak_terkirim` | Merekam kekurangan/selisih verifikasi pengiriman | Pertahankan |
| `qty_checker_loaded`, `checker_loaded` | Hasil pemeriksaan muat serta kalkulasi kapasitas aktual | Pertahankan |
| `verifikasi_loading_*` | Status, catatan, petugas dan waktu verifikasi loading | Pertahankan |
| `qty_outstanding` | Dihitung dari `qty - qty_faktur`; kolom fisik lokal stale dan tidak dipakai sebagai sumber | Dihapus melalui migrasi lanjutan |
| `berat_gram`, `kubikasi_m3` | Kapasitas kendaraan, checker, dan laporan logistik | Pertahankan |
| `no_faktur` | Nomor faktur disimpan di tabel faktur; kolom detail SO lama tanpa pemakaian | Dihapus melalui migrasi lanjutan |
| `approve_by`, `is_nego` | Tidak dipakai di detail SO; seluruh nilai kosong di database lokal | Dihapus melalui migrasi lanjutan |
| `ref_no` | Tidak ditemukan pemakaian khusus sebagai kolom detail SO; seluruh nilai lokal kosong | Dihapus dari detail SO; `ref_no` tabel stok/ledger tetap dipakai |

Nilai default `0` pada kolom angka tidak membuktikan kolom tidak berguna. Nilai itu bisa berarti belum diproses atau menjadi input rumus. Penghapusan kolom harus didasarkan pada pemakaian kode, integrasi, constraint, trigger, laporan, dan histori data.

Kolom yang tersisa pada `tbso_sales_order_detail` sudah dipetakan ke pemakaian pada sales, faktur, persediaan, logistik, checker, atau histori transaksi.

Kolom `kode_akun` juga telah diverifikasi dan dihapus melalui `db/migrations/20261207_hapus_kode_akun_so_detail.sql`. Tidak ditemukan referensi ke kolom tabel detail SO ini di kode aplikasi dan semua 14 nilainya kosong. Referensi `kode_akun` lain yang ditemukan mengarah ke master akun, master barang, atau jurnal, bukan kolom detail SO. Nilai lama disimpan di `z_mig_20261207_so_detail_kode_akun_backup`.

Kolom `ref_no` pada detail SO sudah dihapus melalui `db/migrations/20261207_hapus_ref_no_so_detail.sql`. Seluruh 14 nilainya kosong dan tidak ditemukan pemakaian sebagai atribut detail SO. Pemakaian `ref_no` yang masih ada di model SO/Loby berkaitan dengan mutasi stok, reservation, atau ledger; kolom-kolom tersebut tidak diubah. Nilai sebelum penghapusan disimpan di `z_mig_20261207_so_detail_ref_no_backup`.

## Audit faktur, loading, dan pembayaran

Tabel operasional yang diperiksa: `tbso_faktur_penjualan`, `tbso_faktur_detail`, `tb_loading_kk`, `tb_loading_lk`, `tbkeu_pembayaran`, `tbkeu_pembayaran_alokasi`, dan `tbkeu_pembayaran_faktur`. Pada database lokal masing-masing berisi 3, 4, 3, 2, 1, 1, dan 2 baris.

Kolom `tb_loading_lk.created_role` tidak memiliki referensi kode, indeks, atau foreign key dan nilainya kosong pada 2 baris. Kolom ini dihapus melalui `db/migrations/20261207_normalisasi_loading_faktur_pembayaran.sql`; nilai sebelum penghapusan dicadangkan di `z_mig_20261207_loading_lk_created_role_backup`.

Kolom lain di tabel-tabel tersebut dipertahankan: penelusuran kode menemukan pemakaian transaksi atau histori untuk faktur, detail faktur, proses loading/checker, alokasi pembayaran, status kasir/BG, serta jurnal. Kolom ID yang tidak muncul sebagai nama field di kode tetap merupakan primary key atau identitas relasi dan tidak dianggap kolom mati.

## Batasan audit seluruh database

Dump lokal berisi banyak tabel, tetapi tidak ada koneksi database yang digunakan untuk memeriksa `information_schema`, trigger, event, view, jumlah data aktif, maupun pemakaian di luar repository. Karena itu audit ini mengidentifikasi perubahan aman yang terverifikasi untuk dua kolom di atas dan menyusun prioritas pemeriksaan lanjutan; belum menyatakan kolom lain sebagai tidak terpakai.

## Tahap audit lanjutan

1. Pastikan dump master yang benar tersedia dan cocok dengan database target.
2. Inventarisasi tabel, kolom, indeks, foreign key, view, trigger, dan generated column dari `information_schema`.
3. Cocokkan setiap kolom dengan referensi di seluruh aplikasi, job terjadwal, ekspor, dan integrasi eksternal.
4. Kelompokkan menjadi dipertahankan, kandidat arsip, kandidat penghapusan, atau perlu keputusan proses bisnis.
5. Untuk tiap penghapusan, buat migrasi idempoten/precheck, snapshot data, langkah rollback, dan rencana verifikasi.

## Normalisasi bentuk data

Penghapusan kolom mati berbeda dari normalisasi relasional. Sebelum memecah tabel transaksi, evaluasi dependensi fungsional dan kebutuhan snapshot historis. Contohnya `nama_barang`, harga, pajak, dan satuan dalam detail SO/faktur lazimnya merupakan snapshot saat transaksi, sehingga duplikasi dari master barang disengaja untuk menjaga histori dan tidak otomatis perlu dinormalisasi keluar.

## Sinkronisasi struktur dari dump API (2026-12-08)

Atas permintaan pengguna, struktur database `kiucoid_karismaerp_local` diselaraskan secara aditif dengan `db/u676129830_apikarisma.sql`. Sebanyak 13 kolom ditambahkan kembali/ditambahkan agar sesuai definisi dump: `tbpo_barang.min_margin_percent`; delapan kolom di `tbso_sales_order_detail` (`approve_by`, `is_nego`, `kode_akun`, `no_faktur`, `produk_id`, `qty_delivered`, `qty_outstanding`, `ref_no`); `tb_loading_lk.created_role`; `tb_pricelist_barang.effective_date` dan `rasio_konversi`; serta `tb_pricelist_barang_history.ref_lpb_id`.

Penambahan ini tidak menghapus atau mengubah data transaksi. Nilai sebelum penghapusan kolom detail SO tetap tersedia pada tabel arsip `z_mig_20261207_*`; nilai tersebut tidak otomatis disalin kembali ke kolom baru. Database sebelum perubahan dicadangkan ke `backups/database/kiucoid_karismaerp_local_before_sync_u676129830_apikarisma_20261208.sql`. Skrip perubahan: `db/migrations/2026_12_08_sync_schema_local_from_u676129830_apikarisma.sql`.
