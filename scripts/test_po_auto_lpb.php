<?php
// Uji integrasi lokal memakai PO sementara; tidak memposting LPB, stok, atau jurnal.
if (PHP_SAPI !== 'cli' || !in_array('--local-fixture', $argv, true)) {
    exit("Jalankan melalui CLI dengan --local-fixture di XAMPP lokal.\n");
}
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
$erpConfig = $db['default'];
$sourceConfig = require '/Applications/XAMPP/xamppfiles/etc/kiupobaru/database-application.php';
if ($erpConfig['hostname'] !== 'localhost' || $sourceConfig['hostname'] !== 'localhost'
    || $erpConfig['database'] !== 'kiucoid_karismaerp_local') {
    throw new RuntimeException('Uji ini hanya untuk database lokal.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connect = function ($config) {
    $database = new mysqli($config['hostname'], $config['username'], $config['password'], $config['database']);
    $database->set_charset('utf8mb4');
    return $database;
};
$erp = $connect($erpConfig);
$source = $connect($sourceConfig);
$code = 'QAAUTOLPB' . bin2hex(random_bytes(6));
$number = $code;
$request = function ($path, $post = null) {
    $curl = curl_init('https://localhost/karismaerp/' . $path);
    // Sertifikat XAMPP lokal ditandatangani sendiri; host uji dikunci ke localhost.
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90,
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
    if ($post !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if ($status !== 200 || $body === false || strpos($body, 'Database Error') !== false
        || strpos($body, 'PHP Error') !== false || strpos($body, 'Data PO terbaru belum') !== false) {
        throw new RuntimeException('Permintaan uji gagal: ' . $path . ' HTTP ' . $status . ' ' . $error);
    }
    return $body;
};
$insert = function ($database, $table, $data) {
    $fields = '`' . implode('`,`', array_keys($data)) . '`';
    $statement = $database->prepare('INSERT INTO `' . $table . '` (' . $fields . ') VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')');
    $values = array_values($data);
    $statement->bind_param(str_repeat('s', count($values)), ...$values);
    $statement->execute();
};
$cacheFile = __DIR__ . '/../application/cache/pre_po_sync_last.json';
$cacheBefore = is_file($cacheFile) ? file_get_contents($cacheFile) : null;
try {
    $detail = $source->query("SELECT d.* FROM tbpo_detail_po d INNER JOIN tbpo_po p ON p.kd_po=d.kd_po WHERE p.status='DONE' AND d.qty>1 AND d.kd_suplier<>'' AND d.satuan<>'' ORDER BY d.id_det_po DESC LIMIT 1")->fetch_assoc();
    if (!$detail) {
        throw new RuntimeException('Tidak ada contoh PO sumber yang dapat digunakan.');
    }
    $statement = $source->prepare('SELECT * FROM tbpo_po WHERE kd_po=? LIMIT 1');
    $statement->bind_param('s', $detail['kd_po']);
    $statement->execute();
    $header = $statement->get_result()->fetch_assoc();
    unset($header['id_po'], $header['create_at'], $detail['id_det_po'], $detail['create_at']);
    $header['kd_po'] = $detail['kd_po'] = $code;
    $header['no_po'] = $detail['no_po'] = $number;
    $header['status'] = 'ON PROGRESS';
    $header['jml_item'] = 1;
    $insert($source, 'tbpo_po', $header);
    $insert($source, 'tbpo_detail_po', $detail);

    $request('ics/icspo');
    $count = $erp->query("SELECT COUNT(*) n FROM tbpo_po WHERE kd_po='$code'")->fetch_assoc()['n'];
    if ((int) $count !== 0) {
        throw new RuntimeException('PO belum DONE ikut terimpor.');
    }
    echo "LULUS: PO ON PROGRESS tidak masuk ERP.\n";

    $source->query("UPDATE tbpo_po SET status='DONE' WHERE kd_po='$code'");
    $page = $request('ics/icspo');
    $count = $erp->query("SELECT COUNT(*) n FROM tbpo_po WHERE kd_po='$code' AND status='DONE'")->fetch_assoc()['n'];
    if ((int) $count !== 1 || strpos($page, $number) === false) {
        throw new RuntimeException('PO baru DONE tidak muncul otomatis pada layar ICS.');
    }
    echo "LULUS: setelah DONE langsung muncul lewat GET ics/icspo, tanpa endpoint sinkron manual.\n";

    $params = http_build_query(['no_po' => $number, 'kd_suplier' => $detail['kd_suplier']]);
    $supplier = json_decode($request('ics/ajax_get_po_supplier_items?' . http_build_query(['kd_suplier' => $detail['kd_suplier']])), true);
    $found = array_filter($supplier['rows'] ?? [], function ($row) use ($code) { return $row['kd_po'] === $code; });
    if (!$found) {
        throw new RuntimeException('PO tidak tersedia pada pilihan supplier.');
    }
    $rows = json_decode($request('ics/ajax_get_detail_po_rows?' . $params), true);
    $row = $rows['rows'][0] ?? [];
    if (($row['kd_po'] ?? '') !== $code || (float) ($row['qty_sisa'] ?? 0) <= 0) {
        throw new RuntimeException('Detail/sisa kuantitas PO untuk LPB tidak tersedia.');
    }
    $draft = json_decode($request('ics/ajax_save_tmp_po_received', [
        'kd_po' => $code, 'kd_suplier' => $detail['kd_suplier'], 'kd_barang' => $detail['kd_barang'],
        'rows' => [['qty_diterima' => 0.01, 'satuan' => $row['satuan'], 'no_lot' => 'QA-AUTO-LPB', 'expired_date' => '2027-12-31']],
    ]), true);
    if (($draft['status'] ?? '') !== 'success' || empty($draft['rows'])) {
        throw new RuntimeException('Draft LPB gagal: ' . ($draft['message'] ?? 'respons tidak sesuai'));
    }
    if ((int) ($draft['rows'][0]['id_tmp_recieved'] ?? 0) <= 0) {
        throw new RuntimeException('Draft LPB belum memperoleh ID yang valid. Jalankan migrasi indeks LPB.');
    }
    echo "LULUS: PO tersedia per supplier, detail/sisa qty terbaca, draft penerimaan LPB berhasil disimpan.\n";

    $request('ics/icspo');
    foreach (['tbpo_po', 'tbpo_detail_po', 'tb_pre_po'] as $table) {
        $count = $erp->query("SELECT COUNT(*) n FROM $table WHERE kd_po='$code'")->fetch_assoc()['n'];
        if ((int) $count !== 1) {
            throw new RuntimeException('Pembukaan ulang menggandakan ' . $table);
        }
    }
    echo "LULUS: pembukaan ulang tidak menggandakan PO/header/detail/pre PO.\n";
} finally {
    foreach (['tb_tmp_po_received', 'tb_pre_po_invoice_adjustment', 'tb_pre_po_diskon_history', 'tb_pre_po', 'tbpo_detail_po', 'tbpo_po'] as $table) {
        $erp->query("DELETE FROM $table WHERE kd_po='$code'");
    }
    $source->query("DELETE FROM tbpo_detail_po WHERE kd_po='$code'");
    $source->query("DELETE FROM tbpo_po WHERE kd_po='$code'");
    if ($cacheBefore !== null) {
        file_put_contents($cacheFile, $cacheBefore, LOCK_EX);
    } else {
        @unlink($cacheFile);
    }
    echo "BERSIH: seluruh data PO/draft uji dihapus, metadata sinkron dipulihkan.\n";
}
