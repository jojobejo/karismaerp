-- MariaDB dump 10.19  Distrib 10.4.21-MariaDB, for osx10.10 (x86_64)
--
-- Host: localhost    Database: kiucoid_karismaerp_local
-- ------------------------------------------------------
-- Server version	10.4.21-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `tb_tmp_po_received`
--

DROP TABLE IF EXISTS `tb_tmp_po_received`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tb_tmp_po_received` (
  `id_tmp_recieved` int(11) NOT NULL,
  `kd_po` varchar(100) NOT NULL,
  `kd_suplier` varchar(100) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `qty_diterima` decimal(18,2) NOT NULL DEFAULT 0.00,
  `satuan` varchar(100) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `crete_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_harga` decimal(18,4) NOT NULL DEFAULT 0.0000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_tmp_po_received`
--

LOCK TABLES `tb_tmp_po_received` WRITE;
/*!40000 ALTER TABLE `tb_tmp_po_received` DISABLE KEYS */;
INSERT INTO `tb_tmp_po_received` VALUES (1,'QAAUTOLPBbee31b74a4a5','PETRO01','QPETR03',0.20,'Box','QA-AUTO-LPB','2027-12-31','2026-11-28 03:12:04',650000.0000,650000.0000,130000.0000);
/*!40000 ALTER TABLE `tb_tmp_po_received` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tb_lpb`
--

DROP TABLE IF EXISTS `tb_lpb`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tb_lpb` (
  `id_lpb` int(11) NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `nosj` text NOT NULL,
  `tgl_sj` date NOT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `no_invoice` varchar(50) DEFAULT NULL,
  `gudang_id` int(11) DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `input_at` datetime DEFAULT current_timestamp(),
  `checker_at` datetime DEFAULT NULL,
  `checker_by` varchar(50) DEFAULT NULL,
  `checker_name` varchar(100) DEFAULT NULL,
  `jenis_lpb` varchar(80) DEFAULT NULL,
  `kode_faktur_pajak` varchar(100) DEFAULT NULL,
  `nomor_lpb` varchar(30) DEFAULT NULL,
  `status_lpb` tinyint(1) NOT NULL DEFAULT 1,
  `tanggal_faktur_pajak` date DEFAULT NULL,
  `is_faktur_pajak_sederhana` tinyint(1) NOT NULL DEFAULT 0,
  `is_tanpa_faktur_pajak` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Penanda supplier tidak menerbitkan faktur pajak',
  `tanggal_invoice` date DEFAULT NULL,
  `tgl_perubahan_invoice` date DEFAULT NULL,
  `tgl_riil_invoice` date DEFAULT NULL,
  `source_type` varchar(20) NOT NULL DEFAULT 'PO',
  `manual_ref_no` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_lpb`
--

LOCK TABLES `tb_lpb` WRITE;
/*!40000 ALTER TABLE `tb_lpb` DISABLE KEYS */;
INSERT INTO `tb_lpb` VALUES (1,'SKPO251126PUPUK030001','1122','2026-11-09','Q001/KIU/XI/2026','-',2,NULL,NULL,'','2026-11-25 09:34:06','2026-11-25 09:34:06','nando','nando','LPB CP',NULL,'2600001',1,NULL,0,0,NULL,NULL,NULL,'PO',NULL),(2,'SKPO251126SYNGE020003','4455','2026-11-10','Q001/KIU/XI/2026A','-',2,NULL,NULL,'','2026-11-25 09:35:24','2026-11-25 09:35:24','nando','nando','LPB Benih',NULL,'2600001B',1,NULL,0,0,NULL,NULL,NULL,'PO',NULL),(3,'SKPO251126AGRIC020004','7974','2026-11-11','Q001/KIU/XI/2026B','-',2,NULL,NULL,'','2026-11-25 09:37:01','2026-11-25 09:37:01','nando','nando','LPB CP',NULL,'2600002',1,NULL,0,0,NULL,NULL,NULL,'PO',NULL),(4,'SKPO251126PUPUK030002','445512','2026-11-12','Q002/KIU/XI/2026','-',2,NULL,NULL,'','2026-11-25 09:58:27','2026-11-25 09:58:27','nando','nando','LPB CP',NULL,'2600003',1,NULL,0,0,NULL,NULL,NULL,'PO',NULL);
/*!40000 ALTER TABLE `tb_lpb` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tb_lpb_detail`
--

DROP TABLE IF EXISTS `tb_lpb_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tb_lpb_detail` (
  `id_detail_lpb` int(11) NOT NULL,
  `id_lpb` int(11) DEFAULT NULL,
  `kd_barang` varchar(100) DEFAULT NULL,
  `qty_diterima` decimal(18,2) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `input_at` datetime DEFAULT current_timestamp(),
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_sebelumnya` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_update_at` datetime DEFAULT NULL,
  `harga_update_by` varchar(100) DEFAULT NULL,
  `harga_verified_at` datetime DEFAULT NULL,
  `harga_verified_by` varchar(100) DEFAULT NULL,
  `total_harga` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_harga_sebelumnya` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `sales_disc` decimal(15,2) DEFAULT 0.00,
  `cbd` decimal(15,2) DEFAULT 0.00,
  `foc` decimal(15,2) DEFAULT 0.00,
  `insentif_cn` decimal(15,2) DEFAULT 0.00,
  `dpp` decimal(15,2) DEFAULT 0.00,
  `ppn_11` decimal(15,2) DEFAULT 0.00,
  `ppn_12` decimal(15,2) DEFAULT 0.00,
  `dpp_nilai_lain` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_lpb_detail`
--

LOCK TABLES `tb_lpb_detail` WRITE;
/*!40000 ALTER TABLE `tb_lpb_detail` DISABLE KEYS */;
INSERT INTO `tb_lpb_detail` VALUES (1,1,'QPUPU16',500.00,'440144','2027-10-25','2026-11-25 09:34:06',41441.4414,0.0000,NULL,NULL,NULL,NULL,20720720.7000,0.0000,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00),(2,2,'QPADI45',500.00,'4457','2027-10-29','2026-11-25 09:35:24',95000.0000,0.0000,NULL,NULL,NULL,NULL,47500000.0000,0.0000,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00),(3,3,'QSPON01',1000.00,'8898','2027-07-26','2026-11-25 09:37:01',54054.0541,0.0000,NULL,NULL,NULL,NULL,54054054.1000,0.0000,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00),(4,4,'QPUPU16',500.00,'776495','2027-10-25','2026-11-25 09:58:27',49549.5495,0.0000,NULL,NULL,NULL,NULL,24774774.7500,0.0000,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00);
/*!40000 ALTER TABLE `tb_lpb_detail` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-28 10:12:11
