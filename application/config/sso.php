<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Keep the client secret in the hosting environment, never in source control.
$config['portal_sso'] = array(
    'portal_base' => rtrim((string) getenv('KMT_SSO_PORTAL_BASE'), '/'),
    'client_id' => trim((string) getenv('KMT_SSO_CLIENT_ID')),
    'client_secret' => (string) getenv('KMT_SSO_CLIENT_SECRET'),
    'callback_url' => trim((string) getenv('KMT_SSO_CALLBACK_URL'))
);
