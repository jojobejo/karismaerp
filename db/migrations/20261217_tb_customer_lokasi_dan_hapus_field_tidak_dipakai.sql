ALTER TABLE `tb_customer`
  ADD COLUMN `titik_poin` VARCHAR(500) DEFAULT NULL
  COMMENT 'Tautan Google Maps atau koordinat latitude,longitude alamat kios';

ALTER TABLE `tb_customer`
  DROP COLUMN `jabatan`;

ALTER TABLE `tb_customer`
  DROP COLUMN `klasifikasi`;
