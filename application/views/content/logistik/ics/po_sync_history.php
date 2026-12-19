<?php
// Seluruh payload ditampilkan sebagai teks agar data sumber tidak menjadi HTML aktif.
$escape=function($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');};
$pretty=function($value){$json=json_decode((string)$value,true);return $json===null?$value:json_encode($json,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);};
?>
<div class="content-wrapper"><section class="content p-3">
    <h1 class="h4">Riwayat Sinkronisasi PO</h1>
    <?php if (!empty($syncError)): ?><div class="alert alert-warning" role="alert"><?= $escape($syncError) ?></div><?php endif; ?>
    <?php if (!empty($po_auto_sync_enabled)) $this->load->view('content/logistik/ics/po_sync_auto'); ?>
    <a href="<?= base_url('ics/icspo') ?>" class="btn btn-secondary mb-3">Kembali ke Data PO</a>
    <?php if ($canSync): ?><button id="syncPoNow" type="button" class="btn btn-primary mb-3">Sinkronkan sekarang</button><?php endif; ?>
    <p id="syncPoResult" role="status"></p>
    <div class="alert alert-info">Setiap record memiliki identitas sumber dan riwayat perubahan. CONFLICT berarti perubahan sumber sudah tercatat, tetapi data operasional dipertahankan karena terdapat draft/LPB. SOURCE_MISSING perlu pemeriksaan pada aplikasi sumber.</div>
    <form method="get" class="form-inline mb-3">
        <input name="kd_po" class="form-control mr-2" placeholder="Kode PO" value="<?= $escape($code) ?>">
        <select name="state" class="form-control mr-2">
            <?php foreach ([''=>'Semua kondisi','APPLIED'=>'Tersinkron','CONFLICT'=>'Konflik','SOURCE_MISSING'=>'Hilang dari sumber','NEEDS_MAPPING'=>'Supplier perlu verifikasi','DELETED'=>'Detail dihapus'] as $key=>$label): ?>
                <option value="<?= $escape($key) ?>" <?= $state===$key?'selected':'' ?>><?= $escape($label) ?></option>
            <?php endforeach; ?>
        </select><button class="btn btn-primary">Tampilkan</button>
    </form>
    <div class="card"><div class="card-header">Record sumber</div><div class="card-body table-responsive">
        <table class="table table-sm table-bordered"><thead><tr><th>Record</th><th>Entitas / ID sumber</th><th>Kode PO</th><th>Record ERP</th><th>Kondisi</th><th>Waktu</th><th>Riwayat</th></tr></thead><tbody>
        <?php foreach ($records as $record): ?><tr>
            <td><?= (int)$record['id'] ?></td><td><?= $escape($record['entity'].' / '.$record['source_id']) ?></td>
            <td><?= $escape($record['kd_po']) ?></td><td><?= $escape($record['local_table'].' #'.$record['local_id']) ?></td>
            <td><?= $escape($record['state']) ?></td><td><?= $escape($record['updated_at']) ?></td>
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
    <div class="card"><div class="card-header">20 eksekusi terakhir</div><div class="card-body">
        <?php foreach ($runs as $run): ?><details class="border p-2 mb-1"><summary><?= $escape('#'.$run['id'].' '.$run['started_at'].' — '.$run['status'].' — '.$run['actor']) ?></summary>
            <pre><?= $escape($pretty($run['summary'])) ?></pre>
            <?php $errors=$this->db->where('run_id',$run['id'])->where('action','ERROR')->limit(50)->get('tbpo_sync_changes')->result_array(); ?>
            <?php foreach ($errors as $error): ?><p class="text-danger"><?= $escape($error['kd_po'].' '.$error['changed_fields']) ?></p><?php endforeach; ?>
        </details><?php endforeach; ?>
    </div></div>
</section></div>
<script>
// Teks hasil API tidak dirender sebagai HTML.
(function(){
    var reconcile=document.getElementById('reconcilePoForm');
    if(reconcile)reconcile.addEventListener('submit',async function(event){
        event.preventDefault();
        var button=reconcile.querySelector('button'); button.disabled=true;
        var status=document.getElementById('reconcilePoResult'); status.textContent='Memeriksa sumber dan dokumen penerimaan...';
        try {
            var body=new URLSearchParams(new FormData(reconcile));
            body.set(<?= json_encode($this->security->get_csrf_token_name()) ?>,<?= json_encode($this->security->get_csrf_hash()) ?>);
            var response=await fetch(<?= json_encode(base_url('ics/po-sync-reconcile')) ?>,{method:'POST',credentials:'same-origin',body:body});
            var result=await response.json(); status.textContent=result.message;
        } catch(error) {status.textContent='Hasil belum dapat dibaca. Periksa log sebelum mengulang.';}
        finally {button.disabled=false;}
    });
    var button=document.getElementById('syncPoNow');
    if(!button)return;
    button.addEventListener('click',async function(){
        button.disabled=true;
        var result=document.getElementById('syncPoResult');
        result.textContent='Sinkronisasi sedang berjalan. Halaman dapat dimuat ulang setelah selesai.';
        try {
            var body=new URLSearchParams();
            body.set(<?= json_encode($this->security->get_csrf_token_name()) ?>,<?= json_encode($this->security->get_csrf_hash()) ?>);
            var response=await fetch(<?= json_encode(base_url('sync_pre_po_erp')) ?>,{method:'POST',credentials:'same-origin',body:body});
            var data=await response.json();
            result.textContent=data.message+' Tambah: '+(data.inserted||0)+', perbarui: '+(data.updated||0)+', konflik: '+(data.conflicts||0)+'. Muat ulang untuk melihat log terbaru.';
        } catch(error) { result.textContent='Hasil belum dapat dibaca. Periksa riwayat eksekusi sebelum mengulang.'; }
        finally {button.disabled=false;}
    });
})();
</script>
