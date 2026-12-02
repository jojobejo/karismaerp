<?php
defined('BASEPATH') or exit('No direct script access allowed');
/**
 *
 */
class M_Auth extends CI_Model
{
    function cek_username($username)
    {
        $this->db->where('username', $username);
        return $this->db->get('tb_karyawan');
    }

    function cek_password($username)
    {
        $this->db->where('username', $username);
        return $this->db->get('tb_karyawan')->result();
    }

    public function find_active_account_by_username($username)
    {
        return $this->db->where('username', $username)->get('tb_karyawan')->row();
    }

    public function find_sso_account($auth_source, $sub)
    {
        if (!$this->db->table_exists('tb_sso_identity')) {
            return null;
        }
        return $this->db->select('k.*')
            ->from('tb_sso_identity s')
            ->join('tb_karyawan k', 'k.id = s.karyawan_id', 'inner')
            ->where('s.auth_source', $auth_source)
            ->where('s.subject', $sub)
            ->get()->row();
    }

    public function save_sso_mapping($karyawan_id, $auth_source, $sub)
    {
        if (!$this->db->table_exists('tb_sso_identity')) {
            return false;
        }
        $existing = $this->db->where('auth_source', $auth_source)
            ->where('subject', $sub)->get('tb_sso_identity')->row();
        if ($existing) {
            return (int) $existing->karyawan_id === (int) $karyawan_id;
        }

        $this->db->insert('tb_sso_identity', array(
            'karyawan_id' => (int) $karyawan_id,
            'auth_source' => $auth_source,
            'subject' => $sub,
            'created_at' => date('Y-m-d H:i:s')
        ));
        return $this->db->affected_rows() === 1;
    }
    
}
