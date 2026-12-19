<?php // Konfigurasi klien tidak memuat token integrasi antaraplikasi. ?>
<div id="poAutoSync" class="alert alert-info" role="status"
     data-url="<?= htmlspecialchars(base_url('ics/po-sync-auto'), ENT_QUOTES, 'UTF-8') ?>"
     data-run-id="<?= (int) (($last_sync['run_status'] ?? '') === 'SUCCESS' ? ($last_sync['run_id'] ?? 0) : (($runs[0]['status'] ?? '') === 'SUCCESS' ? $runs[0]['id'] : 0)) ?>"
     data-csrf-name="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8') ?>"
     data-csrf-hash="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8') ?>">
    Memeriksa pembaruan PO DONE...
</div>
<script src="<?= base_url('assets/js/po-auto-sync.js') ?>" defer></script>
