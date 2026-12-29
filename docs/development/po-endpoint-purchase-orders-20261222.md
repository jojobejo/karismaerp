# Integrasi PO melalui endpoint purchase-orders

> Pembaruan 24 Desember 2026: pemasangan ini beralih ke endpoint seluruh status dengan key production. Lihat [konfigurasi dan hasil terbaru](po-production-key-20261224.md). Catatan di bawah merekam pemasangan 22 Desember.

## Tujuan dan perubahan

Default integrasi `po_integration` kini mengambil PO komersil seluruh status dari `https://poerp.karismaerp.com/get_data_pre_po_erp?format=sync` memakai key klien yang diberikan administrator. Kontrak ini dipilih agar perubahan status, persetujuan, dan pembatalan ikut terbaca.

- `application/config/po_integration.php`: endpoint HTTPS menjadi nilai bawaan untuk web dan CLI.
- `application/config/po_sync_local.php`: menyimpan endpoint dan key pemasangan ini. File diabaikan Git; key tidak dicantumkan dalam dokumentasi.
- Environment `KIUPO_API_URL` dan `KIUPO_API_KEY` tetap memiliki prioritas atas konfigurasi file.
- Namespace `po_source_system=kiupobaru_dev` dipertahankan agar pemetaan ID sumber tidak berganti.
- `M_PoSync::fetchPage()` yang sudah tersedia mengirim key pada header `X-API-Key`, memvalidasi kontrak versi 2 dan namespace, serta menolak redirect.
- Checkpoint `M_PoSync::run()` kini menyimpan `source_url`. Checkpoint tanpa URL atau dengan URL berbeda tidak dilanjutkan; run lama ditutup FAILED dan pemindaian baru dimulai dari cursor 0. Ini mencegah pencampuran hasil pemindaian endpoint lama dan baru.
- Script pembuat paket hosting diarahkan ke endpoint yang sama agar pemasangan tidak kembali ke URL lama.
- `scripts/check_po_api.php` menyediakan verifikasi semua halaman tanpa koneksi atau perubahan database ERP dan tanpa menampilkan key/payload PO.

## Kontrak dan batasan bisnis

API memakai GET dengan `cursor`, `limit`, `upper_id`, dan `format=sync`. Respons memuat `status`, `version=2`, `source_system`, `data`, `next_cursor`, `upper_id`, serta `has_more`. Setiap dokumen menyediakan header, details, products dan discounts. Pemindaian meneruskan halaman kosong selama `has_more=true` dan memakai batas snapshot yang sama hingga selesai.

Endpoint ini menyajikan PO DONE yang memiliki ACC. Perubahan pembatalan atau pencabutan ACC dapat membuat PO tidak tampil lagi. Mekanisme ERP yang sudah ada menandainya SOURCE_MISSING setelah pemindaian lengkap berhasil, menahan penerimaan baru, dan mempertahankan data/audit lokal. Kondisi tersebut berarti PO tidak tersedia pada hasil API, bukan bukti penghapusan fisik. Payload status pembatalan yang sudah disaring sumber tidak dapat direkonstruksi oleh ERP. Pemeriksaan konflik, supplier dan rekonsiliasi tetap mengikuti modul yang sudah ada.

## Verifikasi pemasangan

Perintah dari direktori proyek:

```powershell
C:\xampp\php\php.exe scripts/check_po_api.php
```

Hasil pengujian API nyata pada pemasangan ini:

- Key valid: HTTP 200; versi 2 dan namespace `kiupobaru_dev` sesuai.
- Tanpa key dan dengan key tidak valid: HTTP 401.
- Pemindaian lengkap: 40 halaman, 3.860 PO DONE/ACC, 8.767 detail; identitas PO/detail tidak berulang pada cakupan pemeriksaan.
- Adapter asli `M_PoSync::fetchPage()` juga berhasil membaca 98 dokumen pada halaman uji.
- PHP lint lulus pada konfigurasi utama/lokal, model sinkronisasi dan pemeriksa API; `git diff --check` lulus.
- Pemeriksaan database baca-saja menemukan tabel header/detail dan audit tersedia. Ada satu run lama RUNNING; belum diubah oleh pemeriksaan ini. Validasi seluruh prasyarat kolom tetap dilakukan model saat sinkronisasi.

Pemeriksaan awal memvalidasi koneksi dan struktur sumber. Sinkronisasi database ERP kemudian dijalankan atas instruksi administrator; hasil dan pemeriksaan anti-duplikasi tercatat pada `docs/database/po-sync-execution-20261222.md`. UI browser belum diuji. Jumlah sumber dapat berubah setelah pengujian.

Script paket hosting yang sudah ada menyalin file konfigurasi lokal sehingga arsip hasilnya memuat kredensial. Distribusikan hanya kepada administrator pemasangan melalui saluran terbatas. Untuk pemasangan melalui Git, sediakan konfigurasi lokal atau environment secara terpisah.

Panduan pemakaian: `docs/penggunaan/po-endpoint-purchase-orders-20261222.md`. Catatan database: `docs/database/po-endpoint-purchase-orders-20261222.md`. Dokumen `po-api-key-20261222.md` menjelaskan implementasi sebelumnya di aplikasi sumber; pilihan endpoint ERP pada dokumen ini mengikuti pemasangan terbaru.
