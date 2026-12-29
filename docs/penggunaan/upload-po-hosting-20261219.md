# Daftar upload dan pemasangan integrasi PO hosting

> Panduan historis. Untuk worker/outbox/inbox terbaru gunakan paket dua aplikasi dan `docs/penggunaan/po-sync-production-readiness-20261229.md`. Builder PowerShell lama kini diarahkan ke builder baru yang tidak membawa rahasia. Petunjuk polling browser dan konfigurasi token dalam paket di bawah tidak berlaku untuk deployment baru.

Tanggal: 19 Desember 2026. Tujuan: root aplikasi kiuaccounting.karismaerp.com.

## Paket siap upload

Paket disiapkan di C:/Users/bram/Downloads/karismaerp-po-hosting-20261219.zip. Ekstrak di komputer lalu upload isi folder upload/ dengan struktur direktori yang sama ke root ERP. README dan MANIFEST pada tingkat teratas paket merupakan petunjuk/daftar file.

Paket berisi konfigurasi token integrasi. Simpan ZIP di komputer; upload file PHP konfigurasi pada lokasinya, bukan ZIP ke direktori publik.

### File aplikasi wajib

1. `application/config/routes.php`
2. `application/config/po_integration.php`
3. `application/config/po_sync_local.php`
4. `application/controllers/api/C_Api.php`
5. `application/controllers/api/C_PoSync.php`
6. `application/controllers/logistik/C_Ics.php`
7. `application/models/Api/M_Api.php`
8. `application/models/Api/M_PoSync.php`
9. `application/models/M_Logistik.php`
10. `application/views/content/logistik/ics/icspo.php`
11. `application/views/content/logistik/ics/po_sync_history.php`
12. `application/views/content/logistik/ics/po_sync_auto.php`
13. `application/views/partial/main/footer.php`
14. `assets/js/po-auto-sync.js`

po_sync_local.php di paket adalah konfigurasi **hosting**: URL API online, po_auto_sync aktif, dan token yang telah berhasil mengakses API sumber pada pemeriksaan sebelumnya. File tersebut berbeda dari konfigurasi lokal komputer. Tidak diperlukan perubahan token/API pada aplikasi kiupodev yang sudah diuji.

Jika hosting sudah memiliki `KIUPO_API_URL` atau `KIUPO_SYNC_TOKEN`, nilai environment mengalahkan file. Pastikan `KIUPO_API_URL` mengarah ke `https://poerp.karismaerp.com/get_data_pre_po_erp` dan token sesuai sumber.

Jangan menimpa application/config/database.php. Paket tidak menyertakan file koneksi database, dump data, .htaccess, akun pengguna, atau vendor.

### File pendukung migrasi dan pemeriksaan

1. `scripts/migrate_po_sync_audit.php`
2. `scripts/migrate_po_sync_table_prefix.php`
3. `scripts/po_sync_test_suite.php`
4. `scripts/po_hosting_test_suite.php`
5. `db/migrations/20261219_po_sync_audit.sql`
6. `db/migrations/20261219_po_sync_table_prefix.sql`

File test hanya dipanggil route CLI dan fixture dibatasi database lokal. Tidak perlu menjalankan verifier fixture pada hosting.

## Urutan pemasangan

1. Backup file yang akan diganti dan database hosting. Lakukan pemasangan saat aktivitas penerimaan dihentikan sementara.
2. Upload semua file aplikasi wajib dan pendukung. Pastikan file baru po_sync_auto.php dan po-auto-sync.js ikut terunggah; routes.php harus berasal dari versi perbaikan ini agar route sinkronisasi mendahului wildcard ICS.
3. Pastikan skema integrasi siap. Ikuti docs/database/po-auto-sync-hosting-20261219.md untuk kondisi tabel lama, belum ada, atau sudah lengkap.
4. Setelah migrasi siap, jalankan sekali melalui CLI server:

       php index.php po-sync/run

   Bila belum tersedia CLI tetapi skema sudah lengkap, buka Data PO sebagai admin dan biarkan halaman terbuka; sinkronisasi bertahap berjalan otomatis. Jika ada pesan skema belum siap, pemasangan database tetap diperlukan; upload PHP saja tidak memperbaiki skema yang belum dimigrasikan.

5. Buka https://kiuaccounting.karismaerp.com/ics/icspo. Halaman menampilkan status pemeriksaan. Setelah scan lengkap yang mengimpor PO, halaman memuat ulang.
6. Cari 057/KIU/IX/2026, 048/KIU/IX/2026, dan 003/KIU/IX/2026. Gunakan filter Semua/Belum karena Done pada ERP adalah progres penerimaan barang.
7. Buka riwayat sinkronisasi. Pastikan controller riwayat terbuka, run selesai SUCCESS, serta periksa NEEDS_MAPPING/CONFLICT bila ada.

## Otomatis walaupun halaman ditutup

Daftarkan cron setiap lima menit menggunakan PHP CLI hosting:

```cron
*/5 * * * * cd /home/USER/domains/kiuaccounting.karismaerp.com/public_html && /usr/bin/php index.php po-sync/run >> /home/USER/po-sync.log 2>&1
```

Ganti USER, lokasi root ERP, dan binary PHP dengan lokasi sebenarnya dari hosting. Contoh path tersebut bukan path server yang sudah diverifikasi. Log cron ditempatkan di luar direktori publik. Bila memakai form jadwal hPanel, isi jadwal setiap lima menit dan command setelah bagian jadwal.

Cron adalah syarat agar penarikan terus berlangsung tanpa browser. Tanpa cron, sinkronisasi tetap otomatis selama Data PO atau riwayat terbuka.

## Pemakaian sehari-hari

Selesaikan PO menjadi DONE pada aplikasi PO. Tunggu interval dan scan ERP; PO muncul sebagai Belum sampai barang diterima. Perubahan PO yang sudah memiliki draft/LPB bisa menjadi CONFLICT untuk diperiksa petugas berwenang. Supplier ambigu tampil sebagai perlu verifikasi.

Jika status pemeriksaan menunjukkan 401/token, periksa pasangan token. Jika API HTTP 0/timeout, periksa koneksi keluar ERP hosting ke domain sumber dan dukungan cURL/CA. Jika status skema belum siap, jalankan langkah migrasi. Jika login habis, login ulang. Detail eksekusi tersedia pada riwayat dan application/logs.

## Validasi yang sudah selesai

29 pemeriksaan integrasi, 12 pemeriksaan route/checkpoint, lima skenario klien, pengujian konfigurasi CGI, PHP lint, serta pemeriksaan browser lokal berhasil. PO contoh tampil di ERP lokal dengan 3.860 total PO. Paket belum diupload; hasil ERP hosting setelah pemasangan belum diklaim.

Dokumentasi development: docs/development/po-auto-sync-hosting-20261219.md.
Dokumentasi database: docs/database/po-auto-sync-hosting-20261219.md.

