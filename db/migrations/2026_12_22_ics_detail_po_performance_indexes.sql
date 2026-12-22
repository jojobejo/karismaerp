-- Indeks pencarian Detail PO dan draft penerimaan; ditujukan untuk MariaDB.
-- Tidak mengubah nilai barang, qty, harga, atau transaksi.
-- Periksa SHOW INDEX pada server tujuan agar tidak menambah indeks ekuivalen.
ALTER TABLE `tbpo_detail_po`
    ADD INDEX IF NOT EXISTS `idx_ics_detail_no_po_supplier` (`no_po`, `kd_suplier`),
    ADD INDEX IF NOT EXISTS `idx_ics_detail_po_barang_supplier` (`kd_po`, `kd_barang`, `kd_suplier`);

ALTER TABLE `tb_lpb`
    ADD INDEX IF NOT EXISTS `idx_ics_lpb_no_po_kd_po` (`no_po`, `kd_po`);

ALTER TABLE `tb_tmp_po_received`
    ADD INDEX IF NOT EXISTS `idx_ics_tmp_po_supplier_barang` (`kd_po`, `kd_suplier`, `kd_barang`);

-- Indeks kode_barang pada tbpo_barang dan (id_lpb,kd_barang) pada tb_lpb_detail
-- sudah tersedia pada database lokal sehingga tidak dibuat ulang.

-- Pembatalan jika diperlukan:
-- ALTER TABLE tbpo_detail_po DROP INDEX idx_ics_detail_no_po_supplier, DROP INDEX idx_ics_detail_po_barang_supplier;
-- ALTER TABLE tb_lpb DROP INDEX idx_ics_lpb_no_po_kd_po;
-- ALTER TABLE tb_tmp_po_received DROP INDEX idx_ics_tmp_po_supplier_barang;
