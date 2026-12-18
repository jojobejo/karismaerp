<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="Logo" height="150" width="300">
    </div>
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <h1 class="h4 mb-0">Penentuan Rute SO Sales Online</h1>
                <div>
                    <a href="<?= base_url('sales_order/so_rute') ?>" class="btn btn-outline-primary btn-sm">Plot rute LK/KK ke trip</a>
                    <a href="<?= base_url('logistik') ?>" class="btn btn-outline-secondary btn-sm">Kembali ke Logistik</a>
                </div>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                <?php if ($this->session->flashdata('msg')): ?>
                    <div class="alert alert-info"><?= $this->session->flashdata('msg') ?></div>
                <?php endif; ?>
                <div class="alert alert-secondary">
                    SO dengan rute customer OL Shop dan tanpa rute penugasan SO langsung masuk Admin SC. SO yang perlu plotting ditetapkan Manager Distribusi ke rute truk berjenis LK atau KK.
                </div>
                <div class="card">
                    <div class="card-header"><strong>SO Online menunggu penentuan atau plotting rute truk</strong></div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr><th>No. SO</th><th>Tanggal</th><th>Customer</th><th>Kios</th><th>Pembuat</th><th>Tonase</th><th>Rute asal</th><th>Rute truk tujuan</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                            <?php if (empty($so_list)): ?>
                                <tr><td colspan="9" class="text-center text-muted">Tidak ada SO Online yang menunggu penentuan atau plotting rute.</td></tr>
                            <?php else: foreach ($so_list as $so): ?>
                                <tr>
                                    <td><?= html_escape($so['no_so']) ?></td>
                                    <td><?= html_escape($so['tanggal_transaksi']) ?></td>
                                    <td><?= html_escape($so['nama_customer'] ?: $so['customer_name']) ?></td>
                                    <td><?= html_escape($so['nama_kios'] ?: '-') ?></td>
                                    <td><?= html_escape($so['create_by']) ?></td>
                                    <td class="text-right"><?= number_format((float)$so['total_tonase'], 3) ?></td>
                                    <td><?= html_escape($so['kd_rute'] ?: ($so['customer_kd_rute'] ?: '-')) ?></td>
                                    <td>
                                        <form method="post" action="<?= base_url('logistik/so_online_rute/simpan') ?>" class="form-inline">
                                            <input type="hidden" name="id_so" value="<?= (int)$so['id_so'] ?>">
                                            <select name="kd_rute" class="form-control form-control-sm" required>
                                                <option value="">Pilih rute...</option>
                                                <?php foreach ($routes as $route): ?>
                                                    <option value="<?= html_escape($route['kd_rute']) ?>"><?= html_escape($route['kd_rute'] . ' — ' . $route['nama_rute'] . ($route['jenis_rute'] ? ' (' . $route['jenis_rute'] . ')' : ' (Ekspedisi luar)')) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm ml-2"><?= strtoupper(trim((string)$so['kd_rute'])) === 'OL SHOP' ? 'Plot ke rute ini' : 'Tetapkan' ?></button>
                                        </form>
                                    </td>
                                    <td><span class="badge badge-warning"><?= strtoupper(trim((string)$so['kd_rute'])) === 'OL SHOP' ? 'Menunggu plotting' : 'Menunggu rute' ?></span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
        <footer class="main-footer">
            <strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong>
            All rights reserved.
            <div class="float-right d-none d-sm-inline-block"><b>Version</b> 1.0</div>
        </footer>
        <aside class="control-sidebar control-sidebar-dark"></aside>
</div>
</body>
