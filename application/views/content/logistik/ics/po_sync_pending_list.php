<?php if (!empty($pending_sync_po)): $this->load->view('content/logistik/ics/po_sync_pending_styles'); ?>
<section class="po-repair" aria-label="PO yang memerlukan perbaikan">
<div class="pr-card">
<div class="pr-card-head"><div><div class="pr-eyebrow">Sinkronisasi Digital PO</div><h2>PO menunggu perbaikan</h2></div><span class="pr-count"><?= count($pending_sync_po) ?> PO</span></div>
<div class="pr-list-intro">Data sumber sudah diterima. Admin perlu menyelesaikan kendala berikut sebelum PO dapat diproses untuk penerimaan barang.</div>
<div class="pr-scroll"><table class="pr-table pr-table-list"><thead><tr><th>PO sumber</th><th>Supplier</th><th>Status sinkronisasi</th><th><span class="sr-only">Tindakan</span></th></tr></thead><tbody>
<?php foreach ($pending_sync_po as $pending): $h=$pending['document']['header']; ?>
<tr><td><strong><?= html_escape($h['no_po']??'-') ?></strong><div class="pr-code mt-1"><?= html_escape($h['kd_po']) ?></div></td>
<td><strong><?= html_escape($h['kd_suplier']??'-') ?></strong><div class="pr-muted"><?= html_escape($pending['document']['supplier']['nama_suplier']??'') ?></div></td>
<td><span class="pr-status"><?= html_escape($pending['label']) ?></span></td>
<td class="text-right"><a class="pr-btn" href="<?= base_url('api/C_PoSyncPending/detail').'?'.html_escape(http_build_query(['kd_po'=>$h['kd_po']])) ?>">Lihat detail <span aria-hidden="true">→</span></a></td></tr>
<?php endforeach; ?></tbody></table></div></div></section>
<?php endif; ?>
