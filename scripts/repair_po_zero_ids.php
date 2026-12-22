<?php
// Perbaikan ID nol hasil dump lokal; ID positif dan nilai bisnis dipertahankan.
if (PHP_SAPI!=='cli') exit;
define('BASEPATH',__DIR__.'/../system/'); define('ENVIRONMENT','production');
require __DIR__.'/../application/config/database.php';
$c=$db['default'];
if ($c['database']!=='kiucoid_karismaerp_local') throw new RuntimeException('Hanya database lokal.');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$m=new mysqli($c['hostname'],$c['username'],$c['password'],$c['database']);
if (!is_file(__DIR__.'/../backups/po_sync_zero_ids_20261222/before.sql') || filesize(__DIR__.'/../backups/po_sync_zero_ids_20261222/before.sql')<1000) throw new RuntimeException('Backup wajib tersedia.');
foreach (['tbpo_po'=>'id_po','tbpo_detail_po'=>'id_det_po','tb_pre_po'=>'id_pre_po','tb_pre_po_diskon_history'=>'id','tb_pre_po_invoice_adjustment'=>'id'] as $table=>$id) {
    if ($m->query("SELECT `$id` FROM `$table` WHERE `$id`<>0 GROUP BY `$id` HAVING COUNT(*)>1 LIMIT 1")->num_rows) throw new RuntimeException('ID positif ganda: '.$table);
    if (!$m->query("SELECT 1 FROM `$table` WHERE `$id`=0 LIMIT 1")->num_rows) continue;
    $max=(int)$m->query("SELECT MAX(`$id`) n FROM `$table`")->fetch_assoc()['n'];
    $m->query("ALTER TABLE `$table` ADD `_repair_sequence` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE");
    $m->query("UPDATE `$table` SET `$id`=_repair_sequence+$max WHERE `$id`=0");
    $m->query("ALTER TABLE `$table` DROP COLUMN `_repair_sequence`");
    echo 'ID nol diperbaiki: '.$table.PHP_EOL;
}
