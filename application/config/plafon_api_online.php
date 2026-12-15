<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Salin pengaturan ini ke plafon_api_local.php pada server ERP online.
$config['plafon_sso_base_url'] = 'https://plafon.karismaerp.com';
$config['plafon_sso_secret'] = getenv('PLAFON_SSO_SECRET') ?: '';
