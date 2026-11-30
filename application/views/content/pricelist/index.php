<?php
$allowedTabs = $view_config['allowed_tabs'] ?? ['UTAMA'];
$allowedCols = $view_config['allowed_columns'] ?? [];
$allowedActs = $view_config['allowed_actions'] ?? [];
$defaultMode = $view_config['default_display_mode'] ?? 'BADGE';
$isStrictAdmin = !empty($view_config['is_strict_admin']);
$isPreview = !empty($view_config['is_preview']);
$firstTab = $allowedTabs[0] ?? 'UTAMA';
?>
<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="Karisma Logo" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <style>
        .pl-unified-page { background: #f4f7fb; min-height: calc(100vh - 104px); }
        .pl-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #127fad 100%);
            border-radius: 14px;
            padding: 20px 24px;
            color: #fff;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.14);
            margin-bottom: 18px;
        }
        .pl-kpi-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .pl-kpi-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            border-top: 4px solid #127fad;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }
        .pl-kpi-box.kpi-mulsa { border-top-color: #10b981; }
        .pl-kpi-box.kpi-abc { border-top-color: #6366f1; }
        .pl-kpi-box.kpi-tier { border-top-color: #f59e0b; }
        .pl-kpi-box.kpi-master { border-top-color: #0f172a; }
        .pl-kpi-title { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .pl-kpi-num { font-size: 23px; font-weight: 800; color: #0f172a; line-height: 1.2; margin-top: 4px; }
        .pl-kpi-meta { font-size: 11.5px; color: #475569; margin-top: 4px; }
        .pl-tabs {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px 12px 0 0;
            padding: 8px 12px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .pl-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #475569;
            font-weight: 700;
            font-size: 13px;
            padding: 10px 15px;
            border-radius: 8px 8px 0 0;
        }
        .pl-tabs .nav-link.active {
            background: #f0f9ff;
            color: #0369a1;
            border-bottom-color: #0284c7;
        }
        .pl-panel {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-top: none;
            border-radius: 0 0 12px 12px;
            padding: 18px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
        }
        .table-pl thead th {
            background: #1e293b;
            color: #f8fafc;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            vertical-align: middle !important;
            white-space: nowrap;
        }
        .table-pl tbody td { font-size: 12.5px; vertical-align: middle !important; }
        .inline-editable {
            cursor: pointer;
            border-bottom: 1px dashed #94a3b8;
            padding: 2px 4px;
            border-radius: 4px;
            transition: background 0.15s;
            display: inline-block;
            min-width: 36px;
        }
        .inline-editable:hover { background: #e0f2fe; color: #0369a1; }
        .tier-badge {
            display: inline-block;
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 700;
            margin: 2px;
        }
        .promo-note-badge {
            display: inline-block;
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
            border-radius: 6px;
            padding: 2px 7px;
            font-size: 11px;
            font-weight: 700;
        }
        .kat-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            font-weight: 800;
            font-size: 11px;
        }
        .kat-A { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .kat-B { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .kat-C { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .periode-banner {
            background: #ecfdf5;
            border-left: 4px solid #10b981;
            color: #065f46;
            font-weight: 800;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
        }
    </style>

    <div class="content-wrapper pl-unified-page">
        <section class="content-header pb-0">
            <div class="container-fluid">
                <?php if ($isPreview): ?>
                <div class="alert alert-warning border-warning shadow-sm d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <i class="fas fa-eye mr-2"></i>
                        <strong>MODE SIMULASI / PREVIEW AKTIF:</strong>
                        Menampilkan tabel, kolom, dan tombol sesuai aturan <code><?= html_escape($view_config['matched_source']) ?></code>
                        (Status Akses: <strong><?= !empty($view_config['allow_access']) ? 'DIIZINKAN' : 'TERKUNCI' ?></strong>).
                    </div>
                    <a href="<?= base_url('pricelist') ?>" class="btn btn-sm btn-dark font-weight-bold">
                        <i class="fas fa-times mr-1"></i> Keluar dari Mode Preview
                    </a>
                </div>
                <?php endif; ?>

                <div class="pl-hero">
                    <div class="row align-items-center">
                        <div class="col-lg-6">
                            <div class="mb-1">
                                <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 mr-1">
                                    <i class="fas fa-shield-alt mr-1"></i> <?= $isStrictAdmin ? 'ADMINISTRATOR CONTROL' : 'PRICELIST VIEW' ?>
                                </span>
                                <span class="small text-white-50">Terintegrasi <code>tbpo_barang</code> &amp; Multi-Sheet Excel</span>
                            </div>
                            <h2 class="font-weight-bold mb-1"><i class="fas fa-tags mr-2"></i>Modul Pricelist Barang Terpadu</h2>
                            <p class="mb-0 text-white-50 small">
                                Pricelist Utama/Kios, PL Mulsa Java Carlos, PL Produk ABC (SE), Kalkulasi HPP Average LPB, &amp; Pengaturan View Dinamis.
                            </p>
                        </div>
                        <div class="col-lg-6 text-lg-right mt-3 mt-lg-0">
                            <?php if (in_array('add_item', $allowedActs, true)): ?>
                                <button type="button" class="btn btn-success btn-sm font-weight-bold mr-1 mb-1" id="btnAddNewItem">
                                    <i class="fas fa-plus mr-1"></i> Tambah Item
                                </button>
                            <?php endif; ?>
                            <?php if (in_array('manage_tier_headers', $allowedActs, true)): ?>
                                <button type="button" class="btn btn-info btn-sm font-weight-bold mr-1 mb-1" data-toggle="modal" data-target="#modalManageTiers">
                                    <i class="fas fa-Columns mr-1"></i> Kelola Header QTY
                                </button>
                            <?php endif; ?>
                            <?php if (in_array('import_excel', $allowedActs, true)): ?>
                                <button type="button" class="btn btn-warning btn-sm font-weight-bold mr-1 mb-1" data-toggle="modal" data-target="#modalImportExcel">
                                    <i class="fas fa-file-import mr-1"></i> Import / Sync Excel
                                </button>
                            <?php endif; ?>
                            <?php if (in_array('export_excel', $allowedActs, true)): ?>
                                <button type="button" class="btn btn-light btn-sm font-weight-bold mr-1 mb-1" id="btnExportActiveTab">
                                    <i class="fas fa-file-excel text-success mr-1"></i> Export Excel
                                </button>
                            <?php endif; ?>
                            <?php if (in_array('recalculate_hpp', $allowedActs, true)): ?>
                                <button type="button" class="btn btn-outline-light btn-sm mb-1" id="btnRecalculateHpp">
                                    <i class="fas fa-sync-alt mr-1"></i> Sync HPP LPB
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 5 KPI Summary Cards -->
                <div class="pl-kpi-row">
                    <div class="pl-kpi-box">
                        <div class="pl-kpi-title">1. Pricelist Utama / Kios</div>
                        <div class="pl-kpi-num" id="kpiUtama"><?= number_format($kpi['total_utama']) ?></div>
                        <div class="pl-kpi-meta">
                            Master: <strong class="text-success" id="kpiUtamaLinked"><?= number_format($kpi['utama_linked']) ?></strong> |
                            Non-Master: <strong class="text-danger" id="kpiUtamaNon"><?= number_format($kpi['utama_non_master']) ?></strong>
                        </div>
                    </div>
                    <div class="pl-kpi-box kpi-mulsa">
                        <div class="pl-kpi-title">2. PL Mulsa Java Carlos</div>
                        <div class="pl-kpi-num" id="kpiMulsa"><?= number_format($kpi['total_mulsa']) ?></div>
                        <div class="pl-kpi-meta">Mendukung basis /Roll &amp; kalkulasi /Kg</div>
                    </div>
                    <div class="pl-kpi-box kpi-abc">
                        <div class="pl-kpi-title">3. PL Produk ABC (SE)</div>
                        <div class="pl-kpi-num" id="kpiAbc"><?= number_format($kpi['total_abc']) ?></div>
                        <div class="pl-kpi-meta">Monitoring perubahan harga &amp; kategori</div>
                    </div>
                    <div class="pl-kpi-box kpi-tier">
                        <div class="pl-kpi-title">4. Struktur Tier QTY Dinamis</div>
                        <div class="pl-kpi-num"><span id="kpiTierHeaders"><?= number_format($kpi['total_tier_headers']) ?></span> <small class="text-muted font-weight-normal">Rentang</small></div>
                        <div class="pl-kpi-meta"><strong id="kpiTierValues"><?= number_format($kpi['total_tier_values']) ?></strong> sel harga tier aktif</div>
                    </div>
                    <div class="pl-kpi-box kpi-master">
                        <div class="pl-kpi-title">5. Master Barang ERP</div>
                        <div class="pl-kpi-num" id="kpiMasterTotal"><?= number_format($kpi['total_master_barang']) ?></div>
                        <div class="pl-kpi-meta">Item aktif di <code>tbpo_barang</code></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="content pb-4">
            <div class="container-fluid">
                <!-- Navigasi 5 Tab -->
                <ul class="nav pl-tabs" id="plMainTabs" role="tablist">
                    <?php if (in_array('UTAMA', $allowedTabs, true)): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $firstTab === 'UTAMA' ? 'active' : '' ?>" data-toggle="tab" href="#paneUtama" data-sheet="UTAMA">
                            <i class="fas fa-store mr-1"></i> 1. Pricelist Utama / Kios
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (in_array('MULSA', $allowedTabs, true)): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $firstTab === 'MULSA' ? 'active' : '' ?>" data-toggle="tab" href="#paneMulsa" data-sheet="MULSA">
                            <i class="fas fa-scroll mr-1"></i> 2. PL Mulsa / Supplier Khusus
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (in_array('PRODUK_ABC', $allowedTabs, true)): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $firstTab === 'PRODUK_ABC' ? 'active' : '' ?>" data-toggle="tab" href="#paneAbc" data-sheet="PRODUK_ABC">
                            <i class="fas fa-layer-group mr-1"></i> 3. PL Produk ABC (SE)
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (in_array('HPP_LPB', $allowedTabs, true)): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $firstTab === 'HPP_LPB' ? 'active' : '' ?>" data-toggle="tab" href="#paneHpp" data-sheet="HPP_LPB">
                            <i class="fas fa-calculator mr-1"></i> 4. Kalkulasi HPP Average LPB
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if ($isStrictAdmin): ?>
                    <li class="nav-item ml-auto">
                        <a class="nav-link" data-toggle="tab" href="#paneConfig" data-sheet="CONFIG_VIEW">
                            <i class="fas fa-user-cog text-danger mr-1"></i> 5. Pengaturan View &amp; Hak Akses
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>

                <div class="tab-content pl-panel">
                    <!-- =====================================================
                         TAB 1: PRICELIST UTAMA / KIOS (UTAMA)
                         ===================================================== -->
                    <?php if (in_array('UTAMA', $allowedTabs, true)): ?>
                    <div class="tab-pane fade <?= $firstTab === 'UTAMA' ? 'show active' : '' ?>" id="paneUtama">
                        <div class="card border bg-light mb-3">
                            <div class="card-body py-2 px-3">
                                <div class="row align-items-end">
                                    <div class="col-lg-3 col-md-6 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Status Master &amp; Harga</label>
                                        <select id="utamaFilterMasterStatus" class="form-control form-control-sm">
                                            <option value="PRICELIST_ONLY">1. Sudah Ada Harga di Pricelist</option>
                                            <option value="ALL_MASTER_AND_PL">2. Semua Master Barang (tbpo_barang) + Pricelist</option>
                                            <option value="MASTER_NO_PRICE">3. Master Barang Belum Ada Harga</option>
                                            <option value="NON_MASTER">4. Item Excel Non-Master (Perlu Tautan)</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-6 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Suplier</label>
                                        <select id="utamaFilterSuplier" class="form-control form-control-sm select2-basic" style="width:100%;">
                                            <option value="">-- Semua Suplier --</option>
                                            <?php foreach ($filters['suppliers'] as $sp): ?>
                                                <option value="<?= html_escape($sp) ?>"><?= html_escape($sp) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-4 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Kategori</label>
                                        <select id="utamaFilterKategori" class="form-control form-control-sm">
                                            <option value="">-- Semua --</option>
                                            <?php foreach ($filters['categories'] as $kat): ?>
                                                <option value="<?= html_escape($kat) ?>">Kategori <?= html_escape($kat) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-4 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Mode Tier QTY</label>
                                        <select id="utamaDisplayMode" class="form-control form-control-sm font-weight-bold">
                                            <option value="BADGE" <?= $defaultMode === 'BADGE' ? 'selected' : '' ?>>Mode Ringkas (Badge)</option>
                                            <option value="SPREADSHEET" <?= $defaultMode === 'SPREADSHEET' ? 'selected' : '' ?>>Mode Spreadsheet Lebar</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-4 mb-2">
                                        <label class="small font-weight-bold text-muted mb-1">Pencarian</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" id="utamaSearch" class="form-control" placeholder="Kode / Nama / Promo...">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-primary" id="btnUtamaFilter"><i class="fas fa-search"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive" id="utamaTableWrapper"></div>
                    </div>
                    <?php endif; ?>

                    <!-- =====================================================
                         TAB 2: PL MULSA / SUPPLIER KHUSUS (MULSA)
                         ===================================================== -->
                    <?php if (in_array('MULSA', $allowedTabs, true)): ?>
                    <div class="tab-pane fade <?= $firstTab === 'MULSA' ? 'show active' : '' ?>" id="paneMulsa">
                        <div class="row mb-3 align-items-end">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Periode / Sub-Grup Mulsa</label>
                                <select id="mulsaFilterPeriode" class="form-control form-control-sm">
                                    <option value="">-- Semua Periode --</option>
                                    <?php foreach ($filters['mulsa_periodes'] as $mp): ?>
                                        <option value="<?= html_escape($mp) ?>"><?= html_escape($mp) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Cari Kode / Nama Mulsa / Program</label>
                                <input type="text" id="mulsaSearch" class="form-control form-control-sm" placeholder="Contoh: Hanoman, Dewata, Monesa, 17 kg, Kaos...">
                            </div>
                            <div class="col-md-3 text-right">
                                <button type="button" class="btn btn-primary btn-sm btn-block" id="btnMulsaFilter">
                                    <i class="fas fa-filter mr-1"></i> Terapkan Filter Mulsa
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-pl w-100" id="tbMulsa">
                                <thead>
                                    <tr>
                                        <th width="40" class="text-center">No</th>
                                        <th>Periode</th>
                                        <th>Kode Barang</th>
                                        <th>Nama Barang (Mulsa)</th>
                                        <th class="text-center">Berat Roll</th>
                                        <th class="text-right">Harga Jual (/Roll atau /Kg)</th>
                                        <th>Bonus / Program</th>
                                        <th class="text-center" width="90">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- =====================================================
                         TAB 3: PL PRODUK ABC / SE (PRODUK_ABC)
                         ===================================================== -->
                    <?php if (in_array('PRODUK_ABC', $allowedTabs, true)): ?>
                    <div class="tab-pane fade <?= $firstTab === 'PRODUK_ABC' ? 'show active' : '' ?>" id="paneAbc">
                        <div class="row mb-3 align-items-end">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Suplier</label>
                                <select id="abcFilterSuplier" class="form-control form-control-sm select2-basic" style="width:100%;">
                                    <option value="">-- Semua Suplier --</option>
                                    <?php foreach ($filters['suppliers'] as $sp): ?>
                                        <option value="<?= html_escape($sp) ?>"><?= html_escape($sp) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Kategori</label>
                                <select id="abcFilterKategori" class="form-control form-control-sm">
                                    <option value="">-- Semua --</option>
                                    <option value="A">Kategori A</option>
                                    <option value="B">Kategori B</option>
                                    <option value="C">Kategori C</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="small font-weight-bold text-muted mb-1">Mode Tier QTY</label>
                                <select id="abcDisplayMode" class="form-control form-control-sm">
                                    <option value="BADGE" <?= $defaultMode === 'BADGE' ? 'selected' : '' ?>>Mode Ringkas (Badge)</option>
                                    <option value="SPREADSHEET" <?= $defaultMode === 'SPREADSHEET' ? 'selected' : '' ?>>Mode Spreadsheet Lebar</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="small font-weight-bold text-muted mb-1">Cari Produk ABC</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="abcSearch" class="form-control" placeholder="Cari kode, deskripsi, atau suplier...">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-primary" id="btnAbcFilter"><i class="fas fa-search mr-1"></i> Cari</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive" id="abcTableWrapper"></div>
                    </div>
                    <?php endif; ?>

                    <!-- =====================================================
                         TAB 4: KALKULASI HPP AVERAGE LPB & MARGIN (HPP_LPB)
                         ===================================================== -->
                    <?php if (in_array('HPP_LPB', $allowedTabs, true)): ?>
                    <div class="tab-pane fade <?= $firstTab === 'HPP_LPB' ? 'show active' : '' ?>" id="paneHpp">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="font-weight-bold mb-0"><i class="fas fa-calculator text-primary mr-2"></i>Kalkulasi Moving Weighted Average LPB &amp; Perbandingan Pricelist</h5>
                                <small class="text-muted">Menghitung rata-rata tertimbang harga beli dari LPB/PO aktif dan membandingkannya dengan Harga R1 pada Pricelist Utama.</small>
                            </div>
                            <div class="input-group input-group-sm" style="max-width: 320px;">
                                <input type="text" id="hppSearch" class="form-control" placeholder="Cari kode / nama barang LPB...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-primary" id="btnHppFilter"><i class="fas fa-search"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-sm table-pl w-100" id="tbHppLpb">
                                <thead>
                                    <tr>
                                        <th width="40" class="text-center">No</th>
                                        <th>Kode &amp; Nama Barang</th>
                                        <th class="text-center">Satuan</th>
                                        <th class="text-right">Total Qty LPB</th>
                                        <th class="text-right">HPP Avg LPB (DPP)</th>
                                        <th class="text-right">HPP Avg Inc PPN (11%)</th>
                                        <th class="text-right">Harga R1 Pricelist</th>
                                        <th class="text-center">Margin vs HPP DPP</th>
                                        <th class="text-center">Tgl LPB Terakhir</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- =====================================================
                         TAB 5: PENGATURAN VIEW & HAK AKSES DINAMIS (ADMIN)
                         ===================================================== -->
                    <?php if ($isStrictAdmin): ?>
                    <div class="tab-pane fade" id="paneConfig">
                        <div class="row">
                            <div class="col-lg-5 mb-3">
                                <div class="card border shadow-sm">
                                    <div class="card-header bg-dark text-white py-2 px-3">
                                        <h6 class="font-weight-bold mb-0"><i class="fas fa-sliders-h mr-2"></i>Form Konfigurasi View &amp; Hak Akses</h6>
                                    </div>
                                    <form id="formViewConfig">
                                        <div class="card-body p-3">
                                            <div class="form-row mb-2">
                                                <div class="col-md-5">
                                                    <label class="small font-weight-bold">Tipe Target</label>
                                                    <select name="target_type" id="cfgTargetType" class="form-control form-control-sm">
                                                        <option value="GLOBAL">Global Default (Non-Admin)</option>
                                                        <option value="ROLE">Per Role / Jobdesk</option>
                                                        <option value="USER">Per User Spesifik</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-7">
                                                    <label class="small font-weight-bold">Pilih Target</label>
                                                    <input type="text" id="cfgTargetGlobal" class="form-control form-control-sm" value="DEFAULT" readonly>
                                                    <select id="cfgTargetRole" class="form-control form-control-sm d-none">
                                                        <option value="">-- Pilih Role / Jobdesk --</option>
                                                        <?php foreach ($config_panel['roles'] as $rn): ?>
                                                            <option value="<?= html_escape($rn) ?>"><?= html_escape($rn) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <select id="cfgTargetUser" class="form-control form-control-sm d-none">
                                                        <option value="">-- Pilih User --</option>
                                                        <?php foreach ($config_panel['users'] as $u): ?>
                                                            <option value="<?= html_escape(strtolower($u['username'])) ?>">
                                                                <?= html_escape($u['username']) ?> — <?= html_escape($u['nama']) ?> (<?= html_escape($u['bagian']) ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input type="hidden" name="target_value" id="cfgTargetValueHidden" value="DEFAULT">
                                                </div>
                                            </div>

                                            <div class="custom-control custom-switch mb-3 p-2 bg-light border rounded">
                                                <input type="checkbox" class="custom-control-input" id="cfgAllowAccess" name="allow_access" value="1">
                                                <label class="custom-control-label font-weight-bold text-primary" for="cfgAllowAccess">
                                                    1. Izinkan Akses Modul Pricelist (Buka Menu Dashboard)
                                                </label>
                                            </div>

                                            <div class="mb-2">
                                                <label class="small font-weight-bold d-block mb-1">2. Tab yang Boleh Dilihat</label>
                                                <div class="d-flex flex-wrap">
                                                    <?php
                                                    $tabLabels = [
                                                        'UTAMA' => 'Pricelist Utama',
                                                        'MULSA' => 'PL Mulsa',
                                                        'PRODUK_ABC' => 'PL Produk ABC',
                                                        'HPP_LPB' => 'Kalkulasi HPP LPB'
                                                    ];
                                                    foreach ($tabLabels as $tk => $tl): ?>
                                                        <div class="custom-control custom-checkbox mr-3 mb-1">
                                                            <input type="checkbox" class="custom-control-input cfg-tab-cb" id="cbTab_<?= $tk ?>" name="allowed_tabs[]" value="<?= $tk ?>" checked>
                                                            <label class="custom-control-label small" for="cbTab_<?= $tk ?>"><?= $tl ?></label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="mb-2">
                                                <label class="small font-weight-bold d-block mb-1">3. Kolom yang Ditampilkan (Server-Side Filtered)</label>
                                                <div class="row no-gutters">
                                                    <?php
                                                    $colLabels = [
                                                        'kode_barang' => 'Kode Barang',
                                                        'deskripsi' => 'Deskripsi',
                                                        'kategori' => 'Kategori',
                                                        'suplier' => 'Suplier',
                                                        'hpp_lpb' => 'HPP Avg LPB (Sensitif)',
                                                        'harga_r1' => 'Harga R1 / Partai',
                                                        'harga_r2' => 'Harga Ecer / Kios / R2',
                                                        'harga_program' => 'Harga Program',
                                                        'tier_qty' => 'Harga Tier QTY',
                                                        'keterangan' => 'Keterangan',
                                                        'tgl_info' => 'Tgl Info',
                                                        'asal_info' => 'Asal Info (Sensitif)'
                                                    ];
                                                    foreach ($colLabels as $ck => $cl): ?>
                                                        <div class="col-6">
                                                            <div class="custom-control custom-checkbox mb-1">
                                                                <input type="checkbox" class="custom-control-input cfg-col-cb" id="cbCol_<?= $ck ?>" name="allowed_columns[]" value="<?= $ck ?>" checked>
                                                                <label class="custom-control-label small" for="cbCol_<?= $ck ?>"><?= $cl ?></label>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="mb-2">
                                                <label class="small font-weight-bold d-block mb-1">4. Fungsi / Aksi yang Diizinkan</label>
                                                <div class="row no-gutters">
                                                    <?php
                                                    $actLabels = [
                                                        'inline_edit' => 'Inline Quick-Edit',
                                                        'modal_edit' => 'Modal Edit Detail',
                                                        'add_item' => 'Tambah Item Baru',
                                                        'manage_tier_headers' => 'Kelola Header QTY',
                                                        'import_excel' => 'Import / Sync Excel',
                                                        'export_excel' => 'Export Excel',
                                                        'view_history' => 'Lihat Log Histori',
                                                        'sync_master' => 'Sync Master Barang',
                                                        'recalculate_hpp' => 'Recalculate HPP LPB'
                                                    ];
                                                    foreach ($actLabels as $ak => $al): ?>
                                                        <div class="col-6">
                                                            <div class="custom-control custom-checkbox mb-1">
                                                                <input type="checkbox" class="custom-control-input cfg-act-cb" id="cbAct_<?= $ak ?>" name="allowed_actions[]" value="<?= $ak ?>">
                                                                <label class="custom-control-label small" for="cbAct_<?= $ak ?>"><?= $al ?></label>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <div class="form-group mb-3">
                                                <label class="small font-weight-bold mb-1">5. Mode Tampilan Tier QTY Default</label>
                                                <select name="default_display_mode" id="cfgDisplayMode" class="form-control form-control-sm">
                                                    <option value="BADGE">Mode Ringkas (Badge)</option>
                                                    <option value="SPREADSHEET">Mode Spreadsheet Lebar (Kolom Dinamis)</option>
                                                </select>
                                            </div>

                                            <div class="d-flex justify-content-between">
                                                <button type="button" class="btn btn-outline-info btn-sm font-weight-bold" id="btnPreviewCurrentConfig">
                                                    <i class="fas fa-eye mr-1"></i> Preview View Target Ini
                                                </button>
                                                <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3">
                                                    <i class="fas fa-save mr-1"></i> Simpan Konfigurasi
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <div class="col-lg-7">
                                <div class="card border shadow-sm">
                                    <div class="card-header bg-light py-2 px-3">
                                        <h6 class="font-weight-bold mb-0"><i class="fas fa-list-alt mr-2"></i>Daftar Aturan View &amp; Hak Akses Tersimpan</h6>
                                    </div>
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover table-sm small mb-0">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Target</th>
                                                        <th class="text-center">Akses</th>
                                                        <th>Tab Diizinkan</th>
                                                        <th>Kolom &amp; Aksi</th>
                                                        <th class="text-center">Mode</th>
                                                        <th class="text-center" width="130">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($config_panel['configs'] as $cfg):
                                                        $cTabs = json_decode((string)$cfg['allowed_tabs_json'], true) ?: [];
                                                        $cCols = json_decode((string)$cfg['allowed_columns_json'], true) ?: [];
                                                        $cActs = json_decode((string)$cfg['allowed_actions_json'], true) ?: [];
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge badge-secondary"><?= html_escape($cfg['target_type']) ?></span>
                                                            <strong class="ml-1"><?= html_escape($cfg['target_value']) ?></strong>
                                                        </td>
                                                        <td class="text-center">
                                                            <?php if ((int)$cfg['allow_access'] === 1): ?>
                                                                <span class="badge badge-success">DIIZINKAN</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-danger">TERKUNCI</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?= html_escape(implode(', ', $cTabs)) ?></td>
                                                        <td><?= count($cCols) ?> Kolom | <?= count($cActs) ?> Aksi</td>
                                                        <td class="text-center"><span class="badge badge-info"><?= html_escape($cfg['default_display_mode']) ?></span></td>
                                                        <td class="text-center">
                                                            <button type="button" class="btn btn-xs btn-outline-primary btn-edit-cfg" data-cfg='<?= html_escape(json_encode($cfg)) ?>' title="Muat ke Form">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <a href="<?= base_url('pricelist?preview_type=' . urlencode($cfg['target_type']) . '&preview_value=' . urlencode($cfg['target_value'])) ?>" class="btn btn-xs btn-outline-info" title="Preview View">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <?php if (!($cfg['target_type'] === 'GLOBAL' && $cfg['target_value'] === 'DEFAULT')): ?>
                                                            <button type="button" class="btn btn-xs btn-outline-danger btn-del-cfg" data-id="<?= (int)$cfg['id_config'] ?>" title="Hapus">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <footer class="main-footer">
        <strong>Copyright &copy; 2022–<?= date('Y') ?> <a href="https://kiu.co.id">PT. KARISMA INDOARGO UNIVERSAL</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block"><b>Modul Pricelist Terpadu</b> v3.0</div>
    </footer>
</div>

<!-- =========================================================================
     MODAL 1: EDIT DETAIL LENGKAP & MULTI-TIER QTY (+ TAMBAH HEADER QTY CEPAT)
     ========================================================================= -->
<div class="modal fade" id="modalEditItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-dark text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-edit text-warning mr-2"></i><span id="modalEditTitle">Edit Detail Pricelist &amp; Multi-Tier QTY</span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formModalSaveItem">
                <div class="modal-body p-4">
                    <input type="hidden" name="id_item" id="mdIdItem" value="0">
                    <div class="form-row mb-2">
                        <div class="col-md-2">
                            <label class="small font-weight-bold">Tab / Sheet</label>
                            <select name="sheet_type" id="mdSheetType" class="form-control form-control-sm">
                                <option value="UTAMA">UTAMA (Kios)</option>
                                <option value="MULSA">MULSA (Java Carlos)</option>
                                <option value="PRODUK_ABC">PRODUK_ABC (SE)</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="small font-weight-bold">Kode Barang</label>
                            <input type="text" name="kode_barang" id="mdKodeBarang" class="form-control form-control-sm font-weight-bold" placeholder="Contoh: QABAC01">
                        </div>
                        <div class="col-md-5">
                            <label class="small font-weight-bold">Deskripsi / Nama Barang <span class="text-danger">*</span></label>
                            <input type="text" name="deskripsi" id="mdDeskripsi" class="form-control form-control-sm font-weight-bold" required>
                        </div>
                        <div class="col-md-1">
                            <label class="small font-weight-bold">Kategori</label>
                            <input type="text" name="kategori" id="mdKategori" class="form-control form-control-sm text-center" placeholder="A/B/C">
                        </div>
                        <div class="col-md-2">
                            <label class="small font-weight-bold">Periode (Mulsa)</label>
                            <input type="text" name="sub_group_periode" id="mdPeriode" class="form-control form-control-sm" placeholder="PER 20/5/2026">
                        </div>
                    </div>

                    <div class="form-row mb-3">
                        <div class="col-md-4">
                            <label class="small font-weight-bold">Suplier</label>
                            <input type="text" name="suplier" id="mdSuplier" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="small font-weight-bold">Satuan Basis</label>
                            <select name="satuan_basis" id="mdSatuanBasis" class="form-control form-control-sm">
                                <option value="PCS">PCS</option>
                                <option value="BOX">BOX</option>
                                <option value="ROLL">ROLL</option>
                                <option value="KG">KG</option>
                                <option value="LTR">LTR</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="small font-weight-bold">Berat Roll (Kg)</label>
                            <input type="number" step="0.01" name="berat_roll_kg" id="mdBeratRoll" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="small font-weight-bold text-info">Referensi HPP Avg LPB</label>
                            <input type="text" id="mdHppReference" class="form-control form-control-sm bg-light font-weight-bold" readonly>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="small font-weight-bold text-success">Harga Terendah / R1 / Partai (Bisa dengan promo)</label>
                            <input type="text" name="harga_r1" id="mdHargaR1" class="form-control form-control-sm border-success font-weight-bold" placeholder="Contoh: 180500 atau 40.000/kg">
                        </div>
                        <div class="col-md-4">
                            <label class="small font-weight-bold text-primary">Harga Ecer / Kios / R2</label>
                            <input type="text" name="harga_r2" id="mdHargaR2" class="form-control form-control-sm" placeholder="Contoh: 71000">
                        </div>
                        <div class="col-md-4">
                            <label class="small font-weight-bold text-warning">Harga Program / Promo</label>
                            <input type="text" name="harga_program" id="mdHargaProgram" class="form-control form-control-sm" placeholder="Contoh: 140000 atau 2 Roll = 1 Kaos">
                        </div>
                    </div>

                    <div class="form-row mb-3">
                        <div class="col-md-4">
                            <label class="small font-weight-bold">Keterangan / Catatan Promo</label>
                            <input type="text" name="keterangan" id="mdKeterangan" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="small font-weight-bold">Tgl Info Perubahan</label>
                            <input type="text" name="tgl_info" id="mdTglInfo" class="form-control form-control-sm" placeholder="YYYY-MM-DD atau 24/10/2026">
                        </div>
                        <div class="col-md-4">
                            <label class="small font-weight-bold">Asal Info Perubahan Harga</label>
                            <input type="text" name="asal_info" id="mdAsalInfo" class="form-control form-control-sm" placeholder="Contoh: WA Pak Agoes / Telemarketing">
                        </div>
                    </div>

                    <!-- Panel Dinamis Multi-Tier QTY -->
                    <div class="card border bg-light mb-0">
                        <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                            <strong class="small text-dark"><i class="fas fa-boxes mr-1"></i>Harga Bertingkat (Multi-Tier QTY) — Mendukung Nominal + Catatan Promo</strong>
                            <?php if (in_array('manage_tier_headers', $allowedActs, true)): ?>
                            <div class="input-group input-group-sm" style="max-width: 290px;">
                                <input type="text" id="quickNewTierLabel" class="form-control" placeholder="Tambah rentang baru (mis: 25-30 Box)">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-info font-weight-bold" id="btnQuickAddTierHeader">
                                        <i class="fas fa-plus"></i> Tambah
                                    </button>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body p-2" style="max-height: 220px; overflow-y: auto;">
                            <div class="row" id="mdTierInputsContainer"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-4"><i class="fas fa-save mr-1"></i> Simpan Pricelist</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================================
     MODAL 2: KELOLA HEADER TIER QTY DINAMIS
     ========================================================================= -->
<div class="modal fade" id="modalManageTiers" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-info text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-columns mr-2"></i>Kelola Header Rentang Tier QTY Dinamis</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <form id="formAddTierHeader" class="form-row align-items-end mb-3 bg-light p-2 border rounded">
                    <input type="hidden" name="id_header" id="thIdHeader" value="0">
                    <div class="col-md-3">
                        <label class="small font-weight-bold mb-1">Sheet Target</label>
                        <select name="sheet_type" id="thSheetType" class="form-control form-control-sm">
                            <option value="UTAMA">UTAMA (Kios)</option>
                            <option value="PRODUK_ABC">PRODUK_ABC (SE)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small font-weight-bold mb-1">Label Rentang QTY</label>
                        <input type="text" name="header_label" id="thLabel" class="form-control form-control-sm" placeholder="Contoh: 25-30 Box" required>
                    </div>
                    <div class="col-md-2">
                        <label class="small font-weight-bold mb-1">Urutan</label>
                        <input type="number" name="sort_order" id="thSortOrder" class="form-control form-control-sm" value="25">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary btn-sm btn-block font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Simpan Header
                        </button>
                    </div>
                </form>

                <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
                    <table class="table table-bordered table-sm small mb-0">
                        <thead class="thead-dark">
                            <tr>
                                <th>Sheet</th>
                                <th>Label Header QTY</th>
                                <th class="text-center">Kolom Asal</th>
                                <th class="text-center">Urutan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbTierHeadersList">
                            <?php foreach (array_merge($all_headers_utama, $all_headers_abc) as $th): ?>
                            <tr>
                                <td><span class="badge badge-secondary"><?= html_escape($th['sheet_type']) ?></span></td>
                                <td><strong><?= html_escape($th['header_label']) ?></strong></td>
                                <td class="text-center"><?= html_escape($th['excel_col_key']) ?></td>
                                <td class="text-center"><?= (int)$th['sort_order'] ?></td>
                                <td class="text-center">
                                    <?= (int)$th['is_active'] === 1 ? '<span class="badge badge-success">AKTIF</span>' : '<span class="badge badge-danger">NONAKTIF</span>' ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-edit-th" data-th='<?= html_escape(json_encode($th)) ?>'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-warning btn-toggle-th" data-id="<?= (int)$th['id_header'] ?>" data-sheet="<?= html_escape($th['sheet_type']) ?>" data-label="<?= html_escape($th['header_label']) ?>" data-sort="<?= (int)$th['sort_order'] ?>" data-active="<?= (int)$th['is_active'] === 1 ? 0 : 1 ?>">
                                        <i class="fas fa-power-off"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     MODAL 3: SINKRONISASI ITEM NON-MASTER KE TBPO_BARANG
     ========================================================================= -->
<div class="modal fade" id="modalSyncMaster" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-primary text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-link mr-2"></i>Sinkronisasi Item Non-Master ke <code>tbpo_barang</code></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formSyncMaster">
                <div class="modal-body p-4">
                    <input type="hidden" name="id_item" id="smIdItem">
                    <div class="alert alert-light border small mb-3">
                        Item Excel: <strong id="smItemDesc" class="text-dark"></strong>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold">Pilih Tindakan Sinkronisasi</label>
                        <select name="sync_mode" id="smSyncMode" class="form-control form-control-sm font-weight-bold">
                            <option value="LINK_EXISTING">1. Tautkan ke Barang Existing di tbpo_barang</option>
                            <option value="REGISTER_NEW">2. Daftarkan sebagai Barang Baru ke tbpo_barang</option>
                        </select>
                    </div>

                    <div id="smBoxLinkExisting">
                        <label class="small font-weight-bold">Cari Barang Existing di Master Barang (<code>tbpo_barang</code>)</label>
                        <select id="smSelectMaster" class="form-control form-control-sm" style="width:100%;"></select>
                    </div>

                    <div id="smBoxRegisterNew" class="d-none">
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold">Kode Barang Baru (Kosongkan untuk Auto-Generate)</label>
                            <input type="text" id="smNewKode" class="form-control form-control-sm" placeholder="Contoh: QAMIN01">
                        </div>
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold">Nama Barang Baru di <code>tbpo_barang</code></label>
                            <input type="text" name="nama_barang" id="smNewNama" class="form-control form-control-sm">
                        </div>
                        <div class="form-row">
                            <div class="col-6">
                                <label class="small font-weight-bold">Satuan</label>
                                <input type="text" name="satuan" id="smNewSatuan" class="form-control form-control-sm" value="Btl">
                            </div>
                            <div class="col-6">
                                <label class="small font-weight-bold">Kelompok Barang</label>
                                <input type="text" name="kelompok_barang" class="form-control form-control-sm" value="Obat">
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="kode_barang" id="smFinalKode">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold"><i class="fas fa-check mr-1"></i> Proses Sinkronisasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================================
     MODAL 4: HISTORI PERUBAHAN HARGA (tb_pricelist_change_logs)
     ========================================================================= -->
<div class="modal fade" id="modalHistoryLog" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-dark text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-history mr-2"></i>Histori Perubahan Pricelist: <span id="histModalTitle"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm small mb-0" id="tbHistoryLog">
                        <thead class="thead-dark">
                            <tr>
                                <th>Waktu</th>
                                <th>Field / Tier</th>
                                <th>Nilai Lama</th>
                                <th>Nilai Baru</th>
                                <th>Tgl Info</th>
                                <th>Asal Info</th>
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

<!-- =========================================================================
     MODAL 5: IMPORT / SYNC FILE EXCEL (.xlsx)
     ========================================================================= -->
<div class="modal fade" id="modalImportExcel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-warning text-dark border-0 py-3">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-file-excel mr-2"></i>Import / Sinkronisasi File Excel Pricelist</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formImportExcel" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <p class="small text-muted">
                        Unggah file <code>.xlsx</code> baru atau biarkan kosong untuk menyinkronkan ulang dari file default <code>db/Pricelist New sekali 1 ( Bram ).xlsx</code> menggunakan parser native PHP.
                    </p>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Pilih File Excel (.xlsx) — Opsional</label>
                        <input type="file" name="excel_file" class="form-control-file" accept=".xlsx,.xlsm">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold" id="btnSubmitImportExcel">
                        <i class="fas fa-play mr-1"></i> Jalankan Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var baseUrl = '<?= base_url() ?>';
    var viewConfig = <?= json_encode($view_config) ?>;
    var allowedCols = viewConfig.allowed_columns || [];
    var allowedActs = viewConfig.allowed_actions || [];
    var headersUtama = <?= json_encode($headers_utama) ?>;
    var headersAbc = <?= json_encode($headers_abc) ?>;
    var previewParams = <?= json_encode($isPreview ? ['preview_type' => $this->input->get('preview_type'), 'preview_value' => $this->input->get('preview_value')] : []) ?>;

    var dtUtama = null;
    var dtMulsa = null;
    var dtAbc = null;
    var dtHpp = null;
    var activeSheetTab = '<?= $firstTab ?>';

    function hasCol(c) { return allowedCols.indexOf(c) !== -1; }
    function hasAct(a) { return allowedActs.indexOf(a) !== -1; }
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function fmtRp(v) {
        var n = parseFloat(v || 0);
        if (!n) return '<span class="text-muted">-</span>';
        return 'Rp ' + n.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }

    if ($.fn.select2) {
        $('.select2-basic').select2({ theme: 'bootstrap4', width: '100%' });
        $('#smSelectMaster').select2({
            theme: 'bootstrap4',
            dropdownParent: $('#modalSyncMaster'),
            placeholder: 'Ketik kode atau nama barang di tbpo_barang...',
            ajax: {
                url: baseUrl + 'pricelist/search_master_barang',
                dataType: 'json',
                delay: 250,
                data: function (p) { return { q: p.term || '' }; },
                processResults: function (d) { return d; }
            }
        });
    }

    function wrapEditable(valHtml, rawVal, r, field, idHeader) {
        if (!hasAct('inline_edit')) return valHtml;
        return '<span class="inline-editable" data-id="' + r.id_item + '" data-kode="' + esc(r.kode_barang || '') + '" data-sheet="' + esc(r.sheet_type) + '" data-field="' + field + '" data-header="' + (idHeader || 0) + '" data-raw="' + esc(rawVal || '') + '" title="Klik untuk ubah cepat">' + valHtml + '</span>';
    }

    // =========================================================================
    // 1. RENDER TABEL UTAMA (MENDUKUNG MODE RINGKAS BADGE & SPREADSHEET LEBAR)
    // =========================================================================
    function buildUtamaTable() {
        if (dtUtama) {
            dtUtama.destroy();
            dtUtama = null;
        }
        var mode = $('#utamaDisplayMode').val() || 'BADGE';
        var thHtml = '<tr><th width="35" class="text-center">No</th>';
        var cols = [{ data: null, orderable: false, className: 'text-center', render: function (d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } }];

        if (hasCol('kode_barang')) {
            thHtml += '<th>Kode Barang</th>';
            cols.push({
                data: 'kode_barang',
                render: function (v, t, r) {
                    var badge = parseInt(r.is_master_linked, 10) === 1
                        ? '<span class="badge badge-success ml-1">Master</span>'
                        : '<span class="badge badge-danger ml-1">Non-Master</span>';
                    var syncBtn = (parseInt(r.is_master_linked, 10) === 0 && hasAct('sync_master') && parseInt(r.id_item, 10) > 0)
                        ? '<div class="mt-1"><button type="button" class="btn btn-xs btn-outline-primary btn-sync-master" data-id="' + r.id_item + '" data-kode="' + esc(r.kode_barang || '') + '" data-desc="' + esc(r.deskripsi) + '"><i class="fas fa-link mr-1"></i>Tautkan / Daftar</button></div>'
                        : '';
                    return '<div><strong class="text-primary">' + esc(v || '-') + '</strong>' + badge + syncBtn + '</div>';
                }
            });
        }
        if (hasCol('deskripsi')) {
            thHtml += '<th>Deskripsi</th>';
            cols.push({
                data: 'deskripsi',
                render: function (v, t, r) {
                    var promo = r.catatan_promo ? '<div class="mt-1"><span class="promo-note-badge"><i class="fas fa-gift mr-1"></i>' + esc(r.catatan_promo) + '</span></div>' : '';
                    return '<div class="font-weight-bold text-dark">' + esc(v) + '</div>' + promo;
                }
            });
        }
        if (hasCol('kategori')) {
            thHtml += '<th class="text-center">Kat</th>';
            cols.push({
                data: 'kategori',
                className: 'text-center',
                render: function (v, t, r) {
                    var html = v ? '<span class="kat-pill kat-' + esc(v) + '">' + esc(v) + '</span>' : '<span class="text-muted">-</span>';
                    return wrapEditable(html, v, r, 'kategori', 0);
                }
            });
        }
        if (hasCol('suplier')) {
            thHtml += '<th>Suplier</th>';
            cols.push({ data: 'suplier', render: function (v) { return '<span class="small">' + esc(v || '-') + '</span>'; } });
        }
        if (hasCol('hpp_lpb')) {
            thHtml += '<th class="text-right">HPP Avg LPB</th>';
            cols.push({
                data: 'hpp_avg_dpp',
                className: 'text-right',
                render: function (v, t, r) {
                    var dpp = parseFloat(v || 0);
                    if (!dpp) return '<span class="text-muted small">-</span>';
                    var mPct = r.margin_vs_hpp_pct != null ? '<div class="small font-weight-bold ' + (r.is_below_hpp ? 'text-danger' : 'text-success') + '">Margin: ' + r.margin_vs_hpp_pct + '%</div>' : '';
                    return '<div class="small font-weight-bold">' + fmtRp(dpp) + '</div>' + mPct;
                }
            });
        }
        if (hasCol('harga_r1')) {
            thHtml += '<th class="text-right">Harga Terendah / R1</th>';
            cols.push({
                data: 'harga_r1_nominal',
                className: 'text-right',
                render: function (v, t, r) {
                    var warn = r.is_below_hpp ? ' <span class="badge badge-danger" title="Di bawah HPP LPB!"><i class="fas fa-exclamation-triangle"></i> &lt;HPP</span>' : '';
                    var note = r.harga_r1_catatan ? '<div class="small text-warning font-weight-bold">' + esc(r.harga_r1_catatan) + '</div>' : '';
                    var disp = '<span class="font-weight-bold text-success">' + fmtRp(v) + '</span>' + warn + note;
                    return wrapEditable(disp, r.harga_r1_raw || v, r, 'harga_r1', 0);
                }
            });
        }
        if (hasCol('harga_r2')) {
            thHtml += '<th class="text-right">Harga Ecer / Kios / R2</th>';
            cols.push({
                data: 'harga_r2_nominal',
                className: 'text-right',
                render: function (v, t, r) {
                    return wrapEditable('<span class="font-weight-bold">' + fmtRp(v) + '</span>', r.harga_r2_raw || v, r, 'harga_r2', 0);
                }
            });
        }
        if (hasCol('harga_program')) {
            thHtml += '<th class="text-right">Harga Program</th>';
            cols.push({
                data: 'harga_program_nominal',
                className: 'text-right',
                render: function (v, t, r) {
                    var txt = parseFloat(v || 0) > 0 ? fmtRp(v) : (r.harga_program_catatan ? '<span class="promo-note-badge">' + esc(r.harga_program_catatan) + '</span>' : '<span class="text-muted">-</span>');
                    return wrapEditable(txt, r.harga_program_raw || v, r, 'harga_program', 0);
                }
            });
        }
        if (hasCol('tier_qty')) {
            if (mode === 'BADGE') {
                thHtml += '<th>Harga Tier QTY (Ringkas)</th>';
                cols.push({
                    data: 'tiers',
                    orderable: false,
                    render: function (tiers) {
                        if (!tiers || Object.keys(tiers).length === 0) return '<span class="text-muted">-</span>';
                        var out = '';
                        Object.keys(tiers).forEach(function (hid) {
                            var tObj = tiers[hid];
                            var pStr = tObj.harga_nominal > 0 ? fmtRp(tObj.harga_nominal) : '';
                            var cStr = tObj.catatan_promo ? ' (' + esc(tObj.catatan_promo) + ')' : '';
                            out += '<span class="tier-badge">' + esc(tObj.header_label) + ': ' + pStr + cStr + '</span>';
                        });
                        return out;
                    }
                });
            } else {
                headersUtama.forEach(function (hdr) {
                    thHtml += '<th class="text-right bg-info">' + esc(hdr.header_label) + '</th>';
                    cols.push({
                        data: null,
                        orderable: false,
                        className: 'text-right',
                        render: function (d, t, r) {
                            var cell = (r.tiers && r.tiers[hdr.id_header]) ? r.tiers[hdr.id_header] : null;
                            var disp = cell ? (cell.harga_nominal > 0 ? fmtRp(cell.harga_nominal) : '') + (cell.catatan_promo ? '<div class="small text-warning">' + esc(cell.catatan_promo) + '</div>' : '') : '<span class="text-muted">-</span>';
                            var raw = cell ? (cell.raw_value || cell.harga_nominal) : '';
                            return wrapEditable(disp, raw, r, 'tier_qty', hdr.id_header);
                        }
                    });
                });
            }
        }
        if (hasCol('keterangan')) {
            thHtml += '<th>Ket.</th>';
            cols.push({
                data: 'keterangan',
                render: function (v, t, r) { return wrapEditable('<span class="small">' + esc(v || '-') + '</span>', v, r, 'keterangan', 0); }
            });
        }
        if (hasCol('tgl_info')) {
            thHtml += '<th>Tgl Info</th>';
            cols.push({
                data: 'tgl_info_text',
                render: function (v, t, r) {
                    var d = v || r.tgl_info_date || '-';
                    return wrapEditable('<span class="small">' + esc(d) + '</span>', d === '-' ? '' : d, r, 'tgl_info', 0);
                }
            });
        }
        if (hasCol('asal_info')) {
            thHtml += '<th>Asal Info Perubahan</th>';
            cols.push({
                data: 'asal_info',
                render: function (v, t, r) { return wrapEditable('<span class="small text-muted">' + esc(v || '-') + '</span>', v, r, 'asal_info', 0); }
            });
        }

        thHtml += '<th width="75" class="text-center">Aksi</th></tr>';
        cols.push({
            data: null,
            orderable: false,
            className: 'text-center',
            render: function (d, t, r) {
                var enc = encodeURIComponent(JSON.stringify(r));
                var btns = '<div class="btn-group btn-group-xs">';
                if (hasAct('modal_edit')) {
                    btns += '<button type="button" class="btn btn-xs btn-primary btn-open-modal-edit" data-item="' + enc + '" title="Edit Detail & Tier QTY"><i class="fas fa-edit"></i></button>';
                }
                if (hasAct('view_history')) {
                    btns += '<button type="button" class="btn btn-xs btn-outline-secondary btn-open-history" data-id="' + r.id_item + '" data-kode="' + esc(r.kode_barang || '') + '" data-desc="' + esc(r.deskripsi) + '" title="Histori Perubahan"><i class="fas fa-history"></i></button>';
                }
                btns += '</div>';
                return btns;
            }
        });

        $('#utamaTableWrapper').html('<table class="table table-bordered table-hover table-sm table-pl w-100" id="tbUtamaDynamic"><thead>' + thHtml + '</thead><tbody></tbody></table>');

        dtUtama = $('#tbUtamaDynamic').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            ordering: false,
            ajax: {
                url: baseUrl + 'pricelist/data',
                type: 'POST',
                data: function (d) {
                    d.sheet_type = 'UTAMA';
                    d.master_status = $('#utamaFilterMasterStatus').val();
                    d.suplier = $('#utamaFilterSuplier').val();
                    d.kategori = $('#utamaFilterKategori').val();
                    d.keyword = $('#utamaSearch').val();
                    if (previewParams.preview_type) {
                        d.preview_type = previewParams.preview_type;
                        d.preview_value = previewParams.preview_value;
                    }
                }
            },
            columns: cols,
            dom: 'rtip'
        });
    }

    if ($('#utamaTableWrapper').length) {
        buildUtamaTable();
    }
    $('#utamaDisplayMode').on('change', buildUtamaTable);
    $('#utamaFilterMasterStatus, #utamaFilterSuplier, #utamaFilterKategori').on('change', function () {
        if (dtUtama) dtUtama.ajax.reload();
    });
    $('#btnUtamaFilter').on('click', function () { if (dtUtama) dtUtama.ajax.reload(); });
    $('#utamaSearch').on('keyup', function (e) { if (e.key === 'Enter' && dtUtama) dtUtama.ajax.reload(); });

    // =========================================================================
    // 2. RENDER TAB 2: PL MULSA JAVA CARLOS (/ROLL & /KG ESTIMASI)
    // =========================================================================
    function initOrReloadMulsa() {
        if (dtMulsa) {
            dtMulsa.ajax.reload();
            return;
        }
        dtMulsa = $('#tbMulsa').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 50,
            ordering: false,
            ajax: {
                url: baseUrl + 'pricelist/data',
                type: 'POST',
                data: function (d) {
                    d.sheet_type = 'MULSA';
                    d.sub_group_periode = $('#mulsaFilterPeriode').val();
                    d.keyword = $('#mulsaSearch').val();
                    if (previewParams.preview_type) {
                        d.preview_type = previewParams.preview_type;
                        d.preview_value = previewParams.preview_value;
                    }
                }
            },
            columns: [
                { data: null, className: 'text-center', render: function (d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } },
                { data: 'sub_group_periode', render: function (v) { return '<span class="periode-banner">' + esc(v || '-') + '</span>'; } },
                {
                    data: 'kode_barang',
                    render: function (v, t, r) {
                        var b = parseInt(r.is_master_linked, 10) === 1 ? '<span class="badge badge-success ml-1">Master</span>' : '<span class="badge badge-warning ml-1">Non-Master</span>';
                        return '<strong>' + esc(v || '-') + '</strong>' + b;
                    }
                },
                { data: 'deskripsi', render: function (v) { return '<strong class="text-dark">' + esc(v) + '</strong>'; } },
                { data: 'berat_roll_kg', className: 'text-center', render: function (v) { return parseFloat(v) > 0 ? '<strong>' + parseFloat(v) + ' Kg</strong>' : '-'; } },
                {
                    data: 'harga_r1_nominal',
                    className: 'text-right',
                    render: function (v, t, r) {
                        if (v == null) return '<span class="text-muted">Disembunyikan</span>';
                        var nom = parseFloat(v || 0);
                        var unit = r.satuan_basis || 'ROLL';
                        var html = '<div class="font-weight-bold text-success">' + fmtRp(nom) + ' / ' + esc(unit === 'KG' ? 'Kg' : 'Roll') + '</div>';
                        if (unit === 'KG' && parseFloat(r.estimasi_harga_roll || 0) > 0) {
                            html += '<div class="small text-primary font-weight-bold">&approx; ' + fmtRp(r.estimasi_harga_roll) + ' / Roll (' + parseFloat(r.berat_roll_kg) + ' Kg)</div>';
                        }
                        return wrapEditable(html, r.harga_r1_raw || nom, r, 'harga_r1', 0);
                    }
                },
                {
                    data: 'catatan_promo',
                    render: function (v, t, r) {
                        var txt = v ? '<span class="promo-note-badge"><i class="fas fa-gift mr-1"></i>' + esc(v) + '</span>' : '<span class="text-muted">-</span>';
                        return wrapEditable(txt, v, r, 'harga_program', 0);
                    }
                },
                {
                    data: null,
                    className: 'text-center',
                    render: function (d, t, r) {
                        var enc = encodeURIComponent(JSON.stringify(r));
                        var btns = '<div class="btn-group btn-group-xs">';
                        if (hasAct('modal_edit')) btns += '<button type="button" class="btn btn-xs btn-primary btn-open-modal-edit" data-item="' + enc + '"><i class="fas fa-edit"></i></button>';
                        if (hasAct('view_history')) btns += '<button type="button" class="btn btn-xs btn-outline-secondary btn-open-history" data-id="' + r.id_item + '" data-kode="' + esc(r.kode_barang || '') + '" data-desc="' + esc(r.deskripsi) + '"><i class="fas fa-history"></i></button>';
                        btns += '</div>';
                        return btns;
                    }
                }
            ],
            dom: 'rtip'
        });
    }

    $('#btnMulsaFilter').on('click', initOrReloadMulsa);
    $('#mulsaFilterPeriode').on('change', initOrReloadMulsa);
    $('#mulsaSearch').on('keyup', function (e) { if (e.key === 'Enter') initOrReloadMulsa(); });

    // =========================================================================
    // 3. RENDER TAB 3: PL PRODUK ABC (SE)
    // =========================================================================
    function buildAbcTable() {
        if (dtAbc) {
            dtAbc.destroy();
            dtAbc = null;
        }
        var mode = $('#abcDisplayMode').val() || 'BADGE';
        var th = '<tr><th width="35" class="text-center">No</th>';
        var cols = [{ data: null, className: 'text-center', render: function (d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } }];

        if (hasCol('tgl_info')) {
            th += '<th>Tgl Perubahan</th>';
            cols.push({ data: 'tgl_info_text', render: function (v, t, r) { return wrapEditable('<span class="small">' + esc(v || r.tgl_info_date || '-') + '</span>', v || r.tgl_info_date, r, 'tgl_info', 0); } });
        }
        if (hasCol('kode_barang')) {
            th += '<th>Kode Barang</th>';
            cols.push({
                data: 'kode_barang',
                render: function (v, t, r) {
                    var b = parseInt(r.is_master_linked, 10) === 1 ? '<span class="badge badge-success ml-1">Master</span>' : '<span class="badge badge-danger ml-1">Non-Master</span>';
                    return '<strong>' + esc(v || '-') + '</strong>' + b;
                }
            });
        }
        if (hasCol('suplier')) {
            th += '<th>Suplier</th>';
            cols.push({ data: 'suplier', render: function (v) { return '<span class="small">' + esc(v || '-') + '</span>'; } });
        }
        if (hasCol('deskripsi')) {
            th += '<th>Deskripsi</th>';
            cols.push({ data: 'deskripsi', render: function (v) { return '<strong>' + esc(v) + '</strong>'; } });
        }
        if (hasCol('kategori')) {
            th += '<th class="text-center">Kat</th>';
            cols.push({
                data: 'kategori',
                className: 'text-center',
                render: function (v, t, r) {
                    var html = v ? '<span class="kat-pill kat-' + esc(v) + '">' + esc(v) + '</span>' : '-';
                    return wrapEditable(html, v, r, 'kategori', 0);
                }
            });
        }
        if (hasCol('harga_r1')) {
            th += '<th class="text-right">Harga</th>';
            cols.push({
                data: 'harga_r1_nominal',
                className: 'text-right',
                render: function (v, t, r) { return wrapEditable('<strong class="text-success">' + fmtRp(v) + '</strong>', r.harga_r1_raw || v, r, 'harga_r1', 0); }
            });
        }
        if (hasCol('harga_program')) {
            th += '<th class="text-right">Harga Program</th>';
            cols.push({
                data: 'harga_program_nominal',
                className: 'text-right',
                render: function (v, t, r) {
                    var disp = parseFloat(v || 0) > 0 ? fmtRp(v) : (r.harga_program_catatan ? '<span class="promo-note-badge">' + esc(r.harga_program_catatan) + '</span>' : '<span class="text-muted">-</span>');
                    return wrapEditable(disp, r.harga_program_raw || v, r, 'harga_program', 0);
                }
            });
        }
        if (hasCol('tier_qty')) {
            if (mode === 'BADGE') {
                th += '<th>Tier QTY</th>';
                cols.push({
                    data: 'tiers',
                    render: function (tiers) {
                        if (!tiers || Object.keys(tiers).length === 0) return '<span class="text-muted">-</span>';
                        var out = '';
                        Object.keys(tiers).forEach(function (hid) {
                            var tObj = tiers[hid];
                            out += '<span class="tier-badge">' + esc(tObj.header_label) + ': ' + fmtRp(tObj.harga_nominal) + '</span>';
                        });
                        return out;
                    }
                });
            } else {
                headersAbc.forEach(function (hdr) {
                    th += '<th class="text-right bg-info">' + esc(hdr.header_label) + '</th>';
                    cols.push({
                        data: null,
                        className: 'text-right',
                        render: function (d, t, r) {
                            var c = (r.tiers && r.tiers[hdr.id_header]) ? r.tiers[hdr.id_header] : null;
                            return wrapEditable(c ? fmtRp(c.harga_nominal) : '<span class="text-muted">-</span>', c ? c.raw_value : '', r, 'tier_qty', hdr.id_header);
                        }
                    });
                });
            }
        }
        th += '<th width="75" class="text-center">Aksi</th></tr>';
        cols.push({
            data: null,
            className: 'text-center',
            render: function (d, t, r) {
                var enc = encodeURIComponent(JSON.stringify(r));
                var b = '<div class="btn-group btn-group-xs">';
                if (hasAct('modal_edit')) b += '<button type="button" class="btn btn-xs btn-primary btn-open-modal-edit" data-item="' + enc + '"><i class="fas fa-edit"></i></button>';
                if (hasAct('view_history')) b += '<button type="button" class="btn btn-xs btn-outline-secondary btn-open-history" data-id="' + r.id_item + '" data-kode="' + esc(r.kode_barang || '') + '" data-desc="' + esc(r.deskripsi) + '"><i class="fas fa-history"></i></button>';
                b += '</div>';
                return b;
            }
        });

        $('#abcTableWrapper').html('<table class="table table-bordered table-hover table-sm table-pl w-100" id="tbAbcDynamic"><thead>' + th + '</thead><tbody></tbody></table>');

        dtAbc = $('#tbAbcDynamic').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            ordering: false,
            ajax: {
                url: baseUrl + 'pricelist/data',
                type: 'POST',
                data: function (d) {
                    d.sheet_type = 'PRODUK_ABC';
                    d.suplier = $('#abcFilterSuplier').val();
                    d.kategori = $('#abcFilterKategori').val();
                    d.keyword = $('#abcSearch').val();
                    if (previewParams.preview_type) {
                        d.preview_type = previewParams.preview_type;
                        d.preview_value = previewParams.preview_value;
                    }
                }
            },
            columns: cols,
            dom: 'rtip'
        });
    }

    $('#abcDisplayMode').on('change', buildAbcTable);
    $('#abcFilterSuplier, #abcFilterKategori').on('change', function () { if (dtAbc) dtAbc.ajax.reload(); });
    $('#btnAbcFilter').on('click', function () { if (dtAbc) dtAbc.ajax.reload(); });
    $('#abcSearch').on('keyup', function (e) { if (e.key === 'Enter' && dtAbc) dtAbc.ajax.reload(); });

    // =========================================================================
    // 4. RENDER TAB 4: KALKULASI HPP AVERAGE LPB
    // =========================================================================
    function initOrReloadHpp() {
        if (dtHpp) {
            dtHpp.ajax.reload();
            return;
        }
        dtHpp = $('#tbHppLpb').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 25,
            ordering: false,
            ajax: {
                url: baseUrl + 'pricelist/hpp_data',
                type: 'POST',
                data: function (d) { d.keyword = $('#hppSearch').val(); }
            },
            columns: [
                { data: null, className: 'text-center', render: function (d, t, r, m) { return m.row + m.settings._iDisplayStart + 1; } },
                { data: null, render: function (d, t, r) { return '<strong class="text-primary">' + esc(r.kd_barang) + '</strong><br><span>' + esc(r.nama_barang) + '</span>'; } },
                { data: 'satuan', className: 'text-center' },
                { data: 'total_qty_lpb', className: 'text-right', render: function (v) { return parseFloat(v || 0).toLocaleString('id-ID'); } },
                { data: 'hpp_avg_dpp', className: 'text-right font-weight-bold', render: function (v) { return fmtRp(v); } },
                { data: 'hpp_avg_inc_ppn', className: 'text-right text-info', render: function (v) { return fmtRp(v); } },
                { data: 'harga_r1_pricelist', className: 'text-right font-weight-bold text-success', render: function (v) { return fmtRp(v); } },
                {
                    data: null,
                    className: 'text-center',
                    render: function (d, t, r) {
                        var hpp = parseFloat(r.hpp_avg_dpp || 0);
                        var r1 = parseFloat(r.harga_r1_pricelist || 0);
                        if (!hpp || !r1) return '-';
                        var m = (((r1 - hpp) / r1) * 100).toFixed(2);
                        var cls = r1 < hpp ? 'badge-danger' : 'badge-success';
                        return '<span class="badge ' + cls + '">' + m + '%</span>';
                    }
                },
                { data: 'last_lpb_date', className: 'text-center', render: function (v) { return esc(v || '-'); } }
            ],
            dom: 'rtip'
        });
    }

    $('#btnHppFilter').on('click', initOrReloadHpp);
    $('#hppSearch').on('keyup', function (e) { if (e.key === 'Enter') initOrReloadHpp(); });

    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var sheet = $(e.target).data('sheet');
        activeSheetTab = sheet;
        if (sheet === 'UTAMA' && !dtUtama) buildUtamaTable();
        else if (sheet === 'MULSA') initOrReloadMulsa();
        else if (sheet === 'PRODUK_ABC' && !dtAbc) buildAbcTable();
        else if (sheet === 'HPP_LPB') initOrReloadHpp();
    });

    if (activeSheetTab === 'MULSA') initOrReloadMulsa();
    else if (activeSheetTab === 'PRODUK_ABC') buildAbcTable();
    else if (activeSheetTab === 'HPP_LPB') initOrReloadHpp();

    function reloadCurrentDataTable() {
        if (dtUtama) dtUtama.ajax.reload(null, false);
        if (dtMulsa) dtMulsa.ajax.reload(null, false);
        if (dtAbc) dtAbc.ajax.reload(null, false);
        if (dtHpp) dtHpp.ajax.reload(null, false);
    }

    // =========================================================================
    // 5. INLINE QUICK-EDIT (KLIK SEL LANGSUNG UBAH & SIMPAN VIA AJAX)
    // =========================================================================
    $(document).on('click', '.inline-editable', function () {
        var $span = $(this);
        if ($span.find('input').length > 0) return;

        var idItem = $span.data('id');
        var kode = $span.data('kode');
        var sheet = $span.data('sheet');
        var field = $span.data('field');
        var idHeader = $span.data('header');
        var rawVal = String($span.attr('data-raw') || '');
        var origHtml = $span.html();

        var $input = $('<input type="text" class="form-control form-control-sm d-inline-block" style="min-width:110px; max-width:180px;">').val(rawVal);
        $span.empty().append($input);
        $input.focus().select();

        var committed = false;
        function saveInline() {
            if (committed) return;
            committed = true;
            var newVal = $.trim($input.val());
            if (newVal === rawVal) {
                $span.html(origHtml);
                return;
            }
            $span.html('<i class="fas fa-spinner fa-spin text-primary"></i>');
            $.post(baseUrl + 'pricelist/inline_edit', {
                id_item: idItem,
                kode_barang: kode,
                sheet_type: sheet,
                field: field,
                id_header: idHeader,
                value: newVal
            }, function (res) {
                if (res.success) {
                    reloadCurrentDataTable();
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan perubahan.', 'error');
                    $span.html(origHtml);
                }
            }, 'json').fail(function () {
                $span.html(origHtml);
            });
        }

        $input.on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                saveInline();
            } else if (e.key === 'Escape') {
                committed = true;
                $span.html(origHtml);
            }
        });
        $input.on('blur', saveInline);
    });

    // =========================================================================
    // 6. MODAL EDIT DETAIL LENGKAP & MULTI-TIER QTY (+ TAMBAH HEADER QTY CEPAT)
    // =========================================================================
    function renderModalTierInputs(sheetType, itemTiers) {
        var list = sheetType === 'PRODUK_ABC' ? headersAbc : headersUtama;
        var html = '';
        list.forEach(function (h) {
            var valObj = (itemTiers && itemTiers[h.id_header]) ? itemTiers[h.id_header] : null;
            var valStr = valObj ? (valObj.raw_value || valObj.harga_nominal || '') : '';
            html += '<div class="col-md-3 col-sm-6 mb-2">' +
                        '<label class="small font-weight-bold text-muted mb-0">' + esc(h.header_label) + '</label>' +
                        '<input type="text" class="form-control form-control-sm" name="tiers[' + h.id_header + ']" value="' + esc(valStr) + '" placeholder="Nominal / Promo">' +
                    '</div>';
        });
        $('#mdTierInputsContainer').html(html || '<div class="col-12 small text-muted">Tidak ada header Tier QTY untuk sheet ini.</div>');
    }

    $('#btnAddNewItem').on('click', function () {
        var targetSheet = (activeSheetTab === 'MULSA' || activeSheetTab === 'PRODUK_ABC') ? activeSheetTab : 'UTAMA';
        $('#modalEditTitle').text('Tambah Item Pricelist Baru');
        $('#mdIdItem').val(0);
        $('#mdSheetType').val(targetSheet);
        $('#mdKodeBarang, #mdDeskripsi, #mdKategori, #mdPeriode, #mdSuplier, #mdHargaR1, #mdHargaR2, #mdHargaProgram, #mdKeterangan, #mdTglInfo, #mdAsalInfo').val('');
        $('#mdSatuanBasis').val(targetSheet === 'MULSA' ? 'ROLL' : 'PCS');
        $('#mdBeratRoll').val(0);
        $('#mdHppReference').val('Belum ada referensi HPP LPB');
        renderModalTierInputs(targetSheet, {});
        $('#modalEditItem').modal('show');
    });

    $(document).on('click', '.btn-open-modal-edit', function () {
        var r = JSON.parse(decodeURIComponent($(this).attr('data-item')));
        $('#modalEditTitle').text('Edit Detail Pricelist: ' + (r.kode_barang || r.deskripsi));
        $('#mdIdItem').val(r.id_item || 0);
        $('#mdSheetType').val(r.sheet_type || 'UTAMA');
        $('#mdKodeBarang').val(r.kode_barang || '');
        $('#mdDeskripsi').val(r.deskripsi || '');
        $('#mdKategori').val(r.kategori || '');
        $('#mdPeriode').val(r.sub_group_periode || '');
        $('#mdSuplier').val(r.suplier || '');
        $('#mdSatuanBasis').val(r.satuan_basis || 'PCS');
        $('#mdBeratRoll').val(parseFloat(r.berat_roll_kg || 0));

        var hppDpp = parseFloat(r.hpp_avg_dpp || 0);
        var hppInc = parseFloat(r.hpp_avg_inc_ppn || 0);
        $('#mdHppReference').val(hppDpp > 0 ? ('DPP: Rp ' + hppDpp.toLocaleString('id-ID') + ' | Inc PPN: Rp ' + hppInc.toLocaleString('id-ID')) : 'Belum ada data HPP LPB');

        $('#mdHargaR1').val(r.harga_r1_raw || (parseFloat(r.harga_r1_nominal) > 0 ? r.harga_r1_nominal : ''));
        $('#mdHargaR2').val(r.harga_r2_raw || (parseFloat(r.harga_r2_nominal) > 0 ? r.harga_r2_nominal : ''));
        $('#mdHargaProgram').val(r.harga_program_raw || (parseFloat(r.harga_program_nominal) > 0 ? r.harga_program_nominal : (r.catatan_promo || '')));
        $('#mdKeterangan').val(r.keterangan || '');
        $('#mdTglInfo').val(r.tgl_info_text || r.tgl_info_date || '');
        $('#mdAsalInfo').val(r.asal_info || '');

        renderModalTierInputs(r.sheet_type || 'UTAMA', r.tiers || {});
        $('#modalEditItem').modal('show');
    });

    $('#btnQuickAddTierHeader').on('click', function () {
        var lbl = $.trim($('#quickNewTierLabel').val());
        var st = $('#mdSheetType').val() || 'UTAMA';
        if (!lbl) return;
        $.post(baseUrl + 'pricelist/save_qty_header', { sheet_type: st, header_label: lbl }, function (res) {
            if (res.success) {
                $('#quickNewTierLabel').val('');
                var newHdr = { id_header: res.id_header, header_label: res.header_label, sort_order: res.sort_order };
                if (st === 'PRODUK_ABC') headersAbc.push(newHdr);
                else headersUtama.push(newHdr);
                $('#mdTierInputsContainer').append(
                    '<div class="col-md-3 col-sm-6 mb-2">' +
                        '<label class="small font-weight-bold text-info mb-0">' + esc(newHdr.header_label) + ' (Baru)</label>' +
                        '<input type="text" class="form-control form-control-sm border-info" name="tiers[' + newHdr.id_header + ']" placeholder="Isi harga tier...">' +
                    '</div>'
                );
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    $('#formModalSaveItem').on('submit', function (e) {
        e.preventDefault();
        $.post(baseUrl + 'pricelist/save_item', $(this).serialize(), function (res) {
            if (res.success) {
                $('#modalEditItem').modal('hide');
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1300, showConfirmButton: false });
                reloadCurrentDataTable();
            } else {
                Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
            }
        }, 'json');
    });

    // =========================================================================
    // 7. KELOLA HEADER TIER QTY & SINKRONISASI MASTER BARANG
    // =========================================================================
    $('#formAddTierHeader').on('submit', function (e) {
        e.preventDefault();
        $.post(baseUrl + 'pricelist/save_qty_header', $(this).serialize(), function (res) {
            if (res.success) {
                Swal.fire('Berhasil', res.message, 'success').then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    $(document).on('click', '.btn-edit-th', function () {
        var th = $(this).data('th');
        $('#thIdHeader').val(th.id_header);
        $('#thSheetType').val(th.sheet_type);
        $('#thLabel').val(th.header_label);
        $('#thSortOrder').val(th.sort_order);
    });

    $(document).on('click', '.btn-toggle-th', function () {
        var $b = $(this);
        $.post(baseUrl + 'pricelist/save_qty_header', {
            id_header: $b.data('id'),
            sheet_type: $b.data('sheet'),
            header_label: $b.data('label'),
            sort_order: $b.data('sort'),
            is_active: $b.data('active')
        }, function (res) {
            if (res.success) location.reload();
        }, 'json');
    });

    $(document).on('click', '.btn-sync-master', function () {
        var $b = $(this);
        $('#smIdItem').val($b.data('id'));
        $('#smItemDesc').text(($b.data('kode') ? $b.data('kode') + ' — ' : '') + $b.data('desc'));
        $('#smNewKode').val($b.data('kode') || '');
        $('#smNewNama').val($b.data('desc') || '');
        $('#modalSyncMaster').modal('show');
    });

    $('#smSyncMode').on('change', function () {
        var m = $(this).val();
        $('#smBoxLinkExisting').toggleClass('d-none', m !== 'LINK_EXISTING');
        $('#smBoxRegisterNew').toggleClass('d-none', m !== 'REGISTER_NEW');
    });

    $('#formSyncMaster').on('submit', function (e) {
        e.preventDefault();
        var mode = $('#smSyncMode').val();
        var kd = mode === 'LINK_EXISTING' ? $('#smSelectMaster').val() : $('#smNewKode').val();
        $('#smFinalKode').val(kd || '');
        $.post(baseUrl + 'pricelist/sync_master', $(this).serialize(), function (res) {
            if (res.success) {
                $('#modalSyncMaster').modal('hide');
                Swal.fire('Berhasil', res.message, 'success');
                reloadCurrentDataTable();
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // =========================================================================
    // 8. HISTORI, IMPORT/EXPORT EXCEL, RECALCULATE HPP, & KONFIGURASI VIEW
    // =========================================================================
    $(document).on('click', '.btn-open-history', function () {
        var idItem = $(this).data('id');
        var kode = $(this).data('kode');
        var desc = $(this).data('desc');
        $('#histModalTitle').text((kode ? kode + ' — ' : '') + desc);
        var $tb = $('#tbHistoryLog tbody').html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>');
        $('#modalHistoryLog').modal('show');

        $.get(baseUrl + 'pricelist/history', { id_item: idItem, kode_barang: kode }, function (res) {
            if (!res.success || !res.data || res.data.length === 0) {
                $tb.html('<tr><td colspan="7" class="text-center text-muted py-3">Belum ada histori perubahan untuk item ini.</td></tr>');
                return;
            }
            var html = '';
            res.data.forEach(function (h) {
                html += '<tr>' +
                    '<td>' + esc(h.changed_at) + '</td>' +
                    '<td><span class="badge badge-info">' + esc(h.field_name) + '</span></td>' +
                    '<td>' + esc(h.old_value || '-') + '</td>' +
                    '<td class="font-weight-bold text-success">' + esc(h.new_value || '-') + '</td>' +
                    '<td>' + esc(h.tgl_info || '-') + '</td>' +
                    '<td>' + esc(h.asal_info || '-') + '</td>' +
                    '<td>' + esc(h.changed_by || '-') + '</td>' +
                    '</tr>';
            });
            $tb.html(html);
        }, 'json');
    });

    $('#formImportExcel').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        var $btn = $('#btnSubmitImportExcel').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');
        $.ajax({
            url: baseUrl + 'pricelist/import_excel',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                $btn.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Jalankan Import');
                if (res.success) {
                    $('#modalImportExcel').modal('hide');
                    Swal.fire('Impor Berhasil', res.message, 'success').then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function () {
                $btn.prop('disabled', false).html('<i class="fas fa-play mr-1"></i> Jalankan Import');
                Swal.fire('Error', 'Gagal memproses file Excel.', 'error');
            }
        });
    });

    $('#btnExportActiveTab').on('click', function () {
        var st = (activeSheetTab === 'MULSA' || activeSheetTab === 'PRODUK_ABC') ? activeSheetTab : 'UTAMA';
        var q = { sheet_type: st };
        if (st === 'UTAMA') {
            q.master_status = $('#utamaFilterMasterStatus').val();
            q.suplier = $('#utamaFilterSuplier').val();
            q.kategori = $('#utamaFilterKategori').val();
            q.keyword = $('#utamaSearch').val();
        } else if (st === 'MULSA') {
            q.sub_group_periode = $('#mulsaFilterPeriode').val();
            q.keyword = $('#mulsaSearch').val();
        } else if (st === 'PRODUK_ABC') {
            q.suplier = $('#abcFilterSuplier').val();
            q.kategori = $('#abcFilterKategori').val();
            q.keyword = $('#abcSearch').val();
        }
        if (previewParams.preview_type) {
            q.preview_type = previewParams.preview_type;
            q.preview_value = previewParams.preview_value;
        }
        window.open(baseUrl + 'pricelist/export_excel?' + $.param(q), '_blank');
    });

    $('#btnRecalculateHpp').on('click', function () {
        var $b = $(this).prop('disabled', true);
        $.post(baseUrl + 'pricelist/recalculate', function (res) {
            $b.prop('disabled', false);
            Swal.fire('Selesai', 'Berhasil menghitung ulang HPP Average LPB untuk ' + (res.processed_count || 0) + ' barang.', 'success');
            reloadCurrentDataTable();
        }, 'json');
    });

    // Panel Konfigurasi View & Hak Akses (Tab 5)
    function syncCfgTargetField() {
        var t = $('#cfgTargetType').val();
        $('#cfgTargetGlobal').toggleClass('d-none', t !== 'GLOBAL');
        $('#cfgTargetRole').toggleClass('d-none', t !== 'ROLE');
        $('#cfgTargetUser').toggleClass('d-none', t !== 'USER');
        var val = 'DEFAULT';
        if (t === 'ROLE') val = $('#cfgTargetRole').val();
        else if (t === 'USER') val = $('#cfgTargetUser').val();
        $('#cfgTargetValueHidden').val(val);
    }

    $('#cfgTargetType, #cfgTargetRole, #cfgTargetUser').on('change', syncCfgTargetField);

    $(document).on('click', '.btn-edit-cfg', function () {
        var cfg = $(this).data('cfg');
        $('#cfgTargetType').val(cfg.target_type).trigger('change');
        if (cfg.target_type === 'ROLE') $('#cfgTargetRole').val(cfg.target_value).trigger('change');
        else if (cfg.target_type === 'USER') $('#cfgTargetUser').val(cfg.target_value).trigger('change');

        $('#cfgAllowAccess').prop('checked', parseInt(cfg.allow_access, 10) === 1);
        $('#cfgDisplayMode').val(cfg.default_display_mode || 'BADGE');

        var tabs = JSON.parse(cfg.allowed_tabs_json || '[]');
        var cols = JSON.parse(cfg.allowed_columns_json || '[]');
        var acts = JSON.parse(cfg.allowed_actions_json || '[]');

        $('.cfg-tab-cb').each(function () { $(this).prop('checked', tabs.indexOf($(this).val()) !== -1); });
        $('.cfg-col-cb').each(function () { $(this).prop('checked', cols.indexOf($(this).val()) !== -1); });
        $('.cfg-act-cb').each(function () { $(this).prop('checked', acts.indexOf($(this).val()) !== -1); });
    });

    $('#formViewConfig').on('submit', function (e) {
        e.preventDefault();
        syncCfgTargetField();
        $.post(baseUrl + 'pricelist/save_view_config', $(this).serialize(), function (res) {
            if (res.success) {
                Swal.fire('Tersimpan', res.message, 'success').then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    $('#btnPreviewCurrentConfig').on('click', function () {
        syncCfgTargetField();
        var t = $('#cfgTargetType').val();
        var v = $('#cfgTargetValueHidden').val() || 'DEFAULT';
        window.location.href = baseUrl + 'pricelist?preview_type=' + encodeURIComponent(t) + '&preview_value=' + encodeURIComponent(v);
    });

    $(document).on('click', '.btn-del-cfg', function () {
        var id = $(this).data('id');
        $.post(baseUrl + 'pricelist/delete_view_config', { id_config: id }, function (res) {
            if (res.success) location.reload();
        }, 'json');
    });
});
</script>
