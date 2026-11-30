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
-- Table structure for table `tbpo_po`
--

DROP TABLE IF EXISTS `tbpo_po`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbpo_po` (
  `id_po` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `no_po` varchar(255) NOT NULL,
  `tgl_transaksi` date NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `jml_item` int(11) NOT NULL,
  `total_harga` double NOT NULL,
  `total_harga_diskon` double NOT NULL DEFAULT 0,
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  `total_harga_include` double NOT NULL DEFAULT 0,
  `total_harga_exlude` double NOT NULL DEFAULT 0,
  `total_harga_diskon_include` double NOT NULL DEFAULT 0,
  `total_harga_diskon_exlude` double NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL,
  `tax` int(11) NOT NULL,
  `hrg_pajak` double NOT NULL,
  `tmpo_pembayaran` int(11) NOT NULL,
  `gdg_pengiriman` varchar(255) NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `kd_printout_note` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tgl_perubahan_po` date DEFAULT NULL,
  `top` int(11) DEFAULT 0 COMMENT 'Term of Payment dalam hari'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbpo_po`
--

LOCK TABLES `tbpo_po` WRITE;
/*!40000 ALTER TABLE `tbpo_po` DISABLE KEYS */;
INSERT INTO `tbpo_po` VALUES (1,'SKPO251126PUPUK030001','Q001/KIU/XI/2026','2026-11-02','PUPUK03',1,20720720.7,20720720.7,'include',23000000,20720720.7,22999999.977,20720720.7,'DONE',0,0,30,'jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 02:24:37',NULL,0),(2,'SKPO251126PUPUK030002','Q002/KIU/XI/2026','2026-11-03','PUPUK03',1,24774774.75,24774774.75,'include',27500000,24774774.75,27499999.9725,24774774.75,'DONE',0,0,30,'jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 02:24:29',NULL,0),(3,'SKPO251126SYNGE020003','Q001/KIU/XI/2026A','2026-11-04','SYNGE02',2,49500000,49500000,'exclude',54945000,49500000,54945000,49500000,'DONE',11,5445000,30,'Jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 02:19:45',NULL,0),(4,'SKPO251126AGRIC020004','Q001/KIU/XI/2026B','2026-11-05','AGRIC02',1,54054054.1,54054054.1,'include',60000000,54054054.1,60000000.051,54054054.1,'DONE',0,0,30,'jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 02:19:29',NULL,0),(5,'SKPO251126MITRA010005','Q001/KIU/XI/2026C','2026-11-05','MITRA01',1,50450450.5,50450450.5,'include',56000000,50450450.5,56000000.055,50450450.5,'DONE',0,0,30,'jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 02:19:14',NULL,0),(6,'SKPO251126BENIH010006','Q001/KIU/XI/2026D','2026-11-03','BENIH01',2,52500000,52500000,'exclude',58275000,52500000,58275000,52500000,'DONE',11,5775000,30,'Jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 02:19:03',NULL,0),(7,'SKPO251126NUFAR010007','Q001/KIU/XI/2026E','2026-11-25','NUFAR01',1,948000000,948000000,'exclude',1052280000,948000000,1052280000,948000000,'DONE',11,104280000,0,'jember','KIUDIREKTUR01','KDNT2410230001','2026-11-25 06:53:54',NULL,0);
/*!40000 ALTER TABLE `tbpo_po` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbpo_detail_po`
--

DROP TABLE IF EXISTS `tbpo_detail_po`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbpo_detail_po` (
  `id_det_po` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `no_po` varchar(255) NOT NULL,
  `tgl_transaksi` date NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `satuan` text NOT NULL,
  `qty` double NOT NULL,
  `isi` decimal(15,2) DEFAULT 0.00,
  `kemasan` decimal(15,2) DEFAULT 0.00,
  `qty_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hrg_satuan` double NOT NULL,
  `harga_satuan_exclude` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil_exclude` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hrg_diskon` double NOT NULL DEFAULT 0,
  `hrg_total` double NOT NULL,
  `hrg_total_diskon` double NOT NULL DEFAULT 0,
  `id_diskon_merk` int(11) DEFAULT NULL,
  `satuan_diskon` varchar(10) DEFAULT NULL,
  `nominal_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `diskon_satuan_kecil` decimal(15,2) NOT NULL DEFAULT 0.00,
  `harga_satuan_kecil_setelah_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_harga_setelah_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `is_bonus` tinyint(1) NOT NULL DEFAULT 0,
  `keterangan_bonus` varchar(255) NOT NULL DEFAULT '',
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbpo_detail_po`
--

