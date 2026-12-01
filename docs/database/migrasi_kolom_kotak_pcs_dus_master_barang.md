# Migrasi Kolom Kotak, Pcs, dan Dus Master Barang

## Tujuan

Mengganti nama kolom `panjang`, `lebar`, dan `tinggi` pada tabel `tbpo_barang` menjadi `kotak`, `pcs`, dan `dus`. Perubahan nama mempertahankan nilai yang sudah tersimpan.

## Jalankan Migrasi

Jalankan SQL berikut pada database Karisma ERP:

```sql
ALTER TABLE `tbpo_barang`
    CHANGE COLUMN `panjang` `kotak` INT NOT NULL DEFAULT 0,
    CHANGE COLUMN `lebar` `pcs` INT NOT NULL DEFAULT 0,
    CHANGE COLUMN `tinggi` `dus` INT NOT NULL DEFAULT 0;
```

Atau jalankan file `db/migrations/20261201_tbpo_barang_kotak_pcs_dus.sql` satu kali.

## Dampak Aplikasi

- Form Master Barang mengirim dan menampilkan `kotak`, `pcs`, dan `dus`.
- Perhitungan jumlah kemasan tetap mengalikan ketiga nilai tersebut.
- Modul stok, penjualan, logistik, ICS, keuangan, dan API membaca kolom baru.
- Proses stock opname yang memakai tabel katalog terpisah tetap memakai kolom tabelnya sendiri.

## Verifikasi Struktur

```sql
SHOW COLUMNS FROM `tbpo_barang` LIKE 'kotak';
SHOW COLUMNS FROM `tbpo_barang` LIKE 'pcs';
SHOW COLUMNS FROM `tbpo_barang` LIKE 'dus';
```
