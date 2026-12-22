# Pelaksanaan dan verifikasi sinkronisasi PO — 22 Desember 2026

## Database dan backup

Target: database ERP lokal yang dikonfigurasi aplikasi. Sumber: `https://kiupodev.karismaerp.com/api/v1/purchase-orders`, namespace `kiupobaru_dev`.

Backup penuh dibuat sebelum eksekusi menggunakan `mysqldump --single-transaction --quick --routines --triggers --hex-blob`:

- Berkas: `backups/po_sync_20261222_055211/before.sql`.
- Ukuran: 223.857.950 byte.
- Folder backup diabaikan Git dan memiliki `.htaccess` penolak akses HTTP.
- Password database tidak ditulis pada argumen perintah atau dokumentasi.

## Hasil sinkronisasi

Perintah: `C:\xampp\php\php.exe index.php po-sync/run`.

Run **238**, selesai pada **2026-12-22 11:53:03** menurut waktu aplikasi, berstatus **SUCCESS**:

| Indikator | Hasil |
| --- | ---: |
| PO dari API | 3.860 |
| Detail dari API | 8.767 |
| Insert baru | 0 |
| Update | 0 |
| Data identik dilewati | 3.860 |
| Konflik | 0 |
| Gagal | 0 |
| Sumber hilang | 0 |

Data tersebut sudah tersedia dan identik ketika eksekusi dilakukan; sistem tidak membuat ulang baris. Jumlah tersimpan untuk namespace sumber: `tbpo_po` **3.860**, `tbpo_detail_po` **8.767**, `tb_pre_po` **8.767**. Seluruh record entitas PO berstatus APPLIED.

## Pemeriksaan data dan anti-duplikasi

`C:\xampp\php\php.exe index.php po-sync/verify` lulus **29 pemeriksaan**. Verifier mengambil ulang seluruh halaman API dan mencocokkan tiap ID detail, kode barang, qty, qty kecil, konversi satuan dan harga terhadap database. Sebanyak 297 detail dengan tanggal sumber kosong tetap tersedia. Fixture pembaruan, penghapusan, konflik, rekonsiliasi, idempotensi, dan penguncian proses lulus; seluruh fixture di-rollback.

Pemeriksaan independen baca-saja terhadap seluruh snapshot terakhir yang diterapkan mencocokkan **313.909 nilai kolom** pada 3.860 header dan 8.767 detail, tanpa perbedaan. Kolom identitas lokal, supplier hasil pemetaan dan metadata yang sengaja tidak disalin dikecualikan; normalisasi tanggal mengikuti implementasi. Pemeriksaan API nyata pada verifier menjadi pembanding terhadap sumber, sedangkan snapshot menyediakan pembandingan semua kolom yang disalin.

Pemeriksaan GROUP BY database tidak menemukan:

- Kode PO ganda pada seluruh `tbpo_po`.
- Pasangan `source_system/source_po_id` ganda pada header.
- Pasangan `source_system/source_detail_id` ganda pada detail atau pre-PO.
- Detail integrasi tanpa header.

Indeks UNIQUE `uq_po_sync_source` tersedia pada ketiga tabel operasional, masing-masing mencakup namespace dan ID sumber. Baris barang sama dengan ID detail berbeda tetap dianggap detail sumber yang sah, bukan otomatis duplikasi.

Sinkronisasi ulang nyata pada run **239** selesai **2026-12-22 11:55:00**, berstatus SUCCESS dengan 3.860 skipped, 0 inserted, 0 updated, 0 conflicts dan 0 failed. Jumlah baris serta checksum SHA-256 seluruh isi operasional dibandingkan sebelum/sesudah eksekusi, hasilnya identik:

| Tabel | Baris | Checksum sebelum dan sesudah |
| --- | ---: | --- |
| tbpo_po | 3.860 | `cde8ddba5d8ffd213c38e41dc6601f567c055cd22cfe84039b89cb0cb44b06bc` |
| tbpo_detail_po | 8.767 | `b108d5cdb31aea1c366a86b77c7438cdc522911fbd336d8c93371e121cacbd3c` |
| tb_pre_po | 8.767 | `4175378272a7ec480622304eceb839357874af5c1ed82bf48856cf34cea9de8b` |

Ini memverifikasi bahwa pengulangan sinkronisasi terhadap sumber identik tidak menambah atau mengubah data operasional. Audit eksekusi baru tetap dicatat sesuai desain.

## Supplier yang masih perlu diverifikasi

Terdapat lima record `supplier_issue` NEEDS_MAPPING. PO dan detailnya sudah tersimpan, tetapi kode supplier sumber masing-masing mempunyai dua kandidat. Tidak ada supplier yang dipilih secara spekulatif.

| Kode PO | Kode supplier sumber | Masalah |
| --- | --- | --- |
| MKPO300424BERKA010002 | BERKA01 | SUPPLIER_AMBIGUOUS |
| NKPO051124BERKA010009 | BERKA01 | SUPPLIER_AMBIGUOUS |
| NKPO060225SUBUR010002 | SUBUR01 | SUPPLIER_AMBIGUOUS |
| NKPO170525BERKA010008 | BERKA01 | SUPPLIER_AMBIGUOUS |
| NKPO041125CHAMP010001 | CHAMP01 | SUPPLIER_AMBIGUOUS |

Administrator Purchasing perlu memastikan ID supplier yang benar pada PO sumber, lalu menjalankan sinkronisasi kembali. Perbaikan identitas supplier memerlukan fakta bisnis tersebut; tidak dilakukan dengan menghapus master atau menebak kandidat. Tidak ada perubahan skema database pada pelaksanaan ini.
