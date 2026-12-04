<?php
/**
 * Uji terisolasi untuk Card Buffer Stock & Pricelist Barang pada Dashboard,
 * resolusi rute, serta proteksi sisi server C_Stock dan M_Pricelist.
 * Tidak mengubah database apa pun.
 *
 * Jalankan: php scripts/test_dashboard_buffer_pricelist_cards.php
 */

define('BASEPATH', __DIR__);

class CI_Controller {}
class CI_Model {}

class CardTestSession
{
    private $data;
    public $flash = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function userdata($key)
    {
        return $this->data[$key] ?? null;
    }

    public function set_flashdata($key, $val)
    {
        $this->flash[$key] = $val;
    }
}

class CardTestLoader
{
    public function helper($name)
    {
        if ($name === 'stock_buffer_auth') {
            require_once __DIR__ . '/../application/helpers/stock_buffer_auth_helper.php';
        }
    }

    public function model($name) {}
    public function view($name, $data = []) {}
}

class CardTestResult
{
    private $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function result_array()
    {
        return $this->rows;
    }

    public function row_array()
    {
        return $this->rows[0] ?? null;
    }
}

/**
 * Mock query builder ringan berbasis array in-memory untuk pengujian tanpa mutasi DB.
 */
class CardTestDb
{
    private $tables;
    private $wheres = [];
    private $whereIns = [];

    public function __construct(array $tables)
    {
        $this->tables = $tables;
    }

    public function setTable($name, array $rows)
    {
        $this->tables[$name] = $rows;
    }

    public function table_exists($table)
    {
        return isset($this->tables[$table]);
    }

    public function select($cols) { return $this; }
    public function order_by($col, $dir = 'ASC', $escape = true) { return $this; }

    public function where($key, $val = null)
    {
        $this->wheres[] = [$key, $val];
        return $this;
    }

    public function where_in($key, array $vals)
    {
        $this->whereIns[] = [$key, array_map('strval', $vals)];
        return $this;
    }

    public function get($table)
    {
        $rows = $this->tables[$table] ?? [];
        $wheres = $this->wheres;
        $whereIns = $this->whereIns;
        $this->wheres = [];
        $this->whereIns = [];

        $filtered = array_values(array_filter($rows, function ($row) use ($wheres, $whereIns) {
            foreach ($wheres as $w) {
                list($k, $v) = $w;
                if (preg_match('/^UPPER\(([^)]+)\)$/i', $k, $m)) {
                    $col = $m[1];
                    if (strtoupper((string)($row[$col] ?? '')) !== strtoupper((string)$v)) {
                        return false;
                    }
                } else {
                    if ((string)($row[$k] ?? '') !== (string)$v) {
                        return false;
                    }
                }
            }
            foreach ($whereIns as $wi) {
                list($k, $vals) = $wi;
                if (!in_array((string)($row[$k] ?? ''), $vals, true)) {
                    return false;
                }
            }
            return true;
        }));

        return new CardTestResult($filtered);
    }

    public function query($sql)
    {
        return new CardTestResult([]);
    }

    public function field_exists($field, $table)
    {
        return true;
    }

    public function list_fields($table)
    {
        return [];
    }

    public function insert($table, $data)
    {
        return true;
    }
}

$GLOBALS['__CI_MOCK'] = null;
$GLOBALS['__REDIRECTED_TO'] = null;

function &get_instance()
{
    return $GLOBALS['__CI_MOCK'];
}

function base_url($path = '')
{
    return '/' . ltrim((string)$path, '/');
}

function redirect($to = '')
{
    $GLOBALS['__REDIRECTED_TO'] = $to;
}

function assertTrue($cond, $msg)
{
    if (!$cond) {
        throw new RuntimeException('GAGAL: ' . $msg);
    }
}

require_once __DIR__ . '/../application/helpers/stock_buffer_auth_helper.php';
require_once __DIR__ . '/../application/models/M_Dashboard.php';
require_once __DIR__ . '/../application/models/M_Pricelist.php';
require_once __DIR__ . '/../application/controllers/stock/C_Stock.php';

