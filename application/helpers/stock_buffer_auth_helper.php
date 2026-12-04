<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mengekstrak identitas user secara seragam dari objek sesi CI maupun array konteks.
 *
 * @param object|array|null $source
 * @return array
 */
function stock_buffer_extract_identity($source = null)
{
    $data = array();

    if (is_object($source) && method_exists($source, 'userdata')) {
        $data['username'] = $source->userdata('username');
        $data['jobdesk'] = $source->userdata('jobdesk');
        $data['departemen'] = $source->userdata('departemen') ?: $source->userdata('departement');
        $data['lv'] = $source->userdata('lv');
        $data['is_admin_dashboard'] = $source->userdata('is_admin_dashboard');
    } elseif (is_array($source)) {
        $data['username'] = $source['username'] ?? '';
        $data['jobdesk'] = $source['jobdesk'] ?? '';
        $data['departemen'] = $source['departemen'] ?? ($source['departement'] ?? '');
        $data['lv'] = $source['lv'] ?? 0;
        $data['is_admin_dashboard'] = $source['is_admin_dashboard'] ?? false;
    } else {
        $CI =& get_instance();
        if ($CI && isset($CI->session)) {
            $data['username'] = $CI->session->userdata('username');
            $data['jobdesk'] = $CI->session->userdata('jobdesk');
            $data['departemen'] = $CI->session->userdata('departemen') ?: $CI->session->userdata('departement');
            $data['lv'] = $CI->session->userdata('lv');
            $data['is_admin_dashboard'] = $CI->session->userdata('is_admin_dashboard');
        }
    }

    return array(
        'username' => strtolower(trim((string)($data['username'] ?? ''))),
        'jobdesk' => strtoupper(trim((string)($data['jobdesk'] ?? ''))),
        'departemen' => strtoupper(trim((string)($data['departemen'] ?? ''))),
        'lv' => (int)($data['lv'] ?? 0),
        'is_admin_dashboard' => (bool)($data['is_admin_dashboard'] ?? false),
    );
}

/**
 * Mengecek apakah akun merupakan Administrator sejati (strict admin).
 * Akun ADMINICS (level 1, logistik/ICS) tidak termasuk strict admin.
 *
 * @param object|array|null $source
 * @return bool
 */
function stock_buffer_is_strict_admin($source = null)
{
    $id = stock_buffer_extract_identity($source);

    return $id['is_admin_dashboard']
        || $id['username'] === 'admin'
        || $id['lv'] >= 99
        || in_array($id['jobdesk'], array('ADMIN', 'SUPER ADMIN', 'SUPERADMIN'), true);
}

/**
 * Mengecek apakah akun termasuk peran Purchasing.
 *
 * @param object|array|null $source
 * @return bool
 */
function stock_buffer_is_purchasing($source = null)
{
    $id = stock_buffer_extract_identity($source);
    $jobdesk = $id['jobdesk'];
    $departemen = $id['departemen'];

    $purchasingRoles = array(
        'ADMINPURCHASING',
        'ADMIN_PURCHASING',
        'ADMIN PURCHASING',
        'MT ADMIN PURCHASING',
        'MT KADEP PURCHASING',
        'ADMIN PO',
        'ADMIN PO KOMERSIL',
        'MT ADMIN PO NON KOMERSIL',
        'PURCHASING',
    );

    return strpos($departemen, 'PURCHAS') !== false
        || strpos($jobdesk, 'PURCHAS') !== false
        || strpos($jobdesk, 'ADMIN PO') !== false
        || in_array($jobdesk, $purchasingRoles, true);
}

/**
 * Mengecek apakah akun termasuk peran Sales / SC / SE / Unit Bisnis / Penjualan.
 *
 * @param object|array|null $source
 * @return bool
 */
