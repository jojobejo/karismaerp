# Database integrasi PO dan audit — 19 Desember 2026

## Database yang digunakan

- Sumber: `kiupobaru_dev`, database aktif `kiupodev`, hanya dibaca.
- Tujuan: `karismaerp`, database aktif `kiucoid_karismaerp_local`.
- File acuan bernama `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak ditemukan. Migrasi disusun dan diuji terhadap struktur database aktif; tidak mengimpor dump pengganti.

## Perubahan struktur

| Tabel | Perubahan |
|---|---|
| `tbpo_po` | `source_system`, `source_po_id`, `id_suplier`; unik kode PO dan pasangan identitas sumber; tanggal transaksi nullable |
| `tbpo_detail_po` | `source_system`, `source_detail_id`, `no_urut`; unik identitas sumber; tanggal transaksi nullable |
| `tb_pre_po` | `source_system`, `source_detail_id`; unik identitas sumber; kode PO VARCHAR(255), qty DECIMAL(18,4), harga/total DECIMAL(24,4) |
| `tbpo_barang` | Indeks unik kode barang untuk menjaga satu master per kode ERP |
| `tbpo_suplier` | Indeks unik kode supplier lokal |
| `tb_tmp_po_received` | Primary key dan AUTO_INCREMENT ID draft yang sebelumnya belum tersedia |
| `tbpo_sync_runs` | Run, aktor, waktu, status, ringkasan, pesan kegagalan |
| `tbpo_sync_records` | Snapshot terakhir, snapshot diterapkan, hash, pemetaan record lokal, state, run terakhir terlihat; unik `(source_system,entity,source_id)` |
| `tbpo_sync_changes` | Log sebelum/sesudah, daftar kolom berubah, aksi, aktor, record/run, kode PO, waktu |

Kolom identitas sumber nullable agar data lokal yang tidak berasal dari integrasi tetap dapat dipakai. Primary key lokal tidak disalin dari sumber. Diskon merek sumber tidak dijadikan foreign key ERP; nilai sumber tetap tersimpan pada snapshot.

Indeks `(kd_po,source_system)` pada detail dan pre PO mempercepat pemeriksaan ulang per PO. Backup sebelum penambahan indeks dan pelebaran kode: `backups/po_sync_20261219_055109/before.sql`; SQL perubahan tersimpan di folder backup yang sama.

Snapshot menggunakan LONGTEXT JSON agar bentuk sumber termasuk kolom yang belum ada di ERP tetap tersimpan. Log tidak dihapus saat detail operasional dihapus. Pembersihan/retensi audit belum dijalankan otomatis.

## Migrasi dan backup

```powershell
C:\xampp\php\php.exe scripts\migrate_po_sync_audit.php
C:\xampp\php\php.exe scripts\migrate_po_sync_audit.php --apply
```

Tanpa `--apply`, hanya rencana yang ditampilkan. Dengan `--apply`, script membuat dump tabel terkait sebelum DDL dan menyimpan SQL rencana di folder backup baru. Migrasi memeriksa kunci ganda terlebih dahulu dan berhenti jika ditemukan; tidak menggabungkan atau menghapus data bisnis secara otomatis. DDL MySQL memiliki implicit commit, sehingga backup wajib tersedia untuk pemulihan bila migrasi terhenti.

Backup awal pengembangan: `backups/po_sync_20261219_053253/before.sql`. Pada pelaksanaan awal, prasyarat ID draft dan kolom desimal juga diterapkan menggunakan `scripts/migrate_po_integration.php --apply` setelah backup dibuat. Pemeriksaan prasyarat tersebut kini sudah disatukan dalam script migrasi audit agar pemasangan berikutnya cukup menjalankan satu script. SQL pembuatan tabel audit tersedia di `db/migrations/20261219_po_sync_audit.sql`; ALTER bersyarat dibuat oleh script sesuai skema tujuan.

Backup dan token lokal diabaikan Git. Jangan memulihkan backup awal setelah ada transaksi ERP baru tanpa rekonsiliasi. Pemulihan harus didahului penghentian scheduler, backup kondisi terkini, dan penilaian dampak transaksi. Tidak disediakan rollback destruktif otomatis.

## Jaminan konsistensi

- Advisory lock database yang sama dipakai sinkronisasi, rekonsiliasi, dan endpoint draft/finalisasi penerimaan utama.
- Transaksi per PO mencakup native, pre PO, pembanding diskon/invoice, snapshot, dan audit.
- Kunci unik mencegah pengulangan ID sumber, termasuk dua detail dengan barang sama yang memang berbeda ID.
- Snapshot identik melewati penulisan operasional. Run tetap dicatat dan record PO ditandai terlihat.
- Baris produk berulang dijumlahkan pada pembanding invoice. `tb_pre_po` tetap satu per ID detail sumber.
- Histori LPB, stok, dan jurnal tidak ditulis oleh importer. Rekonsiliasi hanya mengubah PO dan tabel pembanding.
- Sumber hilang tidak langsung dihapus; hanya diberi state untuk peninjauan setelah scan penuh selesai.

## Pemeriksaan

```powershell
C:\xampp\php\php.exe index.php po-sync/run
C:\xampp\php\php.exe index.php po-sync/verify
```

Verifier mengambil API per halaman, mencocokkan seluruh detail dengan database, memastikan audit dan anti-duplikasi, lalu menjalankan fixture dalam transaksi rollback. Script pengujian lama `verify_po_integration.php`/`test_po_auto_lpb.php` mendokumentasikan kontrak sebelumnya; gunakan verifier baru untuk fitur ini.

Contoh query baca-saja:

```sql
SELECT status, COUNT(*) FROM tbpo_po GROUP BY status;
SELECT COUNT(*) FROM tbpo_detail_po WHERE source_system = 'kiupobaru_dev';
SELECT state, COUNT(*) FROM tbpo_sync_records GROUP BY state;
SELECT * FROM tbpo_sync_runs ORDER BY id DESC LIMIT 20;
SELECT * FROM tbpo_sync_changes WHERE record_id = 123 ORDER BY id DESC;
SELECT source_system, source_detail_id, COUNT(*)
FROM tbpo_detail_po WHERE source_system IS NOT NULL
GROUP BY source_system, source_detail_id HAVING COUNT(*) > 1;
```

Jumlah awal: 3.860 PO DONE dan 8.767 detail. Seluruh 297 tanggal detail tidak valid dipertahankan pada snapshot dan diproyeksikan sebagai NULL. Periksa kondisi NEEDS_MAPPING untuk supplier lama yang memerlukan koreksi identitas pada sumber.
