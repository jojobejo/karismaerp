# Struktur database worker PO tahap 2

Tanggal: 29 Desember 2026. Migrasi `db/migrations/20261229_po_sync_phase2.sql` hanya CREATE TABLE IF NOT EXISTS untuk **`tbpo_sync_job_state`**. Seluruh tabel baru KarismaERP tetap memakai prefix `tbpo_`.

## Kontrak tabel

PK `(source_system, job_name)` membatasi satu state job PO komersil per namespace. InnoDB diwajibkan. Indeks state/next_run_at dan state/lease_expires_at menunjang monitoring dan pemeriksaan jadwal.

| Kelompok kolom | Fungsi |
| --- | --- |
| configuration_signature | Menandai perubahan cakupan/URL sumber agar pause/backoff konfigurasi sebelumnya tidak dipakai tanpa pemeriksaan |
| state, worker_token, lease_expires_at | Kepemilikan dan keadaan batch; token tidak disajikan endpoint monitoring |
| heartbeat_at, last_started_at, last_finished_at | Kesehatan dan waktu eksekusi tick |
| last_completed_at, last_success_at | Bedakan scan lengkap dari hasil proses sukses |
| next_run_at, consecutive_failures | Jadwal bisnis dan backoff retry |
| last_run_id | Referensi audit run existing, bukan membuat audit kedua |
| last_error_code, last_error | Kategori kendala/pesan operasional umum |
| last_result | Hitungan/status ringkas; tidak menyimpan payload transaksi atau kredensial |
| updated_at | Waktu perubahan state job |

Waktu tabel baru memakai UTC. Tidak mengubah timestamp atau isi audit existing. Tidak ada foreign key baru yang mengharuskan perbaikan orphan, dan tidak ada ALTER, INSERT backfill, UPDATE, DELETE atau TRUNCATE pada tabel existing.

## Hasil penerapan lokal

Target eksplisit `localhost:3306/kiucoid_karismaerp_local`. Tabel baru berhasil dibuat dan **0 baris** setelah penerapan karena worker belum diaktifkan. Tidak mengisi heartbeat seolah proses bisnis sudah berjalan.

Isi dan SHOW CREATE TABLE 16 tabel existing dibandingkan sebelum/sesudah dengan hitungan dan SHA-256 berurutan PK: semuanya identik. Lingkup mencakup 13 tabel tahap 0 dan tiga tabel baru tahap 1. Bukti: [po-sync-phase2-local-20261229.json](evidence/po-sync-phase2-local-20261229.json).

Konfigurasi database aplikasi masih menunjuk `u676129830_kiuaccdev_bck`; tidak diubah. Penerapan ini hanya struktur baseline lokal, bukan deployment atau perubahan database production.

## Penerapan lingkungan lain

1. Pastikan database runtime yang benar dan worker nonaktif. Backup sesuai prosedur lingkungan tersebut.
2. Pastikan migrasi tahap 1 dan audit existing sudah sesuai. Tahap 2 tidak memperbaiki migrasi/struktur lama secara otomatis.
3. Terapkan SQL tahap 2 pada target eksplisit. Pengulangan tidak mengisi data atau menimpa tabel yang sudah ada; jika kontraknya salah, readiness menahan worker.
4. Periksa InnoDB, PK, kolom dan indeks. Atur konfigurasi, cakupan dan mapping baru sebelum mengaktifkan worker.
5. Row job baru hanya dibuat saat tick benar-benar memenuhi konfigurasi aktif. Monitoring merupakan SELECT dan tidak membuat heartbeat/state baru.

Kepemilikan job memakai advisory lock dan token/lease, sedangkan transaksi PO tetap memakai mekanisme tahap 1. Jangan mengedit worker_token atau menghapus row job untuk melewati proses yang masih aktif. Pemulihan normal menunggu lock dilepas dan lease berakhir.

Jika perlu menghentikan sistem, matikan sakelar worker terlebih dahulu. Pertahankan tabel state dan audit; tidak disediakan skrip penghapusan histori. Jangan mengaktifkan importer lama yang tidak memakai cakupan dan pengendali job.

[Dokumentasi aplikasi](../development/po-sync-phase2-20261229.md) · [Penggunaan](../penggunaan/po-sync-phase2-20261229.md).
