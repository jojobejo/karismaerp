<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?php echo base_url('assets/images/Karisma.png') ?>" alt="Karisma Logo" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <style>
        .pricelist-page {
            background: #f4f7fb;
            min-height: calc(100vh - 104px);
        }
        .pl-hero-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 65%, #127fad 100%);
            border-radius: 14px;
            padding: 22px 26px;
            color: #ffffff;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
            margin-bottom: 20px;
        }
        .pl-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .pl-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 18px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        .pl-kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #127fad;
        }
        .pl-kpi-card.kpi-emerald::before { background: #10b981; }
        .pl-kpi-card.kpi-indigo::before { background: #4f46e5; }
        .pl-kpi-card.kpi-amber::before { background: #f59e0b; }
        .pl-kpi-card.kpi-rose::before { background: #e11d48; }
        .pl-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.09);
            border-color: #cbd5e1;
        }
        .pl-kpi-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            margin-bottom: 6px;
        }
        .pl-kpi-value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.15;
        }
        .pl-kpi-sub {
            font-size: 12px;
            color: #475569;
            margin-top: 6px;
        }
        .pl-nav-tabs {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px 12px 0 0;
            padding: 10px 14px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .pl-nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #475569;
            font-weight: 700;
            font-size: 13.5px;
            padding: 10px 16px;
            border-radius: 8px 8px 0 0;
            transition: all 0.15s ease;
        }
        .pl-nav-tabs .nav-link:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .pl-nav-tabs .nav-link.active {
            background: #f0f9ff;
            color: #0369a1;
            border-bottom-color: #0284c7;
        }
        .pl-tab-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: none;
            border-radius: 0 0 12px 12px;
            padding: 20px;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
        }
        .supplier-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(275px, 1fr));
            gap: 14px;
        }
        .supplier-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
            transition: all 0.16s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .supplier-card:hover {
            border-color: #0284c7;
            box-shadow: 0 10px 24px rgba(2, 132, 199, 0.1);
            transform: translateY(-2px);
        }
        .supplier-card-code {
            font-size: 11px;
            font-weight: 800;
            color: #0369a1;
            background: #e0f2fe;
            padding: 3px 8px;
            border-radius: 6px;
            display: inline-block;
        }
        .supplier-card-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin: 8px 0 4px;
            line-height: 1.3;
        }
        .grade-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 28px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.3px;
        }
        .grade-A { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .grade-B { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .grade-C { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .grade-0 { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
        .grade-LOW { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .promo-badge {
            background: #ffedd5;
            color: #c2410c;
            border: 1px solid #fdba74;
            font-size: 10.5px;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 6px;
        }
        .table-excel-style thead tr.group-header th {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            text-align: center;
            border-bottom: 2px solid #cbd5e1;
        }
        .table-excel-style thead tr.col-header th {
            font-size: 11px;
            font-weight: 700;
            background: #f8fafc;
            color: #1e293b;
            white-space: nowrap;
            vertical-align: middle;
        }
        .table-excel-style tbody td {
            font-size: 12.5px;
            vertical-align: middle;
        }
        .th-grp-erp { background: #e2e8f0; color: #0f172a; }
        .th-grp-hpp { background: #fef3c7; color: #92400e; }
        .th-grp-sell { background: #dcfce7; color: #166534; }
        .th-grp-prog { background: #ffedd5; color: #9a3412; }
        .th-grp-profit { background: #dbeafe; color: #1e40af; }
        .calc-preview-card {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f8fafc;
            border-radius: 12px;
            padding: 18px;
        }
        .calc-preview-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            border-bottom: 1px dashed rgba(255, 255, 255, 0.14);
            font-size: 13px;
        }
        .calc-preview-row:last-child { border-bottom: none; }
        .active-supplier-banner {
            background: #e0f2fe;
            border: 1px solid #7dd3fc;
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
    </style>

    <div class="content-wrapper pricelist-page">
        <section class="content-header pb-0">
            <div class="container-fluid">
                <div class="pl-hero-header">
                    <div class="row align-items-center">
                        <div class="col-lg-7">
                            <div class="d-flex align-items-center mb-1">
                                <span class="badge badge-warning text-dark font-weight-bold mr-2 px-2 py-1">
                                    <i class="fas fa-user-shield mr-1"></i> KHUSUS SUPER ADMIN
                                </span>
                                <span class="small text-white-50">Terintegrasi Master Barang ERP &amp; Excel Pricelist</span>
                            </div>
                            <h2 class="font-weight-bold mb-1">
                                <i class="fas fa-tags mr-2"></i>Manajemen &amp; Kalkulasi Pricelist Barang
                            </h2>
                            <p class="mb-0 text-white-50 small">
                                Mengelola harga beli HPP (Lama / Baru / Program &amp; Avg LPB), Multi-Tier Harga Jual (Partai / R1 / R2), Potongan Sales Value &amp; Program, serta Grade Profitabilitas A/B/C.
                            </p>
                        </div>
                        <div class="col-lg-5 text-lg-right mt-3 mt-lg-0">
                            <button type="button" class="btn btn-light btn-sm font-weight-bold mr-1 mb-1" id="btnRecalculateAll">
                                <i class="fas fa-sync-alt text-primary mr-1"></i> Hitung Ulang HPP LPB
                            </button>
                            <button type="button" class="btn btn-warning btn-sm font-weight-bold mr-1 mb-1" data-toggle="modal" data-target="#modalSyncExcel">
                                <i class="fas fa-file-excel mr-1"></i> Sync / Upload Excel
                            </button>
                            <a href="<?= base_url('pricelist_online') ?>" class="btn btn-outline-light btn-sm mb-1">
                                <i class="fas fa-globe mr-1"></i> Pricelist Online
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 5 KPI Summary Cards -->
                <div class="pl-kpi-grid" id="plKpiGrid">
                    <div class="pl-kpi-card" data-jump-tab="workspace" data-jump-filter="ALL">
                        <div class="pl-kpi-label"><i class="fas fa-boxes mr-1"></i> Master Barang ERP</div>
                        <div class="pl-kpi-value" id="kpiTotalMaster"><?= number_format($kpi['total_master_barang']) ?></div>
                        <div class="pl-kpi-sub">
                            <strong class="text-primary" id="kpiTotalTerharga"><?= number_format($kpi['total_terharga']) ?></strong> terharga
                            (<span id="kpiPctCoverage"><?= $kpi['pct_coverage'] ?></span>%)
                        </div>
                    </div>
                    <div class="pl-kpi-card kpi-indigo" data-jump-tab="directory">
                        <div class="pl-kpi-label"><i class="fas fa-building mr-1"></i> Direktori Supplier</div>
                        <div class="pl-kpi-value" id="kpiTotalSupplier"><?= number_format($kpi['total_supplier_aktif']) ?></div>
                        <div class="pl-kpi-sub">
                            <strong class="text-indigo" id="kpiExcelSheets"><?= number_format($kpi['total_excel_sheets']) ?></strong> sheet Excel aktif
                        </div>
                    </div>
                    <div class="pl-kpi-card kpi-emerald" data-jump-tab="workspace" data-jump-grade="A">
                        <div class="pl-kpi-label"><i class="fas fa-chart-pie mr-1"></i> Distribusi Grade Margin</div>
                        <div class="pl-kpi-value">
                            <span class="grade-badge grade-A" id="kpiGradeA">A: <?= number_format($kpi['total_grade_a']) ?></span>
                            <span class="grade-badge grade-B" id="kpiGradeB">B: <?= number_format($kpi['total_grade_b']) ?></span>
                        </div>
                        <div class="pl-kpi-sub">
                            <span class="grade-badge grade-C" id="kpiGradeC">C: <?= number_format($kpi['total_grade_c']) ?></span>
                            <span class="grade-badge grade-LOW ml-1" id="kpiGradeLow">&lt;11%: <?= number_format($kpi['total_grade_low']) ?></span>
                        </div>
                    </div>
                    <div class="pl-kpi-card kpi-amber" data-jump-tab="workspace" data-jump-status="PROMO">
                        <div class="pl-kpi-label"><i class="fas fa-percentage mr-1"></i> Program &amp; Sales Value</div>
                        <div class="pl-kpi-value" id="kpiTotalPromo"><?= number_format($kpi['total_promo']) ?></div>
                        <div class="pl-kpi-sub">Item aktif bertanda Promo (<strong>P</strong>)</div>
                    </div>
                    <div class="pl-kpi-card kpi-rose" data-jump-tab="reconciliation">
                        <div class="pl-kpi-label"><i class="fas fa-link mr-1"></i> Rekonsiliasi Excel</div>
                        <div class="pl-kpi-value" id="kpiExcelMatched"><?= number_format($kpi['total_matched']) ?> <span class="small font-weight-normal text-muted">/ <?= number_format($kpi['total_excel_rows']) ?></span></div>
                        <div class="pl-kpi-sub">
                            Suggested: <strong class="text-warning" id="kpiExcelSuggested"><?= number_format($kpi['total_suggested']) ?></strong> |
                            Unmatched: <strong class="text-danger" id="kpiExcelUnmatched"><?= number_format($kpi['total_unmatched']) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="content pb-4">
            <div class="container-fluid">
                <!-- Navigasi 4 Mode Interaktif -->
                <ul class="nav pl-nav-tabs" id="pricelistMainTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-directory-link" data-toggle="tab" href="#tabDirectory" role="tab">
                            <i class="fas fa-th-large mr-1"></i> 1. Direktori Supplier (Menu)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-workspace-link" data-toggle="tab" href="#tabWorkspace" role="tab">
                            <i class="fas fa-calculator mr-1"></i> 2. Workspace Kalkulasi Pricelist
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-catalog-link" data-toggle="tab" href="#tabCatalog" role="tab">
                            <i class="fas fa-book-open mr-1"></i> 3. Katalog Ringkas Sales
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-reconcile-link" data-toggle="tab" href="#tabReconcile" role="tab">
                            <i class="fas fa-file-import mr-1"></i> 4. Rekonsiliasi &amp; Mapping Excel
                            <?php if (($kpi['total_suggested'] + $kpi['total_unmatched']) > 0): ?>
                                <span class="badge badge-danger ml-1" id="badgeUnmatchedTab"><?= number_format($kpi['total_suggested'] + $kpi['total_unmatched']) ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>

                <div class="tab-content pl-tab-panel">
                    <!-- TAB 1: DIREKTORI SUPPLIER -->
                    <div class="tab-pane fade show active" id="tabDirectory" role="tabpanel">
                        <div class="row mb-3 align-items-end">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Cari Nama / Kode Perusahaan</label>
                                <div class="input-group input-group-sm">
                                    <div class="input-group-prepend"><span class="input-group-text bg-white"><i class="fas fa-search"></i></span></div>
                                    <input type="text" id="dirSearch" class="form-control" placeholder="Ketik nama supplier (misal: Advansia, Bayer, Syngenta)...">
                                </div>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Kelompok Barang</label>
                                <select id="dirKelompok" class="form-control form-control-sm">
                                    <option value="">-- Semua Kelompok --</option>
                                    <?php foreach ($filters['kelompok_barang'] as $kb): ?>
                                        <option value="<?= html_escape($kb) ?>"><?= html_escape($kb) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Kelengkapan Harga</label>
                                <select id="dirPriceFilter" class="form-control form-control-sm">
                                    <option value="">Semua Supplier</option>
                                    <option value="WITH_PRICE">Sudah Memiliki Pricelist</option>
                                    <option value="NO_PRICE">Belum Memiliki Pricelist</option>
                                </select>
                            </div>
                            <div class="col-md-2 text-right">
                                <button type="button" class="btn btn-primary btn-sm btn-block" id="btnDirRefresh">
                                    <i class="fas fa-filter mr-1"></i> Filter Grid
                                </button>
                            </div>
                        </div>

                        <div id="supplierGridContainer" class="supplier-grid">
                            <div class="text-center text-muted py-5 w-100">
                                <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                                <div>Memuat direktori supplier...</div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: WORKSPACE KALKULASI PRICELIST (ADMIN FULL ENGINE) -->
                    <div class="tab-pane fade" id="tabWorkspace" role="tabpanel">
                        <div class="active-supplier-banner d-none" id="activeSupplierBanner">
                            <div>
                                <span class="badge badge-primary mr-2">FILTER SUPPLIER AKTIF</span>
                                <strong id="activeSupplierLabel" class="text-dark"></strong>
                            </div>
                            <div>
                                <button type="button" class="btn btn-xs btn-outline-dark mr-1" id="btnPrintSupplierCatalog">
                                    <i class="fas fa-print mr-1"></i> Cetak Katalog Supplier Ini
                                </button>
                                <button type="button" class="btn btn-xs btn-danger" id="btnResetSupplierFilter">
                                    <i class="fas fa-times mr-1"></i> Tampilkan Semua Supplier
                                </button>
                            </div>
                        </div>

                        <div class="card border mb-3 bg-light">
                            <div class="card-body py-2 px-3">
                                <div class="row align-items-end">
                                    <div class="col-lg-3 col-md-6 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Supplier</label>
                                        <select id="wsFilterSupplier" class="form-control form-control-sm select2-basic" style="width:100%;">
                                            <option value="">-- Semua Supplier (<?= count($filters['suppliers']) ?>) --</option>
                                            <?php foreach ($filters['suppliers'] as $sp): ?>
                                                <option value="<?= html_escape($sp['kd_suplier']) ?>">
                                                    <?= html_escape($sp['nama_suplier']) ?> (<?= (int)$sp['total_barang'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-6 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Kelompok Barang</label>
                                        <select id="wsFilterKelompok" class="form-control form-control-sm">
                                            <option value="">-- Semua --</option>
                                            <?php foreach ($filters['kelompok_barang'] as $kb): ?>
                                                <option value="<?= html_escape($kb) ?>"><?= html_escape($kb) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-4 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Kategori Grade</label>
                                        <select id="wsFilterGrade" class="form-control form-control-sm">
                                            <option value="">-- Semua Grade --</option>
                                            <option value="A">Grade A (&ge; 21%)</option>
                                            <option value="B">Grade B (16% - 20%)</option>
                                            <option value="C">Grade C (11% - 15%)</option>
                                            <option value="LOW">Di Bawah 11% (0)</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-4 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Status Harga</label>
                                        <select id="wsFilterPriceStatus" class="form-control form-control-sm">
                                            <option value="">Semua Barang ERP</option>
                                            <option value="WITH_PRICE">Sudah Ada Harga</option>
                                            <option value="NO_PRICE">Belum Ada Harga</option>
                                            <option value="PROMO">Item Program / Promo (P)</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-4 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Cari Kode / Nama / Bahan Aktif</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" id="wsSearchKeyword" class="form-control" placeholder="Cari barang...">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-primary" id="btnWsApply"><i class="fas fa-search"></i></button>
                                                <button type="button" class="btn btn-outline-success" id="btnExportAdminCsv" title="Export CSV Admin"><i class="fas fa-file-csv"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-excel-style w-100" id="tbWorkspacePricelist">
                                <thead>
                                    <tr class="group-header">
                                        <th colspan="4" class="th-grp-erp">Identitas Master Barang ERP &amp; Packing</th>
                                        <th colspan="4" class="th-grp-hpp">HPP From Company &amp; LPB (Rp)</th>
                                        <th colspan="3" class="th-grp-sell">Harga Jual Karisma (Rp)</th>
                                        <th colspan="3" class="th-grp-prog">Potongan Sales &amp; Program</th>
                                        <th colspan="4" class="th-grp-profit">Profitabilitas &amp; Aksi</th>
                                    </tr>
                                    <tr class="col-header">
                                        <th class="text-center" width="35">No</th>
                                        <th>Kode &amp; Nama Barang</th>
                                        <th>Supplier &amp; Bahan Aktif</th>
                                        <th class="text-center">Packing / Box</th>
                                        <th class="text-right">HPP Lama</th>
                                        <th class="text-right">HPP Baru</th>
                                        <th class="text-right">HPP Prog</th>
                                        <th class="text-right">HPP LPB</th>
                                        <th class="text-right">Partai (O)</th>
                                        <th class="text-right">R1 / Qty (P)</th>
                                        <th class="text-right">R2 / Kios (Q)</th>
                                        <th class="text-right">Sales Val</th>
                                        <th class="text-right">Prog 1</th>
                                        <th class="text-right">Prog 2</th>
                                        <th class="text-center">Kat</th>
                                        <th class="text-right">Net Price</th>
                                        <th class="text-right">Laba / Rugi</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 3: MODE KATALOG RINGKAS SALES (TANPA HPP & LABA/RUGI) -->
                    <div class="tab-pane fade" id="tabCatalog" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                            <div>
                                <h5 class="font-weight-bold text-dark mb-0">
                                    <i class="fas fa-book-open text-success mr-2"></i>Katalog Harga Jual Ringkas (Adaptasi Kolom AC–AI Excel)
                                </h5>
                                <small class="text-muted">Menampilkan hanya item berharga tanpa kolom sensitif HPP &amp; Laba/Rugi. Sinkron dengan filter Workspace saat ini.</small>
                            </div>
                            <div>
                                <button type="button" class="btn btn-outline-primary btn-sm mr-1" id="btnPrintSalesCatalog">
                                    <i class="fas fa-print mr-1"></i> Cetak / Save PDF
                                </button>
                                <button type="button" class="btn btn-success btn-sm" id="btnExportSalesCsv">
                                    <i class="fas fa-file-excel mr-1"></i> Export CSV Katalog
                                </button>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <select id="catFilterSupplier" class="form-control form-control-sm select2-basic" style="width:100%;">
                                    <option value="">-- Semua Supplier --</option>
                                    <?php foreach ($filters['suppliers'] as $sp): ?>
                                        <option value="<?= html_escape($sp['kd_suplier']) ?>"><?= html_escape($sp['nama_suplier']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <select id="catFilterPromo" class="form-control form-control-sm">
                                    <option value="WITH_PRICE">Semua Item Berharga</option>
                                    <option value="PROMO">Hanya Item Promo (P)</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <div class="input-group input-group-sm">
                                    <input type="text" id="catSearchKeyword" class="form-control" placeholder="Cari produk atau bahan aktif di katalog...">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-primary" id="btnCatApply"><i class="fas fa-search mr-1"></i> Cari</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-sm w-100" id="tbSalesCatalog">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th class="text-center" width="40">No</th>
                                        <th>Kode Barang</th>
                                        <th>Nama Produk &amp; Bahan Aktif</th>
                                        <th>Supplier</th>
                                        <th class="text-center">Per Box</th>
                                        <th class="text-center">Kemasan</th>
                                        <th class="text-right">Harga Jual (R1)</th>
                                        <th class="text-right">Harga Kios (R2)</th>
                                        <th class="text-center">Sales Val / Prog</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 4: REKONSILIASI & MAPPING EXCEL -->
                    <div class="tab-pane fade" id="tabReconcile" role="tabpanel">
                        <div class="alert alert-info border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <div>
                                <i class="fas fa-info-circle mr-2"></i>
                                <strong>Rekonsiliasi Data Excel (<code>pricelistexcel.xls.xlsx</code>):</strong>
                                Baris berstatus <span class="badge badge-warning">SUGGESTED</span> memiliki rekomendasi pasangan otomatis di Master Barang ERP, sedangkan <span class="badge badge-danger">UNMATCHED</span> dapat Anda tautkan manual ke <code>kode_barang</code> di <code>tbpo_barang</code>.
                            </div>
                            <div class="mt-2 mt-md-0">
                                <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnApplyAllSuggested">
                                    <i class="fas fa-check-double mr-1"></i> Setujui Semua Suggested
                                </button>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Sheet Excel</label>
                                <select id="recFilterSheet" class="form-control form-control-sm select2-basic" style="width:100%;">
                                    <option value="">-- Semua Sheet (<?= count($filters['excel_sheets']) ?>) --</option>
                                    <?php foreach ($filters['excel_sheets'] as $sh): ?>
                                        <option value="<?= html_escape($sh['sheet_name']) ?>">
                                            <?= html_escape($sh['sheet_name']) ?> (<?= (int)$sh['total_rows'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Status Pencocokan</label>
                                <select id="recFilterStatus" class="form-control form-control-sm">
                                    <option value="">-- Semua Status --</option>
                                    <option value="SUGGESTED" selected>SUGGESTED (Perlu Konfirmasi)</option>
                                    <option value="UNMATCHED">UNMATCHED (Belum Terhubung)</option>
                                    <option value="MATCHED">MATCHED (Sudah Terhubung)</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Cari Nama Barang Excel / ERP</label>
                                <input type="text" id="recSearchKeyword" class="form-control form-control-sm" placeholder="Ketik kata kunci produk...">
                            </div>
                            <div class="col-md-2">
                                <label class="small font-weight-bold text-muted mb-1 d-block">&nbsp;</label>
                                <button type="button" class="btn btn-primary btn-sm btn-block" id="btnRecApplyFilter">
                                    <i class="fas fa-filter mr-1"></i> Terapkan
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm w-100" id="tbReconcileStaging">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="110">Sheet / Baris</th>
                                        <th width="230">Produk di Excel</th>
                                        <th width="120">Packing Excel</th>
                                        <th width="150" class="text-right">Harga Excel (HPP / R1)</th>
                                        <th width="100" class="text-center">Skor &amp; Status</th>
                                        <th width="310">Pasangan Master Barang ERP (<code>tbpo_barang</code>)</th>
                                        <th width="100" class="text-center">Aksi</th>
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
        <strong>Copyright &copy; 2022–<?= date('Y') ?> <a href="https://kiu.co.id">PT. KARISMA INDOARGO UNIVERSAL</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block"><b>Modul Pricelist</b> v2.0</div>
    </footer>
</div>

<!-- MODAL LIVE PRICING CALCULATOR -->
<div class="modal fade" id="modalCalculator" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-dark text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-calculator text-warning mr-2"></i>Kalkulator Pricelist &amp; Margin (Rumus Excel Karisma)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formSavePricelistItem">
                <div class="modal-body p-4">
                    <input type="hidden" id="calcKdBarang" name="kd_barang">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="bg-light border rounded p-3 mb-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="badge badge-primary" id="calcBadgeKode"></span>
                                        <span class="badge badge-secondary ml-1" id="calcBadgeSupplier"></span>
                                        <h5 class="font-weight-bold text-dark mt-1 mb-0" id="calcNamaBarang"></h5>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-md-5">
                                        <label class="small font-weight-bold text-muted mb-1">Bahan Aktif</label>
                                        <input type="text" class="form-control form-control-sm" id="calcBahanAktif" name="bahan_aktif">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small font-weight-bold text-muted mb-1">Isi Per Box</label>
                                        <input type="number" step="0.01" class="form-control form-control-sm" id="calcVolumeBox" name="volume_per_box">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="small font-weight-bold text-muted mb-1">Ukuran Kemasan</label>
                                        <input type="text" class="form-control form-control-sm" id="calcUkuranKemasan" name="ukuran_kemasan" placeholder="misal: 100 ml / 1 kg">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="card border h-100 mb-0">
                                        <div class="card-header bg-warning py-1 px-3 font-weight-bold small text-dark">1. HPP From Company</div>
                                        <div class="card-body p-2">
                                            <div class="form-group mb-2">
                                                <label class="small mb-0">HPP Lama (Rp)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcHppLama" name="hpp_lama">
                                            </div>
                                            <div class="form-group mb-2">
                                                <label class="small mb-0 font-weight-bold">HPP Baru (Rp)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcHppBaru" name="hpp_baru">
                                            </div>
                                            <div class="form-group mb-2">
                                                <label class="small mb-0 text-primary font-weight-bold">HPP Program (Rp)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcHppProg" name="hpp_prog">
                                            </div>
                                            <div class="small text-muted">
                                                HPP Avg LPB ERP: <strong id="calcHppLpbInfo" class="text-dark">Rp 0</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <div class="card border h-100 mb-0">
                                        <div class="card-header bg-success text-white py-1 px-3 font-weight-bold small">2. Harga Jual Karisma</div>
                                        <div class="card-body p-2">
                                            <div class="form-group mb-2">
                                                <label class="small mb-0">Harga Partai / Utama (O)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcHargaPartai" name="harga_partai">
                                            </div>
                                            <div class="form-group mb-2">
                                                <label class="small mb-0 font-weight-bold text-success">Harga R1 / Quantity (P)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger border-success" id="calcHargaR1" name="harga_r1">
                                            </div>
                                            <div class="form-group mb-0">
                                                <label class="small mb-0">Harga R2 / Kios (Q)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcHargaR2" name="harga_r2">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <div class="card border h-100 mb-0">
                                        <div class="card-header bg-info text-white py-1 px-3 font-weight-bold small">3. Potongan Sales &amp; Program</div>
                                        <div class="card-body p-2">
                                            <div class="form-row mb-2">
                                                <div class="col-5">
                                                    <label class="small mb-0">Sales Val %</label>
                                                    <input type="number" step="0.01" class="form-control form-control-sm calc-trigger" id="calcSvPct" name="sales_value_pct">
                                                </div>
                                                <div class="col-7">
                                                    <label class="small mb-0">Sales Val (Rp)</label>
                                                    <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcSvRp" name="sales_value_rp">
                                                </div>
                                            </div>
                                            <div class="form-row mb-2">
                                                <div class="col-5">
                                                    <label class="small mb-0">Prog 1 %</label>
                                                    <input type="number" step="0.01" class="form-control form-control-sm calc-trigger" id="calcProg1Pct" name="prog1_pct">
                                                </div>
                                                <div class="col-7">
                                                    <label class="small mb-0">Prog 1 (Rp)</label>
                                                    <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcProg1Rp" name="prog1_rp">
                                                </div>
                                            </div>
                                            <div class="form-group mb-0">
                                                <label class="small mb-0">Program 2 Nominal (Rp)</label>
                                                <input type="number" step="1" class="form-control form-control-sm calc-trigger" id="calcProg2Rp" name="prog2_rp">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <label class="small font-weight-bold text-muted mb-1">Tanggal Berlaku</label>
                                    <input type="text" class="form-control form-control-sm" id="calcTglBerlaku" name="tgl_berlaku_text" placeholder="Contoh: Nov 2026">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-weight-bold text-muted mb-1">Keterangan Diskon / Bonus</label>
                                    <input type="text" class="form-control form-control-sm" id="calcKeterangan" name="keterangan" placeholder="Contoh: DD 3% + Bonus">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-weight-bold text-muted mb-1">Catatan Perubahan (Audit)</label>
                                    <input type="text" class="form-control form-control-sm" id="calcAlasan" name="alasan_perubahan" placeholder="Alasan update harga...">
                                </div>
                            </div>
                        </div>

                        <!-- Panel Simulasi Real-time Rumus Excel -->
                        <div class="col-lg-4 mt-3 mt-lg-0">
                            <div class="calc-preview-card h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-uppercase small font-weight-bold text-info">Simulasi Real-Time</span>
                                        <span id="prevGradeBadge" class="grade-badge grade-0">Grade 0</span>
                                    </div>
                                    <div class="calc-preview-row">
                                        <span class="text-white-50">HPP Aktif Dipakai:</span>
                                        <strong id="prevHppAktif">Rp 0</strong>
                                    </div>
                                    <div class="calc-preview-row">
                                        <span class="text-white-50">Basis Harga Jual:</span>
                                        <strong id="prevBaseSell">Rp 0</strong>
                                    </div>
                                    <div class="calc-preview-row">
                                        <span class="text-white-50">Total Potongan (SV+P1+P2):</span>
                                        <strong class="text-warning" id="prevTotalPot">- Rp 0</strong>
                                    </div>
                                    <div class="calc-preview-row">
                                        <span class="font-weight-bold">Net Price (Rp):</span>
                                        <strong class="h5 mb-0 text-info" id="prevNetPrice">Rp 0</strong>
                                    </div>
                                    <div class="calc-preview-row">
                                        <span class="font-weight-bold">Laba / Rugi (Rp):</span>
                                        <strong class="h5 mb-0 text-success" id="prevLabaRp">Rp 0</strong>
                                    </div>
                                    <div class="calc-preview-row">
                                        <span class="font-weight-bold">Persentase Margin (%):</span>
                                        <strong class="h4 mb-0 text-warning" id="prevLabaPct">0%</strong>
                                    </div>
                                    <div class="mt-3 p-2 rounded" style="background: rgba(255,255,255,0.06); font-size: 11px;">
                                        <strong>Standar Kategori Excel:</strong><br>
                                        • <strong>A</strong>: Margin &ge; 21%<br>
                                        • <strong>B</strong>: Margin 16% – 20.99%<br>
                                        • <strong>C</strong>: Margin 11% – 15.99%<br>
                                        • <strong>0</strong>: Margin &lt; 11%
                                    </div>
                                </div>

                                <div class="mt-3 pt-2 border-top border-secondary text-right">
                                    <button type="button" class="btn btn-outline-light btn-sm mr-1" data-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success btn-sm font-weight-bold px-3">
                                        <i class="fas fa-save mr-1"></i> Simpan Pricelist
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HISTORI PERUBAHAN HARGA -->
<div class="modal fade" id="modalHistory" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-dark text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-history mr-2"></i>Histori Perubahan Harga: <span id="histTitleCode"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm small mb-0" id="tbHistoryModal">
                        <thead class="thead-dark">
                            <tr>
                                <th>Waktu</th>
                                <th class="text-right">HPP Baru (Sebelum &rarr; Sesudah)</th>
                                <th class="text-right">Harga R1 (Sebelum &rarr; Sesudah)</th>
                                <th class="text-right">Net Price</th>
                                <th class="text-center">Margin &amp; Grade</th>
                                <th>Alasan</th>
                                <th>User</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL SYNC / UPLOAD EXCEL -->
<div class="modal fade" id="modalSyncExcel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-warning text-dark border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-file-excel mr-2"></i>Sinkronisasi / Upload File Excel Pricelist</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formSyncExcel" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <p class="small text-muted">
                        Pilih file <code>.xlsx</code> baru untuk diperbarui ke tabel staging dan dicocokkan otomatis dengan <code>tbpo_barang</code>, atau biarkan kosong untuk memproses ulang file default <code>pricelistexcel.xls.xlsx</code>.
                    </p>
                    <div class="form-group">
                        <label class="small font-weight-bold">File Excel Pricelist (.xlsx) — Opsional</label>
                        <input type="file" name="excel_file" id="inputExcelFile" class="form-control-file" accept=".xlsx,.xlsm">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold" id="btnSubmitSyncExcel">
                        <i class="fas fa-play mr-1"></i> Jalankan Sinkronisasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var baseUrl = '<?= base_url() ?>';
    var tbWorkspace = null;
    var tbCatalog = null;
    var tbReconcile = null;
    var currentHppLpb = 0;

    function fmtRp(val) {
        var n = parseFloat(val || 0);
        if (!n) return '<span class="text-muted">-</span>';
        return 'Rp ' + n.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }

    function fmtRpPlain(val) {
        var n = parseFloat(val || 0);
        return 'Rp ' + n.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }

    function escHtml(str) {
        return $('<div>').text(str == null ? '' : String(str)).html();
    }

    function gradeBadgeHtml(kat, hasPrice) {
        if (!hasPrice) return '<span class="grade-badge grade-0">-</span>';
        if (kat === 'A') return '<span class="grade-badge grade-A">A</span>';
        if (kat === 'B') return '<span class="grade-badge grade-B">B</span>';
        if (kat === 'C') return '<span class="grade-badge grade-C">C</span>';
        return '<span class="grade-badge grade-LOW">0</span>';
    }

    if ($.fn.select2) {
        $('.select2-basic').select2({ theme: 'bootstrap4', width: '100%' });
    }

    // 1. Muat Direktori Supplier (Tab 1)
    function loadSupplierDirectory() {
        var $grid = $('#supplierGridContainer');
        $grid.html('<div class="text-center text-muted py-5 w-100"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Memuat direktori supplier...</div></div>');

        $.get(baseUrl + 'pricelist/supplier_directory', {
            search: $('#dirSearch').val(),
            kelompok_barang: $('#dirKelompok').val(),
            price_filter: $('#dirPriceFilter').val()
        }, function (res) {
            if (!res.success || !res.data || res.data.length === 0) {
                $grid.html('<div class="alert alert-light border text-center w-100">Tidak ada supplier yang sesuai dengan filter.</div>');
                return;
            }
            var html = '';
            res.data.forEach(function (sp) {
                var total = parseInt(sp.total_items || 0, 10);
                var priced = parseInt(sp.priced_items || 0, 10);
                var pct = total > 0 ? Math.round((priced / total) * 100) : 0;
                var avgMargin = sp.avg_margin_pct ? parseFloat(sp.avg_margin_pct).toFixed(1) + '%' : '-';
                html +=
                    '<div class="supplier-card">' +
                        '<div>' +
                            '<div class="d-flex justify-content-between align-items-center">' +
                                '<span class="supplier-card-code">' + escHtml(sp.kd_suplier) + '</span>' +
                                '<span class="small font-weight-bold text-muted">' + priced + ' / ' + total + ' item</span>' +
                            '</div>' +
                            '<div class="supplier-card-title">' + escHtml(sp.nama_suplier) + '</div>' +
                            '<div class="small text-muted mb-2">' + escHtml(sp.kelompok_list || 'Umum') + '</div>' +
                            '<div class="progress mb-2" style="height: 6px; border-radius: 99px;">' +
                                '<div class="progress-bar bg-info" style="width: ' + pct + '%"></div>' +
                            '</div>' +
                            '<div class="d-flex flex-wrap gap-1 mb-3">' +
                                '<span class="grade-badge grade-A mr-1">A: ' + (sp.grade_a || 0) + '</span>' +
                                '<span class="grade-badge grade-B mr-1">B: ' + (sp.grade_b || 0) + '</span>' +
                                '<span class="grade-badge grade-C mr-1">C: ' + (sp.grade_c || 0) + '</span>' +
                                '<span class="badge badge-light border ml-auto">Avg Margin: ' + avgMargin + '</span>' +
                            '</div>' +
                        '</div>' +
                        '<button type="button" class="btn btn-sm btn-outline-primary btn-block font-weight-bold btn-open-supplier" data-kd="' + escHtml(sp.kd_suplier) + '" data-nama="' + escHtml(sp.nama_suplier) + '">' +
                            '<i class="fas fa-folder-open mr-1"></i> Buka Pricelist Supplier' +
                        '</button>' +
                    '</div>';
            });
            $grid.html(html);
        }, 'json');
    }

    loadSupplierDirectory();
    $('#btnDirRefresh').on('click', loadSupplierDirectory);
    $('#dirSearch').on('keyup', function (e) { if (e.key === 'Enter') loadSupplierDirectory(); });
    $('#dirKelompok, #dirPriceFilter').on('change', loadSupplierDirectory);

    // Klik kartu supplier -> pindah ke Tab Workspace dengan filter supplier tersebut
    $(document).on('click', '.btn-open-supplier', function () {
        var kd = $(this).data('kd');
        var nama = $(this).data('nama');
        $('#wsFilterSupplier').val(kd).trigger('change.select2');
        $('#activeSupplierLabel').text(kd + ' — ' + nama);
        $('#activeSupplierBanner').removeClass('d-none');
        $('#tab-workspace-link').tab('show');
        initOrReloadWorkspace();
    });

    $('#btnResetSupplierFilter').on('click', function () {
        $('#wsFilterSupplier').val('').trigger('change.select2');
        $('#activeSupplierBanner').addClass('d-none');
        initOrReloadWorkspace();
    });

    // 2. Workspace Kalkulasi Pricelist (Tab 2)
    function initOrReloadWorkspace() {
        if (tbWorkspace) {
            tbWorkspace.ajax.reload();
            return;
        }
        tbWorkspace = $('#tbWorkspacePricelist').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            order: [[1, 'asc']],
            ajax: {
                url: baseUrl + 'pricelist/data',
                type: 'POST',
                data: function (d) {
                    d.kd_suplier = $('#wsFilterSupplier').val();
                    d.kelompok_barang = $('#wsFilterKelompok').val();
                    d.kategori_margin = $('#wsFilterGrade').val();
                    d.price_status = $('#wsFilterPriceStatus').val();
                    d.keyword = $('#wsSearchKeyword').val();
                }
            },
            columns: [
                { data: null, orderable: false, className: 'text-center', render: function (d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } },
                {
                    data: 'nama_barang',
                    render: function (d, t, r) {
                        var promo = r.flag_promo === 'P' ? ' <span class="promo-badge ml-1">PROMO</span>' : '';
                        var sheet = r.excel_sheet_source ? ' <span class="badge badge-light border text-muted ml-1">Excel: ' + escHtml(r.excel_sheet_source) + '</span>' : '';
                        return '<div><strong class="text-primary">' + escHtml(r.kd_barang) + '</strong>' + promo + sheet + '<br>' +
                               '<span class="font-weight-bold text-dark">' + escHtml(r.nama_barang) + '</span></div>';
                    }
                },
                {
                    data: 'nama_suplier',
                    render: function (d, t, r) {
                        return '<div class="small font-weight-bold text-dark">' + escHtml(r.nama_suplier) + '</div>' +
                               '<div class="small text-muted">' + escHtml(r.bahan_aktif || r.kelompok_barang || '-') + '</div>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-center',
                    render: function (d, t, r) {
                        var box = parseFloat(r.volume_per_box || 0);
                        return '<div class="small font-weight-bold">' + (box > 0 ? box + ' / box' : '-') + '</div>' +
                               '<div class="small text-muted">' + escHtml(r.ukuran_kemasan || r.satuan) + '</div>';
                    }
                },
                { data: 'hpp_lama', orderable: false, className: 'text-right', render: function (v) { return fmtRp(v); } },
                { data: 'hpp_baru', orderable: false, className: 'text-right font-weight-bold', render: function (v) { return fmtRp(v); } },
                { data: 'hpp_prog', orderable: false, className: 'text-right text-primary', render: function (v) { return fmtRp(v); } },
                { data: 'hpp_avg_lpb', className: 'text-right text-info', render: function (v) { return fmtRp(v); } },
                { data: 'harga_partai', orderable: false, className: 'text-right', render: function (v) { return fmtRp(v); } },
                { data: 'harga_r1', className: 'text-right font-weight-bold text-success', render: function (v) { return fmtRp(v); } },
                { data: 'harga_r2', orderable: false, className: 'text-right', render: function (v) { return fmtRp(v); } },
                {
                    data: null,
                    orderable: false,
                    className: 'text-right',
                    render: function (d, t, r) {
                        var pct = parseFloat(r.sales_value_pct || 0);
                        var rp = parseFloat(r.sales_value_rp || 0);
                        if (!pct && !rp) return '<span class="text-muted">-</span>';
                        return (pct ? '<div class="small text-muted">' + pct + '%</div>' : '') + '<div>' + fmtRp(rp) + '</div>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-right',
                    render: function (d, t, r) {
                        var pct = parseFloat(r.prog1_pct || 0);
                        var rp = parseFloat(r.prog1_rp || 0);
                        if (!pct && !rp) return '<span class="text-muted">-</span>';
                        return (pct ? '<div class="small text-muted">' + pct + '%</div>' : '') + '<div>' + fmtRp(rp) + '</div>';
                    }
                },
                { data: 'prog2_rp', orderable: false, className: 'text-right', render: function (v) { return fmtRp(v); } },
                {
                    data: 'kategori_margin',
                    orderable: false,
                    className: 'text-center',
                    render: function (v, t, r) {
                        var hasPrice = (parseFloat(r.harga_r1) > 0 || parseFloat(r.harga_r2) > 0 || parseFloat(r.harga_partai) > 0);
                        return gradeBadgeHtml(v, hasPrice);
                    }
                },
                { data: 'net_price', className: 'text-right font-weight-bold text-primary', render: function (v) { return fmtRp(v); } },
                {
                    data: 'laba_rugi_pct',
                    className: 'text-right',
                    render: function (v, t, r) {
                        var rp = parseFloat(r.laba_rugi_rp || 0);
                        var pct = parseFloat(r.laba_rugi_pct || 0);
                        if (!rp && !pct) return '<span class="text-muted">-</span>';
                        var cls = rp >= 0 ? 'text-success' : 'text-danger';
                        return '<div class="font-weight-bold ' + cls + '">' + fmtRpPlain(rp) + '</div>' +
                               '<div class="small font-weight-bold">' + pct.toFixed(2) + '%</div>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    className: 'text-center',
                    render: function (d, t, r) {
                        var encoded = encodeURIComponent(JSON.stringify(r));
                        return '<div class="btn-group btn-group-xs">' +
                               '<button type="button" class="btn btn-xs btn-primary btn-open-calc" data-item="' + encoded + '" title="Edit Kalkulator Pricelist"><i class="fas fa-edit"></i></button>' +
                               '<button type="button" class="btn btn-xs btn-outline-secondary btn-view-history" data-kd="' + escHtml(r.kd_barang) + '" title="Histori Harga"><i class="fas fa-history"></i></button>' +
                               '</div>';
                    }
                }
            ],
            dom: 'rtip'
        });
    }

    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var target = $(e.target).attr('href');
        if (target === '#tabWorkspace') {
            initOrReloadWorkspace();
        } else if (target === '#tabCatalog') {
            initOrReloadCatalog();
        } else if (target === '#tabReconcile') {
            initOrReloadReconcile();
        }
    });

    $('#btnWsApply').on('click', initOrReloadWorkspace);
    $('#wsFilterSupplier, #wsFilterKelompok, #wsFilterGrade, #wsFilterPriceStatus').on('change', function () {
        if ($('#wsFilterSupplier').val() === '') {
            $('#activeSupplierBanner').addClass('d-none');
        }
        initOrReloadWorkspace();
    });
    $('#wsSearchKeyword').on('keyup', function (e) { if (e.key === 'Enter') initOrReloadWorkspace(); });

    // Klik KPI card untuk lompat ke tab & filter terkait
    $('.pl-kpi-card').on('click', function () {
        var tab = $(this).data('jump-tab');
        if (tab === 'directory') {
            $('#tab-directory-link').tab('show');
        } else if (tab === 'reconciliation') {
            $('#tab-reconcile-link').tab('show');
        } else if (tab === 'workspace') {
            var grade = $(this).data('jump-grade') || '';
            var st = $(this).data('jump-status') || '';
            $('#wsFilterGrade').val(grade);
            $('#wsFilterPriceStatus').val(st);
            $('#tab-workspace-link').tab('show');
            initOrReloadWorkspace();
        }
    });

    // 3. Mode Katalog Sales (Tab 3)
    function initOrReloadCatalog() {
        if (tbCatalog) {
            tbCatalog.ajax.reload();
            return;
        }
        tbCatalog = $('#tbSalesCatalog').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            ajax: {
                url: baseUrl + 'pricelist/data',
                type: 'POST',
                data: function (d) {
                    d.kd_suplier = $('#catFilterSupplier').val();
                    d.price_status = $('#catFilterPromo').val() || 'WITH_PRICE';
                    d.keyword = $('#catSearchKeyword').val();
                }
            },
            columns: [
                { data: null, orderable: false, className: 'text-center', render: function (d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } },
                { data: 'kd_barang', render: function (v) { return '<strong class="text-primary">' + escHtml(v) + '</strong>'; } },
                {
                    data: 'nama_barang',
                    render: function (d, t, r) {
                        return '<div class="font-weight-bold">' + escHtml(r.nama_barang) + '</div>' +
                               '<div class="small text-muted">' + escHtml(r.bahan_aktif || '-') + '</div>';
                    }
                },
                { data: 'nama_suplier' },
                { data: 'volume_per_box', className: 'text-center', render: function (v) { return parseFloat(v) > 0 ? v : '-'; } },
                { data: 'ukuran_kemasan', className: 'text-center', render: function (v) { return escHtml(v || '-'); } },
                { data: 'harga_r1', className: 'text-right font-weight-bold text-success', render: function (v) { return fmtRp(v); } },
                { data: 'harga_r2', className: 'text-right', render: function (v) { return fmtRp(v); } },
                {
                    data: 'flag_promo',
                    className: 'text-center',
                    render: function (v) { return v === 'P' ? '<span class="promo-badge">P (PROMO)</span>' : '<span class="text-muted">-</span>'; }
                },
                { data: 'keterangan', render: function (v) { return escHtml(v || '-'); } }
            ],
            dom: 'rtip'
        });
    }

    $('#btnCatApply').on('click', initOrReloadCatalog);
    $('#catFilterSupplier, #catFilterPromo').on('change', initOrReloadCatalog);
    $('#catSearchKeyword').on('keyup', function (e) { if (e.key === 'Enter') initOrReloadCatalog(); });

    function openCatalogExport(mode, format) {
        var params = $.param({
            mode: mode,
            format: format,
            kd_suplier: mode === 'admin' ? $('#wsFilterSupplier').val() : $('#catFilterSupplier').val(),
            kelompok_barang: mode === 'admin' ? $('#wsFilterKelompok').val() : '',
            kategori_margin: mode === 'admin' ? $('#wsFilterGrade').val() : '',
            price_status: mode === 'admin' ? $('#wsFilterPriceStatus').val() : ($('#catFilterPromo').val() || 'WITH_PRICE'),
            keyword: mode === 'admin' ? $('#wsSearchKeyword').val() : $('#catSearchKeyword').val()
        });
        window.open(baseUrl + 'pricelist/export_catalog?' + params, '_blank');
    }

    $('#btnPrintSupplierCatalog').on('click', function () { openCatalogExport('admin', 'print'); });
    $('#btnExportAdminCsv').on('click', function () { openCatalogExport('admin', 'csv'); });
    $('#btnPrintSalesCatalog').on('click', function () { openCatalogExport('sales', 'print'); });
    $('#btnExportSalesCsv').on('click', function () { openCatalogExport('sales', 'csv'); });

    // 4. Rekonsiliasi & Mapping Excel (Tab 4)
    function initOrReloadReconcile() {
        if (tbReconcile) {
            tbReconcile.ajax.reload();
            return;
        }
        tbReconcile = $('#tbReconcileStaging').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            pageLength: 25,
            ajax: {
                url: baseUrl + 'pricelist/staging_data',
                type: 'POST',
                data: function (d) {
                    d.sheet_name = $('#recFilterSheet').val();
                    d.match_status = $('#recFilterStatus').val();
                    d.keyword = $('#recSearchKeyword').val();
                }
            },
            columns: [
                {
                    data: null,
                    render: function (d, t, r) {
                        return '<strong>' + escHtml(r.sheet_name) + '</strong><br><span class="small text-muted">Baris #' + r.row_number + '</span>';
                    }
                },
                {
                    data: null,
                    render: function (d, t, r) {
                        return '<div class="font-weight-bold text-dark">' + escHtml(r.raw_nama_barang) + '</div>' +
                               '<div class="small text-muted">' + escHtml(r.raw_bahan_aktif || '-') + '</div>';
                    }
                },
                {
                    data: null,
                    render: function (d, t, r) {
                        return '<div class="small font-weight-bold">' + escHtml(r.ukuran_kemasan || '-') + '</div>' +
                               '<div class="small text-muted">Box: ' + (r.volume_per_box || '-') + '</div>';
                    }
                },
                {
                    data: null,
                    className: 'text-right',
                    render: function (d, t, r) {
                        return '<div class="small text-muted">HPP: ' + fmtRpPlain(r.hpp_baru || r.hpp_lama) + '</div>' +
                               '<div class="font-weight-bold text-success">R1: ' + fmtRpPlain(r.harga_r1 || r.harga_r2) + '</div>';
                    }
                },
                {
                    data: null,
                    className: 'text-center',
                    render: function (d, t, r) {
                        var badge = 'badge-danger';
                        if (r.match_status === 'MATCHED') badge = 'badge-success';
                        else if (r.match_status === 'SUGGESTED') badge = 'badge-warning';
                        return '<span class="badge ' + badge + '">' + escHtml(r.match_status) + '</span><br>' +
                               '<span class="small font-weight-bold">' + parseFloat(r.match_score || 0).toFixed(0) + '%</span>';
                    }
                },
                {
                    data: null,
                    render: function (d, t, r) {
                        var selHtml = '<select class="form-control form-control-sm select2-erp-barang" data-staging-id="' + r.id_staging + '" data-sup="' + escHtml(r.matched_kd_suplier || '') + '" style="width:100%;">';
                        if (r.matched_kd_barang) {
                            selHtml += '<option value="' + escHtml(r.matched_kd_barang) + '" selected>' + escHtml(r.matched_kd_barang + ' — ' + (r.erp_nama_barang || '')) + '</option>';
                        }
                        selHtml += '</select>';
                        return selHtml;
                    }
                },
                {
                    data: null,
                    className: 'text-center',
                    render: function (d, t, r) {
                        return '<button type="button" class="btn btn-xs btn-success font-weight-bold btn-apply-map" data-id="' + r.id_staging + '">' +
                               '<i class="fas fa-link mr-1"></i> Terapkan</button>';
                    }
                }
            ],
            drawCallback: function () {
                $('.select2-erp-barang').each(function () {
                    var $el = $(this);
                    if ($el.hasClass('select2-hidden-accessible')) return;
                    $el.select2({
                        theme: 'bootstrap4',
                        placeholder: 'Cari kode/nama di tbpo_barang...',
                        allowClear: true,
                        ajax: {
                            url: baseUrl + 'pricelist/search_master_barang',
                            dataType: 'json',
                            delay: 250,
                            data: function (params) {
                                return { q: params.term || '' };
                            },
                            processResults: function (data) { return data; }
                        }
                    });
                });
            },
            dom: 'rtip'
        });
    }

    $('#btnRecApplyFilter').on('click', initOrReloadReconcile);
    $('#recFilterSheet, #recFilterStatus').on('change', initOrReloadReconcile);
    $('#recSearchKeyword').on('keyup', function (e) { if (e.key === 'Enter') initOrReloadReconcile(); });

    $(document).on('click', '.btn-apply-map', function () {
        var idStaging = $(this).data('id');
        var kdBarang = $('.select2-erp-barang[data-staging-id="' + idStaging + '"]').val();
        if (!kdBarang) {
            Swal.fire('Perhatian', 'Silakan pilih Master Barang ERP terlebih dahulu.', 'warning');
            return;
        }
        $.post(baseUrl + 'pricelist/apply_mapping', { id_staging: idStaging, kd_barang: kdBarang }, function (res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1400, showConfirmButton: false });
                tbReconcile.ajax.reload(null, false);
                if (tbWorkspace) tbWorkspace.ajax.reload(null, false);
                refreshKpi();
            } else {
                Swal.fire('Gagal', res.message || 'Gagal memetakan barang.', 'error');
            }
        }, 'json');
    });

    $('#btnApplyAllSuggested').on('click', function () {
        var sheetName = $('#recFilterSheet').val() || '';
        Swal.fire({
            title: 'Terapkan Semua Suggested?',
            text: 'Seluruh baris berstatus SUGGESTED' + (sheetName ? ' pada sheet ' + sheetName : '') + ' akan ditautkan ke Master Barang dan dihitung harganya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Terapkan'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.post(baseUrl + 'pricelist/apply_all_suggested', { sheet_name: sheetName }, function (res) {
                if (res.success) {
                    Swal.fire('Selesai', 'Berhasil menerapkan ' + (res.applied_count || 0) + ' baris.', 'success');
                    initOrReloadReconcile();
                    if (tbWorkspace) tbWorkspace.ajax.reload(null, false);
                    refreshKpi();
                }
            }, 'json');
        });
    });

    // 5. Modal Kalkulator Pricelist Real-time
    function updateCalculatorPreview() {
        var hppLama = parseFloat($('#calcHppLama').val() || 0);
        var hppBaru = parseFloat($('#calcHppBaru').val() || 0);
        var hppProg = parseFloat($('#calcHppProg').val() || 0);
        var hppAktif = hppProg > 0 ? hppProg : (hppBaru > 0 ? hppBaru : (hppLama > 0 ? hppLama : currentHppLpb));

        var partai = parseFloat($('#calcHargaPartai').val() || 0);
        var r1 = parseFloat($('#calcHargaR1').val() || 0);
        var r2 = parseFloat($('#calcHargaR2').val() || 0);
        var baseSell = r1 > 0 ? r1 : (r2 > 0 ? r2 : partai);

        var svPct = parseFloat($('#calcSvPct').val() || 0);
        var svRp = svPct > 0 ? Math.round(baseSell * (svPct / 100)) : parseFloat($('#calcSvRp').val() || 0);
        if (svPct > 0) $('#calcSvRp').val(svRp);

        var p1Pct = parseFloat($('#calcProg1Pct').val() || 0);
        var p1Rp = p1Pct > 0 ? Math.round(baseSell * (p1Pct / 100)) : parseFloat($('#calcProg1Rp').val() || 0);
        if (p1Pct > 0) $('#calcProg1Rp').val(p1Rp);

        var p2Rp = parseFloat($('#calcProg2Rp').val() || 0);
        var totalPot = svRp + p1Rp + p2Rp;
        var netPrice = baseSell > 0 ? Math.max(0, baseSell - totalPot) : 0;
        var labaRp = (baseSell > 0 && hppAktif > 0) ? (netPrice - hppAktif) : 0;
        var labaPct = (hppAktif > 0 && labaRp > 0 && netPrice > 0) ? ((labaRp / netPrice) * 100) : 0;

        var grade = '0', gradeClass = 'grade-LOW';
        if (!baseSell || !hppAktif) { grade = !baseSell ? '-' : 'HPP=0'; gradeClass = 'grade-0'; }
        else if (labaPct >= 21) { grade = 'Grade A'; gradeClass = 'grade-A'; }
        else if (labaPct >= 16) { grade = 'Grade B'; gradeClass = 'grade-B'; }
        else if (labaPct >= 11) { grade = 'Grade C'; gradeClass = 'grade-C'; }
        else { grade = 'Grade 0 (<11%)'; gradeClass = 'grade-LOW'; }

        $('#prevHppAktif').text(fmtRpPlain(hppAktif));
        $('#prevBaseSell').text(fmtRpPlain(baseSell));
        $('#prevTotalPot').text('- ' + fmtRpPlain(totalPot));
        $('#prevNetPrice').text(fmtRpPlain(netPrice));
        $('#prevLabaRp').text(fmtRpPlain(labaRp)).toggleClass('text-danger', labaRp < 0).toggleClass('text-success', labaRp >= 0);
        $('#prevLabaPct').text(labaPct.toFixed(2) + '%');
        $('#prevGradeBadge').attr('class', 'grade-badge ' + gradeClass).text(grade);
    }

    $(document).on('click', '.btn-open-calc', function () {
        var r = JSON.parse(decodeURIComponent($(this).attr('data-item')));
        currentHppLpb = parseFloat(r.hpp_avg_lpb || 0);

        $('#calcKdBarang').val(r.kd_barang);
        $('#calcBadgeKode').text(r.kd_barang);
        $('#calcBadgeSupplier').text(r.nama_suplier || '-');
        $('#calcNamaBarang').text(r.nama_barang);
        $('#calcBahanAktif').val(r.bahan_aktif || '');
        $('#calcVolumeBox').val(parseFloat(r.volume_per_box || 0));
        $('#calcUkuranKemasan').val(r.ukuran_kemasan || '');

        $('#calcHppLama').val(parseFloat(r.hpp_lama || 0));
        $('#calcHppBaru').val(parseFloat(r.hpp_baru || 0));
        $('#calcHppProg').val(parseFloat(r.hpp_prog || 0));
        $('#calcHppLpbInfo').text(fmtRpPlain(currentHppLpb));

        $('#calcHargaPartai').val(parseFloat(r.harga_partai || 0));
        $('#calcHargaR1').val(parseFloat(r.harga_r1 || 0));
        $('#calcHargaR2').val(parseFloat(r.harga_r2 || 0));

        $('#calcSvPct').val(parseFloat(r.sales_value_pct || 0));
        $('#calcSvRp').val(parseFloat(r.sales_value_rp || 0));
        $('#calcProg1Pct').val(parseFloat(r.prog1_pct || 0));
        $('#calcProg1Rp').val(parseFloat(r.prog1_rp || 0));
        $('#calcProg2Rp').val(parseFloat(r.prog2_rp || 0));

        $('#calcTglBerlaku').val(r.tgl_berlaku_text || '');
        $('#calcKeterangan').val(r.keterangan || '');
        $('#calcAlasan').val('');

        updateCalculatorPreview();
        $('#modalCalculator').modal('show');
    });

    $('.calc-trigger').on('input change', updateCalculatorPreview);

    $('#formSavePricelistItem').on('submit', function (e) {
        e.preventDefault();
        $.post(baseUrl + 'pricelist/save_item', $(this).serialize(), function (res) {
            if (res.success) {
                $('#modalCalculator').modal('hide');
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1300, showConfirmButton: false });
                if (tbWorkspace) tbWorkspace.ajax.reload(null, false);
                if (tbCatalog) tbCatalog.ajax.reload(null, false);
                loadSupplierDirectory();
                refreshKpi();
            } else {
                Swal.fire('Gagal', res.message || 'Terjadi kesalahan saat menyimpan.', 'error');
            }
        }, 'json');
    });

    // 6. Histori Perubahan Harga
    $(document).on('click', '.btn-view-history', function () {
        var kd = $(this).data('kd');
        $('#histTitleCode').text(kd);
        var $tbody = $('#tbHistoryModal tbody');
        $tbody.html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Memuat histori...</td></tr>');
        $('#modalHistory').modal('show');

        $.get(baseUrl + 'pricelist/history', { kd_barang: kd }, function (res) {
            if (!res.success || !res.data || res.data.length === 0) {
                $tbody.html('<tr><td colspan="7" class="text-center text-muted py-3">Belum ada catatan histori perubahan.</td></tr>');
                return;
            }
            var html = '';
            res.data.forEach(function (h) {
                html += '<tr>' +
                    '<td>' + escHtml(h.changed_at) + '</td>' +
                    '<td class="text-right">' + fmtRpPlain(h.hpp_baru_before) + ' &rarr; <strong>' + fmtRpPlain(h.hpp_baru_after) + '</strong></td>' +
                    '<td class="text-right">' + fmtRpPlain(h.harga_r1_before) + ' &rarr; <strong class="text-success">' + fmtRpPlain(h.harga_r1_after) + '</strong></td>' +
                    '<td class="text-right font-weight-bold text-primary">' + fmtRpPlain(h.net_price_after) + '</td>' +
                    '<td class="text-center">' + parseFloat(h.laba_rugi_pct_after || 0).toFixed(2) + '% (' + escHtml(h.kategori_margin_after) + ')</td>' +
                    '<td>' + escHtml(h.alasan_perubahan || '-') + '</td>' +
                    '<td>' + escHtml(h.changed_by || '-') + '</td>' +
                    '</tr>';
            });
            $tbody.html(html);
        }, 'json');
    });

    // 7. Recalculate HPP LPB & Sync Excel
    $('#btnRecalculateAll').on('click', function () {
        Swal.fire({
            title: 'Hitung Ulang HPP LPB?',
            text: 'Sistem akan menghitung ulang rata-rata tertimbang harga beli dari seluruh LPB & PO aktif.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hitung Ulang'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            var $btn = $('#btnRecalculateAll').prop('disabled', true);
            $.post(baseUrl + 'pricelist/recalculate', function (res) {
                $btn.prop('disabled', false);
                Swal.fire('Selesai', 'Total item LPB/PO diproses: ' + (res.processed_count || 0), 'success');
                if (tbWorkspace) tbWorkspace.ajax.reload(null, false);
                refreshKpi();
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                Swal.fire('Error', 'Gagal menghitung ulang HPP LPB.', 'error');
            });
        });
    });

    $('#formSyncExcel').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        var $btn = $('#btnSubmitSyncExcel').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');
        $.ajax({
            url: baseUrl + 'pricelist/sync_excel',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Jalankan Sinkronisasi');
                if (res.success) {
                    $('#modalSyncExcel').modal('hide');
                    Swal.fire('Sinkronisasi Berhasil',
                        'Sheet: ' + res.total_sheets + ' | Baris: ' + res.total_rows + ' | Matched: ' + res.matched_rows + ' | Suggested: ' + res.suggested_rows,
                        'success');
                    loadSupplierDirectory();
                    if (tbWorkspace) tbWorkspace.ajax.reload(null, false);
                    if (tbReconcile) tbReconcile.ajax.reload(null, false);
                    refreshKpi();
                } else {
                    Swal.fire('Gagal', res.message || 'Sinkronisasi gagal.', 'error');
                }
            },
            error: function () {
                $btn.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Jalankan Sinkronisasi');
                Swal.fire('Error', 'Terjadi kesalahan saat memproses file Excel.', 'error');
            }
        });
    });

    function refreshKpi() {
        $.get(baseUrl + 'pricelist/kpi', function (res) {
            if (!res.success || !res.kpi) return;
            var k = res.kpi;
            $('#kpiTotalMaster').text(Number(k.total_master_barang).toLocaleString('id-ID'));
            $('#kpiTotalTerharga').text(Number(k.total_terharga).toLocaleString('id-ID'));
            $('#kpiPctCoverage').text(k.pct_coverage);
            $('#kpiTotalSupplier').text(Number(k.total_supplier_aktif).toLocaleString('id-ID'));
            $('#kpiExcelSheets').text(Number(k.total_excel_sheets).toLocaleString('id-ID'));
            $('#kpiGradeA').text('A: ' + Number(k.total_grade_a).toLocaleString('id-ID'));
            $('#kpiGradeB').text('B: ' + Number(k.total_grade_b).toLocaleString('id-ID'));
            $('#kpiGradeC').text('C: ' + Number(k.total_grade_c).toLocaleString('id-ID'));
            $('#kpiGradeLow').text('<11%: ' + Number(k.total_grade_low).toLocaleString('id-ID'));
            $('#kpiTotalPromo').text(Number(k.total_promo).toLocaleString('id-ID'));
            $('#kpiExcelMatched').html(Number(k.total_matched).toLocaleString('id-ID') + ' <span class="small font-weight-normal text-muted">/ ' + Number(k.total_excel_rows).toLocaleString('id-ID') + '</span>');
            $('#kpiExcelSuggested').text(Number(k.total_suggested).toLocaleString('id-ID'));
            $('#kpiExcelUnmatched').text(Number(k.total_unmatched).toLocaleString('id-ID'));
            $('#badgeUnmatchedTab').text(Number(k.total_suggested + k.total_unmatched).toLocaleString('id-ID'));
        }, 'json');
    }
});
</script>
