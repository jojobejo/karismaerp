# Master Barang Menggunakan Kubikasi Langsung

Master barang `tbpo_barang` menggunakan kolom `kubikasi` sebagai nilai volume per barang. Sistem tidak lagi meminta atau menghitung volume dari panjang, lebar, dan tinggi.

## Perubahan aplikasi

- Form Master Barang menampilkan satu kolom Kubikasi dengan satuan m³.
- Penyimpanan dan impor/ekspor Master Barang membaca kolom `kubikasi`.
- Perhitungan volume Sales Order dan Logistik mengambil `tbpo_barang.kubikasi` secara langsung, lalu mengalikan dengan jumlah barang.
- Model Purchasing tidak lagi membuat ulang kolom panjang, lebar, dan tinggi.

## Migrasi database

Jalankan `db/migrations/2026_12_14_tbpo_barang_kubikasi_tanpa_dimensi.sql` pada database aplikasi. Migrasi menghapus `panjang`, `lebar`, dan `tinggi` dari `tbpo_barang`; nilai kubikasi yang sudah tersimpan tetap dipakai.

Sebelum menjalankan migrasi pada database berisi data penting, simpan cadangan database. Migrasi menghapus nilai yang tersimpan pada tiga kolom tersebut.