// 1. Uji matriks peran menyeluruh (termasuk role aktual dari tb_users)
$roleMatrix = [
    // [label, sessionData, expectBufferAccess, expectBufferReadOnly, expectPricelistAccess]
    ['Admin utama', ['username' => 'admin', 'jobdesk' => 'ADMIN', 'departemen' => 'DEP01', 'lv' => 99, 'is_admin_dashboard' => true], true, false, true],
    ['Admin level 99', ['username' => 'admin99', 'jobdesk' => 'ADMIN', 'departemen' => 'IT', 'lv' => 99, 'is_admin_dashboard' => true], true, false, true],
    ['Purchasing ADMPURCHASING', ['username' => 'admpurchasing', 'jobdesk' => 'ADMINPURCHASING', 'departemen' => 'DEP01', 'lv' => 1], true, false, false],
    ['Purchasing admin_purchasing', ['username' => 'purchasing', 'jobdesk' => 'admin_purchasing', 'departemen' => 'DEP01', 'lv' => 1], true, false, false],
    ['Purchasing ADMIN PO KOMERSIL', ['username' => 'nadia', 'jobdesk' => 'ADMIN PO KOMERSIL', 'departemen' => 'PURCHASING', 'lv' => 1], true, false, false],
    ['Purchasing MT KADEP', ['username' => 'arini', 'jobdesk' => 'MT KADEP PURCHASING', 'departemen' => 'PURCHASING', 'lv' => 4], true, false, false],
    ['Sales Counter', ['username' => 'yuyun', 'jobdesk' => 'SALES COUNTER', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], true, true, true],
    ['Sales Executive', ['username' => 'wira', 'jobdesk' => 'SALES EXECUTIVE', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], true, true, true],
    ['MT SE Jatim Barat', ['username' => 'deni', 'jobdesk' => 'MT SE JATIM BARAT', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], true, true, true],
    ['Admin SC', ['username' => 'admsc', 'jobdesk' => 'ADMINSC', 'departemen' => 'SALES', 'lv' => 1], true, true, true],
    ['ADMPNJ', ['username' => 'admpnj', 'jobdesk' => 'ADMPNJ', 'departemen' => 'DEP01', 'lv' => 1], true, true, true],
    ['Admin Pricelist & Retur', ['username' => 'dewi', 'jobdesk' => 'ADMIN PRICELIST & RETUR PENJUALAN', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], true, true, true],
    ['Kadep Unit Bisnis', ['username' => 'arfin', 'jobdesk' => 'KEPALA UNIT BISNIS', 'departemen' => 'UNIT BISNIS', 'lv' => 4], true, true, true],
    ['MT ABM Jatim Timur', ['username' => 'acep', 'jobdesk' => 'MT ABM SEED JATIM TIMUR', 'departemen' => 'UNIT BISNIS', 'lv' => 3], true, true, true],
    ['MT Kadep Keuangan & Sales', ['username' => 'vita', 'jobdesk' => 'MT KADEP KEUANGAN & SALES', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 4], true, true, true],
    ['Keuangan ADMINKEU', ['username' => 'adminkeu', 'jobdesk' => 'ADMINKEU', 'departemen' => 'DEP01', 'lv' => 1], false, false, true],
    ['Keuangan KIUKEU', ['username' => 'kiukeu', 'jobdesk' => 'KIUKEU', 'departemen' => 'KEUANGAN', 'lv' => 1], false, false, true],
    ['Keuangan ADMIN FINANCE', ['username' => 'ika', 'jobdesk' => 'ADMIN FINANCE ', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], false, false, true],
    ['Keuangan ADMIN JURNAL PAJAK', ['username' => 'deva', 'jobdesk' => 'ADMIN JURNAL PAJAK', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], false, false, true],
    ['Keuangan MT MANAGER KEUANGAN', ['username' => 'fairin', 'jobdesk' => 'MT MANAGER KEUANGAN ', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 3], false, false, true],
    ['Keuangan TEAM COLLECTION', ['username' => 'farida', 'jobdesk' => 'TEAM COLLECTION', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], false, false, true],
    ['Keuangan KASIR', ['username' => 'kasir1', 'jobdesk' => 'KASIR', 'departemen' => 'Kasir', 'lv' => 1], false, false, true],
    ['ADMINICS (non-strict admin)', ['username' => 'admics', 'jobdesk' => 'ADMINICS', 'departemen' => 'DEP01', 'lv' => 1], false, false, false],
    ['Logistik ADMIN GUDANG', ['username' => 'adm_gudang', 'jobdesk' => 'ADMIN GUDANG', 'departemen' => 'LOGISTIC', 'lv' => 1], false, false, false],
    ['HRD', ['username' => 'luluk', 'jobdesk' => 'ADMIN HR', 'departemen' => 'HRD', 'lv' => 1], false, false, false],
    ['IT Software non-admin', ['username' => 'bram', 'jobdesk' => 'IT SOFTWARE', 'departemen' => 'IT', 'lv' => 1], false, false, false],
];

