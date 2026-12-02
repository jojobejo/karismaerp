# Tracking Sales dan urutan card Portal

## Perubahan

- Katalog aplikasi menyediakan **Tracking Sales** dengan `app_code` **`tsales`**, ikon lokasi, dan aksen oranye.
- Katalog yang sama digunakan pada dashboard setelah login, Application Directory, pengaturan akses aplikasi, dan formulir registrasi klien SSO.
- Dashboard mengelompokkan card Online di awal dan Offline di akhir. Urutan awal dalam setiap kelompok tetap dipertahankan; nomor card mengikuti urutan tampilan.
- Status dihitung sekali pada controller Portal dan dipakai oleh tampilan agar label dan urutan selalu sesuai.

## Aturan status

Mengikuti aturan Portal yang sudah berlaku:

- Admin: Online jika klien SSO aktif memiliki URL peluncuran.
- Pengguna biasa: Online jika integrasi tersebut aktif, akses aplikasi diberikan, dan akun kerja telah ditetapkan admin.
- Kondisi lain ditampilkan Offline. Status ini menunjukkan kesiapan akses Portal, bukan hasil pemeriksaan ketersediaan server aplikasi.

## Mengaktifkan integrasi tsales

1. Masuk sebagai admin, buka Integrasi SSO atau tombol pengaturan pada card Tracking Sales.
2. Pilih `tsales`, lalu isi URL peluncuran dan URL callback HTTPS sesuai aplikasi Tracking Sales. URL bawaan dikosongkan sampai alamat yang benar tersedia.
3. Simpan registrasi dan pasang secret yang diterbitkan pada backend klien menggunakan mekanisme SSO Portal yang sudah tersedia.
4. Berikan akses aplikasi dan tetapkan akun kerja pengguna melalui pengaturan akses Portal.

Penambahan katalog dan pengurutan tidak memerlukan migrasi database. Konfigurasi klien SSO, izin akses, dan penetapan akun tetap menggunakan tabel Portal yang sudah ada. Data katalog tersimpan di Application Directory tetap dapat menimpa nilai bawaan sesuai mekanisme sebelumnya.

## Validasi

- Pemeriksaan sintaks PHP untuk model katalog, controller Portal, dan view dashboard lulus.
- Pengujian terisolasi pada controller dan render view mencakup 16 kombinasi integrasi, izin, penetapan akun, dan status admin/pengguna; urutan stabil, jumlah card, serta label Online/Offline sesuai.
- Pengujian tersebut menggunakan data simulasi dan tidak mencakup login SSO ke server Tracking Sales; URL peluncuran dan callback masih diperlukan untuk konfigurasi klien.
