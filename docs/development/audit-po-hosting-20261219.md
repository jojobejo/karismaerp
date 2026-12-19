# Pemeriksaan kegagalan muat PO pada ERP hosting

Tanggal: 19 Desember 2026.

## Kesimpulan berdasarkan bukti

API sumber hosting berhasil mengirim PO DONE beserta detailnya, sedangkan layar ERP hosting kosong. Sinkronisasi pada komputer lokal berhasil. Penyebab backend ERP hosting belum dapat dipastikan karena log server, konfigurasi environment/database, dan scheduler hosting tidak dapat diakses. Pengguna menyatakan akses hosting/log tidak tersedia.

Ditemukan pula kesalahan sintaks JavaScript pada footer bersama. Perbaikannya sudah dibuat pada checkout lokal; belum diterapkan ke hosting. Kesalahan ini terpisah dari data PO kosong: tabel utama sudah diinisialisasi dan menampilkan nol entri, sehingga memperbaiki JavaScript saja belum membuktikan sinkronisasi pulih.

## Hasil pemeriksaan langsung

Pemeriksaan ERP diulang setelah login menggunakan akun admin yang diberikan.

| Pemeriksaan | Hasil |
|---|---|
| ERP /ics/icspo | Tabel Data PO menampilkan nol entri, filter Semua |
| ERP Data PO Supplier | Pilihan supplier hanya placeholder |
| ERP /ics/po-sync-history | Halaman putih, termasuk setelah login admin |
| Console ERP /ics/icspo | SyntaxError: Unexpected end of input |
| API sumber hosting | HTTP 200, status true, version 2, source_system kiupobaru_dev |
| API sumber lokal | HTTP 200, status true, version 2 |
| Database ERP lokal | 3.860 header DONE |
| Audit lokal | 39.321 APPLIED, 5 NEEDS_MAPPING |
| Run lokal terakhir saat pemeriksaan | #35 SUCCESS, 19 Desember 2026 13:59:31–13:59:41 WIB |
| Windows Task Scheduler lokal | LastTaskResult 0 |

PO yang dibuktikan tersedia pada UI sumber, API hosting, API lokal, dan database ERP lokal:

| Nomor PO | Kode sumber | Status API hosting | Detail |
|---|---|---|---:|
| 057/KIU/IX/2026 | KPOREV2509260002 | DONE | 1 |
| 048/KIU/IX/2026 | KPOREV2509260001 | DONE | 1 |
| 003/KIU/IX/2026 | NKPO240926KENSO010005 | DONE | 6 |

API lokal memiliki upper_id 4209; API hosting 4199 saat pemeriksaan. Keduanya merupakan lingkungan berbeda; angka keberhasilan lokal tidak membuktikan keberhasilan hosting.

## Alur route dan integrasi

1. Sumber /postatus dan halaman DONE menyajikan PO sumber.
2. Sumber /get_data_pre_po_erp?format=sync memakai kontrak versi 2 dan header X-Integration-Token.
3. ERP po-sync/run menjalankan C_PoSync::run melalui CLI, kemudian M_PoSync::run.
4. Sinkronisasi menyimpan header pada tbpo_po, detail pada tbpo_detail_po dan pembanding tb_pre_po; audit pada tbpo_sync_runs, tbpo_sync_records, tbpo_sync_changes.
5. ERP /ics/icspo menuju logistik/C_Ics/ics_po dan M_Logistik::get_lpb. Query utama membaca tbpo_po lokal ERP dengan status DONE; tidak membaca API sumber secara langsung.
6. Filter tanggal model berlaku hanya jika kedua tanggal dikirim. Pemeriksaan browser dilakukan pada URL awal tanpa filter tanggal.
7. Status Belum/Partial/Done pada layar ERP adalah progres penerimaan LPB; DONE sumber merupakan syarat PO masuk daftar.

## Perbaikan lokal

File application/views/partial/main/footer.php kehilangan penutup callback $(function() {...}) sebelum akhir blok script inisialisasi tabel. Ditambahkan satu baris penutup });.

Validasi:
- PHP lint footer dan script diagnosis lulus.
- Parsing JavaScript blok inisialisasi footer lulus.
- Menghapus penutup tersebut kembali menghasilkan Unexpected end of input, sesuai console hosting.
- git diff --check lulus.

Tidak ada migrasi atau perubahan data bisnis pada pemeriksaan ini.

## Konfigurasi hosting yang perlu dibuktikan

Konfigurasi checkout menggunakan fallback http://localhost/kiupobaru_dev/get_data_pre_po_erp dan po_auto_sync=false. Karena kedua aplikasi hosting menggunakan domain berbeda, pastikan KIUPO_API_URL pada ERP hosting menunjuk https://kiupodev.karismaerp.com/get_data_pre_po_erp. Nilai environment hosting belum dapat dibaca.

Windows Task Scheduler pada komputer lokal hanya memperbarui database yang digunakan checkout lokal. Pesan jadwal setiap lima menit di layar ERP merupakan teks informasi, bukan bukti cron hosting aktif.

Halaman riwayat membaca tbpo_sync_* sebelum merender view. Tabel audit belum ada, nama prefix lama, atau kegagalan PHP/query adalah kemungkinan yang perlu diperiksa dari log; halaman putih saja belum membuktikan salah satunya.

## Tata cara pemeriksaan ulang

Jalankan dari direktori proyek:

    C:\xampp\php\php.exe scripts\diagnose_po_load_read_only.php

Script hanya menerima CLI. Script membaca database ERP aktif, tiga PO contoh, run audit, dan memeriksa API lokal serta API hosting yang disebut dalam laporan. Token dibaca dari konfigurasi dan dikirim lewat header; tidak dicetak. Pemeriksaan API mengambil sampel cursor 4189 dengan limit 10, bukan verifikasi penuh seluruh PO.

Panduan pemeriksaan database dipisahkan pada docs/database/audit-po-hosting-20261219.md.

Setelah akses hosting tersedia, terapkan footer yang diperbaiki, periksa log halaman riwayat, konfigurasi URL/token, kesiapan migrasi, dan cron CLI. Jalankan sinkronisasi hanya setelah konfigurasi serta skema tujuan diverifikasi. Muat ulang ERP dan cari ketiga PO contoh. Penerapan hosting dan pemulihan data hosting belum dilakukan dalam pemeriksaan ini.