foreach ($roleMatrix as $case) {
    list($label, $sessData, $expBuffer, $expReadOnly, $expPricelist) = $case;
    $session = new CardTestSession($sessData);
    assertTrue(stock_buffer_can_access($session) === $expBuffer, "{$label}: stock_buffer_can_access tidak sesuai");
    assertTrue(stock_buffer_is_read_only($session) === $expReadOnly, "{$label}: stock_buffer_is_read_only tidak sesuai");
    assertTrue(pricelist_has_default_role_access($session) === $expPricelist, "{$label}: pricelist_has_default_role_access tidak sesuai");
}

// 2. Uji M_Dashboard::module_sections() dengan simulasi tb_dashboard_section_menus yang dikustomisasi
$defaultDbTables = [
    'tb_dashboard_section_menus' => [
        // Simulasi section keuangan_sales yang sudah dikustomisasi sebelumnya (tanpa baris buffer_stock / pricelist_barang)
        ['id' => 1, 'section_key' => 'keuangan_sales', 'menu_key' => 'stok_online', 'is_visible' => 1, 'sort_order' => 1],
        ['id' => 2, 'section_key' => 'keuangan_sales', 'menu_key' => 'sales_order', 'is_visible' => 1, 'sort_order' => 2],
        ['id' => 3, 'section_key' => 'it', 'menu_key' => 'kas_bon', 'is_visible' => 1, 'sort_order' => 1],
    ],
    'tb_pricelist_view_config' => [
        [
            'id_config' => 1,
            'target_type' => 'GLOBAL',
            'target_value' => 'DEFAULT',
            'allow_access' => 0,
            'allowed_tabs_json' => json_encode(['UTAMA', 'MULSA', 'PRODUK_ABC']),
            'allowed_columns_json' => json_encode(['kode_barang', 'deskripsi', 'kategori', 'suplier', 'harga_r1', 'harga_r2', 'harga_program', 'tier_qty', 'keterangan', 'tgl_info']),
            'allowed_actions_json' => json_encode(['export_excel']),
            'default_display_mode' => 'BADGE',
        ],
    ],
    'tb_user_dashboard_access' => [],
    'tb_menu' => [],
];

$extractKeys = function (array $sections) {
    $keys = [];
    foreach ($sections as $sec) {
        foreach (($sec['menus'] ?? []) as $m) {
            $keys[] = $m['menu_key'];
        }
    }
    return array_values(array_unique($keys));
};

$runDashboardFor = function (array $sessData, array $tables) {
    $db = new CardTestDb($tables);
    $session = new CardTestSession($sessData);
    $ci = new stdClass();
    $ci->session = $session;
    $ci->db = $db;
    $ci->load = new CardTestLoader();
    $GLOBALS['__CI_MOCK'] = $ci;

    $dash = new M_Dashboard();
    $dash->session = $session;
    $dash->db = $db;
    $dash->load = $ci->load;

    $ctx = $dash->current_user_context();
    $sections = $dash->module_sections($ctx);
    return [$dash, $sections];
};

