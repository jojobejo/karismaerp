<?php $needsAdmin=!empty($pending_sync_po)||!empty($po_sync_error); ?>
<div id="poRefreshData" class="mb-3"
     data-url="<?= html_escape(base_url('api/C_PoSync/refresh_data')) ?>"
     data-csrf-name="<?= html_escape($this->security->get_csrf_token_name()) ?>"
     data-csrf-hash="<?= html_escape($this->security->get_csrf_hash()) ?>">
    <button type="button" id="poRefreshDataButton" class="btn btn-info">
        <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Refresh data
    </button>
    <div id="poRefreshDataNote" class="alert alert-warning mt-2 mb-0" role="status" aria-live="polite" <?= $needsAdmin?'':'hidden' ?>><?= $needsAdmin?'Sinkronisasi PO belum berhasil. Silakan hubungi admin.':'' ?></div>
</div>
<script src="<?= base_url('assets/js/po-refresh-data.js') ?>" defer></script>
