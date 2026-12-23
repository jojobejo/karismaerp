-- Penggantian supplier berdasarkan SQL pengguna; pilihan SUBUR01 dan CHAMP01 telah dikonfirmasi.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS tbpo_supplier_code_resolution (kd_suplier varchar(255) NOT NULL PRIMARY KEY, supplier_id int NOT NULL, KEY (supplier_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW vw_tbpo_supplier_by_code AS SELECT s.* FROM tbpo_suplier s JOIN tbpo_supplier_code_resolution r ON r.supplier_id=s.id AND r.kd_suplier=s.kd_suplier;
CREATE TEMPORARY TABLE supplier_replacement_map (old_id int PRIMARY KEY,old_supplier_id int,old_code varchar(255),new_id int,new_supplier_id int,new_code varchar(255)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO supplier_replacement_map VALUES
(1,1,'KIU-S113',248,248,'JAWAA01'),
(2,2,'KIU-S41',176,176,'AGRIM01'),
(3,3,'KIU-S233',368,368,'WINON01'),
(4,4,'KIU-S117',252,252,'KARUN03'),
(5,5,'KIU-S43',178,178,'AGRIC02'),
(6,6,'KIU-S236',371,371,'SONGG01'),
(7,7,'KIU-S235',370,370,'SONGG02'),
(8,8,'KIU-S45',180,180,'AGROG01'),
(9,9,'KIU-S140',275,275,'NUFAR01'),
(10,10,'KIU-S128',263,263,'MIOCH01'),
(11,11,'KIU-S115',250,250,'KALAT01'),
(12,12,'KIU-S58',193,193,'BAYER01'),
(13,13,'KIU-S170',305,305,'SARIK02'),
(14,14,'KIU-S5',140,140,'ARTHA01'),
(15,15,'KIU-S77',212,212,'DALZO01'),
(16,16,'KIU-S72',207,207,'CATUR01'),
(17,17,'KIU-S62',197,197,'BENIH01'),
(18,18,'KIU-S179',314,314,'SUMBE01'),
(19,19,'KIU-S231',366,366,'TANIM01'),
(20,20,'KIU-S166',301,301,'SAPRO03'),
(21,21,'KIU-S249',384,384,'TEGUH03'),
(22,22,'KIU-S253',388,388,'SUMAN01'),
(23,23,'KIU-S118',253,253,'KENSO01'),
(24,24,'KIU-S176',311,311,'SINAR01'),
(25,25,'KIU-S24',159,159,'SYNER01'),
(26,26,'KIU-S192',327,327,'TIGAM01'),
(27,27,'KIU-S178',313,313,'STARM01'),
(28,28,'KIU-S133',268,268,'MITRA01'),
(29,29,'KIU-S124',259,259,'MAJUM01'),
(30,30,'KIU-S142',277,277,'OATMI01'),
(31,31,'KIU-S40',175,175,'ADVAN02'),
(32,32,'KIU-S111',246,246,'JAVAK01'),
(33,33,'KIU-S250',385,385,'RIZKY01'),
(34,34,'KIU-S121',256,256,'KRIST01'),
(35,35,'KIU-S56',191,191,'ASIAN01'),
(36,36,'KIU-S15',150,150,'MITRA25'),
(37,37,'KIU-S254',389,389,'BAY01'),
(38,38,'KIU-U82',386,386,'BERKA01'),
(39,39,'KIU-S182',317,317,'SURYA03'),
(40,40,'KIU-S194',329,329,'TOMAN01'),
(41,41,'KIU-S57',192,192,'BASFI01'),
(42,42,'KIU-S151',286,286,'PRIMA03'),
(43,43,'KIU-S147',282,282,'PETRO01'),
(44,44,'KIU-S38',173,173,'ADILM01'),
(45,45,'KIU-S33',168,168,'NUSAP01'),
(46,46,'KIU-S96',231,231,'GOLDE02'),
(47,47,'KIU-S94',229,229,'GLOBA01'),
(48,48,'KIU-S201',336,336,'WILMA01'),
(49,49,'KIU-S173',308,308,'SENTA01'),
(50,50,'KIU-S59',194,194,'BEHNM01'),
(51,51,'KIU-S136',271,271,'MULTI04'),
(52,52,'KIU-S119',254,254,'KERTO01'),
(53,53,'KIU-S32',167,167,'INTIE01'),
(54,54,'KIU-S109',244,244,'INTER01'),
(55,55,'KIU-S75',210,210,'CORTE01'),
(56,56,'KIU-S47',182,182,'AGRON01'),
(57,57,'KIU-S19',154,154,'SARAN04'),
(58,58,'KIU-S25',160,160,'TANIA05'),
(59,59,'KIU-S26',161,161,'TANIA04'),
(60,60,'KIU-S12',147,147,'LESTA01'),
(61,61,'KIU-S255',390,390,'QTMM'),
(62,62,'KIU-S48',183,183,'AGROI01'),
(63,63,'KIU-S239',374,374,'SINER01'),
(64,64,'KIU-S81',216,216,'DHARM03'),
(65,65,'KIU-S88',223,223,'EXCEL01'),
(66,66,'KIU-S257',392,392,'NUR01'),
(67,67,'KIU-S243',378,378,'BERB01'),
(68,68,'KIU-S198',333,333,'UTOMO01'),
(69,69,'KIU-S49',184,184,'AGROM01'),
(70,70,'KIU-S259',394,394,'CULTU01'),
(71,71,'KIU-S260',395,395,'AGROR01'),
(72,72,'KIU-S160',295,295,'ROYAL01'),
(73,73,'KIU-S200',335,335,'WAHAN01'),
(74,74,'KIU-S261',396,396,'EDYKI01'),
(75,75,'KIU-S252',387,387,'MEGA01'),
(76,76,'KIU-S39',174,174,'ADVAN01'),
(77,77,'KIU-S262',397,397,'RESTU04'),
(78,78,'KIU-S263',398,398,'REST01'),
(79,79,'KIU-S78',213,213,'DANKE01'),
(80,80,'KIU-S238',373,373,'ANUGE01'),
(81,81,'KIU-S197',332,332,'TRIMA01'),
(82,82,'KIU-S265',400,400,'SAF04'),
(83,83,'KIU-S234',369,369,'TUNAS05'),
(84,84,'KIU-S92',227,227,'FORUM02'),
(85,85,'KIU-S1',136,136,'SAPRO01'),
(86,86,'KIU-S148',283,283,'PETRO02'),
(87,87,'KIU-S171',306,306,'SATYA01'),
(88,88,'KIU-S145',280,280,'PERSA01'),
(89,89,'KIU-S162',297,297,'SANIT01'),
(90,90,'KIU-S18',153,153,'RESTU03'),
(91,91,'KIU-S205',340,340,'ZENIT01'),
(92,92,'KIU-S266',401,401,'SERIB01'),
(93,93,'KIU-S268',403,403,'ADIKA01'),
(94,94,'KIU-S267',402,402,'ALFA02'),
(95,95,'KIU-S215',350,350,'AURAS01'),
(96,96,'KIU-U911',386,386,'BERKA01'),
(97,97,'KIU-S23',158,158,'SURYA01'),
(98,98,'KIU-S269',404,404,'NUSAN01'),
(99,99,'KIU-S270',405,405,'SUBUR04'),
(100,100,'KIU-S237',372,372,'KHARI01'),
(101,101,'KIU-S271',406,406,'SENTR02'),
(102,102,'KIU-U1370',408,408,'SUBUR01'),
(103,103,'KIU-S274',409,409,'CULT01'),
(104,104,'KIU-S275',410,410,'SAKAS01'),
(105,105,'KIU-S276',411,411,'PUPUK03'),
(106,106,'KIU-S277',412,412,'PETAN03'),
(107,107,'KIU-S36',171,171,'ABADI02'),
(108,108,'KIU-S279',414,414,'ZINO01'),
(109,109,'KIU-S280',415,415,'TANGG01'),
(110,110,'KIU-U1861',386,386,'BERKA01'),
(111,111,'KIU-S281',416,416,'BAHTE01'),
(112,112,'KIU-S282',417,417,'JJMIN01'),
(113,113,'KIU-S284',419,419,'LAUTA01'),
(114,114,'KIU-S285',420,420,'DUNIA02'),
(115,115,'KIU-S286',421,421,'WELLI01'),
(116,116,'KIU-S287',422,422,'SAPRO02'),
(117,117,'KIU-S288',423,423,'FAJA04'),
(118,118,'KIU-S7',142,142,'BUNGA04'),
(119,119,'KIU-S289',424,424,'STELL01'),
(120,120,'KIU-S290',425,425,'QPRIMA09'),
(121,121,'KIU-U2759',426,426,'CHAMP01'),
(122,122,'KIU-S294',428,429,'BERKA02'),
(123,123,'KIU-S295',429,430,'UNICH01'),
(124,124,'KIU-S296',430,431,'SUMBE35'),
(125,125,'KIU-S297',431,432,'ARTHA06'),
(126,126,'KIU-S300',434,435,'INAGR01'),
(127,127,'KIU-S301',435,436,'DGW01'),
(128,128,'KIU-S302',436,437,'SINAR22'),
(129,129,'KIU-S303',437,438,'SEMES01'),
(130,130,'KIU-S208',343,343,'KELUD01'),
(131,131,'KIU-S306',440,441,'KINGA02'),
(132,132,'KIU-S307',441,442,'KARYA12'),
(133,133,'KIU-S87',222,222,'ETONG01'),
(134,134,'KIU-S309',443,444,'LAKUA01'),
(135,135,'KIU-S308',442,443,'CORTE03');
CREATE TEMPORARY TABLE supplier_migration_guard (ok int CHECK(ok=1));
START TRANSACTION;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=448,1,0) FROM tbpo_suplier;
UPDATE `tbkeu_jurnal_detail` t JOIN supplier_replacement_map m ON t.`id_supplier`=m.old_supplier_id SET t.`id_supplier`=m.new_supplier_id,t.`updated_at`=t.`updated_at`;
UPDATE `tbkeu_pembayaran` t JOIN supplier_replacement_map m ON t.`id_supplier`=m.old_supplier_id SET t.`id_supplier`=m.new_supplier_id,t.`updated_at`=t.`updated_at`;
UPDATE `tbpo_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tbpo_barang_copy` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tbpo_detail_po` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`create_at`=t.`create_at`;
UPDATE `tbpo_diskon` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tbpo_note_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`create_at`=t.`create_at`;
UPDATE `tbpo_po` t JOIN supplier_replacement_map m ON t.`id_suplier`=m.old_supplier_id SET t.`id_suplier`=m.new_supplier_id,t.`create_at`=t.`create_at`;
UPDATE `tbpo_po` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`create_at`=t.`create_at`;
UPDATE `tbpo_tmp_diskon` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`create_at`=t.`create_at`;
UPDATE `tbpo_tmp_item` t JOIN supplier_replacement_map m ON t.`kode_suplier`=m.old_code SET t.`kode_suplier`=m.new_code;
UPDATE `tbpo_tmp_note_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`create_at`=t.`create_at`;
UPDATE `tbpo_tmp_tax` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_konsinyasi_faktur` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_konsinyasi_lpb_batch_stock` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`updated_at`=t.`updated_at`;
UPDATE `tb_konsinyasi_masuk` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_konsinyasi_settlement` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_lpb` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_lpb_price_adjustment` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code SET t.`kd_supplier`=m.new_code;
UPDATE `tb_lpb_revision_request` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code SET t.`kd_supplier`=m.new_code;
UPDATE `tb_pre_po` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_pre_po_diskon_history` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_pre_po_invoice_adjustment` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_pricelist_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`updated_at`=t.`updated_at`;
UPDATE `tb_pricelist_sheet_items` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`updated_at`=t.`updated_at`;
UPDATE `tb_retur_pembelian` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code SET t.`kd_supplier`=m.new_code;
UPDATE `tb_suplier` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code;
UPDATE `tb_tmp_po_received` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code SET t.`kd_suplier`=m.new_code,t.`crete_at`=t.`crete_at`;
UPDATE `tb_tmp_retur_pembelian` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code SET t.`kd_supplier`=m.new_code;
UPDATE tbpo_sync_records r JOIN supplier_replacement_map m ON r.local_id=m.old_id SET r.local_id=m.new_id WHERE r.local_table='tbpo_suplier';
DELETE s FROM tbpo_suplier s JOIN supplier_replacement_map m ON s.id=m.old_id;
DELETE FROM tbpo_supplier_code_resolution;
INSERT INTO tbpo_supplier_code_resolution SELECT kd_suplier, CASE WHEN kd_suplier='SUBUR01' THEN 408 WHEN kd_suplier='CHAMP01' THEN 426 ELSE MIN(id) END FROM tbpo_suplier WHERE TRIM(kd_suplier)<>'' GROUP BY kd_suplier;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=313 AND SUM(pengakuan_konsinyasi='SAAT_LPB')=313,1,0) FROM tbpo_suplier;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbkeu_jurnal_detail` t JOIN supplier_replacement_map m ON t.`id_supplier`=m.old_supplier_id;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbkeu_pembayaran` t JOIN supplier_replacement_map m ON t.`id_supplier`=m.old_supplier_id;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_barang_copy` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_detail_po` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_diskon` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_note_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_po` t JOIN supplier_replacement_map m ON t.`id_suplier`=m.old_supplier_id;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_po` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_tmp_diskon` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_tmp_item` t JOIN supplier_replacement_map m ON t.`kode_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_tmp_note_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tbpo_tmp_tax` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_konsinyasi_faktur` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_konsinyasi_lpb_batch_stock` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_konsinyasi_masuk` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_konsinyasi_settlement` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_lpb` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_lpb_price_adjustment` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_lpb_revision_request` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_pre_po` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_pre_po_diskon_history` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_pre_po_invoice_adjustment` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_pricelist_barang` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_pricelist_sheet_items` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_retur_pembelian` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_suplier` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_tmp_po_received` t JOIN supplier_replacement_map m ON t.`kd_suplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `tb_tmp_retur_pembelian` t JOIN supplier_replacement_map m ON t.`kd_supplier`=m.old_code;
INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM tbpo_po p LEFT JOIN tbpo_suplier s ON s.id_suplier=p.id_suplier AND s.kd_suplier=p.kd_suplier WHERE p.id_suplier>0 AND s.id IS NULL;
COMMIT;
