-- Ubah nama kolom dimensi barang menjadi satuan kemasan tanpa mengubah nilainya.
ALTER TABLE `tbpo_barang`
    CHANGE COLUMN `panjang` `kotak` INT NOT NULL DEFAULT 0,
    CHANGE COLUMN `lebar` `pcs` INT NOT NULL DEFAULT 0,
    CHANGE COLUMN `tinggi` `dus` INT NOT NULL DEFAULT 0;
