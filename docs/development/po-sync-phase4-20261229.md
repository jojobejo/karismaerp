# Pengembangan sinkronisasi PO tahap 4: konsumsi event

Tanggal: 29 Desember 2026. Implementasi dilakukan pada penerima KarismaERP. Tahap ini menghubungkan queue API aplikasi PO dengan importer tahap 1 dan pengendali worker tahap 2. Tidak menjalankan impor, tidak mengubah PO lama, dan tidak mengaktifkan worker bisnis.

## Alur implementasi

1. Worker yang sama membaca `po_sync_mode`. Nilai default tetap `scan`; mode `events` harus dipilih eksplisit. Job state tahap 2, scheduler, retry dan heartbeat tetap menjadi satu pengendali.
2. Dalam mode event, worker memanggil `POST /api/v1/po-change-queue/claim` memakai `X-API-Key`; tidak mengirim kredensial pada URL.
3. Setiap event diperiksa untuk namespace sumber, pagar ID, versi positif, schema version 3, ID event, jenis event, dan konsistensi identitas header.
4. Importer mengambil lock PO yang sama dengan full scan dan penerimaan agar dua jalur tidak mengubah aggregate bersamaan.
5. Dalam satu transaksi ERP, worker mengunci versi PO, memanggil jalur importer existing, memperbarui versi terapan, dan menulis inbox. Data PO, audit importer, inbox dan versi terapan commit/rollback bersama.
6. Sesudah commit ERP, worker mengirim ACK. Jika proses mati setelah commit sebelum ACK, lease sumber akhirnya dapat di-claim ulang; inbox mengenali payload/event yang sama dan mengirim ACK idempoten tanpa membuat PO ulang.
7. Kegagalan transient mengirim NACK `TRANSIENT`; validasi mapping mengirim `MAPPING`; penerimaan/konflik operasional mengirim `CONFLICT`; kontrak payload invalid mengirim `INVALID_PAYLOAD`. Event blocked tidak menaikkan applied version.

## Perlakuan jenis event

| Jenis | Perlakuan ERP |
| --- | --- |
| `PO_READY` | Membuat PO baru melalui importer setelah validasi DONE dan ACC |
| `PO_CHANGED` | Menerapkan snapshot penuh melalui importer dan penjagaan konflik yang sudah ada |
| `PO_REVOKED` | Memperbarui status PO kelolaan; penerimaan yang sudah ada menahan perubahan sebagai konflik |
| `PO_DELETED` | Menyimpan tombstone sebagai status `DELETED` pada header ERP. Tidak menghapus header/detail/audit ERP; bila ada penerimaan, event ditahan untuk review |

Versi harus berurutan per `source_system + source_po_id`. Event yang lompat versi dikembalikan sebagai transient agar versi sebelumnya bisa diproses terlebih dahulu. Versi yang sudah dilampaui dengan event berbeda diperlakukan sebagai konflik dan tidak pernah menurunkan applied version.

## Berkas

- `application/models/Api/M_PoSyncEvent.php`: transport queue, validasi envelope, inbox, deduplikasi, urutan versi, ACK/NACK.
- `application/models/Api/M_PoSync.php`: konteks run event dan entry point yang menggunakan importer existing.
- `application/models/Api/M_PoSyncJob.php`: dispatch mode scan/event di bawah job lock, lease dan heartbeat yang sama.
- `application/config/po_integration.php`: mode default scan, URL queue dan batas batch.
- `scripts/po_sync_worker.php`: preflight konfigurasi URL/API key sesuai mode sebelum bootstrap database.
- `db/migrations/20261229_po_sync_phase4.sql`: inbox dan state versi terapan.

## Konfigurasi setelah pilot disetujui

Mode event memerlukan nilai rahasia lokal/environment (tidak di-commit):

```text
KIUPO_PO_SYNC_ENABLED=1
KIUPO_PO_SYNC_MODE=events
KIUPO_PO_MIN_SOURCE_ID=<pagar ID positif yang disepakati>
KIUPO_EVENT_API_URL=https://<host-aplikasi-po>/api/v1/po-change-queue
KIUPO_API_KEY=<API key client KarismaERP yang didaftarkan sebagai consumer>
```

Konfigurasi ini belum dipasang. Source system tetap harus sama dengan `kiupobaru_dev`. Aplikasi sumber perlu mengaktifkan queue dan membuat consumer yang menunjuk client API tersebut sebelum worker event dijalankan. Jangan menjalankan scan dan mode event pada worker paralel.

## Batasan dan operasi

- Mode event tetap memakai importer tahap 1: supplier mapping eksplisit, master barang read-only, cakupan ID dan konflik LPB tetap berlaku.
- ACK bukan bagian dari transaksi lintas database. Garansi yang dipakai adalah commit ERP lebih dahulu, ACK sesudahnya, lalu deduplikasi inbox pada redelivery.
- Tombstone dan konflik tidak menghapus histori. Operator memperbaiki mapping/konflik lalu membuka kembali delivery dari queue sumber.
- API key harus dikirim melalui TLS. Endpoint HTTP hanya diterima untuk loopback pada fixture lokal.
- Batch default 1 event agar satu lease sumber tidak tertahan di belakang beberapa transaksi ERP; claim penuh dijadwalkan lanjut oleh worker. Polling kosong mengikuti interval job tahap 2.

