# Penggantian master supplier dengan SQL pengguna — 23 Desember 2026

Menggantikan hasil impor awal yang masih mempertahankan 135 supplier lama. Database aktif: `kiucoid_karismaerp_local`. Tabel aktual: `tbpo_suplier`, kolom kode aktual: `kd_suplier`.

## Hasil akhir

- Tepat 313 baris sumber dipertahankan; 135 baris supplier lama dihapus setelah relasinya dipindahkan.
- Seluruh 313 kode sesuai file `C:/Users/bram/Downloads/tbpo_suplier.sql`; kode ganda dan dua kode kosong tetap dipertahankan. Seluruh pengakuan konsinyasi `SAAT_LPB`.
- ID internal hasil impor dipertahankan, bukan dinomori ulang. Pemetaan lama ke baru berasal dari kode asal pada `tbpo_sync_records.payload`, bukan tebakan nomor ID sumber.
- Pemetaan dua PO ambigu dikonfirmasi pengguna: `NKPO060225SUBUR010002` ke Subur Makmur, CV (ID sumber 273; ID tujuan 408), `NKPO041125CHAMP010001` ke Champion, PT (ID sumber 291; ID tujuan 426).
- Seluruh 3.860 PO memiliki pasangan kode dan ID supplier yang valid. Seluruh 135 referensi metadata sinkronisasi supplier diarahkan ke master baru.

## Artefak

- Cadangan seluruh database sebelum penggantian: `db/backups/sebelum_penggantian_supplier_20261223.sql`.
- SQL pelaksanaan: `db/migrations/2026_12_23_replace_supplier_source_only.sql`.
- Manifest 135 pemetaan: [supplier-replacement-map-20261223.json](supplier-replacement-map-20261223.json).
- Bukti perbandingan isi 29 tabel: [supplier-replacement-validation-20261223.json](supplier-replacement-validation-20261223.json).
- Runner CLI: `tools/replace_supplier_20261223.php` (tanpa argumen membuat rencana; `--apply` menjalankan). Runner menolak keadaan selain tepat 135 supplier lama dan 448 supplier keseluruhan sebelum migrasi. Jangan menjalankan ulang pada hasil akhir ini.

## Perubahan skema dan relasi

Tabel baru `tbpo_supplier_code_resolution` menyimpan satu ID utama untuk setiap kode tidak kosong. View `vw_tbpo_supplier_by_code` mengambil supplier berdasarkan pemetaan tersebut, sehingga JOIN berdasarkan kode menghasilkan paling banyak satu supplier. Master asli tetap menyimpan seluruh 313 baris. Tidak ada perubahan kode supplier sumber.

Preferensi SUBUR01 dan CHAMP01 mengikuti keputusan pengguna di atas. KINGA01 memakai baris pertama sumber (ID sumber 304; ID tujuan 438); saat migrasi tidak ada PO yang memakai kode tersebut. Dua baris berkode kosong tetap ada di master tetapi tidak masuk view relasi. Kode kosong tidak dapat menentukan identitas transaksi berbasis kode.

Semua kolom `kd_suplier`, `kd_supplier`, `kode_suplier`, `id_suplier`, dan `id_supplier` pada tabel aktif diinventarisasi. Pembaruan hanya dilakukan bila nilainya cocok dengan pemetaan lama. `tbpo_suplier_bck` dipertahankan sebagai arsip. Snapshot kode barang dan tabel staging yang memiliki kolom terkait ikut dimigrasikan. Payload JSON dan log audit historis tidak ditulis ulang; hanya `local_id` metadata yang dialihkan.

Penghapusan dan perubahan relasi dijalankan dalam satu transaksi. Kolom waktu otomatis diatur ke nilainya sendiri agar waktu transaksi asli tetap terjaga. Runner membandingkan jumlah baris serta hash seluruh kolom selain kolom relasi sebelum COMMIT: seluruh 29 tabel identik. Jika berbeda, runner melakukan rollback. DDL tabel resolusi dan view berlangsung sebelum transaksi data karena MariaDB melakukan implicit commit pada DDL.

## Validasi

- PHP lint lulus untuk seluruh 18 file aplikasi yang berubah dan runner migrasi.
- Pembacaan dengan view tidak menggandakan baris: PO 3.860 → 3.860; detail PO 8.767 → 8.767; barang 8.238 → 8.238.
- Tabel LPB saat migrasi berisi 0 baris; jurnal detail dan pembayaran tidak memiliki referensi supplier positif. Pengujian transaksi LPB/keuangan terisi belum dapat disimpulkan dari database ini.
- Uji `tools/verify_supplier_sync_20261223.php` menjalankan jalur pembaruan sinkronisasi aktual dengan payload historis untuk satu PO normal dan kedua PO ambigu. Master tetap 313, tidak ada kode KIU, dan pilihan supplier tetap benar. Seluruh perubahan pengujian dibatalkan dengan rollback; tidak ada panggilan sinkronisasi ke sumber eksternal.
- Uji tampilan browser belum dilakukan.

## Pemulihan dan penerapan ke lingkungan lain

Cadangan penuh memuat keadaan 448 supplier sebelum penggantian. Pemulihan penuh mengganti keadaan seluruh database: lindungi transaksi baru dan lakukan analisis sebelum restore. Terapkan SQL database sebelum kode aplikasi yang menggunakan view. Untuk lingkungan dengan ID berbeda, jangan menjalankan SQL hasil pemetaan lokal ini; susun ulang pemetaan dan cadangan dari data lingkungan tujuan.

Jika preferensi kode ganda berubah, perbarui `supplier_id` pada tabel resolusi setelah meninjau transaksi terkait. Jika kode master berubah atau supplier baru ditambahkan, pemetaan resolusi perlu diperbarui juga. JOIN berdasarkan ID tetap memakai tabel master agar identitas supplier tidak hilang akibat preferensi kode.
