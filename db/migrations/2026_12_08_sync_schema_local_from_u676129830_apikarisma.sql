-- Migrasi aditif untuk menyelaraskan struktur kiucoid_karismaerp_local dengan dump u676129830_apikarisma.sql.
-- Kolom ditambahkan sesuai definisi sumber. Tidak ada data yang disalin, diperbarui, atau dihapus.
-- Nilai lama kolom detail SO yang pernah dihapus tetap berada di tabel backup z_mig_20261207_*.

ALTER TABLE `tbpo_barang` ADD COLUMN `min_margin_percent` decimal(5,2) DEFAULT 10.00;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `approve_by` varchar(100) DEFAULT NULL;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `is_nego` tinyint(1) NOT NULL DEFAULT 0;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `kode_akun` varchar(20) DEFAULT NULL;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `no_faktur` varchar(30) DEFAULT NULL;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `produk_id` varchar(50) NOT NULL;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `qty_delivered` decimal(15,3) NOT NULL DEFAULT 0.000;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `qty_outstanding` int(11) DEFAULT 0;
ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `ref_no` varchar(100) DEFAULT NULL;
ALTER TABLE `tb_loading_lk` ADD COLUMN `created_role` varchar(20) DEFAULT NULL;
ALTER TABLE `tb_pricelist_barang` ADD COLUMN `effective_date` date NOT NULL;
ALTER TABLE `tb_pricelist_barang` ADD COLUMN `rasio_konversi` decimal(15,2) NOT NULL DEFAULT 1.00;
ALTER TABLE `tb_pricelist_barang_history` ADD COLUMN `ref_lpb_id` int(11) DEFAULT NULL;

-- Selesai. Kolom baru dapat dibiarkan kosong atau diisi lewat proses aplikasi sesuai kebutuhan.