// Admin: lihat kedua card di tab ADMIN
list($dashObj, $adminSections) = $runDashboardFor(
    ['id' => 205, 'username' => 'admin', 'jobdesk' => 'ADMIN', 'departemen' => 'DEP01', 'lv' => 99, 'is_admin_dashboard' => true],
    $defaultDbTables
);
assertTrue(isset($adminSections['admin']), 'Admin harus memiliki tab ADMIN');
$adminKeys = array_column($adminSections['admin']['menus'], 'menu_key');
assertTrue(in_array('buffer_stock', $adminKeys, true), 'Admin harus melihat card buffer_stock');
assertTrue(in_array('pricelist_barang', $adminKeys, true), 'Admin harus melihat card pricelist_barang');

// Purchasing: lihat buffer_stock saja, tidak melihat pricelist_barang
list(, $purchSections) = $runDashboardFor(
    ['id' => 225, 'username' => 'purchasing', 'jobdesk' => 'admin_purchasing', 'departemen' => 'DEP01', 'lv' => 1],
    $defaultDbTables
);
assertTrue(isset($purchSections['purchasing']), 'Purchasing harus masuk section purchasing');
$purchKeys = $extractKeys($purchSections);
assertTrue(in_array('buffer_stock', $purchKeys, true), 'Purchasing harus melihat card buffer_stock');
assertTrue(!in_array('pricelist_barang', $purchKeys, true), 'Purchasing tidak boleh melihat card pricelist_barang');

// Sales: melihat kedua card di section keuangan_sales
list(, $salesSections) = $runDashboardFor(
    ['id' => 62, 'username' => 'yuyun', 'jobdesk' => 'SALES COUNTER', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1],
    $defaultDbTables
);
$salesKeys = $extractKeys($salesSections);
assertTrue(in_array('buffer_stock', $salesKeys, true), 'Sales harus melihat card buffer_stock');
assertTrue(in_array('pricelist_barang', $salesKeys, true), 'Sales harus melihat card pricelist_barang');

// Keuangan murni: melihat pricelist_barang saja, tidak melihat buffer_stock
list(, $keuSections) = $runDashboardFor(
    ['id' => 44, 'username' => 'ika', 'jobdesk' => 'ADMIN FINANCE ', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1],
    $defaultDbTables
);
$keuKeys = $extractKeys($keuSections);
assertTrue(!in_array('buffer_stock', $keuKeys, true), 'Keuangan murni tidak boleh melihat card buffer_stock');
assertTrue(in_array('pricelist_barang', $keuKeys, true), 'Keuangan harus melihat card pricelist_barang');

// ADMINICS, Logistik, HRD, IT non-admin: tidak melihat keduanya
foreach ([
    ['id' => 166, 'username' => 'admics', 'jobdesk' => 'ADMINICS', 'departemen' => 'DEP01', 'lv' => 1],
    ['id' => 209, 'username' => 'adm_gd', 'jobdesk' => 'ADMIN GUDANG', 'departemen' => 'LOGISTIC', 'lv' => 1],
    ['id' => 19, 'username' => 'luluk', 'jobdesk' => 'ADMIN HR', 'departemen' => 'HRD', 'lv' => 1],
    ['id' => 27, 'username' => 'bram', 'jobdesk' => 'IT SOFTWARE', 'departemen' => 'IT', 'lv' => 1],
] as $nonAccessUser) {
    list(, $otherSections) = $runDashboardFor($nonAccessUser, $defaultDbTables);
    $otherKeys = $extractKeys($otherSections);
    assertTrue(!in_array('buffer_stock', $otherKeys, true), $nonAccessUser['username'] . ' tidak boleh melihat buffer_stock');
    assertTrue(!in_array('pricelist_barang', $otherKeys, true), $nonAccessUser['username'] . ' tidak boleh melihat pricelist_barang');
}

