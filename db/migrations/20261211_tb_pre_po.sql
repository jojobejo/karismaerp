-- Migrasi: Membuat tabel cache sinkronisasi PO jika belum tersedia.
-- Tabel ini menyimpan baris PO dari sumber eksternal untuk daftar ICS dan log sinkronisasi.

CREATE TABLE IF NOT EXISTS `tb_pre_po` (
    `id_pre_po` INT NOT NULL AUTO_INCREMENT,
    `no_po` TEXT NOT NULL,
    `kd_po` VARCHAR(50) NOT NULL,
    `tgl_transaksi` TEXT NOT NULL,
    `kd_suplier` VARCHAR(35) NOT NULL,
    `kd_barang` VARCHAR(35) NOT NULL,
    `satuan` TEXT NOT NULL,
    `qty` INT NOT NULL,
    `hrg_satuan` INT NOT NULL,
    `harga_total` INT NOT NULL,
    `status` INT NOT NULL,
    `create_at` DATETIME NOT NULL,
    PRIMARY KEY (`id_pre_po`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
