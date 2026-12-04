<?php
$canManage = !empty($can_manage);
$sum = isset($summary) && is_array($summary) ? $summary : [];
$logSum = isset($log_summary) && is_array($log_summary) ? $log_summary : [];
$supUsername = strtolower(trim((string)$this->session->userdata('username')));
$supJobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
$supLv = (int)$this->session->userdata('lv');
$isStrictAdmin = (bool)$this->session->userdata('is_admin_dashboard')
    || $supUsername === 'admin'
    || $supLv >= 99
    || in_array($supJobdesk, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true);
?>
<style>
    .supplier-page .kpi-card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #fff;
        padding: 16px 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .04);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .supplier-page .kpi-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .supplier-page .kpi-value {
        font-size: 26px;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.1;
    }
    .supplier-page .kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .supplier-page .table td,
    .supplier-page .table th {
        vertical-align: middle;
        font-size: 13px;
    }
</style>

<body class="hold-transition sidebar-mini sidebar-collapse">
    <div class="wrapper supplier-page">
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="KARISMA ERP" height="150" width="300">
        </div>

        <?php $this->load->view('partial/main/navbar') ?>
        <?php $this->load->view('partial/main/sidebar') ?>

        <div class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <a href="<?= base_url('dashboard') ?>" class="btn btn-primary btn-sm" title="Dashboard">
                                <i class="fas fa-home"></i>
                            </a>
                            <div>
                                <h1 class="m-0 text-dark" style="font-size: 24px; font-weight: 800;">Master Supplier</h1>
                                <small class="text-muted">Pengelolaan data supplier utama (<code>tbpo_suplier</code>) &amp; pelacakan log perubahan</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <button type="button" class="btn btn-outline-info btn-sm" id="btnAllSupplierLogs">
                                <i class="fas fa-history mr-1"></i> Riwayat Perubahan
                            </button>
                            <a href="<?= base_url('master_barang') ?>" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-boxes mr-1"></i> Master Barang
                            </a>
                            <?php if ($isStrictAdmin) : ?>
                                <a href="<?= base_url('api_docs') ?>" class="btn btn-outline-dark btn-sm">
                                    <i class="fas fa-code mr-1"></i> API &amp; Dokumentasi
                                </a>
                            <?php endif; ?>
                            <?php if ($canManage) : ?>
                                <button type="button" class="btn btn-success btn-sm" id="btnAddSupplier">
                                    <i class="fas fa-plus mr-1"></i> Tambah Supplier
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <section class="content">
                <div class="container-fluid">
                    <div class="row mb-3">
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="kpi-card">
                                <div>
                                    <div class="kpi-label">Total Supplier</div>
                                    <div class="kpi-value" id="kpiTotalSupplier"><?= (int)($sum['total_supplier'] ?? 0) ?></div>
                                </div>
                                <div class="kpi-icon bg-primary text-white"><i class="fas fa-truck"></i></div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="kpi-card">
                                <div>
                                    <div class="kpi-label">Konsinyasi Saat LPB</div>
                                    <div class="kpi-value text-info" id="kpiSaatLpb"><?= (int)($sum['saat_lpb'] ?? 0) ?></div>
                                </div>
                                <div class="kpi-icon bg-info text-white"><i class="fas fa-clipboard-check"></i></div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="kpi-card">
                                <div>
                                    <div class="kpi-label">Konsinyasi Saat Terjual</div>
                                    <div class="kpi-value text-warning" id="kpiSaatTerjual"><?= (int)($sum['saat_terjual'] ?? 0) ?></div>
                                </div>
                                <div class="kpi-icon bg-warning text-white"><i class="fas fa-handshake"></i></div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="kpi-card">
                                <div>
                                    <div class="kpi-label">Total Log Perubahan</div>
                                    <div class="kpi-value text-success" id="kpiSupplierLogs"><?= (int)($logSum['total_logs'] ?? 0) ?></div>
                                </div>
                                <div class="kpi-icon bg-success text-white"><i class="fas fa-history"></i></div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-outline card-primary">
                        <div class="card-header">
                            <div class="row align-items-center" style="row-gap: 8px;">
                                <div class="col-md-4">
                                    <input type="text" id="filterSearchSupplier" class="form-control form-control-sm" placeholder="Cari kode, nama supplier, alamat, telp, atau email...">
                                </div>
                                <div class="col-md-3">
                                    <select id="filterPengakuanSupplier" class="form-control form-control-sm">
                                        <option value="">Semua Mode Konsinyasi</option>
                                        <option value="SAAT_LPB">SAAT_LPB (Jurnal di Awal)</option>
                                        <option value="SAAT_TERJUAL">SAAT_TERJUAL (Jurnal saat Settlement)</option>
                                    </select>
                                </div>
                                <div class="col-md-5 text-md-right">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnReloadSupplier">
                                        <i class="fas fa-sync-alt mr-1"></i> Muat Ulang
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="tbMasterSupplier" class="table table-bordered table-striped table-hover w-100">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width:75px;">ID Sup</th>
                                            <th style="width:120px;">Kode</th>
                                            <th>Nama Supplier</th>
                                            <th>Alamat</th>
                                            <th style="width:140px;">Telp / Fax</th>
                                            <th style="width:170px;">Email</th>
                                            <th style="width:130px;">Konsinyasi</th>
                                            <th style="width:90px;">Barang</th>
                                            <th style="width:155px;" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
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

    <!-- Modal Form Tambah / Edit Supplier -->
    <div class="modal fade" id="modalFormSupplier" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form id="formMasterSupplier">
                <input type="hidden" id="sup_id" name="id" value="0">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="modalFormSupplierTitle">Tambah Supplier</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-5 form-group">
                                <label for="kd_suplier">Kode Supplier <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase" id="kd_suplier" name="kd_suplier" maxlength="50" placeholder="Contoh: SAPRO01" required>
                            </div>
                            <div class="col-md-7 form-group">
                                <label for="nama_suplier">Nama Supplier <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_suplier" name="nama_suplier" maxlength="255" placeholder="Nama lengkap perusahaan / CV / PT" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="no_telpon">No. Telepon</label>
                                <input type="text" class="form-control" id="no_telpon" name="no_telpon" maxlength="255" placeholder="031-xxxxxxx">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="no_fax">No. Fax</label>
                                <input type="text" class="form-control" id="no_fax" name="no_fax" maxlength="255" placeholder="-">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="email">Email</label>
                                <input type="text" class="form-control" id="email" name="email" maxlength="255" placeholder="supplier@domain.com">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="pengakuan_konsinyasi">Pengakuan Konsinyasi</label>
                                <select class="form-control" id="pengakuan_konsinyasi" name="pengakuan_konsinyasi">
                                    <option value="SAAT_LPB">SAAT_LPB (Jurnal di Awal)</option>
                                    <option value="SAAT_TERJUAL">SAAT_TERJUAL (Jurnal saat Settlement)</option>
                                </select>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="alamat_suplier">Alamat Supplier</label>
                                <textarea class="form-control" id="alamat_suplier" name="alamat_suplier" rows="2" placeholder="Alamat lengkap supplier"></textarea>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="gbr_logo">Logo / Path Gambar (Opsional)</label>
                                <input type="text" class="form-control" id="gbr_logo" name="gbr_logo" maxlength="255" placeholder="logo.png atau -">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="sup_note">Catatan Perubahan (Untuk Log)</label>
                                <input type="text" class="form-control" id="sup_note" name="note" maxlength="255" placeholder="Contoh: Pembaruan kontak PIC supplier">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnSaveSupplier">
                            <i class="fas fa-save mr-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Detail Supplier & Riwayat Perubahan -->
    <div class="modal fade" id="modalDetailSupplier" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="modalDetailSupplierTitle">
                        <i class="fas fa-truck mr-1"></i> Detail &amp; Riwayat Perubahan Supplier
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="modalDetailSupplierBody">
                    <div class="text-center text-muted py-4">Memuat detail...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Semua Perubahan Supplier -->
    <div class="modal fade" id="modalSupplierLogs" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-history mr-1"></i> Riwayat Perubahan Master Supplier</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap:8px;">
                        <small class="text-muted">Menampilkan 40 log perubahan terbaru (Web ERP &amp; REST API)</small>
                        <?php if ($isStrictAdmin) : ?>
                            <a href="<?= base_url('api_docs#tab-logs') ?>" class="btn btn-xs btn-outline-primary">
                                <i class="fas fa-external-link-alt mr-1"></i> Filter Lengkap di Dokumentasi API
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:145px;">Waktu</th>
                                    <th style="width:85px;">Aksi</th>
                                    <th style="width:70px;">Sumber</th>
                                    <th style="width:110px;">Kode</th>
                                    <th>Nama Supplier</th>
                                    <th style="width:190px;">Dilakukan Oleh</th>
                                    <th>Kolom Diubah / Catatan</th>
                                </tr>
                            </thead>
                            <tbody id="supplierLogsTableBody">
                                <tr><td colspan="7" class="text-center text-muted py-3">Memuat...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
