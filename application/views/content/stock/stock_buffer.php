<?php $bufferReadOnly = !empty($buffer_read_only); ?>
<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="Karisma" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <style>
        .buffer-page .kpi-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .buffer-page .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .buffer-page .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .buffer-page .kpi-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }
        .buffer-page .kpi-value {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }
        .buffer-page .badge-status {
            display: inline-block;
            white-space: nowrap;
            padding: 4px 12px;
            font-size: 11px;
            font-weight: 700;
            border-radius: 14px;
            text-transform: none;
            line-height: 1.4;
        }
        .buffer-page .badge-critical { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .buffer-page .badge-under { background: #ffedd5; color: #c2410c; border: 1px solid #fdba74; }
        .buffer-page .badge-warning { background: #fef9c3; color: #a16207; border: 1px solid #fde047; }
        .buffer-page .badge-safe { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .buffer-page .reorder-box {
            display: inline-block;
            font-weight: 800;
            color: #0284c7;
            background: #e0f2fe;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            white-space: nowrap;
        }
        .buffer-page .buffer-table th {
            vertical-align: middle;
            font-size: 12px;
            background-color: #1e293b;
            color: #f8fafc;
        }
        .buffer-page .buffer-table td {
            vertical-align: middle;
            font-size: 13px;
        }
        .buffer-page .edit-min-btn {
            cursor: pointer;
            color: #2563eb;
            margin-left: 4px;
        }
        .buffer-page .edit-min-btn:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }
        .buffer-page .text-under-buffer {
            color: #c2410c;
            font-weight: 700;
        }
        /* Header grup Box/Pcs */
        .buffer-page .buffer-table thead tr.sub-head th {
            background-color: #334155;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 4px 6px;
        }
        .buffer-page .buffer-table th.grp { border-bottom: 1px solid #475569; }
        .buffer-page .buffer-table td.qty-box { font-weight: 700; color: #0f172a; background: #f8fafc; }
        .buffer-page .buffer-table td.qty-pcs { color: #475569; }
        .buffer-page .buffer-table td.qty-zero { color: #cbd5e1; font-weight: 400; }
        .buffer-page .item-meta { font-size: 11px; color: #64748b; }
        /* Badge note barang & notepo */
        .buffer-page .note-badge {
            display: inline-block;
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            margin: 2px 3px 0 0;
            white-space: nowrap;
        }
        .buffer-page .note-dead { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .buffer-page .note-slow { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .buffer-page .note-sp { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .buffer-page .note-tp { background: #e2e8f0; color: #1e293b; border: 1px solid #94a3b8; }
        .buffer-page .note-empty { background: #f8fafc; color: #64748b; border: 1px dashed #cbd5e1; }
        .buffer-page .note-modal-opt {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 14px; border: 1.5px solid #cbd5e1; border-radius: 6px;
            background: #fff; cursor: pointer; font-weight: 600; font-size: 13px; margin: 0 8px 8px 0;
        }
        .buffer-page .note-modal-opt:hover { border-color: #2563eb; background: #eff6ff; }
        .buffer-page .action-btn-group { display: inline-flex; gap: 4px; align-items: center; justify-content: center; }
    </style>

    <div class="content-wrapper buffer-page">
        <section class="content pt-3">
            <div class="container-fluid">
                <!-- Action Bar & Title -->
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <?php if (!$bufferReadOnly): ?>
                        <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary mr-2" title="Dashboard Home">
                            <i class="fas fa-home"></i>
                        </a>
                        <a href="<?= base_url('stock') ?>" class="btn btn-outline-dark mr-2" title="Stock Control">
                            <i class="fas fa-boxes"></i> Stock Control
                        </a>
                        <?php endif; ?>
                        <div>
                            <h4 class="m-0 font-weight-bold text-dark">Buffer Stock Control & Restock Warning</h4>
                            <small class="text-muted">Monitoring ambang batas minimum persediaan real-time berbasis ERP Ledger</small>
                            <?php if ($bufferReadOnly): ?>
                                <span class="badge badge-info ml-2">Hanya lihat</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-info mr-1" id="btn-refresh" title="Refresh Data">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                        <?php if (!$bufferReadOnly): ?>
                        <a href="#" class="btn btn-success" id="btn-export-csv" title="Export Excel / CSV">
                            <i class="fas fa-file-excel"></i> Export CSV
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- KPI Summary Cards -->
                <div class="row mb-3" id="kpi-cards">
                    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 mb-2">
                        <div class="kpi-card p-3 d-flex align-items-center" id="card-critical" title="Klik untuk filter Critical">
                            <div class="kpi-icon bg-danger text-white mr-3">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div>
                                <div class="kpi-title">Critical / Kosong</div>
                                <div class="kpi-value" id="kpi-critical">0</div>
                                <small class="text-muted">Stok Available = 0</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 mb-2">
                        <div class="kpi-card p-3 d-flex align-items-center" id="card-under" title="Klik untuk filter Under Buffer">
                            <div class="kpi-icon bg-warning text-white mr-3">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                            <div>
                                <div class="kpi-title">Under Buffer</div>
                                <div class="kpi-value" id="kpi-under">0</div>
                                <small class="text-muted">Di bawah batas minimum</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 mb-2">
                        <div class="kpi-card p-3 d-flex align-items-center" id="card-warning" title="Klik untuk filter Warning">
                            <div class="kpi-icon bg-info text-white mr-3">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div>
                                <div class="kpi-title">Warning (Near Limit)</div>
                                <div class="kpi-value" id="kpi-warning">0</div>
                                <small class="text-muted">Stok &le; 120% Target</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-3 col-md-6 col-sm-6 mb-2">
                        <div class="kpi-card p-3 d-flex align-items-center" id="card-reorder" title="Klik untuk lihat rekomendasi reorder">
                            <div class="kpi-icon bg-success text-white mr-3">
                                <i class="fas fa-boxes"></i>
                            </div>
                            <div>
                                <div class="kpi-title">Rekomendasi Reorder</div>
                                <div class="kpi-value"><span id="kpi-reorder-box">0</span> <small style="font-size: 14px;">Box</small></div>
                                <small class="text-muted">Total defisit <span id="kpi-defisit-pcs">0</span> pcs</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Filter & Table Card (Live Nested Filter without Submit Button) -->
                <div class="card card-outline card-primary">
                    <div class="card-header bg-light">
                        <div class="row align-items-end">
                            <div class="col-md-3 col-sm-6 mb-2">
                                <label class="small font-weight-bold mb-1" for="filter-gudang">Filter Gudang</label>
                                <select class="form-control form-control-sm" id="filter-gudang">
                                    <option value="">-- Semua Gudang --</option>
                                    <?php foreach (($gudang_summary ?? []) as $g): ?>
                                        <option value="<?= htmlspecialchars((string)$g['gudang_id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($g['nama_gudang'] ?: ('Gudang ' . $g['gudang_id'])) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <label class="small font-weight-bold mb-1" for="filter-status">Status Alert Buffer</label>
                                <select class="form-control form-control-sm" id="filter-status">
                                    <option value="all">-- Semua Status --</option>
                                    <option value="critical">🔴 Critical (Kosong)</option>
                                    <option value="under_buffer" selected>🟠 Under Buffer (Perlu Restock)</option>
                                    <option value="warning">🟡 Warning (Near Limit)</option>
                                    <option value="safe">🟢 Safe (Aman)</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <label class="small font-weight-bold mb-1" for="filter-note-barang">Note Barang</label>
                                <select class="form-control form-control-sm" id="filter-note-barang">
                                    <option value="all">-- Semua --</option>
                                    <option value="DEAD_STOCK">Dead Stock</option>
                                    <option value="SLOW_MOVING">Slow Moving</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-2">
                                <label class="small font-weight-bold mb-1" for="filter-notepo">Note PO</label>
                                <select class="form-control form-control-sm" id="filter-notepo">
                                    <option value="all">-- Semua --</option>
                                    <option value="SP">SP (Sesuai PO)</option>
                                    <option value="TP">TP (Tidak PO)</option>
                                    <option value="__EMPTY__">Belum Set (SP/TP Kosong)</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-12 mb-2">
                                <label class="small font-weight-bold mb-1" for="filter-search">Pencarian Barang / Supplier</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control" id="filter-search" placeholder="Cari kode barang, nama barang, atau supplier (otomatis)...">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" id="btn-reset-filter" title="Reset Filter">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover table-bordered m-0 buffer-table">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="width: 110px;">Kode Barang</th>
                                        <th rowspan="2" style="min-width: 220px;">Nama Barang / Supplier</th>
                                        <th rowspan="2" class="text-center" style="min-width: 90px;">Isi / Box<br><small>(Pcs)</small></th>
                                        <th rowspan="2" class="text-center" style="width: 120px;">Note</th>
                                        <th rowspan="2" class="text-right" style="width: 120px;">Min Buffer</th>
                                        <th colspan="2" class="text-center grp">Stok Fisik</th>
                                        <th colspan="2" class="text-center grp">Reserved</th>
                                        <th colspan="2" class="text-center grp">Available</th>
                                        <th colspan="2" class="text-center grp">Defisit</th>
                                        <th colspan="2" class="text-center grp">Rekomendasi Reorder</th>
                                        <th rowspan="2" class="text-center" style="width: 120px;">Status</th>
                                        <?php if (!$bufferReadOnly): ?>
                                        <th rowspan="2" class="text-center" style="width: 115px;">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                    <tr class="sub-head">
                                        <th class="text-center">Box</th><th class="text-center">Pcs</th>
                                        <th class="text-center">Box</th><th class="text-center">Pcs</th>
                                        <th class="text-center">Box</th><th class="text-center">Pcs</th>
                                        <th class="text-center">Box</th><th class="text-center">Pcs</th>
                                        <th class="text-center">Box</th><th class="text-center">Pcs</th>
                                    </tr>
                                </thead>
                                <tbody id="buffer-table-body">
                                    <tr>
                                        <td colspan="<?= $bufferReadOnly ? 16 : 17 ?>" class="text-center py-4 text-muted">Memuat data buffer stock...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap">
                        <div class="text-muted small" id="pagination-info">Memuat metadata...</div>
                        <div class="btn-group" role="group" aria-label="Pagination">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-prev-page">
                                <i class="fas fa-chevron-left"></i> Prev
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm disabled" id="page-label">1 / 1</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-next-page">
                                Next <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    <?php if (!$bufferReadOnly): ?>
    <!-- Modal Edit Minimum Buffer Stock -->
    <div class="modal fade" id="modal-edit-min" tabindex="-1" role="dialog" aria-labelledby="modalEditMinLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="modalEditMinLabel"><i class="fas fa-edit mr-2"></i>Edit Target Minimum Buffer</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="form-edit-min">
                    <div class="modal-body">
                        <input type="hidden" id="edit-kd-barang">
                        <div class="form-group">
                            <label class="font-weight-bold mb-1">Kode Barang:</label>
                            <input type="text" class="form-control" id="edit-display-kd" readonly>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold mb-1">Nama Barang:</label>
                            <input type="text" class="form-control" id="edit-display-nama" readonly>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold mb-1" for="edit-input-min">Target Minimum Buffer Stock (Pcs):</label>
                            <input type="number" min="0" step="1" class="form-control" id="edit-input-min" required>
                            <small class="text-muted">Nilai batas stok minimal yang memicu alert warning & reorder recommendation.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btn-save-min">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <?php if (!empty($can_edit_note)): ?>
    <!-- Modal Edit Note Barang & Note PO -->
    <div class="modal fade" id="modal-edit-note" tabindex="-1" role="dialog" aria-labelledby="modalEditNoteLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title font-weight-bold" id="modalEditNoteLabel"><i class="fas fa-tags mr-2"></i>Edit Note Purchasing</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="form-edit-note">
                    <div class="modal-body">
                        <input type="hidden" id="note-kd-barang">
                        <div class="form-group mb-2">
                            <label class="font-weight-bold mb-1">Kode Barang:</label>
                            <input type="text" class="form-control form-control-sm" id="note-display-kd" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold mb-1">Nama Barang:</label>
                            <input type="text" class="form-control form-control-sm" id="note-display-nama" readonly>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold d-block mb-2">Note Barang <small class="text-muted font-weight-normal">(pilih salah satu atau kosongkan)</small>:</label>
                            <label class="note-modal-opt">
                                <input type="checkbox" class="modal-note-barang-chk" value="DEAD_STOCK">
                                <span><i class="fas fa-ban text-danger mr-1"></i>Dead Stock</span>
                            </label>
                            <label class="note-modal-opt">
                                <input type="checkbox" class="modal-note-barang-chk" value="SLOW_MOVING">
                                <span><i class="fas fa-hourglass-half text-warning mr-1"></i>Slow Moving</span>
                            </label>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold d-block mb-2">Status Note PO (`notepo`):</label>
                            <label class="note-modal-opt">
                                <input type="checkbox" class="modal-notepo-chk" value="SP">
                                <span><i class="fas fa-check-circle text-success mr-1"></i>SP (Sesuai PO)</span>
                            </label>
                            <label class="note-modal-opt">
                                <input type="checkbox" class="modal-notepo-chk" value="TP">
                                <span><i class="fas fa-times-circle text-secondary mr-1"></i>TP (Tidak PO)</span>
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info" id="btn-save-note">Simpan Note</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canEditNote = <?= !empty($can_edit_note) ? 'true' : 'false' ?>;
            let currentPage = 1;
            let totalPages = 1;
            let searchTimeout = null;

            const filterGudang = document.getElementById('filter-gudang');
            const filterStatus = document.getElementById('filter-status');
            const filterSearch = document.getElementById('filter-search');
            const filterNoteBarang = document.getElementById('filter-note-barang');
            const filterNotepo = document.getElementById('filter-notepo');
            const tableBody = document.getElementById('buffer-table-body');
            const btnExport = document.getElementById('btn-export-csv');

            function numberFormat(val, decimals = 0) {
                const num = parseFloat(val) || 0;
                return num.toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
            }

            function buildExportUrl() {
                const params = new URLSearchParams({
                    gudang_id: filterGudang.value,
                    status_alert: filterStatus.value,
                    note_barang: filterNoteBarang.value,
                    notepo: filterNotepo.value,
                    search: filterSearch.value.trim()
                });
                return '<?= base_url('stock/buffer/export') ?>?' + params.toString();
            }

            function fetchSummary() {
                const params = new URLSearchParams({
                    gudang_id: filterGudang.value,
                    note_barang: filterNoteBarang.value,
                    notepo: filterNotepo.value,
                    search: filterSearch.value.trim()
                });

                fetch('<?= base_url('stock/buffer/summary') ?>?' + params.toString())
                    .then(res => res.json())
                    .then(res => {
                        if (res.status === 'ok') {
                            const d = res.data;
                            document.getElementById('kpi-critical').textContent = numberFormat(d.critical_count);
                            document.getElementById('kpi-under').textContent = numberFormat(d.under_buffer_count);
                            document.getElementById('kpi-warning').textContent = numberFormat(d.warning_count);
                            document.getElementById('kpi-reorder-box').textContent = numberFormat(d.total_reorder_box);
                            document.getElementById('kpi-defisit-pcs').textContent = numberFormat(d.total_defisit_pcs);
                        }
                    })
                    .catch(err => console.error('Gagal mengambil summary buffer:', err));
            }

            function fetchTableData(page = 1) {
                currentPage = page;
                tableBody.innerHTML = `<tr><td colspan="<?= $bufferReadOnly ? 16 : 17 ?>" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat data buffer stock...</td></tr>`;

                const params = new URLSearchParams({
                    gudang_id: filterGudang.value,
                    status_alert: filterStatus.value,
                    note_barang: filterNoteBarang.value,
                    notepo: filterNotepo.value,
                    search: filterSearch.value.trim(),
                    page: page,
                    per_page: 15
                });

                if (btnExport) btnExport.href = buildExportUrl();

                fetch('<?= base_url('stock/buffer/items') ?>?' + params.toString())
                    .then(res => res.json())
                    .then(res => {
                        if (res.status !== 'ok') {
                            throw new Error(res.message || 'Gagal memuat data');
                        }

                        const d = res.data;
                        totalPages = d.total_pages || 1;
                        renderTable(d.rows || []);
                        renderPagination(d);
                    })
                    .catch(err => {
                        tableBody.innerHTML = `<tr><td colspan="<?= $bufferReadOnly ? 16 : 17 ?>" class="text-center py-4 text-danger"><i class="fas fa-exclamation-circle mr-1"></i> ${err.message}</td></tr>`;
                    });
            }

            function triggerNestedReload(resetPage = true) {
                fetchSummary();
                fetchTableData(resetPage ? 1 : currentPage);
            }

            function renderTable(rows) {
                if (rows.length === 0) {
                    tableBody.innerHTML = `<tr><td colspan="<?= $bufferReadOnly ? 16 : 17 ?>" class="text-center py-4 text-muted">Tidak ditemukan data barang untuk filter ini.</td></tr>`;
                    return;
                }

                let html = '';
                rows.forEach(r => {
                    let badgeClass = 'badge-safe';
                    let statusLabel = '🟢 Safe';
                    let availColorClass = 'text-success font-weight-bold';

                    if (r.status_alert === 'CRITICAL') {
                        badgeClass = 'badge-critical';
                        statusLabel = '🔴 Critical';
                        availColorClass = 'text-danger font-weight-bold';
                    } else if (r.status_alert === 'UNDER_BUFFER') {
                        badgeClass = 'badge-under';
                        statusLabel = '🟠 Under Buffer';
                        availColorClass = 'text-under-buffer';
                    } else if (r.status_alert === 'WARNING') {
                        badgeClass = 'badge-warning';
                        statusLabel = '🟡 Warning';
                        availColorClass = 'text-info font-weight-bold';
                    }

                    const minStr = `${numberFormat(r.stock_minimum_box)} Box ${numberFormat(r.stock_minimum_pcs)} Pcs <br><small class="text-muted">(${numberFormat(r.stock_minimum)} Pcs)</small>`;

                    // Helper sel Box/Pcs: justify tengah, nilai 0 ditampilkan redup agar mudah dibaca
                    const boxCell = (v, extra = '') => `<td class="text-center qty-box ${parseFloat(v) > 0 ? '' : 'qty-zero'} ${extra}">${numberFormat(v)}</td>`;
                    const pcsCell = (v, extra = '') => `<td class="text-center qty-pcs ${parseFloat(v) > 0 ? '' : 'qty-zero'} ${extra}">${numberFormat(v)}</td>`;

                    // Badge Note Barang & Note PO (tampilkan indikator jika SP/TP belum diset)
                    let noteHtml = '';
                    if (r.note_barang === 'DEAD_STOCK') noteHtml += '<span class="note-badge note-dead"><i class="fas fa-ban mr-1"></i>Dead Stock</span>';
                    if (r.note_barang === 'SLOW_MOVING') noteHtml += '<span class="note-badge note-slow"><i class="fas fa-hourglass-half mr-1"></i>Slow Moving</span>';
                    if (r.notepo === 'SP') {
                        noteHtml += '<span class="note-badge note-sp" title="Sesuai PO">SP</span>';
                    } else if (r.notepo === 'TP') {
                        noteHtml += '<span class="note-badge note-tp" title="Tidak PO">TP</span>';
                    } else {
                        noteHtml += '<span class="note-badge note-empty" title="Status PO (SP/TP) belum diset">Belum Set PO</span>';
                    }

                    const isDefisit = parseFloat(r.defisit) > 0;
                    const defisitCls = isDefisit ? 'text-danger' : '';
                    const reorderCls = isDefisit ? 'text-primary' : '';
                    const safeKd = String(r.kd_barang || '').replace(/"/g, '&quot;');
                    const safeNama = String(r.nama_barang || '').replace(/"/g, '&quot;');
                    const editNoteBtn = canEditNote
                        ? `<button type="button" class="btn btn-xs btn-outline-warning edit-note-btn" title="Edit Note Barang & Note PO (SP/TP)" data-kd="${safeKd}" data-nama="${safeNama}" data-note="${r.note_barang || ''}" data-notepo="${r.notepo || ''}"><i class="fas fa-edit"></i></button>`
                        : '';

                    html += `
                        <tr>
                            <td class="font-weight-bold text-dark">${r.kd_barang}</td>
                            <td>
                                <div class="font-weight-bold">${r.nama_barang}</div>
                                <div class="item-meta">${r.nama_suplier}</div>
                            </td>
                            <td class="text-center text-nowrap font-weight-bold">${numberFormat(r.isi_per_box)}</td>
                            <td class="text-center">${noteHtml}</td>
                            <td class="text-right">
                                ${minStr}
                                <?php if (!$bufferReadOnly): ?>
                                <i class="fas fa-pencil-alt edit-min-btn" title="Ubah target buffer minimum"
                                   data-kd="${safeKd}" data-nama="${safeNama}" data-min="${r.stock_minimum}"></i>
                                <?php endif; ?>
                            </td>
                            ${boxCell(r.qty_on_hand_box)}${pcsCell(r.qty_on_hand_pcs)}
                            ${boxCell(r.qty_reserved_box)}${pcsCell(r.qty_reserved_pcs)}
                            ${boxCell(r.qty_available_box, availColorClass)}${pcsCell(r.qty_available_pcs, availColorClass)}
                            ${boxCell(r.defisit_box, defisitCls)}${pcsCell(r.defisit_pcs, defisitCls)}
                            ${boxCell(r.reorder_box, reorderCls)}${pcsCell(r.reorder_pcs, reorderCls)}
                            <td class="text-center"><span class="badge-status ${badgeClass}">${statusLabel}</span></td>
                            <?php if (!$bufferReadOnly): ?>
                            <td class="text-center">
                                <div class="action-btn-group">
                                    <a href="<?= base_url('master_barang') ?>?kode=${encodeURIComponent(r.kd_barang)}" class="btn btn-xs btn-outline-info" title="Lihat di Master Barang">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    ${editNoteBtn}
                                    <a href="<?= base_url('stock/detail/') ?>${encodeURIComponent(r.kd_barang)}" class="btn btn-xs btn-outline-secondary" title="Detail Kartu Stok">
                                        <i class="fas fa-boxes"></i>
                                    </a>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    `;
                });

                tableBody.innerHTML = html;

                // Event listener untuk tombol edit minimum
                document.querySelectorAll('.edit-min-btn').forEach(btn => {
                    btn.addEventListener('click', function () {
                        document.getElementById('edit-kd-barang').value = this.dataset.kd;
                        document.getElementById('edit-display-kd').value = this.dataset.kd;
                        document.getElementById('edit-display-nama').value = this.dataset.nama;
                        document.getElementById('edit-input-min').value = this.dataset.min;
                        $('#modal-edit-min').modal('show');
                    });
                });

                // Event listener untuk tombol edit note purchasing (Dead Stock / Slow Moving & SP / TP)
                document.querySelectorAll('.edit-note-btn').forEach(btn => {
                    btn.addEventListener('click', function () {
                        document.getElementById('note-kd-barang').value = this.dataset.kd;
                        document.getElementById('note-display-kd').value = this.dataset.kd;
                        document.getElementById('note-display-nama').value = this.dataset.nama;

                        const curNote = (this.dataset.note || '').toUpperCase();
                        const curNotepo = (this.dataset.notepo || '').toUpperCase();

                        document.querySelectorAll('.modal-note-barang-chk').forEach(chk => {
                            chk.checked = (chk.value === curNote);
                        });
                        document.querySelectorAll('.modal-notepo-chk').forEach(chk => {
                            chk.checked = (chk.value === curNotepo);
                        });
                        $('#modal-edit-note').modal('show');
                    });
                });
            }

            function renderPagination(meta) {
                const info = document.getElementById('pagination-info');
                const pageLabel = document.getElementById('page-label');
                const btnPrev = document.getElementById('btn-prev-page');
                const btnNext = document.getElementById('btn-next-page');

                info.textContent = `Menampilkan halaman ${meta.page} dari ${meta.total_pages} (Total: ${meta.total} barang)`;
                pageLabel.textContent = `${meta.page} / ${meta.total_pages}`;

                btnPrev.disabled = meta.page <= 1;
                btnNext.disabled = meta.page >= meta.total_pages;
            }

            // Live Auto-Reload Event Listeners (Nested Auto Filter)
            filterGudang.addEventListener('change', function () {
                triggerNestedReload(true);
            });

            filterStatus.addEventListener('change', function () {
                triggerNestedReload(true);
            });

            filterNoteBarang.addEventListener('change', function () {
                triggerNestedReload(true);
            });

            filterNotepo.addEventListener('change', function () {
                triggerNestedReload(true);
            });

            filterSearch.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function () {
                    triggerNestedReload(true);
                }, 350);
            });

            document.getElementById('btn-reset-filter').addEventListener('click', function () {
                filterGudang.value = '';
                filterStatus.value = 'all';
                filterNoteBarang.value = 'all';
                filterNotepo.value = 'all';
                filterSearch.value = '';
                triggerNestedReload(true);
            });

            document.getElementById('btn-refresh').addEventListener('click', function () {
                triggerNestedReload(false);
            });

            // Interactive KPI Card Clicks (Nested Filter Shortcuts)
            document.getElementById('card-critical').addEventListener('click', function () {
                filterStatus.value = 'critical';
                triggerNestedReload(true);
            });

            document.getElementById('card-under').addEventListener('click', function () {
                filterStatus.value = 'under_buffer';
                triggerNestedReload(true);
            });

            document.getElementById('card-warning').addEventListener('click', function () {
                filterStatus.value = 'warning';
                triggerNestedReload(true);
            });

            document.getElementById('card-reorder').addEventListener('click', function () {
                filterStatus.value = 'under_buffer';
                triggerNestedReload(true);
            });

            document.getElementById('btn-prev-page').addEventListener('click', function () {
                if (currentPage > 1) fetchTableData(currentPage - 1);
            });

            document.getElementById('btn-next-page').addEventListener('click', function () {
                if (currentPage < totalPages) fetchTableData(currentPage + 1);
            });

            <?php if (!$bufferReadOnly): ?>
            // Pengiriman formulir edit minimum
            document.getElementById('form-edit-min').addEventListener('submit', function (e) {
                e.preventDefault();
                const kdBarang = document.getElementById('edit-kd-barang').value;
                const stockMin = document.getElementById('edit-input-min').value;
                const btnSave = document.getElementById('btn-save-min');

                btnSave.disabled = true;
                btnSave.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...`;

                const formData = new FormData();
                formData.append('kd_barang', kdBarang);
                formData.append('stock_minimum', stockMin);

                fetch('<?= base_url('stock/buffer/update-minimum') ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    btnSave.disabled = false;
                    btnSave.textContent = 'Simpan Perubahan';

                    if (res.status === 'ok') {
                        $('#modal-edit-min').modal('hide');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                        } else {
                            alert(res.message);
                        }
                        triggerNestedReload(false);
                    } else {
                        alert('Gagal: ' + res.message);
                    }
                })
                .catch(err => {
                    btnSave.disabled = false;
                    btnSave.textContent = 'Simpan Perubahan';
                    alert('Terjadi kesalahan jaringan.');
                });
            });

            <?php endif; ?>

            <?php if (!empty($can_edit_note)): ?>
            // Checklist eksklusif pada Modal Edit Note
            document.querySelectorAll('.modal-note-barang-chk').forEach(chk => {
                chk.addEventListener('change', function () {
                    if (this.checked) {
                        document.querySelectorAll('.modal-note-barang-chk').forEach(other => {
                            if (other !== this) other.checked = false;
                        });
                    }
                });
            });

            document.querySelectorAll('.modal-notepo-chk').forEach(chk => {
                chk.addEventListener('change', function () {
                    if (this.checked) {
                        document.querySelectorAll('.modal-notepo-chk').forEach(other => {
                            if (other !== this) other.checked = false;
                        });
                    }
                });
            });

            // Submit Form Edit Note Purchasing
            document.getElementById('form-edit-note').addEventListener('submit', function (e) {
                e.preventDefault();
                const kdBarang = document.getElementById('note-kd-barang').value;
                const checkedNote = document.querySelector('.modal-note-barang-chk:checked');
                const checkedNotepo = document.querySelector('.modal-notepo-chk:checked');
                const btnSave = document.getElementById('btn-save-note');

                btnSave.disabled = true;
                btnSave.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...`;

                const formData = new FormData();
                formData.append('kd_barang', kdBarang);
                formData.append('note_barang', checkedNote ? checkedNote.value : '');
                formData.append('notepo', checkedNotepo ? checkedNotepo.value : '');

                fetch('<?= base_url('stock/buffer/update-note') ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    btnSave.disabled = false;
                    btnSave.textContent = 'Simpan Note';

                    if (res.status === 'ok') {
                        $('#modal-edit-note').modal('hide');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                        } else {
                            alert(res.message);
                        }
                        triggerNestedReload(false);
                    } else {
                        alert('Gagal: ' + res.message);
                    }
                })
                .catch(() => {
                    btnSave.disabled = false;
                    btnSave.textContent = 'Simpan Note';
                    alert('Terjadi kesalahan jaringan.');
                });
            });

            <?php endif; ?>

            // Pemuatan awal
            fetchSummary();
            fetchTableData(1);
        });
    </script>
