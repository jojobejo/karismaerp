# Membuat dan memakai API key

1. Login sebagai administrator, lalu buka menu API & Dokumentasi (`api_docs`). Untuk production buka `https://kiuaccdev.karismaerp.com/api_docs`.
2. Buka tab Manajemen API Key dan pilih Buat API Key.
3. Isi nama aplikasi maksimal 120 karakter dan kode unik maksimal 60 karakter. Pilih scope sesuai kebutuhan, lalu isi whitelist IP bila diperlukan.
4. Tekan Generate API Key sekali dan tunggu konfirmasi berhasil. Salin key dari daftar untuk konfigurasi aplikasi integrasi.
5. Pilih environment Production untuk tester, contoh kode, atau unduhan Postman. Base URL production tetap `https://kiuaccdev.karismaerp.com/api/v1`.
6. Uji koneksi melalui `GET /api/v1` atau `/api/v1/health`. Untuk master barang/supplier sertakan header `X-API-Key` berisi key yang terdaftar pada database server tujuan.

Key disimpan di server tempat halaman dibuka. Memilih Production di portal lokal tidak memindahkan key lokal ke production. Jika muncul pesan struktur tabel belum siap, minta pengelola database menjalankan migrasi `2026_12_25_repair_api_clients_keys.sql`. Jika kode sudah dipakai, pilih kode lain. Jika sesi habis, login kembali.
