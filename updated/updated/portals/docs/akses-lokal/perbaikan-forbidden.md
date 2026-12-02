# Perbaikan akses Forbidden pada XAMPP lokal

Tanggal: 16 November 2026.

## Penyebab

Folder utama `portals` memiliki izin `700`, sehingga proses Apache dengan pengguna `daemon` tidak dapat menelusuri folder dan membaca `.htaccess`. Log Apache menampilkan `AH00529` dengan keterangan `Permission denied`.

## Perbaikan

Ubah izin folder utama menjadi `755`:

```sh
chmod 755 /Applications/XAMPP/xamppfiles/htdocs/portals
```

Pemilik tetap dapat menulis; pengguna lain dapat membaca dan menelusuri folder. Tidak diperlukan perubahan kode aplikasi atau restart Apache.

## Verifikasi dan penggunaan

- Akses `http://localhost/portals/` menghasilkan pengalihan HTTP 301 menuju HTTPS sesuai `.htaccess`.
- Akses `https://localhost/portals/` menghasilkan HTTP 200 dan halaman **Masuk | KARISMA ERP**.
- Verifikasi HTTPS dilakukan menggunakan `curl -k` untuk sertifikat lokal XAMPP.

Buka `https://localhost/portals/` melalui browser untuk masuk ke aplikasi.
