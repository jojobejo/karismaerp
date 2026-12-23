<?php
$access = isset($master_barang_access) && is_array($master_barang_access) ? $master_barang_access : [];
$canFullEdit = !empty($access['can_full_edit']);
$canInfoLainEdit = !empty($access['can_info_lain_edit']);
$canPurchasingEdit = !empty($access['can_purchasing_edit']);
$canLogistikEdit = !empty($access['can_logistik_edit']);
$jobdesk = isset($access['jobdesk']) ? (string)$access['jobdesk'] : '';
$isAdmkeu = (strtolower(trim((string)$this->session->userdata('username'))) === 'admkeu');
$mbUsername = strtolower(trim((string)$this->session->userdata('username')));
$mbJobdesk = strtoupper(trim((string)$jobdesk));
$mbLv = (int)($access['lv'] ?? $this->session->userdata('lv'));
$isStrictAdmin = (bool)$this->session->userdata('is_admin_dashboard')
    || $mbUsername === 'admin'
    || $mbLv >= 99
    || in_array($mbJobdesk, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true);
$dashboardUrl = base_url($isAdmkeu ? 'sales_order/pecah_faktur' : 'dashboard/');
?>
<style>
    .master-barang-page .content-header {
        padding: 6px .5rem 0;
    }

    .master-barang-page .page-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }

    .master-barang-page .page-home-btn {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 3px;
        background: #1788b8;
        color: #fff;
    }

    .master-barang-page .page-home-btn:hover {
        color: #fff;
        background: #126f96;
    }

    .master-barang-page .page-title {
        font-size: 32px;
        font-weight: 700;
        color: #3f4d63;
        margin: 0;
    }

    .master-barang-page .master-list-panel {
        background: #fff;
        border: 1px solid #d9e2ec;
        border-radius: 4px;
        overflow: hidden;
    }

    .master-barang-page .panel-heading {
        background: #1788b8;
        color: #fff;
        padding: 14px 16px;
        font-weight: 700;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .master-barang-page .panel-heading small {
        color: #d8f0fb;
        font-size: 13px;
        font-weight: 600;
    }

    .master-barang-page .search-box {
        padding: 14px 16px 8px;
        border-bottom: 1px solid #eef2f7;
    }

    .master-barang-page .search-controls {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .master-barang-page .search-control {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }

    .master-barang-page .search-control-search {
        flex: 1 1 190px;
    }

    .master-barang-page .search-control-filter {
        flex: 1 1 170px;
    }

    .master-barang-page .search-box label {
        font-weight: 700;
        margin: 0;
        white-space: nowrap;
    }

    .master-barang-page .search-box input,
    .master-barang-page .search-box select {
        min-width: 0;
    }

    .master-barang-page .master-list {
        max-height: 730px;
        overflow-y: auto;
        padding: 10px;
        background: #f6f9fc;
    }

    .master-barang-page .master-list-item {
        border: 1px solid #d9e2ec;
        background: #fff;
        padding: 12px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all .15s ease-in-out;
        display: flex;
        gap: 10px;
    }

    .master-barang-page .master-list-item.active {
        background: #d9edf9;
        border-color: #3c9dd0;
    }

    .master-barang-page .master-list-item:hover {
        border-color: #3c9dd0;
    }

    .master-barang-page .master-list-thumb {
        width: 64px;
        height: 64px;
        border: 1px solid #d9e2ec;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 64px;
    }

    .master-barang-page .master-list-thumb img,
    .master-barang-page .gambar-preview img {
        max-width: 100%;
        max-height: 100%;
    }

    .master-barang-page .master-list-meta {
        min-width: 0;
    }

    .master-barang-page .master-list-code {
        color: #1381c4;
        font-weight: 700;
        margin-bottom: 2px;
    }

    .master-barang-page .master-list-name {
        font-size: 21px;
        font-weight: 700;
        color: #1f2d3d;
        line-height: 1.2;
        margin-bottom: 6px;
    }

    .master-barang-page .master-list-supplier {
        color: #68778a;
        font-size: 14px;
    }

    .master-barang-page .master-detail-panel {
        background: #fff;
        border: 1px solid #d9e2ec;
        padding: 24px 28px 28px;
        min-height: 840px;
    }

    .master-barang-page .detail-title {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 22px;
        color: #34495e;
    }

    .master-barang-page .form-grid {
        display: grid;
        grid-template-columns: 140px minmax(220px, 1fr) 140px minmax(220px, 1fr);
        gap: 14px 16px;
        align-items: center;
    }

    .master-barang-page .select2-container {
        width: 100% !important;
    }

    .master-barang-page .select2-container--bootstrap4 .select2-selection--single {
        height: calc(1.5em + .75rem + 2px) !important;
    }

    .master-barang-page .form-grid label,
    .master-barang-page .info-lain-grid label {
        margin: 0;
        font-weight: 700;
        color: #3e4a59;
    }

    .master-barang-page .info-lain-layout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        max-width: 700px;
        padding-top: 8px;
    }

    .master-barang-page .info-lain-section-title {
        font-size: 18px;
        font-weight: 700;
        color: #4a5568;
        margin-bottom: 12px;
    }

    .master-barang-page .info-lain-grid {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .master-barang-page .info-lain-row {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 34px;
    }

    .master-barang-page .info-lain-row label {
        flex: 0 0 76px;
        white-space: nowrap;
    }

    .master-barang-page .info-lain-row .form-control {
        flex: 0 0 120px;
        width: 120px;
    }

    .master-barang-page .info-lain-row .info-lain-unit {
        flex: 0 0 auto;
    }

    .master-barang-page .info-lain-kemasan .info-lain-row label {
        flex-basis: 76px;
    }

    .master-barang-page .info-lain-kemasan .info-lain-row .form-control {
        flex-basis: 190px;
        width: 190px;
    }

    .master-barang-page .gambar-preview {
        width: 330px;
        height: 210px;
        border: 1px dashed #cbd5e0;
        background: #fff;
        padding: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .master-barang-page .nav-tabs {
        border-bottom: none;
        margin-top: 24px;
    }

    .master-barang-page .nav-tabs .nav-link {
        border: none;
        border-radius: 0;
        color: #263238;
        font-weight: 700;
        padding: 10px 14px;
        margin-right: 4px;
    }

    .master-barang-page .nav-tabs .nav-link.active {
        background: #1788b8;
        color: #fff;
    }

    .master-barang-page .tab-pane {
        padding-top: 18px;
        min-height: 280px;
    }

    .master-barang-page .action-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 12px;
    }

    .master-barang-page .action-right .btn,
    .master-barang-page .action-left .btn {
        min-width: 120px;
        border-radius: 0;
        font-weight: 700;
    }

    .master-barang-page .btn-master-primary {
        background: #1788b8;
        border-color: #1788b8;
        color: #fff;
    }

    .master-barang-page .btn-master-secondary {
        background: #1788b8;
        border-color: #1788b8;
        color: #fff;
    }

    .master-barang-page .readonly-note {
        font-size: 13px;
        color: #d35400;
        margin-top: 6px;
    }

    .master-barang-page .empty-state {
        color: #6c757d;
        text-align: center;
        padding: 32px 16px;
    }

    .master-barang-page .status-barang-control {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        font-weight: 700;
        color: #3e4a59;
    }

    .master-barang-page .status-barang-control .custom-control {
        min-height: auto;
    }

    .master-barang-page .kode-akun-layout {
        display: grid;
        grid-template-columns: 128px minmax(480px, 1fr);
        gap: 8px;
        max-width: 860px;
        border-top: 1px solid #e6eaef;
    }

    .master-barang-page .kode-akun-side,
    .master-barang-page .kode-akun-main {
        border: 1px solid #e6eaef;
        border-top: none;
        background: #fff;
    }

    .master-barang-page .kode-akun-side {
        align-self: start;
    }

    .master-barang-page .kode-akun-box {
        border-bottom: 1px solid #e6eaef;
        padding: 6px;
    }

    .master-barang-page .kode-akun-box:last-child {
        border-bottom: none;
    }

    .master-barang-page .kode-akun-box-title,
    .master-barang-page .kode-akun-main-title {
        font-weight: 600;
        margin-bottom: 8px;
        color: #212529;
    }

    .master-barang-page .kode-akun-check {
        display: block;
        margin: 12px 0;
        font-weight: 400;
    }

    .master-barang-page .kode-akun-main {
        padding: 6px 10px 14px;
    }

    .master-barang-page .kode-akun-row {
        display: grid;
        grid-template-columns: 122px 136px minmax(220px, 1fr);
        gap: 10px;
        align-items: center;
        margin-bottom: 7px;
    }

    .master-barang-page .kode-akun-row label {
        margin: 0;
        font-weight: 400;
        text-align: right;
        color: #212529;
    }

    .master-barang-page .kode-akun-input-wrap {
        position: relative;
    }

    .master-barang-page .kode-akun-input-wrap input {
        padding-right: 32px;
        text-align: right;
        background: #e9ecef;
    }

    .master-barang-page .kode-akun-input-wrap select {
        padding-right: 24px;
        text-align-last: right;
    }

    .master-barang-page .kode-akun-lookup {
        position: absolute;
        right: 5px;
        top: 50%;
        transform: translateY(-50%);
        width: 18px;
        height: 18px;
        border-radius: 2px;
        background: #6c757d;
        color: #fff;
        font-size: 10px;
        line-height: 18px;
        text-align: center;
        pointer-events: none;
    }

    .master-barang-page .kode-akun-desc {
        color: #212529;
        white-space: nowrap;
    }

    .master-barang-page .purchasing-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        max-width: 780px;
        padding-top: 6px;
    }

    .master-barang-page .purchasing-section-card {
        border: 1px solid #d9e2ec;
        border-radius: 6px;
        background: #f8fafc;
        padding: 18px 20px;
    }

    .master-barang-page .purchasing-section-title {
        font-size: 16px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .master-barang-page .purchasing-section-subtitle {
        font-size: 12.5px;
        color: #64748b;
        margin-bottom: 14px;
    }

    .master-barang-page .checklist-btn-group {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .master-barang-page .checklist-option-card {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 10px 16px;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        background: #ffffff;
        cursor: pointer;
        font-weight: 700;
        font-size: 14px;
        color: #334155;
        transition: all 0.15s ease-in-out;
        user-select: none;
        margin: 0;
    }

    .master-barang-page .checklist-option-card:hover {
        border-color: #1788b8;
        background: #f0f9ff;
    }

    .master-barang-page .checklist-option-card.is-checked-dead {
        border-color: #dc2626;
        background: #fef2f2;
        color: #991b1b;
    }

    .master-barang-page .checklist-option-card.is-checked-slow {
        border-color: #d97706;
        background: #fffbeb;
        color: #92400e;
    }

    .master-barang-page .checklist-option-card.is-checked-sp {
        border-color: #16a34a;
        background: #f0fdf4;
        color: #166534;
    }

    .master-barang-page .checklist-option-card.is-checked-tp {
        border-color: #475569;
        background: #f1f5f9;
        color: #1e293b;
    }

    .master-barang-page .checklist-option-card.is-checked-benih {
        border-color: #059669;
        background: #ecfdf5;
        color: #065f46;
    }

    .master-barang-page .checklist-option-card.is-checked-obat-tanpa-lot {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1e40af;
    }

    .master-barang-page .checklist-option-card.is-checked-obat-dengan-lot {
        border-color: #7c3aed;
        background: #f5f3ff;
        color: #5b21b6;
    }

    .master-barang-page .checklist-option-meta {
        display: block;
        font-size: 11px;
        font-weight: 500;
        color: #64748b;
        margin-top: 2px;
    }

    .master-barang-page .checklist-option-card input[type="checkbox"] {
        width: 17px;
        height: 17px;
        cursor: pointer;
        margin: 0;
    }

    @media (max-width: 991.98px) {
        .master-barang-page .form-grid {
            grid-template-columns: 1fr;
        }

        .master-barang-page .info-lain-layout {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .master-barang-page .master-detail-panel {
            margin-top: 16px;
        }
    }
</style>

<body class="hold-transition sidebar-mini sidebar-collapse">
    <div class="wrapper master-barang-page">
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="<?php echo base_url('assets/images/Karisma.png') ?>" alt="AdminLTELogo" height="150" width="300">
        </div>

        <?php $this->load->view('partial/main/navbar') ?>
        <?php $this->load->view('partial/main/sidebar') ?>

        <div class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6"></div>
                    </div>
                </div>
            </div>

            <section class="content">
                <div class="container-fluid">
                    <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $flashKey => $flashCls): ?>
                        <?php if ($flashMsg = $this->session->flashdata($flashKey)): ?>
                            <div class="alert alert-<?= $flashCls ?> alert-dismissible fade show shadow-sm">
                                <i class="fas fa-<?= $flashKey === 'success' ? 'check-circle' : ($flashKey === 'error' ? 'exclamation-circle' : 'exclamation-triangle') ?> mr-1"></i>
                                <?= $flashMsg ?>
                                <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <div class="page-title-row justify-content-between flex-wrap">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <a href="<?= $dashboardUrl ?>" class="page-home-btn" title="<?= $isAdmkeu ? 'Pecah Faktur' : 'Dashboard' ?>">
                                <i class="fas fa-home"></i>
                            </a>
                            <h1 class="page-title">Master Barang</h1>
                        </div>
                        <?php if (!$isAdmkeu) : ?>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-outline-success btn-sm dropdown-toggle" id="btnExportMasterBarang" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-file-export mr-1"></i> Export
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="#" id="btnExportExcelMasterBarang">
                                            <i class="fas fa-file-excel text-success mr-2"></i> Excel
                                        </a>
                                        <a class="dropdown-item" href="#" id="btnExportExcelDetailMasterBarang">
                                            <i class="fas fa-table text-primary mr-2"></i> Export Detail
                                        </a>
                                        <a class="dropdown-item" href="#" id="btnExportCsvMasterBarang">
                                            <i class="fas fa-file-csv text-secondary mr-2"></i> CSV
                                        </a>
                                    </div>
                                </div>
                                <?php if ($canInfoLainEdit || $canLogistikEdit) : ?>
                                    <button type="button" class="btn btn-primary btn-sm" id="btnImportCsvMasterBarang" title="Import file CSV untuk update data Master Barang">
                                        <i class="fas fa-file-upload mr-1"></i> Import CSV
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-info btn-sm" id="btnRiwayatMasterBarang">
                                    <i class="fas fa-history mr-1"></i> Riwayat Perubahan
                                </button>
                                <a href="<?= base_url('master_supplier') ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-truck mr-1"></i> Master Supplier
                                </a>
                                <?php if ($isStrictAdmin) : ?>
                                    <a href="<?= base_url('api_docs') ?>" class="btn btn-outline-dark btn-sm">
                                        <i class="fas fa-code mr-1"></i> API &amp; Dokumentasi
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-lg-3">
                            <div class="master-list-panel">
                                <div class="panel-heading">
                                    <span>Daftar Barang</span>
                                    <small id="masterBarangCountLabel">0 data</small>
                                </div>
                                <div class="search-box">
                                    <div class="search-controls">
                                        <div class="search-control search-control-search">
                                            <label for="masterBarangSearch">Search:</label>
                                            <input type="text" id="masterBarangSearch" class="form-control" placeholder="Cari kode / nama / supplier">
                                        </div>
                                        <div class="search-control search-control-filter">
                                            <label for="masterBarangKelompokFilter">Kelompok:</label>
                                            <select id="masterBarangKelompokFilter" class="form-control">
                                                <option value="">Semua</option>
                                                <?php foreach (($kelompok_barang_filter_options ?? []) as $kelompokBarang) : ?>
                                                    <option value="<?= html_escape($kelompokBarang->noindex) ?>"><?= html_escape($kelompokBarang->deskripsi) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="master-list" id="masterBarangList">
                                    <div class="empty-state">Memuat data master barang...</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-9">
                            <div class="master-detail-panel">
                                <div class="detail-title">Data Barang / Persediaan</div>

                                <form id="formMasterBarangModern">
                                    <input type="hidden" id="master_id" name="id">

                                    <div class="form-grid">
                                        <label for="kode_barang">Kode Barang :</label>
                                        <input type="text" class="form-control" id="kode_barang" name="kode_barang">

                                        <label for="satuan">Satuan Dasar :</label>
                                        <div class="d-flex align-items-center">
                                            <input type="text" class="form-control mr-4" id="satuan" name="satuan" style="max-width:180px;">
                                            <div class="custom-control custom-checkbox mr-4">
                                                <input type="checkbox" class="custom-control-input" id="is_lot" name="is_lot" value="T">
                                                <label class="custom-control-label" for="is_lot">Pakai Lot</label>
                                            </div>
                                        </div>

                                        <label for="nama_barang">Deskripsi :</label>
                                        <input type="text" class="form-control" id="nama_barang" name="nama_barang" style="grid-column: span 3;">

                                        <label for="kelompok_dagang">Kelompok Dagang :</label>
                                        <select class="form-control" id="kelompok_dagang" name="kelompok_dagang">
                                            <option value="">Pilih Kelompok Dagang</option>
                                            <?php foreach (($kelompok_dagang_options ?? []) as $kelompok) : ?>
                                                <option
                                                    value="<?= html_escape($kelompok->noindex) ?>"
                                                    data-kode-sales="<?= html_escape($kelompok->kode_sales) ?>"
                                                    data-kode-inventori="<?= html_escape($kelompok->kode_inventori) ?>"
                                                    data-kode-harga-pokok="<?= html_escape($kelompok->kode_harga_pokok) ?>"
                                                    data-kode-pengiriman-beli="<?= html_escape($kelompok->kode_pengiriman_beli) ?>"
                                                    data-kode-pengiriman-jual="<?= html_escape($kelompok->kode_pengiriman_jual) ?>"
                                                ><?= html_escape($kelompok->deskripsi) ?></option>
                                            <?php endforeach; ?>
                                        </select>

                                        <label>Status Barang :</label>
                                        <div class="status-barang-control">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="status_active" value="T">
                                                <label class="custom-control-label" for="status_active">Aktif</label>
                                            </div>
                                            <span>,</span>
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="T">
                                                <label class="custom-control-label" for="is_active">Tidak Aktif</label>
                                            </div>
                                        </div>
                                    </div>

                                    <ul class="nav nav-tabs" id="masterBarangTabs" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active" id="tab-informasi-link" data-toggle="tab" href="#tab-informasi" role="tab">Informasi Barang</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="tab-kode-akun-link" data-toggle="tab" href="#tab-kode-akun" role="tab">Kode Akun dan HPP</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="tab-info-lain-link" data-toggle="tab" href="#tab-info-lain" role="tab">Info Lain</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="tab-purchasing-link" data-toggle="tab" href="#tab-purchasing" role="tab">Informasi Purchasing</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="tab-logistik-link" data-toggle="tab" href="#tab-logistik" role="tab">Informasi Logistik</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="tab-gambar-link" data-toggle="tab" href="#tab-gambar" role="tab">Gambar</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="tab-dokumen-link" data-toggle="tab" href="#tab-dokumen" role="tab">Dokumen</a>
                                        </li>
                                    </ul>

                                    <div class="tab-content">
                                        <div class="tab-pane fade show active" id="tab-informasi" role="tabpanel">
                                            <div class="form-grid">
                                                 <label for="produsen">Produsen / Pendaftaran :</label>
                                                 <input type="text" class="form-control" id="produsen" name="produsen" placeholder="misal: PT Jawa Agrindo">

                                                 <label for="spesifikasi_merk">Spesifikasi / Merk :</label>
                                                 <input type="text" class="form-control" id="spesifikasi_merk" name="spesifikasi_merk" placeholder="misal: Nostro 440 EC">

                                                 <label for="golongan">Golongan :</label>
                                                 <input type="text" class="form-control" id="golongan" name="golongan" placeholder="misal: Obat, Kimia, Pupuk">

                                                 <label for="kelompok">Kelompok :</label>
                                                 <input type="text" class="form-control" id="kelompok" name="kelompok" placeholder="misal: Fungisida, Herbisida, ZPT">

                                                 <label for="grup">Grup Barang :</label>
                                                 <input type="text" class="form-control" id="grup" name="grup" placeholder="misal: 0, Other">

                                                 <label for="komposisi">Komposisi :</label>
                                                 <input type="text" class="form-control" id="komposisi" name="komposisi" placeholder="misal: 440 g/l">

                                                 <label for="kategori_barang">Kategori Barang :</label>
                                                 <input type="text" class="form-control" id="kategori_barang" name="kategori_barang">

                                                 <label for="bahan_aktif">Bahan Aktif :</label>
                                                 <input type="text" class="form-control" id="bahan_aktif" name="bahan_aktif">

                                                 <label for="kelompok_barang">Kelompok Barang :</label>
                                                 <input type="text" class="form-control" id="kelompok_barang" name="kelompok_barang">

                                                 <label for="merk_barang">Merk Barang :</label>
                                                 <input type="text" class="form-control" id="merk_barang" name="merk_barang">

                                                 <label for="kd_suplier">Supplier Utama :</label>
                                                 <select class="form-control select2" id="kd_suplier" name="kd_suplier" style="width: 100%;">
                                                     <option value="">Pilih Supplier</option>
                                                     <?php foreach (($supplier_options ?? []) as $supplier) : ?>
                                                         <option value="<?= html_escape($supplier->kd_suplier) ?>"><?= html_escape($supplier->nama_suplier) ?> (<?= html_escape($supplier->kd_suplier) ?>)</option>
                                                     <?php endforeach; ?>
                                                 </select>

                                                 <label for="stock_minimum">Stok Minimal :</label>
                                                 <input type="number" class="form-control" id="stock_minimum" name="stock_minimum" min="0">

                                                 <label for="produk_fokus">Produk Fokus :</label>
                                                 <input type="text" class="form-control" id="produk_fokus" name="produk_fokus">
                                            </div>
                                            <?php if (!$canFullEdit && $canInfoLainEdit) : ?>
                                                <div class="readonly-note">Akses `<?= html_escape($jobdesk) ?>` hanya dapat mengubah tab Info Lain. Informasi Barang tampil baca-saja.</div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="tab-pane fade" id="tab-kode-akun" role="tabpanel">
                                            <div class="kode-akun-layout">
                                                <div class="kode-akun-side">
                                                    <div class="kode-akun-box">
                                                        <div class="kode-akun-box-title">Sifat</div>
                                                        <label class="kode-akun-check"><input type="checkbox" id="is_inventori" name="is_inventori" value="F"> Disimpan</label>
                                                        <label class="kode-akun-check"><input type="checkbox" id="is_beli" name="is_beli" value="F"> Dibeli</label>
                                                        <label class="kode-akun-check"><input type="checkbox" id="is_jual" name="is_jual" value="F"> Dijual</label>
                                                    </div>
                                                    <div class="kode-akun-box">
                                                        <div class="kode-akun-box-title">Harga Pokok</div>
                                                        <label class="kode-akun-check"><input type="checkbox" class="hpp-method-check" id="hpp_average" name="hpp_average" value="T" checked> Average</label>
                                                        <label class="kode-akun-check"><input type="checkbox" class="hpp-method-check" id="hpp_fifo" name="hpp_fifo" value="T"> FIFO</label>
                                                        <label class="kode-akun-check"><input type="checkbox" class="hpp-method-check" id="hpp_lifo" name="hpp_lifo" value="T"> LIFO</label>
                                                    </div>
                                                </div>

                                                <div class="kode-akun-main">
                                                    <div class="kode-akun-main-title">Kode Akun</div>
                                                    <?php
                                                    $kodeAkunRows = [
                                                        ['Harga Pokok', 'kode_akun_harga_pokok', '51030'],
                                                        ['Penjualan', 'kode_akun_penjualan', '41032'],
                                                        ['Persediaan', 'kode_akun_persediaan', '14030'],
                                                        ['Pengiriman Beli', 'kode_akun_pengiriman_beli', '51032'],
                                                        ['Pengiriman Jual', 'kode_akun_pengiriman_jual', '64030'],
                                                        ['Retur Penjualan', 'kode_akun_retur_penjualan', '41034'],
                                                    ];
                                                    ?>
                                                    <?php foreach ($kodeAkunRows as $akunRow) : ?>
                                                        <div class="kode-akun-row">
                                                            <label><?= html_escape($akunRow[0]) ?> :</label>
                                                            <div class="kode-akun-input-wrap">
                                                                <select class="form-control form-control-sm kode-akun-select" id="<?= html_escape($akunRow[1]) ?>" name="<?= html_escape($akunRow[1]) ?>" data-default="<?= html_escape($akunRow[2]) ?>" data-desc-target="#<?= html_escape($akunRow[1]) ?>_desc">
                                                                    <option value="">Pilih</option>
                                                                    <?php foreach (($akun_options ?? []) as $akunOption) : ?>
                                                                        <option
                                                                            value="<?= html_escape($akunOption->kode_akun) ?>"
                                                                            data-nama="<?= html_escape($akunOption->nama_akun) ?>"
                                                                            <?= (string)$akunOption->kode_akun === (string)$akunRow[2] ? 'selected' : '' ?>
                                                                        ><?= html_escape($akunOption->kode_akun) ?></option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                                <span class="kode-akun-lookup"><i class="fas fa-table"></i></span>
                                                            </div>
                                                            <div class="kode-akun-desc" id="<?= html_escape($akunRow[1]) ?>_desc">-</div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="tab-info-lain" role="tabpanel">
                                            <div class="info-lain-layout">
                                                <div>
                                                    <div class="info-lain-section-title">Dimensi</div>
                                                    <div class="info-lain-grid">
                                                        <div class="info-lain-row">
                                                            <label for="kotak">Kotak :</label>
                                                            <input type="number" class="form-control" id="kotak" name="kotak" min="0">
                                                        </div>

                                                        <div class="info-lain-row">
                                                            <label for="pcs">Pcs :</label>
                                                            <input type="number" class="form-control" id="pcs" name="pcs" min="0">
                                                        </div>

                                                        <div class="info-lain-row">
                                                            <label for="dus">Dus :</label>
                                                            <input type="number" class="form-control" id="dus" name="dus" min="0">
                                                        </div>

                                                        <div class="info-lain-row">
                                                            <label for="berat">Berat :</label>
                                                            <input type="number" step="0.01" class="form-control" id="berat" name="berat" min="0">
                                                            <span class="info-lain-unit">gr</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div>
                                                    <div class="info-lain-section-title">Kubikasi</div>
                                                    <div class="info-lain-grid">
                                                        <div class="info-lain-row">
                                                            <label for="kubikasi">Kubikasi :</label>
                                                            <input type="number" step="0.000001" class="form-control" id="kubikasi" name="kubikasi" min="0" placeholder="0,000000">
                                                            <span class="info-lain-unit">m³</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div>
                                                    <div class="info-lain-section-title">Isi dan Kemasan</div>
                                                    <div class="info-lain-grid info-lain-kemasan">
                                                        <div class="info-lain-row">
                                                            <label for="isi">Isi :</label>
                                                            <input type="number" step="0.01" class="form-control" id="isi" name="isi" min="0">
                                                        </div>

                                                        <div class="info-lain-row">
                                                            <label for="kemasan">Kemasan :</label>
                                                            <input type="number" step="0.01" class="form-control" id="kemasan" name="kemasan" min="0">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="tab-purchasing" role="tabpanel">
                                            <input type="hidden" id="note_barang" name="note_barang" value="">
                                            <input type="hidden" id="notepo" name="notepo" value="">

                                            <div class="purchasing-section-card mb-3">
                                                <div class="purchasing-section-title">
                                                    <i class="fas fa-weight text-primary"></i> Informasi Net Barang
                                                </div>
                                                <div class="purchasing-section-subtitle">
                                                    Isi nilai net sesuai spesifikasi barang. Nilai diisi manual tanpa konversi otomatis.
                                                </div>
                                                <div class="row">
                                                    <?php foreach ([
                                                        'net_gr_ml' => 'Net (gr/ml)',
                                                        'net_pack_btl_kg' => 'Net /Pack -Btl (Kg)',
                                                        'net_box' => 'Net /Box',
                                                        'net_box_kg' => 'Net /Box (Kg)',
                                                    ] as $netField => $netLabel) : ?>
                                                        <div class="col-md-6 col-xl-3 form-group mb-2">
                                                            <label for="<?= $netField ?>"><?= $netLabel ?></label>
                                                            <input type="number" class="form-control purchasing-net-input" id="<?= $netField ?>" name="<?= $netField ?>" min="0" max="999999999.999999" step="0.000001" value="0" <?= !$canPurchasingEdit ? 'disabled' : '' ?>>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="purchasing-card-grid">
                                                <div class="purchasing-section-card">
                                                    <div class="purchasing-section-title">
                                                        <i class="fas fa-boxes text-primary"></i> Note Barang
                                                    </div>
                                                    <div class="purchasing-section-subtitle">
                                                        Pilih status pergerakan stok barang (pilih salah satu atau kosongkan jika normal):
                                                    </div>
                                                    <div class="checklist-btn-group">
                                                        <label class="checklist-option-card" id="card_note_dead_stock" for="chk_note_dead_stock">
                                                            <input type="checkbox" class="note-barang-check" id="chk_note_dead_stock" value="DEAD_STOCK">
                                                            <span><i class="fas fa-ban text-danger mr-1"></i> Dead Stock</span>
                                                        </label>
                                                        <label class="checklist-option-card" id="card_note_slow_moving" for="chk_note_slow_moving">
                                                            <input type="checkbox" class="note-barang-check" id="chk_note_slow_moving" value="SLOW_MOVING">
                                                            <span><i class="fas fa-hourglass-half text-warning mr-1"></i> Slow Moving</span>
                                                        </label>
                                                    </div>
                                                </div>

                                                <div class="purchasing-section-card">
                                                    <div class="purchasing-section-title">
                                                        <i class="fas fa-file-contract text-info"></i> Note PO (`notepo`)
                                                    </div>
                                                    <div class="purchasing-section-subtitle">
                                                        Status kebijakan pemesanan Purchase Order untuk disajikan pada Buffer Stock:
                                                    </div>
                                                    <div class="checklist-btn-group">
                                                        <label class="checklist-option-card" id="card_notepo_sp" for="chk_notepo_sp">
                                                            <input type="checkbox" class="notepo-check" id="chk_notepo_sp" value="SP">
                                                            <span><i class="fas fa-check-circle text-success mr-1"></i> SP (Sesuai PO)</span>
                                                        </label>
                                                        <label class="checklist-option-card" id="card_notepo_tp" for="chk_notepo_tp">
                                                            <input type="checkbox" class="notepo-check" id="chk_notepo_tp" value="TP">
                                                            <span><i class="fas fa-times-circle text-secondary mr-1"></i> TP (Tidak PO)</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>

                                            <?php if (!$canPurchasingEdit) : ?>
                                                <div class="readonly-note mt-3">
                                                    <i class="fas fa-lock mr-1"></i> Tab <strong>Informasi Purchasing</strong> hanya dapat diubah oleh role <strong>Purchasing</strong> dan <strong>Admin</strong>.
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="tab-pane fade" id="tab-logistik" role="tabpanel">
                                            <input type="hidden" id="kategori_logistik" name="kategori_logistik" value="">

                                            <div class="purchasing-section-card">
                                                <div class="purchasing-section-title">
                                                    <i class="fas fa-truck-loading text-teal"></i> Kategori Logistik (ICS Daily Control)
                                                </div>
                                                <div class="purchasing-section-subtitle">
                                                    Pilih kategori perlakuan stok barang untuk aturan perhitungan Qty dan filter sajian data pada modul <strong>ICS Daily Control</strong> (pilih salah satu):
                                                </div>
                                                <div class="checklist-btn-group">
                                                    <label class="checklist-option-card" id="card_katlog_benih" for="chk_katlog_benih">
                                                        <input type="checkbox" class="kategori-logistik-check" id="chk_katlog_benih" value="BENIH">
                                                        <span>
                                                            <i class="fas fa-seedling text-success mr-1"></i> Benih
                                                            <small class="checklist-option-meta">Qty dijumlahkan per Expired Date &amp; No. Lot</small>
                                                        </span>
                                                    </label>
                                                    <label class="checklist-option-card" id="card_katlog_obat_tanpa_lot" for="chk_katlog_obat_tanpa_lot">
                                                        <input type="checkbox" class="kategori-logistik-check" id="chk_katlog_obat_tanpa_lot" value="OBAT_TANPA_LOT">
                                                        <span>
                                                            <i class="fas fa-flask text-primary mr-1"></i> Obat Tanpa Lot
                                                            <small class="checklist-option-meta">Qty dijumlahkan per Expired Date sama (abaikan Lot berbeda)</small>
                                                        </span>
                                                    </label>
                                                    <label class="checklist-option-card" id="card_katlog_obat_dengan_lot" for="chk_katlog_obat_dengan_lot">
                                                        <input type="checkbox" class="kategori-logistik-check" id="chk_katlog_obat_dengan_lot" value="OBAT_DENGAN_LOT">
                                                        <span>
                                                            <i class="fas fa-vials text-purple mr-1" style="color:#7c3aed;"></i> Obat Dengan Lot
                                                            <small class="checklist-option-meta">Qty dijumlahkan per Expired Date &amp; No. Lot</small>
                                                        </span>
                                                    </label>
                                                </div>
                                            </div>

                                            <?php if (!$canLogistikEdit) : ?>
                                                <div class="readonly-note mt-3">
                                                    <i class="fas fa-lock mr-1"></i> Tab <strong>Informasi Logistik</strong> hanya dapat diubah oleh role <strong>Logistik</strong> dan <strong>Admin</strong>.
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="tab-pane fade" id="tab-gambar" role="tabpanel">
                                            <div class="gambar-preview">
                                                <img src="<?= base_url('assets/images/Karisma.png') ?>" alt="Preview Barang">
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="tab-dokumen" role="tabpanel">
                                            <div class="p-3">
                                                <h5><i class="fas fa-file-contract mr-1"></i> Dokumen Izin / Legalisasi Barang</h5>
                                                <p class="text-muted">Unggah dokumen legalisasi untuk barang yang sedang dipilih. Format PDF, JPG, JPEG, atau PNG, maksimal 10 MB.</p>
                                                <div id="masterBarangLegalDocument" class="mb-3 text-muted">Pilih barang untuk melihat dokumen legalisasinya.</div>
                                                <?php if (!empty($access['can_full_edit'])) : ?>
                                                    <button type="button" class="btn btn-outline-primary" id="btnUploadMasterBarangLegal" disabled>
                                                        <i class="fas fa-upload mr-1"></i> Unggah Dokumen Legalisasi
                                                    </button>
                                                    <input type="file" id="masterBarangLegalFile" accept=".pdf,.jpg,.jpeg,.png" hidden>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="action-bar">
                                        <div class="action-left">
                                            <?php if ($canFullEdit) : ?>
                                                <button type="button" class="btn btn-master-secondary" id="btnBaruMasterBarang">Baru</button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline-info btn-sm ml-1" id="btnRiwayatItemMasterBarang" style="display:none;">
                                                <i class="fas fa-history mr-1"></i> Riwayat Barang Ini
                                            </button>
                                        </div>
                                        <div class="action-right">
                                            <button type="button" class="btn btn-secondary mr-2" id="btnBatalMasterBarang">Batal</button>
                                            <?php if ($canInfoLainEdit || $canLogistikEdit) : ?>
                                                <button type="submit" class="btn btn-master-primary" id="btnSimpanMasterBarang">Rekam</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Riwayat Perubahan Master Barang -->
        <div class="modal fade" id="modalRiwayatMasterBarang" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title" id="modalRiwayatMasterBarangTitle">
                            <i class="fas fa-history mr-1"></i> Riwayat Perubahan Master Barang
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap:8px;">
                            <small class="text-muted" id="riwayatMasterBarangSubtitle">Menampilkan log perubahan terbaru (Web ERP &amp; REST API)</small>
                            <?php if ($isStrictAdmin) : ?>
                                <a href="<?= base_url('api_docs#tab-logs') ?>" class="btn btn-xs btn-outline-dark">
                                    <i class="fas fa-external-link-alt mr-1"></i> Buka Log Lengkap di Dokumentasi API
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:145px;">Waktu</th>
                                        <th style="width:90px;">Aksi</th>
                                        <th style="width:75px;">Sumber</th>
                                        <th style="width:130px;">Kode</th>
                                        <th>Nama Barang</th>
                                        <th style="width:190px;">Dilakukan Oleh</th>
                                        <th>Kolom Diubah / Catatan</th>
                                    </tr>
                                </thead>
                                <tbody id="riwayatMasterBarangBody">
                                    <tr><td colspan="7" class="text-center text-muted py-3">Belum ada data log.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal import master barang -->
        <div class="modal fade" id="modalImportCsvMasterBarang" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-file-upload mr-1"></i> Import CSV Master Barang
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formImportCsvMasterBarang" enctype="multipart/form-data">
                        <div class="modal-body">
                            <div class="alert alert-info py-2 small mb-3">
                                <strong>Petunjuk:</strong>
                                <ul class="mb-0 pl-3">
                                    <li>Unduh Template CSV ringkas atau Template Import Detail sebelum menyiapkan data.</li>
                                    <li>Mode update mencocokkan data berdasarkan <code>kode_barang</code>; mode tambah memasukkan barang baru.</li>
                                    <li>Pembaruan hanya berlaku untuk kolom yang diizinkan sesuai hak akses akun.</li>
                                </ul>
                            </div>
                            <div class="form-group">
                                <label for="importCsvMode" class="font-weight-bold">Jenis Import</label>
                                <select id="importCsvMode" class="form-control">
                                    <option value="update">Update barang yang sudah ada</option>
                                    <option value="create">Tambah barang baru</option>
                                </select>
                            </div>
                            <div id="importCsvCreateWarning" class="alert alert-warning py-2 small d-none">Mode tambah hanya membuat barang dengan kode yang belum terdaftar dan wajib mengisi nama_barang.</div>
                            <div class="form-group mb-2">
                                <label for="importCsvFile" class="font-weight-bold">Pilih File CSV (.csv)</label>
                                <input type="file" name="file_csv" id="importCsvFile" class="form-control-file border rounded p-2" accept=".csv" required>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="importCsvIgnoreEmpty" checked>
                                <label class="custom-control-label" for="importCsvIgnoreEmpty">Abaikan sel kosong (kolom yang dikosongkan tidak menimpa data lama)</label>
                            </div>
                            <div id="importCsvResultBox" class="mt-3 d-none">
                                <div id="importCsvResultAlert" class="alert mb-2"></div>
                                <div id="importCsvErrorList" class="alert alert-light border small d-none"></div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <a href="<?= base_url('master_barang/template-csv') ?>" class="btn btn-outline-warning btn-sm">
                                <i class="fas fa-download mr-1"></i> Unduh Template CSV
                            </a>
                            <a href="<?= base_url('master_barang/template-detail-csv') ?>" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-download mr-1"></i> Template Import Detail
                            </a>
                            <div>
                                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                                <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitImportCsv">
                                    <i class="fas fa-upload mr-1"></i> Proses Import &amp; Update
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <footer class="main-footer">
            <strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong>
            All rights reserved.
            <div class="float-right d-none d-sm-inline-block">
                <b>Version</b> 1.0
            </div>
        </footer>

        <aside class="control-sidebar control-sidebar-dark"></aside>
    </div>
</body>
