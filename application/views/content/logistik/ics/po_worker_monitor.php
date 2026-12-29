<?php
$workerHealth=$workerHealth??['job_state'=>'UNINITIALIZED','message'=>'Worker belum mencatat heartbeat.'];
$workerEscape=function($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');};
$workerLabels=['job_state'=>'Kondisi worker','heartbeat_at'=>'Heartbeat terakhir (UTC)','last_completed_at'=>'Scan lengkap terakhir (UTC)',
    'last_success_at'=>'Proses sukses terakhir (UTC)','next_run_at'=>'Jadwal berikutnya (UTC)','consecutive_failures'=>'Kegagalan berturut-turut','last_error_code'=>'Kode kendala'];
?>
<section id="poWorkerMonitor" class="card mb-3" data-url="<?= $workerEscape(base_url('ics/po-sync-status')) ?>">
    <div class="card-header">Monitoring sinkronisasi backend <small class="text-muted">diperbarui setiap 30 detik</small></div>
    <div class="card-body">
        <p data-worker-field="message" role="status"><?= $workerEscape($workerHealth['message']??'') ?></p>
        <dl class="row mb-0"><?php foreach($workerLabels as $key=>$label): ?>
            <dt class="col-sm-5"><?= $workerEscape($label) ?></dt>
            <dd class="col-sm-7" data-worker-field="<?= $workerEscape($key) ?>"><?= $workerEscape($workerHealth[$key]??'—') ?></dd>
        <?php endforeach; ?></dl>
        <small class="text-muted">Halaman ini membaca status. Worker tetap dijalankan oleh scheduler server saat browser ditutup.</small>
    </div>
</section>
<script src="<?= $workerEscape(base_url('assets/js/po-worker-monitor.js')) ?>" defer></script>
