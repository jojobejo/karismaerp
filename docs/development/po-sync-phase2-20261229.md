# Sinkronisasi PO backend tahap 2

Tanggal: 29 Desember 2026. Tahap 2 menambahkan pengendali job, scheduler runner, retry, heartbeat dan monitoring pada importer tahap 1. Tidak memperbaiki, memulihkan, membersihkan atau mengadopsi data PO lama.

## Hasil dan batas pemasangan

- Implementasi dan pengujian fixture selesai. Migrasi aditif `tbpo_sync_job_state` sudah diterapkan hanya pada `kiucoid_karismaerp_local`; tabel masih kosong karena sinkronisasi nonaktif.
- Checksum isi dan struktur 16 tabel existing identik sebelum/sesudah migrasi. Bukti di dokumentasi database.
- Runner PHP/PowerShell berhasil dijalankan langsung dan melalui task Windows existing, menghasilkan exit 0 dan status DISABLED tanpa membuka database.
- Pendaftaran ulang task satu menit dengan logon S4U ditolak Windows: `Register-ScheduledTask`, HRESULT `0x80070005`, Access is denied. Tidak meningkatkan privilege atau mengganti ke mode lain secara diam-diam. Task existing tetap interval lima menit dan logon Interactive. Administrator masih perlu menjalankan registrar untuk memenuhi jadwal satu menit/tanpa login.
- Database runtime masih dikonfigurasi ke `u676129830_kiuaccdev_bck`; tidak dialihkan. Batas ID sumber dan mapping belum diisi, endpoint efektif masih perlu penyelarasan sebagaimana tahap 1. Sinkronisasi bisnis belum diaktifkan; tidak ada request API PO production atau deployment hosting.

## Alur backend

1. Scheduler memanggil `scripts/po_sync_worker.php` setiap menit yang ditargetkan. Jadwal satu menit adalah frekuensi tick, bukan kewajiban scan penuh setiap menit.
2. Preflight membaca sakelar/cakupan/endpoint sebelum bootstrap CI3. Jika nonaktif, keluar 0 tanpa membuka database atau membuat heartbeat palsu. Konfigurasi aktif yang tidak valid/target DB tidak tersedia menghasilkan exit 78 dengan pesan umum, tanpa key/password.
3. `C_PoSync::run()` memanggil `M_PoSyncJob::tick()`. Pengendali job memeriksa due time, status pause dan lease, lalu mengambil advisory lock khusus job.
4. Worker memperbarui state job menjadi RUNNING dan memanggil importer tahap 1 dengan anggaran batch default 20 detik, yang diperiksa antarhalaman. Advisory lock importer/penerimaan tahap 1 tetap dipertahankan.
5. Callback importer mencatat heartbeat sebelum request API, setelah halaman diterima, setelah transaksi dokumen selesai, setelah checkpoint, dan saat pemeriksaan sumber hilang. Callback dilakukan di luar transaksi dokumen.
6. Jika scan belum selesai, state PENDING dan checkpoint importer disimpan untuk tick berikutnya. Run/cursor yang sama dilanjutkan. Crash setelah commit tetapi sebelum checkpoint dapat mengulang halaman; idempotensi tahap 1 tetap mencegah duplikasi.
7. Job menyimpan hasil, jadwal dan status akhir, kemudian melepas lease dan lock. Gangguan sementara dijadwalkan ulang otomatis. SOURCE_MISSING tidak dihitung dari batch yang belum lengkap atau scan dengan kegagalan/blocked.

`M_Api::sync_configured_pre_po()` kini memakai pengendali job yang sama untuk tindakan manual. Permintaan manual eksplisit dapat melewati due time atau pause setelah operator memperbaiki kendala, tetapi tidak melewati sakelar, cakupan, lease aktif, atau lock. Alias `sync_po_pre_do` kini memerlukan POST dan izin edit Data PO. Polling halaman hanya membaca status dan tidak menjalankan importer.

## Retry dan pemantauan

| Kondisi | Tindakan |
| --- | --- |
| Scan berhasil | IDLE, jadwal berikutnya default 300 detik setelah batch/scan lengkap |
| Halaman masih tersisa | PENDING, layak dilanjutkan setelah 5 detik; eksekusi aktual mengikuti tick scheduler |
| Lock penerimaan/scan sibuk | WAITING, dicoba lagi setelah 60 detik; tidak menaikkan kegagalan koneksi |
| Timeout/network, HTTP 408/425/429/5xx | RETRY 60, 120, 240, 480, maksimum 900 detik |
| Gangguan berulang >=5 | DEGRADED, tetap retry dengan jeda maksimum; tidak berhenti permanen karena outage panjang |
| HTTP autentikasi/4xx nontransien atau kontrak HTTP 200 tidak valid | PAUSED, menunggu perbaikan dan percobaan manual atau perubahan konfigurasi sumber |
| Mapping/validasi blocked, konflik atau sumber hilang | DEGRADED dan interval bisnis normal; tidak dibanjiri retry pendek |
| Proses mati dan lease habis | STALLED terdeteksi melalui health; tick berikutnya dapat mengambil lease dan melanjutkan scan |
| Jadwal terlewat >180 detik dari due/heartbeat | STALE: periksa scheduler, dibedakan dari worker RUNNING |

