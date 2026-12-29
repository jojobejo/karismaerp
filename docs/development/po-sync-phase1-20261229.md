# Penguatan sinkronisasi PO komersil tahap 1

Tanggal: 29 Desember 2026. Implementasi berada pada checkout `C:/xampp/htdocs/karismaerp`. Tujuan: hanya PO komersil baru dalam cakupan yang ditetapkan dapat diimpor; histori dan master existing tidak diperbaiki atau diadopsi otomatis.

## Perilaku baru

- Semua jalur rutin CLI, manual dan polling tetap menggunakan `M_PoSync`. Sakelar baru `po_sync_enabled` berlaku untuk semuanya, terpisah dari `po_auto_sync` yang hanya mengendalikan polling halaman.
- Default sinkronisasi nonaktif dan batas ID sumber kosong. Worker menolak sebelum membuat run/mengakses API jika belum dikonfigurasi. Tidak menentukan tanggal atau ID cutoff secara otomatis.
- `Po_sync_policy` menegakkan batas ID sumber positif, namespace, kontrak endpoint seluruh status, metadata pagination, DONE+ACC, validitas detail dan pajak, serta pembulatan desimal berdasarkan skala penyimpanan.
- Endpoint `/api/v1/purchase-orders` ditolak untuk sinkronisasi karena hanya menyajikan PO layak impor. Gunakan `get_data_pre_po_erp` atau alias `get_po`. Penggabungan query mengganti cursor/format lama agar tidak ada parameter ganda. URL tidak boleh memuat kredensial atau parameter selain metadata pagination.
- Header DONE tanpa ACC diperlakukan sebagai UNAPPROVED. Untuk PO baru status tersebut dilewati; untuk PO kelolaan yang approvalnya dicabut, status operasional dinonaktifkan atau menjadi konflik jika ada draft/LPB.
- Mapping supplier harus eksplisit antara namespace+ID sumber, kode sumber dan PK master ERP. ID supplier transaksi (`id_suplier`) dibedakan dari PK master (`id`). Supplier ambigu, kode berubah, mapping nonaktif/tidak ada, atau resolusi kode ERP tidak cocok akan ditahan.
- Master supplier/barang tidak ditulis oleh importer. Barang wajib memiliki tepat satu baris master untuk kode terkait. Tidak ada fallback pembuatan barang dari detail PO.
- Setiap PO yang berhasil dibuat tahap 1 terdaftar pada `tbpo_sync_managed_po` dalam transaksi yang sama. PO tanpa kepemilikan tidak boleh memakai ulang kode, ID sumber, detail, audit, adjustment, diskon, draft atau penerimaan legacy yang ditemukan.
- Pembaruan PO kelolaan tidak boleh mengambil ID detail milik PO lain. Perubahan kode PO atau tanda cakupan ditahan untuk pemeriksaan; tidak memindahkan relasi historis otomatis.
- BLOCKED dicatat pada log run. PO kelolaan yang gagal validasi juga mempunyai state BLOCKED; guard penerimaan menahannya. PO baru yang blocked tidak dibuatkan header operasional atau kepemilikan. Retry setelah perbaikan mapping/input dapat mengembalikannya menjadi APPLIED.
- Perubahan isi atau mapping pada PO dengan draft/LPB tetap menggunakan konflik/rekonsiliasi yang sudah tersedia. Rekonsiliasi manual dibatasi pada PO kelolaan dalam cakupan.
- Perbandingan DECIMAL dinormalisasi menurut skala kolom sebelum insert/update sehingga input lima desimal yang disimpan empat desimal tidak terus menghasilkan LOCAL_UPDATE. Input langsung pre-PO dipertahankan sebagai string sebelum normalisasi. Tipe DOUBLE existing tidak diubah.
- Query harga include pada penerimaan mempertahankan pajak nol; fallback 11 hanya untuk pajak NULL, bukan nol.
- Deteksi SOURCE_MISSING dan hitungan run hanya mencakup kepemilikan dengan namespace dan tanda cakupan yang sesuai. Run/checkpoint legacy tidak dilanjutkan atau ditutup. Signature cakupan mencegah resume/throttle dari run yang memakai batas berbeda.

## Berkas aplikasi

