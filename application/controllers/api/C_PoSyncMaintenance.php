<?php
defined('BASEPATH') or exit('No direct script access allowed');
class C_PoSyncMaintenance extends CI_Controller
{
    public function index($mode='preview')
    {
        if (!is_cli()) { show_404(); return; }
        $path=(string)getenv('KIUPO_MAINTENANCE_PLAN');
        $digest=(string)getenv('KIUPO_MAINTENANCE_APPROVAL');
        $actor=(string)getenv('KIUPO_MAINTENANCE_ACTOR');
        try {
            if (!in_array($mode,['preview','apply'],true) || !is_file($path) || ($mode==='apply' && ($digest==='' || $actor===''))) throw new RuntimeException('Gunakan index.php api/C_PoSyncMaintenance/index preview|apply dengan environment KIUPO_MAINTENANCE_PLAN, KIUPO_MAINTENANCE_APPROVAL, KIUPO_MAINTENANCE_ACTOR.');
            $plan=json_decode(file_get_contents($path),true);
            if (!is_array($plan)) throw new RuntimeException('JSON rencana tidak valid.');
            $this->load->model('Api/M_PoSyncMaintenance');
            echo json_encode($this->M_PoSyncMaintenance->execute($plan,$mode==='apply'?$digest:'',$actor),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
        } catch (Throwable $error) {
            fwrite(STDERR,$error->getMessage().PHP_EOL); exit(1);
        }
    }
}
