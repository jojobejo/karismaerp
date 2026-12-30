<?php $e=function($v){return html_escape((string)$v);}; ?>
<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
<?php $this->load->view('partial/main/navbar'); $this->load->view('partial/main/sidebar'); $this->load->view('content/logistik/ics/po_sync_pending_styles'); ?>
<div class="content-wrapper"><main class="po-repair pr-page">
<div class="pr-heading"><div><div class="pr-eyebrow">Digital PO / Data PO / Detail</div><h1>Perbaikan data PO</h1><div class="pr-code"><?= $e($header['kd_po']) ?></div></div><a href="<?= base_url('ics/icspo') ?>" class="pr-btn">← Kembali ke Data PO</a></div>
<div class="pr-alert" role="status"><strong><?= $e($issue['label']) ?></strong><p>PO sudah tercatat sebagai data sumber. Selesaikan perbaikannya agar validasi sinkronisasi dan proses penerimaan dapat dilanjutkan.</p></div>
<?php if ($notice): ?><div class="pr-result" role="status"><?= $e($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="pr-result pr-result-error" role="alert"><strong>Perbaikan belum dapat dilanjutkan</strong><div><?= $e($error) ?></div></div><?php endif; ?>
<div class="pr-grid"><aside aria-label="Ringkasan PO">
<div class="pr-card"><div class="pr-card-head"><h2>Ringkasan PO</h2></div><div class="pr-body"><dl class="pr-facts">
<div><dt>Nomor PO</dt><dd><?= $e($header['no_po']??'-') ?></dd></div>
<div><dt>Supplier sumber</dt><dd><?= $e($supplier['nama_suplier']??'-') ?></dd><dd class="pr-code"><?= $e($supplier['kd_suplier']??$header['kd_suplier']??'-') ?></dd></div>
<div><dt>Status di Digital PO</dt><dd><?= $e($header['status']??'-') ?></dd></div>
<div><dt>Jumlah baris barang</dt><dd><?= count($issue['document']['details']??[]) ?> barang</dd></div>
</dl><div class="pr-actions"><a class="pr-link" href="<?= base_url('ics/po-sync-history').'?'.$e(http_build_query(['kd_po'=>$code])) ?>">Lihat riwayat sinkronisasi →</a></div>
<?php if ($isAdmin): ?><div class="pr-technical"><details><summary>Identitas integrasi</summary><p class="mt-2">ID PO sumber: <?= $e($header['id_po']) ?><br>ID supplier sumber: <?= $e($supplier['id_suplier']??'-') ?></p><?php if ($managed): ?><div>Signature cakupan tersimpan</div><div class="pr-code"><?= $e($managed['scope_signature']) ?></div><?php endif; ?></details></div><?php endif; ?>
</div></div>
<div class="pr-card"><div class="pr-card-head"><h2>Barang pada PO</h2></div><div class="pr-scroll"><table class="pr-table"><thead><tr><th>Barang</th><th>Satuan</th><th class="text-right">Qty</th></tr></thead><tbody>
<?php foreach (($issue['document']['details']??[]) as $detail): ?><tr><td><?= $e($detail['kd_barang']??'-') ?></td><td><?= $e($detail['satuan']??'-') ?></td><td class="text-right"><?= $e($detail['qty']??'-') ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</aside><section aria-label="Alur perbaikan PO">
<?php if ($isAdmin): ?>
<div class="pr-card"><div class="pr-card-head"><div><div class="pr-eyebrow">Khusus akun admin</div><h2>Selesaikan kendala PO</h2></div><span class="pr-count">3 langkah</span></div><div class="pr-body">
<div class="pr-alert"><strong>Kendala yang ditemukan</strong><p><?= $e($issue['reason']) ?></p></div>
<ol class="pr-steps"><li><strong>Periksa data</strong><div>Cocokkan supplier dan identitas PO.</div></li><li><strong>Tinjau preview</strong><div>Periksa perubahan sebelum disimpan.</div></li><li><strong>Validasi ulang</strong><div>Jalankan sinkronisasi dari riwayat PO.</div></li></ol>
<?php if ($preview): ?>
<h2 class="mb-2">Tinjau perubahan</h2><p class="pr-muted">Periksa nilai tujuan berikut sebelum menyimpan perbaikan.</p>
<?php foreach (($preview['report']['changes']??[]) as $change): ?>
<div class="pr-field">
<strong><?= $change['kind']==='mapping'?'Mapping supplier':($change['kind']==='resolution'?'Resolusi kode supplier':'Cakupan PO') ?></strong>
<?php if ($change['kind']==='mapping'): ?><p class="pr-help">Supplier sumber <?= $e($change['after']['source_supplier_code']??'-') ?> diarahkan ke master ERP #<?= $e($change['after']['local_supplier_id']??'-') ?>.</p>
<?php elseif ($change['kind']==='resolution'): ?><p class="pr-help">Kode <?= $e($change['key']['kd_suplier']) ?>: master #<?= $e($change['before']['supplier_id']) ?> → master #<?= $e($change['after']['supplier_id']) ?>.</p><p class="pr-help">Resolusi kode berlaku bersama. <?= count($change['affected_mappings']??[]) ?> mapping aktif ke master sebelumnya perlu diperiksa; detailnya tersedia di bawah.</p>
<?php else: ?><p class="pr-help">Cakupan <?= $e($change['after']['kd_po']??'-') ?> disesuaikan dengan konfigurasi yang berlaku. Identitas dan kode PO tetap diperiksa.</p><?php endif; ?>
<details class="pr-technical"><summary>Rincian perubahan</summary><pre><?= $e(json_encode($change,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre></details></div>
<?php endforeach; ?>
<form method="post"><input type="hidden" name="<?= $e($this->security->get_csrf_token_name()) ?>" value="<?= $e($this->security->get_csrf_hash()) ?>"><input type="hidden" name="repair_nonce" value="<?= $e($nonce) ?>"><input type="hidden" name="action" value="apply"><div class="pr-actions"><button class="pr-btn pr-btn-primary">Simpan perbaikan yang sudah diperiksa</button><a class="pr-btn" href="<?= base_url('api/C_PoSyncPending/detail').'?'.$e(http_build_query(['kd_po'=>$code])) ?>">Ubah pilihan</a></div></form>
<?php else: ?>
<form method="post"><input type="hidden" name="<?= $e($this->security->get_csrf_token_name()) ?>" value="<?= $e($this->security->get_csrf_hash()) ?>"><input type="hidden" name="repair_nonce" value="<?= $e($nonce) ?>"><input type="hidden" name="action" value="preview">
<div class="pr-field"><label for="repair-mapping"><input id="repair-mapping" type="checkbox" name="repair_mapping" value="1"> Perbaiki mapping supplier</label><p class="pr-help mb-3">Pilih satu master ERP yang identitasnya sesuai dengan supplier sumber. Perhatikan ID master jika ada kode supplier yang sama.</p><label for="repair-supplier" class="sr-only">Supplier tujuan di KarismaERP</label><select id="repair-supplier" name="local_supplier_id" class="form-control"><option value="">Pilih supplier tujuan di KarismaERP</option>
<?php foreach ($suppliers as $local): ?><option value="<?= (int)$local['id'] ?>" data-code="<?= $e($local['kd_suplier']) ?>" data-resolution="<?= $e(($resolutions??[])[$local['kd_suplier']]??'') ?>" <?= (string)$local['id']===(string)($selectedSupplierId??'')?'selected':'' ?>><?= $e($local['kd_suplier'].' · '.($local['nama_suplier']??'').' · master #'.$local['id'].' · ID transaksi '.$local['id_suplier']) ?></option><?php endforeach; ?></select></div>
<div class="pr-field"><label for="repair-resolution-current">Resolusi kode supplier saat ini</label><input id="repair-resolution-current" class="form-control" readonly value="Pilih supplier tujuan untuk melihat resolusi"><p id="repair-resolution-target" class="pr-help" role="status"></p><label for="repair-resolution"><input id="repair-resolution" type="checkbox" name="repair_resolution" value="1"> Ubah resolusi kode ke master supplier tujuan di atas</label><p class="pr-help">Centang jika resolusi masih menunjuk master lain. Perubahan berlaku untuk kode tersebut dan dicatat dalam audit. Periksa mapping lain yang ditampilkan pada preview sebelum menyimpan. Kode pada master KarismaERP tetap menjadi acuan.</p></div>
<?php if ($managed): ?><div class="pr-field"><label for="repair-scope"><input id="repair-scope" type="checkbox" name="repair_scope" value="1"> Sesuaikan cakupan PO</label><p class="pr-help">Pilih setelah memeriksa alasan perubahan cakupan. PO dengan perubahan kode, draft, atau penerimaan akan tetap ditahan untuk pemeriksaan terpisah.</p></div><?php endif; ?>
<div class="form-group"><label for="repair-reason">Alasan dan hasil pemeriksaan <span class="text-danger" aria-label="wajib">*</span></label><textarea id="repair-reason" name="reason" required minlength="3" class="form-control" placeholder="Tuliskan hasil pencocokan supplier atau alasan perubahan cakupan…" aria-describedby="repair-reason-help"></textarea><p id="repair-reason-help" class="pr-help">Minimal 3 karakter. Alasan ini akan disimpan dalam riwayat perbaikan.</p></div><div class="pr-actions"><button class="pr-btn pr-btn-primary">Periksa dan buat preview <span aria-hidden="true">→</span></button></div></form>
<?php endif; ?>
<div class="pr-note"><strong>Setelah perbaikan tersimpan</strong><p class="mt-1">Buka riwayat PO dan jalankan Refresh sinkronisasi. Jika event masih tertahan, operator perlu melakukan retry event. Status PO mengikuti Digital PO dan tidak otomatis berubah menjadi DONE.</p><div class="pr-actions"><a class="pr-link" href="<?= base_url('ics/po-sync-history').'?'.$e(http_build_query(['kd_po'=>$code])) ?>">Buka riwayat PO →</a><a class="pr-link" href="https://poerp.karismaerp.com/admin-data" target="_blank" rel="noopener">Buka Digital PO ↗</a></div></div>
</div></div>
<?php else: ?><div class="pr-card"><div class="pr-body"><h2 class="mb-2">Menunggu pemeriksaan admin</h2><p class="pr-muted">Hubungi akun admin untuk mencocokkan data dan menyelesaikan kendala PO ini. Anda dapat memantau statusnya melalui riwayat sinkronisasi.</p></div></div><?php endif; ?>
</section></div></main></div>
</div>
<?php if ($isAdmin && !$preview): ?>
<style>
.po-repair .select2-container{max-width:100%}
.po-repair .select2-container--bootstrap4 .select2-selection--single{min-height:42px;height:auto;border-radius:8px;border-color:#ced9e5}
.po-repair .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered{white-space:normal;overflow-wrap:anywhere;line-height:1.5;padding-top:10px;padding-bottom:10px;font-size:13px}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var $ = window.jQuery;
    var select = document.getElementById('repair-supplier');
    function showResolution() {
        var option = select.options[select.selectedIndex];
        var code = option.getAttribute('data-code');
        var current = option.getAttribute('data-resolution');
        document.getElementById('repair-resolution-current').value = code ? code + ' → ' + (current ? 'master #' + current : 'Belum ada resolusi') : 'Pilih supplier tujuan untuk melihat resolusi';
        document.getElementById('repair-resolution-target').textContent = code ? 'Tujuan resolusi: ' + code + ' → master #' + option.value : '';
    }
    select.addEventListener('change', showResolution);
    showResolution();
    if (!$ || !$.fn.select2) return;
    $(select).on('change', showResolution);
    $('#repair-supplier').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: 'Cari kode, nama, atau ID supplier ERP',
        allowClear: true,
        minimumResultsForSearch: 0,
        language: {
            noResults: function () { return 'Supplier tidak ditemukan'; },
            searching: function () { return 'Mencari supplier…'; }
        }
    });
});
</script>
<?php endif; ?>