// Override gembok tb_user_dashboard_access
$lockedTables = $defaultDbTables;
$lockedTables['tb_user_dashboard_access'] = [
    ['user_id' => 62, 'menu_key' => 'buffer_stock', 'is_allowed' => 0],
    ['user_id' => 62, 'menu_key' => 'pricelist_barang', 'is_allowed' => 0],
];
list(, $lockedSalesSections) = $runDashboardFor(
    ['id' => 62, 'username' => 'yuyun', 'jobdesk' => 'SALES COUNTER', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1],
    $lockedTables
);
$lockedMap = [];
foreach ($lockedSalesSections['keuangan_sales']['menus'] as $m) {
    $lockedMap[$m['menu_key']] = !empty($m['is_locked']);
}
assertTrue(($lockedMap['buffer_stock'] ?? false) === true, 'Override gembok harus mengunci buffer_stock');
assertTrue(($lockedMap['pricelist_barang'] ?? false) === true, 'Override gembok harus mengunci pricelist_barang');

// 3. Uji resolusi rute M_Dashboard::resolve_menu_by_request()
$routeExpectations = [
    ['stock/buffer', 'stock/c_stock/buffer', 'buffer_stock'],
    ['stock/buffer/items', 'stock/c_stock/buffer_items', 'buffer_stock'],
    ['stock/buffer/summary', 'stock/c_stock/buffer_summary', 'buffer_stock'],
    ['', 'stock/c_stock/buffer_items', 'buffer_stock'],
    ['stock', 'stock/c_stock/index', 'stok_online'],
    ['pricelist', 'c_pricelist/index', 'pricelist_barang'],
];
foreach ($routeExpectations as $re) {
    list($uri, $ctrl, $expKey) = $re;
    $res = $dashObj->resolve_menu_by_request($uri, $ctrl);
    assertTrue(($res['menu_key'] ?? '') === $expKey, "Route ({$uri}, {$ctrl}) harus resolve ke {$expKey}");
}

// 4. Uji proteksi server C_Stock untuk peran non-akses (Keuangan, Logistik, HRD, IT, ADMINICS)
$stockClass = new ReflectionClass('C_Stock');
$stockCtrl = $stockClass->newInstanceWithoutConstructor();
foreach ([
    ['username' => 'ika', 'jobdesk' => 'ADMIN FINANCE ', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1],
    ['username' => 'admics', 'jobdesk' => 'ADMINICS', 'departemen' => 'DEP01', 'lv' => 1],
    ['username' => 'luluk', 'jobdesk' => 'ADMIN HR', 'departemen' => 'HRD', 'lv' => 1],
    ['username' => 'bram', 'jobdesk' => 'IT SOFTWARE', 'departemen' => 'IT', 'lv' => 1],
] as $deniedUser) {
    $sess = new CardTestSession($deniedUser);
    $stockCtrl->session = $sess;
    $GLOBALS['__REDIRECTED_TO'] = null;
    $stockCtrl->buffer();
    assertTrue($GLOBALS['__REDIRECTED_TO'] === 'dashboard', $deniedUser['username'] . ' harus di-redirect ke dashboard saat membuka buffer()');

    foreach (['buffer_summary', 'buffer_items', 'buffer_update_min', 'buffer_update_note', 'buffer_export'] as $m) {
        ob_start();
        ob_start();
        $stockCtrl->$m();
        $payload = json_decode(ob_get_clean(), true);
        assertTrue(http_response_code() === 403, "{$m} harus mengembalikan HTTP 403 untuk {$deniedUser['username']}");
        assertTrue(($payload['status'] ?? '') === 'error', "{$m} harus mengembalikan status error JSON");
    }
}

// 5. Uji M_Pricelist::resolve_effective_view_config()
$plClass = new ReflectionClass('M_Pricelist');
$plModel = $plClass->newInstanceWithoutConstructor();
$plModel->load = new CardTestLoader();

