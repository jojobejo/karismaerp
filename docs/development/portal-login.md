# Tombol Login Portal

Tanggal: 30 November 2026.

## Perubahan aplikasi

Tombol **Login** ditambahkan di kanan indikator **System Online** pada header portal melalui `application/views/portal/index.php`. URL menggunakan `site_url('auth')` sesuai konfigurasi CodeIgniter. Route `auth` yang sudah tersedia mengarah ke `Auth/index`.

Kedua elemen dikelompokkan sejajar. Pada layar sempit, kelompok dapat berpindah ke baris berikutnya agar header tidak melebar. Tombol memiliki penanda fokus untuk navigasi keyboard.

## Cara penggunaan

1. Buka halaman portal KarismaERP.
2. Klik **Login** di sebelah **System Online**.
3. Lanjutkan proses masuk pada halaman autentikasi.

## Validasi dan batasan

Pemeriksaan sintaks PHP dan diff dilakukan. Tampilan responsif serta navigasi login di browser belum diuji langsung.

Catatan database terpisah: `docs/database/portal-login.md`.