function stock_buffer_is_sales($source = null)
{
    $id = stock_buffer_extract_identity($source);
    $jobdesk = $id['jobdesk'];
    $departemen = $id['departemen'];

    $salesRoles = array(
        'SC',
        'KIUSCC',
        'ADMINSC',
        'ADMSC',
        'MANAGERSC',
        'MNGSC',
        'MANAGER SC',
        'KADEPSC',
        'KADEPKS',
        'LOBY',
        'ADMINLOBY',
        'MANAGERSE',
        'ADMPNJ',
        'ADMIN PENJUALAN',
        'ADMIN PRICELIST & RETUR PENJUALAN',
        'KADEPUB',
        'KEPALA UNIT BISNIS',
        'KEPALA UNIT BISNIS SEED',
    );

    $salesDepartments = array(
        'SALES',
        'SC',
        'SALES COUNTER',
        'SALES EXECUTIVE',
        'UNIT BISNIS',
        'UNIT BISNIS SEED',
        'UNIT BISNIS CP',
    );

    return strpos($jobdesk, 'SALES') !== false
        || in_array($jobdesk, $salesRoles, true)
        || preg_match('/^(MT\s+)?(SE|ABM|MDO|SME)\b/', $jobdesk) === 1
        || in_array($departemen, $salesDepartments, true);
}

/**
 * Mengecek apakah akun termasuk peran Keuangan / Accounting / Kasir / Collection.
 *
 * @param object|array|null $source
 * @return bool
 */
function stock_buffer_is_keuangan($source = null)
{
    $id = stock_buffer_extract_identity($source);
    $jobdesk = $id['jobdesk'];
    $departemen = $id['departemen'];

    $keuanganDeptKeywords = array('KEUANGAN', 'FINANCE', 'ACCOUNTING', 'KASIR');
    foreach ($keuanganDeptKeywords as $keyword) {
        if (strpos($departemen, $keyword) !== false) {
            return true;
        }
    }

    $keuanganJobKeywords = array('KEUANGAN', 'FINANCE', 'ACCOUNTING', 'PAJAK', 'JURNAL', 'PIUTANG', 'HUTANG', 'COLLECTION');
    foreach ($keuanganJobKeywords as $keyword) {
        if (strpos($jobdesk, $keyword) !== false) {
            return true;
        }
    }

    $keuanganRoles = array(
        'ADMINKEU',
        'ADMINKEUTC',
        'KIUKEU',
        'KASIR',
        'KOLEKTOR',
        'MANAGERACC',
        'MANAGERTC',
        'MNGTC',
        'ADMRETUR',
        'KADEPKS',
        'ADMIN FAKTUR PUTIH',
        'ADMIN KU & OPERASIONAL DRIVER',
        'ADMIN MIA',
        'ADMIN STOCK',
        'DATA ANALIS',
    );

    return in_array($jobdesk, $keuanganRoles, true);
}

/**
 * Akun sales dan SC hanya boleh membaca hasil olah buffer stock.
 * Pembatasan sales/SC didahulukan terhadap atribut izin tambahan.
 *
 * @param object|array|null $session
 * @return bool
 */
function stock_buffer_is_read_only($session = null)
{
    return stock_buffer_is_sales($session);
}

/**
 * Mengecek apakah akun diizinkan mengakses modul & card Buffer Stock
 * (khusus Purchasing, Sales, dan Admin).
 *
 * @param object|array|null $source
 * @return bool
 */
function stock_buffer_can_access($source = null)
{
    return stock_buffer_is_strict_admin($source)
        || stock_buffer_is_purchasing($source)
        || stock_buffer_is_sales($source);
}

/**
 * Mengecek apakah akun memiliki akses default terhadap modul & card Pricelist Barang
 * (khusus Sales, Keuangan, dan Admin).
 *
 * @param object|array|null $source
 * @return bool
 */
function pricelist_has_default_role_access($source = null)
{
    return stock_buffer_is_strict_admin($source)
        || stock_buffer_is_sales($source)
        || stock_buffer_is_keuangan($source);
}
