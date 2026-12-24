# Diagnosis tabel barang kosong pada ICS Daily Control

## Hasil pemeriksaan 24 Desember 2026

Pemeriksaan langsung database konfigurasi aplikasi `kiucoid_karismaerp_local` pada 13:12 waktu server menunjukkan route terdaftar dengan benar, tetapi identitas sesi ICS tidak valid.

- Route `ics/dailycontrol` mengarah ke `logistik/C_IcsDailyControl/index`.
- Terdapat dua sesi tanggal 23 dan 24 Desember 2026, mode SAME_DAY, All Gudang. Keduanya mempunyai `id = 0`.
- `tb_ics_daily_session.id` tidak mempunyai PRIMARY KEY maupun AUTO_INCREMENT.
- `tb_ics_daily_item`, `tb_ics_daily_stock`, dan `tb_ics_daily_log` juga tidak mempunyai PRIMARY KEY dan AUTO_INCREMENT pada ID. `tb_ics_daily_setting` tidak mempunyai PRIMARY KEY pada setting_key.
- `tb_ics_daily_item` dan `tb_ics_daily_stock` masing-masing kosong; log berisi dua baris.
- Sumber `tberp_stock_batch` berisi 2.440 baris. Jumlah ini adalah baris batch, bukan jumlah barang unik yang seharusnya tampil.

## Rantai penyebab

`get_or_create_session()` menggunakan insert_id() sebagai ID sesi baru. Tanpa AUTO_INCREMENT, ID tersimpan nol. Ketika halaman meminta auto-sync, `sync_system_transactions()` menghentikan proses untuk session_id <= 0 sebelum menarik transaksi dan membangun ringkasan stok. Endpoint load tetap membaca tb_ics_daily_stock untuk sesi nol dan mengembalikan daftar kosong.

`ensure_schema()` membuat primary key dan auto increment ketika tabel baru dibuat, tetapi tidak memulihkan keduanya pada tabel yang sudah ada. Struktur saat ini tidak memenuhi skema yang diharapkan model. Belum dapat dipastikan proses impor/migrasi mana yang menyebabkan kehilangan struktur tersebut.

Rujukan kode: `application/config/routes.php`, `application/controllers/logistik/C_IcsDailyControl.php`, `application/models/M_IcsDailyControl.php` pada fungsi ensure_schema(), get_or_create_session(), sync_system_transactions(), dan get_stock_items(). Skema indeks yang diharapkan juga tersedia di `db/migrations/2026_12_08_sync_schema_u676129830_apikarisma.sql`. Jangan menjalankan migrasi gabungan itu secara langsung tanpa pemeriksaan karena mencakup tabel lain dan unique key sesi saat ini sudah tersedia.

## Urutan perbaikan yang diperlukan

1. Cadangkan lima tabel ICS beserta struktur dan datanya. Hentikan sementara perubahan sesi selama pemulihan.
2. Petakan setiap sesi ID nol menjadi ID positif yang unik berdasarkan tanggal, gudang, dan compare_mode. Periksa seluruh referensi session_id dan item_id sebelum mengubah ID; dua sesi dengan ID sama tidak dapat dipetakan hanya dari ID lama. Dua log yang ada perlu dicocokkan dari bukti masing-masing sebelum direlasikan ulang.
3. Pulihkan PRIMARY KEY dan AUTO_INCREMENT pada session, item, stock, dan log. Pulihkan primary key setting_key dan indeks lain sesuai model dengan pemeriksaan indeks yang sudah tersedia agar tidak menambah indeks duplikat.
4. Tambahkan penanganan kegagalan pembuatan sesi/ID tidak valid agar API tidak mengembalikan sukses dengan daftar kosong.
5. Muat ulang halaman dan sinkronkan sesi valid. Verifikasi ID positif unik, jumlah ringkasan stok, kesesuaian kategori, serta filter tanggal/gudang/mode. Jumlah hasil ringkasan tidak harus sama dengan jumlah batch karena ada pengelompokan kategori dan lot.

## Batas pemeriksaan

Pemeriksaan menggunakan query baca saja dan pembacaan source code. Tidak ada perubahan database, source code aplikasi, atau eksekusi sinkronisasi. Penyebab utama ID sesi nol terkonfirmasi; kemungkinan masalah lanjutan pada query sinkronisasi baru dapat diperiksa setelah identitas sesi dipulihkan.