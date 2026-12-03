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

        $fields = $this->db->list_fields('tb_sso_identity');
        if (in_array('external_sub', $fields, true) && in_array('local_user_id', $fields, true)) {
            $query = $this->db->select('k.*')
                ->from('tb_sso_identity s')
                ->join('tb_karyawan k', 'k.id = s.local_user_id', 'inner')
                ->where('s.auth_source', $auth_source)
                ->where('s.external_sub', $sub);

            // This application authenticates against tb_karyawan. Accept legacy
            // table labels only when the saved local username also matches that row.
            if (in_array('local_auth_table', $fields, true)) {
                $query->where_in('s.local_auth_table', array('tb_karyawan', 'tb_user', 'tb_users'));
            }
            return $query->get()->row();
        }

        return $this->db->select('k.*')
            ->from('tb_sso_identity s')
            ->join('tb_karyawan k', 'k.id = s.karyawan_id', 'inner')
            ->where('s.auth_source', $auth_source)
            ->where('s.subject', $sub)
            ->get()->row();
    }

    public function save_sso_mapping($karyawan_id, $auth_source, $sub, $allow_reassign = false)
    {
        if (!$this->db->table_exists('tb_sso_identity')) {
            return false;
        }

        $fields = $this->db->list_fields('tb_sso_identity');
        if (in_array('external_sub', $fields, true) && in_array('local_user_id', $fields, true)) {
            $account = $this->db->select('id, username')->where('id', (int) $karyawan_id)
                ->get('tb_karyawan')->row();
            if (!$account) {
                return false;
            }

            $existing = $this->db->where('auth_source', $auth_source)
                ->where('external_sub', $sub)->get('tb_sso_identity')->row();
            if ($existing) {
                $allowed_tables = array('tb_karyawan', 'tb_user', 'tb_users');
                $valid_table = !isset($existing->local_auth_table) ||
                    in_array($existing->local_auth_table, $allowed_tables, true);
                if (!$valid_table || ((int) $existing->local_user_id !== (int) $karyawan_id && !$allow_reassign)) {
                    return false;
                }

                // An explicit Portal client-account assignment is authoritative.
                // Keep the local snapshot synchronized with the account selected above.
                $update = array();
                if ((int) $existing->local_user_id !== (int) $karyawan_id) {
                    $update['local_user_id'] = (int) $karyawan_id;
                }
                if (in_array('local_auth_table', $fields, true) && $existing->local_auth_table !== 'tb_karyawan') {
                    $update['local_auth_table'] = 'tb_karyawan';
                }
                if (in_array('local_username', $fields, true) &&
                    (!isset($existing->local_username) || $existing->local_username !== $account->username)) {
                    $update['local_username'] = $account->username;
                }
                if ($update) {
                    if (in_array('updated_at', $fields, true)) {
                        $update['updated_at'] = date('Y-m-d H:i:s');
                    }
                    $ok = $this->db->where('id', $existing->id)->update('tb_sso_identity', $update);
                    if (!$ok || $this->db->trans_status() === false) {
                        return false;
                    }
                }
                return true;
            }

            $mapping = array(
                'auth_source' => $auth_source,
                'external_sub' => $sub,
                'local_auth_table' => 'tb_karyawan',
                'local_user_id' => (int) $karyawan_id,
                'local_username' => $account->username,
                'updated_at' => date('Y-m-d H:i:s')
            );
            if (in_array('provider', $fields, true)) {
                $mapping['provider'] = 'https://portal.karismaerp.com';
            }
            if (in_array('created_at', $fields, true)) {
                $mapping['created_at'] = date('Y-m-d H:i:s');
            }
            $mapping = array_intersect_key($mapping, array_flip($fields));
            $this->db->insert('tb_sso_identity', $mapping);
            return $this->db->affected_rows() === 1;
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
