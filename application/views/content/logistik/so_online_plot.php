<!-- Halaman pemilihan SO Online untuk digabungkan ke trip aktif. -->
<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <h1 class="m-0" style="font-size:1.3rem"><i class="fas fa-route mr-2"></i>SO Online <span class="badge badge-warning ml-1"><?= (int)($total_so_online_menunggu_plot ?? count($so_list)) ?></span></h1>
                <a class="btn btn-secondary btn-sm" href="<?= base_url('logistik/so_siap_loading') ?>"><i class="fas fa-arrow-left mr-1"></i>Kembali ke SO Siap Loading</a>
            </div>
        </section>
        <section class="content"><div class="container-fluid">
            <?php if ($this->session->flashdata('msg')): ?><div class="alert alert-info alert-dismissible fade show"><?= $this->session->flashdata('msg') ?><button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div><?php endif; ?>
            <div class="alert alert-secondary">Pilih trip aktif rute LK/KK, lalu tandai SO Online yang akan digabungkan ke trip tersebut. SO akan masuk ke antrean Sedang Verifikasi untuk proses loading.</div>
            <form method="post" action="<?= base_url('logistik/so_online_rute/simpan') ?>">
                <div class="card card-primary card-outline">
                    <div class="card-header"><strong>Trip aktif tujuan</strong></div>
                    <div class="card-body">
                        <select name="id_trip" class="form-control" required>
                            <option value="">Pilih trip aktif...</option>
                            <?php foreach ($trips as $trip): ?>
                                <option value="<?= (int)$trip['id_trip'] ?>"><?= html_escape((($trip['kode_trip'] ?? '') ?: $trip['kd_rute']) . ' | ' . $trip['nama_rute'] . ' | ' . date('d-m-Y', strtotime($trip['tgl_pengiriman'])) . ' | ' . $trip['status']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($trips)): ?><small class="text-muted">Belum ada trip aktif LK/KK yang dapat dipilih.</small><?php endif; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><strong>SO Online belum diplot</strong><span class="badge badge-primary ml-2"><?= count($so_list) ?> SO</span></div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-bordered table-hover table-sm mb-0">
                            <thead class="thead-light"><tr><th class="text-center"><input type="checkbox" id="pilihSemua"></th><th>No. SO</th><th>Tanggal</th><th>Customer / Kios</th><th>Rute customer</th><th>Pembuat</th><th class="text-right">Tonase</th></tr></thead>
                            <tbody>
                                <?php if (empty($so_list)): ?><tr><td colspan="7" class="text-center text-muted p-4">Tidak ada SO Online yang menunggu plotting.</td></tr>
                                <?php else: foreach ($so_list as $so): ?>
                                    <tr><td class="text-center"><input type="checkbox" class="pilih-so" name="id_so[]" value="<?= (int)$so['id_so'] ?>"></td><td><?= html_escape($so['no_so']) ?></td><td><?= html_escape($so['tanggal_transaksi']) ?></td><td><?= html_escape($so['nama_kios'] ?: $so['nama_customer'] ?: $so['customer_name']) ?></td><td><?= html_escape($so['customer_kd_rute'] ?: $so['kd_rute']) ?></td><td><?= html_escape($so['create_by']) ?></td><td class="text-right"><?= number_format((float)$so['total_tonase'], 3) ?></td></tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer text-right"><button class="btn btn-primary" type="submit" <?= empty($so_list) || empty($trips) ? 'disabled' : '' ?>><i class="fas fa-check mr-1"></i>Plot ke Trip dan Masukkan ke Loading</button></div>
                </div>
            </form>
        </div></section>
    </div>
    <?php $this->load->view('partial/main/footer') ?>
</div>
<script>document.getElementById('pilihSemua')?.addEventListener('change', function () { document.querySelectorAll('.pilih-so').forEach(function (item) { item.checked = this.checked; }, this); });</script>
