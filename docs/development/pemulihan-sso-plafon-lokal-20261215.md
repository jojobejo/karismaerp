# Pemulihan SSO Plafon Lokal

## Gejala

Menu Pengajuan Plafon sebelumnya diarahkan ke Portal SSO produksi tanpa membawa identitas ERP. Akibatnya aplikasi Plafon lokal tidak menerima username dan peran ERP untuk membuka antrean yang sesuai. Tautan Open Plafon Sementara juga membaca kunci `plafon_sso_secret`, tetapi konfigurasi lokal belum mengisinya.

## Perbaikan

- Menu dashboard kembali mengirim `erp_username`, `erp_name`, dan `erp_jobdesk` dengan signature HMAC ke endpoint `/sso/dashboard`.
- Tombol Open Plafon Sementara mengirim identitas sales dan kode customer dengan signature HMAC ke `/sso/open-plafon`.
- URL aplikasi untuk kedua alur SSO dipisahkan dari URL API sinkronisasi customer. Konfigurasi lokal memakai `http://127.0.0.1:8000`; konfigurasi API tetap memakai `PLAFON_API_BASE_URL`.
- Secret SSO lokal disimpan di `application/config/plafon_api_local.php`, file konfigurasi yang diabaikan Git, dan harus sama dengan `SSO_SECRET_KEY` pada aplikasi Plafon.

## Konfigurasi

Setel `PLAFON_SSO_BASE_URL` dan `PLAFON_SSO_SECRET` di environment, atau atur nilainya pada `application/config/plafon_api_local.php`. Jangan simpan secret ke file yang dilacak Git. Pastikan aplikasi Laravel Plafon berjalan pada alamat yang dikonfigurasi.

## Persiapan server online

File `application/config/plafon_api_local.php` pada komputer lokal tetap mengarah ke Plafon lokal. Untuk ERP online, salin konfigurasi contoh [`plafon_api_online.php`](../../application/config/plafon_api_online.php) ke `application/config/plafon_api_local.php` di server. Atur environment `PLAFON_SSO_SECRET` pada runtime PHP agar nilainya sama persis dengan `SSO_SECRET_KEY` di Plafon online. Jangan menyalin secret lokal kecuali sudah dipastikan nilainya juga digunakan di Plafon online.

Deploy juga perubahan `AuthController.php` di aplikasi Plafon agar endpoint `/sso/dashboard` memvalidasi `SSO_SECRET_KEY`. URL produksi yang digunakan adalah `https://plafon.karismaerp.com`.

## Verifikasi

Endpoint lokal `http://127.0.0.1:8000/login` merespons HTTP 200. File konfigurasi dan controller PHP lolos pemeriksaan sintaks. Alur login melalui browser belum dijalankan.
