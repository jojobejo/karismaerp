# Pemeriksaan database integrasi PO hosting

Tanggal: 19 Desember 2026.

## Ruang lingkup

Tidak ada ALTER, INSERT, UPDATE, DELETE, migrasi, atau sinkronisasi yang dijalankan terhadap database hosting dalam pemeriksaan ini. Database hosting tidak tersedia melalui akses aplikasi. Query di bawah merupakan langkah diagnosis baca-saja bagi pengelola database.

Database lokal yang dibaca memuat 3.860 header DONE dan ketiga PO contoh. Run #35 berstatus SUCCESS. Hasil lokal tidak boleh dianggap hasil database hosting.

## Query diagnosis

Pastikan database yang dipilih merupakan database aktif ERP hosting.

```sql
SELECT DATABASE() AS active_database;

SELECT status, COUNT(*) AS total
FROM tbpo_po
GROUP BY status;

SELECT kd_po, no_po, status, kd_suplier
FROM tbpo_po
WHERE kd_po IN (
    'KPOREV2509260002',
    'KPOREV2509260001',
    'NKPO240926KENSO010005'
);

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'tbpo_sync_runs', 'tbpo_sync_records', 'tbpo_sync_changes',
    'tb_po_sync_runs', 'tb_po_sync_records', 'tb_po_sync_changes'
  );

SELECT TABLE_NAME, COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
    (TABLE_NAME = 'tbpo_po'
      AND COLUMN_NAME IN ('source_system', 'source_po_id'))
    OR
    (TABLE_NAME IN ('tbpo_detail_po', 'tb_pre_po')
      AND COLUMN_NAME IN ('source_system', 'source_detail_id'))
  );
```

Jalankan query berikut hanya setelah ketiga tabel audit dengan prefix tbpo_ dipastikan tersedia:

```sql
SELECT id, source_system, actor, status, started_at, finished_at, message
FROM tbpo_sync_runs
ORDER BY id DESC
LIMIT 20;

SELECT state, COUNT(*) AS total
FROM tbpo_sync_records
GROUP BY state;

SELECT run_id, kd_po, action, changed_fields, created_at
FROM tbpo_sync_changes
WHERE action = 'ERROR'
ORDER BY id DESC
LIMIT 50;
```

## Interpretasi dan tindak lanjut

- PO contoh tidak ada di tbpo_po tetapi ada di API: telusuri importer, konfigurasi URL/token, skema, dan jadwal eksekusi ERP hosting.
- Run FAILED/PARTIAL: gunakan message dan log ERROR untuk menentukan kegagalan sebenarnya.
- Tabel audit masih memakai tb_po_sync_*: cocokkan versi kode dan migrasi prefix. Gunakan rencana script scripts/migrate_po_sync_table_prefix.php terlebih dahulu; jangan membuat tabel audit kosong di samping histori lama.
- Tabel audit/kolom identitas belum tersedia: periksa rencana scripts/migrate_po_sync_audit.php tanpa --apply. Penerapan memerlukan backup dan pemeriksaan prasyarat.
- PO contoh sudah tersedia tetapi layar tetap kosong: jalankan query model pada koneksi database aplikasi yang sama, periksa filter, versi controller/model, dan log PHP.
- NEEDS_MAPPING menandakan identitas supplier perlu diverifikasi; tidak boleh diselesaikan dengan menebak supplier.

Dokumentasi skema yang sudah tersedia: docs/database/po-sync-done-20261219.md dan docs/database/po-sync-prefix-tbpo-20261219.md.

Tidak ada hasil query hosting yang diklaim dalam laporan ini.

