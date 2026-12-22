# Penggunaan integrasi PO dari Kiupo online

## Konfigurasi administrator

Endpoint pemasangan: `https://kiupodev.karismaerp.com/api/v1/purchase-orders`. Key yang diberikan sudah dipasang pada `application/config/po_sync_local.php` dan tidak masuk Git. Tidak perlu memasukkan key melalui halaman pengguna.

Untuk server lain, isi konfigurasi lokal berikut dengan key yang sah, atau tetapkan environment `KIUPO_API_URL` dan `KIUPO_API_KEY` pada proses PHP/web/scheduler:

```php
<?php
defined('BASEPATH') or exit('Akses ditolak');
$config['po_source_url'] = 'https://kiupodev.karismaerp.com/api/v1/purchase-orders';
$config['po_api_key'] = '<KEY_DARI_ADMINISTRATOR>';
```

Environment memiliki prioritas di atas file lokal. Pastikan Apache dan CLI membaca konfigurasi yang sama. Aktifkan ekstensi cURL dan gunakan sertifikat HTTPS yang valid.

## Pemeriksaan dan sinkronisasi

1. Dari folder proyek, jalankan pemeriksaan baca-saja:

   ```powershell
   C:\xampp\php\php.exe scripts/check_po_api.php
   ```

   Pemeriksaan menelusuri semua halaman dan menampilkan jumlah PO/detail tanpa mengimpor ke ERP.

2. Untuk mengimpor atau memperbarui PO, buka **Data PO** (`ics/icspo`), kemudian **Riwayat sinkronisasi PO dan konflik** dan pilih **Sinkronkan sekarang** dengan akun yang memiliki izin edit. Alternatif CLI:

   ```powershell
   C:\xampp\php\php.exe index.php po-sync/run
   ```

3. Periksa hasil eksekusi SUCCESS/PARTIAL/FAILED dan record CONFLICT, NEEDS_MAPPING atau SOURCE_MISSING. Pemakaian riwayat dan rekonsiliasi dijelaskan pada `docs/penggunaan/po-sync-done-20261219.md`.

Pengaturan sinkronisasi otomatis yang sudah ada tetap berlaku. Pemasangan key tidak membuat scheduler baru. PO harus DONE dan sudah ACC agar tersedia di endpoint ini. SOURCE_MISSING juga dapat berarti PO tidak lagi memenuhi syarat ekspor; periksa status/ACC di Kiupo sebelum melanjutkan penerimaan.

HTTP 401/403: periksa key, status aktif klien di sumber, dan environment yang mungkin mengganti key lokal. HTTP 0: periksa jaringan, ekstensi cURL dan sertifikat. Jangan memasukkan key pada URL atau membagikan file konfigurasi/arsip pemasangan secara publik.

## Hasil pelaksanaan 22 Desember 2026

Sinkronisasi run 238 dan pengulangan run 239 telah selesai SUCCESS. Tersedia 3.860 PO beserta 8.767 detail dan 8.767 pre-PO. Pemeriksaan API/database dan pengulangan sinkronisasi tidak menemukan duplikasi atau perubahan data identik. Rincian hasil, backup dan daftar lima PO yang supplier-nya perlu diverifikasi tersedia pada `docs/database/po-sync-execution-20261222.md`.
