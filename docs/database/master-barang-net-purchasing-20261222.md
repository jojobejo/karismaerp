# Database informasi net Purchasing

## Perubahan skema

Tabel: `tbpo_barang`. Empat kolom ditambahkan tanpa mengubah data identitas atau stok barang.

| Kolom | Tipe | Awal | Keterangan |
|---|---|---|---|
| `net_gr_ml` | DECIMAL(15,6) NOT NULL | 0 | Net (gr/ml) |
| `net_pack_btl_kg` | DECIMAL(15,6) NOT NULL | 0 | Net /Pack -Btl (Kg) |
| `net_box` | DECIMAL(15,6) NOT NULL | 0 | Net /Box |
| `net_box_kg` | DECIMAL(15,6) NOT NULL | 0 | Net /Box (Kg) |

Rentang input aplikasi: 0 sampai 999999999.999999. Nilai 0 merupakan nilai awal, bukan hasil pengukuran. Tidak ada pengisian otomatis dari nama barang, `berat`, `isi`, atau `kemasan`.

## Pelaksanaan

1. Untuk server tujuan lain, cadangkan tabel `tbpo_barang` dan pilih database aplikasi di phpMyAdmin.
2. Jalankan [SQL migrasi](../../db/migrations/2026_12_22_tbpo_barang_net_purchasing.sql). Script memakai `ADD COLUMN IF NOT EXISTS` sesuai MariaDB dan dapat diulang tanpa menghapus nilai net.
3. Pastikan hasil verifikasi menampilkan empat kolom bertipe `decimal(15,6)`, `IS_NULLABLE=NO`, nilai awal `0.000000`.
4. Deploy perubahan aplikasi, lalu isi nilai net melalui tab Informasi Purchasing.

Mekanisme otomatis `M_LaporanPurchasing::ensure_schema()` juga menambah kolom yang belum ada saat halaman dibuka, mengikuti pola proyek. Migrasi manual dianjurkan sebelum deploy agar hak ALTER tidak diperlukan pada saat penggunaan modul. ALTER TABLE dapat menunggu kunci tabel; sesuaikan waktu pelaksanaan pada server dengan aktivitas tinggi. Script ini ditujukan untuk MariaDB; kompatibilitas sintaks MySQL perlu disesuaikan bila server tujuan berbeda.

## Bukti lokal, 22 Desember 2026

- Server: MariaDB 10.4.27; database: `kiucoid_karismaerp_local`.
- Migrasi sudah dijalankan; empat kolom terverifikasi dengan tipe, NOT NULL, dan nilai awal yang benar.
- Jumlah barang sebelum dan setelah migrasi: **8.238**.
- Jumlah barang dengan nilai net bukan nol segera setelah migrasi: **0**; data net aktual masih perlu diisi.
- Uji migrasi berulang dan penyimpanan/pembacaan nilai dilakukan pada tabel sementara; seluruhnya lulus.

File acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak ditemukan pada checkout. Struktur diperiksa melalui dump tersedia `db/kiucoid_karismaerp_local_with_barang.sql`, model aplikasi, migrasi terkait, dan database lokal aktif. Dump historis tidak diubah.

## Pembatalan

SQL pembatalan tersedia sebagai komentar pada script migrasi. Menghapus empat kolom akan menghapus seluruh data net yang sudah diisi; ekspor datanya terlebih dahulu jika pembatalan diperlukan. Pembatalan belum dijalankan.
