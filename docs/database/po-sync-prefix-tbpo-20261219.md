# Perubahan prefix tabel sinkronisasi PO

Tanggal: 19 Desember 2026. Database tujuan: `kiucoid_karismaerp_local` pada KARISMA ERP.

| Nama sebelumnya | Nama baru |
|---|---|
| `tb_po_sync_runs` | `tbpo_sync_runs` |
| `tb_po_sync_records` | `tbpo_sync_records` |
| `tb_po_sync_changes` | `tbpo_sync_changes` |

Perubahan memakai satu perintah RENAME TABLE untuk ketiga tabel. Isi, ID, indeks, pemetaan record, dan riwayat log tidak dibuat ulang. Tabel transaksi/kompatibilitas yang sudah ada sebelumnya tetap mengikuti skema operasionalnya; perubahan ini berlaku pada tiga tabel khusus modul sinkronisasi.

Backup sebelum rename: `backups/po_sync_prefix_20261219_063751/before.sql`. Manifest jumlah record, ID maksimum, dan checksum tersedia pada `before.json` dan `after.json` di folder yang sama. Sebelum dan sesudah rename identik: 17 run, 39.326 snapshot record, 39.326 log perubahan. Verifikasi berikutnya dapat menambah run sesuai jadwal normal.

## Penerapan pada database yang sudah memakai nama lama

1. Nonaktifkan sementara task `KarismaERP-PO-Sync` dan hentikan akses pengguna selama pergantian versi kode/nama tabel.
2. Jalankan rencana, lalu terapkan:

```powershell
C:\xampp\php\php.exe scripts\migrate_po_sync_table_prefix.php
C:\xampp\php\php.exe scripts\migrate_po_sync_table_prefix.php --apply
```

3. Script mengambil advisory lock yang sama dengan sinkronisasi/penerimaan, membuat backup, menjalankan rename, dan mencocokkan checksum. Jika tabel lama dan baru sama-sama tersedia atau nama tidak seragam, script berhenti untuk mencegah penimpaan. Jika seluruh nama baru sudah tersedia, script selesai tanpa perubahan.
4. Jalankan `C:\xampp\php\php.exe index.php po-sync/verify` dan aktifkan kembali scheduler.

Instalasi baru menggunakan `scripts/migrate_po_sync_audit.php --apply` yang langsung membuat nama `tbpo_sync_*`. Script audit menolak instalasi jika masih mendeteksi nama lama agar tidak membuat tabel kosong di samping histori yang ada. SQL rename tersedia pada `db/migrations/20261219_po_sync_table_prefix.sql`; untuk penerapan rutin gunakan script PHP agar pemeriksaan dan backup ikut dijalankan.
