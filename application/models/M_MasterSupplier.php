<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model M_MasterSupplier
 * Mengelola operasi CRUD Master Supplier pada tabel tbpo_suplier
 * beserta sinkronisasi id_suplier dan pengecekan relasi data.
 */
class M_MasterSupplier extends CI_Model
{
    private $table = 'tbpo_suplier';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    /**
     * Memastikan struktur tabel tbpo_suplier siap untuk operasi CRUD:
     * id AUTO_INCREMENT PRIMARY KEY, tidak ada id/id_suplier bernilai 0/NULL.
     */
    public function ensure_schema()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if (!$this->db->table_exists($this->table)) {
            return;
        }

        // Perbaiki id yang masih 0 atau NULL
        $zeroIdCount = (int)$this->db->query("SELECT COUNT(*) AS total FROM `{$this->table}` WHERE id IS NULL OR id <= 0")->row()->total;
        if ($zeroIdCount > 0) {
            $this->db->query("SET @max_sup_id := (SELECT COALESCE(MAX(id), 0) FROM `{$this->table}`)");
            $this->db->query("UPDATE `{$this->table}` SET `id` = (@max_sup_id := @max_sup_id + 1) WHERE `id` IS NULL OR `id` <= 0");
        }

        // Perbaiki id_suplier yang masih NULL atau 0
        $nullSupCount = (int)$this->db->query("SELECT COUNT(*) AS total FROM `{$this->table}` WHERE id_suplier IS NULL OR id_suplier <= 0")->row()->total;
        if ($nullSupCount > 0) {
            $this->db->query("SET @max_sup_id_sup := (SELECT COALESCE(MAX(id_suplier), 0) FROM `{$this->table}`)");
            $this->db->query("UPDATE `{$this->table}` SET `id_suplier` = (@max_sup_id_sup := @max_sup_id_sup + 1) WHERE `id_suplier` IS NULL OR `id_suplier` <= 0");
        }

