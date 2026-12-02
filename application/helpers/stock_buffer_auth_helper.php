<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Akun sales dan SC hanya boleh membaca hasil olah buffer stock.
 */
function stock_buffer_is_read_only($session = null)
{
    if ($session === null) {
        $CI =& get_instance();
        $session = $CI->session;
    }

    $jobdesk = strtoupper(trim((string)$session->userdata('jobdesk')));
    $department = strtoupper(trim((string)($session->userdata('departemen') ?: $session->userdata('departement'))));
    $salesRoles = [
        'SC', 'KIUSCC', 'ADMINSC', 'ADMSC', 'MANAGERSC', 'MNGSC', 'MANAGER SC',
        'KADEPSC', 'KADEPKS', 'LOBY', 'ADMINLOBY', 'MANAGERSE',
    ];

    return strpos($jobdesk, 'SALES') !== false
        || in_array($jobdesk, $salesRoles, true)
        || in_array($department, ['SALES', 'SC', 'SALES COUNTER', 'SALES EXECUTIVE'], true);
}
