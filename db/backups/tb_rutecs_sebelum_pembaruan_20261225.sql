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
-- Table structure for table `tb_rutecs`
--

DROP TABLE IF EXISTS `tb_rutecs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tb_rutecs` (
  `id_rute` int NOT NULL AUTO_INCREMENT,
  `kd_rute` text COLLATE utf8mb4_general_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_general_ci NOT NULL,
  `jenis_rute` enum('LK','KK') COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id_rute`),
  KEY `idx_rute` (`kd_rute`(768))
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_rutecs`
--

LOCK TABLES `tb_rutecs` WRITE;
/*!40000 ALTER TABLE `tb_rutecs` DISABLE KEYS */;
INSERT INTO `tb_rutecs` VALUES (1,'B Agronomis','-',NULL),(2,'BLI-1','Kintamani','LK'),(3,'BLI-2','Tabanan','LK'),(4,'BWI-1','Sanggar Kalipait','KK'),(5,'BWI-2','Sempu Muncar','KK'),(6,'JBR','Sempolan','KK'),(7,'JLS','Ambulu Kencong','KK'),(8,'JUBS','-',NULL),(9,'JUT','Sukowono','KK'),(10,'JWS','Wongsorejo','KK'),(11,'KD-1','Nganjuk','LK'),(12,'KD-2','Tulungagung','LK'),(13,'KIU','-',NULL),(14,'KRS','Kraksaan','KK'),(15,'LMJ','Lumajang','KK'),(16,'MD-1','Ngawi','LK'),(17,'MD-2','Ponorogo','LK'),(18,'MDR','Madura','LK'),(19,'MLG','Malang','LK'),(20,'OL Shop','-',NULL),(21,'P-1','Tuban','LK'),(22,'P-2','Bojonegoro','LK'),(23,'PRB','Probolinggo','KK'),(24,'PROB','-',NULL),(25,'SBY','Surabaya','LK'),(26,'STB','Situbondo','KK');
/*!40000 ALTER TABLE `tb_rutecs` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-25 10:52:18