Waktu job memakai UTC. Waktu run historis mengikuti perilaku aplikasi sebelumnya dan tidak ditulis ulang. Heartbeat bukan bukti seluruh PO berhasil diterapkan: last_completed_at, last_success_at, status bisnis dan error code dibedakan. Ringkasan job menyimpan hitungan operasional, tanpa payload PO atau pesan body server sumber.

## Berkas utama

- `application/models/Api/M_PoSyncJob.php`: due time, lock/lease, heartbeat, retry dan health.
- `application/models/Api/M_PoSync.php`: callback heartbeat dan klasifikasi gangguan transport.
- `application/libraries/Po_sync_policy.php`: exception transport dengan sifat retryable.
- `application/controllers/api/C_PoSync.php`: CLI tick/status, polling baca-saja, dan health untuk UI.
- `application/models/Api/M_Api.php`: jalur manual berbagi pengendali job.
- `application/controllers/logistik/C_Ics.php`: alias manual POST/izin dan pesan saat tick dilewati.
- `application/config/routes.php`: status CLI dan route ICS sebelum wildcard.
- `application/views/content/logistik/ics/po_worker_monitor.php`, `assets/js/po-worker-monitor.js`: panel heartbeat/status dengan refresh GET 30 detik, tanpa penulisan dari browser.
- `scripts/po_sync_worker.php`, `run_po_sync.ps1`, `register_po_sync_task.ps1`, `run_po_sync.sh`: runner dan penjadwalan.

## Pengujian

- Regresi tahap 1: 49 pemeriksaan fixture.
- Tahap 2: 41 pemeriksaan pada database acak `karisma_po_phase2_test_*`. Mencakup migrasi berulang, legacy tetap utuh, worker nonaktif/cakupan kosong, due time, backoff/cap, auth pause, retry manual, dua koneksi, heartbeat, lease aktif/kadaluarsa, STALE/STALLED, engine, ringkasan tanpa payload, dan importer nyata dua halaman yang resume pada run/cursor sama.
- Monitoring JavaScript: 13 pemeriksaan VM tanpa request jaringan, termasuk GET/no-store, teks sumber diperlakukan sebagai teks, sesi habis, retry tampilan dan tab tersembunyi.
- Parser PowerShell, lint PHP, serta git diff --check diperiksa. Runner existing benar-benar dijalankan oleh Task Scheduler dengan exit 0 saat nonaktif.
- Tidak menjalankan verifier legacy yang menulis fixture di database pengguna. Tidak mengklaim pengujian browser login atau pemrosesan production aktif.

Bukti di `docs/development/evidence/po-sync-phase2-tests-20261229.txt`, `po-worker-monitor-tests-20261229.txt`, dan `po-sync-phase2-scheduler-20261229.json`. XML task sebelum upaya pendaftaran disimpan di folder bukti yang sama.

## Batas yang tetap berlaku

Anggaran 20 detik bersifat antarhalaman; satu request API atau halaman dapat melebihi angka tersebut. Runner Windows mempunyai watchdog 110 detik untuk pohon proses yang dibuatnya; konfigurasi task menargetkan limit dua menit. Linux perlu batas proses dari supervisor/cron sesuai lingkungan jika menginginkan hard timeout.

Lock global penerimaan masih dipegang selama batch importer, sehingga optimasi pemisahan fetch/write tetap pekerjaan berikutnya. Tidak menambahkan outbox/inbox atau retry per event pada tahap 2. Error per dokumen menggunakan scan berikutnya sesuai kelas kegagalan; run FAILED dapat mulai ulang dari cursor 0, sedangkan run RUNNING dengan checkpoint valid dilanjutkan. Data tetap dilindungi identitas/kepemilikan tahap 1.

Pemasangan scheduler produksi belum dilakukan. Keberhasilan runner DISABLED membuktikan pipeline penjadwalan, bukan keberhasilan sinkronisasi PO aktif. Aktivasi memerlukan target runtime, endpoint seluruh status, batas ID dan mapping baru yang benar.

[Database tahap 2](../database/po-sync-phase2-20261229.md) · [Panduan operator](../penggunaan/po-sync-phase2-20261229.md).
