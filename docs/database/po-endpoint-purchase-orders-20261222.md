# Database integrasi endpoint purchase-orders

Perubahan ini tidak memerlukan migrasi SQL atau perubahan struktur tabel. Key tidak disimpan pada tabel ERP; kredensial berada pada environment atau file konfigurasi lokal yang diabaikan Git.

Sinkronisasi menggunakan tabel yang sudah tersedia: `tbpo_po`, `tbpo_detail_po`, `tb_pre_po`, tabel pembanding/diskon serta `tbpo_sync_runs`, `tbpo_sync_records`, dan `tbpo_sync_changes`. Prasyarat skema mengikuti `po-sync-done-20261219.md` dan `po-sync-prefix-tbpo-20261219.md` di folder ini.

Kolom JSON `tbpo_sync_runs.summary` memperoleh properti `source_url` pada checkpoint berikutnya. Tidak diperlukan kolom baru. Checkpoint lama tanpa properti tersebut dimulai ulang saat sinkronisasi berikutnya; run sebelumnya ditutup FAILED dengan alasan checkpoint tidak sesuai/sumber berubah.

Namespace `kiupobaru_dev` dan pemetaan ID sumber dipertahankan. Jangan mengganti namespace untuk mengatasi benturan data tanpa rekonsiliasi. PO yang tidak muncul lagi pada endpoint terfilter akan ditandai SOURCE_MISSING setelah scan penuh berhasil; data PO, penerimaan dan audit tidak dihapus otomatis.

Verifikasi koneksi awal hanya membaca database. Setelah administrator meminta pelaksanaan, sinkronisasi dijalankan menggunakan `M_PoSync::checkReadiness()` sebelum pemrosesan. Hasil pelaksanaan dan pemeriksaan database tercatat pada `docs/database/po-sync-execution-20261222.md`. Tidak ada migrasi struktur database pada perubahan ini. File master acuan bernama `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak ditemukan pada checkout ini; tidak ada skema baru yang diturunkan dari berkas pengganti.