        $pkRow = $this->db->query(
            "SELECT COUNT(*) AS total FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_TYPE = 'PRIMARY KEY'",
            [$this->table]
        )->row_array();
        if ((int)($pkRow['total'] ?? 0) === 0) {
            $this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (`id`)");
        }
    }

    public function get_next_id_suplier()
    {
        $row = $this->db->select('COALESCE(MAX(id_suplier), 0) + 1 AS next_id', false)
            ->get($this->table)
            ->row_array();
        return (int)($row['next_id'] ?? 1);
    }

    private function base_query($search = '', $pengakuan = '')
    {
        $hasBarangTable = $this->db->table_exists('tbpo_barang');

        $select = "
            s.id,
            s.id_suplier,
            COALESCE(s.kd_suplier, '') AS kd_suplier,
            COALESCE(s.nama_suplier, '') AS nama_suplier,
            COALESCE(s.alamat_suplier, '') AS alamat_suplier,
            COALESCE(s.no_telpon, '') AS no_telpon,
            COALESCE(s.no_fax, '') AS no_fax,
            COALESCE(s.email, '') AS email,
            COALESCE(s.gbr_logo, '') AS gbr_logo,
            COALESCE(s.pengakuan_konsinyasi, 'SAAT_LPB') AS pengakuan_konsinyasi,
        ";
        $select .= $hasBarangTable
            ? "COALESCE(b.jumlah_barang, 0) AS jumlah_barang"
            : "0 AS jumlah_barang";

        $this->db->select($select, false);
        $this->db->from($this->table . ' s');

        if ($hasBarangTable) {
            $subQuery = "(SELECT kd_suplier, COUNT(*) AS jumlah_barang FROM tbpo_barang WHERE kd_suplier IS NOT NULL AND TRIM(kd_suplier) != '' GROUP BY kd_suplier)";
            $this->db->join($subQuery . ' b', 'b.kd_suplier = s.kd_suplier', 'left', false);
        }

        $search = trim((string)$search);
        if ($search !== '') {
            $this->db->group_start();
            $this->db->like('s.kd_suplier', $search);
            $this->db->or_like('s.nama_suplier', $search);
            $this->db->or_like('s.alamat_suplier', $search);
            $this->db->or_like('s.no_telpon', $search);
            $this->db->or_like('s.email', $search);
            $this->db->group_end();
        }

        $pengakuan = strtoupper(trim((string)$pengakuan));
        if (in_array($pengakuan, ['SAAT_LPB', 'SAAT_TERJUAL'], true)) {
            $this->db->where('s.pengakuan_konsinyasi', $pengakuan);
        }
    }

    public function get_all($search = '', $pengakuan = '', $limit = 50, $offset = 0, $sortBy = 'nama_suplier', $sortDir = 'ASC')
    {
        $this->ensure_schema();
        $this->base_query($search, $pengakuan);

        $allowedSort = [
            'id'                   => 's.id',
            'id_suplier'           => 's.id_suplier',
            'kd_suplier'           => 's.kd_suplier',
            'nama_suplier'         => 's.nama_suplier',
            'email'                => 's.email',
            'pengakuan_konsinyasi' => 's.pengakuan_konsinyasi',
            'jumlah_barang'        => 'jumlah_barang',
        ];
        $orderColumn = isset($allowedSort[$sortBy]) ? $allowedSort[$sortBy] : 's.nama_suplier';
        $direction = strtoupper((string)$sortDir) === 'DESC' ? 'DESC' : 'ASC';

        $this->db->order_by($orderColumn, $direction);
        if ($orderColumn !== 's.id') {
            $this->db->order_by('s.id', 'ASC');
        }
        $this->db->limit((int)$limit, (int)$offset);

        return $this->db->get()->result_array();
    }

    public function count_all()
    {
        $this->ensure_schema();
        return (int)$this->db->count_all($this->table);
    }

    public function count_filtered($search = '', $pengakuan = '')
    {
        $this->ensure_schema();
        $this->base_query($search, $pengakuan);
        return (int)$this->db->count_all_results();
    }

    public function get_by_id($id)
    {
        $this->ensure_schema();
        $this->base_query();
        $this->db->where('s.id', (int)$id);
        return $this->db->get()->row_array();
    }

    public function get_raw_by_id($id)
    {
        $this->ensure_schema();
        return $this->db->where('id', (int)$id)->get($this->table)->row_array();
    }

    public function get_by_id_suplier($idSuplier)
    {
        $this->ensure_schema();
        $this->base_query();
        $this->db->where('s.id_suplier', (int)$idSuplier);
        return $this->db->get()->row_array();
    }

    public function get_by_kode($kdSuplier, $excludeId = 0)
    {
        $this->ensure_schema();
        $this->db->from($this->table);
        $this->db->where('UPPER(TRIM(kd_suplier))', strtoupper(trim((string)$kdSuplier)));
        if ((int)$excludeId > 0) {
            $this->db->where('id !=', (int)$excludeId);
        }
        return $this->db->get()->row_array();
    }

    public function store(array $input)
    {
        $this->ensure_schema();

        $idSuplier = isset($input['id_suplier']) && (int)$input['id_suplier'] > 0
            ? (int)$input['id_suplier']
            : $this->get_next_id_suplier();

        $pengakuan = strtoupper(trim((string)($input['pengakuan_konsinyasi'] ?? 'SAAT_LPB')));
        if (!in_array($pengakuan, ['SAAT_LPB', 'SAAT_TERJUAL'], true)) {
            $pengakuan = 'SAAT_LPB';
        }

        $data = [
            'id_suplier'           => $idSuplier,
            'kd_suplier'           => strtoupper(trim((string)$input['kd_suplier'])),
            'nama_suplier'         => trim((string)$input['nama_suplier']),
            'alamat_suplier'       => trim((string)($input['alamat_suplier'] ?? '')),
            'no_telpon'            => trim((string)($input['no_telpon'] ?? '')),
            'no_fax'               => trim((string)($input['no_fax'] ?? '')),
            'email'                => trim((string)($input['email'] ?? '')),
            'gbr_logo'             => trim((string)($input['gbr_logo'] ?? '')),
            'pengakuan_konsinyasi' => $pengakuan,
        ];

        if (!$this->db->insert($this->table, $data)) {
            return 0;
        }

        return (int)$this->db->insert_id();
    }

    public function update($id, array $input)
    {
        $this->ensure_schema();

        $pengakuan = strtoupper(trim((string)($input['pengakuan_konsinyasi'] ?? 'SAAT_LPB')));
        if (!in_array($pengakuan, ['SAAT_LPB', 'SAAT_TERJUAL'], true)) {
            $pengakuan = 'SAAT_LPB';
        }

        $data = [
            'kd_suplier'           => strtoupper(trim((string)$input['kd_suplier'])),
            'nama_suplier'         => trim((string)$input['nama_suplier']),
            'alamat_suplier'       => trim((string)($input['alamat_suplier'] ?? '')),
            'no_telpon'            => trim((string)($input['no_telpon'] ?? '')),
            'no_fax'               => trim((string)($input['no_fax'] ?? '')),
            'email'                => trim((string)($input['email'] ?? '')),
            'gbr_logo'             => trim((string)($input['gbr_logo'] ?? '')),
            'pengakuan_konsinyasi' => $pengakuan,
        ];

        if (isset($input['id_suplier']) && (int)$input['id_suplier'] > 0) {
            $data['id_suplier'] = (int)$input['id_suplier'];
        }

        return (bool)$this->db->where('id', (int)$id)->update($this->table, $data);
    }

    /**
     * Memeriksa apakah supplier masih digunakan oleh data barang atau PO.
     */
    public function check_dependencies(array $supplierRow)
    {
        $kdSuplier = trim((string)($supplierRow['kd_suplier'] ?? ''));
        $barangCount = 0;
        $poCount = 0;

        if ($kdSuplier !== '') {
            if ($this->db->table_exists('tbpo_barang')) {
                $barangCount = (int)$this->db->where('kd_suplier', $kdSuplier)->count_all_results('tbpo_barang');
            }
            if ($this->db->table_exists('tbpo_po')) {
                $poCount = (int)$this->db->where('kd_suplier', $kdSuplier)->count_all_results('tbpo_po');
            }
        }

        return [
            'barang_count' => $barangCount,
            'po_count'     => $poCount,
            'has_relation' => ($barangCount > 0 || $poCount > 0),
        ];
    }

    /**
     * Mengambil beberapa sample barang yang terhubung dengan kode supplier tertentu.
     */
    public function get_sample_items_by_kode($kdSuplier, $limit = 10)
    {
        $kdSuplier = trim((string)$kdSuplier);
        if ($kdSuplier === '' || !$this->db->table_exists('tbpo_barang')) {
            return [];
        }

        return $this->db->select('id_barang, kode_barang, nama_barang, satuan, is_active')
            ->from('tbpo_barang')
            ->where('kd_suplier', $kdSuplier)
            ->order_by('kode_barang', 'ASC')
            ->limit((int)$limit)
            ->get()
            ->result_array();
    }

    public function delete($id)
    {
        $this->ensure_schema();
        return (bool)$this->db->where('id', (int)$id)->delete($this->table);
    }

    public function summary_stats()
    {
        $this->ensure_schema();
        $row = $this->db->query("SELECT
            COUNT(*) AS total_supplier,
            SUM(CASE WHEN pengakuan_konsinyasi = 'SAAT_LPB' THEN 1 ELSE 0 END) AS saat_lpb,
            SUM(CASE WHEN pengakuan_konsinyasi = 'SAAT_TERJUAL' THEN 1 ELSE 0 END) AS saat_terjual
            FROM `{$this->table}`")->row_array();

        $supplierWithItems = 0;
        if ($this->db->table_exists('tbpo_barang')) {
            $itemRow = $this->db->query("SELECT COUNT(DISTINCT s.id) AS total
                FROM `{$this->table}` s
                INNER JOIN tbpo_barang b ON b.kd_suplier = s.kd_suplier
                WHERE s.kd_suplier IS NOT NULL AND TRIM(s.kd_suplier) != ''")->row_array();
            $supplierWithItems = (int)($itemRow['total'] ?? 0);
        }

        return [
            'total_supplier'      => (int)($row['total_supplier'] ?? 0),
            'saat_lpb'            => (int)($row['saat_lpb'] ?? 0),
            'saat_terjual'        => (int)($row['saat_terjual'] ?? 0),
            'supplier_with_items' => $supplierWithItems,
        ];
    }
}
