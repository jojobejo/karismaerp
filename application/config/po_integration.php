<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Atur alamat hosting sumber melalui environment server ketika dipublikasikan.
$config['po_source_url'] = getenv('KIUPO_API_URL') ?: 'http://localhost/kiupobaru_dev/get_data_pre_po_erp';
$config['po_source_system'] = 'kiupobaru_dev';
$config['po_sync_interval'] = 60;
$config['po_page_size'] = 100;
$config['po_auto_sync'] = false;
$config['po_api_timeout'] = 30;
if (is_file(APPPATH . 'config/po_sync_local.php')) {
    require APPPATH . 'config/po_sync_local.php';
}
$config['po_sync_token'] = getenv('KIUPO_SYNC_TOKEN') ?: ($config['po_sync_token'] ?? '');
