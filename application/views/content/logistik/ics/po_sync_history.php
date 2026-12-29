<?php
// Seluruh payload ditampilkan sebagai teks agar data sumber tidak menjadi HTML aktif.
$escape=function($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');};
$pretty=function($value){$json=json_decode((string)$value,true);return $json===null?$value:json_encode($json,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);};
?>
<body class="hold-transition sidebar-mini sidebar-collapse"><div class="wrapper">
<?php $this->load->view('partial/main/navbar'); $this->load->view('partial/main/sidebar'); ?>
<style>
.po-sync-page {padding:24px;max-width:1600px;margin:auto}.po-sync-page h1{font-weight:700;color:#18334d}.po-sync-page .card{border:0;border-radius:12px;box-shadow:0 2px 12px #18334d0d}.po-sync-page .card-header{font-weight:600;background:white;border-bottom:1px solid #edf1f5;padding:16px 20px}.po-sync-page pre{white-space:pre-wrap;overflow-wrap:anywhere;max-height:340px;overflow:auto;background:#f5f7fa;padding:14px;font-size:12px;border-radius:8px}.po-sync-page th{white-space:nowrap;background:#f5f7fa;color:#526579;font-size:12px;text-transform:uppercase}.po-sync-page td{vertical-align:middle;font-size:13px}.po-sync-page .sync-stat{background:white;border:1px solid #e6edf3;border-radius:12px;padding:16px;height:100%}.sync-stat strong{display:block;font-size:28px;color:#18334d}.po-sync-page summary{cursor:pointer}.po-sync-page .form-inline{gap:8px}.po-sync-page .table-responsive{padding:0}.po-sync-page .table{margin-bottom:0}.po-sync-page .sync-stat small{color:#60768a}@media(max-width:767px){.po-sync-page{padding:16px}.po-sync-page .form-control{width:100%}.po-sync-page .form-inline{display:grid}}
</style>
<div class="content-wrapper"><section class="content po-sync-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start mb-3"><div><h1 class="h4 mb-1">Sinkronisasi PO</h1><p class="text-muted">Digital PO → KarismaERP · PO komersil DONE yang sudah ACC direktur</p></div><span class="badge badge-light p-2">Antrean diperiksa setiap 1 menit</span></div>
    <div class="row mb-3"><?php $counts=array_column($stateCounts??[],'total','state'); foreach (['APPLIED'=>'PO tersinkron','CONFLICT'=>'Perlu rekonsiliasi','NEEDS_MAPPING'=>'Verifikasi supplier','SOURCE_MISSING'=>'Tidak ditemukan di sumber'] as $k=>$label): ?><div class="col-6 col-lg-3 mb-2"><div class="sync-stat"><small><?= $escape($label) ?></small><strong><?= number_format((int)($counts[$k]??0)) ?></strong></div></div><?php endforeach ?></div>
    <?php if (!empty($syncError)): ?><div class="alert alert-warning" role="alert"><?= $escape($syncError) ?></div><?php endif; ?>
    <?php $this->load->view('content/logistik/ics/po_worker_monitor',['workerHealth'=>$workerHealth??[]]); ?>
    <a href="<?= base_url('ics/icspo') ?>" class="btn btn-secondary mb-3">Kembali ke Data PO</a>
    <?php if ($canSync): ?><button id="syncPoNow" type="button" class="btn btn-primary mb-3"><i class="fas fa-sync-alt mr-1"></i> Refresh dan sinkronkan data Digital PO</button><?php endif; ?>
    <p id="syncPoResult" role="status"></p>
    <div class="alert alert-info">Setiap record memiliki identitas sumber dan riwayat perubahan. CONFLICT berarti perubahan sumber sudah tercatat, tetapi data operasional dipertahankan karena terdapat draft/LPB. SOURCE_MISSING perlu pemeriksaan pada aplikasi sumber.</div>
    <form method="get" class="form-inline mb-3">
        <input name="kd_po" class="form-control mr-2" placeholder="Kode PO" value="<?= $escape($code) ?>">
        <select name="state" class="form-control mr-2">
            <?php foreach ([''=>'Semua kondisi','APPLIED'=>'Tersinkron','CONFLICT'=>'Konflik','BLOCKED'=>'Ditahan validasi','SOURCE_MISSING'=>'Hilang dari sumber','NEEDS_MAPPING'=>'Supplier perlu verifikasi','DELETED'=>'Detail dihapus'] as $key=>$label): ?>
                <option value="<?= $escape($key) ?>" <?= $state===$key?'selected':'' ?>><?= $escape($label) ?></option>
            <?php endforeach; ?>
        </select><button class="btn btn-primary">Tampilkan</button>
    </form>
    <div class="card"><div class="card-header">Daftar PO sumber <small class="text-muted ml-2">50 PO per halaman · buka log untuk memeriksa perubahan</small></div><div class="card-body table-responsive">
        <table class="table table-sm table-bordered"><thead><tr><th>Record</th><th>Entitas / ID sumber</th><th>Kode PO</th><th>Record ERP</th><th>Kondisi</th><th>Waktu</th><th>Riwayat</th></tr></thead><tbody>
        <?php foreach ($records as $record): ?><tr>
            <td><?= (int)$record['id'] ?></td><td><?= $escape($record['entity'].' / '.$record['source_id']) ?></td>
            <td><?= $escape($record['kd_po']) ?></td><td><?= $escape($record['local_table'].' #'.$record['local_id']) ?></td>
            <td><span class="badge badge-<?= $record['state']==='APPLIED'?'success':($record['state']==='CONFLICT'?'warning':'secondary') ?>"><?= $escape($record['state']) ?></span></td><td><?= $escape($record['updated_at']) ?></td>
            <td><a href="<?= base_url('ics/po-sync-history').'?record_id='.(int)$record['id'] ?>">Buka log</a>
            <details><summary>Snapshot sumber</summary><pre><?= $escape($pretty($record['payload'])) ?></pre></details></td>
        </tr><?php endforeach; ?>
        </tbody></table>
        <?php if (!$records): ?><p>Record tidak ditemukan.</p><?php endif; ?>
        <?php if ($offset>0): ?><a class="btn btn-light" href="?<?= $escape(http_build_query(['kd_po'=>$code,'state'=>$state,'record_id'=>$recordId,'offset'=>max(0,$offset-50)])) ?>">Sebelumnya</a><?php endif; ?>
        <?php if (count($records)===50 || count($changes)===50): ?><a class="btn btn-light" href="?<?= $escape(http_build_query(['kd_po'=>$code,'state'=>$state,'record_id'=>$recordId,'offset'=>$offset+50])) ?>">Berikutnya</a><?php endif; ?>
    </div></div>
    <?php if ($recordId): ?><div class="card"><div class="card-header">Log record #<?= (int)$recordId ?></div><div class="card-body">
        <?php foreach ($records as $record): if ($canReconcile && $record['entity']==='po' && $record['state']==='CONFLICT'): ?>
            <form id="reconcilePoForm" class="border p-3 mb-3">
                <p>Periksa perbedaan sumber dan dokumen penerimaan. Penerapan ini memperbarui PO; perubahan nilai LPB/jurnal historis harus melalui modul revisi LPB. Draft harus dikosongkan. Supplier, nomor PO, satuan, serta kuantitas yang sudah diterima akan divalidasi.</p>
                <input type="hidden" name="source_id" value="<?= $escape($record['source_id']) ?>">
                <textarea name="reason" required minlength="10" class="form-control mb-2" placeholder="Alasan dan hasil pemeriksaan rekonsiliasi"></textarea>
                <button class="btn btn-warning" type="submit">Terapkan perubahan PO yang sudah diperiksa</button>
                <p id="reconcilePoResult" role="status"></p>
            </form>
        <?php endif; endforeach; ?>
        <?php foreach ($changes as $change): ?><details class="border rounded p-2 mb-2"><summary><?= $escape($change['created_at'].' — '.$change['action'].' — '.$change['actor'].' — run #'.$change['run_id']) ?></summary>
            <p>Kolom berubah: <?= $escape($change['changed_fields']) ?></p>
            <div class="row"><div class="col-md-6"><strong>Sebelum</strong><pre><?= $escape($pretty($change['before_data'])) ?></pre></div>
            <div class="col-md-6"><strong>Sesudah</strong><pre><?= $escape($pretty($change['after_data'])) ?></pre></div></div>
        </details><?php endforeach; ?>
    </div></div><?php endif; ?>
    <div class="card"><div class="card-header">Riwayat proses <small class="text-muted">20 eksekusi terakhir</small></div><div class="card-body">
        <?php foreach ($runs as $run): ?><details class="border p-2 mb-1"><summary><?= $escape('#'.$run['id'].' '.$run['started_at'].' — '.$run['status'].' — '.$run['actor']) ?></summary>
            <?php $summary=json_decode($run['summary']?:'{}',true)?:[]; $stats=$summary['statistics']??$summary; ?>
            <div class="d-flex flex-wrap mt-2 mb-2" style="gap:16px"><?php foreach (['inserted'=>'Baru','updated'=>'Diperbarui','skipped'=>'Tetap / dilewati','conflicts'=>'Konflik','blocked'=>'Ditahan','failed'=>'Gagal'] as $field=>$label): ?><span><?= $escape($label) ?> <strong><?= (int)($stats[$field]??0) ?></strong></span><?php endforeach ?></div>
            <p class="text-muted mb-1"><?= $escape($run['message']??'') ?></p><details><summary>Detail proses</summary><pre><?= $escape($pretty($run['summary'])) ?></pre></details>
            <?php $errors=$this->db->where('run_id',$run['id'])->where_in('action',['ERROR','BLOCKED'])->limit(50)->get('tbpo_sync_changes')->result_array(); ?>
            <?php foreach ($errors as $error): ?><p class="text-danger"><?= $escape($error['kd_po'].' '.$error['changed_fields']) ?></p><?php endforeach; ?>
        </details><?php endforeach; ?>
    </div></div>
</section></div></div>
<script>
// Teks hasil API tidak dirender sebagai HTML.
(function(){
    function csrfBody(body) {
        var panel=document.getElementById('poAutoSync');
        body.set(panel ? panel.dataset.csrfName : <?= json_encode($this->security->get_csrf_token_name()) ?>, panel ? panel.dataset.csrfHash : (window.poSyncCsrf || <?= json_encode($this->security->get_csrf_hash()) ?>));
        return body;
    }
    function updateCsrf(result) {
        if (!result.csrf_hash) return;
        window.poSyncCsrf=result.csrf_hash;
        var panel=document.getElementById('poAutoSync');
        if(panel){panel.dataset.csrfName=result.csrf_name;panel.dataset.csrfHash=result.csrf_hash;}
    }
    var reconcile=document.getElementById('reconcilePoForm');
    if(reconcile)reconcile.addEventListener('submit',async function(event){
        event.preventDefault();
        var button=reconcile.querySelector('button'); button.disabled=true;
        var status=document.getElementById('reconcilePoResult'); status.textContent='Memeriksa sumber dan dokumen penerimaan...';
        try {
            var body=new URLSearchParams(new FormData(reconcile));
            body.set(<?= json_encode($this->security->get_csrf_token_name()) ?>,<?= json_encode($this->security->get_csrf_hash()) ?>);
            var response=await (window.poSyncFetch || fetch)(<?= json_encode(base_url('ics/po-sync-reconcile')) ?>,{method:'POST',credentials:'same-origin',body:csrfBody(body)});
            var result=await response.json(); updateCsrf(result); status.textContent=result.message;
        } catch(error) {status.textContent='Hasil belum dapat dibaca. Periksa log sebelum mengulang.';}
        finally {button.disabled=false;}
    });
    var button=document.getElementById('syncPoNow');
    if(!button)return;
    button.addEventListener('click',async function(){
        button.disabled=true;
        var result=document.getElementById('syncPoResult');
        result.textContent='Mengambil data PO dari Digital PO...';
        try {
            var body=new URLSearchParams();
            body.set(<?= json_encode($this->security->get_csrf_token_name()) ?>,<?= json_encode($this->security->get_csrf_hash()) ?>);
            var data;
            do {
                var response=await (window.poSyncFetch || fetch)(<?= json_encode(base_url('ics/po-sync-refresh')) ?>,{method:'POST',credentials:'same-origin',body:csrfBody(body)});
                data=await response.json(); updateCsrf(data);
                result.textContent=data.message+' Diproses: '+(data.total_fetched||0)+', tambah: '+(data.inserted||0)+', perbarui: '+(data.updated||0)+', konflik: '+(data.conflicts||0)+'.';
                if(data.pending) await new Promise(function(resolve){setTimeout(resolve,500);});
                body=new URLSearchParams(); body.set(<?= json_encode($this->security->get_csrf_token_name()) ?>,window.poSyncCsrf||<?= json_encode($this->security->get_csrf_hash()) ?>);
            } while(data.pending && data.status);
            result.textContent=(data.message||'Refresh selesai.')+' Muat ulang untuk melihat log terbaru.';
        } catch(error) { result.textContent='Hasil belum dapat dibaca. Periksa riwayat eksekusi sebelum mengulang.'; }
        finally {button.disabled=false;}
    });
})();
</script>
