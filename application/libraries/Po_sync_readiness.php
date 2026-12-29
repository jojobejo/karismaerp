<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'libraries/Po_sync_policy.php';

class Po_sync_readiness
{
    public function inspect($db, array $settings, $importer, $events, $job, $remote=false)
    {
        $errors=[]; $warnings=[];
        foreach (['mysqli','curl','json'] as $extension) if (!extension_loaded($extension)) $errors[]='EXTENSION:'.$extension;
        if (!is_callable('proc_open')) $errors[]='PROC_OPEN_REQUIRED';
        if ($db->pconnect) $errors[]='PERSISTENT_CONNECTION';
        try { new Po_sync_policy($settings['po_source_system']??'', $settings['po_sync_min_source_id']??''); }
        catch (Throwable $error) { $errors[]='SOURCE_IDENTITY_OR_FENCE_REQUIRED'; }
        if (($settings['po_sync_mode']??'')!=='events') $errors[]='EVENT_MODE_REQUIRED';
        if (trim((string)($settings['po_api_key']??''))==='') $errors[]='API_KEY_REQUIRED';
        foreach (array_merge($importer->checkReadiness(),$events->checkReadiness()) as $missing) $errors[]='SCHEMA:'.$missing;
        if (!$job->checkReadiness()) $errors[]='JOB_SCHEMA_NOT_READY';
        $mappingCount=0;
        if ($db->table_exists('tbpo_sync_supplier_map') && $db->table_exists('tbpo_supplier_code_resolution')) {
            $mappingCount=(int)$db->query('SELECT COUNT(*) n FROM tbpo_sync_supplier_map m JOIN tbpo_suplier s ON s.id=m.local_supplier_id JOIN tbpo_supplier_code_resolution r ON r.kd_suplier=s.kd_suplier AND r.supplier_id=s.id WHERE m.source_system=? AND m.is_active=1',[$settings['po_source_system']??''])->row()->n;
        }
        if (!$mappingCount) $errors[]='VALID_SUPPLIER_MAPPING_REQUIRED';
        if ($db->table_exists('tbpo_barang') && !$db->count_all('tbpo_barang')) $errors[]='PRODUCT_MASTER_EMPTY';
        if ($db->table_exists('tbpo_sync_managed_po')) {
            try {
                $policy=new Po_sync_policy($settings['po_source_system']??'',$settings['po_sync_min_source_id']??'');
                $mismatch=(int)$db->query('SELECT COUNT(*) n FROM tbpo_sync_managed_po WHERE source_system=? AND scope_signature<>?',[$settings['po_source_system'],$policy->signature()])->row()->n;
                if ($mismatch) $errors[]='EXISTING_PO_SCOPE_CHANGED';
            } catch (Throwable $ignored) { /* Kesalahan konfigurasi sudah dicatat di atas. */ }
        }
        if (empty($settings['po_sync_enabled'])) $warnings[]='WORKER_DISABLED';
        $network=null;
        if ($remote) {
            try {
                $network=$this->sourceStatus($settings);
                if (($network['schema_version']??null)!==3) $errors[]='REMOTE_SCHEMA_VERSION';
                if (($network['source_system']??null)!==($settings['po_source_system']??'')) $errors[]='REMOTE_SOURCE_MISMATCH';
                if ((string)($network['min_source_id']??'')!==(string)($settings['po_sync_min_source_id']??'')) $errors[]='REMOTE_FENCE_MISMATCH';
                if (empty($network['capture_enabled'])) $errors[]='REMOTE_CAPTURE_DISABLED';
            } catch (Throwable $error) { $errors[]='REMOTE_STATUS_UNAVAILABLE'; }
        } else $warnings[]='REMOTE_NOT_CHECKED';
        return ['status'=>!$errors,'mutates_po'=>false,'source_system'=>(string)($settings['po_source_system']??''),
            'min_source_id'=>(string)($settings['po_sync_min_source_id']??''),'worker_enabled'=>!empty($settings['po_sync_enabled']),
            'valid_supplier_mappings'=>$mappingCount,'remote_checked'=>$remote,'remote_status'=>$network,
            'errors'=>array_values(array_unique($errors)),'warnings'=>$warnings];
    }

    protected function sourceStatus(array $settings)
    {
        $url=rtrim((string)($settings['po_event_api_url']??''),'/');
        $parts=parse_url($url); $local=in_array(strtolower($parts['host']??''),['localhost','127.0.0.1','::1'],true);
        if (!$parts || !isset($parts['scheme'],$parts['host']) || !in_array($parts['scheme'],['https','http'],true)
            || ($parts['scheme']==='http'&&!$local) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query'])
            || isset($parts['fragment']) || !preg_match('~/api/v1/po-change-queue$~',rtrim($parts['path']??'','/'))) throw new RuntimeException('Endpoint antrean tidak valid.');
        $handle=curl_init($url.'/status');
        curl_setopt_array($handle,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,
            CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>['Accept: application/json','X-API-Key: '.($settings['po_api_key']??'')]]);
        $body=curl_exec($handle); $code=(int)curl_getinfo($handle,CURLINFO_HTTP_CODE); curl_close($handle);
        $data=json_decode((string)$body,true);
        if ($code!==200 || !is_array($data) || empty($data['status'])) throw new RuntimeException('Status sumber tidak tersedia.');
        return array_intersect_key($data,array_flip(['schema_version','source_system','min_source_id','capture_enabled','consumer','counts']));
    }
}
