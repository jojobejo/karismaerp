# Verifikasi Kiupobaru → KarismaERP — 22 Desember 2026

## Hasil lokal

Seluruh 3.860 PO komersil DONE dengan identitas ACC direktur dari database sumber `kiupobaru_dev`, beserta 8.767 detail, sudah dicocokkan dengan salinan ERP `kiucoid_karismaerp_local`. Sebanyak 297 detail dengan tanggal kosong tetap tersimpan. Tidak ada identitas sumber header/detail/pre PO ganda. Tujuh PO lokal ERP dipertahankan; jumlah tampilan ERP boleh melebihi jumlah sumber karena memuat PO lokal juga.

Lima PO memiliki kode supplier ambigu di sumber: `MKPO300424BERKA010002`, `NKPO051124BERKA010009`, `NKPO060225SUBUR010002`, `NKPO170525BERKA010008`, dan `NKPO041125CHAMP010001`. Header/detail sudah masuk, tetapi supplier menggunakan penanda perlu verifikasi. Pilih identitas supplier yang benar pada sumber, lalu sinkronkan kembali. Sistem tidak memilih secara acak dari kode supplier ganda. Lihat filter **Supplier perlu verifikasi** pada PO Sync.

## Perbaikan database dan pemetaan lama

Database ERP belum memiliki tabel audit serta kolom sumber. Lima tabel impor kehilangan primary key/AUTO_INCREMENT dan mempunyai ID nol berulang. Backup asli sebelum perbaikan: `backups/po_sync_zero_ids_20261222/before.sql`. Skrip `repair_po_zero_ids.php` khusus lokal memberi ID pada baris nol; ID positif dan data bisnis dipertahankan. Backup berikutnya sebelum DDL audit: `backups/po_sync_20261222_041945/before.sql`.

Migrator audit diperbaiki untuk PHP 7.3 (proc_open dengan argumen shell yang di-escape). Backup mencakup tabel yang diubah; routines tidak diekspor karena skema internal mysql.proc mesin lokal belum kompatibel. Migrasi tidak mengubah routines. Kode master barang/supplier historis yang ganda dipertahankan dengan indeks nonunik; kode PO dan identitas sumber tetap unik. Untuk kode barang lama yang sama, importer memakai ID terkecil secara konsisten.

Perintah satu kali `php index.php po-sync/adopt-legacy` memetakan 3.724 PO lama dengan identitas nomor/kode/supplier yang cocok dan tanpa draft/LPB. Snapshot lama dicatat sebagai ADOPT_LEGACY. Detail yang cocok dipetakan ke ID sumber; detail lama yang berubah diarsipkan ketika importer menerapkan versi sumber. PO dengan penerimaan atau identitas berbeda tidak diadopsi. Pemetaan ini dibatasi database lokal. Angka inserted pada sinkron pertama mengukur dokumen yang baru dicatat oleh sinkronisasi, termasuk PO yang sudah diadopsi; bukan jumlah header database yang seluruhnya baru dibuat.

## Bukti pengujian

- `php index.php po-sync/verify`: 29 pemeriksaan lulus, termasuk cakupan seluruh sumber, nilai qty/harga/konversi, tanpa duplikasi, update/hapus/rename/batal, konflik draft/LPB, rekonsiliasi, XSS snapshot, dan advisory lock. Fixture ERP di-rollback.
- `php index.php po-sync/verify-hosting`: 12 pemeriksaan lulus untuk prioritas route, readiness, checkpoint, resume, penundaan SOURCE_MISSING, akumulasi statistik, dan interval. Nama perintah mengacu ke kesiapan hosting; eksekusi sesi ini tetap pada lokal.
- `php index.php po-sync/verify-live`: uji otomatis nyata lewat API Kiupo dengan key klien. PO sementara ON PROGRESS ditolak; DONE tanpa ACC ditolak; DONE + ACC dengan seluruh detail diterima; perubahan qty/harga/header diperbarui dengan ID tetap; pengulangan identik tidak menambah audit perubahan. Lima pemindaian memakai mode automatic dengan interval nol hanya pada konfigurasi runtime pengujian. PO sumber dan seluruh salinan fixture ERP dibersihkan dalam finally; sisa fixture nol.
- `node scripts/test_po_auto_sync.js`: batch berlanjut, reload pembaruan, pencegahan loop reload, antrean token CSRF, dan sesi habis lulus.
- PHP lint dan git diff --check lulus. Pengujian render memeriksa snapshot berbahaya tetap di-escape. Chrome terkunci oleh Browser Lock sehingga pemeriksaan visual langsung belum dilakukan.

## Tampilan dan perilaku otomatis

PO Sync sekarang memakai body/wrapper, topbar dan sidebar ERP; sebelumnya kerangka tersebut tidak ada. Tersedia kartu jumlah PO tersinkron/konflik/verifikasi supplier/sumber hilang, daftar default per PO, badge status, filter, ringkasan eksekusi dengan hitungan, serta snapshot yang dibatasi tinggi dan dapat dibuka. Log detail tetap dapat diakses per record. Pagination record terpilih mempertahankan header ketika berpindah halaman log.

Token CSRF hasil endpoint manual/rekonsiliasi dikembalikan ke klien. Polling otomatis dan tombol manual memakai satu antrean agar rotasi CSRF tidak bertabrakan. Polling melanjutkan batch tiap satu detik, memeriksa tiap 60 detik, dan memulai scan baru mengikuti interval lima menit. Setelah scan lengkap dengan perubahan, halaman dimuat ulang otomatis.

Konfigurasi lokal `po_auto_sync=true` telah dipulihkan. Otomatis berjalan saat Data PO atau PO Sync terbuka. Pemeriksaan ketika tidak ada halaman terbuka memerlukan scheduler server yang menjalankan `php index.php po-sync/run`; sesi ini tidak memasang scheduler OS atau melakukan deploy hosting. Perubahan PO yang sudah memiliki draft/LPB tetap menjadi konflik untuk rekonsiliasi berizin, bukan menimpa penerimaan, stok, atau jurnal.
