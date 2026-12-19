# Database untuk perbaikan sinkronisasi hosting

Tanggal: 19 Desember 2026.

## Struktur fitur

Checkpoint menggunakan kolom summary yang sudah tersedia pada tbpo_sync_runs. Tidak ada tabel/kolom tambahan khusus checkpoint pada perubahan ini.

Hosting tetap wajib memiliki struktur integrasi dasar yang dijelaskan pada docs/database/po-sync-done-20261219.md dan prefix tbpo_sync_* sesuai docs/database/po-sync-prefix-tbpo-20261219.md. Jangan mengimpor dump database lokal untuk mengatasi masalah hosting.

## Langkah migrasi pada server

Gunakan PHP CLI yang sama dengan versi PHP aplikasi, dari direktori root ERP. Hentikan sementara cron dan aktivitas penerimaan saat migrasi.

1. Cadangkan database hosting dan file aplikasi.
2. Periksa tabel audit dengan query berikut.

```sql
SELECT TABLE_NAME FROM information_schema.TABLES
WHERE TABLE_SCHEMA=DATABASE()
AND TABLE_NAME IN (
 'tb_po_sync_runs','tb_po_sync_records','tb_po_sync_changes',
 'tbpo_sync_runs','tbpo_sync_records','tbpo_sync_changes'
);
```

Jika ketiganya masih memakai tb_po_sync_:

    php scripts/migrate_po_sync_table_prefix.php
    php scripts/migrate_po_sync_table_prefix.php --apply

Jika ketiga tabel belum ada, lewati rename. Jika nama campur atau kedua versi tersedia, script menghentikan proses agar histori tidak tertimpa.

3. Periksa dan terapkan prasyarat skema:

    php scripts/migrate_po_sync_audit.php
    php scripts/migrate_po_sync_audit.php --apply

Script membentuk ALTER berdasarkan skema tujuan: identitas sumber, indeks unik, primary key/AUTO_INCREMENT untuk tabel importer, kolom tanggal nullable, kuantitas/harga desimal, dan tabel audit. Script berhenti bila kunci ganda atau primary key tidak sesuai; tidak menghapus/menggabungkan data bisnis.

Script mengambil lock yang sama dengan sinkronisasi. Dengan --apply, backup via mysqldump harus berhasil sebelum DDL. Pada Linux binary default adalah mysqldump; sesuaikan MYSQLDUMP_BINARY bila lokasi berbeda. Jika proc_open/mysqldump tidak tersedia, minta administrator menjalankan SQL rencana setelah backup melalui fasilitas database hosting. Jangan melewati backup atau menebak hasil pemeriksaan duplikasi.

DDL SQL audit hanya membuat tabel audit; mengimpornya saja tidak menggantikan ALTER bersyarat dari script.

## Pemeriksaan setelah pemasangan

    php index.php po-sync/run

```sql
SELECT status, COUNT(*) total FROM tbpo_po GROUP BY status;
SELECT id,status,actor,started_at,finished_at,message
FROM tbpo_sync_runs ORDER BY id DESC LIMIT 10;
SELECT kd_po,no_po,status FROM tbpo_po
WHERE kd_po IN ('KPOREV2509260002','KPOREV2509260001','NKPO240926KENSO010005');
SELECT state,COUNT(*) total FROM tbpo_sync_records GROUP BY state;
```

RUNNING dapat berarti batch web menunggu permintaan lanjutan. SUCCESS berarti satu scan lengkap tanpa error transaksi; NEEDS_MAPPING dan konflik tetap perlu pemeriksaan bisnis. FAILED/PARTIAL harus diperiksa melalui pesan run dan log ERROR.

Bila terdapat PO lokal dengan kode yang sama tetapi belum memiliki identitas sumber, importer menolak benturan tersebut untuk pemetaan manual. Jangan menghapus PO/LPB agar impor lolos.

Tidak ada migrasi database hosting yang dijalankan dari sesi pengembangan ini.

