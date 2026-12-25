<?php
// Pemeriksaan API baca-saja, tanpa koneksi database atau pencetakan key/payload PO.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
require APPPATH . 'config/po_integration.php';

try {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi PHP cURL belum aktif.');
    }
    $key = (string) $config['po_api_key'];
    $token = (string) $config['po_sync_token'];
    if ($key === '' && $token === '') {
        throw new RuntimeException('Key/token integrasi belum dikonfigurasi.');
    }
    $cursor = 0;
    $upper = null;
    $pages = 0;
    $orders = 0;
    $details = 0;
    $seen = [];
    $eligibleOrders = 0;
    $statuses = [];
    $publicList = rtrim((string) parse_url($config['po_source_url'], PHP_URL_PATH), '/') === '/api/v1/purchase-orders';
    do {
        $query = ['format' => 'sync', 'cursor' => $cursor, 'limit' => (int) $config['po_page_size']];
        if ($upper !== null) {
            $query['upper_id'] = $upper;
        }
        $url = $config['po_source_url'];
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => (int) $config['po_api_timeout'],
            CURLOPT_HTTPHEADER => ['Accept: application/json', $key !== '' ? 'X-API-Key: ' . $key : 'X-Integration-Token: ' . $token]
        ]);
        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $transportFailed = $body === false;
        curl_close($ch);
        if ($transportFailed || $httpCode !== 200) {
            throw new RuntimeException('Koneksi API gagal (HTTP ' . $httpCode . '). Periksa koneksi, sertifikat, dan kredensial server.');
        }
        $page = json_decode($body, true);
        if (!is_array($page) || empty($page['status']) || ($page['version'] ?? 0) !== 2
            || ($page['source_system'] ?? '') !== $config['po_source_system']
            || !isset($page['data'], $page['next_cursor'], $page['upper_id'], $page['has_more']) || !is_array($page['data'])) {
            throw new RuntimeException('Kontrak respons API versi 2 tidak sesuai.');
        }
        $next = (int) $page['next_cursor'];
        $pageUpper = (int) $page['upper_id'];
        if (($upper !== null && $upper !== $pageUpper) || ($page['has_more'] && $next <= $cursor)
            || $next < $cursor || $next > $pageUpper) {
            throw new RuntimeException('Cursor atau batas pemindaian API tidak konsisten.');
        }
        foreach ($page['data'] as $document) {
            $header = $document['header'] ?? [];
            $id = (string) ($header['id_po'] ?? '');
            if ($id === '' || empty($header['kd_po']) || isset($seen[$id])
                || !isset($document['details'], $document['products'], $document['discounts'])
                || !is_array($document['details']) || !is_array($document['products']) || !is_array($document['discounts'])) {
                throw new RuntimeException('Identitas atau struktur dokumen PO tidak sesuai.');
            }
            $status = strtoupper(trim((string) ($header['status'] ?? '')));
            if ($status === '' || ($status === 'DONE' && empty($header['acc_with']))) {
                throw new RuntimeException('Status PO kosong atau DONE tanpa ACC pada respons sinkronisasi.');
            }
            if ($publicList && $status !== 'DONE') {
                throw new RuntimeException('API purchase-orders mengirim PO yang belum DONE/ACC.');
            }
            $eligibleOrders += $status === 'DONE' ? 1 : 0;
            $statuses[$status] = ($statuses[$status] ?? 0) + 1;
            $detailIds = [];
            foreach ($document['details'] as $detail) {
                $detailId = (string) ($detail['id_det_po'] ?? '');
                if ($detailId === '' || isset($detailIds[$detailId]) || ($detail['kd_po'] ?? '') !== $header['kd_po'] || empty($detail['kd_barang'])) {
                    throw new RuntimeException('Identitas detail PO tidak sesuai atau berulang.');
                }
                $detailIds[$detailId] = true;
            }
            $seen[$id] = true;
            $orders++;
            $details += count($document['details']);
        }
        $pages++;
        $cursor = $next;
        $upper = $pageUpper;
        // Halaman kosong tetap dilanjutkan selama has_more bernilai true.
    } while ($page['has_more']);

    echo 'LULUS: API HTTP 200, kontrak versi 2 dan namespace sumber sesuai.' . PHP_EOL;
    echo 'LULUS: ' . $pages . ' halaman, ' . $orders . ' PO, ' . $eligibleOrders . ' PO DONE/ACC, ' . $details . ' detail; tanpa identitas ganda.' . PHP_EOL;
    echo 'Status sumber: ' . json_encode($statuses, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    echo 'Database ERP tidak diubah oleh pemeriksaan ini.' . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'GAGAL: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
