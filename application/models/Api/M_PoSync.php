<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'models/Api/M_Api.php';

class M_PoSync extends M_Api
{
    private $source;
    private $runId;
    private $actor;
    private $fieldCache = [];
    private $statistics;

    public function checkReadiness()
    {
        $required = [
            'tbpo_sync_runs'=>['summary','status','source_system'],
            'tbpo_sync_records'=>['source_id','last_seen_run','applied_payload'],
            'tbpo_sync_changes'=>['record_id','run_id','changed_fields'],
            'tbpo_po'=>['source_system','source_po_id','id_suplier'],
            'tbpo_detail_po'=>['source_system','source_detail_id'],
            'tb_pre_po'=>['source_system','source_detail_id'],
            'tb_pre_po_diskon_history'=>[], 'tb_pre_po_invoice_adjustment'=>[]
        ];
        $missing = [];
        foreach ($required as $table=>$columns) {
            if (!$this->db->table_exists($table)) { $missing[]=$table; continue; }
            foreach ($columns as $column) {
                if (!$this->db->field_exists($column,$table)) $missing[]=$table.'.'.$column;
            }
        }
        return $missing;
    }

    public function run($automatic = false, $actor = 'system', $batchSeconds = null)
    {
        set_time_limit(0);
        $this->config->load('po_integration');
        $this->source = (string) $this->config->item('po_source_system');
        $this->actor = substr($actor, 0, 100);
        $lockName = 'ics_po_sync_' . sha1($this->db->database);
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->statistics = ['inserted'=>0,'updated'=>0,'skipped'=>0,'conflicts'=>0,'failed'=>0,'total_fetched'=>0,'detail_count'=>0];
        $this->runId = null;
        try {
            $lockResult=$this->db->query('SELECT GET_LOCK(?, 0) acquired', [$lockName]);
            $this->must($lockResult);
            $lock=$lockResult->row_array();
            if (empty($lock['acquired'])) return ['status'=>false,'message'=>'Sinkronisasi sedang berjalan.','http_code'=>409,'skipped'=>0];
            $missing=$this->checkReadiness();
            if ($missing) throw new RuntimeException('Skema integrasi belum siap: '.implode(', ',$missing).'. Terapkan migrasi audit/prefix sesuai panduan upload.');
            $active=$this->db->where('source_system',$this->source)->where('status','RUNNING')->order_by('id','DESC')->get('tbpo_sync_runs',1)->row_array();
            $progress=$active ? json_decode($active['summary'] ?: '{}',true) : null;
            // Checkpoint dari endpoint berbeda wajib dipindai ulang sejak awal.
            $resumable=$active && isset($progress['next_cursor'],$progress['statistics']) && array_key_exists('upper_id',$progress)
                && ($progress['source_url'] ?? null) === $this->config->item('po_source_url');
            if ($automatic && !$resumable) {
                $last = $this->db->where('source_system',$this->source)->where('status','SUCCESS')->order_by('id','DESC')->get('tbpo_sync_runs',1)->row_array();
                if ($last && time()-strtotime($last['finished_at']) < (int)$this->config->item('po_sync_interval')) {
                    $summary=json_decode($last['summary'] ?: '{}',true) ?: [];
                    return array_merge($this->statistics,$summary,['status'=>true,'pending'=>false,'run_id'=>(int)$last['id'],
                        'message'=>'Data PO sudah diperiksa. Pemeriksaan berikutnya mengikuti interval lima menit.','http_code'=>200,'sync_time'=>$last['finished_at']]);
                }
            }
            $cursor = 0; $upper = null;
            if ($resumable) {
                $this->runId=(int)$active['id'];
                $this->actor=$active['actor'];
                $this->statistics=array_merge($this->statistics,$progress['statistics']);
                $cursor=(int)$progress['next_cursor']; $upper=$progress['upper_id'];
            } else {
                if ($active) {
                    $this->must($this->db->where('id',$active['id'])->update('tbpo_sync_runs',[
                        'status'=>'FAILED','finished_at'=>date('Y-m-d H:i:s'),'message'=>'Checkpoint lama tidak sesuai atau sumber berubah; pemindaian dimulai ulang.'
                    ]));
                }
                $this->must($this->db->insert('tbpo_sync_runs',['source_system'=>$this->source,'actor'=>$this->actor,'status'=>'RUNNING','started_at'=>date('Y-m-d H:i:s')]));
                $this->runId = $this->db->insert_id();
            }
            $started=microtime(true);
            $timeBudget=$batchSeconds === null ? (is_cli() ? 0 : max(1,(int)$this->config->item('po_web_batch_seconds'))) : (float)$batchSeconds;
            do {
                $page = $this->fetchPage($cursor, $upper);
                foreach ($page['data'] as $document) {
                    $this->statistics['total_fetched']++;
                    try {
                        $this->db->trans_begin();
                        $result = $this->syncDocument($document);
                        if (!$this->db->trans_status()) throw new RuntimeException('Transaksi PO gagal.');
                        $this->db->trans_commit();
                        $this->statistics[$result]++;
                    } catch (Throwable $e) {
                        $this->db->trans_rollback();
                        // Reset status transaksi CI3 agar satu PO gagal tidak merusak PO berikutnya.
                        $this->db->trans_strict(false);
                        $this->statistics['failed']++;
                        $code = $document['header']['kd_po'] ?? '?';
                        $this->must($this->db->insert('tbpo_sync_changes',[
                            'record_id'=>0,'run_id'=>$this->runId,'kd_po'=>$code,'action'=>'ERROR',
                            'before_data'=>null,'after_data'=>$this->encode($document),'changed_fields'=>$this->encode(['error'=>$e->getMessage()]),
                            'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')
                        ]));
                    }
                }
                $next = (int)$page['next_cursor'];
                if ($page['has_more'] && $next <= $cursor) throw new RuntimeException('Cursor API tidak bergerak.');
                $cursor = $next; $upper = (int)$page['upper_id'];
                // Checkpoint hanya setelah satu halaman selesai; scan belum lengkap tidak menandai sumber hilang.
                $checkpoint=['next_cursor'=>$cursor,'upper_id'=>$upper,'statistics'=>$this->statistics,
                    'source_url'=>$this->config->item('po_source_url')];
                $this->must($this->db->where('id',$this->runId)->update('tbpo_sync_runs',[
                    'summary'=>$this->encode($checkpoint),'message'=>'Pemindaian berjalan; cursor '.$cursor
                ]));
                if ($timeBudget != 0 && $page['has_more'] && microtime(true)-$started >= $timeBudget) {
                    return array_merge($this->statistics,['status'=>true,'pending'=>true,'run_id'=>$this->runId,
                        'http_code'=>200,'sync_time'=>date('Y-m-d H:i:s'),'message'=>'PO sedang disinkronkan bertahap. Pemindaian akan dilanjutkan otomatis.']);
                }
            } while ($page['has_more']);
            // Ketidakhadiran pada satu halaman tidak dianggap penghapusan; tunggu pemindaian penuh.
            $missing = $this->db->where('source_system',$this->source)->where('entity','po')
                ->where('last_seen_run !=',$this->runId)->get('tbpo_sync_records')->result_array();
            foreach ($this->statistics['failed'] ? [] : $missing as $record) {
                $this->db->trans_begin();
                $this->record('po',$record['source_id'],$record['kd_po'],['source_missing'=>true],$record['local_table'],$record['local_id'],'SOURCE_MISSING');
                $this->db->trans_commit();
            }
            $this->statistics['needs_mapping']=$this->db->where('source_system',$this->source)->where('state','NEEDS_MAPPING')->count_all_results('tbpo_sync_records');
            $this->statistics['source_missing']=$this->db->where('source_system',$this->source)->where('state','SOURCE_MISSING')->count_all_results('tbpo_sync_records');
            $ok = $this->statistics['failed'] === 0;
            $result = array_merge($this->statistics,['status'=>$ok,'run_id'=>$this->runId,'http_code'=>$ok?200:207,
                'message'=>$ok?'Sinkronisasi selesai.':'Sinkronisasi selesai sebagian; periksa log ERROR.', 'sync_time'=>date('Y-m-d H:i:s')]);
            if ($result['needs_mapping']) $result['message'].=' '.$result['needs_mapping'].' PO perlu verifikasi supplier.';
            $this->finish($ok?'SUCCESS':'PARTIAL',$result);
            return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            $result = array_merge($this->statistics,['status'=>false,'http_code'=>502,'message'=>$e->getMessage(),'run_id'=>$this->runId]);
            if ($this->runId) {
                try { $this->finish('FAILED',$result); }
                catch (Throwable $logError) { log_message('error','Audit sinkronisasi PO gagal: '.$logError->getMessage()); }
            }
            return $result;
        } finally {
            $this->db->db_debug = $debug;
            $this->db->query('SELECT RELEASE_LOCK(?)',[$lockName]);
        }
    }

    private function fetchPage($cursor, $upper)
    {
        $url = $this->config->item('po_source_url');
        $query = ['format'=>'sync','cursor'=>$cursor,'limit'=>(int)$this->config->item('po_page_size')];
        if (!is_cli()) $query['limit']=max(1,(int)$this->config->item('po_web_page_size'));
        if ($upper !== null) $query['upper_id']=$upper;
        $url .= (strpos($url,'?')===false?'?':'&').http_build_query($query);
        $token = (string)$this->config->item('po_sync_token');
        $key=(string)$this->config->item('po_api_key');
        if ($key==='' && $token==='') throw new RuntimeException('Token integrasi belum dikonfigurasi.');
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>(int)$this->config->item('po_api_timeout'),
            CURLOPT_HTTPHEADER=>['Accept: application/json',($key!=='' ? 'X-API-Key: '.$key : 'X-Integration-Token: '.$token)]]);
        $body=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $error=curl_error($ch); curl_close($ch);
        $page=json_decode((string)$body,true);
        if ($error || $code!==200 || !is_array($page) || empty($page['status']) || ($page['version']??0)!==2
            || ($page['source_system']??'')!==$this->source || !isset($page['data'],$page['next_cursor'],$page['upper_id'],$page['has_more']) || !is_array($page['data'])) {
            throw new RuntimeException('API sumber tidak valid (HTTP '.$code.'). '.($error?:($page['message']??'')));
        }
        return $page;
    }

    private function syncDocument(array $document, $reconcile = false)
    {
        $header=$document['header']??[];
        $sid=(string)($header['id_po']??''); $code=trim((string)($header['kd_po']??''));
        if ($sid==='' || $code==='' || !isset($document['details'],$document['products'],$document['discounts'])) throw new RuntimeException('Identitas/dokumen PO tidak lengkap.');
        $prior=$this->findRecord('po',$sid);
        $status=strtoupper(trim((string)($header['status']??'')));
        if ($status!=='DONE' && !$prior) return 'skipped';
        $seen=[];
        foreach ($document['details'] as $detail) {
            $id=(string)($detail['id_det_po']??'');
            if ($id==='' || isset($seen[$id]) || $detail['kd_po']!==$code || empty($detail['kd_barang'])) throw new RuntimeException('Identitas detail PO tidak valid/ganda.');
            $seen[$id]=true;
        }
        $this->statistics['detail_count']+=count($seen);
        $local=$this->db->query('SELECT * FROM tbpo_po WHERE source_system=? AND source_po_id=? FOR UPDATE',[$this->source,$sid])->row_array();
        if (!$local) {
            $local=$this->db->query('SELECT * FROM tbpo_po WHERE kd_po=? FOR UPDATE',[$code])->row_array();
            if ($local && (($local['source_system']??null)!==$this->source || (string)($local['source_po_id']??'')!==$sid)) throw new RuntimeException('Kode PO bertabrakan dengan PO lokal; perlu pemetaan manual.');
        }
        $oldCode=$local['kd_po']??$code;
        if ($prior && $local && $prior['state']==='APPLIED'
            && $prior['payload_hash']===hash('sha256',$this->encode($document))
            && $this->db->where('kd_po',$code)->where('source_system',$this->source)->count_all_results('tbpo_detail_po')===count($seen)
            && $this->db->where('kd_po',$code)->where('source_system',$this->source)->count_all_results('tb_pre_po')===count($seen)) {
            $this->must($this->db->where('id',$prior['id'])->update('tbpo_sync_records',['last_seen_run'=>$this->runId]));
            return 'skipped';
        }
        $hasReceipt=$this->db->where('kd_po',$oldCode)->count_all_results('tb_lpb')>0
            || $this->db->where('kd_po',$oldCode)->count_all_results('tb_tmp_po_received')>0;
        $applied=$prior && $prior['applied_payload'] ? json_decode($prior['applied_payload'],true):null;
        $changed=$applied && $this->operationalHash($applied)!==$this->operationalHash($document);
        if ($hasReceipt && $changed && !$reconcile) {
            $this->record('po',$sid,$code,$document,'tbpo_po',$local['id_po'],'CONFLICT');
            $this->record('header',$sid,$code,$header,'tbpo_po',$local['id_po'],'CONFLICT');
            foreach ($document['details'] as $detail) {
                $r=$this->findRecord('detail',(string)$detail['id_det_po']);
                $this->record('detail',(string)$detail['id_det_po'],$code,$detail,'tbpo_detail_po',$r['local_id']??null,'CONFLICT');
            }
            return 'conflicts';
        }
        if ($reconcile) $this->validateReconciliation($document,$local,$document['supplier']??null);
        $supplier=$document['supplier']??null;
        // Gunakan identitas hasil pemetaan agar kode master dari SQL tidak dibuat ulang.
        $supplierSid=$supplier ? (string)$supplier['id_suplier'] : 'po:'.$sid;
        $supplierData=$supplier?:['kd_suplier'=>$header['kd_suplier'],'nama_suplier'=>'Perlu verifikasi supplier '.$header['kd_suplier']];
        $supplierRecord=$this->findRecord('supplier',$supplierSid);
        $supplierLocal=$supplierRecord ? $this->db->get_where('tbpo_suplier',['id'=>$supplierRecord['local_id']])->row_array() : null;
        if (!$supplierLocal && !$supplier && $local && !empty($local['id_suplier'])) {
            $supplierLocal=$this->db->get_where('tbpo_suplier',['id_suplier'=>$local['id_suplier']])->row_array();
        }
        if (!$supplierLocal) {
            $sourceCode=(string)($supplierData['kd_suplier']??'');
            $candidates=$sourceCode!=='' ? $this->db->get_where('tbpo_suplier',['kd_suplier'=>$sourceCode])->result_array() : [];
            if (count($candidates)!==1) throw new RuntimeException('Supplier sumber belum memiliki pemetaan tunggal ke master SQL. Petakan supplier sebelum sinkronisasi.');
            $supplierLocal=$candidates[0];
        }
        $supplierCode=$supplierLocal['kd_suplier'];
        if (trim((string)$supplierCode)==='') throw new RuntimeException('Supplier tanpa kode belum dapat digunakan pada transaksi berbasis kode.');
        if (!$supplier && (string)$header['kd_suplier']!==(string)$supplierCode) throw new RuntimeException('Kode supplier sumber berubah; pemetaan transaksi perlu diperiksa sebelum sinkronisasi.');
        if (!$supplier) $this->record('supplier_issue',$sid,$code,[
            'reason'=>empty($document['supplier_candidates'])?'SUPPLIER_MISSING':'SUPPLIER_AMBIGUOUS',
            'source_code'=>$header['kd_suplier'],'candidates'=>$document['supplier_candidates']??[]
        ],null,null,'NEEDS_MAPPING');
        elseif ($this->findRecord('supplier_issue',$sid)) $this->record('supplier_issue',$sid,$code,['resolved_supplier_id'=>$supplierSid],null,null,'APPLIED');
        // Simpan riwayat sinkronisasi tanpa menimpa master supplier yang disetujui pengguna.
        $this->record('supplier',$supplierSid,'',$supplierData,'tbpo_suplier',$supplierLocal['id'],'APPLIED');
        foreach ($document['products'] as $product) $this->syncProduct($product,$supplierCode);
        foreach ($document['details'] as $detail) {
            if (!$this->db->where('kode_barang',$detail['kd_barang'])->count_all_results('tbpo_barang')) {
                $fallback=['kode_barang'=>$detail['kd_barang'],'nama_barang'=>$detail['nama_barang'],'kd_suplier'=>$supplierCode,
                    'satuan'=>$detail['satuan'],'isi'=>$detail['isi']??0,'kemasan'=>$detail['kemasan']??0,'merk_barang'=>''];
                $this->write('product','fallback:'.$detail['kd_barang'],'','tbpo_barang','id_barang',$fallback,$fallback,null);
            }
        }
        $headerData=$this->filter('tbpo_po',$header,['id_po','id_suplier','create_at']);
        $headerData['status']=$status; $headerData['kd_suplier']=$supplierCode; $headerData['id_suplier']=$supplierLocal['id_suplier'];
        $headerData['source_system']=$this->source; $headerData['source_po_id']=$sid;
        $headerId=$this->write('header',$sid,$code,'tbpo_po','id_po',$headerData,$header,$local);
        if ($oldCode !== $code) {
            foreach (['tb_pre_po_invoice_adjustment','tb_pre_po_diskon_history'] as $table) {
                $this->must($this->db->where('kd_po',$oldCode)->update($table,['kd_po'=>$code]));
            }
        }
        foreach ($document['details'] as $detail) {
            $detailSid=(string)$detail['id_det_po'];
            $native=$this->db->get_where('tbpo_detail_po',['source_system'=>$this->source,'source_detail_id'=>$detailSid])->row_array();
            $mapped=$this->filter('tbpo_detail_po',$detail,['id_det_po','create_at','id_diskon_merk']);
            $mapped['kd_suplier']=$supplierCode; $mapped['source_system']=$this->source; $mapped['source_detail_id']=$detailSid;
            $this->write('detail',$detailSid,$code,'tbpo_detail_po','id_det_po',$mapped,$detail,$native);
            $pre=$this->db->get_where('tb_pre_po',['source_system'=>$this->source,'source_detail_id'=>$detailSid])->row_array();
            $flat=$detail; $flat['kd_suplier']=$supplierCode; $flat['status']=$pre?(int)$pre['status']:1;
            $flat['tgl_transaksi']=$this->validDate($detail['tgl_transaksi']??null)?:($this->validDate($header['tgl_transaksi']??null)?:'');
            $preData=$this->normalize_pre_po_row($flat);
            if (!$preData) throw new RuntimeException('Detail tidak dapat dipetakan ke pre PO.');
            $preData['source_system']=$this->source; $preData['source_detail_id']=$detailSid;
            if (!$pre) $preData['create_at']=date('Y-m-d H:i:s');
            $this->write('pre_po',$detailSid,$code,'tb_pre_po','id_pre_po',$preData,$detail,$pre);
        }
        // Detail yang dihapus sumber diarsipkan dalam audit sebelum dihapus dari operasional.
        foreach ($this->db->get_where('tbpo_detail_po',['kd_po'=>$oldCode,'source_system'=>$this->source])->result_array() as $old) {
            if (!isset($seen[$old['source_detail_id']])) {
                $this->must($this->db->delete('tbpo_detail_po',['id_det_po'=>$old['id_det_po']]));
                $this->must($this->db->delete('tb_pre_po',['source_system'=>$this->source,'source_detail_id'=>$old['source_detail_id']]));
                $this->record('detail',$old['source_detail_id'],$code,['deleted'=>true],'tbpo_detail_po',$old['id_det_po'],'DELETED');
                $this->record('pre_po',$old['source_detail_id'],$code,['deleted'=>true],'tb_pre_po',null,'DELETED');
            }
        }
        $this->syncAdjustments($document,$supplierCode,$code,$sid);
        $this->record('po',$sid,$code,$document,'tbpo_po',$headerId,'APPLIED');
        if (!$prior) return 'inserted';
        return $prior['payload_hash']===hash('sha256',$this->encode($document)) && $prior['state']==='APPLIED' ? 'skipped':'updated';
    }

    private function syncProduct(array $product, $supplierCode)
    {
        $sid=(string)$product['id_barang'];
        $local=$this->db->order_by('id_barang')->get_where('tbpo_barang',['kode_barang'=>$product['kode_barang']])->row_array();
        // ERP memiliki satu master per kode; variasi supplier tetap tersimpan pada snapshot sumber.
        $fields=['kode_barang','nama_barang','produsen','spesifikasi_merk','golongan','kelompok','komposisi','grup','satuan',
            'berat','kubikasi','isi','kemasan','merk_barang','bhn_aktif','kelompok_barang','kategori_barang','kelompok_dagang','produk_fokus'];
        $mapped=array_intersect_key($product,array_flip($fields));
        if (!$local) $mapped['kd_suplier']=$supplierCode;
        if ($local && empty($product['_canonical'])) {
            $this->record('product',$sid,'',$product,'tbpo_barang',$local['id_barang'],'APPLIED');
            return;
        }
        $this->write('product',$sid,'','tbpo_barang','id_barang',$mapped,$product,$local);
    }

    public function reconcile($sourceId, $reason, $actor)
    {
        $reason=trim((string)$reason);
        if (!ctype_digit((string)$sourceId) || strlen($reason)<10) return ['status'=>false,'message'=>'ID sumber dan alasan minimal 10 karakter wajib diisi.','http_code'=>422];
        $this->config->load('po_integration'); $this->source=$this->config->item('po_source_system'); $this->actor=substr($actor,0,100);
        $lockName='ics_po_sync_'.sha1($this->db->database);
        $lock=$this->db->query('SELECT GET_LOCK(?,0) acquired',[$lockName])->row_array();
        if (empty($lock['acquired'])) return ['status'=>false,'message'=>'Sinkronisasi/penerimaan sedang berjalan.','http_code'=>409];
        $debug=$this->db->db_debug; $this->db->db_debug=false; $this->runId=null;
        try {
            $prior=$this->findRecord('po',(string)$sourceId);
            if (!$prior || $prior['state']!=='CONFLICT') throw new RuntimeException('PO tidak memiliki konflik yang dapat direkonsiliasi.');
            $page=$this->fetchPage((int)$sourceId-1,(int)$sourceId);
            $document=$page['data'][0]??null;
            if (!$document || (string)$document['header']['id_po']!==(string)$sourceId) throw new RuntimeException('PO tidak ditemukan pada sumber terbaru.');
            $this->must($this->db->insert('tbpo_sync_runs',['source_system'=>$this->source,'actor'=>$this->actor,'status'=>'RUNNING','started_at'=>date('Y-m-d H:i:s')]));
            $this->runId=$this->db->insert_id(); $this->statistics=['detail_count'=>0];
            $this->db->trans_begin();
            $this->syncDocument($document,true);
            $this->must($this->db->insert('tbpo_sync_changes',[
                'record_id'=>$prior['id'],'run_id'=>$this->runId,'kd_po'=>$document['header']['kd_po'],'action'=>'RECONCILE',
                'before_data'=>$prior['applied_payload'],'after_data'=>$this->encode($document),'changed_fields'=>$this->encode(['reason'=>$reason]),
                'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')
            ]));
            if (!$this->db->trans_status()) throw new RuntimeException('Transaksi rekonsiliasi gagal.');
            $this->db->trans_commit();
            $result=['status'=>true,'message'=>'Perubahan PO diterapkan. Nilai LPB, stok, dan jurnal historis tetap mengikuti dokumen penerimaan.','run_id'=>$this->runId,'http_code'=>200];
            $this->finish('SUCCESS',$result); return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            $result=['status'=>false,'message'=>$e->getMessage(),'http_code'=>409];
            if ($this->runId) $this->finish('FAILED',$result);
            return $result;
        } finally { $this->db->db_debug=$debug; $this->db->query('SELECT RELEASE_LOCK(?)',[$lockName]); }
    }

    private function validateReconciliation(array $document,$local,$supplier)
    {
        if (!$local || !$supplier) throw new RuntimeException('Identitas PO/supplier belum lengkap.');
        $header=$document['header']; $code=$local['kd_po'];
        if ($this->db->where('kd_po',$code)->count_all_results('tb_tmp_po_received')) throw new RuntimeException('Hapus atau rekonsiliasi draft penerimaan terlebih dahulu.');
        $supplierRecord=$this->findRecord('supplier',(string)$supplier['id_suplier']);
        $mappedSupplier=$supplierRecord ? $this->db->get_where('tbpo_suplier',['id'=>$supplierRecord['local_id']])->row_array() : null;
        if (strtoupper(trim($header['status']))!=='DONE' || $header['kd_po']!==$code || $header['no_po']!==$local['no_po'] || !$mappedSupplier || (int)$mappedSupplier['id_suplier']!==(int)$local['id_suplier'] || $mappedSupplier['kd_suplier']!==$local['kd_suplier']) {
            throw new RuntimeException('Status, nomor, kode PO, atau supplier berubah. Gunakan alur revisi/unpost LPB dan rekonsiliasi dokumen terlebih dahulu.');
        }
        $quantities=[]; $units=[];
        foreach ($document['details'] as $detail) {
            $key=$detail['kd_barang']; $qty=(float)$detail['qty']; $small=(float)($detail['qty_kecil']??0);
            $quantities[$key]=($quantities[$key]??0)+($small>0?$small:$qty);
            $units[$key][] = strtolower(trim($detail['satuan'])).'|'.number_format($small>0&&$qty>0?$small/$qty:1,6,'.','');
        }
        $received=$this->db->query('SELECT d.kd_barang,SUM(d.qty_diterima) qty FROM tb_lpb l JOIN tb_lpb_detail d ON d.id_lpb=l.id_lpb WHERE l.kd_po=? GROUP BY d.kd_barang',[$code])->result_array();
        foreach ($received as $row) {
            $key=$row['kd_barang'];
            if ((float)$row['qty']>($quantities[$key]??0)+0.00001) throw new RuntimeException('Qty sumber lebih kecil dari penerimaan untuk barang '.$key);
            $oldUnits=[];
            foreach ($this->db->get_where('tbpo_detail_po',['kd_po'=>$code,'kd_barang'=>$key])->result_array() as $old) {
                $qty=(float)$old['qty']; $small=(float)$old['qty_kecil'];
                $oldUnits[]=strtolower(trim($old['satuan'])).'|'.number_format($small>0&&$qty>0?$small/$qty:1,6,'.','');
            }
            $a=array_values(array_unique($oldUnits)); $b=array_values(array_unique($units[$key]??[])); sort($a);sort($b);
            if ($a!==$b) throw new RuntimeException('Satuan/konversi barang yang telah diterima berubah: '.$key);
        }
    }

    private function syncAdjustments(array $document, $supplierCode, $code, $sid)
    {
        $discounts=$document['discounts'];
        $prior=$this->findRecord('discounts',$sid);
        if (!$prior || $prior['payload_hash']!==hash('sha256',$this->encode($discounts))) {
            $this->must($this->db->delete('tb_pre_po_diskon_history',['kd_po'=>$code]));
            foreach ($discounts as $discount) {
                $row=$this->normalize_discount_history_row($code,$discount);
                if ($row) { $row['kd_suplier']=$supplierCode; $this->must($this->db->insert('tb_pre_po_diskon_history',$row)); }
            }
        }
        $this->record('discounts',$sid,$code,$discounts,'tb_pre_po_diskon_history',null,'APPLIED');
        $aggregates=[];
        foreach ($document['details'] as $detail) {
            $detail['tax']=$document['header']['tax']??0;
            $detail['kd_suplier']=$supplierCode;
            $row=$this->normalize_invoice_adjustment_row($detail);
            $key=$detail['kd_barang'];
            if (!isset($aggregates[$key])) { $row['source_payload']=''; $aggregates[$key]=$row; }
            else foreach (['qty','total_harga','total_harga_diskon','tax','tax_diskon','grand_total','grand_total_diskon'] as $field) $aggregates[$key][$field]+=$row[$field];
        }
        foreach ($aggregates as $key=>$row) {
            $raw=$row; unset($raw['synced_at'],$raw['source_payload']);
            $row['source_payload']=$this->encode($raw);
            $local=$this->db->get_where('tb_pre_po_invoice_adjustment',['kd_po'=>$code,'kd_barang'=>$key])->row_array();
            $this->write('invoice',$sid.':'.$key,$code,'tb_pre_po_invoice_adjustment','id',$row,$raw,$local);
        }
        foreach ($this->db->get_where('tb_pre_po_invoice_adjustment',['kd_po'=>$code])->result_array() as $old) {
            if (!isset($aggregates[$old['kd_barang']])) {
                $this->must($this->db->delete('tb_pre_po_invoice_adjustment',['id'=>$old['id']]));
                $this->record('invoice',$sid.':'.$old['kd_barang'],$code,['deleted'=>true],'tb_pre_po_invoice_adjustment',$old['id'],'DELETED');
            }
        }
    }

    private function write($entity,$sid,$code,$table,$primary,array $data,array $raw,$local)
    {
        if ($local) {
            $delta=[];
            foreach ($data as $key=>$value) {
                if (in_array($key,['synced_at','create_at'],true)) continue;
                $old=$local[$key]??null;
                $same=($old===null || $value===null)?$old===$value:((is_numeric($old)&&is_numeric($value))?(float)$old===(float)$value:(string)$old===(string)$value);
                if (!$same) $delta[$key]=$value;
            }
            if ($delta) $this->must($this->db->where($primary,$local[$primary])->update($table,$delta));
            $id=$local[$primary];
        } else {
            $this->must($this->db->insert($table,$data));
            $id=$this->db->insert_id();
        }
        $recordId=$this->record($entity,$sid,$code,$raw,$table,$id,'APPLIED');
        if ($local && !empty($delta)) {
            $this->must($this->db->insert('tbpo_sync_changes',[
                'record_id'=>$recordId,'run_id'=>$this->runId,'kd_po'=>$code,'action'=>'LOCAL_UPDATE',
                'before_data'=>$this->encode($local),'after_data'=>$this->encode(array_replace($local,$delta)),
                'changed_fields'=>$this->encode(array_keys($delta)),'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')
            ]));
        }
        return $id;
    }

    private function findRecord($entity,$sid)
    {
        return $this->db->get_where('tbpo_sync_records',['source_system'=>$this->source,'entity'=>$entity,'source_id'=>(string)$sid])->row_array();
    }

    private function record($entity,$sid,$code,array $payload,$table,$localId,$state)
    {
        $old=$this->findRecord($entity,$sid); $json=$this->encode($payload); $hash=hash('sha256',$json);
        $row=['source_system'=>$this->source,'entity'=>$entity,'source_id'=>(string)$sid,'kd_po'=>$code,
            'local_table'=>$table,'local_id'=>$localId,'payload'=>$json,'payload_hash'=>$hash,'state'=>$state,
            'last_seen_run'=>$this->runId,'updated_at'=>date('Y-m-d H:i:s')];
        if ($state==='APPLIED') $row['applied_payload']=$json;
        $changed=!$old || $old['payload_hash']!==$hash || $old['state']!==$state;
        if ($old) { $this->must($this->db->where('id',$old['id'])->update('tbpo_sync_records',$row)); $id=$old['id']; }
        else { $this->must($this->db->insert('tbpo_sync_records',$row)); $id=$this->db->insert_id(); }
        if ($changed) {
            $action=$state==='APPLIED'?(!$old?'INSERT':($old['state']==='APPLIED'?'UPDATE':'RESOLVED')):$state;
            $before=$old?json_decode($old['payload'],true):[];
            $fields=$this->diffFields($before,$payload);
            $this->must($this->db->insert('tbpo_sync_changes',['record_id'=>$id,'run_id'=>$this->runId,'kd_po'=>$code,
                'action'=>$action,'before_data'=>$old['payload']??null,'after_data'=>$json,'changed_fields'=>$this->encode($fields),
                'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')]));
        }
        return $id;
    }

    private function diffFields(array $before,array $after,$prefix='')
    {
        $result=[];
        foreach (array_unique(array_merge(array_keys($before),array_keys($after))) as $key) {
            $path=$prefix.(string)$key; $a=$before[$key]??null; $b=$after[$key]??null;
            if (is_array($a)&&is_array($b)) $result=array_merge($result,$this->diffFields($a,$b,$path.'.'));
            elseif ($a!==$b) $result[]=$path;
        }
        return $result;
    }

    private function operationalHash(array $document)
    {
        $header=$document['header']; unset($header['create_at']);
        $details=$document['details']; foreach ($details as &$detail) unset($detail['create_at']); unset($detail);
        return hash('sha256',$this->encode([$header,$details,$document['discounts'],$document['supplier']['id_suplier']??null]));
    }

    private function filter($table,array $data,array $exclude=[])
    {
        if (!isset($this->fieldCache[$table])) $this->fieldCache[$table]=array_flip($this->db->list_fields($table));
        $data=array_intersect_key($data,$this->fieldCache[$table]);
        foreach ($exclude as $key) unset($data[$key]);
        if (array_key_exists('tgl_transaksi',$data)) $data['tgl_transaksi']=$this->validDate($data['tgl_transaksi']);
        return $data;
    }

    private function validDate($date)
    {
        if (!is_string($date)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$date,$match)) return null;
        return checkdate((int)$match[2],(int)$match[3],(int)$match[1])?$date:null;
    }

    private function encode($data)
    {
        $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
        if ($json===false) throw new RuntimeException('Data sumber tidak dapat dienkode.');
        return $json;
    }

    private function must($result)
    {
        if ($result===false) { $error=$this->db->error(); throw new RuntimeException('Database integrasi: '.($error['message']??'gagal')); }
    }

    private function finish($status,array $summary)
    {
        $this->must($this->db->where('id',$this->runId)->update('tbpo_sync_runs',[
            'status'=>$status,'finished_at'=>date('Y-m-d H:i:s'),'summary'=>$this->encode($summary),'message'=>$summary['message']
        ]));
    }
}
