# Pengoperasian sinkronisasi backend PO tahap 2

Implementasi tersedia dan struktur lokal sudah dibuat. Sinkronisasi bisnis tetap nonaktif sampai target runtime, endpoint seluruh status, batas ID sumber dan mapping tahap 1 benar. Data lama tetap dipertahankan.

## Windows

Runner:

```powershell
powershell.exe -NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy Bypass -File C:\xampp\htdocs\karismaerp\scripts\run_po_sync.ps1
```

Untuk memasang jadwal satu menit tanpa login interaktif, administrator menjalankan registrar berikut dari PowerShell yang mempunyai hak mengelola task:

```powershell
powershell.exe -NoProfile -NonInteractive -ExecutionPolicy Bypass -File C:\xampp\htdocs\karismaerp\scripts\register_po_sync_task.ps1
```

Registrar menggunakan akun Windows pemanggil, logon S4U, MultipleInstances IgnoreNew, StartWhenAvailable dan batas dua menit. Script tidak meminta/menyimpan password dan runner tidak membuka jendela. Jika akun layanan lain dipakai, pastikan izin file/PHP/database sesuai kebijakan administrator.

**Kondisi pemasangan lokal saat ini:** permintaan registrar ditolak Access is denied (`0x80070005`). Task `KarismaERP-PO-Sync` existing masih lima menit dengan logon Interactive. Task tersebut berhasil menjalankan runner baru dengan exit 0/DISABLED, tetapi belum memenuhi sasaran tanpa login. Tidak ada perubahan task yang diklaim berhasil selain runner yang sudah diperbarui di filesystem.

Log ringkas per hari berada di `%LOCALAPPDATA%\KarismaERP\po-sync\po-sync-YYYY-MM-DD.jsonl`, di luar webroot. Setiap entri berisi waktu UTC, exit code dan ringkasan JSON, bukan payload PO atau key. Runner mempunyai watchdog 110 detik dan hanya menghentikan pohon proses yang dibuatnya sendiri bila timeout. Retensi log belum menghapus file otomatis.

## Linux / hosting

Sediakan PHP CLI dan cron dari fasilitas server. Contoh template yang perlu disesuaikan dengan path pemasangan dan direktori log yang dapat ditulis:

```cron
* * * * * /usr/bin/php /home/USER/karismaerp/scripts/po_sync_worker.php >> /home/USER/logs/po-sync.log 2>&1
```

Alternatif runner `scripts/run_po_sync.sh` memakai `PHP_BINARY` bila disetel. Tick dapat dipanggil setiap menit; job menentukan interval scan lima menit atau backoff. Tidak perlu browser atau sesi web. Cron hosting belum dipasang atau diuji pada sesi development lokal ini. Hard timeout Linux mengikuti fasilitas supervisor/hosting.

## Konfigurasi

Pengaman tahap 1 tetap berlaku: `KIUPO_PO_SYNC_ENABLED=1`, `KIUPO_PO_MIN_SOURCE_ID` positif, `KIUPO_API_URL` endpoint seluruh status, namespace dan mapping valid. Nilai key tetap berada pada environment/file lokal yang diabaikan Git.

Opsi berikut dapat diatur melalui `application/config/po_sync_local.php`:

| Konfigurasi | Default | Arti |
| --- | ---: | --- |
| po_sync_interval | 300 | Interval setelah scan lengkap |
| po_worker_batch_seconds | 20 | Anggaran antarhalaman |
| po_worker_lease_seconds | 120 | Lease minimum; otomatis diperpanjang agar melampaui timeout API + budget + margin |
| po_worker_continue_seconds | 5 | Waktu layak melanjutkan checkpoint, aktual menunggu tick |
| po_retry_base_seconds | 60 | Jeda retry pertama / lock sibuk |
| po_retry_max_seconds | 900 | Batas backoff sementara |
| po_retry_degraded_after | 5 | Ambang penanda gangguan berulang |
| po_monitor_stale_seconds | 180 | Toleransi scheduler terlambat setelah due |

Jangan mengaktifkan proses dengan batas ID 1 sekadar melewati validasi setelah reset. Konfigurasi database runtime lokal masih perlu diperbaiki secara terencana; pekerjaan ini tidak mengalihkannya.

## Monitoring dan penanganan

Buka `ics/po-sync-history`. Panel backend membaca heartbeat, scan lengkap terakhir, proses sukses terakhir, jadwal berikutnya, kegagalan berturut-turut dan kategori kendala. Refresh setiap 30 detik hanya GET; membuka halaman tidak memicu sinkronisasi.

- IDLE: menunggu jadwal. PENDING: ada checkpoint yang akan dilanjutkan. RUNNING: worker memegang lease.
- RETRY: gangguan sementara menunggu backoff. DEGRADED: gangguan berulang atau PO membutuhkan pemeriksaan bisnis; lihat log run.
- PAUSED: periksa kredensial, endpoint/kontrak atau migrasi. Setelah diperbaiki, pengguna berizin edit dapat memilih **Sinkronkan sekarang**. Percobaan ini tetap tidak melewati sakelar/cakupan/lease aktif.
- STALLED: proses tidak memperbarui heartbeat dan lease habis. Tick berikutnya dapat memulihkannya setelah lock proses lama terlepas.
- STALE: due time sudah terlewat melewati toleransi. Periksa task/cron dan log runner; jangan menganggapnya masalah mapping.
- DISABLED: sakelar nonaktif. Runner keluar tanpa membuka database; tidak ada heartbeat bisnis baru.

Endpoint `GET ics/po-sync-status` memerlukan izin view Data PO. CLI status: `php scripts/po_sync_worker.php status` atau, pada bootstrap yang sudah terkonfigurasi, `php index.php po-sync/status`. Endpoint status tidak menjalankan job atau memulihkan data.

Exit 0 dapat berarti sukses, nonaktif, belum due atau proses lain masih berjalan; selalu baca job_state. Exit 1 menunjukkan hasil proses tidak berhasil/needs review. Exit 78 menunjukkan preflight gagal. Timeout runner Windows dicatat 124. LastTaskResult saja tidak membuktikan seluruh PO berhasil diterapkan.

Untuk menghentikan sinkronisasi gunakan `KIUPO_PO_SYNC_ENABLED=0`. Menutup browser atau mematikan polling halaman tidak menghentikan CLI. Jangan membersihkan data lama atau mengubah namespace untuk mengatasi kendala job; pengaman cakupan tahap 1 tetap wajib.
