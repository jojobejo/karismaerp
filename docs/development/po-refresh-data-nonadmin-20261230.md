# Refresh sinkronisasi PO untuk pengguna selain admin

Akun dengan username selain `admin` pada halaman Data PO sekarang melihat tombol **Refresh data**. Panel PO pending, tautan riwayat/log PO, petunjuk cron, dan status teknis sinkronisasi tidak ditampilkan. Akun `admin` tetap memiliki tampilan pemeriksaan lengkap. Tampilan Data LPB terpisah tidak mendapat tombol sinkronisasi PO baru.

Tombol memanggil POST `api/C_PoSync/refresh_data` dengan sesi dan CSRF. Endpoint memerlukan izin **view Data PO**, menjalankan importer existing dengan actor username sesi, dan mengembalikan respons ringkas tanpa rincian teknis. Izin edit mapping/resolusi tetap menggunakan endpoint admin yang sudah ada. Importer tetap menerapkan lock, pagar cakupan, validasi supplier, dan perlindungan dokumen penerimaan.

Klien melanjutkan checkpoint secara berurutan, memperbarui token CSRF, menonaktifkan tombol saat proses berjalan, dan memuat ulang halaman setelah sukses. Kegagalan, konflik, sumber hilang, atau pending yang belum selesai menampilkan **Sinkronisasi PO belum berhasil. Silakan hubungi admin.** Pesan exception server hanya dicatat dalam log internal. Pada pemuatan halaman, pending yang masih ada juga menampilkan catatan umum tersebut.

## Bukti pengujian

- `tests/po_sync_refresh_data.php` lulus: pembatasan izin Data PO dan POST, pemanggilan importer manual dengan actor sesi, checkpoint, konflik, pending, CSRF, serta penyamaran exception.
- Lint tiga file PHP dan pemeriksaan sintaks JavaScript lulus; `git diff --check` lulus.
- Uji Chrome terhadap render view sebenarnya membuktikan panel/log teknis tidak ada untuk admlpb, panel admin tetap ada, tidak ada request sinkronisasi sebelum klik, POST bertahap memakai token CSRF terbaru, sukses memuat ulang halaman, dan kegagalan server/jaringan menampilkan catatan hubungi admin.
- Fixture browser sementara: `/tmp/erp-supplier-select2/refresh-render.php` dan `refresh-check.js`.

## Riwayat persiapan rilis

**Belum terpasang di production.** Paket `deployment/po-refresh-data-20261230/po-refresh-data_20261230_01.zip` sudah berhasil diunggah ke direktori privat server `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/`. Terminal Hostinger tetap kosong setelah reload dan koneksi ulang, sedangkan file manager layar penuh juga kosong. Tidak ada perintah pemasangan dijalankan dan belum ada backup server untuk rilis ini.

Installer dalam paket memeriksa hash baseline dua file existing, mencadangkan file lama, lint PHP, memasang dua file baru, dan memeriksa hash akhir. Manifest menyimpan seluruh hash untuk pemeriksaan dan rollback. Lanjutkan setelah terminal pulih dengan mengekstrak paket ke direktori privat baru `po-refresh-data-staging`, lalu menjalankan `php po-refresh-data-staging/deploy.php` dari direktori rilis. Jika baseline berbeda, hentikan dan tinjau perubahan server sebelum memasang ulang.

Verifikasi lanjutan yang diperlukan: status DEPLOYED.json, hash file production, tampilan Data PO dengan akun nonadmin yang memiliki izin, klik Refresh data, dan catatan hubungi admin saat ada blocker.

## Kelanjutan akses Hostinger

Paket sudah diekstrak melalui File Manager ke direktori privat `po-refresh-data_20261230_01/` di dalam direktori rilis. Job sementara dibuat dengan perintah `/usr/bin/php /home/u676129830/domains/karismaerp.com/po-sync-release-20261230/po-refresh-data_20261230_01/deploy.php`, jadwal `* 0 * 1 1`. Tiga job worker existing tidak diubah. Status job rilis terakhir yang terlihat: **Belum dijalankan**. Tombol Lari sekarang belum berhasil dioperasikan oleh kontrol browser; dialog output menunjukkan belum ada output. Setelah installer dijalankan, baca output untuk kemungkinan baseline berbeda, verifikasi DEPLOYED.json dan UI, lalu hapus hanya job rilis sementara. Jangan menghapus worker existing.

## Hasil akhir deploy production

**Sudah terpasang dan diverifikasi**, 30 Desember 2026 pukul 07:23:27 UTC, target `kiuaccdev.karismaerp.com`. Terminal Hostinger pulih; installer dijalankan langsung melalui CLI pada direktori privat `po-refresh-data_20261230_01/`. `DEPLOYED.json` berstatus true, backup file lama tersedia, dan pemeriksaan ulang hash keempat file production semuanya PASS. Tidak ada migrasi/perubahan database oleh installer.

Backup aktual: `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/po-refresh-data_20261230_01/backup/`. Manifest dan `DEPLOYED.json` berada pada direktori induknya. Untuk rollback pulihkan dua file existing dari backup sesuai hash before; dua file baru dapat dipindahkan keluar dari webroot setelah pemulihan view/controller.

Verifikasi browser memakai sesi nonadmin yang tersedia (actor audit `yunika`) pada `/ics/icspo`: tombol Refresh data tampil; panel PO menunggu perbaikan, riwayat sinkronisasi, pesan cron, dan Log PO tidak tampil. Klik Refresh data menghasilkan run 69 (2026-12-30 14:24:11–14:24:12 waktu server) berstatus SUCCESS. Catatan hubungi admin tetap ditampilkan karena pending PO yang belum diselesaikan; keberhasilan pemindaian tidak dianggap menyelesaikan blocker bisnis. Pengujian ini tidak melakukan perbaikan mapping/resolusi.

Job installer sementara `* 0 * 1 1 .../po-refresh-data_20261230_01/deploy.php` sudah dihapus lewat hPanel, dikonfirmasi notifikasi Cron Job berhasil dihapus dan tabel hanya memuat tiga worker rutin existing. Tidak ada jadwal rilis tambahan yang ditinggalkan.
