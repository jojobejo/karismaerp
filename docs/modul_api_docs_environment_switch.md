# Dokumentasi Modul Environment Switch (`api_docs`)

## Ringkasan
Modul **Environment Switch** pada Portal Dokumentasi API (`/api_docs`) memungkinkan Administrator dan Developer untuk beralih secara dinamis antara environment **Lokal (Development)** dan **Production (`https://kiuaccounting.karismaerp.com/api/v1`)** tanpa mengubah konfigurasi kode secara manual.

## Profil Environment
| Key | Label | Base URL |
| :--- | :--- | :--- |
| `local` | Lokal (Development) | `base_url('api/v1')` (dinamis sesuai host lokal aktif) |
| `production` | Production (`kiuaccounting.karismaerp.com`) | `https://kiuaccounting.karismaerp.com/api/v1` |

## File yang Dimodifikasi
1. **Routing** — [routes.php](file:///c:/xampp/htdocs/karismaerp/application/config/routes.php#L618)
   - Menambahkan route `POST api_docs/environment` yang diarahkan ke `api/C_ApiDocs/ajax_set_environment`.
2. **Controller** — [C_ApiDocs.php](file:///c:/xampp/htdocs/karismaerp/application/controllers/api/C_ApiDocs.php#L118-L212)
   - `get_environment_profiles()`: Menyediakan konfigurasi profil `local` dan `production`.
   - `resolve_active_environment()`: Menentukan environment aktif dari parameter `?env=`, session `api_docs_env`, atau deteksi otomatis host/konstanta `ENVIRONMENT`.
   - `ajax_set_environment()`: Endpoint AJAX untuk menyimpan pilihan environment ke session CI3.
   - `download_postman_collection()`: Mendukung parameter `?env=local|production` dan menyertakan variable `base_url`, `base_url_local`, serta `base_url_production` pada file Postman Collection v2.1.
3. **View UI** — [index.php](file:///c:/xampp/htdocs/karismaerp/application/views/content/api/docs/index.php#L161-L234)
   - Menambahkan toggle switch **Lokal | Production** pada Hero Banner.
   - Menambahkan badge status environment aktif (`ENV: LOKAL` / `ENV: PRODUCTION`), banner peringatan visual saat mode Production aktif, serta tautan dinamis **Download Postman Collection**.
4. **JavaScript & AJAX** — [ajax_docs.php](file:///c:/xampp/htdocs/karismaerp/application/views/content/api/docs/ajax_docs.php#L1-L115)
   - `applyEnvironment(envKey, persistToServer)`: Mengubah `apiBaseUrl` secara real-time, memperbarui tampilan Base URL, tombol Salin, tautan Postman, me-render ulang seluruh snippet kode (cURL, PHP, JavaScript, Android Kotlin), memperbarui target **Live API Tester**, serta menyimpan preferensi di `localStorage` (`karisma_api_docs_env`) dan session server via AJAX.

## Cara Penggunaan
1. Buka halaman `/api_docs` (akses khusus Administrator).
2. Pada bagian Hero Banner di sebelah Base URL, klik tombol **Lokal** atau **Production**.
3. Seluruh komponen berikut akan otomatis menyesuaikan:
   - Teks Base URL & tombol Salin.
   - Contoh kode pada tab **Panduan Integrasi** dan **Endpoint & Live Tester**.
   - Target request saat menekan tombol **Jalankan** pada **Live API Tester**.
   - Target `{{base_url}}` pada file hasil **Download Postman Collection**.
4. Pilihan environment terakhir tersimpan otomatis di browser (`localStorage`) dan session server.

## Catatan Development — 19 Desember 2026
- Mengubah Base URL production menjadi `https://kiuaccounting.karismaerp.com/api/v1` pada profil environment, deteksi host, label tombol, dan banner production.
- Contoh kode, Live API Tester, serta ekspor Postman menggunakan URL baru melalui profil environment yang sama.
- Cara penggunaan: buka `/api_docs`, pilih **Production**, lalu periksa Base URL sebelum menggunakan contoh kode atau mengunduh koleksi Postman.
- Tidak ada perubahan skema atau data database; tidak diperlukan migrasi database.
- Validasi: pemeriksaan sintaks PHP dan diff perubahan. Koneksi endpoint production tidak diuji.
