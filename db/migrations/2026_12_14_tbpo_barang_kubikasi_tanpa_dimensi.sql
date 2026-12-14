-- Hapus kolom ukuran yang tidak digunakan dan pertahankan kubikasi sebagai nilai master.
ALTER TABLE `tbpo_barang`
    DROP COLUMN `panjang`,
    DROP COLUMN `lebar`,
    DROP COLUMN `tinggi`;
