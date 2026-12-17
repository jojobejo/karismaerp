<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Salin file ini menjadi plafon_api_local.php pada server ERP online.
// Atur PLAFON_SSO_SECRET di environment hosting dengan nilai yang sama
// persis seperti SSO_SECRET_KEY pada aplikasi Plafon online.
$config['plafon_sso_base_url'] = 'https://plafon.karismaerp.com';
$config['plafon_sso_secret'] = getenv('PLAFON_SSO_SECRET') ?: '1cf0a50c012322cae687a06d06d64b57fdda1c010654b814d46fa13cb4ddb939';
