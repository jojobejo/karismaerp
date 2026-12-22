<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Sumber PO resmi; environment atau konfigurasi lokal dapat mengganti alamat ini.
$config['po_source_url'] = 'https://kiupodev.karismaerp.com/api/v1/purchase-orders';
$config['po_source_system'] = 'kiupobaru_dev';
$config['po_sync_interval'] = 300;
$config['po_page_size'] = 100;
$config['po_auto_sync'] = true;
$config['po_web_batch_seconds'] = 8;
$config['po_web_page_size'] = 25;
$config['po_api_timeout'] = 30;
if (is_file(APPPATH . 'config/po_sync_local.php')) {
    require APPPATH . 'config/po_sync_local.php';
}
$config['po_source_url'] = getenv('KIUPO_API_URL') ?: $config['po_source_url'];
$config['po_sync_token'] = getenv('KIUPO_SYNC_TOKEN') ?: ($config['po_sync_token'] ?? '');

$config['po_api_key'] = getenv('KIUPO_API_KEY') ?: ($config['po_api_key'] ?? '');