$runPricelistCfg = function (array $sessData, array $configRows) use ($plModel) {
    $db = new CardTestDb(['tb_pricelist_view_config' => $configRows]);
    $session = new CardTestSession($sessData);
    $ci = new stdClass();
    $ci->session = $session;
    $ci->db = $db;
    $ci->load = $plModel->load;
    $GLOBALS['__CI_MOCK'] = $ci;

    $plModel->session = $session;
    $plModel->db = $db;
    return $plModel->resolve_effective_view_config();
};

$baseCfgRows = $defaultDbTables['tb_pricelist_view_config'];
assertTrue($runPricelistCfg(['username' => 'admin', 'jobdesk' => 'ADMIN', 'lv' => 99], $baseCfgRows)['allow_access'] === 1, 'Pricelist Admin harus allow_access=1');
assertTrue($runPricelistCfg(['username' => 'yuyun', 'jobdesk' => 'SALES COUNTER', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], $baseCfgRows)['allow_access'] === 1, 'Pricelist Sales harus allow_access=1');
assertTrue($runPricelistCfg(['username' => 'ika', 'jobdesk' => 'ADMIN FINANCE ', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], $baseCfgRows)['allow_access'] === 1, 'Pricelist Keuangan harus allow_access=1');
assertTrue($runPricelistCfg(['username' => 'purchasing', 'jobdesk' => 'admin_purchasing', 'departemen' => 'DEP01', 'lv' => 1], $baseCfgRows)['allow_access'] === 0, 'Pricelist Purchasing harus allow_access=0');
assertTrue($runPricelistCfg(['username' => 'admics', 'jobdesk' => 'ADMINICS', 'departemen' => 'DEP01', 'lv' => 1], $baseCfgRows)['allow_access'] === 0, 'Pricelist ADMINICS harus allow_access=0');
assertTrue($runPricelistCfg(['username' => 'bram', 'jobdesk' => 'IT SOFTWARE', 'departemen' => 'IT', 'lv' => 1], $baseCfgRows)['allow_access'] === 0, 'Pricelist IT non-admin harus allow_access=0');

// Override ROLE / USER di tb_pricelist_view_config harus dihormati
$overrideRows = $baseCfgRows;
$overrideRows[] = [
    'id_config' => 2,
    'target_type' => 'USER',
    'target_value' => 'ika',
    'allow_access' => 0,
    'allowed_tabs_json' => json_encode(['UTAMA']),
    'allowed_columns_json' => json_encode(['kode_barang', 'deskripsi']),
    'allowed_actions_json' => json_encode([]),
    'default_display_mode' => 'BADGE',
];
$overrideRows[] = [
    'id_config' => 3,
    'target_type' => 'ROLE',
    'target_value' => 'IT SOFTWARE',
    'allow_access' => 1,
    'allowed_tabs_json' => json_encode(['UTAMA']),
    'allowed_columns_json' => json_encode(['kode_barang', 'deskripsi', 'harga_r1']),
    'allowed_actions_json' => json_encode([]),
    'default_display_mode' => 'BADGE',
];
assertTrue($runPricelistCfg(['username' => 'ika', 'jobdesk' => 'ADMIN FINANCE ', 'departemen' => 'KEUANGAN & SALES ', 'lv' => 1], $overrideRows)['allow_access'] === 0, 'Override USER allow_access=0 pada tb_pricelist_view_config harus diprioritaskan');
assertTrue($runPricelistCfg(['username' => 'bram', 'jobdesk' => 'IT SOFTWARE', 'departemen' => 'IT', 'lv' => 1], $overrideRows)['allow_access'] === 1, 'Override ROLE allow_access=1 pada tb_pricelist_view_config harus diprioritaskan');

echo "LULUS: seluruh pengujian card Buffer Stock & Pricelist Barang, matriks peran, resolusi rute, dan proteksi server.\n";
