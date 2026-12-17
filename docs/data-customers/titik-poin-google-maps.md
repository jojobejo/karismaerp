# Titik Poin Google Maps Customer

## Tujuan

Menyimpan lokasi alamat kios customer pada master customer dan menampilkannya di halaman `data_customers`.

## Database

Tabel yang digunakan adalah `tb_customer` (nama tabel singular). Tambahkan kolom melalui migrasi:

`db/migrations/20261217_tb_customer_titik_poin.sql`

Nilai kolom `titik_poin` dapat berupa tautan Google Maps atau koordinat `latitude,longitude`.

## Penggunaan

1. Buka menu Data Customers dan pilih customer.
2. Klik Edit.
3. Buka tab Alamat & Operasional.
4. Isi Titik Poin Google Maps dengan tautan lokasi atau koordinat.
5. Klik Rekam. Tautan Google Maps akan tersedia melalui tombol Buka lokasi di Google Maps.
