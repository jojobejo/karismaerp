# Database sinkronisasi PO tahap 1

Tanggal: 29 Desember 2026. Migrasi: `db/migrations/20261229_po_sync_phase1.sql`.

## Delta struktur

| Tabel baru KarismaERP | Fungsi / constraint |
| --- | --- |
| `tbpo_sync_managed_po` | Kepemilikan PO baru: PK namespace + source_po_id, unique kd_po, signature cakupan dan waktu. Mencegah data legacy dianggap hasil sinkronisasi baru. |
| `tbpo_sync_supplier_map` | Mapping eksplisit supplier: PK namespace + source_supplier_id, kode sumber, PK supplier lokal, status aktif, pembuat dan waktu. Tidak menebak melalui kode saja. |
| `tbpo_supplier_code_resolution` | Resolusi kode supplier untuk JOIN existing: PK kd_suplier dan referensi PK supplier lokal. |

Semua tabel baru memakai prefix `tbpo_` dan InnoDB. View `vw_tbpo_supplier_by_code` dibuat hanya jika belum ada. View existing tidak diganti; operator perlu membandingkan kontraknya bila sudah ada definisi lain. Resolusi kode utama tidak menggantikan mapping per ID sumber.

Tidak ada ALTER, UPDATE, DELETE, TRUNCATE, adopsi, backfill atau INSERT mapping pada tabel existing. Struktur header/detail/pre-PO dan tipe uang existing dipertahankan. Tidak menambahkan foreign key ke data legacy yang masih mempunyai orphan. Tidak membuat tabel job/inbox/outbox pada tahap ini.

## Penerapan lokal

Target eksplisit: `localhost:3306/kiucoid_karismaerp_local`. Kredensial diambil dari konfigurasi lokal; database aplikasi yang dikonfigurasi tidak dialihkan. Tiga tabel baru selesai dibuat dan masing-masing berisi 0 baris. View supplier yang sebelumnya tidak ada berhasil dibuat. Worker masih nonaktif.

Sebelum dan sesudah DDL, seluruh baris 13 tabel existing dibaca berurutan berdasarkan PK lalu dihitung SHA-256, disertai jumlah baris serta checksum SHOW CREATE TABLE. Seluruh nilai sama. DDL dilakukan di luar transaksi karena implicit commit database; tidak bergantung pada rollback DDL.

| Tabel existing | Baris sebelum dan sesudah |
| --- | ---: |
| tbpo_po | 0 |
| tbpo_detail_po | 8.767 |
| tb_pre_po | 8.767 |
| tbpo_barang | 8.238 |
| tbpo_suplier | 135 |
| tbpo_sync_runs / records / changes | masing-masing 0 |
| tb_pre_po_diskon_history | 1.405 |
| tb_pre_po_invoice_adjustment | 8.698 |
| tb_tmp_po_received / tb_lpb / tb_lpb_detail | masing-masing 0 |

Bukti lengkap, checksum migrasi dan DDL baru: [po-sync-phase1-local-20261229.json](evidence/po-sync-phase1-local-20261229.json). Bukti ini tidak berisi baris transaksi, key atau password.

## Penerapan pada lingkungan lain

1. Pastikan database tujuan melalui konfigurasi runtime sebenarnya. Nama lokal bukan nama production.
2. Hentikan worker dengan sakelar aplikasi; backup struktur dan data sebelum DDL sesuai prosedur lingkungan tujuan.
3. Audit engine, PK/unique sumber dan kolom existing. Migrasi tahap 1 tidak memperbaiki migrasi lama yang hilang; `checkReadiness()` menolaknya tanpa perubahan data otomatis.
4. Terapkan SQL migrasi pada database tujuan secara eksplisit. File bisa diulang; tabel dan view existing dipertahankan. Struktur tabel existing yang salah tidak ditimpa oleh IF NOT EXISTS.
5. Verifikasi ketiga tabel, view, dan kontrak readiness. Jangan isi tabel managed dengan histori. Mapping supplier dan resolusi hanya diisi berdasarkan identitas yang sudah dipastikan untuk cakupan baru.
6. Atur target runtime, endpoint, batas ID, mapping dan sakelar sesuai panduan operator; lakukan pilot sebelum jadwal rutin.

Mapping menggunakan `tbpo_suplier.id` sebagai `local_supplier_id` dan `supplier_id` pada resolusi. `id_suplier` adalah identitas transaksi yang dibaca setelah mapping; tidak boleh disamakan atau ditebak. Importer memvalidasi satu ID transaksi lokal dan resolusi kode yang menunjuk baris supplier yang sama.

Rollback kode operasional diawali dengan menonaktifkan worker. Pertahankan ketiga tabel dan semua audit/managed record yang mungkin sudah dipakai. Kode importer lama tidak mempunyai penjagaan cakupan baru; jangan mengaktifkannya untuk mengejar backlog. Tidak disediakan skrip drop/pembersihan data karena data lama harus dipertahankan.

Dokumentasi aplikasi terpisah: [development tahap 1](../development/po-sync-phase1-20261229.md).
