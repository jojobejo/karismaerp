# Struktur database sinkronisasi PO tahap 4

Tanggal: 29 Desember 2026. Migrasi [20261229_po_sync_phase4.sql](../../db/migrations/20261229_po_sync_phase4.sql) menambah dua tabel ber-prefix `tbpo_`. DDL bersifat aditif; tidak ada INSERT backfill, ALTER atau perubahan pada tabel PO/audit existing.

## Tabel baru

| Tabel | Kunci dan fungsi |
| --- | --- |
| `tbpo_sync_inbox` | PK `event_id`; unique `(source_system, source_po_id, po_version)`; menyimpan hash payload, jenis event, state lokal, referensi run, waktu apply/ACK dan error ringkas |
| `tbpo_sync_event_state` | PK `(source_system, source_po_id)`; menyimpan `applied_version` dan event terakhir yang berhasil diterapkan untuk mencegah versi mundur/ganda |

Kedua tabel wajib InnoDB. Tidak ada foreign key ke PO existing agar migrasi tidak menuntut rekonsiliasi orphan lama.

## State inbox

- `RECEIVED`: transaksi event mulai diproses.
- `APPLIED_PENDING_ACK`: perubahan PO dan applied version telah commit; ACK sumber belum dipastikan.
- `ACKED`: penerima memperoleh respons sukses dari ACK endpoint sumber.
- `BLOCKED`: validasi atau konflik operasional butuh tindakan operator; applied version tidak maju.

Retry transient dicatat oleh `tbpo_sync_deliveries` pada aplikasi sumber; ketika di-claim ulang, inbox lokal diproses lagi. Error disimpan sebagai kode dan pesan ringkas, bukan response body API.

## Batas transaksi

Dalam transaksi ERP yang sama: cek/lock inbox, lock state per PO, jalankan importer, update `tbpo_sync_event_state`, dan tandai inbox `APPLIED_PENDING_ACK`. ACK HTTP dilakukan setelah commit. Bila ACK gagal, redelivery cocok dengan event ID dan payload hash lalu hanya mengulang ACK.

Penguncian menggunakan lock importer `ics_po_sync_*` yang sama dengan full scan dan jalur penerimaan. Tidak ada dua worker mode yang boleh berjalan paralel. Gap versi tidak mengubah data dan dikembalikan untuk retry; konflik versi tidak mengizinkan applied version turun.

## Tombstone

`PO_DELETED` mempertahankan header ERP dengan status `DELETED`, lalu merekam event melalui audit importer. Tabel operasional tidak dihapus. Jika PO memiliki LPB/penerimaan, status tidak diubah dan inbox `BLOCKED`; operator perlu menyelesaikan konflik secara sah sebelum retry.

## Precheck dan penerapan

1. Pastikan database target dan struktur tahap 1–2 benar, worker nonaktif, backup tersedia, dan kedua nama tabel belum dipakai.
2. Jalankan migrasi berulang pada fixture kosong/berisi legacy; verifikasi tidak ada baris pada inbox/state baru dan hash tabel existing tetap.
3. Pastikan engine InnoDB, PK/unique/index sesuai DDL, dan `M_PoSyncEvent::checkReadiness()` menghasilkan array kosong.
4. Baru setelah pilot/config disetujui, jalankan migrasi aditif di target lokal/production yang benar. Jangan menjalankan event consumer sebelum source queue, consumer API key, source ID fence dan mapping supplier siap.

## Hasil penerapan lokal

Migrasi diterapkan hanya pada baseline lokal `kiucoid_karismaerp_local`. Kedua tabel baru memakai InnoDB dan berisi 0 baris. Perbandingan jumlah baris sebelum/sesudah migrasi:

| Tabel existing | Sebelum | Sesudah |
| --- | ---: | ---: |
| `tbpo_po` | 0 | 0 |
| `tbpo_detail_po` | 8767 | 8767 |
| `tb_pre_po` | 8767 | 8767 |
| `tb_pre_po_diskon_history` | 1405 | 1405 |
| `tb_pre_po_invoice_adjustment` | 8698 | 8698 |
| `tbpo_sync_runs` | 0 | 0 |
| `tbpo_sync_records` | 0 | 0 |
| `tbpo_sync_changes` | 0 | 0 |
| `tbpo_sync_managed_po` | 0 | 0 |
| `tbpo_sync_supplier_map` | 0 | 0 |
| `tbpo_sync_job_state` | 0 | 0 |

Tidak mengisi inbox, state versi, mapping atau run. Database production belum disentuh dan fitur tetap nonaktif.

