# Eksekusi integrasi PO production ke ERP lokal — 24 Desember 2026

Sumber: API HTTPS Kiupobaru production, dibaca dengan key klien administrator. Target yang diverifikasi sebelum eksekusi: database `kiucoid_karismaerp_local` di `localhost`. Tidak ada migrasi skema pada sesi ini.

Backup sebelum sinkronisasi: `backups/po_sync_production_key_20261224_161016/before.sql` (292.579.632 byte, mode 0600, direktori 0700, diabaikan Git). Backup memuat sepuluh tabel yang dapat ditulis importer: `tbpo_po`, `tbpo_detail_po`, `tb_pre_po`, `tbpo_barang`, `tbpo_suplier`, `tb_pre_po_diskon_history`, `tb_pre_po_invoice_adjustment`, `tbpo_sync_records`, `tbpo_sync_changes`, `tbpo_sync_runs`. Dump memakai single transaction, tanpa triggers; bukan backup seluruh database.

Eksekusi `/Applications/XAMPP/xamppfiles/bin/php index.php po-sync/run`, run ID 99:

- Status berhasil/HTTP 200; 3.938 dokumen dipindai.
- Inserted 0, updated 1, skipped 3.937, conflicts 0, failed 0.
- Detail yang diperhitungkan importer: 8.767. Jumlah ini berbeda dari 8.926 detail seluruh status API karena dokumen non-DONE yang belum pernah diimpor dilewati.
- Supplier perlu pemetaan: 5; sumber hilang: 0.
- Audit run: 4 LOCAL_UPDATE dan 5 UPDATE pada entitas terkait dokumen. Angka updated=1 pada ringkasan menghitung PO, bukan baris audit.

Pemeriksaan setelah run 99:

- Header ERP 3.867, detail 8.776, pre PO 8.838; sama dengan jumlah sebelum proses.
- Duplikasi identitas sumber header/detail/pre PO: masing-masing 0.
- Record PO audit APPLIED: 3.860; supplier_issue NEEDS_MAPPING: 5. APPLIED menunjukkan snapshot sudah diterapkan dan tidak berarti seluruh PO masih berstatus DONE.

Lima supplier ambigu merupakan kondisi pemasangan sebelumnya; perlu ditentukan identitas supplier yang benar pada sumber. Tidak menjalankan rekonsiliasi paksa atau mengubah stok/jurnal/penerimaan historis.

Pengulangan melalui perintah yang sama, run ID 100, berhasil: inserted 0, updated 0, skipped 3.938, conflicts 0, failed 0, SOURCE_MISSING 0. Supplier yang masih memerlukan pemetaan tetap 5. Audit run 100 masih memiliki 1 LOCAL_UPDATE pada `pre_po.hrg_satuan`, walaupun ringkasan PO menyatakan updated=0. Selisih absolut nilai sebelum/sesudah pada audit sekitar 0,00001, sementara tipe kolom lokal `decimal(24,4)`. Perbandingan importer terhadap nilai sebelum pembulatan dapat mencatat penulisan berulang. Karena itu sesi ini tidak menyatakan audit sepenuhnya idempoten; pembulatan/perbandingan presisi importer perlu tindak lanjut tersendiri. Tidak mengubah tipe kolom atau algoritme harga pada sesi integrasi ini.
