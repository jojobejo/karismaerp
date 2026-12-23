# Perbaikan koneksi database produksi

Log produksi menunjukkan aplikasi mencoba memakai akun `root` dan database
lokal `kiucoid_karismaerp_local`. Pada konfigurasi aplikasi, koneksi produksi
sekarang memakai database `u676129830_kiuaccdev` dengan username database
`u676129830_kiuaccdev`.

Password tidak disimpan di Git. Atur variabel lingkungan PHP berikut pada
hosting, menggunakan nilai dari panel database hosting:

- `KARISMA_DB_PASSWORD` (wajib)
- `KARISMA_DB_HOST` (opsional, default `localhost`)
- `KARISMA_DB_USERNAME` (opsional, default username database di atas)
- `KARISMA_DB_NAME` (opsional, default nama database di atas)

Di lingkungan lokal, jika `ENVIRONMENT` bukan `production`, koneksi tetap
memakai `root` dan `kiucoid_karismaerp_local` secara default.

Model Sales Order juga menetapkan collation secara eksplisit pada JOIN kode
barang dan memeriksa hasil query sebelum membaca baris. Ini mencegah error
campuran collation serta error lanjutan `result_array()` saat query gagal.
