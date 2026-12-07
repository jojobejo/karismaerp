-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: kiucoid_karismaerp_local
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `tb_loading_lk`
--

DROP TABLE IF EXISTS `tb_loading_lk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tb_loading_lk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_trip` int DEFAULT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `tgl` date NOT NULL DEFAULT (curdate()),
  `waktu_siap_loading` datetime DEFAULT NULL,
  `keterangan` varchar(200) NOT NULL COMMENT 'Contoh: P-2, dsb',
  `pintu` tinyint(1) DEFAULT NULL,
  `waktu_do_selesai` datetime DEFAULT NULL,
  `waktu_cetak_do` datetime DEFAULT NULL,
  `waktu_mulai_siapkan` datetime DEFAULT NULL,
  `waktu_selesai_siapkan` datetime DEFAULT NULL,
  `nik_checker` varchar(50) DEFAULT NULL,
  `nm_checker` varchar(100) DEFAULT NULL,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `progres` int NOT NULL DEFAULT '0',
  `progres_siapkan` int DEFAULT '0',
  `status` enum('MENUNGGU','SIAP_LOADING','CETAK_DO','DO_SELESAI','PENYIAPAN_BARANG','BARANG_SIAP','PROSES_LOADING','DONE') NOT NULL DEFAULT 'MENUNGGU',
  `is_paused` tinyint(1) NOT NULL DEFAULT '0',
  `is_paused_siapkan` tinyint(1) DEFAULT '0',
  `paused_at_siapkan` datetime DEFAULT NULL,
  `total_pause_secs_siapkan` int DEFAULT '0',
  `pernah_pause_siapkan` tinyint(1) DEFAULT '0',
  `total_pause_secs` int NOT NULL DEFAULT '0',
  `paused_at` datetime DEFAULT NULL,
  `pernah_pause` tinyint(1) NOT NULL DEFAULT '0',
  `is_archived` tinyint(1) NOT NULL DEFAULT '0',
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_role` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tgl` (`tgl`),
  KEY `idx_is_archived` (`is_archived`),
  KEY `idx_loading_lk_trip` (`id_trip`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data loading jalur LK';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_loading_lk`
--

LOCK TABLES `tb_loading_lk` WRITE;
/*!40000 ALTER TABLE `tb_loading_lk` DISABLE KEYS */;
INSERT INTO `tb_loading_lk` VALUES (1,2,'LK2511260001','2026-11-25','2026-11-25 10:07:21','SBY',NULL,NULL,NULL,NULL,NULL,'QIU2509299','Mu\'amar Kadafi','2026-11-25 10:13:11','2026-11-25 10:13:14',100,0,'SIAP_LOADING',0,0,NULL,0,0,0,NULL,0,0,NULL,NULL,'Super Sales',NULL,'2026-11-25 10:07:21','2026-11-25 10:14:29'),(2,3,'LK2511260002','2026-11-25','2026-11-25 14:54:22','BLI-1',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,0,'SIAP_LOADING',0,0,NULL,0,0,0,NULL,0,0,NULL,NULL,'Super Sales',NULL,'2026-11-25 14:54:22','2026-11-25 14:59:54');
/*!40000 ALTER TABLE `tb_loading_lk` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07 11:24:20
