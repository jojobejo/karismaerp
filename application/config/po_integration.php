<?php
defined('BASEPATH') or exit('No direct script access allowed');

// CLI Linux hosting memakai sumber online; CLI Windows dan web loopback memakai sumber lokal.
$requestHost = strtolower((string) parse_url('http://'.($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
$isLocalPoEnvironment = PHP_SAPI === 'cli'
    ? PHP_OS_FAMILY === 'Windows'
    : in_array($requestHost, ['localhost', '127.0.0.1', '[::1]', '::1'], true);
$config['po_source_url'] = $isLocalPoEnvironment
    ? 'http://localhost/kiupobaru_dev/get_data_pre_po_erp'
    : 'https://kiupodev.karismaerp.com/get_data_pre_po_erp';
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
