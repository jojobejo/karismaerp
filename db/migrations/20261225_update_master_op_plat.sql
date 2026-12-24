-- Menyimpan tipe kendaraan dan tahun pada master plat.
ALTER TABLE `tb_op_plat`
    ADD COLUMN `tipe_kendaraan` VARCHAR(20) NULL AFTER `nm_truk`,
    ADD COLUMN `tahun` SMALLINT UNSIGNED NULL AFTER `tipe_kendaraan`;

START TRANSACTION;

UPDATE `tb_op_plat` SET `noplat` = 'P 8209 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2026 WHERE `nm_truk` = 'Q-21';
UPDATE `tb_op_plat` SET `noplat` = 'P 8224 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2026 WHERE `nm_truk` = 'Q-20';
UPDATE `tb_op_plat` SET `noplat` = 'P 8063 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2026 WHERE `nm_truk` = 'Q-19';
UPDATE `tb_op_plat` SET `noplat` = 'P 8058 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2026 WHERE `nm_truk` = 'Q-18';
UPDATE `tb_op_plat` SET `noplat` = 'P 8048 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2026 WHERE `nm_truk` = 'Q-17';
UPDATE `tb_op_plat` SET `noplat` = 'P 8001 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2025 WHERE `nm_truk` = 'Q-16';
UPDATE `tb_op_plat` SET `noplat` = 'P 8379 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2025 WHERE `nm_truk` = 'Q-15';
UPDATE `tb_op_plat` SET `noplat` = 'P 8388 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2025 WHERE `nm_truk` = 'Q-12';
UPDATE `tb_op_plat` SET `noplat` = 'P 8316 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2024 WHERE `nm_truk` = 'Q-11';
UPDATE `tb_op_plat` SET `noplat` = 'P 8307 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2024 WHERE `nm_truk` = 'Q-10';
UPDATE `tb_op_plat` SET `noplat` = 'P 8271 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2024 WHERE `nm_truk` = 'Q-09';
UPDATE `tb_op_plat` SET `noplat` = 'P 8179 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-08';
UPDATE `tb_op_plat` SET `noplat` = 'P 8178 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-07';
UPDATE `tb_op_plat` SET `noplat` = 'P 8190 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-03';
UPDATE `tb_op_plat` SET `noplat` = 'P 8199 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-02';
UPDATE `tb_op_plat` SET `noplat` = 'P 8201 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-01';
UPDATE `tb_op_plat` SET `noplat` = 'P 8092 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2022 WHERE `nm_truk` = 'K-78';
UPDATE `tb_op_plat` SET `noplat` = 'P 8060 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2022 WHERE `nm_truk` = 'K-59';
UPDATE `tb_op_plat` SET `noplat` = 'P 9161 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2020 WHERE `nm_truk` = 'K-79';
UPDATE `tb_op_plat` SET `noplat` = 'P 8694 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2018 WHERE `nm_truk` = 'K-89';
UPDATE `tb_op_plat` SET `noplat` = 'P 8703 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2018 WHERE `nm_truk` = 'K-88';
UPDATE `tb_op_plat` SET `noplat` = 'P 8801 UH', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2017 WHERE `nm_truk` = 'K-45';
UPDATE `tb_op_plat` SET `noplat` = 'P 9904 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2017 WHERE `nm_truk` = 'K-27';
UPDATE `tb_op_plat` SET `noplat` = 'P 8846 UI', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2016 WHERE `nm_truk` = 'K-23';
UPDATE `tb_op_plat` SET `noplat` = 'P 9805 UG', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2016 WHERE `nm_truk` = 'K-25';
UPDATE `tb_op_plat` SET `noplat` = 'P 8925 GC', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2015 WHERE `nm_truk` = 'K-22';
UPDATE `tb_op_plat` SET `noplat` = 'P 8622 UG', `tipe_kendaraan` = 'ENGKLE', `tahun` = 2018 WHERE `nm_truk` = 'K-99';
UPDATE `tb_op_plat` SET `noplat` = 'P 8731 GG', `tipe_kendaraan` = 'KECIL', `tahun` = 2017 WHERE `nm_truk` = 'Futura';
UPDATE `tb_op_plat` SET `noplat` = 'P 8014 UG', `nm_truk` = 'L300', `tipe_kendaraan` = 'KECIL', `tahun` = 2025 WHERE `nm_truk` = 'L-300';
UPDATE `tb_op_plat` SET `nm_truk` = 'Q-01', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-1';
UPDATE `tb_op_plat` SET `nm_truk` = 'Q-02', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-2';
UPDATE `tb_op_plat` SET `nm_truk` = 'Q-03', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-3';
UPDATE `tb_op_plat` SET `nm_truk` = 'Q-07', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-7';
UPDATE `tb_op_plat` SET `nm_truk` = 'Q-08', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2023 WHERE `nm_truk` = 'Q-8';
UPDATE `tb_op_plat` SET `nm_truk` = 'Q-09', `tipe_kendaraan` = 'DOUBLE', `tahun` = 2024 WHERE `nm_truk` = 'Q-9';

DELETE FROM `tb_op_plat` WHERE `nm_truk` IN ('K-18', 'K-28', 'K-36', 'K-58');

INSERT INTO `tb_op_plat` (`noplat`, `nm_truk`, `tipe_kendaraan`, `tahun`) VALUES
    ('P 8209 UG', 'Q-21', 'DOUBLE', 2026),
    ('P 8224 UG', 'Q-20', 'DOUBLE', 2026),
    ('P 8063 UG', 'Q-19', 'DOUBLE', 2026),
    ('P 8058 UG', 'Q-18', 'DOUBLE', 2026),
    ('P 8048 UG', 'Q-17', 'DOUBLE', 2026);

COMMIT;
