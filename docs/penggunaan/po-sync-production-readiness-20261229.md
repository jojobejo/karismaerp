# Penggunaan kesiapan production PO

Worker tetap nonaktif bawaan dan mode default scan dipertahankan untuk kompatibilitas. Paket baru menyediakan contoh konfigurasi events yang masih nonaktif. Jangan memakai paket upload 19 Desember atau menyalin konfigurasi lokal developer ke hosting.

```sh
CI_ENV=production php scripts/po_sync_worker.php preflight
CI_ENV=production php scripts/po_sync_worker.php preflight remote
```

Preflight tidak mengimpor PO. Opsi remote hanya GET status source; metadata autentikasi source dapat diperbarui. Pastikan JSON status=true/errors=[] dan selesaikan warning yang relevan sebelum pilot. Status DISABLED dari worker bukan bukti preflight siap.

Setelah pilot dan aktivasi yang sah, cron menjalankan worker per menit. Gunakan status untuk monitoring. Bila PAUSED sudah diperbaiki, jalankan preflight remote lalu `php scripts/po_sync_worker.php resume`; perintah resume benar-benar dapat mengimpor event. Untuk delivery BLOCKED, perbaiki sebab kemudian gunakan retry di API antrean sumber.

Penghentian sementara dilakukan pada worker ERP. Pertahankan capture/outbox sumber untuk PO yang sudah terkelola. Pedoman lengkap beserta konfigurasi, SQL terpisah, template mapping/consumer, cron, proteksi file dan rollback ada pada README paket deployment dua aplikasi. Paket ini belum di-deploy.