LOCK TABLES `tbpo_detail_po` WRITE;
/*!40000 ALTER TABLE `tbpo_detail_po` DISABLE KEYS */;
INSERT INTO `tbpo_detail_po` VALUES (1,'SKPO251126PUPUK030001','Q001/KIU/XI/2026','2026-11-02','PUPUK03','QPUPU16','Pupuk MagneWish Powder 10 kg','Pcs',500,1.00,1.00,500.0000,46000,41441.4414,46000.0000,41441.4414,41441.4414,23000000,20720720.7,NULL,NULL,0.00,0.00,41441.44,20720720.70,0,'','include','KEU01','2026-11-25 02:17:32'),(2,'SKPO251126PUPUK030002','Q002/KIU/XI/2026','2026-11-03','PUPUK03','QPUPU16','Pupuk MagneWish Powder 10 kg','Pcs',500,1.00,1.00,500.0000,55000,49549.5495,55000.0000,49549.5495,49549.5495,27500000,24774774.75,NULL,NULL,0.00,0.00,49549.55,24774774.75,0,'','include','KEU01','2026-11-25 02:17:30'),(3,'SKPO251126SYNGE020003','Q001/KIU/XI/2026A','2026-11-04','SYNGE02','QPADI45','Padi NK 2133 20 X 1 kg','Pcs',500,1.00,1.00,500.0000,95000,95000.0000,95000.0000,95000.0000,95000,47500000,47500000,NULL,NULL,0.00,0.00,95000.00,47500000.00,0,'','exclude','KEU01','2026-11-25 02:03:49'),(4,'SKPO251126SYNGE020003','Q001/KIU/XI/2026A','2026-11-04','SYNGE02','QTOMA06','Tomat Saviro 18 X 25 X 5 gr','Pcs',50,450.00,5.00,50.0000,40000,40000.0000,40000.0000,40000.0000,40000,2000000,2000000,NULL,NULL,0.00,0.00,40000.00,2000000.00,0,'','exclude','KEU01','2026-11-25 02:03:49'),(5,'SKPO251126AGRIC020004','Q001/KIU/XI/2026B','2026-11-05','AGRIC02','QSPON01','Spontan 400 SL 20 X 200 ml','Pcs',1000,20.00,200.00,1000.0000,60000,54054.0541,60000.0000,54054.0541,54054.0541,60000000,54054054.1,NULL,NULL,0.00,0.00,54054.05,54054054.10,0,'','include','KEU01','2026-11-25 02:17:22'),(6,'SKPO251126MITRA010005','Q001/KIU/XI/2026C','2026-11-05','MITRA01','QMETS01','Metsulindo Plus 80 WP 8 X 25 X 40 gr*','Btl',1000,200.00,40.00,1000.0000,56000,50450.4505,56000.0000,50450.4505,50450.4505,56000000,50450450.5,NULL,NULL,0.00,0.00,50450.45,50450450.50,0,'','include','KEU01','2026-11-25 02:17:14'),(7,'SKPO251126BENIH010006','Q001/KIU/XI/2026D','2026-11-03','BENIH01','QJAGU114','Jagung Hibrida Cling Super F1 20 X 1 kg','Pcs',500,1.00,1.00,500.0000,65000,65000.0000,65000.0000,65000.0000,65000,32500000,32500000,NULL,NULL,0.00,0.00,65000.00,32500000.00,0,'','exclude','KEU01','2026-11-25 02:16:34'),(8,'SKPO251126BENIH010006','Q001/KIU/XI/2026D','2026-11-03','BENIH01','QTIMU04','Timun Renes F1 12 X 15 X 10 gr*','Pcs',500,180.00,10.00,500.0000,40000,40000.0000,40000.0000,40000.0000,40000,20000000,20000000,NULL,NULL,0.00,0.00,40000.00,20000000.00,0,'','exclude','KEU01','2026-11-25 02:16:34'),(9,'SKPO251126NUFAR010007','Q001/KIU/XI/2026E','2026-11-25','NUFAR01','QROUN01','Round Up 486 SL 12 X 1 ltr','Box',1000,12.00,1000.00,12000.0000,948000,948000.0000,79000.0000,79000.0000,79000,948000000,948000000,NULL,NULL,0.00,0.00,79000.00,948000000.00,0,'','exclude','KEU01','2026-11-25 06:53:09');
/*!40000 ALTER TABLE `tbpo_detail_po` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbpo_suplier`
--

DROP TABLE IF EXISTS `tbpo_suplier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tbpo_suplier` (
  `id` int(11) NOT NULL,
  `id_suplier` int(11) DEFAULT NULL,
  `kd_suplier` varchar(255) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `alamat_suplier` varchar(255) DEFAULT NULL,
  `no_telpon` varchar(255) DEFAULT NULL,
  `no_fax` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `gbr_logo` varchar(255) DEFAULT NULL,
  `pengakuan_konsinyasi` enum('SAAT_LPB','SAAT_TERJUAL') NOT NULL DEFAULT 'SAAT_LPB' COMMENT 'Mode pengakuan pembelian barang konsinyasi: SAAT_LPB (jurnal di awal) atau SAAT_TERJUAL (jurnal saat settlement)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbpo_suplier`
--

LOCK TABLES `tbpo_suplier` WRITE;
/*!40000 ALTER TABLE `tbpo_suplier` DISABLE KEYS */;
INSERT INTO `tbpo_suplier` VALUES (308,1,'SAPRO01',' CV .Saprotan Utama','Bangkong Plaza C-7','-','-','-','-','SAAT_LPB'),(309,2,'SUMBE15',' CV.Sumber Bahagia','Jl. Dorowati Timur No. 51 RT. 01 / RW. 08 Mulyoarjo','-','-','-','-','SAAT_LPB'),(310,3,'ADITY01',' CV.Aditya Sentana Agro','Jl. Kertanegara No. 87 Karangploso','0341 461 647','0341 461 647','-','-','SAAT_LPB'),(311,4,'AGROT05',' CV.Agro Tani Semarapura','Klungkung','-','-','-','-','SAAT_LPB'),(312,5,'ARTHA01',' CV.Artha Buana Mandiri/Graha Niaga Mandiri','Jl. Jemursari XI No. 15','031 848 1176','031 841 3547','-','-','SAAT_LPB'),(313,6,'BINAN02',' CV.Binangun Agro Lestari','Jl. Bumi Mas Blok A No. 25 Kawasan Pergudangan RT 010 RW 001 Binong, Curug, Tangerang','-','-','-','-','SAAT_LPB'),(314,7,'BUNGA04',' CV.Bunga Tani Sejahtera','Jl. Rengganis No. 9 RT.003 RW.011','-','-','-','-','SAAT_LPB'),(315,8,'CRIND01',' CV.Crindo Satria Agro','Cenggerayam Inside Kav. B 1A Malang','-','-','-','-','SAAT_LPB'),(316,9,'GRAHA01',' CV.Graha Agro','-','-','-','-','-','SAAT_LPB'),(317,10,'INDOT01',' CV.Indotani Subur Cemerlang','Jl. Gajah mada No 176 Pontianak','(0561) 741609','-','-','-','SAAT_LPB'),(318,11,'JAVAM01',' CV.Javamas Agrophos','Jl. Raya Sambipitu-Nglipar Km 8.3 Kedungkeris, Nglipar, Gunungkidul','-','-','-','-','SAAT_LPB'),(319,12,'LESTA01',' CV.Lestari Inti Agro','Jl. Laswi 371 Bale Endah PO. Box 1914','022 595 3072','-','-','-','SAAT_LPB'),(320,13,'MAHAK01',' CV.Mahakam','Jl. Pluit Karang Cantik Blok B-4 Barat No. 43-A','021-66606247','021-66691645','-','-','SAAT_LPB'),(321,14,'MENTA01',' CV.Mentari','-','-','-','-','-','SAAT_LPB'),(322,15,'MITRA25',' CV.Mitra Tani Abadi Jaya','Nogosari','-','-','-','-','SAAT_LPB'),(323,16,'MULTI07',' CV.Multiagro Sarana Cemerlang','Jl. Perdana No. 53 Pontianak Selatan, KalBar','-','-','-','-','SAAT_LPB'),(324,17,'PRIMA01',' CV.Prima Agro Bumi','Malang','-','-','-','-','SAAT_LPB'),(325,18,'RESTU03',' CV.Restu Tani','Dsn. Kandang Rejo RT.03 RW.017, Ds. Sukorejo, Kec. Umbulsari','-','-','-','-','SAAT_LPB'),(326,19,'SARAN04',' CV.Sarana Tani Makmur','-','-','-','-','-','SAAT_LPB'),(327,20,'SEKAW01',' CV.Sekawan Tani Indonesia','Jln. Lengkong No. 27 Puger','-','-','-','-','SAAT_LPB'),(328,21,'SEMIC01',' CV.Semi','-','-','-','-','-','SAAT_LPB'),(329,22,'SINAR13',' CV.Sinar Agro Kimia Indonesia','Jl. Suryalaya IX No. 19A RT.08/RW.04 Kel. Cijagra, Kec. Lengkong','-','-','-','-','SAAT_LPB'),(330,23,'SURYA01',' CV.Surya Kencana Agrifarm','Jl. Dr. Sutomo III/89 Jember','0331 426788','0331 412210','-','-','SAAT_LPB'),(331,24,'SYNER01',' CV.Synergy Sedaya','Jl. Basuki Rahmad KM 2 Kota Madiun','-','-','-','-','SAAT_LPB'),(332,25,'TANIA05',' CV.Tani Abadi','Jl. Eyang Tirtapraja RT. 005 RW. 004, Pamanukan, Subang','-','-','-','-','SAAT_LPB'),(333,26,'TANIA04',' CV.Tani Abadi Borneo','Jl. Arteri Supadio Gg. Jutek RT.002 RW.001, Kubu Raya','-','-','-','-','SAAT_LPB'),(334,27,'TRISN01',' CV.Trisna','Jl. Soekarno Hatta 2 PO. Box 189','0354 671 999','0354 671 999','-','-','SAAT_LPB'),(335,28,'TUNAS08',' CV.Tunas Subur','-','-','-','-','-','SAAT_LPB'),(336,29,'UNIAG01',' CV.Uni Agro','-','-','-','-','-','SAAT_LPB'),(337,30,'DHARM01',' PT.Dharma Guna Wibawa','-','-','-','-','-','SAAT_LPB'),(338,31,'FAMIN01',' PT.FAM Indonesia','Ruko Perumahan Tamansari Persada A/15','+62 251 7541 709','+62 251 7541 709','-','-','SAAT_LPB'),(339,32,'INTIE01',' PT.Inti Everspring Indonesia','Plaza Sentral Lantai 5B, Jl. Jend. Sudirman No.47 RT.05/RW 04, Kel.Karet Semanggi, Kec.Setiabudi, Jakarta Selatan','021-57905245','021-57905244','-','-','SAAT_LPB'),(340,33,'NUSAP01',' PT.Nusa Palapa Gemilang','Jl. Raya Jemursari No. 15 ','-','-','-','-','SAAT_LPB'),(341,34,'PERDA01',' PT.Perdana Agro Mandiri','Medan','-','-','-','-','SAAT_LPB'),(342,35,'PIJAR01',' PT.Pijar Nusa Pasifik','Jl. Raya Jemursari No. 15','-','-','-','-','SAAT_LPB'),(343,36,'ABADI02',' PT.Abadi Nylon Rope & Fishing Net Manufacturing','Ruko Manyar Megah Indah Plaza Blok B 17-18, Jl. Ngagel Jaya Selatan','-','-','-','-','SAAT_LPB'),(344,37,'ACEBI01',' PT.Ace Bio Care','Jl. Angkasa Kav. B6, Blok D2','-','-','-','-','SAAT_LPB'),(345,38,'ADILM01',' PT.Adil Makmur Fajar','Jl. Kali besar barat No. 50 A ','021 6901885','021 6929717','-','-','SAAT_LPB'),(346,39,'ADVAN01',' PT.Advansia Indotani','BSD City, Golden Road C.27/48','-','-','-','-','SAAT_LPB'),(347,40,'ADVAN02',' PT.Advanta Seeds Indonesia','Jakarta','-','-','-','-','SAAT_LPB'),(348,41,'AGRIM01',' PT.Agri Makmur Pertiwi','Surabaya','-','-','-','-','SAAT_LPB'),(349,42,'AGRIC01',' PT.Agricon','Jl. Siliwangi no. 68','031 546 7312','031 532 1101','-','-','SAAT_LPB'),(350,43,'AGRIC02',' PT.Agriculture Constraction Indonesia','Jl. Siliwangi No 68, Lawang Gintung','0251-8313070','-','-','-','SAAT_LPB'),(351,44,'AGROD01',' PT.Agro Dynamics Indo','Jl. Pelita Raya I Blok F No 20 Kim Star, Tanjung Morawa B,','-','-','-','-','SAAT_LPB'),(352,45,'AGROG01',' PT.Agro Guna Makmur','-','-','-','-','-','SAAT_LPB'),(353,46,'AGROL02',' PT.Agro Lestari','-','-','-','-','-','SAAT_LPB'),(354,47,'AGRON01',' PT.Agro Natural Technology','The Prominance 38D No. 41','-','-','-','-','SAAT_LPB'),(355,48,'AGROI01',' PT.Agroiris Crop Protection Indonesia','-','-','-','-','-','SAAT_LPB'),(356,49,'AGROM01',' PT.Agromanna Jaya Lestari','Komplek Ruko Daan Mogot Baru Blok KJE No.39','-','-','-','-','SAAT_LPB'),(357,50,'AGROT01',' PT.Agrotech Pesticide Industry','Jakarta','-','-','-','-','SAAT_LPB'),(358,51,'ALISH01',' PT.Alishan Nusa Indah','Praban Wetan V/1','031 5316941','031 8288104','-','-','SAAT_LPB'),(359,52,'ARENA01',' PT.Arena Bio Agri','Bandung','-','-','-','-','SAAT_LPB'),(360,53,'ARYST01',' PT.Arysta Lifescience Tirta','Jl. Lengkong Kecil No. 46 Paledang Lengkong','022 422 1188','022 422 3377','-','-','SAAT_LPB'),(361,54,'ASIAG01',' PT.Asia Gala Kimia','-','-','-','-','-','SAAT_LPB'),(362,55,'JAGU01',' PT.Asian Hybrid Seeds T. I','Jl. Wolter Monginsidi No.26, Desa Rowo Indah,Ajung','0331-325566','-','-','-','SAAT_LPB'),(363,56,'ASIAN01',' PT.Asiana Chemicalindo Lestari','-','-','-','-','-','SAAT_LPB'),(364,57,'BASFI01',' PT.BASF Indonesia','-','-','-','-','-','SAAT_LPB'),(365,58,'BAYER01',' PT.Bayer Indonesia','Mid Plaza I Jl. Jend. Sudirman Kav. 10-11','021 570 3661','021 5790 7062','-','-','SAAT_LPB'),(366,59,'BEHNM01',' PT.Behn Meyer AgriCare','Taman Tekno Blok B No. 1 BSD Sektor XI','62-21-756 1000','62-21-756 1038','-','-','SAAT_LPB'),(367,60,'BEHNM02',' PT.Behn Meyer Chemicals','Taman Tekno BSD Blok B1 Sektor XI Setu','021 756 5000','021 7560860','-','-','SAAT_LPB'),(368,61,'BELIR01',' PT.Belirang Kalisari','-','-','-','-','-','SAAT_LPB'),(369,62,'BENIH01',' PT.Benih Citra Asia','Jl. Akmaludin No. 26 Po Box 26','0331 323216','0331 323603','-','-','SAAT_LPB'),(370,63,'BERSA01',' PT.Bersama Satu Teguh','-','-','-','-','-','SAAT_LPB'),(371,64,'BHUMI01',' PT.Bhumi Nastari Suasti','-','-','-','-','-','SAAT_LPB'),(372,65,'BINAG01',' PT.Bina Guna Kimia','Wisma Kodel Lt. 10 Jl. H. R. Rasuna Said Kav. B-4','021 522 2350','021 522 2365','-','-','SAAT_LPB'),(373,66,'BINAN01',' PT.Binangun Agro Lestari','KO. Ruko Mutiara Karawaci Blok F No. 11, RT 001 RW 003','-','-','-','-','SAAT_LPB'),(374,67,'BIOAG01',' PT.Bio Agritech Nusantara','-','-','-','-','-','SAAT_LPB'),(375,68,'BIOTE01',' PT.Biotek Saranatama','-','021-7315577','-','-','-','SAAT_LPB'),(376,69,'BIOTI01',' PT.Biotis Agrindo','-','-','-','-','-','SAAT_LPB'),(377,70,'BIOWO01',' PT.Bioworld Biosciencen ML','-','-','-','-','-','SAAT_LPB'),(378,71,'BRANI01',' PT.Branita Sandhini','Ruko Rungkut Megah Raya','-','-','-','-','SAAT_LPB'),(379,72,'CATUR01',' PT.Catur Agrodaya Mandiri','Gedung AIA Central Lt. 27, Jend. Sudirman Kav. 48-A, Karet Semanggi, Setiabudi, Jakarta Selatan, DKI Jakarta','021 252 3393','021 252 3394','-','-','SAAT_LPB'),(380,73,'CENTA01',' PT.Centa Brasindo Abadi','Intercon Plaza Blok A 4/27 Jl. Meruya Ilir','021 587 1880','021 586 8402','-','-','SAAT_LPB'),(381,74,'CHAND01',' PT.Chandra Asri Petrochemical Tbk','-','-','-','-','-','SAAT_LPB'),(382,75,'CORTE01',' PT.Corteva Agriscience Indonesia','-','-','-','-','-','SAAT_LPB'),(383,76,'CORTE02',' PT.Corteva Agriscience Seeds Indonesia','Gedung Cibis Nine Lt. 10, Cilandak Commercial Estate, Jl TB Simatupang No 2 RT 001 RW 005','-','-','-','-','SAAT_LPB'),(384,77,'DALZO01',' PT.Dalzon Chemicals Indonesia','-','-','-','-','-','SAAT_LPB'),(385,78,'DANKE01',' PT.Danken Indonesia','Central Park APL Tower 6th Floor T2','021-29339389','021-29339390','-','-','SAAT_LPB'),(386,79,'DELIS01',' PT.Deli Standart','Jakarta','-','-','-','-','SAAT_LPB'),(387,80,'DELTA01',' PT.Deltacipta Saranapromosi','-','-','-','-','-','SAAT_LPB'),(388,81,'DHARM03',' PT.Dharma Ayu Tani','-','-','-','-','-','SAAT_LPB'),(389,82,'DOWAG01',' PT.Dow Agro Sciences Ind','Wisma GKBI Lt. 20 Suite 2001 Jl. Jend. Sudirman No. 28','021 575 9332','021 572 7067','-','-','SAAT_LPB'),(390,83,'DUPON01',' PT.Dupont Agricultural Product Indonesia','Beltway Office Park Gedung A Lt 5 & 6, Jl. Ampera Raya No. 9-10','-','-','-','-','SAAT_LPB'),(391,84,'DYRIZ01',' PT.Dyriz Indonesia','-','-','-','-','-','SAAT_LPB'),(392,85,'EASTW01',' PT.East West Seed Indonesia','Purwakarta','-','-','-','-','SAAT_LPB'),(393,86,'ERATA01',' PT.Era Tani','Jl. Pinangsia Timur No. 2-R','021 624 3435','021 659 8509','-','-','SAAT_LPB'),(394,87,'ETONG01',' PT.Etong Chemical Indonesia','-','-','-','-','-','SAAT_LPB'),(395,88,'EXCEL01',' PT.Excel Meg Indo','Jl. Angkasa Kav. B6, Blok D2','-','-','-','-','SAAT_LPB'),(396,89,'EXIND01',' PT.Exindo Raharja Pratama','-','-','-','-','-','SAAT_LPB'),(397,90,'FARMC01',' PT.Farmco Kimia','Gedung Graha Pena, Unit 806','-','-','-','-','SAAT_LPB'),(398,91,'FMCAG01',' PT.FMC Agricultural Manufacturing','Gedung BEI Tower I Suite 1601','-','-','-','-','SAAT_LPB'),(399,92,'FORUM02',' PT.Forum Agro Sukses Timur','Jl. Majapahit AD-10','-','-','-','-','SAAT_LPB'),(400,93,'FORUM01',' PT.Forum Bintang Perkasa','Jl. Jemursari 236 Kav 7','031 849 0751','031 849 0752','-','-','SAAT_LPB'),(401,94,'GLOBA01',' PT.Global Agrotech','Jl. Raya Kamal-Lingkar Luar-Taman Palem Lestari Blok C5/30','-','-','-','-','SAAT_LPB'),(402,95,'GOLDE01',' PT.Golden Agin I','-','-','-','-','-','SAAT_LPB'),(403,96,'GOLDE02',' PT.Golden Planter Indonesia','Jl. Malabar A/09 Ruko Mas Naga','021 8853661','-','-','-','SAAT_LPB'),(404,97,'GREEN01',' PT.Green Apple Indonesia','Menara Imperium 20th Floor, Suite C','021 83792563','021 83792782','-','-','SAAT_LPB'),(405,98,'GREEN02',' PT.Greentech International','Jl. Kebon Sirih Barat No. 3, Kel. Kebon Sirih, Kec. Menteng, Kota Adiministrasi','-','-','-','-','SAAT_LPB'),(406,99,'HEXTA03',' PT.Hextar Chemical Indonesia','-','-','-','-','-','SAAT_LPB'),(407,100,'HEXTA01',' PT.Hextar Fertilizer Indonesia','Surabaya','031 398 9436','-','-','-','SAAT_LPB'),(408,101,'HEXTA02',' PT.Hextar Seed Indonesia','Jl. Batu Ceper No. 87A','-','-','-','-','SAAT_LPB'),(409,102,'IMTAS01',' PT.Imta Sukses Abadi','-','-','-','-','-','SAAT_LPB'),(410,103,'INDAG01',' PT.Indagro','Jakarta','-','-','-','-','SAAT_LPB'),(411,104,'INDOA01',' PT.Indo Acidatama Tbk','Rukan Artha Gading Niaga Blok E No. 2, Kelapa Gading Barat','-','-','-','-','SAAT_LPB'),(412,105,'INDOG01',' PT.Indo Global Trade','-','-','-','-','-','SAAT_LPB'),(413,106,'INDOI01',' PT.Indoin Business Group','Palma One Building, 7th FL, Suite 718','-','-','-','-','SAAT_LPB'),(414,107,'INDOT02',' PT.Indotani','-','-','-','-','-','SAAT_LPB'),(415,108,'INKOS01',' PT.Inko Seed Makmur','Bandung','-','-','-','-','SAAT_LPB'),(416,109,'INTER01',' PT.Inter Agro Indonesia','-','-','-','-','-','SAAT_LPB'),(417,110,'JAFRA01',' PT.Jafran Indonesia','Jl. Doho Blok II/3 Perum Bukit Permai RT.004 RW.029','-','-','-','-','SAAT_LPB'),(418,111,'JAVAK01',' PT.Java Karlos Indonesia','Jl. Zentana No. 88 Ngijo,Karangploso-Malang','-','-','-','-','SAAT_LPB'),(419,112,'JAVAS01',' PT.Java Seeds Indonesia','Perkantoran Kencana Niaga','021 5858877','021 5858834','-','-','SAAT_LPB'),(420,113,'JAWAA01',' PT.Jawa Agrindo Internasional','-','-','-','-','-','SAAT_LPB'),(421,114,'JOHNN01',' PT.Johnny Jaya Makmur','Jl. Agung Utara I Blok A2 No. 28','021 65307518','021 65307517','-','-','SAAT_LPB'),(422,115,'KALAT01',' PT.Kalatham','Jakarta','-','-','-','-','SAAT_LPB'),(423,116,'KARIS04',' PT.Karisma Indoagro Universal','Imam Bonjol No. 45','-','-','-','-','SAAT_LPB'),(424,117,'KARUN03',' PT.Karunia Sukses Utama','-','-','-','-','-','SAAT_LPB'),(425,118,'KENSO01',' PT.Kenso Indonesia','-','-','-','-','-','SAAT_LPB'),(426,119,'KERTO01',' PT.Kertopaten Kencana','Jl. Ambengan No. 20','031 3762888','031 3718436','-','-','SAAT_LPB'),(427,120,'KORE01',' PT.Koreana Seed Indonesia','Dsn. Bendorejo Tawang Wates ','0354-442614','0354-442533','-','-','SAAT_LPB'),(428,121,'KRIST01',' PT.Kristalindo Karunia Internasional','Kelapa Puan Raya Blok CA No. 15 Gading Serpong','-','-','-','-','SAAT_LPB'),(429,122,'LANGG02',' PT.Langgeng Mustika Chemindo','-','-','-','-','-','SAAT_LPB'),(430,123,'LEMSI01',' PT.Lemsi Triguna Abadi','-','-','-','-','-','SAAT_LPB'),(431,124,'MAJUM01',' PT.Maju Makmur Utomo','Jl. Agung Utara I Blok A2, No. 28 Sunter Agung Podomoro Jakarta Utara- 14350','021-65307518','-','-','-','SAAT_LPB'),(432,125,'MANUN03',' PT.Manunggal Alam Sentosa','Balung','-','-','-','-','SAAT_LPB'),(433,126,'MESTI02',' PT.Mest Indonesiy','Jl. Tengku Amir Hamzah No 2 ( Simpang Karya )','-','-','-','-','SAAT_LPB'),(434,127,'MESTI01',' PT.Mestika Karunia Utama','-','-','-','-','-','SAAT_LPB'),(435,128,'MIOCH01',' PT.Miochem Winner Indonesia','-','-','-','-','-','SAAT_LPB'),(436,129,'MIRAD',' PT.Mirado Abadi','Jl. Raya Arjuna 148-B','-','-','-','-','SAAT_LPB'),(437,130,'MITOK01',' PT.Mitoku Sukses Makmur','-','-','-','-','-','SAAT_LPB'),(438,131,'MITRA26',' PT.Mitra Artha Sejati','Komp. Griya Cikotra Blok E 1, Cikotra','-','-','-','-','SAAT_LPB'),(439,132,'MITRA09',' PT.Mitra Indotani Abadi','Jl. Semeru No. 89 RT 001 RW 004 Ajung','-','-','-','-','SAAT_LPB'),(440,133,'MITRA01',' PT.Mitra Kreasi Dharma','Wisma UIC Lt. 4 Jl. Jend. Gatot Subroto 6-7','031 329 8150','031 329 8150','-','-','SAAT_LPB'),(441,134,'MUKTI01',' PT.Mukti Jaya Agro','Jl. Patriot 8/11 RT/RW 05/12','-','-','-','-','SAAT_LPB'),(442,135,'MULTI05',' PT.Multi Niaga Nusantara Indonesia','Soho Pancoran, Tower Splendor','-','-','-','-','SAAT_LPB'),(443,136,'MULTI04',' PT.Multidaya Putra Sejahtera','Jl. Raya Meduran No. 153, Manyar','-','-','-','-','SAAT_LPB'),(444,137,'MURNI01',' PT.Murni Mapan Makmur','Jl. Raya Purwosari km 2,8','-','-','-','-','SAAT_LPB'),(445,138,'MUTUP01',' PT.Mutu Prima Sejati','-','0354-683 631','-','-','-','SAAT_LPB'),(446,139,'NATHA01',' PT.Nathani Indonesia','Perancis Raya No. 188 Tangerang','-','-','-','-','SAAT_LPB'),(447,140,'NUFAR01',' PT.Nufarm Indonesia','Plaza Aminta SUite 802, 8th Floor','021 7590 4844','021 7590 4846','-','-','SAAT_LPB'),(448,141,'NUSAM01',' PT.Nusa Mandiri Utama','Mega Plaza Building 3rd Floor','-','-','-','-','SAAT_LPB'),(449,142,'OATMI01',' PT.Oat Mitoku Agrio','-','-','-','-','-','SAAT_LPB'),(450,143,'ORIEN01',' PT.Oriental Seed Indonesia','Dsn. Kamal RT02 RW 04 Pagersari, Mungkid','0293-782450','0293-782436','-','-','SAAT_LPB'),(451,144,'PANEN03',' PT.Panen Agro Perkasa Indonesia','-','-','-','-','-','SAAT_LPB'),(452,145,'PERSA01',' PT.Persada Agro Sukses','-','-','-','-','-','SAAT_LPB'),(453,146,'PETRO03',' PT.Petrokimia Gresik','Jl. A. Yani','-','-','-','-','SAAT_LPB'),(454,147,'PETRO01',' PT.Petrokimia Kayaku','Jl. Jend A Yani','031 3981815','031 3975979','-','-','SAAT_LPB'),(455,148,'PETRO02',' PT.Petrosida Gresik','Jl. Ahmad Yani ','031 398 7909','031 398 2761','-','-','SAAT_LPB'),(456,149,'PLANT01',' PT.Plant Power Seed','-','-','-','-','-','SAAT_LPB'),(457,150,'PRIMA02',' PT.Prima Jaya','Jl. H. Agus Salim 141','0351 451 898','-','-','-','SAAT_LPB'),(458,151,'PRIMA03',' PT.Prima Karya Berjaya','Jl. Jembatan Dua Raya No. 11-I','021 6693759','021 6695965','-','-','SAAT_LPB'),(459,152,'PUPUK01',' PT.Pupuk Kaltim','-','-','-','-','-','SAAT_LPB'),(460,153,'PUPUK02',' PT.Pupuk Kujang','Jl. Jend. A. Yani No. 39 Cikampek','-','-','-','-','SAAT_LPB'),(461,154,'RABAN01',' PT.Rabana Agro Resources','-','-','-','-','-','SAAT_LPB'),(462,155,'RAGAM01',' PT.Ragam Mandiri','Jl. Tri Dharma No. 6','031 398 7323','031 398 5323','-','-','SAAT_LPB'),(463,156,'RAJAP01',' PT.Raja Pilar Agrotama','Yogyakarta','-','-','-','-','SAAT_LPB'),(464,157,'REJEK04',' PT.Rejeki Indo Agrotec','-','-','-','-','-','SAAT_LPB'),(465,158,'ROLIM01',' PT.Rolimex Kimia Nusamas','-','-','-','-','-','SAAT_LPB'),(466,159,'ROTAM01',' PT.Rotam Indonesia','Jl. HR Rasuna Said, Kav. C-17, Kuningan','-','-','-','-','SAAT_LPB'),(467,160,'ROYAL01',' PT.Royal Agro Indonesia','Menara 165, 12A Floor, Unit B','021 29406633','021 29406634','-','-','SAAT_LPB'),(468,161,'SAFEC01',' PT.Safe Chemical Indonesia','-','-','-','-','-','SAAT_LPB'),(469,162,'SANIT01',' PT.Sanitas','Jl. Yos Sudarso 43','0231 221 585','0231 204 562','-','-','SAAT_LPB'),(470,163,'SANLE01',' PT.Sanlex Malindo','-','-','-','-','-','SAAT_LPB'),(471,164,'SANTA02',' PT.Santani Agro Perkasa','-','-','-','-','-','SAAT_LPB'),(472,165,'SANTA01',' PT.Santani Sejahtera','-','-','-','-','-','SAAT_LPB'),(473,166,'SAPRO03',' PT.Saprotan Utama Nusantara','Bangkong Plaza C-7','-','-','-','-','SAAT_LPB'),(474,167,'SARAN08',' PT.Sarana Tani Indonesia Makmur','-','-','-','-','-','SAAT_LPB'),(475,168,'SARIB01',' PT.Sari Benih Unggul','Jl Raya Jemursari 79','031 849 6206','031 849 6009','-','-','SAAT_LPB'),(476,169,'SARIK01',' PT.Sari Kimia Unggul','Jl. Raya Jemursari 79','031 849 6206','031 849 6009','-','-','SAAT_LPB'),(477,170,'SARIK02',' PT.Sari Kresna Kimia','Jl Biak 1/B1','021 6336338','021 6326586','-','-','SAAT_LPB'),(478,171,'SATYA01',' PT.Satya Agro Indonesia','Komplek Semen Merah Putih Blok A No. 11','021-82732083','021-82732082','-','-','SAAT_LPB'),(479,172,'SELEC01',' PT.Selectani Hortikultur','-','-','-','-','-','SAAT_LPB'),(480,173,'SENTA01',' PT.Sentana Adidaya Pratama','Gresik','-','-','-','-','SAAT_LPB'),(481,174,'SHRIR01',' PT.Shriram Seed Indonesia','-','-','-','-','-','SAAT_LPB'),(482,175,'SINAM01',' PT.Sinamyang Indonesia','Floor 9 Suite A Perwata Tower','-','-','-','-','SAAT_LPB'),(483,176,'SINAR01',' PT.Sinar General Industries','Jl. Modern Industri XII No. 3 Kawasan Industri Modern Cikande, Barengkok, Kibin Kab. Serang-Banten 42185','0812-1208-9231','-','evi@pt-sgi.com','-','SAAT_LPB'),(484,177,'SINON01',' PT.Sinon Indonesia','-','-','-','-','-','SAAT_LPB'),(485,178,'STARM01',' PT.Star Metal Ware Industry','Jl. Kebayoran Lama, Gg. Kemandoran V/11','021 5332070','-','-','-','SAAT_LPB'),(486,179,'SUMBE01',' PT.Sumber Makmur Agrikultur Indonesia','Jl. Prof. Moh Yamin No. 53 Kav. 10-11','0341-322607','0341-326982','-','-','SAAT_LPB'),(487,180,'SUMMA01',' PT.Summa Agro Tech Perkasa','Nusa Loka, Sektor 14-15','-','-','-','-','SAAT_LPB'),(488,181,'SURAB01',' PT.Surabaya Perdana Rotopack','Jl. Tambak Sawah No. 19 Waru','-','-','-','-','SAAT_LPB'),(489,182,'SURYA03',' PT.Surya Berkah Plastindo','Jl. Raya Serang KM. 60 Kawasan Industri Pancatama KAv. 48','0254 400384','-','-','-','SAAT_LPB'),(490,183,'SURYA02',' PT.Surya Mandiri Sejahtera','Taman Ratu Indah C1 No. 37 Jakarta 11510','021-5651207','021-5651207/ 061-7864034','-','-','SAAT_LPB'),(491,184,'SYNGE01',' PT.Syngenta Indonesia','Gedung CIBIS Nine Lt. 6 Unit C#G, Jl TB Simatupang No. 2 RT 001 RW 005','021 3042 1000','021 8068 2838','-','-','SAAT_LPB'),(492,185,'SYNGE02',' PT.Syngenta Seed','Gedung CIBIS Nine Lt. 6 Unit C#G, Jl TB Simatupang No. 2 RT 001 RW 005','021 3042 1000','021 8068 2838','-','-','SAAT_LPB'),(493,186,'SYUKU01',' PT.Syukur Jamin Mulia','Komplek Cemara Hijau Blok FF No. 17','-','-','-','-','SAAT_LPB'),(494,187,'TAKII01',' PT.TakII Seed','-','-','-','-','-','SAAT_LPB'),(495,188,'TAKIR01',' PT.Takiron Indonesia','Pasuruan','0343 659060','0343 659063','-','-','SAAT_LPB'),(496,189,'TANIM27',' PT.Tani Mas Subur','Sidoarjo','-','-','-','-','SAAT_LPB'),(497,190,'TANIN01',' PT.Tanindo Intertraco','Jl Raya Surabaya Mojokerto KM 19','031 7882528','031 7871131','-','-','SAAT_LPB'),(498,191,'TIARA01',' PT.Tiara Buana Mandiri','Jl. Jalur Sutra Barat No. 17 Alam Sutra','021 378 28376','-','-','-','SAAT_LPB'),(499,192,'TIGAM01',' PT.Tiga Muara Emas Makmur','Jl. Muara Karang Raya Blok Z 4 Selatan No. 22-23 RT.001 RW.003','021-66606247','021-66691645','-','-','SAAT_LPB'),(500,193,'TIRTA03',' PT.Tirta Agung Plastik','-','-','-','-','-','SAAT_LPB'),(501,194,'TOMAN01',' PT.Tomang Plastindo Utama','Jakarta','-','-','-','-','SAAT_LPB'),(502,195,'TRIUS01',' PT.Tri Usaha Sejahtera Pratama','Jl. Raya Solo - Sragen, Km 21.2','-','-','-','-','SAAT_LPB'),(503,196,'TRIDA01',' PT.Trida Kimia Sakti','Jl. Tiang Bendera IV Selatan No. 17 - 19','021 6900138','021 6909630','-','-','SAAT_LPB'),(504,197,'TRIMA01',' PT.Trimarga Nusantara Indonesia','-','-','-','-','-','SAAT_LPB'),(505,198,'UTOMO01',' PT.Utomo Utomo','Jl. Sunter Paradise Raya 2 Blok F-21 No. C-27','-','-','-','-','SAAT_LPB'),(506,199,'WAHAN02',' PT.Wahana Inti Selaras','Jl. MT Haryono Kav. 8 Bidara Cina, Jatinegara','-','-','-','-','SAAT_LPB'),(507,200,'WAHAN01',' PT.Wahana Pundhi Karsa Abadi','Jl. Pahlawan 5 Mayang ','0331 592 818','-','-','-','SAAT_LPB'),(508,201,'WILMA01',' PT.Wilmar Chemical Indonesia','Multivision Tower Lt. 12, Jl. Kuningan Mulia Kav. IX-B','-','-','-','-','SAAT_LPB'),(509,202,'WONDER01',' PT.Wonderindo Pharmatama','-','-','-','-','-','SAAT_LPB'),(510,203,'YASID01',' PT.Yasida Makmur Abadi','-','-','-','-','-','SAAT_LPB'),(511,204,'ZEENE01',' PT.Zeenex Agroscience Indonesia','HR Rasuna Said Kav. 62','-','-','-','-','SAAT_LPB'),(512,205,'ZENIT01',' PT.Zenith Cropsciences Indonesia','18 Office Park Lt. 22 Unit EFG','-','-','-','-','SAAT_LPB'),(513,206,'DELTR01',' PT/ Sanitas.Deltragro Mulia Sejati','-','-','-','-','-','SAAT_LPB'),(514,207,'BISII01',' Tbk.Bisi International','Jl. Surabaya Mojokerto KM 19,','-','-','-','-','SAAT_LPB'),(515,208,'KELUD01',' UD.Kelud Jaya','Mojokerto','-','-','-','-','SAAT_LPB'),(516,209,'WIDJA01',' UD.Widjaya','Jl. Kalijudan No. 47.49','031 389 6476','-','-','-','SAAT_LPB'),(517,210,'AGRIM02','Agrimas Citra Mandiri','Ruko Sentra Taman Gapura G-16','-','-','-','-','SAAT_LPB'),(518,211,'AGROS03','Agro Sejahtera Indonesia','Jakarta','-','-','-','-','SAAT_LPB'),(519,212,'ANANG01','Anang Catur','Jember','-','-','-','-','SAAT_LPB'),(520,213,'ANMDE01','ANM/Dermawan','Jakarta','-','-','-','-','SAAT_LPB'),(521,214,'APPOL01','Appolo Star Plastik','Malang','-','-','-','-','SAAT_LPB'),(522,215,'AURAS01','Aura Seed','Kediri','-','-','-','-','SAAT_LPB'),(523,216,'CATUR03','Catur Manunggal Jaya Abadi','-','-','-','-','-','SAAT_LPB'),(524,217,'DITYA01','Ditya Chemindo','Kediri','-','-','-','-','SAAT_LPB'),(525,218,'GADAS01','Gada Sakti Nusantara Bahari','-','-','-','-','-','SAAT_LPB'),(526,219,'JUNHO01','Jun Hok','-','(031) 3545828','-','-','-','SAAT_LPB'),(527,220,'KNOWY01','Know You Seeds','-','-','-','-','-','SAAT_LPB'),(528,221,'LANGG03','Langgeng Jaya Megabox','Jl. Kepatihan Industri ,Desa Gempol kurung','25100080271','-','-','-','SAAT_LPB'),(529,222,'LILIS01','Lili Somantry','Jl. Raya Pangalengan No. 14 Pangalengan','022-423 3155','-','-','-','SAAT_LPB'),(530,223,'MAKMU03','Makmur Sejahtera Nusantara','-','-','-','-','-','SAAT_LPB'),(531,224,'NUNTU01','Nuntun Tani','AKBP %R. Agil Kumadya ( Perum Jati Indah ) No. 121-122','0291 434 856','-','-','-','SAAT_LPB'),(532,225,'PERTA01','Pertamina','-','-','-','-','-','SAAT_LPB'),(533,226,'PUTRA05','Putra Sejati Persada','-','-','-','-','-','SAAT_LPB'),(534,227,'REJEK01','Rejeki Plas','Surabaya','-','-','-','-','SAAT_LPB'),(535,228,'SARAN01','Sarana Agro Lestari','Probolinggo','-','-','-','-','SAAT_LPB'),(536,229,'SONGG03','Songgolangit Persada','-','-','-','-','-','SAAT_LPB'),(537,230,'SUKOT01','Suko Tani','Jl. Balung, Ds. Sukorejo, Kec. Bangsalsari','-','-','-','-','SAAT_LPB'),(538,231,'TANIM01','CV Tani Murni Paskal','-','-','-','-','-','SAAT_LPB'),(539,232,'TUNAS04','Tunas Subur','Jl. Wolter Mongensidi 18','-','-','-','-','SAAT_LPB'),(540,233,'WINON01','PT Winon International','','','','','-','SAAT_LPB'),(541,234,'TUNAS05','Tunas Harapan Murni, PT','Tangerang Selatan','','','','','SAAT_LPB'),(542,235,'SONGG02','Songgolangit Persada - Surabaya','Surabaya','','','','','SAAT_LPB'),(543,236,'SONGG01','Songgolangit Persada - Denpasar','Denpasar','','','','','SAAT_LPB'),(544,237,'KHARI01','CV Kharisma Eka Putra','Jl. Mayor Unus No. 18 Punduhan RT 005 RW 001, Jogonegoro - Mertoyudan - Magelang 56172','0293-3215959','','','','SAAT_LPB'),(545,238,'ANUGE01','Anugerah Agro Mandiri, PT','Jl. Muncar No. 228 RT 003 RW 009 Kebaman Srono, Banyuwangi','','','','','SAAT_LPB'),(546,239,'SINER01','Sinergi Chem Indonesia, PT','','','','','','SAAT_LPB'),(547,240,'ALPHA01','Alphagrow, PT','','','','','','SAAT_LPB'),(548,241,'SURYA05','Surya Manunggal Agro Sejati, PT','Surabaya','','','','','SAAT_LPB'),(549,242,'BAS01','Basindo, PT','','','','ptbasindo@yahoo.com','','SAAT_LPB'),(550,243,'BERB01','Berbak Agro Sejati, PT','Sunrise Bizpark,\r\nJalan SS. C.51 -52 Kel. Kuta Jaya, Kec. Pasar Kemis\r\nTangerang-Banten','','','ptbasindo@yahoo.com','','SAAT_LPB'),(551,244,'SEAGR01','Sea Grow Indonesia, PT','Jl. Semeru 102, Sumbersari - Jember','','','','','SAAT_LPB'),(552,245,'QNUSA01','Nusa Palapa Gemilang, PT','Jl. Raya Daendeles Km. 56, Desa Banyutengah, Kecamatan Panceng, Kabupaten Gresik','031-3940440','031-3940440','corporatesecretary@ptnpg.com','','SAAT_LPB'),(553,246,'JAYA01','Jaya Tani','Sukamandi, Subang-Jawa Barat','','','Vyalie17@gmail.com','','SAAT_LPB'),(554,247,'UPLIN01','UPL Indonesia, PT','Gedung AIA Central Lt. 27, Jend. Sudirman Kav. 48-A, Karet Semanggi, Setiabudi, Jakarta Selatan, DKI Jakarta','','','','','SAAT_LPB'),(555,248,'INDOF01','PT. Indofert Subur Utama','','','','','','SAAT_LPB'),(556,249,'TEGUH03','PT. Teguh Satyakarsa','Jakarta','','','','','SAAT_LPB'),(557,250,'RIZKY01','CV.Rizky Jaya','Magetan','','','','','SAAT_LPB'),(558,251,'BERKA01','Berkah Tani Mukti, PT','','','','','','SAAT_LPB'),(559,252,'MEGA01','CV. Mega Jaya Semesta','Tasikmalaya','','','Megajayasemesta16@gmail.com','','SAAT_LPB'),(560,253,'SUMAN01','Sumans Mandiri Sejahtera, PT','Bogor','(0251)-8326750','(0251)-8326750','','','SAAT_LPB'),(561,254,'BAY01','Bayer Seeds Indonesia, PT','Mid Plaza I Jl. Jend. Sudirman Kav. 10-11','021 570 3661','','','','SAAT_LPB'),(562,255,'QTMM','PT. Tanaman Makmur Mandiri','Jl. DR. Ide Anak Agung Gde Agung Kav.E.1.2 No. 1&2 Jakarta-12950','','','info@tmmindo.com','','SAAT_LPB'),(563,256,'CV. Nuralifa Berniaga','','Mekarjati No. 96 RT.003 RW.005 Kel. Pair Biru Kec. Cibiru Kota Bandung, Jawa Barat','','','','','SAAT_LPB'),(564,257,'NUR01','CV. Nuralifa Berniaga','Mekarjati No. 96 RT. 003 RW. 005 Kel. Pasirbiru Kec. Pasirbiru Kota Bandung Jawa Barat','','','','','SAAT_LPB'),(565,258,'','Culture Agritech Interzona, PT','Purimas jl legian paradise H 10-11 gunung anyar, gunung anyar, kota  surabaya','','','','','SAAT_LPB'),(566,259,'CULTU01','Culture Agritech Interzona','Purimas jl legian paradise H 10-11 gunung anyar, gunung anyar, kota  surabaya','','','','','SAAT_LPB'),(567,260,'AGROR01','Agrorisen Indomakmur Cemerlang, PT','Jl. Raya Mojosari Trawas KM3.99, Pungging, Mojokerto','','','','','SAAT_LPB'),(568,261,'EDYKI01','Edy Kia','','','','','','SAAT_LPB'),(569,262,'RESTU04','RESTU AGROPRO JAYAMAS, PT','','','','','','SAAT_LPB'),(570,263,'REST01','Restu Agropro Jayamas, PT','JALAN PERMATA HIJAU CC 123 NOMOR 07, Kel. Kuningan, Kec. Semarang Utara, Kota Semarang, Provinsi Jawa Tengah 50176','0812-3453-7772','','yudha_hermawanto@restusejati.com','','SAAT_LPB'),(571,264,'SAF03','Safeeko Bio Indonesia, PT','My Republic Plaza, Wing A, Zona 6, Green Office Park. Jl. Bsd Grand Boulevard, Bsd City, Desa/Kelurahan Sampora, Kec. Cisauk, Kab. Tangerang, Provinsi Banten, 15345','','','','','SAAT_LPB'),(572,265,'SAF04','PT. Safeeko Bio Indonesia','My Republic Plaza, Wing A, Zona 6, Green Office Park. Jl. Bsd Grand Boulevard, Bsd City, Desa/Kelurahan Sampora, Kec. Cisauk, Kab. Tangerang, Provinsi Banten, 15345','','','','','SAAT_LPB'),(573,266,'SERIB01','PT. Seribu Bintang Utama','Jl. Bagawanta Bhari No. 11, Kediri','+62 812-3177-7999','','','','SAAT_LPB'),(574,267,'ALFA02','PT. Alfabeta Agrochemical','Bekasi','','','','','SAAT_LPB'),(575,268,'ADIKA01','Adi Karya Mandiri','Sukowati, Banjarwati, Kec. Paciran, Lamongan','','','','','SAAT_LPB'),(576,269,'NUSAN01','PT. Nusantara Pertanian Indonesia','Jakarta','','','','','SAAT_LPB'),(577,270,'SUBUR04','Subur Tani Agro Raya Sejahtera, CV','Jl. Ahmad Yani No. 21 GG-HH Komp. 21 Binjai Kota','','','','','SAAT_LPB'),(578,271,'SENTR02','Sentral Tani Nusantara, PT','Sunrise Bizpark Jalan SS. No. A.18. Kuta Jaya, Kec. Pasar Kemis Tangerang-Banten','0812-7407-8666','','sthpestisida@gmail.com','','SAAT_LPB'),(579,272,'SUBUR01','Subur Makmur','Ponorogo','','','','','SAAT_LPB'),(580,273,'SUBUR01','Subur Makmur, CV','Jl. S. Sukowati Km. 3 Desa. Japan Kec. Babadan-Ponorogo','0352-487589','','cv.suburmakmur.po@gmail.com','','SAAT_LPB'),(581,274,'CULT01','Culture Agritech Interzona, PT','Surabaya','','','','','SAAT_LPB'),(582,275,'SAKAS01','Sakasaki Indonesia, CV','Jl. Teuku Umar Gang IV Mangunjiwan 59515 Demak-Jawa Tengah','(0291) 6904320','','sakasakiindonesia.office@gmail.com','','SAAT_LPB'),(583,276,'PUPUK03','Pupuk Karya Polowijo, PT','Jalan Deandles, KM 32, Sidayu - Gresik 61153','0812-9610-0808','','susi.mega@polowijogosari.co.id','','SAAT_TERJUAL'),(584,277,'PETAN03','Petani Panen Makmur, PT','Jl. Cempaka Blok F 18 No. 05 Delta Silicon III Lippo Cikarang, Bekasi, Indonesia','','','','','SAAT_LPB'),(585,278,'','PT Zinon Agro Indonesia','','','','','','SAAT_LPB'),(586,279,'ZINO01','PT Zinon Agro Indonesia','','','','','','SAAT_LPB'),(587,280,'TANGG01','Tangguh Agro Nusa Indonesia, PT','Jl. Raya Cipatik-Soreang RT.001/RW.004, Desa Kopo, Kec. Kutawaringin,Kab. Bandung – Jawa Barat, 40911','081336081183','','herupamungkas0105@gmail.com','','SAAT_LPB'),(588,281,'BAHTE01','Bahtera Boniaga Lestari, PT','Jl. Helvetia Raya No. 38, Helvetia Medan','081360223254','(061) 8441427','bahtera.boniaga@gmail.com','','SAAT_LPB'),(589,282,'JJMIN01','JJM Indonesia, PT',' Jakarta','','','','','SAAT_LPB'),(590,283,'ATHA01','Athagrow, PT','','','','athagrow01@gmail.com','','SAAT_LPB'),(591,284,'LAUTA01','Lautan Luas, PT','Ruko Ambengan Plaza B35-B37\r\nJl. Ngemplak no 30, Surabaya','031-5319635-37','','www.lautan-luas.com','','SAAT_LPB'),(592,285,'DUNIA02','Dunia Kimia Jaya, PT','Jl. Raya Sukomulyo No.Km 24, Pongangan Krajan, Pongangan, Kec. Manyar, Kabupaten Gresik, Jawa Timur 61151','','','','','SAAT_LPB'),(593,286,'WELLI01','Well Indonesia Duta Agriculture, PT','Pondok Blimbing Indah Blok J-2 No. 18 Cluester Taman Tirta Araya, Blimbing, Malang','','','','','SAAT_LPB'),(594,287,'SAPRO02','Saprotan Agro Makmur, CV','Semarang','','','','','SAAT_LPB'),(595,288,'FAJA04','Fajar Tani Makmur, CV','Jember','','','fajartani05@gmail.com','','SAAT_LPB'),(596,289,'STELL01','Stellar Agri Indonesia, PT','Gedung Graha Surveyor \r\nIndonesia Lt. 15, Jl. Gatot Subroto\r\nSetiabudi Kota Adm. Jakarta Selatan','','','Info@stellaragri.com,Ashutoshjuyal@stellaragri.com','','SAAT_LPB'),(597,290,'QPRIMA09','Prima Agro Tech, PT','Jakarta','','','','','SAAT_LPB'),(598,291,'CHAMP01','Champion, PT','','','','','','SAAT_LPB'),(599,292,'CHAMP01','PT. Champion Agrochemicals Indonesia','Plaza Aminta 3rd Floor, Suite 303 Jl. TB. Simatupang Kav 10, Jakarta Selatan 12310 ','','','pt.championagrochemicals@gmail.com','','SAAT_LPB'),(600,293,'BERKA01','Berkah Istana Seed, CV','Perum Istana Tegal Besar Cluster Singosari No. Y1-Jember','','','','','SAAT_LPB'),(601,294,'BERKA02','Berkah Istana Seed, CV','Perum Istana Tegal Besar Cluster Singosari No. Y1-Jember','','','','','SAAT_LPB'),(602,295,'UNICH01','Unichem Malindo Raya, PT','Jakarta','','','','','SAAT_LPB'),(603,296,'SUMBE35','Sumber Tani','Gringing-Kediri','','','','','SAAT_LPB'),(604,297,'ARTHA06','Artha Prima Humatindo, PT','','','','','','SAAT_LPB'),(605,298,'BUMIB01','Bumi Biru Utama, PT','Eiffel Ofice Tower Lt. 19 S No. 5 Jl. Pantai Indah Kapuk - Jakarta Utara','','','','','SAAT_LPB'),(606,299,'BUMIB010','Bumi Biru Utama, PT','Eiffel Office Tower Lt.19 S No. 5\r\nJl. Pantai Indah Kapuk','','','','','SAAT_LPB'),(607,300,'INAGR01','Inagri Jaya Multi Niaga, PT','','','','','','SAAT_LPB'),(608,301,'DGW01','DGW, PT','','','','','','SAAT_LPB'),(609,302,'SINAR22','Sinar Hidup Satwa, PT','Jakarta','','','','','SAAT_LPB'),(610,303,'SEMES01','Semesta Alam Sejati, PT','Banten','','','','','SAAT_LPB'),(611,304,'KINGA01','KingAgroot Biotechnology, PT','Plaza Aminta, Suite 802, 7th Floor Jl. Let. Jend. TB Simatupang Kav. 10 Jakarta','','','','','SAAT_LPB'),(612,305,'KINGA01','KingAgroot Biotechnology Indonesia, PT','Plaza Aminta, Suite 802, 7th Floor Jl. Let. Jend. TB Simatupang Kav. 10 Jakarta','','','','','SAAT_LPB'),(613,306,'KINGA02','KingAgroot Biotechnology Indonesia, PT','Plaza Aminta, Suite 802, 7th Floor Jl. Let. Jend. TB Simatupang Kav. 10 Jakarta','','','','','SAAT_LPB'),(614,307,'ASIAN02','Asiana Chemicalindo Lestari, PT (Kalsel)','','','','','','SAAT_LPB');
/*!40000 ALTER TABLE `tbpo_suplier` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tb_pre_po`
--

DROP TABLE IF EXISTS `tb_pre_po`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tb_pre_po` (
  `id_pre_po` int(11) NOT NULL,
  `no_po` text NOT NULL,
  `kd_po` varchar(50) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_suplier` varchar(35) NOT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `satuan` text NOT NULL,
  `qty` int(11) NOT NULL,
  `hrg_satuan` int(11) NOT NULL,
  `harga_total` int(11) NOT NULL,
  `status` int(11) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_pre_po`
--

LOCK TABLES `tb_pre_po` WRITE;
/*!40000 ALTER TABLE `tb_pre_po` DISABLE KEYS */;
/*!40000 ALTER TABLE `tb_pre_po` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tb_pre_po_diskon_history`
--

DROP TABLE IF EXISTS `tb_pre_po_diskon_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tb_pre_po_diskon_history` (
  `id` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `id_diskon_source` int(11) DEFAULT NULL,
  `kd_suplier` varchar(35) DEFAULT NULL,
  `no_po` varchar(255) DEFAULT NULL,
  `tgl_transaksi` varchar(25) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `nominal` double NOT NULL DEFAULT 0,
  `source_payload` text DEFAULT NULL,
  `synced_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_pre_po_diskon_history`
--

LOCK TABLES `tb_pre_po_diskon_history` WRITE;
/*!40000 ALTER TABLE `tb_pre_po_diskon_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `tb_pre_po_diskon_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tb_pre_po_invoice_adjustment`
--

DROP TABLE IF EXISTS `tb_pre_po_invoice_adjustment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tb_pre_po_invoice_adjustment` (
  `id` int(11) NOT NULL,
  `no_po` varchar(255) DEFAULT NULL,
  `kd_po` varchar(255) NOT NULL,
  `tgl_transaksi` varchar(25) DEFAULT NULL,
  `kd_suplier` varchar(35) DEFAULT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `qty` double NOT NULL DEFAULT 0,
  `harga_satuan` double NOT NULL DEFAULT 0,
  `harga` double NOT NULL DEFAULT 0,
  `harga_diskon` double NOT NULL DEFAULT 0,
  `total_harga` double NOT NULL DEFAULT 0,
  `total_harga_diskon` double NOT NULL DEFAULT 0,
  `tax_percent` double NOT NULL DEFAULT 0,
  `tax` double NOT NULL DEFAULT 0,
  `tax_diskon` double NOT NULL DEFAULT 0,
  `grand_total` double NOT NULL DEFAULT 0,
  `grand_total_diskon` double NOT NULL DEFAULT 0,
  `source_payload` text DEFAULT NULL,
  `synced_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tb_pre_po_invoice_adjustment`
--

LOCK TABLES `tb_pre_po_invoice_adjustment` WRITE;
/*!40000 ALTER TABLE `tb_pre_po_invoice_adjustment` DISABLE KEYS */;
/*!40000 ALTER TABLE `tb_pre_po_invoice_adjustment` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-28  9:16:16
