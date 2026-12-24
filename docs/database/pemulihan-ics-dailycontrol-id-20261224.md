# Pemulihan struktur ID dan sesi ICS Daily Control

## Hasil pelaksanaan

Perbaikan dijalankan pada database lokal `kiucoid_karismaerp_local`, 24 Desember 2026. Tabel barang pada `ics/dailycontrol` sudah tampil dan diverifikasi melalui browser pengguna untuk tanggal 24 Desember 2026, All Gudang, mode Hari Ini.

| Sesi | Tanggal | Mode | Baris ringkasan stok |
|---|---|---|---:|
| 1 | 2026-12-24 | SAME_DAY | 2.058 |
| 2 | 2026-12-23 | SAME_DAY | 2.058 |

Jumlah 2.058 adalah baris hasil pengelompokan barang, tanggal kedaluwarsa, dan lot sesuai kategori. Sumber memiliki 2.440 baris batch. Kedua sesi dibangun dari sumber stok batch terkini sesuai perilaku model; ringkasan tanggal 23 bukan rekonstruksi saldo historis. Total kuantitas buku tiap sesi sama dengan sumber, 5.283.581,00 dalam akumulasi satuan masing-masing barang; angka ini dipakai sebagai kontrol integritas teknis, bukan total satuan bisnis homogen.

## Backup sebelum perubahan

Folder backup: `backups/ics_daily_control_20261224_072107/`.

- `before.sql`: hasil mysqldump struktur, data, dan trigger kelima tabel ICS, menggunakan single transaction.
- `before.json`: salinan struktur dan data untuk perbandingan serta pemetaan.
- `manifest.json`: jumlah baris, waktu pembuatan, dan SHA256. Timestamp folder mengikuti zona waktu CLI sebelum model menetapkan Asia/Jakarta; manifest mencantumkan offset waktu.
- `repair.sql`: SQL pemulihan persis yang dihasilkan skrip dan dieksekusi.
- `repair-progress.log`, `after-repair.json`, `temporary-repair-test.json`, `verification.json`: bukti langkah perbaikan dan hasil pemeriksaan.

SHA256 `before.sql`: `2d121382f8cd907252199e03afda12e0b9a955a3b64cc96059fc1cda321671a4`.

Saat diagnosis awal terdapat dua sesi ID nol. Ketika backup dilakukan, tabel sesi telah kosong; penyebab perubahan di antara kedua pemeriksaan tidak dapat dipastikan. Backup merekam keadaan aktual: session 0 baris, item 0, stock 0, log 2, setting 1. Kedua log CREATE_SESSION masih memuat tanggal, gudang, mode, rentang jam, aktor, dan waktu pembuatan sehingga dapat dipakai memulihkan dua sesi secara pasti.

## Perubahan database

1. Memulihkan sesi tanggal 24 sebagai ID 1 dan tanggal 23 sebagai ID 2 berdasarkan log CREATE_SESSION, mempertahankan tanggal sumber, mode, jam, aktor, dan waktu pembuatan.
2. Memberi ID unik pada kedua log serta menghubungkan session_id masing-masing ke sesi yang tepat. Tidak menghapus log.
3. Memulihkan PRIMARY KEY dan AUTO_INCREMENT pada kolom id di session, item, stock, dan log.
4. Memulihkan PRIMARY KEY setting_key serta indeks pencarian, referensi, dan unique key stok sesuai definisi model. Unique key sesi yang sudah benar dipertahankan.
5. Menjalankan sinkronisasi untuk kedua sesi OPEN melalui model aplikasi. Hasil stok keseluruhan 4.116 baris, dengan 4.116 ID unik positif dan tanpa relasi stok/log yang terputus.

Tidak ada perubahan skema tabel sumber transaksi ERP atau master barang. Tidak dibuat view/tabel permanen pengganti tb_master_barang; kompatibilitas ditangani pada query aplikasi.

## Skrip pemulihan dan sinkronisasi

`scripts/repair_ics_daily_ids.php` hanya bisa dijalankan dari CLI pada database lokal tersebut. Secara default melakukan dry-run. Wajib menyertakan folder backup dengan hash SQL/JSON yang cocok; kondisi tabel harus tetap sama dengan snapshot. Skrip sengaja menolak pemulihan otomatis bila item/stok sudah berisi karena relasi sesi duplikat harus dipetakan secara khusus.

```powershell
C:\xampp\php\php.exe scripts/repair_ics_daily_ids.php --backup=backups/ics_daily_control_20261224_072107
C:\xampp\php\php.exe scripts/repair_ics_daily_ids.php --backup=backups/ics_daily_control_20261224_072107 --apply
C:\xampp\php\php.exe scripts/sync_ics_daily_control.php --sync
```

Perintah repair di atas mencatat cara pelaksanaan awal, bukan instruksi untuk dijalankan ulang pada kondisi yang sudah pulih. SQL arsip juga khusus kondisi sebelum perbaikan. DDL memiliki implicit commit; rollback transaksi saja tidak mengembalikan ALTER TABLE. Skrip sinkronisasi menjalankan transaksi per sesi dan tidak melakukan closing atau mengisi pemeriksaan fisik.

## Verifikasi

- Backup dibandingkan dengan kondisi aktual sebelum perubahan; hash dan keberadaan kelima tabel pada SQL diperiksa.
- Pemulihan backup JSON dan seluruh SQL repair diuji pada tabel sementara sebelum diterapkan.
- Setelah perbaikan: dua sesi dan dua log mempunyai ID unik positif, stok 4.116 ID unik positif; seluruh kolom ID terkait berstatus PRI dan auto_increment.
- Sesi 24 Desember: BENIH 180 baris, OBAT_TANPA_LOT 1.762, OBAT_DENGAN_LOT 116; total 2.058.
- Sinkronisasi berulang tidak menggandakan stok/item dan total kuantitas sesuai sumber batch.
- Sumber transaksi untuk tanggal 23/24 menghasilkan nol item sinkronisasi; pemeriksaan LPB aktif dan DO pada kedua tanggal juga nol. Angka transaksi nol pada halaman tidak berarti stok kosong.
- Browser menampilkan `TOTAL ITEM STOCK 2058` serta `Menampilkan 1 - 50 dari 2,058 data`.

## Pemulihan dari backup bila diperlukan

Hentikan perubahan ICS, cadangkan kembali kondisi terbaru, lalu gunakan `before.sql` pada database tujuan yang sudah dipastikan benar. Dump mengembalikan keadaan sebelum pekerjaan ini, termasuk sesi kosong dan struktur yang belum lengkap. Pemulihan ke baseline tersebut bukan penyelesaian masalah awal dan akan mengganti data ICS yang ditambahkan setelah backup; jangan dilakukan untuk sekadar menyegarkan halaman. Tidak ada rollback yang dijalankan dalam pekerjaan ini.

Dokumentasi perubahan aplikasi dan penggunaan: [Perbaikan aplikasi ICS](../development/perbaikan-ics-dailycontrol-kosong-20261224.md).
