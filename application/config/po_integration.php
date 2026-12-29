<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Sumber PO resmi; environment atau konfigurasi lokal dapat mengganti alamat ini.
$config['po_source_url'] = 'https://poerp.karismaerp.com/get_data_pre_po_erp';
$config['po_source_system'] = 'kiupobaru_dev';
$config['po_sync_mode'] = 'scan';
$config['po_event_api_url'] = 'https://poerp.karismaerp.com/api/v1/po-change-queue';
$config['po_event_batch_size'] = 1;
$config['po_event_max_per_run'] = 20;
$config['po_event_poll_seconds'] = 60;
$config['po_sync_interval'] = 300;
$config['po_page_size'] = 100;
$config['po_auto_sync'] = true;
$config['po_web_batch_seconds'] = 8;
$config['po_web_page_size'] = 25;
$config['po_api_timeout'] = 30;
// Cakupan sengaja belum diisi agar histori tidak terimpor setelah reset.
$config['po_sync_enabled'] = false;
$config['po_sync_min_source_id'] = '';
$config['po_worker_batch_seconds'] = 20;
$config['po_worker_lease_seconds'] = 120;
$config['po_worker_continue_seconds'] = 5;
$config['po_retry_base_seconds'] = 60;
$config['po_retry_max_seconds'] = 900;
$config['po_retry_degraded_after'] = 5;
$config['po_monitor_stale_seconds'] = 180;
if (is_file(APPPATH . 'config/po_sync_local.php')) {
    require APPPATH . 'config/po_sync_local.php';
}
$config['po_source_url'] = getenv('KIUPO_API_URL') ?: $config['po_source_url'];
$config['po_sync_token'] = getenv('KIUPO_SYNC_TOKEN') ?: ($config['po_sync_token'] ?? '');
$config['po_event_api_url'] = getenv('KIUPO_EVENT_API_URL') ?: ($config['po_event_api_url'] ?? '');
$eventMode = getenv('KIUPO_PO_SYNC_MODE');
if ($eventMode !== false) $config['po_sync_mode'] = strtolower(trim($eventMode));

$config['po_api_key'] = getenv('KIUPO_API_KEY') ?: ($config['po_api_key'] ?? '');
$config['po_source_system'] = getenv('KIUPO_SOURCE_SYSTEM') ?: $config['po_source_system'];
$eventPoll = getenv('KIUPO_EVENT_POLL_SECONDS');
if ($eventPoll !== false) $config['po_event_poll_seconds'] = max(5, min(3600, (int)$eventPoll));
$enabled = getenv('KIUPO_PO_SYNC_ENABLED');
if ($enabled !== false) $config['po_sync_enabled'] = $enabled === '1';
$minimumId = getenv('KIUPO_PO_MIN_SOURCE_ID');
if ($minimumId !== false) $config['po_sync_min_source_id'] = $minimumId;
