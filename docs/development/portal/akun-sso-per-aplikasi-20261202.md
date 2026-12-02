# Akun SSO per aplikasi
Tanggal: 2 Desember 2026. Route: `admin/portal-sso-clients/accounts`.

Identitas akun klien adalah `app_code + username`. Nama tabel dan username yang sama boleh digunakan pada aplikasi berbeda. Nama aplikasi membantu pemilihan; app_code menjadi pembeda teknis. Proses impor dan model akun sudah membatasi operasi berdasarkan app_code.

Perubahan: keterangan aturan pada halaman daftar dan impor; daftar PIC tidak lagi digabung berdasarkan username. PIC dibedakan berdasarkan auth_source dan user_id, dengan tabel sumber serta ID ditampilkan. Pemilihan PIC tidak lagi beralih otomatis ke username yang sama dari sumber lain. Nilai formulir PIC diselaraskan saat halaman dibuka.

## Cara penggunaan
1. Buka route tersebut dan pilih nama/kode aplikasi tujuan.
2. Unggah CSV, petakan username dan password, lalu impor.
3. Username yang sudah ada pada aplikasi terpilih memperbarui password akun tersebut. Akun aplikasi lain tidak berubah.
4. Untuk username sama di aplikasi lain, buka aplikasi itu dan impor secara terpisah.
5. Pilih PIC berdasarkan tabel sumber dan ID, lalu simpan.

## Verifikasi
Ketiga berkas PHP yang diubah lulus pemeriksaan sintaks. Struktur database aktif diperiksa menggunakan SHOW CREATE TABLE. Pemeriksaan git diff --check lulus. UAT administrator untuk impor dua aplikasi, penyimpanan PIC, dan login SSO belum dijalankan.

## Perbaikan impor dan audit lanjutan
Peringatan duplikat sebelumnya berasal dari username berulang dalam CSV, bukan konflik antar aplikasi. Pemeriksaan tersebut dihapus. Baris diproses sesuai urutan CSV; database menentukan kesamaan username sesuai kolasi tabel. Pada kombinasi app_code dan username yang sama, baris lengkap terakhir menjadi password akhir. Ringkasan jumlah pembaruan menghitung operasi baris, bukan jumlah akun unik.

### CSV gabungan beberapa aplikasi
Kolom opsional `app_code_column` ditambahkan pada pemetaan. Header `app_code` dipilih otomatis jika tersedia. Hanya baris yang kodenya sama dengan aplikasi tujuan yang disimpan; baris aplikasi lain dihitung dan dilewati. Kode kosong pada kolom yang dipetakan menolak impor sebelum transaksi. Jika kolom tidak dipetakan, seluruh baris dianggap milik aplikasi tujuan. Nama tampilan aplikasi tidak digunakan untuk pencocokan karena tidak dijamin unik.

Contoh CSV:
```csv
username,password,app_code
admin,password-aplikasi-a,scope_a
admin,password-aplikasi-b,scope_b
```
Buka detail scope_a, petakan app_code, lalu impor. Ulangi CSV yang sama pada scope_b. Masing-masing aplikasi memperoleh akun admin dengan password masing-masing.

### Audit dan relasi identitas
- Penugasan, pemilihan kredensial, dan diagnostik sudah membatasi query berdasarkan app_code dan identitas Portal (auth_source + user_id).
- Penukaran kode SSO memvalidasi aplikasi, secret, callback, serta PKCE. Respons membawa app_code dan username akun klien.
- Histori login menyimpan app_code, account_id, account_username, auth_source dan user_id. Tidak menggabungkan akun berdasarkan username saja.
- Hash kejadian login baru menggunakan SHA-256 dari `app_code:event_id`. Event ID sama pada dua aplikasi kini independen. Pencarian duplikat selalu dibatasi app_code; hash lama tetap dikenali tanpa menulis ulang histori.
- Filter histori menampilkan nama beserta kode aplikasi; pencarian teks juga mencakup kode aplikasi.
- Audit pengungkapan password/secret sudah mencantumkan app_code; password tidak dicatat.
- Log bisnis lain di aplikasi klien belum diubah karena berada di luar implementasi portal ini. Integrasi log terpusat harus membawa app_code dan ID akun lokal; jangan menghubungkan data lintas aplikasi hanya dari username atau nama tabel. Klien wajib memvalidasi app_code respons token terhadap konfigurasi sendiri.

### Hasil verifikasi lanjutan
Jalankan dari root proyek: `C:\xampp\php\php.exe docs/development/portal/verify_sso_app_scope.php`.

12 pemeriksaan lulus menggunakan controller impor, model akun, model histori dan query builder CI3 dengan tabel sementara pada koneksi database tersendiri. Cakupan: username berulang sesuai kolasi, pemisahan akun antar aplikasi, CSV gabungan, ringkasan baris terlewati, rollback kegagalan model, app_code kosong, dua aplikasi memakai event ID sama, pengiriman ulang, penolakan pengguna tanpa penugasan, dan kompatibilitas hash log lama. Tabel permanen tidak diisi data uji. UAT upload melalui browser dan login SSO menyeluruh masih diperlukan.
