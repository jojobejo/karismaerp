# Database akun SSO per aplikasi
Tanggal: 2 Desember 2026.

Tidak ada perubahan skema atau data database. Tidak diperlukan migrasi.

Struktur database aktif telah diperiksa:
- tb_portal_sso_client_account: PRIMARY KEY (id), UNIQUE uq_portal_sso_client_account (app_code, username). Username sama pada kode aplikasi berbeda diperbolehkan.
- tb_portal_sso_client_account_assignment: UNIQUE (account_id), UNIQUE (app_code, auth_source, user_id).

Nama tabel eksternal bukan identitas global akun portal. Akun klien menggunakan app_code dan username; PIC portal menggunakan auth_source dan user_id. Nama aplikasi hanya label tampilan.

Untuk lingkungan lain, periksa SHOW CREATE TABLE dan pastikan indeks unik akun mencakup app_code serta username. Tidak ada DDL maupun perubahan kredensial yang dijalankan pada pekerjaan ini.

## Hash kejadian login per aplikasi
Struktur `tb_portal_sso_login_history` aktif diperiksa melalui SHOW CREATE TABLE: event_key_hash char(64) memiliki indeks unik; app_code, account_id, account_username, auth_source, dan user_id sudah tersedia.

Tidak diperlukan perubahan skema. Nilai hash baru dihitung dari app_code dan event_id sehingga tetap muat 64 karakter dan dapat memakai indeks unik yang sudah ada. Hash lama tetap dicari dengan pembatas app_code; histori lama tidak diperbarui. Penggantian aplikasi tidak boleh memakai username saja sebagai kunci relasi.

Skrip verifikasi hanya membuat salinan struktur dengan CREATE TEMPORARY TABLE dan mengisi data uji pada tabel sementara yang menutupi nama tabel permanen dalam koneksi khusus. Tabel sementara hilang saat koneksi ditutup. Tidak ada migrasi maupun perubahan data bisnis permanen dalam verifikasi ini.
