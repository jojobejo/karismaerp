# Menggunakan integrasi PO production

KarismaERP pada pemasangan lokal ini sudah diarahkan ke API production Kiupobaru dengan key klien yang diberikan administrator. Key tidak perlu dibuat ulang di lokal.

Dari direktori KarismaERP, periksa koneksi tanpa mengubah database:

```sh
/Applications/XAMPP/xamppfiles/bin/php scripts/check_po_api.php
```

Jalankan impor/pembaruan ke database ERP aktif:

```sh
/Applications/XAMPP/xamppfiles/bin/php index.php po-sync/run
```

Data PO dan PO Sync tetap memakai pengaturan auto-sync yang ada. Pemeriksaan otomatis saat halaman terbuka mengikuti interval lima menit. Operasi tanpa halaman terbuka memerlukan scheduler pemasangan; sesi ini tidak memasangnya.

Periksa riwayat PO Sync setelah proses. PO dengan konflik draft/LPB tetap memerlukan rekonsiliasi berizin. Supplier yang ambigu memerlukan perbaikan identitas sumber dan sinkronisasi ulang. Hindari memaksa pembaruan PO yang sudah diterima.

Untuk pemasangan lain, administrator memasang key lewat environment `KIUPO_API_KEY` atau file rahasia `application/config/po_sync_local.php`. Endpoint `KIUPO_API_URL` yang sesuai adalah `https://kiupodev.karismaerp.com/get_data_pre_po_erp`; konektor otomatis menambahkan `format=sync`. Jangan menaruh key dalam URL atau Git.

Hasil pengujian pemasangan ini tersedia pada `docs/development/po-production-key-20261224.md` dan `docs/database/po-production-key-20261224.md`.
