-- Migrasi: Integrasi Pricelist ke Sales Order & Faktur Penjualan
-- Tanggal: 2026-11-30

ALTER TABLE `tbso_sales_order_detail`
  ADD COLUMN `harga_pricelist` DECIMAL(18,2) DEFAULT NULL AFTER `hrg_pokok`,
  ADD COLUMN `is_below_pricelist` TINYINT(1) NOT NULL DEFAULT 0 AFTER `harga_pricelist`;

ALTER TABLE `tbso_faktur_detail`
  ADD COLUMN `harga_pricelist` DECIMAL(18,2) DEFAULT NULL AFTER `hrg_pokok`,
  ADD COLUMN `is_below_pricelist` TINYINT(1) NOT NULL DEFAULT 0 AFTER `harga_pricelist`;

