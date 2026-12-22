<?php
// Pengujian integrasi nyata pada database lokal; seluruh fixture di-rollback.
class PoSyncTestSuite
{
    private $ci;
    private $checks=0;
    public function __construct($ci) { $this->ci=$ci; }
    private function check($condition,$message) {
        if (!$condition) throw new RuntimeException('GAGAL: '.$message);
        $this->checks++; echo 'LULUS: '.$message.PHP_EOL;
    }
    public function run($model)
    {
        $db=$this->ci->db;
        if ($db->database!=='kiucoid_karismaerp_local') throw new RuntimeException('Fixture hanya untuk database lokal.');
        $this->ci->config->load('po_integration');
        $reflect=new ReflectionClass($model);
        foreach (['source'=>'kiupobaru_dev','runId'=>0,'actor'=>'test/rollback','statistics'=>['detail_count'=>0]] as $name=>$value) {
            $property=$reflect->getProperty($name); $property->setAccessible(true); $property->setValue($model,$value);
        }
        $fetch=$reflect->getMethod('fetchPage'); $fetch->setAccessible(true);
        $apply=$reflect->getMethod('syncDocument'); $apply->setAccessible(true);
        $cursor=0; $upper=null; $headers=0; $details=0; $anomalies=0; $sourceCodes=[];
        do {
            $page=$fetch->invoke($model,$cursor,$upper);
            foreach ($page['data'] as $document) {
                if (strtoupper(trim($document['header']['status']))!=='DONE') continue;
                $headers++; $sourceCodes[]=$document['header']['kd_po']; $details+=count($document['details']);
                $local=$db->get_where('tbpo_po',['source_system'=>'kiupobaru_dev','source_po_id'=>$document['header']['id_po']])->row_array();
                $this->checkQuiet((bool)$local,'Header sumber belum tersimpan.');
                $actual=$db->get_where('tbpo_detail_po',['kd_po'=>$local['kd_po'],'source_system'=>'kiupobaru_dev'])->result_array();
                $bySource=array_column($actual,null,'source_detail_id');
                $this->checkQuiet(count($actual)===count($document['details']),'Jumlah detail tidak sesuai.');
                foreach ($document['details'] as $detail) {
                    $native=$bySource[$detail['id_det_po']]??null;
                    $this->checkQuiet((bool)$native,'Detail sumber hilang.');
                    foreach (['qty','qty_kecil','hrg_satuan','hrg_total','hrg_total_diskon','isi','kemasan'] as $field) {
                        $this->checkQuiet(abs((float)$native[$field]-(float)($detail[$field]??0))<0.00011,'Nilai '.$field.' tidak sesuai.');
                    }
                    $this->checkQuiet($native['kd_barang']===$detail['kd_barang'],'Kode barang berubah.');
                    if (empty($detail['tgl_transaksi']) || $detail['tgl_transaksi']==='0000-00-00') $anomalies++;
                    $audit=$db->get_where('tbpo_sync_records',['source_system'=>'kiupobaru_dev','entity'=>'detail','source_id'=>$detail['id_det_po']])->row_array();
                    $this->checkQuiet((bool)$audit && $db->where('record_id',$audit['id'])->count_all_results('tbpo_sync_changes')>0,'Detail tidak memiliki audit.');
                }
            }
            $cursor=$page['next_cursor']; $upper=$page['upper_id'];
        } while ($page['has_more']);
        $this->check($headers>0 && $details>0,"Cakupan API/database: $headers PO DONE, $details detail, $anomalies tanggal detail kosong tetap terimpor.");
        foreach (['tbpo_po'=>'source_po_id','tbpo_detail_po'=>'source_detail_id','tb_pre_po'=>'source_detail_id'] as $table=>$key) {
            $duplicate=$db->query("SELECT $key FROM $table WHERE source_system='kiupobaru_dev' GROUP BY $key HAVING COUNT(*)>1 LIMIT 1")->num_rows();
            $this->check($duplicate===0,'Tidak ada identitas sumber ganda pada '.$table);
        }
        $template=$db->where('entity','po')->where('state','APPLIED')->order_by('id')->get('tbpo_sync_records',1)->row_array();
        $fixture=json_decode($template['payload'],true);
        $tag='SYNC-TEST-'.bin2hex(random_bytes(5));
        $fixture['header']['id_po']=$tag;
        $fixture['header']['kd_po']=$tag; $fixture['header']['no_po']=$tag;
        $fixture['header']['status']='DONE'; $fixture['header']['jml_item']=2;
        $detail=$fixture['details'][0]; $detail['kd_po']=$tag; $detail['no_po']=$tag;
        $detail['id_det_po']=$tag.'-1'; $detail['qty']='2'; $detail['qty_kecil']='2'; $detail['hrg_satuan']='1000';
        $detail['hrg_total']='2000'; $detail['hrg_total_diskon']='2000'; $detail['tgl_transaksi']=null;
        $other=$detail; $other['id_det_po']=$tag.'-2'; $other['qty']='3'; $other['qty_kecil']='3'; $other['hrg_total']='3000'; $other['hrg_total_diskon']='3000';
        $fixture['details']=[$detail,$other]; $fixture['products']=[]; $fixture['discounts']=[];
        $debug=$db->db_debug; $db->db_debug=false;
        $lockName='ics_po_sync_'.sha1($db->database);
        $lock=$db->query('SELECT GET_LOCK(?,30) acquired',[$lockName])->row_array();
        if (empty($lock['acquired'])) throw new RuntimeException('Sinkronisasi sedang berjalan; ulangi verifikasi.');
        $db->trans_begin();
        try {
            $this->check($apply->invoke($model,$fixture)==='inserted','Fixture PO dan dua detail barang sama berhasil disimpan.');
            $native=$db->get_where('tbpo_po',['kd_po'=>$tag])->row_array(); $id=$native['id_po'];
            $detailNative=$db->get_where('tbpo_detail_po',['source_detail_id'=>$tag.'-1'])->row_array(); $detailId=$detailNative['id_det_po'];
            $this->check($detailNative['tgl_transaksi']===null,'Tanggal tidak valid menjadi NULL tanpa membuang detail.');
            $invoice=$db->get_where('tb_pre_po_invoice_adjustment',['kd_po'=>$tag])->row_array();
            $this->check((float)$invoice['qty']===5.0 && (float)$invoice['total_harga']===5000.0,'Baris barang sama diakumulasi untuk pembanding invoice.');
            $count=$db->where('kd_po',$tag)->count_all_results('tbpo_sync_changes');
            $apply->invoke($model,$fixture);
            $this->check($count===$db->where('kd_po',$tag)->count_all_results('tbpo_sync_changes'),'Sinkronisasi identik tidak membuat log perubahan baru.');
            $fixture['details'][0]['qty']='7'; $fixture['details'][0]['qty_kecil']='7';
            $fixture['details'][0]['hrg_satuan']='1500'; $fixture['details'][0]['hrg_total']='10500';
            $apply->invoke($model,$fixture);
            $detailNative=$db->get_where('tbpo_detail_po',['source_detail_id'=>$tag.'-1'])->row_array();
            $this->check($detailNative['id_det_po']===$detailId && (float)$detailNative['qty']===7.0 && (float)$detailNative['hrg_satuan']===1500.0,'Update qty/harga mempertahankan ID detail.');
            $fixture['details']=[$fixture['details'][0]];
            $apply->invoke($model,$fixture);
            $this->check($db->where('kd_po',$tag)->count_all_results('tbpo_detail_po')===1 && $db->where('kd_po',$tag)->count_all_results('tb_pre_po')===1,'Penghapusan detail sumber memperbarui native dan pre PO tanpa sisa ganda.');
            $db->insert('tb_tmp_po_received',['kd_po'=>$tag,'kd_suplier'=>$native['kd_suplier'],'kd_barang'=>$detailNative['kd_barang'],'qty_diterima'=>1,'satuan'=>'pcs']);
            $fixture['details'][0]['qty']='9'; $fixture['details'][0]['qty_kecil']='9';
            $this->check($apply->invoke($model,$fixture)==='conflicts','Perubahan setelah draft menjadi konflik.');
            $stored=$db->get_where('tbpo_detail_po',['id_det_po'=>$detailId])->row_array();
            $this->check((float)$stored['qty']===7.0,'Data operasional tidak ditimpa saat konflik.');
            $count=$db->where('kd_po',$tag)->count_all_results('tbpo_sync_changes');
            $apply->invoke($model,$fixture);
            $this->check($count===$db->where('kd_po',$tag)->count_all_results('tbpo_sync_changes'),'Konflik identik tidak menggandakan log.');
            $rejected=false;try{$apply->invoke($model,$fixture,true);}catch(Throwable $e){$rejected=true;}
            $this->check($rejected,'Rekonsiliasi ditolak selama draft penerimaan masih ada.');
            $db->delete('tb_tmp_po_received',['kd_po'=>$tag]);
            $apply->invoke($model,$fixture);
            $this->check($db->where('kd_po',$tag)->where('action','RESOLVED')->count_all_results('tbpo_sync_changes')>0,'Konflik terselesaikan setelah draft direkonsiliasi.');
            $db->insert('tb_lpb',['kd_po'=>$tag,'no_po'=>$tag,'kd_suplier'=>$native['kd_suplier'],'nosj'=>'FIXTURE','tgl_sj'=>date('Y-m-d')]);
            $lpbId=$db->insert_id();
            $db->insert('tb_lpb_detail',['id_lpb'=>$lpbId,'kd_barang'=>$detailNative['kd_barang'],'qty_diterima'=>1,'harga_satuan'=>1500,'total_harga'=>1500]);
            $fixture['details'][0]['qty']='10'; $fixture['details'][0]['qty_kecil']='10';
            $this->check($apply->invoke($model,$fixture)==='conflicts','Perubahan setelah LPB juga menjadi konflik.');
            $apply->invoke($model,$fixture,true);
            $this->check((float)$db->get_where('tbpo_detail_po',['id_det_po'=>$detailId])->row()->qty===10.0
                && (float)$db->get_where('tb_lpb_detail',['id_lpb'=>$lpbId])->row()->total_harga===1500.0,'Rekonsiliasi aman memperbarui PO dan mempertahankan nilai LPB historis.');
            $fixture['details'][0]['qty']='0.5'; $fixture['details'][0]['qty_kecil']='0.5';
            $rejected=false;try{$apply->invoke($model,$fixture,true);}catch(Throwable $e){$rejected=true;}
            $this->check($rejected,'Rekonsiliasi menolak qty di bawah barang yang sudah diterima.');
            $db->delete('tb_lpb_detail',['id_lpb'=>$lpbId]); $db->delete('tb_lpb',['id_lpb'=>$lpbId]);
            $fixture['details'][0]['qty']='10'; $fixture['details'][0]['qty_kecil']='10';
            $fixture['header']['status']='CANCEL'; $apply->invoke($model,$fixture);
            $this->check($db->get_where('tbpo_po',['id_po'=>$id])->row()->status==='CANCEL','Pembatalan sumber tersinkron ke PO yang pernah diimpor.');
            $fixture['header']['status']='DONE'; $fixture['header']['kd_po']=$tag.'-RENAMED';
            $fixture['header']['no_po']=$tag.'-RENAMED';
            $fixture['details'][0]['kd_po']=$fixture['header']['kd_po']; $fixture['details'][0]['no_po']=$fixture['header']['no_po'];
            $apply->invoke($model,$fixture);
            $this->check($db->get_where('tbpo_po',['id_po'=>$id])->row()->kd_po===$tag.'-RENAMED','Perubahan kode/nomor PO mempertahankan ID header.');
            $this->check($db->where('kd_po',$tag)->count_all_results('tb_pre_po_invoice_adjustment')===0,'Perubahan kode PO tidak menyisakan pembanding invoice pada kode lama.');
            $invalid=$fixture; $invalid['details'][]=$invalid['details'][0];
            $rejected=false;try{$apply->invoke($model,$invalid);}catch(Throwable $e){$rejected=true;}
            $this->check($rejected,'Payload dengan identitas detail ganda ditolak.');
            if (!$db->trans_status()) throw new RuntimeException('Transaksi fixture gagal.');
        } finally {
            $db->trans_rollback(); $db->db_debug=$debug; $db->query('SELECT RELEASE_LOCK(?)',[$lockName]);
        }
        $this->check($db->where('source_po_id',$tag)->count_all_results('tbpo_po')===0,'Seluruh fixture database di-rollback.');
        $this->ci->load->model('M_Logistik');
        $rows=$this->ci->M_Logistik->get_lpb();
        $this->check(!array_diff($sourceCodes,array_column($rows,'kd_po')),'Tab Data PO menyajikan seluruh PO DONE.');
        $supplier=$rows[0]['kdsupp'];
        $items=$this->ci->M_Logistik->get_po_items_by_supplier($supplier);
        $this->check(count($items)>0,'Query tab Data PO Supplier dan agregasi penerimaan berjalan.');
        $apiUrl=$this->ci->config->item('po_source_url');
        foreach ([null,'token-salah'] as $token) {
            $ch=curl_init($apiUrl.'?format=sync&limit=1');
            curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
            if ($token!==null) curl_setopt($ch,CURLOPT_HTTPHEADER,['X-Integration-Token: '.$token]);
            curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
            $this->check($status===401,'API menolak '.($token===null?'permintaan tanpa token.':'token yang salah.'));
        }
        $record=$db->where('entity','po')->get('tbpo_sync_records',1)->row_array();
        $record['payload']=json_encode(['nama_barang'=>'<script id="audit-xss">alert(1)</script>']);
        $html=$this->ci->load->view('content/logistik/ics/po_sync_history',[
            'records'=>[$record],'changes'=>[],'runs'=>[],'recordId'=>0,'code'=>'','state'=>'','offset'=>0,'canSync'=>false,'canReconcile'=>false
        ],true);
        $this->check(strpos($html,'<script id="audit-xss">')===false && strpos($html,'&lt;script')!==false,'Snapshot berbahaya di-escape pada halaman log.');
        $secondary=$this->ci->load->database('default',true);
        $held=$secondary->query('SELECT GET_LOCK(?,0) acquired',[$lockName])->row_array();
        if (empty($held['acquired'])) throw new RuntimeException('Kunci pengujian konkurensi tidak tersedia.');
        try {
            $result=$model->run(false,'test/concurrency');
            $this->check($result['http_code']===409,'Sinkronisasi kedua ditolak saat kunci proses pertama aktif.');
        } finally { $secondary->query('SELECT RELEASE_LOCK(?)',[$lockName]); $secondary->close(); }
        echo 'SELESAI: '.$this->checks.' pemeriksaan lulus.'.PHP_EOL;
    }
    private function checkQuiet($condition,$message) {
        if (!$condition) throw new RuntimeException($message);
    }
}
