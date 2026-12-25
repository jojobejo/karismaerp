# Perbaikan API key dan routing API v1

## Temuan terverifikasi

Pada 25 Desember 2026, `SHOW CREATE TABLE tb_api_clients` di database lokal `kiucoid_karismaerp_local` menunjukkan kolom `id` tidak memiliki `AUTO_INCREMENT`, primary key, maupun indeks unik kode client dan key. Satu client lama mempunyai ID `0`.

Model menyimpan client tanpa mengisi ID kemudian mengembalikan `insert_id()`. Dengan struktur tersebut ID baru tidak dibangkitkan dan controller menganggap hasil ID nol sebagai kegagalan. `ensure_schema()` sebelumnya hanya membuat tabel jika belum ada sehingga tabel hasil impor yang tidak lengkap tidak diperbaiki.

File master `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` yang disebut dalam pedoman tidak tersedia di checkout ini. Diagnosis memakai struktur database lokal aktif dan definisi model/migrasi API yang tersedia.

## Perubahan aplikasi

- `M_ApiClient::is_key_schema_ready()` memeriksa ID otomatis, primary key ID, serta indeks unik satu kolom pada kode client dan key sebelum membuat client.
- Controller penyimpanan memberikan respons 503 dengan nama migrasi bila struktur belum siap, 405 untuk metode selain POST, serta 422 untuk nama/kode yang melampaui kapasitas kolom.
- Form membatasi nama 120 karakter dan kode 60 karakter, serta menonaktifkan tombol simpan selama permintaan berlangsung.
- Route `api/v1` diarahkan langsung ke layanan health. Endpoint master barang, supplier, dan change logs tetap menggunakan dispatcher dan autentikasi yang tersedia.
- Profil production yang sudah ada tetap memakai `https://kiuaccdev.karismaerp.com/api/v1`, termasuk tester, contoh kode, dan ekspor Postman.

## Routing production

Host `kiuaccdev.karismaerp.com` harus menunjuk ke hosting aplikasi ini, dengan document root pada direktori yang berisi `index.php` dan `.htaccess`. Aktifkan rewrite dan HTTPS pada hosting. Aturan rewrite yang tersedia meneruskan `/api/v1/...` ke `index.php/api/v1/...`; `routes.php` lalu memilih controller API. Tidak perlu redirect HTTP lintas domain untuk request CRUD karena aplikasi harus melayani method, body, dan header API pada host tujuan.

Urutan pemasangan:

1. Cadangkan `tb_api_clients` pada database production.
2. Jalankan migrasi `db/migrations/2026_12_25_repair_api_clients_keys.sql` pada database production yang digunakan aplikasi.
3. Pasang file aplikasi yang berubah, termasuk `application/config/routes.php`.
4. Pastikan `GET https://kiuaccdev.karismaerp.com/api/v1` dan `/api/v1/health` menghasilkan JSON status sukses; uji endpoint baca dengan key production.
5. Login admin pada host production, buka `api_docs`, lalu buat key dan uji endpoint yang sesuai scope.

Pemilihan environment pada portal hanya mengganti target tester, snippet, dan Postman. Manajemen key selalu menyimpan ke database aplikasi tempat admin membuka portal. Key yang dibuat di localhost tidak otomatis tersedia di production. Buka `https://kiuaccdev.karismaerp.com/api_docs` untuk membuat key production.

## Validasi

- Lint PHP pada semua file PHP yang diubah dan script pemeriksaan: lulus.
- Migrasi lokal dijalankan dua kali untuk memeriksa pemakaian ulang: lulus; ID nol lama tetap terjaga.
- `php scripts/check_api_docs_keys.php`: controller menghasilkan status 201, key baru dapat diautentikasi, scope baca membatasi akses tulis, kode duplikat 409, nama terlalu panjang 422, metode GET 405. Transaksi pengujian di-rollback dan jumlah client tetap sama. Script memakai konteks admin CLI untuk menguji controller/model; bukan pengujian login browser.
- HTTPS lokal `/karismaerp/api/v1`: JSON health HTTP 200.
- Penerapan online selesai pada domain `kiuaccdev.karismaerp.com`, folder `/domains/karismaerp.com/public_html/kiuaccdev`, sesuai arahan terbaru pengguna. Domain `kiuaccounting` tidak diubah.
- Lima file online diperbarui melalui editor File Manager: route, controller API docs, model API client, view halaman, dan handler AJAX. Perubahan diterapkan pada isi file online agar perubahan modul lain tetap terjaga. Profil Production sekarang memakai `https://kiuaccdev.karismaerp.com/api/v1`.
- Pemeriksaan HTTPS eksternal: `/api/v1` HTTP 200, `/api/v1/health` HTTP 200, dan `/api/v1/master-barang` tanpa key HTTP 401.
- Pengujian browser sebagai admin: client `verification_api_docs_20261225` berhasil dibuat dari form, hanya memiliki scope `master_barang:read`. Live Tester membaca 10 barang dengan HTTP 200 dan JSON `status: true`.
- Key uji kemudian dinonaktifkan; pengujian ulang menghasilkan HTTP 403 dengan pesan bahwa key dinonaktifkan. Client uji tetap tersedia sebagai bukti dalam status Nonaktif; tidak ada penghapusan client lama.
- Cadangan route online sebelum perubahan: `C:/Users/bram/.codex/backups/karismaerp/routes_kiuaccdev_before_api_20261225.php`.
- Dokumentasi development, database, dan penggunaan tersedia pada checkout lokal. Unggahan dokumen ke hosting belum berhasil karena ekstensi Chrome belum mengizinkan akses file lokal; dialog unggah telah ditutup. Kondisi ini tidak menghambat deployment kode melalui editor File Manager maupun migrasi yang sudah selesai.

Rincian perubahan database terpisah di `docs/database/api-docs-key-routing-20261225.md`; panduan pengguna di `docs/penggunaan/api-docs-key-20261225.md`.
