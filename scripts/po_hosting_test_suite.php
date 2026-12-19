<?php
// Uji checkpoint memakai salinan lokal yang sudah tersinkron; sumber hanya dibaca.
class PoHostingTestSuite
{
    private $ci;
    public function __construct($ci) { $this->ci=$ci; }
    private function check($condition,$message)
    {
        if (!$condition) throw new RuntimeException('GAGAL: '.$message);
        echo 'LULUS: '.$message.PHP_EOL;
    }
    public function run($model)
    {
        if ($this->ci->db->database!=='kiucoid_karismaerp_local') throw new RuntimeException('Uji ini hanya untuk database lokal.');
        // Reproduksi pencocokan pertama CI3, termasuk wildcard yang sebelumnya menelan route sinkronisasi.
        $route=[];
        require APPPATH.'config/routes.php';
        foreach (['ics/po-sync-history'=>'api/C_PoSync/history','ics/po-sync-auto'=>'api/C_PoSync/poll',
                  'ics/po-sync-reconcile'=>'api/C_PoSync/reconcile','ics/global'=>'logistik/C_Logistik/ics/global'] as $uri=>$expected) {
            $resolved=null;
            foreach ($route as $pattern=>$target) {
                if (!is_string($target)) continue;
                $pattern=str_replace([':any',':num'],['[^/]+','[0-9]+'],$pattern);
                if (preg_match('#^'.$pattern.'$#',$uri)) {
                    $resolved=preg_replace('#^'.$pattern.'$#',$target,$uri);
                    break;
                }
            }
            $this->check($resolved===$expected,'Route web '.$uri.' mengarah ke controller yang benar.');
        }
        $db=$this->ci->db;
        $lockName='ics_po_sync_'.sha1($db->database);
        $locked=$db->query('SELECT GET_LOCK(?,30) acquired',[$lockName])->row_array();
        if (empty($locked['acquired'])) throw new RuntimeException('Sinkronisasi lain masih berjalan.');
        try {
            $this->check(!$model->checkReadiness(),'Skema integrasi lokal siap.');
            $missingBefore=$db->where('state','SOURCE_MISSING')->count_all_results('tbpo_sync_records');
            $first=$model->run(false,'test/checkpoint',-1);
            $this->check(!empty($first['status']) && !empty($first['pending']),'Batch pertama menyimpan checkpoint tanpa menyelesaikan scan.');
            $run=$db->get_where('tbpo_sync_runs',['id'=>$first['run_id']])->row_array();
            $progress=json_decode($run['summary'],true);
            $this->check($run['status']==='RUNNING' && $progress['next_cursor']>0 && $progress['upper_id']>=$progress['next_cursor'],'Cursor dan batas snapshot tersimpan.');
            $this->check($db->where('state','SOURCE_MISSING')->count_all_results('tbpo_sync_records')===$missingBefore,'Scan belum lengkap tidak menandai PO hilang.');
            $next=$model->run(true,'test/resume',-1);
            $run=$db->get_where('tbpo_sync_runs',['id'=>$first['run_id']])->row_array();
            $nextProgress=json_decode($run['summary'],true);
            $this->check(!empty($next['pending']) && $next['run_id']===$first['run_id'] && $nextProgress['next_cursor']>$progress['next_cursor'],'Pemeriksaan otomatis melanjutkan run yang sama melewati pembatas interval.');
            $last=$model->run(false,'test/complete',0);
            $this->check(!empty($last['status']) && empty($last['pending']) && $last['run_id']===$first['run_id'],'CLI menyelesaikan checkpoint web pada run yang sama.');
            $this->check($last['total_fetched']>$next['total_fetched'] && $last['failed']===0,'Statistik terakumulasi sampai seluruh sumber selesai dipindai.');
            $wait=$model->run(true,'test/interval',-1);
            $this->check(empty($wait['pending']) && $wait['run_id']===$last['run_id'],'Run sukses mengikuti interval tanpa membuat run baru.');
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)',[$lockName]);
        }
    }
}
