# Perbaikan tabel barang kosong pada ICS Daily Control

## Masalah dan hasil

Halaman `ics/dailycontrol` tampil, tetapi daftar barang kosong karena sesi mempunyai ID nol. Setelah ID dipulihkan, ditemukan penghambat tambahan: query langsung menggunakan tb_master_barang yang tidak tersedia di database lokal. Sinkronisasi dan tampilan sekarang berhasil, dengan 2.058 baris stok untuk tanggal 24 Desember 2026, All Gudang.

## Perubahan aplikasi

- `application/models/M_IcsDailyControl.php`: menyediakan sumber nama/satuan master dari tb_master_barang bila tersedia, atau tbpo_barang bila tabel lama tidak tersedia. Sumber diagregasi per kode untuk mencegah kode duplikat menggandakan stok atau transaksi. Dipakai pada sinkronisasi, ringkasan stok, pencarian barang, dan query pemilihan barang sample yang memakai master yang sama.
- `get_or_create_session()` menolak sesi ID nol, insert gagal, dan insert tanpa ID positif; kondisi tersebut dicatat ke log aplikasi.
- `application/controllers/logistik/C_IcsDailyControl.php`: endpoint load mengembalikan status false dan pesan yang jelas ketika sesi tidak valid, sehingga kegagalan tidak dilaporkan sebagai sukses dengan daftar kosong.
- `scripts/repair_ics_daily_ids.php`: pemulihan terarah, dibatasi CLI dan database lokal, dengan prasyarat backup serta dry-run.
- `scripts/sync_ics_daily_control.php`: sinkronisasi sesi OPEN melalui model asli, pemeriksaan hasil, dan mode pengujian tabel sementara.
- `.gitignore`: backup ICS lokal dikecualikan agar data cadangan tidak ikut masuk version control.

Perbaikan database, pemetaan sesi, dan lokasi backup dijelaskan terpisah dalam [dokumentasi database](../database/pemulihan-ics-dailycontrol-id-20261224.md).

## Cara penggunaan setelah perbaikan

1. Buka `ics/dailycontrol` dan pilih tanggal yang akan diperiksa.
2. Pilih All Gudang atau gudang yang sesuai. Halaman memuat sesi dan melakukan sinkronisasi otomatis untuk sesi OPEN.
3. Gunakan Keseluruhan Stock untuk melihat stok, lalu pilih kategori atau status bila diperlukan. Untuk tanggal yang tidak mempunyai transaksi, filter Ada Transaksi dapat menampilkan kosong meskipun Keseluruhan Stock berisi barang.
4. Gunakan Tarik / Sync Transaksi ERP untuk memperbarui ringkasan sesi OPEN setelah transaksi berubah.
5. Isi kuantitas fisik hanya berdasarkan hasil pemeriksaan gudang. Pada pemulihan ini seluruh hasil pemeriksaan fisik tetap belum diisi; indikator KLOP pada baris belum dicek bukan bukti pengecekan fisik selesai.

## Pengujian

```powershell
C:\xampp\php\php.exe scripts/sync_ics_daily_control.php --test
C:\xampp\php\php.exe -l application/models/M_IcsDailyControl.php
C:\xampp\php\php.exe -l application/controllers/logistik/C_IcsDailyControl.php
git diff --check
```

Pengujian final memakai tabel sementara dengan nama yang sama untuk lima tabel ICS, sehingga insert/update pengujian terisolasi; skema diambil melalui SHOW CREATE TABLE. Pembuatan tabel sementara harus berhasil dan tabel harus kosong sebelum pengujian dilanjutkan. Percobaan awal bentuk CREATE TEMPORARY TABLE ... LIKE dengan nama yang sama ditolak MariaDB; pemeriksaan keberhasilan pembuatan tabel kemudian ditambahkan agar kegagalan tidak dilanjutkan ke tabel asli.

Skenario lulus: pembuatan sesi dengan ID positif, pembentukan ringkasan dari stok asli, kesesuaian ringkasan KPI, konservasi kuantitas stok, sinkronisasi ulang tanpa duplikasi, pencarian master tbpo_barang, kompatibilitas master lama dengan kode duplikat, serta penolakan sesi ID nol. Log error ID nol yang dibuat oleh skenario pengujian merupakan hasil yang diharapkan.

Sinkronisasi aktual dijalankan pada kedua sesi dan browser pengguna dimuat ulang. Nama barang, kuantitas buku, kategori logistik, serta pagination tampil. Tidak dilakukan input fisik, approval, closing, atau pembuatan transaksi sample. Perbaikan telah diterapkan pada workspace/database lokal, belum dideploy ke lingkungan lain.
