<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$config['plafon_api_base_url'] = getenv('PLAFON_API_BASE_URL') ?: 'https://plafon.karismaerp.com';
$config['plafon_api_key'] = getenv('PLAFON_API_KEY') ?: '';
$config['plafon_sso_base_url'] = getenv('PLAFON_SSO_BASE_URL') ?: $config['plafon_api_base_url'];
$config['plafon_sso_secret'] = getenv('PLAFON_SSO_SECRET') ?: '';
$config['portal_sso_enabled'] = filter_var(getenv('PORTAL_SSO_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN);
$config['portal_sso_provider'] = getenv('PORTAL_SSO_PROVIDER') ?: '';
$config['portal_sso_app_code'] = getenv('PORTAL_SSO_APP_CODE') ?: '';
$config['portal_sso_launch_url'] = getenv('PORTAL_SSO_LAUNCH_URL') ?: '';
$config['portal_sso_client_id'] = getenv('PORTAL_SSO_CLIENT_ID') ?: '';
$config['portal_sso_client_secret'] = getenv('PORTAL_SSO_CLIENT_SECRET') ?: '';
$config['portal_sso_callback_url'] = getenv('PORTAL_SSO_CALLBACK_URL') ?: '';
$config['plafon_api_timeout'] = 5;
$config['plafon_api_cache_ttl'] = 60;
$config['plafon_api_max_pages'] = 100;

$online_config = APPPATH . 'config/plafon_api_online.php';
if (is_file($online_config)) {
    include $online_config;
}

$local_config = APPPATH . 'config/plafon_api_local.php';
if (is_file($local_config)) {
    include $local_config;
}
