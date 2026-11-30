<?php
// Verifikasi baca-saja terhadap API dan hasil impor pada database aktif ERP.
if (PHP_SAPI !== 'cli') {
    exit('Hanya CLI');
}
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
require __DIR__ . '/../application/config/po_integration.php';
$connection = $db['default'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new mysqli($connection['hostname'], $connection['username'], $connection['password'], $connection['database']);
$payload = json_decode(file_get_contents($config['po_source_url']), true);
if (empty($payload['status']) || !isset($payload['data'])) {
    throw new RuntimeException('API sumber tidak berhasil.');
}
$expected = [];
$legacy = [];
$fields = ['kd_barang', 'satuan', 'qty', 'qty_kecil', 'isi', 'kemasan', 'hrg_satuan', 'hrg_total',
    'hrg_total_diskon', 'harga_satuan_exclude', 'keterangan_harga_ppn', 'is_bonus'];
$numericFields = array_diff($fields, ['kd_barang', 'satuan', 'keterangan_harga_ppn']);
$signature = function ($row) use ($fields, $numericFields) {
    $values = [];
    foreach ($fields as $field) {
        $values[] = in_array($field, $numericFields, true)
            ? number_format((float) ($row[$field] ?? 0), 4, '.', '') : (string) ($row[$field] ?? '');
    }
    return json_encode($values);
};
$legacySignature = function ($row) {
    return json_encode([(string) $row['kd_po'], (string) $row['kd_barang'], (string) $row['satuan'],
        number_format((float) $row['qty'], 4, '.', ''), number_format((float) $row['hrg_satuan'], 4, '.', ''),
        number_format((float) ($row['hrg_total'] ?? $row['harga_total']), 4, '.', '')]);
};
foreach ($payload['data'] as $row) {
    if (($row['po_header']['status'] ?? '') !== 'DONE' || ($row['status'] ?? null) !== 1) {
        throw new RuntimeException('Status sumber/penerimaan ERP tidak sesuai.');
    }
    $expected[$row['kd_po']][] = $signature($row['po_detail']);
    $legacy[$legacySignature($row)] = true;
}
$actual = [];
$query = $database->query('SELECT * FROM tbpo_detail_po');
while ($row = $query->fetch_assoc()) {
    if (isset($expected[$row['kd_po']])) {
        $actual[$row['kd_po']][] = $signature($row);
    }
}
foreach ($expected as $code => $details) {
    $received = $actual[$code] ?? [];
    sort($details);
    sort($received);
    if ($details !== $received) {
        throw new RuntimeException('Detail, satuan, atau harga berbeda pada PO ' . $code);
    }
}
$query = $database->query('SELECT * FROM tb_pre_po');
$found = [];
while ($row = $query->fetch_assoc()) {
    $key = $legacySignature($row);
    if (isset($found[$key])) {
        throw new RuntimeException('Data pre PO ganda.');
    }
    $found[$key] = true;
}
if (array_diff_key($legacy, $found)) {
    throw new RuntimeException('Nilai pre PO berbeda dengan API sumber.');
}
$duplicates = $database->query('SELECT kd_po FROM tbpo_po GROUP BY kd_po HAVING COUNT(*) > 1 LIMIT 1');
if ($duplicates->num_rows) {
    throw new RuntimeException('Header PO ganda.');
}
$missingProducts = $database->query('SELECT COUNT(*) n FROM tbpo_detail_po d LEFT JOIN tbpo_barang b ON b.kode_barang = d.kd_barang WHERE b.kode_barang IS NULL')->fetch_assoc();
if ((int) $missingProducts['n'] > 0) {
    throw new RuntimeException('Master barang untuk detail PO belum lengkap.');
}
echo 'LULUS: hanya DONE; ' . count($expected) . ' PO, ' . count($payload['data']) . ' detail cocok.' . PHP_EOL;
echo 'LULUS: kuantitas pecahan, konversi satuan, harga, PPN, serta nilai di atas INT sesuai sumber.' . PHP_EOL;
echo 'LULUS: tidak ada duplikasi header dan pre PO.' . PHP_EOL;
echo 'LULUS: semua barang detail tersedia pada master ERP.' . PHP_EOL;
