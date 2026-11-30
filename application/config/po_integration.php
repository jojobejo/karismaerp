<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Atur alamat hosting sumber melalui environment server ketika dipublikasikan.
$config['po_source_url'] = getenv('KIUPO_API_URL') ?: 'http://localhost/kiupobaru/get_data_pre_po_erp';
$config['po_auto_sync'] = true;
$config['po_api_timeout'] = 25;