- `application/libraries/Po_sync_policy.php`: kebijakan dan exception blocked.
- `application/models/Api/M_PoSync.php`: integrasi kebijakan, mapping eksplisit, kepemilikan, penjagaan data legacy dan normalisasi penyimpanan.
- `application/config/po_integration.php`: konfigurasi nonaktif default dan batas cakupan.
- `application/controllers/api/C_Api.php`: hasil manual menyertakan hitungan blocked.
- `application/controllers/api/C_PoSync.php`: polling mengikuti sakelar backend.
- `application/controllers/logistik/C_Ics.php`: guard BLOCKED dan polling sesuai sakelar.
- `application/models/M_Logistik.php`: koreksi perlakuan pajak nol pada query penerimaan.
- `application/views/content/logistik/ics/po_sync_history.php`: filter BLOCKED dan log BLOCKED/ERROR pada run.

## Pengujian

`C:/xampp/php/php.exe scripts/test_po_sync_phase1.php` menjalankan importer dan database CI3 nyata dengan transport API fixture. Tidak melakukan request jaringan dan tidak memuat bootstrap aplikasi.

49 pemeriksaan lulus pada MariaDB lokal. Pengujian mencakup migrasi berulang tanpa perubahan baris existing, readiness unique/engine, cakupan wajib, endpoint seluruh status, pagination berubah, mapping, approval, master read-only, benturan legacy awal maupun saat pembaruan, retry idempoten, harga presisi tinggi, query penerimaan pajak nol, konflik LPB, pembatalan/pencabutan ACC, rollback setelah kegagalan insert proyeksi, kelanjutan PO lain, pemisahan run legacy dan dua koneksi worker berebut lock.

Schema fixture berada pada `scripts/fixtures/po_sync_phase1_schema.sql`, berisi struktur saja tanpa INSERT pengguna. Database tes bernama acak `karisma_po_phase1_test_*` dan hanya database fixture milik proses tersebut yang dibersihkan. Kredensial koneksi dibaca dari konfigurasi, tetapi nama database aplikasi tidak dipakai sebagai tujuan tes.

Bukti keluaran: `docs/development/evidence/po-sync-phase1-tests-20261229.txt`. Lint PHP dan git diff --check juga dijalankan. Tidak menjalankan verifier lama yang dapat menulis histori atau fixture di database aplikasi. Pengujian browser login asli dan koneksi API production belum dilakukan.

## Penerapan dan batas tahap

Struktur aditif sudah diterapkan pada database lokal `kiucoid_karismaerp_local`. Seluruh isi dan struktur 13 tabel existing dibandingkan dengan checksum sebelum/sesudah; identik. Tidak menjalankan importer terhadap database pengguna dan tidak mengisi mapping atau kepemilikan.

Konfigurasi database aplikasi masih `u676129830_kiuaccdev_bck`, yang tidak tersedia pada pemeriksaan sebelumnya. Tidak diubah dalam pekerjaan ini. Konfigurasi URL lokal masih dapat menimpa default menjadi endpoint terfilter; kebijakan baru akan menolaknya sampai operator menyelaraskan URL. Nilai key tidak diubah.

Aktivasi membutuhkan target runtime, endpoint, batas ID dan mapping yang benar; itu berbeda dari implementasi yang sudah selesai. Tahap ini tidak memasang scheduler baru, tidak mengubah task OS, tidak melakukan deployment production, serta tidak mengimplementasikan outbox/inbox, heartbeat atau pengurangan lock full scan. Lock global lama masih dipertahankan; penyempurnaannya termasuk tahap backend berikutnya.

Perhitungan adjustment lama masih menggunakan aritmetika numerik yang sudah tersedia; normalisasi skala bukan penggantian seluruh mesin perhitungan uang. Perlu uji bisnis lanjutan sebelum perubahan tipe uang atau algoritme total. Kebijakan batas ID berarti PO yang dibuat sebelum batas tetapi baru DONE sesudahnya tetap tidak masuk cakupan; jangan mengubah batas tanpa rencana transisi karena signature kepemilikan akan berbeda.

Database dan bukti penerapan: [catatan database](../database/po-sync-phase1-20261229.md). Penggunaan: [panduan operator](../penggunaan/po-sync-phase1-20261229.md).
