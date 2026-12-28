<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>
    <div class="content-wrapper">
      <div class="content-header"><div class="container-fluid"><div class="row align-items-center"><div class="col-sm-8"><h1 class="m-0">Saldo Awal Piutang</h1></div><div class="col-sm-4"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li><li class="breadcrumb-item active">Saldo Awal Piutang</li></ol></div></div></div></div>
      <section class="content"><div class="container-fluid py-2">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="text-muted">Impor sisa faktur per customer untuk ditagih dan dilunasi di KARISMA mulai 2027.</div>
        <a class="btn btn-outline-success" href="<?= base_url('keuangan/piutang-saldo-awal/template') ?>">Unduh Template CSV</a>
    </div>

    <?php if (!empty($pesan)): ?>
        <div class="alert alert-<?= !empty($pesan['status']) ? 'success' : 'danger' ?>"><?= html_escape($pesan['message'] ?? '') ?></div>
    <?php endif; ?>

    <div class="alert alert-info">
        Isi satu baris per faktur. Gunakan <b>kd_customer</b> yang sudah ada di master KARISMA. Nilai saldo harus sama dengan nilai faktur dikurangi pembayaran dan kredit sampai tanggal cutoff. Impor ini hanya membuat subledger piutang; tidak membuat penjualan, stok keluar, HPP, atau jurnal penjualan historis.
    </div>

    <div class="card mb-4">
        <div class="card-header font-weight-bold">Unggah dan Periksa File</div>
        <div class="card-body">
            <?= form_open_multipart('keuangan/piutang-saldo-awal/preview') ?>
                <div class="form-row align-items-end">
                    <div class="form-group col-md-3">
                        <label for="tanggal_cutoff">Tanggal saldo per</label>
                        <input class="form-control" type="date" id="tanggal_cutoff" name="tanggal_cutoff" value="2026-12-31" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="file_piutang">File CSV</label>
                        <input class="form-control-file" type="file" id="file_piutang" name="file_piutang" accept=".csv,text/csv" required>
                    </div>
                    <div class="form-group col-md-3">
                        <button class="btn btn-primary" type="submit">Periksa Data</button>
                    </div>
                </div>
            <?= form_close() ?>
        </div>
    </div>

    <?php if (!empty($preview)): ?>
        <?php $previewHasError = false; foreach ($preview as $row) { if (!empty($row['errors'])) { $previewHasError = true; break; } } ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <b>Hasil Pemeriksaan (<?= count($preview) ?> baris)</b>
                <?php if (!$previewHasError): ?>
                    <?= form_open('keuangan/piutang-saldo-awal/import', ['class' => 'm-0']) ?>
                        <button class="btn btn-success btn-sm" type="submit" onclick="return confirm('Impor saldo piutang ini? Data akan disimpan satu kali dan tidak dapat diimpor ulang dengan nomor faktur yang sama.')">Impor Saldo Piutang</button>
                    <?= form_close() ?>
                <?php else: ?><span class="badge badge-danger">Perbaiki baris bermasalah sebelum impor</span><?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light"><tr><th>Baris</th><th>No Faktur</th><th>Customer</th><th>Tanggal</th><th>Jatuh Tempo</th><th>Nilai Faktur</th><th>Saldo Awal</th><th>Validasi</th></tr></thead>
                    <tbody>
                    <?php foreach ($preview as $row): ?>
                        <tr class="<?= !empty($row['errors']) ? 'table-danger' : '' ?>">
                            <td><?= (int)$row['baris'] ?></td><td><?= html_escape($row['no_faktur']) ?></td><td><?= html_escape($row['kd_customer']) ?></td>
                            <td><?= html_escape($row['tanggal_faktur']) ?></td><td><?= html_escape($row['tanggal_jatuh_tempo']) ?></td>
                            <td class="text-right"><?= number_format((float)$row['nilai_faktur'], 2, ',', '.') ?></td><td class="text-right"><?= number_format((float)$row['saldo_awal'], 2, ',', '.') ?></td>
                            <td><?= empty($row['errors']) ? '<span class="text-success">OK</span>' : html_escape(implode('; ', $row['errors'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header font-weight-bold">Faktur Saldo Awal dan Sisa Piutang</div>
        <div class="table-responsive">
            <table class="table table-striped table-sm mb-0">
                <thead><tr><th>No Faktur</th><th>Customer</th><th>Tanggal Faktur</th><th>Jatuh Tempo</th><th>Saldo Pembukaan</th><th>Sisa Piutang</th><th>Pelunasan</th></tr></thead>
                <tbody>
                <?php if (empty($piutang)): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada saldo piutang pembuka yang diimpor.</td></tr><?php endif; ?>
                <?php foreach ($piutang as $row): ?>
                    <tr>
                        <td><?= html_escape($row['no_faktur']) ?></td>
                        <td><?= html_escape(($row['nama_customer'] ?? '') ?: $row['kd_customer']) ?><small class="d-block text-muted"><?= html_escape($row['kd_customer']) ?></small></td>
                        <td><?= html_escape($row['tanggal_faktur']) ?></td><td><?= html_escape($row['tanggal_jatuh_tempo']) ?></td>
                        <td class="text-right">Rp <?= number_format((float)$row['saldo_awal'], 2, ',', '.') ?></td>
                        <td class="text-right font-weight-bold">Rp <?= number_format((float)$row['sisa_piutang'], 2, ',', '.') ?></td>
                        <td>
                            <?php if ((float)$row['sisa_piutang'] > 0.009): ?>
                                <details><summary class="btn btn-sm btn-primary">Catat Pelunasan</summary>
                                    <form class="border rounded p-2 mt-2" method="post" action="<?= base_url('keuangan/piutang-saldo-awal/bayar/' . (int)$row['id_piutang_awal']) ?>">
                                        <?php if (config_item('csrf_protection')): ?><input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>"><?php endif; ?>
                                        <label class="small mb-1">Tanggal pembayaran</label><input class="form-control form-control-sm mb-2" type="date" name="tanggal_pembayaran" value="<?= date('Y-m-d') ?>" required>
                                        <label class="small mb-1">Jumlah diterima</label><input class="form-control form-control-sm mb-2" type="number" min="0" step="0.01" name="jumlah_pembayaran" value="<?= number_format((float)$row['sisa_piutang'], 2, '.', '') ?>" required>
                                        <label class="small mb-1">Diskon/potongan (opsional)</label><input class="form-control form-control-sm mb-2" type="number" min="0" step="0.01" name="jumlah_diskon" value="0">
                                        <label class="small mb-1">Nama akun metode penerimaan</label><input class="form-control form-control-sm mb-2" name="metode_pembayaran" placeholder="Contoh: Q Kas atau nama akun bank" required>
                                        <label class="small mb-1">Keterangan</label><input class="form-control form-control-sm mb-2" name="keterangan" maxlength="255">
                                        <button class="btn btn-success btn-sm" type="submit" onclick="return confirm('Simpan pelunasan dan jurnal penerimaan?')">Simpan Pelunasan</button>
                                    </form>
                                </details>
                            <?php else: ?><span class="badge badge-success">Lunas</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
      </div></section>
    </div>
</div>
