<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Stock_cost_schema
{
    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->database();
    }

    public function ensure()
    {
        foreach (['tberp_stock_batch', 'tberp_stock_ledger'] as $table) {
            if (!$this->CI->db->table_exists($table)) {
                return false;
            }
            if (!$this->CI->db->field_exists('unit_cost', $table)) {
                $this->CI->db->query("ALTER TABLE `{$table}` ADD COLUMN `unit_cost` DECIMAL(18,8) NOT NULL DEFAULT 0.00000000");
            }
            if (!$this->CI->db->field_exists('inventory_value', $table)) {
                $this->CI->db->query("ALTER TABLE `{$table}` ADD COLUMN `inventory_value` DECIMAL(20,2) NOT NULL DEFAULT 0.00");
            }
            if ($table === 'tberp_stock_ledger' && !$this->CI->db->field_exists('source_detail_id', $table)) {
                $this->CI->db->query("ALTER TABLE `{$table}` ADD COLUMN `source_detail_id` BIGINT NULL DEFAULT NULL");
            }
            if ($table === 'tberp_stock_ledger') {
                $index = $this->CI->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = 'idx_stock_ledger_source_detail'")->row_array();
                if (!$index) $this->CI->db->query("ALTER TABLE `{$table}` ADD INDEX `idx_stock_ledger_source_detail` (`source_detail_id`)");
            }
        }
        return true;
    }
}
