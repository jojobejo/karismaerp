# Panduan operator: konsumsi event PO tahap 4

Fitur konsumsi event dibuat untuk dijalankan oleh scheduler backend yang sudah memakai `scripts/po_sync_worker.php`. Tidak memerlukan browser pengguna terbuka. Saat ini fitur masih nonaktif dan penggunaan production belum dimulai.

## Sebelum aktivasi

Admin aplikasi PO dan ERP menyepakati `source_system`, pagar ID baru, endpoint queue, API client/consumer, mapping supplier, master barang dan waktu pilot. Pada aplikasi PO, API client KarismaERP harus diaktifkan sebagai consumer `karismaerp`. Pengaturan local/environment tidak dicatat pada Git.

Verifikasi database ERP memiliki migrasi fase 1, 2 dan 4, lalu pastikan semua struktur siap. Gunakan `scripts/po_sync_worker.php status` untuk monitoring worker. Pastikan tidak ada scan aktif dan scheduler hanya menjalankan satu worker untuk source/database tersebut.

## Menyalakan mode event

Isi environment pada service account scheduler:

```text
KIUPO_PO_SYNC_ENABLED=1
KIUPO_PO_SYNC_MODE=events
KIUPO_PO_MIN_SOURCE_ID=<ID minimum yang disepakati>
KIUPO_EVENT_API_URL=https://<host-aplikasi-po>/api/v1/po-change-queue
KIUPO_API_KEY=<API key client consumer KarismaERP>
```

Restart/proses baru scheduler agar environment terbaca. Sebelum aktivasi business, lakukan satu validasi manual pada fixture/pilot yang disetujui. Mode default `scan`; jangan mengatur mode event sebelum seluruh precheck dipenuhi.

## Membaca hasil

- `IDLE`: batch selesai atau tidak ada event siap.
- `PENDING`: batch penuh; tick berikutnya melanjutkan claim.
- `DEGRADED`: blocked/conflict memerlukan pemeriksaan atau ada error berulang.
- `PAUSED`: kontrak API, kredensial, atau struktur membutuhkan koreksi operator.
- `WAITING`: lock importer/penerimaan sedang digunakan.
- `STALLED`/`STALE`: periksa proses scheduler dan heartbeat sebelum menjalankan ulang.

Riwayat PO existing menampilkan audit importer; tabel inbox mencatat event, payload hash, versi, state dan ACK. `APPLIED_PENDING_ACK` aman untuk redelivery. `BLOCKED` tidak diterapkan dan tidak memajukan versi. Untuk kesalahan transient, worker akan mencoba ulang melalui lease/backoff queue sumber. Untuk mapping atau conflict, perbaiki sebabnya, kemudian gunakan retry delivery pada aplikasi PO.

## Aturan bisnis

- Setiap PO memakai `source_system + source_po_id + po_version` sebagai kunci idempotensi.
- ACK dilakukan hanya sesudah commit ERP.
- PO dengan LPB tidak ditimpa oleh update/revoke/delete yang bentrok; lakukan review/rekonsiliasi melalui prosedur berizin.
- Event delete membuat tombstone status `DELETED`; operator tidak menghapus header atau riwayat penerimaan ERP.
- Jangan menjalankan full scan dan event mode sebagai dua penulis aktif bersamaan.
- Batch awal satu event menjaga waktu pemrosesan di bawah lease source default 120 detik; evaluasi ukuran lebih besar dengan pengukuran durasi production, bukan asumsi.

