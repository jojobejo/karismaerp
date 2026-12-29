# Pengembangan paket production PO, 29 Desember 2026

Worker event kini mengambil satu lease setiap claim dan dapat menghabiskan beberapa event sampai `po_event_max_per_run`/budget tercapai. Interval polling kosong event default 60 detik, terpisah dari scan 300 detik. `KIUPO_SOURCE_SYSTEM` tersedia sebagai override namespace bersama kedua aplikasi; default existing dipertahankan.

Preflight CLI tersedia melalui `scripts/po_sync_worker.php preflight [remote]`, termasuk saat worker nonaktif. Library `Po_sync_readiness` memeriksa konfigurasi, importer/inbox/job, mapping/resolusi supplier, master dan scope existing; opsi remote melakukan GET status autentikasi source tanpa claim. Perintah resume CLI melewati PAUSED secara eksplisit dan dapat memproses event setelah konfigurasi diperbaiki.

ACK tertunda tidak diklasifikasikan sebagai tick sukses. Monitoring health menyertakan state inbox dan menampilkan DEGRADED selama BLOCKED atau APPLIED_PENDING_ACK belum selesai meskipun tick terbaru kosong. Wrapper builder PowerShell lama tidak lagi menyalin konfigurasi lokal berisi credential; ia memanggil builder dua aplikasi di checkout Digital PO terbaru.

Pengujian fixture fase 1/2/4 dan HTTP lintas aplikasi dilakukan lokal. Tidak mengaktifkan production, memasang cron atau menulis data PO pengguna. Runbook dan manifest ada pada paket yang dibangun dari `kiupobaru/scripts/build_po_production_bundle.py`.
