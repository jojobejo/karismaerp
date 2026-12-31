<!-- views/content/sales/so_form.php -->
<?php
    $is_edit   = !empty($so);
    $id_so_val = $is_edit ? ($so['no_so'] ?? '') : ($no_so ?? '');
    $action    = $is_edit
        ? base_url('sales_order/update/' . $so['id_so'])
        : base_url('sales_order/store');

    $batas_ton = isset($batas_tonase)   ? $batas_tonase   : 7;
    $batas_kub = isset($batas_kubikasi) ? $batas_kubikasi : 9;
    $gid_aktif = $is_edit ? ($so['gudang_id'] ?? '') : ($gudang_id ?? '');
    $so_form_error = $this->session->flashdata('error');

    function escAttr($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
    function escJs($v)   {
        return str_replace(['\\','\'',"\r","\n","\t"], ['\\\\',"\\'", '','',''], (string)$v);
    }
?>
<style>
/* Hilangkan spinner panah atas/bawah pada input type number */
input[type=number]::-webkit-inner-spin-button,
input[type=number]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type=number] {
    -moz-appearance: textfield;
}
</style>
<body class="hold-transition sidebar-mini sidebar-collapse sales-modern-page">
<div class="wrapper">

    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>"
             alt="Logo" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-<?= $is_edit ? 'pencil-alt' : 'plus-circle' ?> mr-2"></i>
                            <?= $is_edit ? 'Edit Sales Order' : 'Buat Sales Order Baru' ?>
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                            <li class="breadcrumb-item"><a href="<?= base_url('sales_order') ?>">Sales Order</a></li>
                            <li class="breadcrumb-item active"><?= $is_edit ? 'Edit' : 'Buat' ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">

                <?php if ($so_form_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= $so_form_error ?>
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($return_to_sales_request_pending)): ?>
                    <div class="alert alert-info shadow-sm d-flex align-items-center justify-content-between p-3 mb-3 flex-wrap" style="border-left: 5px solid #17a2b8;">
                        <div class="mb-2 mb-md-0">
                            <h6 class="font-weight-bold text-dark mb-1"><i class="fas fa-reply text-info mr-1"></i> Permintaan Pengembalian SO</h6>
                            <div class="text-muted small">Admin SC meminta SO ini dikembalikan. Silakan setujui atau tolak permintaan tersebut.</div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="processReturnToSales(<?= (int)$return_to_sales_request_pending['id'] ?>, true)"><i class="fas fa-check mr-1"></i> Setujui</button>
                            <button type="button" class="btn btn-sm btn-danger font-weight-bold" onclick="processReturnToSales(<?= (int)$return_to_sales_request_pending['id'] ?>, false)"><i class="fas fa-times mr-1"></i> Tolak</button>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($this->session->flashdata('warning')): ?>
                    <div class="alert alert-warning alert-dismissible fade show">
                        <?= $this->session->flashdata('warning') ?>
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($cancel_request_pending)): ?>
                    <div class="alert alert-warning shadow-sm border-warning d-flex align-items-center justify-content-between p-3 mb-3 flex-wrap" style="border-left: 5px solid #f39c12;">
                        <div class="mb-2 mb-md-0">
                            <h6 class="font-weight-bold text-dark mb-1">
                                <i class="fas fa-exclamation-triangle text-warning mr-1"></i> Permintaan Pembatalan SO Menunggu Persetujuan MNGSC (Manager SC)
                            </h6>
                            <div class="text-muted small">
                                Diajukan oleh: <b><?= htmlspecialchars($cancel_request_pending['request_by']) ?></b> pada <?= date('d/m/Y H:i', strtotime($cancel_request_pending['request_at'])) ?><br>
                                Alasan: <em>"<?= htmlspecialchars($cancel_request_pending['alasan'] ?? '-') ?>"</em>
                            </div>
                        </div>
                        <?php if (!empty($is_atasan)): ?>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="handleApproveCancelSo(<?= (int)$cancel_request_pending['id'] ?>, <?= (int)($so['id_so'] ?? 0) ?>)">
                                    <i class="fas fa-check mr-1"></i> Setujui Pembatalan
                                </button>
                                <button type="button" class="btn btn-sm btn-danger font-weight-bold" onclick="handleRejectCancelSo(<?= (int)$cancel_request_pending['id'] ?>, <?= (int)($so['id_so'] ?? 0) ?>)">
                                    <i class="fas fa-times mr-1"></i> Tolak
                                </button>
                            </div>
                        <?php else: ?>
                            <span class="badge badge-warning px-3 py-2 text-dark font-weight-bold"><i class="fas fa-clock mr-1"></i> Menunggu Approval MNGSC</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form action="<?= $action ?>" method="post" id="form-so">

                    <div class="row so-modern-grid">
                        <!-- INFORMASI SO -->
                        <div class="col-md-6">
                            <div class="card so-panel so-info-panel">
                                <div class="card-header so-panel-header">
                                    <span class="so-panel-icon so-panel-icon-primary"><i class="fas fa-file-invoice"></i></span>
                                    <div>
                                        <h3 class="so-panel-title">Informasi SO</h3>
                                        <div class="so-panel-subtitle">Data dasar sales order dan lokasi stok.</div>
                                    </div>
                                </div>
                                <div class="card-body">

                                    <div class="form-group so-form-row">
                                        <label class="so-form-label">No SO <span class="text-danger">*</span></label>
                                        <div class="so-form-control">
                                            <input type="text" class="form-control" name="no_so"
                                                value="<?= escAttr($id_so_val) ?>" required>
                                        </div>
                                    </div>

                                    <div class="form-group so-form-row">
                                        <label class="so-form-label">Tanggal <span class="text-danger">*</span></label>
                                        <div class="so-form-control">
                                            <input type="date" class="form-control" name="tanggal" required
                                                value="<?= $is_edit ? escAttr($so['tanggal_transaksi']) : date('Y-m-d') ?>">
                                        </div>
                                    </div>

                                    <?php if (!empty($can_select_salesman) || !empty($is_super_sales)): ?>
                                    <div class="form-group so-form-row">
                                        <label class="so-form-label">Salesman <span class="text-danger">*</span></label>
                                        <div class="so-form-control">
                                            <?php
                                            $selected_salesman = $is_edit ? trim((string)($so['create_by'] ?? '')) : '';
                                            ?>
                                            <select class="form-control" name="salesman" id="salesman_select" required>
                                                <option value="">-- Pilih Salesman --</option>
                                                <?php foreach (($salesman_list ?? []) as $sm): ?>
                                                    <option value="<?= escAttr($sm) ?>" <?= (strcasecmp($selected_salesman, $sm) === 0) ? 'selected' : '' ?>>
                                                        <?= escAttr($sm) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Daftar customer otomatis difilter sesuai salesman yang dipilih.</small>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <div class="form-group so-form-row">
                                        <label class="so-form-label">Customer <span class="text-danger">*</span></label>
                                        <div class="so-form-control">
                                            <div class="input-group">
                                                <!-- BARU — hapus button, fokus ke input langsung buka modal -->
                                                <input type="text" id="customer_display" class="form-control"
                                                    placeholder="-- Pilih Customer --"
                                                    value="<?= $is_edit ? escAttr($so['customer_name']) : '' ?>"
                                                    readonly style="background:#fff;cursor:pointer"
                                                    tabindex="0">
                                            </div>
                                            <input type="hidden" name="customer_id"   id="customer_id"
                                                value="<?= $is_edit ? escAttr($so['kd_customer'] ?? '') : '' ?>">
                                            <input type="hidden" name="customer_name" id="customer_name"
                                                value="<?= $is_edit ? escAttr($so['customer_name']) : '' ?>">
                                            <?php
                                            $plafon_awal = '';
                                            if ($is_edit && !empty($so['kd_customer']) && isset($customers)) {
                                                foreach ($customers as $c) {
                                                    if ((string)($c['kd_customer']) === (string)($so['kd_customer'])) {
                                                        $plafon_awal = $c['plafon_aktif'] ?? '';
                                                        break;
                                                    }
                                                }
                                            }
                                            ?>
                                            <input type="hidden" name="customer_plafon" id="customer_plafon"
                                                value="<?= escAttr($plafon_awal) ?>">
                                            <div class="d-flex align-items-center flex-wrap mt-2" style="gap: 12px;">
                                                <div id="customer_info_simple" class="d-flex align-items-center flex-wrap" style="display:none; gap: 10px; font-size: 13px;">
                                                    <span id="customer_plafon_display" class="font-weight-bold text-dark">
                                                        Plafon : <span class="text-muted">-</span>
                                                    </span>
                                                    <span class="text-muted font-weight-bold">|</span>
                                                    <span id="customer_piutang_display" class="font-weight-bold text-dark">
                                                        Piutang : <span class="text-muted">-</span>
                                                    </span>
                                                </div>
                                            </div>
                                            <div id="customer_validation" class="text-danger small mt-1" style="display:none">
                                                <i class="fas fa-exclamation-circle"></i> Pilih customer terlebih dahulu.
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group so-form-row">
                                        <label class="so-form-label">Gudang <span class="text-danger">*</span></label>
                                        <div class="so-form-control">
                                            <select name="gudang_id" id="gudang_id_input" class="form-control" required>
                                                <option value="">-- Pilih Gudang --</option>
                                                <?php foreach ($gudang_list as $g): ?>
                                                    <option value="<?= escAttr($g['id_gudang']) ?>"
                                                        <?= ((string)$gid_aktif === (string)$g['id_gudang']) ? 'selected' : '' ?>>
                                                        <?= escAttr($g['nama_gudang']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small id="gudang-hint" class="text-warning d-none">
                                                <i class="fas fa-exclamation-triangle"></i> Pilih gudang sebelum menambah barang.
                                            </small>
                                        </div>
                                    </div>

                                     <div class="form-group so-form-row mb-0 mt-2">
                                        <label class="so-form-label">Cara Pembayaran <span class="text-danger">*</span></label>
                                        <div class="so-form-control">
                                            <select name="cara_pembayaran" id="cara_pembayaran" class="form-control" required>
                                                <?php
                                                $cp_val = $is_edit ? strtolower(trim((string)($so['cara_pembayaran'] ?? 'cash'))) : 'cash';
                                                $cp_options = ['cash' => 'Cash', 'transfer' => 'Transfer', 'bg' => 'BG'];

                                                foreach ($cp_options as $cpKey => $cpLabel):
                                                ?>
                                                    <option value="<?= $cpKey ?>" <?= $cp_val === $cpKey ? 'selected' : '' ?>>
                                                        <?= $cpLabel ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div id="plafon-payment-warning" class="alert alert-warning py-1 px-2 mt-1 mb-0 small" style="display:none;">
                                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                                <strong>Plafon customer 1.000:</strong> Hanya <strong>Cash</strong> atau <strong>Transfer</strong> yang diizinkan.
                                            </div>
                                            <div id="plafon-insufficient-alert" class="alert alert-danger py-2 px-3 mt-2 mb-0 small" style="display:none;">
                                                <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                                                    <div>
                                                        <i class="fas fa-exclamation-circle mr-1"></i>
                                                        <strong>Plafon customer tidak cukup!</strong>
                                                        <span id="plafon-insufficient-detail">Total SO melebihi sisa plafon customer, silakan ajukan Open Plafon Sementara.</span>
                                                    </div>
                                                    <a href="#" id="btn-open-plafon-sso" target="_blank" class="btn btn-warning btn-sm font-weight-bold">
                                                        <i class="fas fa-unlock-alt mr-1"></i> Open Plafon Sementara
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group so-form-row mb-0 mt-2">
                                        <label class="so-form-label">&nbsp;</label>
                                        <div class="so-form-control d-flex align-items-center flex-wrap" style="gap: 1.5rem;">
                                            <input type="hidden" name="is_test_market" value="0">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox"
                                                       class="custom-control-input"
                                                       id="is_test_market"
                                                       name="is_test_market"
                                                       value="1"
                                                       <?= !empty($so['is_test_market']) ? 'checked' : '' ?>>
                                                <label class="custom-control-label font-weight-bold text-primary" for="is_test_market" style="cursor: pointer;" title="Stok fisik bersumber dari Gudang Induk. Penjualan &amp; HPP diakui saat dibeli/dibayar kios via Faktur T.">
                                                    <i class="fas fa-flask mr-1"></i>Test Market
                                                </label>
                                            </div>

                                            <input type="hidden" name="is_faktur_z" value="0">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox"
                                                       class="custom-control-input"
                                                       id="is_faktur_z"
                                                       name="is_faktur_z"
                                                       value="1"
                                                       <?= !empty($so['is_faktur_z']) ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="is_faktur_z" style="cursor: pointer;">
                                                    <i class="fas fa-layer-group text-secondary ml-1" title="Opsi Khusus"></i>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group so-form-row mb-0 mt-2">
                                        <label class="so-form-label">Catatan</label>
                                        <div class="so-form-control">
                                            <textarea name="catatan" class="form-control" rows="2"><?= $is_edit ? htmlspecialchars($so['catatan'] ?? '') : '' ?></textarea>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- TONASE & KUBIKASI -->
                        <div class="col-md-6">
                            <div class="card so-panel so-metric-panel">
                                <div class="card-header so-panel-header">
                                    <span class="so-panel-icon so-panel-icon-info"><i class="fas fa-chart-line"></i></span>
                                    <div>
                                        <h3 class="so-panel-title">Tonase &amp; Kubikasi</h3>
                                        <div class="so-panel-subtitle">Pantau batas muatan sebelum SO disimpan.</div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="so-progress-block">
                                        <div class="so-progress-head">
                                            <span><i class="fas fa-weight mr-1"></i>Tonase</span>
                                            <span class="so-progress-value">
                                                <strong><span id="lbl-tonase">0,000</span></strong> / <?= $batas_ton ?> ton
                                                <span id="lbl-tonase-warn" class="badge badge-danger ml-1 d-none">PENUH</span>
                                            </span>
                                        </div>
                                        <div class="progress so-progress">
                                            <div class="progress-bar bg-success progress-bar-striped" id="tonase-bar"
                                                role="progressbar" style="width:0%;">0%</div>
                                        </div>
                                        <div class="so-progress-foot">
                                            <span>Terpakai: <span id="lbl-tonase-used">0,000</span> ton</span>
                                            <span>Sisa: <strong id="lbl-tonase-sisa" class="text-success"><?= $batas_ton ?> ton</strong></span>
                                        </div>
                                    </div>
                                    <div class="so-progress-block mb-2">
                                        <div class="so-progress-head">
                                            <span><i class="fas fa-cube mr-1"></i>Kubikasi</span>
                                            <span class="so-progress-value">
                                                <strong><span id="lbl-kubikasi">0,00000</span></strong> / <?= $batas_kub ?> m3
                                                <span id="lbl-kubikasi-warn" class="badge badge-danger ml-1 d-none">PENUH</span>
                                            </span>
                                        </div>
                                        <div class="progress so-progress">
                                            <div class="progress-bar bg-info progress-bar-striped" id="kubikasi-bar"
                                                role="progressbar" style="width:0%;">0%</div>
                                        </div>
                                        <div class="so-progress-foot">
                                            <span>Terpakai: <span id="lbl-kubikasi-used">0,00000</span> m3</span>
                                            <span>Sisa: <strong id="lbl-kubikasi-sisa" class="text-success"><?= $batas_kub ?> m3</strong></span>
                                        </div>
                                    </div>
                                    <div class="so-total-strip">
                                        <span>Total pcs <b id="lbl-total-kecil">0</b></span>
                                        <span>Box <b id="lbl-total-box">0</b></span>
                                        <span>Eceran <b id="lbl-total-ecer">0</b> pcs</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TABEL ITEM BARANG -->
                    <div class="card so-panel so-items-panel">
                        <div class="card-header so-panel-header">
                            <span class="so-panel-icon so-panel-icon-success"><i class="fas fa-boxes"></i></span>
                            <div>
                                <h3 class="so-panel-title">Item Barang</h3>
                                <div class="so-panel-subtitle">Daftar barang, batch, qty, harga, dan subtotal SO.</div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive so-item-table-shell">
                                <table class="table table-sm mb-0 so-item-table" id="tbl-item">
                                    <thead>
                                        <tr>
                                            <th style="min-width:220px">Barang</th>
                                            <th style="min-width:155px">Expired / Lot</th>
                                            <th style="width:85px" class="text-center">Qty Box</th>
                                            <th style="width:85px" class="text-center">Qty Kecil</th>
                                            <th style="width:80px" class="text-center">Pcs</th>
                                            <th style="width:60px">Satuan</th>
                                            <th style="width:115px">Harga/Pcs</th>
                                            <th style="width:65px" class="text-center">Disc%</th>
                                            <th style="width:110px" class="text-right">Stl&nbsp;Disc</th>
                                            <th style="width:115px" class="text-right">Subtotal</th>
                                            <th style="width:36px"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="item-body"></tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="7" class="text-left align-middle">
                                                <span id="tempo-mismatch-notice" class="d-none text-danger font-weight-bold small">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                                    Tempo barang tidak sama.
                                                </span>
                                            </td>
                                            <td colspan="2" class="text-right align-middle">GRAND TOTAL</td>
                                            <td class="text-right font-weight-bold align-middle" id="total-grand">Rp 0</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- TOMBOL AKSI di pojok kanan bawah & kiri bawah -->
                    <div class="row mt-3 so-action-row">
                        <div class="col-6">
                            <!-- Tombol Tambah Baris di pojok kiri bawah -->
                            <button type="button" class="btn btn-success so-action-btn" id="btn-add-row">
                                <i class="fas fa-plus"></i> Tambah Baris
                            </button>
                        </div>
                        <div class="col-6 text-right">
                            <!-- Tombol Batal & Simpan di pojok kanan bawah -->
                            <?php if ($is_edit && !in_array($so['status'] ?? '', ['completed', 'cancelled'], true) && empty($cancel_request_pending)): ?>
                                <button type="button" class="btn btn-outline-danger so-action-btn mr-2" id="btn-cancel-so-action" onclick="openModalCancelSo(<?= (int)$so['id_so'] ?>, '<?= escJs($so['no_so'] ?? '') ?>')">
                                    <i class="fas fa-times-circle mr-1"></i> Batalkan SO
                                </button>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary so-action-btn" id="btn-submit">
                                <i class="fas fa-save"></i> Simpan SO
                            </button>
                            <a href="<?= base_url('sales_order') ?>" class="btn btn-secondary so-action-btn mr-2">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </div>
                </form>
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

<!-- MODAL: Pilih Barang -->
<div class="modal fade" id="modal-stock" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header stock-modal-header">
                <div class="d-flex align-items-center">
                    <span class="stock-modal-icon"><i class="fas fa-box-open"></i></span>
                    <div>
                        <h5 class="stock-modal-title">Pilih Barang</h5>
                        <div class="stock-modal-subtitle">Stok tersedia per batch, expired date, dan lot.</div>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="stock-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="stock-search" class="form-control" placeholder="Cari kode atau nama barang...">
                </div>
                <div class="stock-table-shell">
                    <table class="table table-sm mb-0" id="tbl-stock-pick">
                        <thead>
                            <tr>
                                <th class="col-stock-name">Nama Barang</th><th class="text-center col-stock-fokus">Produk Fokus</th><th class="text-center col-stock-tempo">Tempo</th><th class="col-stock-exp">Exp Date</th><th class="text-center col-stock-lot">No Lot</th>
                                <th class="text-right col-stock-avail">Avail Box</th><th class="text-right col-stock-ecer">Sisa Ecer</th>
                                <th class="col-stock-satuan">Satuan</th>
                                <th class="col-stock-hidden">Berat/pcs</th>
                                <th class="col-stock-hidden">Kubik/pcs</th>
                                <th class="col-stock-hidden">Gudang</th>
                                <th class="text-center col-stock-pick">Pilih</th>
                            </tr>
                        </thead>
                        <tbody id="stock-body">
                            <tr><td colspan="12" class="text-center text-muted py-4">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat...
                            </td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Pilih Customer -->
<div class="modal fade" id="modal-customer" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header customer-modal-header">
                <div class="d-flex align-items-center">
                    <span class="customer-modal-icon"><i class="fas fa-store"></i></span>
                    <div>
                        <h5 class="customer-modal-title">Pilih Customer</h5>
                        <div class="customer-modal-subtitle">Pilih customer berdasarkan nama, kios, regional, alamat, atau rute.</div>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="customer-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="customer-search" class="form-control" placeholder="Cari nama, kios, regional, alamat, atau kode rute...">
                </div>
                <div class="customer-table-shell">
                    <table class="table table-sm mb-0" id="tbl-customer-pick">
                        <thead>
                            <tr>
                                <th style="width:20%">Customer</th>
                                <th style="width:15%">Nama Kios</th>
                                <th style="width:10%">Regional</th>
                                <th style="width:24%">Alamat</th>
                                <th style="width:7%">KD Rute</th>
                                <th style="width:12%">Plafon</th>
                                <th style="width:12%">Status Piutang</th>
                            </tr>
                        </thead>
                        <tbody id="customer-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
var HAS_SO_FORM_ERROR = <?= $so_form_error ? 'true' : 'false' ?>;
var SO_DRAFT_STORAGE_KEY = 'karisma_so_create_draft_<?= (int)($this->session->userdata('id') ?? 0) ?>';
var BASE_URL       = '<?= base_url() ?>';
var BATAS_TONASE   = <?= (float)$batas_ton ?>;
var BATAS_KUBIKASI = <?= (float)$batas_kub ?>;
var CAN_SELECT_SALESMAN = <?= (!empty($can_select_salesman) || !empty($is_super_sales)) ? 'true' : 'false' ?>;
var IS_SUPER_SALES = CAN_SELECT_SALESMAN;

<?php
$edit_details_safe = [];
if ($is_edit && !empty($details)) {
    foreach ($details as $d) {
        $safe = [];
        foreach ($d as $k => $v) {
            $safe[$k] = is_string($v) ? mb_convert_encoding($v,'UTF-8','UTF-8') : $v;
        }
        $edit_details_safe[] = $safe;
    }
}
?>
var EDIT_DETAILS = <?= json_encode(array_values($edit_details_safe), JSON_HEX_QUOT|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE) ?>;

function salesToast(type, message) {
    if (window.Swal) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type || 'info',
            title: String(message || '').indexOf('<') >= 0 ? undefined : (message || ''),
            html: String(message || '').indexOf('<') >= 0 ? message : undefined,
            timer: 2600,
            showConfirmButton: false,
            timerProgressBar: true
        });
    } else {
        alert(String(message || '').replace(/<br\s*\/?>/gi, '\n'));
    }
}

function salesConfirm(options) {
    options = options || {};
    if (window.Swal) {
        return Swal.fire({
            title: options.title || 'Konfirmasi',
            text: options.text || 'Lanjutkan proses ini?',
            icon: options.icon || 'question',
            showCancelButton: true,
            confirmButtonText: options.confirmText || 'Ya',
            cancelButtonText: 'Batal',
            confirmButtonColor: options.confirmColor || '#007bff',
            cancelButtonColor: '#6c757d'
        }).then(function(result){ return result.isConfirmed; });
    }
    return Promise.resolve(confirm((options.title ? options.title + '\n' : '') + (options.text || 'Lanjutkan proses ini?')));
}

function salesLoading(show, text) {
    // sengaja no-op: proyek sudah memakai Bootstrap/AdminLTE tanpa overlay tambahan
}

<?php
$customers_safe = [];
foreach ($customers as $c) {
    $cs = [];
    foreach ($c as $k => $v) { $cs[$k] = is_string($v) ? mb_convert_encoding($v,'UTF-8','UTF-8') : $v; }
    $customers_safe[] = $cs;
}
?>
var CUSTOMERS = <?= json_encode(array_values($customers_safe), JSON_HEX_QUOT|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE) ?>;

<?php
$gudang_safe = [];
foreach(($gudang_list ?? []) as $g) {
    $gudang_safe[] = [
        'id_gudang'   => (string)$g['id_gudang'],
        'nama_gudang' => mb_convert_encoding($g['nama_gudang'] ?? '', 'UTF-8', 'UTF-8'),
    ];
}
?>
var GUDANG_LIST = <?= json_encode($gudang_safe, JSON_HEX_QUOT|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE) ?>;
var GUDANG_AWAL = '<?= escJs((string)$gid_aktif) ?>';
var SO_ID       = <?= $is_edit ? (int)$so['id_so'] : 0 ?>;

/* ── State ── */
var currentRowIdx = null;   // baris yang sedang aktif untuk modal
var stockCache    = [];
var stockLoaded   = false;  // flag: stok sudah dimuat untuk gudang saat ini
var rowIdx        = 0;

/* ================================================================
   UTILS
================================================================ */
function fmtNum(n, dec) {
    if (dec === undefined) dec = 2;
    return (parseFloat(n)||0).toLocaleString('id-ID', {minimumFractionDigits:dec, maximumFractionDigits:dec});
}
function parseHargaInput(value) {
    if (typeof value === 'number') return Number.isFinite(value) ? value : 0;

    var cleaned = String(value || '').trim().replace(/[^\d,.\-]/g, '');
    if (cleaned === '' || cleaned === '-') return 0;

    var lastComma = cleaned.lastIndexOf(',');
    var lastDot = cleaned.lastIndexOf('.');
    if (lastComma >= 0 && lastDot >= 0) {
        if (lastComma > lastDot) {
            cleaned = cleaned.replace(/\./g, '').replace(',', '.');
        } else {
            cleaned = cleaned.replace(/,/g, '');
        }
    } else {
        var separator = lastComma >= 0 ? ',' : (lastDot >= 0 ? '.' : '');
        if (separator !== '') {
            var count = cleaned.split(separator).length - 1;
            var decimalDigits = cleaned.length - cleaned.lastIndexOf(separator) - 1;
            var fractionalPart = cleaned.substring(cleaned.lastIndexOf(separator) + 1);
            var isThousandsSeparator = count > 1 || (separator === '.' && decimalDigits === 3)
                || (separator === ',' && decimalDigits === 3 && /^0+$/.test(fractionalPart));
            if (isThousandsSeparator) {
                cleaned = cleaned.split(separator).join('');
            } else {
                cleaned = cleaned.replace(separator, '.');
            }
        }
    }

    var parsed = Number(cleaned);
    return Number.isFinite(parsed) ? parsed : 0;
}
function formatHargaInput(value) {
    var number = parseHargaInput(value);
    return number > 0 ? number.toLocaleString('id-ID', {minimumFractionDigits:0, maximumFractionDigits:2}) : '';
}
function formatTgl(ymd) {
    if (!ymd) return '-';
    var p = String(ymd).split('-');
    return p.length === 3 ? p[2]+'/'+p[1]+'/'+p[0] : ymd;
}
function isExpiringSoon(ymd) {
    if (!ymd) return false;
    return (new Date(ymd) - new Date()) / 86400000 <= 30;
}
function esc(v) {
    return String(v||'').replace(/&/g,'&amp;').replace(/"/g,'&quot;')
        .replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
function getIsi(idx) {
    var el = document.getElementById('isi_'+idx);
    var v  = el ? parseInt(el.value) : 1;
    return (v > 0) ? v : 1;
}
function stockUrl(gid) {
    var url = BASE_URL + 'sales_order/get_stock?gudang_id=' + encodeURIComponent(gid || '');
    if (SO_ID) url += '&exclude_id_so=' + encodeURIComponent(SO_ID);
    return url;
}

function isZeroDefaultNumberInput(el) {
    if (!el || el.type !== 'number') return false;
    return /^qtybox_|^qtyecer_|^disc_/.test(el.id || '');
}

document.addEventListener('focusin', function(e) {
    var el = e.target;
    if (!isZeroDefaultNumberInput(el)) return;
    if (parseFloat(el.value || '0') === 0) {
        el.value = '';
    } else {
        el.select();
    }
});

document.addEventListener('focusout', function(e) {
    var el = e.target;
    if (!isZeroDefaultNumberInput(el)) return;
    if (String(el.value || '').trim() === '') {
        el.value = '0';
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }
});

/* ================================================================
   BUILD ROW HTML
================================================================ */
var rowPricelistTiers = {};
var rowPricelistBase = {};

function resolveQtyTierMatch(tiers, qtyBox) {
    if (!Array.isArray(tiers) || !tiers.length || !(qtyBox > 0)) return null;
    for (var t = 0; t < tiers.length; t++) {
        var tier = tiers[t];
        var minOk = qtyBox >= parseFloat(tier.min_qty || 0);
        var maxOk = (tier.max_qty === null || tier.max_qty === undefined || tier.max_qty === '') || (qtyBox <= parseFloat(tier.max_qty));
        if (minOk && maxOk) return tier;
    }
    var first = tiers[0];
    var last = tiers[tiers.length - 1];
    return (qtyBox < parseFloat(first.min_qty || 0)) ? first : last;
}

function buatBaris(idx, d) {
    d = d || {};
    var kd     = d.kd_barang    || '';
    var nm     = d.nama_barang  || '';
    var exp    = d.expired_date || '';
    var lot    = d.no_lot       || '';
    var sat    = d.satuan       || '';
    var hrg    = parseFloat(d.hrg_satuan  || 0);
    var pk     = parseFloat(d.hrg_pokok   || 0);
    var plBase = parseFloat(d.harga_pricelist || 0);
    var tiers  = Array.isArray(d.pricelist_tiers) ? d.pricelist_tiers : [];
    rowPricelistTiers[idx] = tiers;
    rowPricelistBase[idx]  = plBase;
    var disc   = parseFloat(d.disc        || 0);
    var hargaApproval = d.harga_approval_by || '';
    var akun   = d.kode_akun    || '';
    var beratG = parseFloat(d.berat_gram  || 0);
    var kubikM = parseFloat(d.kubikasi_m3 || 0);
    var isi    = parseInt(d.isi_per_box   || 1); if (isi < 1) isi = 1;
    var gudang = d.gudang_id || '';

    var qtyKecilDB = parseFloat(d.qty        || 0);
    var qtyBox     = parseFloat(d.qty_box    || 0);
    var qtySat     = parseFloat(d.qty_satuan || 0);
    if (!d.qty_box && qtyKecilDB > 0) {
        qtyBox = Math.floor(qtyKecilDB / isi);
        qtySat = qtyKecilDB % isi;
    }

    var av     = parseFloat(d.available_stock || 0);
    var avBox  = Math.floor(av / isi);
    var avEcer = Math.floor(av % isi);
    var matchedInitTier = resolveQtyTierMatch(tiers, qtyBox);
    var pl = (matchedInitTier && parseFloat(matchedInitTier.harga || 0) > 0)
        ? parseFloat(matchedInitTier.harga)
        : plBase;
    var plTierLabel = matchedInitTier ? (matchedInitTier.label || '') : '';
    var isBelowPl = (pl > 0 && hrg > 0 && (hrg + 0.0001) < pl);
    var tempoVal = (d.tempo_hari !== undefined && d.tempo_hari !== null && d.tempo_hari !== '') ? parseInt(d.tempo_hari, 10) : '';
    var tempoMaster = (d.tempo_master_hari !== undefined && d.tempo_master_hari !== null && d.tempo_master_hari !== '') ? parseInt(d.tempo_master_hari, 10) : tempoVal;
    var isMasterMismatch = (kd !== '' && tempoVal !== '' && tempoMaster !== '' && tempoVal !== tempoMaster);
    var qtyKecil  = (qtyBox * isi) + qtySat;
    var subBefore = hrg * qtyKecil;
    var subDisc   = subBefore * (1 - disc / 100);
    var sub       = subDisc;
    var expSoon   = exp && isExpiringSoon(exp);
    var hargaClass = '';

    var batchOptions = Array.isArray(d.batch_options) ? d.batch_options : [];
    var expOption = '';
    var hasCurrentBatch = false;
    batchOptions.forEach(function(batch) {
        var batchExp = batch.exp_date || batch.expired_date || '';
        var batchLot = batch.no_lot || '';
        if (!batchExp) return;
        var isCurrent = String(batchExp) === String(exp) && String(batchLot) === String(lot);
        if (isCurrent) hasCurrentBatch = true;
        var batchAv = parseFloat(batch.available_stock || 0);
        var batchIsi = parseInt(batch.isi_per_box || isi, 10);
        if (batchIsi < 1) batchIsi = 1;
        var batchSoon = isExpiringSoon(batchExp);
        expOption += '<option value="'+esc(batchExp)+'" data-lot="'+esc(batchLot)+'" data-av="'+batchAv
            +'" data-ton="'+parseFloat(batch.berat_gram || beratG)+'" data-kub="'+parseFloat(batch.kubikasi_m3 || kubikM)+'" data-isi="'+batchIsi
            +'" data-gudang="'+esc(String(batch.gudang_id || gudang))+'"'+(isCurrent ? ' selected' : '')+'>'
            +esc(formatTgl(batchExp))+(batchLot ? ' | Lot: '+esc(batchLot) : '')
            +' ['+fmtNum(batchAv, 0)+' pcs]'+(batchSoon ? ' ⚠' : '')+'</option>';
    });
    if (exp && !hasCurrentBatch) {
        expOption += '<option value="'+esc(exp)+'" data-lot="'+esc(lot)+'" data-av="'+av
            +'" data-ton="'+beratG+'" data-kub="'+kubikM+'" data-isi="'+isi
            +'" data-gudang="'+esc(String(gudang))+'" selected>'
            +esc(formatTgl(exp))+(lot ? ' | Lot: '+esc(lot) : '')+(expSoon ? ' ⚠' : '')+'</option>';
    }

    var h = '<tr id="row-'+idx+'" data-idx="'+idx+'">';

    /* 0 Barang */
    h += '<td>'
       + '<input type="hidden" name="produk_id[]"   value="'+esc(kd)+'">'
       + '<input type="hidden" name="kd_barang[]"   id="kd_'+idx+'" value="'+esc(kd)+'">'
       + '<input type="hidden" name="nama_barang[]" id="nm_'+idx+'" value="'+esc(nm)+'">'
       + '<input type="hidden" name="satuan[]"      id="sat_'+idx+'" value="'+esc(sat)+'">'
       + '<input type="hidden" name="hrg_pokok[]"   id="pk_'+idx+'" value="'+pk+'">'
       + '<input type="hidden" id="pl_'+idx+'" value="'+pl+'">'
       + '<input type="hidden" name="kode_akun[]"   value="'+esc(akun)+'">'
       + '<input type="hidden" name="berat_gram[]"  id="bg_'+idx+'" value="'+beratG+'">'
       + '<input type="hidden" name="kubikasi_m3[]" id="km_'+idx+'" value="'+kubikM+'">'
       + '<input type="hidden" name="isi_per_box[]" id="isi_'+idx+'" value="'+isi+'">'
       + '<input type="hidden" name="produk_fokus[]" id="produk_fokus_'+idx+'" value="'+esc(d.produk_fokus || '-')+'">'
       + '<input type="hidden" id="tempo_master_hari_'+idx+'" value="'+(tempoMaster !== '' ? tempoMaster : '')+'">'
       + '<input type="hidden" name="pajak[]"       value="0">'
       + '<div class="d-flex align-items-center">'
       +   '<div class="flex-grow-1">'
       +     '<small class="text-muted" id="kdlbl_'+idx+'">'+(kd||'&mdash;')+'</small><br>'
       +     '<span id="nmlbl_'+idx+'">'+(nm ? esc(nm) : '<span class="text-muted small">← Klik Pilih</span>')+'</span>'
       +     '<small class="d-block text-muted mt-1">Produk fokus: <span id="fokuslbl_'+idx+'">'+esc(d.produk_fokus || '-')+'</span> · Tempo: '
       +       '<input type="number" min="0" step="1" name="tempo_hari[]" id="tempo_hari_'+idx+'" value="'+(tempoVal !== '' ? tempoVal : '')+'" class="form-control form-control-sm d-inline-block text-center" style="width:62px;height:22px;padding:1px 4px;font-size:12px;" oninput="updateTempoMismatchNotice()" onchange="updateTempoMismatchNotice()"> hari'
       +     '</small>'
       +     '<div id="tempo_master_warn_'+idx+'" class="small text-warning font-weight-bold'+(isMasterMismatch ? '' : ' d-none')+'"><i class="fas fa-exclamation-triangle mr-1"></i>Tidak sesuai dengan master barang (<span id="tempo_master_val_'+idx+'">'+(tempoMaster !== '' ? tempoMaster : '-')+'</span> hari)</div>'
       +   '</div>'
       +   '<button type="button" class="btn btn-xs btn-outline-primary ml-1 btn-pick" data-idx="'+idx+'">'
       +   '<i class="fas fa-search"></i> Pilih</button>'
       + '</div>'
       + '<div class="mt-1 small">'
       +   '<span class="text-success font-weight-bold">Stock: '
       +     '<span id="avail-box_'+idx+'" data-avail-box="'+avBox+'">'+fmtNum(avBox,0)+'</span> box'
       +   '</span>'
       +   ' + <span class="text-info"><span id="avail-ecer_'+idx+'" data-avail-ecer="'+avEcer
       +     '" data-avail-total="'+av+'">'+fmtNum(avEcer,0)+'</span> pcs ecer</span>'
       + '</div>'
       + '</td>';

    /* 1 Expired/Lot */
    h += '<td>'
       + '<select name="expired_date[]" id="exp_'+idx+'" class="form-control form-control-sm mb-1'
       + (expSoon?' border-danger text-danger':'')+'" required>'
       + '<option value="">-- Pilih barang --</option>'
       + expOption + '</select>'
       + '<input type="hidden" name="no_lot[]" id="lot_'+idx+'" value="'+esc(lot)+'">'
       + '<div class="input-group input-group-sm mt-1">'
       +   '<div class="input-group-prepend"><span class="input-group-text py-0 px-1" style="font-size:10px">Lot</span></div>'
       +   '<input type="text" id="lotlbl_'+idx+'" class="form-control form-control-sm py-0" value="'+esc(lot)+'" readonly placeholder="-" style="font-size:11px">'
       + '</div>'
       + '<div id="expwarn_'+idx+'" class="mt-1">'
       + (expSoon ? '<small class="text-danger"><i class="fas fa-exclamation-triangle"></i> &lt;30 hr</small>' : '')
       + '</div></td>';

    /* 2 Qty Box */
    h += '<td><input type="number" step="1" min="0" name="qty_box[]" id="qtybox_'+idx+'"'
       + ' onwheel="this.blur()" class="form-control form-control-sm text-center" value="'+qtyBox+'">'
       + '<small class="text-muted d-block text-center">maks <span id="maxbox_'+idx+'">'+fmtNum(avBox,0)+'</span></small></td>';

    /* 3 Eceran */
    h += '<td><input type="number" step="1" min="0" name="qty_satuan[]" id="qtyecer_'+idx+'"'
       + ' onwheel="this.blur()" class="form-control form-control-sm text-center" value="'+qtySat+'">'
       + '<small class="text-muted d-block text-center">maks <span id="maxecer_'+idx+'">'+fmtNum(avEcer,0)+'</span></small></td>';

    /* 4 Total Pcs */
    h += '<td class="text-center align-middle"><b id="qtylbl_'+idx+'">'+fmtNum(qtyKecil,0)+'</b><br><small class="text-muted">pcs</small></td>';

    /* 5 Satuan */
    h += '<td><input type="text" id="satlbl_'+idx+'" class="form-control form-control-sm" value="'+esc(sat)+'" readonly></td>';

    /* 6 Harga (Manual Input) */
    h += '<td>'
       + '<input type="text" inputmode="numeric" autocomplete="off" name="hrg_satuan[]" id="hrg_'+idx+'"'
       + ' class="form-control form-control-sm text-right'+(isBelowPl ? ' text-danger border-danger font-weight-bold' : '')+'" value="'+(hrg > 0 ? formatHargaInput(hrg) : '')+'" placeholder="Harga" required>'
       + '<small id="pl_info_'+idx+'" class="text-muted mt-1 '+(pl > 0 && !isBelowPl ? 'd-block' : 'd-none')+'"><span id="pl_info_label_'+idx+'">Harga pricelist</span>'+(plTierLabel ? ' ('+esc(plTierLabel)+')' : '')+'</small>'
       + '<small id="pl_warn_'+idx+'" class="text-danger font-weight-bold '+(isBelowPl ? 'd-block' : 'd-none')+'"><i class="fas fa-exclamation-circle mr-1"></i>Di bawah pricelist</small>'
       + '<div id="hargaapproval_wrap_'+idx+'" class="mt-1" style="'+(hargaApproval ? '' : 'display:none')+'">'
       +   '<select name="harga_approval_by[]" id="hargaapproval_'+idx+'" class="form-control form-control-sm">'
       +     '<option value="">-- Approval harga --</option>'
       +     '<option value="direksi"'+(hargaApproval === 'direksi' ? ' selected' : '')+'>Direksi</option>'
       +     '<option value="koor sc"'+(hargaApproval === 'koor sc' ? ' selected' : '')+'>Koor SC</option>'
       +     '<option value="kadep keu & sc"'+(hargaApproval === 'kadep keu & sc' ? ' selected' : '')+'>Kadep Keu &amp; SC</option>'
       +   '</select>'
       + '</div>'
       + '<div id="hrgwarn_'+idx+'" class="mt-1"></div>'
       + '</td>';

    /* 7 Disc */
    h += '<td><input type="number" step="0.01" min="0" max="100" name="disc[]" id="disc_'+idx+'"'
       + ' onwheel="this.blur()" class="form-control form-control-sm text-center" value="'+disc+'"></td>';

    /* 8 Stl Disc */
    h += '<td class="text-right align-middle"><small class="text-muted d-block" style="font-size:10px">stl disc</small><b id="subdisc_'+idx+'">'+fmtNum(subDisc)+'</b></td>';

    /* 9 Subtotal */
    h += '<td class="text-right align-middle"><b id="sub_'+idx+'">Rp '+fmtNum(sub)+'</b></td>';

    /* 10 Hapus */
    h += '<td class="text-center align-middle"><button type="button" class="btn btn-xs btn-danger btn-remove" data-idx="'+idx+'"><i class="fas fa-trash"></i></button></td>';

    h += '</tr>';
    return h;
}

/* ================================================================
   TAMBAH BARIS — mengembalikan idx baris yang baru dibuat
================================================================ */
function tambahBaris(d) {
    document.getElementById('item-body').insertAdjacentHTML('beforeend', buatBaris(rowIdx, d || {}));
    bindBaris(rowIdx);
    return rowIdx++;   // ← return idx, LALU increment
}

function terapkanTempoTestMarket() {
    var checkbox = document.getElementById('is_test_market');
    var isTestMarket = checkbox && checkbox.checked;
    document.querySelectorAll('#item-body tr').forEach(function(tr) {
        var i = tr.dataset.idx;
        var input = document.getElementById('tempo_hari_' + i);
        var warn = document.getElementById('tempo_master_warn_' + i);
        if (isTestMarket && input) input.value = '0';
        if (warn) warn.classList.toggle('d-none', isTestMarket);
    });
    updateTempoMismatchNotice();
}

var checkboxTestMarket = document.getElementById('is_test_market');
if (checkboxTestMarket) {
    checkboxTestMarket.addEventListener('change', terapkanTempoTestMarket);
}

function bindBaris(idx) {
    ['qtybox_','qtyecer_','disc_'].forEach(function(f) {
        var el = document.getElementById(f+idx);
        if (!el) return;
        el.addEventListener('input',  function(){
            if (f === 'qtybox_') applyQtyTierPrice(idx);
            hitungBaris(idx);
        });
        el.addEventListener('change', function(){
            if (f === 'qtybox_') applyQtyTierPrice(idx);
            hitungBaris(idx);
        });
    });

    var elHarga = document.getElementById('hrg_'+idx);
    if (elHarga) {
        elHarga.addEventListener('input', function() {
            hitungBaris(idx);
        });
        elHarga.addEventListener('change', function() {
            this.value = formatHargaInput(this.value);
            hitungBaris(idx);
        });
        elHarga.addEventListener('blur', function() {
            if (String(this.value).trim() !== '') {
                this.value = formatHargaInput(this.value);
            }
        });
        elHarga.addEventListener('focus', function() {
            this.select();
        });
    }

    /* Validasi qty box */
    var elBox = document.getElementById('qtybox_'+idx);
    if (elBox) elBox.addEventListener('change', function() {
        var elE   = document.getElementById('avail-ecer_'+idx);
        var avTot = elE ? parseFloat(elE.dataset.availTotal||0) : 0;
        var maxB  = Math.floor(avTot / getIsi(idx));
        var v     = parseInt(this.value)||0;
        if (v > maxB) { this.value = maxB; hitungBaris(idx); salesToast('warning', 'Qty box melebihi stok. Maks ' + maxB + ' box.'); }
    });

    /* Validasi qty eceran */
    var elEcer = document.getElementById('qtyecer_'+idx);
    if (elEcer) elEcer.addEventListener('change', function() {
        var elE   = document.getElementById('avail-ecer_'+idx);
        var avTot = elE ? parseFloat(elE.dataset.availTotal||0) : 0;
        var qBox  = parseInt((document.getElementById('qtybox_'+idx)||{value:0}).value)||0;
        var sisa  = avTot - (qBox * getIsi(idx));
        var v     = parseInt(this.value)||0;
        if (v > sisa) {
            this.value = Math.max(0, Math.floor(sisa));
            hitungBaris(idx);
            salesToast('warning', sisa<=0 ? 'Stok habis.' : 'Maks ' + Math.floor(sisa) + ' pcs eceran.');
        }
    });

    /* Ganti expired */
    var sel = document.getElementById('exp_'+idx);
    if (sel) sel.addEventListener('change', function() {
        var opt = this.options[this.selectedIndex];
        if (!opt || this.selectedIndex === 0) return;
        var av  = parseFloat(opt.dataset.av  || 0);
        var lot = opt.dataset.lot || '';
        var bg  = parseFloat(opt.dataset.ton || 0);
        var km  = parseFloat(opt.dataset.kub || 0);
        var isi = parseInt(opt.dataset.isi   || 1); if (isi < 1) isi = 1;

        document.getElementById('bg_' +idx).value = bg;
        document.getElementById('km_' +idx).value = km;
        document.getElementById('isi_'+idx).value = isi;
        document.getElementById('lot_'+idx).value = lot;
        var elLL = document.getElementById('lotlbl_'+idx); if (elLL) elLL.value = lot;

        var avBox  = Math.floor(av / isi);
        var avEcer = Math.floor(av % isi);
        var elB = document.getElementById('avail-box_'+idx);
        var elE = document.getElementById('avail-ecer_'+idx);
        if (elB) { elB.textContent = fmtNum(avBox,0); elB.dataset.availBox = avBox; }
        if (elE) { elE.textContent = fmtNum(avEcer,0); elE.dataset.availEcer = avEcer; elE.dataset.availTotal = av; }
        var mxB = document.getElementById('maxbox_'+idx);
        var mxE = document.getElementById('maxecer_'+idx);
        if (mxB) mxB.textContent = fmtNum(avBox,0);
        if (mxE) mxE.textContent = fmtNum(avEcer,0)+' pcs';

        var soon = opt.value && isExpiringSoon(opt.value);
        var ew   = document.getElementById('expwarn_'+idx);
        if (ew)  ew.innerHTML = soon ? '<small class="text-danger"><i class="fas fa-exclamation-triangle"></i> &lt;30 hr</small>' : '';
        soon ? sel.classList.add('border-danger','text-danger') : sel.classList.remove('border-danger','text-danger');
        hitungBaris(idx);
    });
}

/* ================================================================
   KALKULASI
================================================================ */
function applyQtyTierPrice(idx) {
    var tiers = rowPricelistTiers[idx] || [];
    var basePl = parseFloat(rowPricelistBase[idx] || 0);
    var elPl = document.getElementById('pl_' + idx);
    var elPlInfo = document.getElementById('pl_info_' + idx);
    var elHrg = document.getElementById('hrg_' + idx);
    var qtyBox = parseFloat((document.getElementById('qtybox_' + idx) || {value: 0}).value) || 0;

    if (!elPl) return;

    var matched = resolveQtyTierMatch(tiers, qtyBox);
    if (matched && parseFloat(matched.harga || 0) > 0) {
        var tierHarga = parseFloat(matched.harga);
        elPl.value = tierHarga;
        if (elPlInfo) {
            elPlInfo.innerHTML = '<span id="pl_info_label_' + idx + '">Harga pricelist</span>' + (matched.label ? ' (' + esc(matched.label) + ')' : '');
            elPlInfo.classList.remove('d-none');
            elPlInfo.classList.add('d-block');
        }
        if (elHrg) {
            elHrg.value = formatHargaInput(tierHarga);
        }
    } else {
        elPl.value = basePl;
        if (elPlInfo) {
            elPlInfo.innerHTML = '<span id="pl_info_label_' + idx + '">Harga pricelist</span>';
            elPlInfo.classList.toggle('d-block', basePl > 0);
            elPlInfo.classList.toggle('d-none', !(basePl > 0));
        }
        if (elHrg && Array.isArray(tiers) && tiers.length > 0 && basePl > 0) {
            elHrg.value = formatHargaInput(basePl);
        }
    }
}

function updatePricelistIndicator(idx) {
    var elHrg = document.getElementById('hrg_' + idx);
    var elPl = document.getElementById('pl_' + idx);
    var elPlInfo = document.getElementById('pl_info_' + idx);
    var elPlWarn = document.getElementById('pl_warn_' + idx);
    if (!elHrg || !elPl) return;

    var pl = parseFloat(elPl.value || 0);
    var hrg = parseHargaInput(elHrg.value);

    if (elPlInfo) {
        if (pl > 0 && !isBelow) {
            elPlInfo.classList.remove('d-none');
            elPlInfo.classList.add('d-block');
        } else {
            elPlInfo.classList.remove('d-block');
            elPlInfo.classList.add('d-none');
        }
    }

    var isBelow = (pl > 0 && hrg > 0 && (hrg + 0.0001) < pl);
    var elPlLabel = document.getElementById('pl_info_label_' + idx);
    if (elPlLabel) elPlLabel.textContent = isBelow ? 'Di bawah pricelist' : 'Harga pricelist';
    elHrg.classList.toggle('text-danger', isBelow);
    elHrg.classList.toggle('border-danger', isBelow);
    elHrg.classList.toggle('font-weight-bold', isBelow);
    if (elPlWarn) {
        elPlWarn.classList.toggle('d-none', !isBelow);
        elPlWarn.classList.toggle('d-block', isBelow);
    }
}

function hitungBaris(idx) {
    updatePricelistIndicator(idx);
    function v(id) {
        var e=document.getElementById(id);
        if (!e) return 0;
        return id.indexOf('hrg_') === 0 ? parseHargaInput(e.value) : (parseFloat(e.value)||0);
    }
    var hrg=v('hrg_'+idx), qBox=v('qtybox_'+idx), qSat=v('qtyecer_'+idx);
    var disc=v('disc_'+idx);
    var isi=getIsi(idx);

    var qK   = (qBox*isi)+qSat;
    var sD   = hrg*qK*(1-disc/100);
    var tot  = sD;

    var elQ  = document.getElementById('qtylbl_' +idx);
    var elSD = document.getElementById('subdisc_'+idx);
    var elS  = document.getElementById('sub_'    +idx);
    if (elQ)  elQ.textContent  = fmtNum(qK,0);
    if (elSD) elSD.textContent = fmtNum(sD);
    if (elS)  elS.textContent  = 'Rp ' + fmtNum(tot);

    hitungGrand(); hitungTK();
}

// Menampilkan informasi per baris dan di sisi kiri GRAND TOTAL jika tempo berbeda atau tidak sesuai master barang
function updateTempoMismatchNotice() {
    var noticeEl = document.getElementById('tempo-mismatch-notice');

    var tempos = {};
    var hasMasterMismatch = false;
    document.querySelectorAll('#item-body tr').forEach(function(tr) {
        var i = tr.dataset.idx;
        var kd = ((document.getElementById('kd_' + i) || {}).value || '').trim();
        var tempoEl = document.getElementById('tempo_hari_' + i);
        var masterEl = document.getElementById('tempo_master_hari_' + i);
        var warnEl = document.getElementById('tempo_master_warn_' + i);
        if (!kd) {
            if (warnEl) warnEl.classList.add('d-none');
            return;
        }
        if (!tempoEl) return;
        var val = parseInt(tempoEl.value, 10);
        if (!isNaN(val)) tempos[val] = true;

        var masterVal = masterEl ? parseInt(masterEl.value, 10) : NaN;
        var rowMasterMismatch = (!isNaN(val) && !isNaN(masterVal) && val !== masterVal);
        var isTestMarket = !!((document.getElementById('is_test_market') || {}).checked);
        if (warnEl) warnEl.classList.toggle('d-none', isTestMarket || !rowMasterMismatch);
        if (rowMasterMismatch && !isTestMarket) hasMasterMismatch = true;
    });

    if (!noticeEl) return;
    var hasCrossMismatch = Object.keys(tempos).length > 1;
    var msgs = [];
    if (hasCrossMismatch) msgs.push('Tempo barang tidak sama.');
    if (hasMasterMismatch) msgs.push('Ada tempo yang tidak sesuai dengan master barang.');

    if (msgs.length) {
        noticeEl.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i> ' + msgs.join(' ');
        noticeEl.classList.remove('d-none');
    } else {
        noticeEl.classList.add('d-none');
    }
}

function hitungGrand() {
    var g=0;
    document.querySelectorAll('#item-body tr').forEach(function(tr) {
        var i=tr.dataset.idx;
        var hrg=parseHargaInput((document.getElementById('hrg_'+i)||{value:0}).value);
        var qB =parseFloat((document.getElementById('qtybox_'+i)||{value:0}).value)||0;
        var qE =parseFloat((document.getElementById('qtyecer_'+i)||{value:0}).value)||0;
        var d  =parseFloat((document.getElementById('disc_'+i)||{value:0}).value)||0;
        var qK =(qB*getIsi(i))+qE;
        g += hrg*qK*(1-d/100);
    });
    document.getElementById('total-grand').textContent = 'Rp ' + fmtNum(g);
    updateTempoMismatchNotice();
}

function hitungTK() {
    var tT=0,tK=0,tP=0,tB=0,tE=0;
    document.querySelectorAll('#item-body tr').forEach(function(tr) {
        var i=tr.dataset.idx;
        var qB=parseFloat((document.getElementById('qtybox_'+i)||{value:0}).value)||0;
        var qE=parseFloat((document.getElementById('qtyecer_'+i)||{value:0}).value)||0;
        var bg=parseFloat((document.getElementById('bg_'+i)||{value:0}).value)||0;
        var km=parseFloat((document.getElementById('km_'+i)||{value:0}).value)||0;
        var qK=(qB*getIsi(i))+qE;
        tT+=qK*bg/1000000; tK+=qK*km; tP+=qK; tB+=qB; tE+=qE;
    });
    document.getElementById('lbl-tonase').textContent      = fmtNum(tT,3);
    document.getElementById('lbl-kubikasi').textContent    = fmtNum(tK,5);
    var tonUsed = document.getElementById('lbl-tonase-used');
    var kubUsed = document.getElementById('lbl-kubikasi-used');
    if (tonUsed) tonUsed.textContent = fmtNum(tT,3);
    if (kubUsed) kubUsed.textContent = fmtNum(tK,5);
    var sisaT = Math.max(0, BATAS_TONASE - tT);
    var sisaK = Math.max(0, BATAS_KUBIKASI - tK);
    var sisaTEl = document.getElementById('lbl-tonase-sisa');
    var sisaKEl = document.getElementById('lbl-kubikasi-sisa');
    if (sisaTEl) { sisaTEl.textContent = fmtNum(sisaT,3) + ' ton'; sisaTEl.className = tT > BATAS_TONASE ? 'text-danger' : 'text-success'; }
    if (sisaKEl) { sisaKEl.textContent = fmtNum(sisaK,4) + ' m3'; sisaKEl.className = tK > BATAS_KUBIKASI ? 'text-danger' : 'text-success'; }
    document.getElementById('lbl-total-kecil').textContent = fmtNum(tP,0);
    document.getElementById('lbl-total-box').textContent   = fmtNum(tB,0);
    document.getElementById('lbl-total-ecer').textContent  = fmtNum(tE,0);

    var bT=document.getElementById('tonase-bar');
    var bK=document.getElementById('kubikasi-bar');
    var pctT = BATAS_TONASE>0 ? Math.min(tT/BATAS_TONASE*100,100) : 0;
    var pctK = BATAS_KUBIKASI>0 ? Math.min(tK/BATAS_KUBIKASI*100,100) : 0;
    if(bT){
        bT.style.width=pctT.toFixed(2)+'%';
        bT.className='progress-bar progress-bar-striped '+(tT>BATAS_TONASE?'bg-danger':(pctT>=80?'bg-warning':'bg-success'));
        bT.textContent=pctT.toFixed(1)+'%';
    }
    if(bK){
        bK.style.width=pctK.toFixed(2)+'%';
        bK.className='progress-bar progress-bar-striped '+(tK>BATAS_KUBIKASI?'bg-danger':(pctK>=80?'bg-warning':'bg-info'));
        bK.textContent=pctK.toFixed(1)+'%';
    }
    var wT=document.getElementById('lbl-tonase-warn');   if(wT) wT.classList.toggle('d-none',tT<=BATAS_TONASE);
    var wK=document.getElementById('lbl-kubikasi-warn'); if(wK) wK.classList.toggle('d-none',tK<=BATAS_KUBIKASI);
}

/* ================================================================
   LOAD STOK — pakai cache, tidak load ulang jika sudah ada
================================================================ */
function loadStock(callback) {
    var gid = document.getElementById('gudang_id_input').value;
    if (!gid) {
        document.getElementById('gudang-hint').classList.remove('d-none');
        salesToast('warning', 'Pilih gudang terlebih dahulu.');
        return;
    }
    document.getElementById('gudang-hint').classList.add('d-none');

    /* ── CACHE HIT: langsung render, tidak fetch ulang ── */
    if (stockLoaded && stockCache.length) {
        renderStock(stockCache);
        if (callback) callback();
        return;
    }

    document.getElementById('stock-body').innerHTML =
        '<tr><td colspan="12" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat stok...</td></tr>';

    salesLoading(true, 'Memuat stok barang...');
    fetch(stockUrl(gid))
        .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
        .then(function(res){
            if (res.status !== 'ok') throw new Error(res.message||'Error server');
            stockCache  = res.data || [];
            stockLoaded = true;
            renderStock(stockCache);
            if (callback) callback();
        })
        .catch(function(err){
            document.getElementById('stock-body').innerHTML =
            '<tr><td colspan="12" class="text-center text-danger py-3">'+esc(err.message)+'</td></tr>';
        })
        .finally(function(){
            salesLoading(false);
        });
}

// Menentukan class warna badge berdasarkan jumlah hari tempo
function getTempoBadgeClass(tempo) {
    if (tempo <= 0)  return 'badge-success';
    if (tempo <= 14) return 'badge-primary';
    if (tempo <= 30) return 'badge-info';
    if (tempo <= 45) return 'badge-warning';
    if (tempo <= 60) return 'badge-danger';
    return 'badge-dark';
}

function renderStock(data) {
    var q = (document.getElementById('stock-search').value||'').toLowerCase();
    var list = q ? data.filter(function(d){
        return String(d.kd_barang||'').toLowerCase().indexOf(q)>=0 ||
               String(d.nama_barang||'').toLowerCase().indexOf(q)>=0;
    }) : data;

    if (!list.length) {
        document.getElementById('stock-body').innerHTML =
            '<tr><td colspan="12" class="text-center text-muted py-3">Tidak ada stok.</td></tr>';
        return;
    }
    var html='', lastKd=null;
    list.forEach(function(d){
        var kd=d.kd_barang||'', isNew=(kd!==lastKd); lastKd=kd;
        var isi=parseInt(d.isi_per_box||1);
        var avT=parseFloat(d.available_stock||0);
        var avB=parseInt(d.available_box||0);
        var avE=parseInt(d.available_ecer||0);
        var exp=d.exp_date||d.expired_date||'';
        var stockKey=d.stock_key||[String(d.stock_batch_id||d.id||''), kd, String(d.gudang_id||''), d.no_lot||'', exp].join('|');
        var gdgId=String(d.gudang_id||'');
        var gdgObj=GUDANG_LIST.filter(function(g){return String(g.id_gudang)===gdgId;})[0];
        var gdgNm=gdgObj?gdgObj.nama_gudang:(gdgId||'-');
        var fokus = d.produk_fokus || '-';
        var tempo = (d.tempo_hari !== undefined && d.tempo_hari !== null && d.tempo_hari !== '') ? parseInt(d.tempo_hari, 10) : 30;
        var tempoBadge = getTempoBadgeClass(tempo);

        var itemTiers = Array.isArray(d.pricelist_tiers) ? d.pricelist_tiers : [];
        var tierSummary = itemTiers.length
            ? itemTiers.map(function(t){ return esc(t.label) + ': Rp ' + fmtNum(parseFloat(t.harga||0)); }).join(' | ')
            : '';

        html+='<tr class="tr-pick-stock-row" style="cursor:pointer;" tabindex="0" data-stock-key="'+esc(stockKey)+'">';
        html+='<td><span class="stock-code-badge">'+esc(kd)+'</span>'
            +'<span class="stock-name-main">'+esc(d.nama_barang||'')+'</span>'
            +(parseFloat(d.harga_pricelist||0) > 0 ? '<span class="stock-name-sub text-primary font-weight-bold">Pricelist: Rp '+fmtNum(parseFloat(d.harga_pricelist||0))+'</span>' : '')
            +(tierSummary ? '<span class="stock-name-sub text-info">'+tierSummary+'</span>' : '')
            +(!isNew?'<span class="stock-name-sub">Lot lain untuk barang yang sama</span>':'')
            +'</td>';
        html+='<td class="text-center"><span class="badge badge-light border">'+esc(fokus)+'</span></td>';
        html+='<td class="text-center"><span class="badge '+tempoBadge+'">'+tempo+' hari</span></td>';
        html+='<td>'+(exp?'<span class="stock-exp-badge '+(isExpiringSoon(exp)?'warn':'ok')+'">'+esc(formatTgl(exp))+'</span>':'<span class="text-muted">-</span>')+'</td>';
        html+='<td class="text-center stock-lot-cell"><span class="stock-lot-pill">'+esc(d.no_lot||'-')+'</span></td>';
        html+='<td class="text-right"><span class="stock-metric text-success">'+fmtNum(avB,0)+'</span><span class="stock-metric-label">box</span></td>';
        html+='<td class="text-right"><span class="stock-metric text-info">'+fmtNum(avE,0)+'</span><span class="stock-metric-label">pcs</span></td>';
        html+='<td><span class="font-weight-bold text-secondary">'+esc(d.satuan||'-')+'</span></td>';
        html+='<td class="text-right col-stock-hidden"><small>'+(parseFloat(d.berat_gram||0)/1000).toFixed(3)+' kg</small></td>';
        html+='<td class="text-right col-stock-hidden"><small>'+parseFloat(d.kubikasi_m3||0).toFixed(6)+' m³</small></td>';
        html+='<td class="col-stock-hidden"><small class="text-muted">'+esc(gdgNm)+'</small></td>';
        html+='<td class="text-center"><button type="button" tabindex="-1" class="btn btn-sm btn-primary btn-pick-stock"'
            +' data-kd="'+esc(kd)+'" data-nm="'+esc(d.nama_barang||'')+'" data-exp="'+esc(exp)+'"'
            +' data-lot="'+esc(d.no_lot||'')+'" data-sat="'+esc(d.satuan||'')+'" data-av="'+avT+'"'
            +' data-ton="'+parseFloat(d.berat_gram||0)+'" data-kub="'+parseFloat(d.kubikasi_m3||0)+'"'
            +' data-isi="'+isi+'" data-gudang="'+esc(gdgId)+'" data-pk="'+parseFloat(d.hpp||0)+'"'
            +' data-pl="'+parseFloat(d.harga_pricelist||0)+'"'
            +' data-tiers="'+esc(JSON.stringify(itemTiers))+'"'
            +' data-fokus="'+esc(fokus)+'" data-tempo="'+tempo+'"'
            +' data-stock-key="'+esc(stockKey)+'">'
            +'<i class="fas fa-check mr-1"></i>Pilih</button></td>';
        html+='</tr>';
    });
    document.getElementById('stock-body').innerHTML = html;
}

/* ================================================================
   APPLY BARANG KE BARIS — dipanggil setelah user pilih dari modal
================================================================ */
function applyBarangKeBaris(i, btn) {
    var kd = btn.dataset.kd;
    var beratBarang = parseFloat(btn.dataset.ton || 0);
    var kubikBarang = parseFloat(btn.dataset.kub || 0);
    var produkFokus = btn.dataset.fokus || '-';
    var tempoHari = (btn.dataset.tempo !== undefined && btn.dataset.tempo !== '') ? parseInt(btn.dataset.tempo, 10) : 30;
    document.getElementById('kd_'    +i).value       = kd;
    document.getElementById('nm_'    +i).value       = btn.dataset.nm;
    var fokusEl = document.getElementById('produk_fokus_' + i);
    if (fokusEl) fokusEl.value = produkFokus;
    var tempoEl = document.getElementById('tempo_hari_' + i);
    if (tempoEl) tempoEl.value = tempoHari;
    var tempoMasterEl = document.getElementById('tempo_master_hari_' + i);
    if (tempoMasterEl) tempoMasterEl.value = tempoHari;
    var tempoMasterValEl = document.getElementById('tempo_master_val_' + i);
    if (tempoMasterValEl) tempoMasterValEl.textContent = tempoHari;
    document.getElementById('kdlbl_' +i).textContent = kd;
    document.getElementById('nmlbl_' +i).innerHTML   = esc(btn.dataset.nm);
    document.getElementById('fokuslbl_' +i).textContent = produkFokus;
    document.getElementById('pk_'    +i).value       = btn.dataset.pk;
    var plBasePicked = parseFloat(btn.dataset.pl || 0);
    var tiersPicked = [];
    try {
        tiersPicked = btn.dataset.tiers ? JSON.parse(btn.dataset.tiers) : [];
    } catch (err) {
        tiersPicked = [];
    }
    rowPricelistBase[i] = plBasePicked;
    rowPricelistTiers[i] = Array.isArray(tiersPicked) ? tiersPicked : [];
    var plEl = document.getElementById('pl_' + i);
    if (plEl) plEl.value = plBasePicked;
    var hrgEl = document.getElementById('hrg_' + i);
    if (hrgEl) {
        hrgEl.value = plBasePicked > 0 ? formatHargaInput(plBasePicked) : '';
    }
    applyQtyTierPrice(i);
    updatePricelistIndicator(i);
    document.getElementById('sat_'   +i).value       = btn.dataset.sat;
    document.getElementById('satlbl_'+i).value       = btn.dataset.sat;
    document.getElementById('bg_'    +i).value       = beratBarang;
    document.getElementById('km_'    +i).value       = kubikBarang;

    var isiDef = parseInt(btn.dataset.isi||1); if(isiDef<1) isiDef=1;
    document.getElementById('isi_'+i).value = isiDef;

    /* Manual input harga — HPP tidak di-autofill ke harga */

    /* Rebuild dropdown expired */
    var rows = stockCache.filter(function(s){ return (s.kd_barang||'')===kd; });
    var sel  = document.getElementById('exp_'+i);
    sel.innerHTML = '<option value="">-- Pilih Expired Date --</option>';
    rows.forEach(function(s){
        var opt=document.createElement('option');
        var ed=s.exp_date||s.expired_date||'';
        var stockKey=s.stock_key||[String(s.stock_batch_id||s.id||''), kd, String(s.gudang_id||''), s.no_lot||'', ed].join('|');
        opt.value=ed;
        var isiS=parseInt(s.isi_per_box||1);
        var avB=Math.floor(parseFloat(s.available_stock||0)/isiS);
        var avE=Math.floor(parseFloat(s.available_stock||0)%isiS);
        opt.textContent=formatTgl(ed)+(s.no_lot?' | Lot: '+s.no_lot:'')+' ['+fmtNum(avB,0)+' box + '+fmtNum(avE,0)+' pcs]';
        opt.dataset.ton=parseFloat(s.berat_gram||0);
        opt.dataset.kub=parseFloat(s.kubikasi_m3||0);
        opt.dataset.av =parseFloat(s.available_stock||0);
        opt.dataset.lot=s.no_lot||'';
        opt.dataset.isi=parseInt(s.isi_per_box||1);
        opt.dataset.gudang=s.gudang_id||'';
        opt.dataset.stockKey=stockKey;
        if (stockKey===(btn.dataset.stockKey||'')) opt.selected=true;
        sel.appendChild(opt);
    });
    if (rows.length===1) sel.selectedIndex=1;
    sel.dispatchEvent(new Event('change'));

    /* Reset qty hanya baris ini */
    document.getElementById('qtybox_' +i).value = 0;
    document.getElementById('qtyecer_'+i).value = 0;
    hitungBaris(i);
}

/* ================================================================
   RENDER CUSTOMER
================================================================ */
function renderCustomers(q) {
    q = (q||'').toLowerCase();
    var selectedSalesman = '';
    if (IS_SUPER_SALES) {
        var elSalesman = document.getElementById('salesman_select');
        selectedSalesman = elSalesman ? String(elSalesman.value || '').trim().toLowerCase() : '';
    }
    var baseList = CUSTOMERS;
    if (IS_SUPER_SALES && selectedSalesman !== '') {
        baseList = CUSTOMERS.filter(function(c){
            return String(c.nama_sales || '').trim().toLowerCase() === selectedSalesman;
        });
    }
    var list = q ? baseList.filter(function(c){
        return String(c.nama_customer||'').toLowerCase().indexOf(q) >= 0 ||
               String(c.nama_kios||'').toLowerCase().indexOf(q) >= 0 ||
               String(c.regional||'').toLowerCase().indexOf(q) >= 0 ||
               String(c.alamat_kios||'').toLowerCase().indexOf(q) >= 0 ||
               String(c.kd_customer||'').toLowerCase().indexOf(q) >= 0 ||
               String(c.kd_rute||'').toLowerCase().indexOf(q) >= 0;
    }) : baseList;
    if (!list.length) {
        document.getElementById('customer-body').innerHTML =
            '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada customer.</td></tr>';
        return;
    }
    var html = '';
    list.forEach(function(c){
        var nama = c.nama_customer || '';
        var initials = String(nama || '?').trim().split(/\s+/).slice(0, 2).map(function(part){
            return part.charAt(0);
        }).join('').toUpperCase() || '?';
        var unpaidFlag = c.has_unpaid_1000 ? '1' : '0';
        var hasPiutang = !!c.has_piutang;
        var totalPiutang = parseFloat(c.total_piutang || 0);
        var totalFaktur = parseInt(c.total_faktur_piutang || 0);

        var piutangHtml = '';
        if (hasPiutang && totalPiutang > 0) {
            piutangHtml = '<span class="badge badge-danger text-white px-2 py-1 font-weight-bold" style="font-size:11px;" title="Memiliki piutang belum lunas">'
                        + '<i class="fas fa-exclamation-circle mr-1"></i> ' + formatRupiah(totalPiutang) + ' (' + totalFaktur + ' Faktur)'
                        + '</span>';
        } else {
            piutangHtml = '<span class="badge badge-success text-white px-2 py-1 font-weight-bold" style="font-size:11px;">'
                        + '<i class="fas fa-check mr-1"></i> Lunas'
                        + '</span>';
        }

        html += '<tr class="tr-pick-customer" tabindex="0"'
              + ' data-kd="'+esc(c.kd_customer)+'"'
              + ' data-nama="'+esc(c.nama_customer)+'"'
              + ' data-plafon="'+esc(c.plafon_aktif||'')+'"'
              + ' data-unpaid="'+unpaidFlag+'"'
              + ' data-has-piutang="'+(hasPiutang ? '1' : '0')+'"'
              + ' data-piutang="'+totalPiutang+'"'
              + ' data-faktur-count="'+totalFaktur+'"'
              + ' title="Klik untuk memilih">'
              + '<td><div class="d-flex align-items-center">'
              + '<span class="customer-avatar">'+esc(initials)+'</span>'
              + '<div><span class="customer-name-main">'+esc(nama)+'</span>'
              + '<span class="customer-code-sub">'+esc(c.kd_customer||'-')+'</span></div>'
              + '</div></td>'
              + '<td><span class="customer-kios-pill">'+esc(c.nama_kios||'-')+'</span></td>'
              + '<td><span class="customer-route-pill">'+esc(c.regional||'-')+'</span></td>'
              + '<td><span class="small text-muted" title="'+esc(c.alamat_kios||'-')+'">'+esc(c.alamat_kios||'-')+'</span></td>'
              + '<td><span class="customer-route-pill">'+esc(c.kd_rute||'-')+'</span></td>'
              + '<td><span class="customer-plafon-pill '+esc(plafonColorClass(c.plafon_aktif))+'">'+esc(formatRupiah(c.plafon_aktif))+'</span></td>'
              + '<td>' + piutangHtml + '</td>'
              + '</tr>';
    });
    document.getElementById('customer-body').innerHTML = html;
}

function parsePlafonNumber(value) {
    if (value === null || value === undefined || value === '') return null;
    var number = Number(String(value).replace(/,/g, ''));
    return isFinite(number) ? number : null;
}

function plafonColorClass(value) {
    var number = parsePlafonNumber(value);
    if (number === null) return 'text-muted';
    return number > 1000 ? 'text-success font-weight-bold' : 'text-danger font-weight-bold';
}

function formatRupiah(value) {
    var number = parsePlafonNumber(value);
    if (number === null) return '-';
    return 'Rp ' + Math.round(number).toLocaleString('id-ID');
}

function updateSelectedCustomerPlafon(kdCustomer, plafonValue) {
    var el = document.getElementById('customer_plafon_display');
    if (!el) return;

    if ((plafonValue === null || plafonValue === undefined || plafonValue === '') && kdCustomer) {
        var found = CUSTOMERS.find(function(c){
            return String(c.kd_customer || '') === String(kdCustomer || '');
        });
        plafonValue = found ? found.plafon_aktif : '';
    }

    el.innerHTML = 'Plafon : <strong class="' + esc(plafonColorClass(plafonValue)) + '">' + esc(formatRupiah(plafonValue)) + '</strong>';
}

function updateCustomerPiutangView(kdCustomer, hasPiutang, totalPiutang) {
    var $info = $('#customer_info_simple');
    var elP = document.getElementById('customer_piutang_display');

    if (!kdCustomer) {
        if ($info.length) $info.hide();
        return;
    }

    if ($info.length) $info.show();

    // Cari dari data CUSTOMERS jika parameter tidak disertakan
    if (hasPiutang === undefined || totalPiutang === undefined) {
        var custObj = CUSTOMERS.find(function(c) {
            return String(c.kd_customer || '') === String(kdCustomer || '');
        });
        if (custObj) {
            hasPiutang   = !!custObj.has_piutang;
            totalPiutang = parseFloat(custObj.total_piutang || 0);
        } else {
            hasPiutang   = false;
            totalPiutang = 0;
        }
    }

    if (elP) {
        if (hasPiutang && totalPiutang > 0) {
            elP.innerHTML = 'Piutang : <strong class="text-danger">' + esc(formatRupiah(totalPiutang)) + '</strong>';
        } else {
            elP.innerHTML = 'Piutang : <strong class="text-success">Rp 0</strong>';
        }
    }
}

function focusTableRow(selector, current, step) {
    var rows = Array.prototype.slice.call(document.querySelectorAll(selector));
    if (!rows.length) return;
    var idx = current ? rows.indexOf(current) : -1;
    var next = idx < 0 ? 0 : Math.max(0, Math.min(rows.length - 1, idx + step));
    rows[next].focus();
    rows[next].scrollIntoView({ block: 'nearest' });
}

function applyPlafonRestriction(plafon) {
    var sel = document.getElementById('cara_pembayaran');
    var warning = document.getElementById('plafon-payment-warning');
    var isPlafon1000 = (parsePlafonNumber(plafon) === 1000);
    if (!sel) return;

    Array.prototype.forEach.call(sel.options, function(opt) {
        var val = opt.value;
        if (isPlafon1000 && val === 'bg') {
            opt.style.display = 'none';
            opt.disabled = true;
            /* Jika nilai saat ini adalah bg, reset ke cash */
            if (sel.value === 'bg') {
                sel.value = 'cash';
            }
        } else {
            opt.style.display = '';
            opt.disabled = false;
        }
    });

    if (warning) warning.style.display = isPlafon1000 ? '' : 'none';
}

function chooseCustomerRow(tr) {
    if (!tr) return;
    var plafon = parsePlafonNumber(tr.dataset.plafon);
    if (plafon === 1000 && tr.dataset.unpaid === '1') {
        salesToast('error', 'Customer ini memiliki Plafon 1.000 dan masih memiliki faktur belum lunas. Tidak dapat membuat SO baru.');
        return;
    }
    
    document.getElementById('customer_id').value      = tr.dataset.kd;
    document.getElementById('customer_name').value    = tr.dataset.nama;
    document.getElementById('customer_display').value = tr.dataset.nama;
    document.getElementById('customer_plafon').value  = tr.dataset.plafon || '';
    updateSelectedCustomerPlafon(tr.dataset.kd, tr.dataset.plafon);
    updateCustomerPiutangView(
        tr.dataset.kd,
        tr.dataset.hasPiutang === '1',
        parseFloat(tr.dataset.piutang || 0),
        parseInt(tr.dataset.fakturCount || 0)
    );
    document.getElementById('customer_validation').style.display = 'none';
    applyPlafonRestriction(tr.dataset.plafon || '');
    if (parsePlafonNumber(tr.dataset.plafon) === 1000) {
        salesToast('info', 'Customer plafon 1.000: cara pembayaran hanya Cash atau Transfer.');
    }
    $('#modal-customer').modal('hide');
}

function chooseStockRow(tr) {
    if (!tr || currentRowIdx === null) return;
    var btn = tr.querySelector('.btn-pick-stock');
    if (!btn) return;
    applyBarangKeBaris(currentRowIdx, btn);
    $('#modal-stock').modal('hide');
}

/* ================================================================
   NAVIGASI KEYBOARD
================================================================ */
function keyboardFocusables(container) {
    if (!container) return [];
    return Array.prototype.slice.call(container.querySelectorAll(
        'input:not([type="hidden"]), select, textarea, button, a[href], [tabindex]'
    )).filter(function(el) {
        if (el.disabled || el.tabIndex < 0 || el.offsetParent === null) return false;
        if (el.readOnly && el.id !== 'customer_display') return false;
        return true;
    });
}

function keepTabInside(container, event) {
    var focusables = keyboardFocusables(container);
    if (!focusables.length) return;

    var currentIndex = focusables.indexOf(document.activeElement);
    var nextIndex;
    if (event.shiftKey) {
        nextIndex = currentIndex <= 0 ? focusables.length - 1 : currentIndex - 1;
    } else {
        nextIndex = currentIndex < 0 || currentIndex >= focusables.length - 1 ? 0 : currentIndex + 1;
    }

    event.preventDefault();
    focusables[nextIndex].focus();
    if (typeof focusables[nextIndex].select === 'function' && focusables[nextIndex].tagName === 'INPUT') {
        focusables[nextIndex].select();
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key !== 'Tab') return;

    var activeModal = document.querySelector('.modal.show');
    if (activeModal) {
        keepTabInside(activeModal, e);
        return;
    }

    keepTabInside(document.getElementById('form-so'), e);
});

/* ================================================================
   EVENTS
================================================================ */

/* Hapus baris / buka modal pilih barang (baris lama) */
document.getElementById('item-body').addEventListener('click', function(e) {
    var r = e.target.closest('.btn-remove');
    if (r) { r.closest('tr').remove(); hitungGrand(); hitungTK(); return; }

    var p = e.target.closest('.btn-pick');
    if (p) {
        if (!document.getElementById('gudang_id_input').value) {
            document.getElementById('gudang-hint').classList.remove('d-none');
            salesToast('warning', 'Pilih gudang terlebih dahulu.'); return;
        }
        currentRowIdx = parseInt(p.dataset.idx);   // ← baris yang menekan Pilih
        document.getElementById('stock-search').value = '';
        $('#modal-stock').modal('show');
        loadStock();
    }
});

/* Pilih barang dari modal → klik baris barang maupun tombol Pilih menulis ke currentRowIdx */
document.getElementById('stock-body').addEventListener('click', function(e) {
    var tr = e.target.closest('.tr-pick-stock-row');
    if (tr) {
        chooseStockRow(tr);
    }
});

document.getElementById('stock-search').addEventListener('keydown', function(e) {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        focusTableRow('#stock-body .tr-pick-stock-row', null, 1);
    }
});

document.getElementById('stock-body').addEventListener('keydown', function(e) {
    var tr = e.target.closest('.tr-pick-stock-row');
    if (!tr) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); focusTableRow('#stock-body .tr-pick-stock-row', tr, 1); }
    if (e.key === 'ArrowUp') { e.preventDefault(); focusTableRow('#stock-body .tr-pick-stock-row', tr, -1); }
    if (e.key === 'Enter') { e.preventDefault(); chooseStockRow(tr); }
});

/* ── TOMBOL TAMBAH BARIS ──────────────────────────────────────────
   FIX BUG: tambahBaris() dulu → ambil newIdx → set currentRowIdx
   BARU buka modal. Dengan ini pilih barang masuk ke baris BARU,
   bukan baris lama.
─────────────────────────────────────────────────────────────────── */
document.getElementById('btn-add-row').addEventListener('click', function() {
    if (!document.getElementById('gudang_id_input').value) {
        document.getElementById('gudang-hint').classList.remove('d-none');
        document.getElementById('gudang_id_input').focus();
        salesToast('warning', 'Pilih gudang terlebih dahulu.'); return;
    }
    var newIdx    = tambahBaris({});   // buat baris → dapat idx-nya
    currentRowIdx = newIdx;            // arahkan modal ke baris baru
    document.getElementById('stock-search').value = '';
    $('#modal-stock').modal('show');
    loadStock();
});

/* Customer */
var elCustDisp = document.getElementById('customer_display');
var elSalesmanSelect = document.getElementById('salesman_select');
if (elSalesmanSelect) {
    elSalesmanSelect.addEventListener('change', function() {
        document.getElementById('customer_id').value      = '';
        document.getElementById('customer_name').value    = '';
        document.getElementById('customer_display').value = '';
        document.getElementById('customer_plafon').value  = '';
    });
}
function bukaMdlCustomer() {
    if (IS_SUPER_SALES && elSalesmanSelect && !String(elSalesmanSelect.value || '').trim()) {
        salesToast('warning', 'Silakan pilih Salesman terlebih dahulu.');
        elSalesmanSelect.focus();
        return;
    }
    document.getElementById('customer-search').value = '';
    renderCustomers('');
    $('#modal-customer').modal('show');
}
elCustDisp.addEventListener('focus', bukaMdlCustomer);
elCustDisp.addEventListener('click', bukaMdlCustomer);

function focusCustomerSearch() {
    [0, 80, 180, 350].forEach(function(delay) {
        setTimeout(function(){
            if (!$('#modal-customer').hasClass('show')) return;
            var el = document.getElementById('customer-search');
            el.focus();
            el.select();
        }, delay);
    });
}

$('#modal-customer').on('shown.bs.modal', function(){
    focusCustomerSearch();
});
$('#modal-customer').on('hidden.bs.modal', function(){
    var gudang = document.getElementById('gudang_id_input');
    if (gudang) gudang.focus();
});
$('#modal-customer').on('click', function(e){
    if (e.target === this) focusCustomerSearch();
});
$('#modal-stock').on('shown.bs.modal', function(){
    setTimeout(function(){
        var el = document.getElementById('stock-search');
        el.focus();
        el.select();
    }, 50);
});
$('#modal-stock').on('hidden.bs.modal', function(){
    if (currentRowIdx === null) return;
    var qtyBox = document.getElementById('qtybox_' + currentRowIdx);
    if (qtyBox) {
        qtyBox.focus();
        qtyBox.select();
    }
});

document.getElementById('customer-search').addEventListener('input', function(){ renderCustomers(this.value); });
document.getElementById('customer-body').addEventListener('click', function(e){
    var tr = e.target.closest('.tr-pick-customer');
    chooseCustomerRow(tr);
});
document.getElementById('customer-search').addEventListener('keydown', function(e) {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        focusTableRow('#customer-body .tr-pick-customer', null, 1);
    }
});
document.getElementById('customer-body').addEventListener('keydown', function(e){
    var tr = e.target.closest('.tr-pick-customer');
    if (!tr) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); focusTableRow('#customer-body .tr-pick-customer', tr, 1); }
    if (e.key === 'ArrowUp') { e.preventDefault(); focusTableRow('#customer-body .tr-pick-customer', tr, -1); }
    if (e.key === 'Enter') { e.preventDefault(); chooseCustomerRow(tr); }
});
updateSelectedCustomerPlafon(document.getElementById('customer_id').value, '');
applyPlafonRestriction(document.getElementById('customer_plafon').value || '');

/* Cari barang */
document.getElementById('stock-search').addEventListener('input', function(){ renderStock(stockCache); });

document.getElementById('form-so').addEventListener('keydown', function(e) {
    if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA') return;
    if (e.target.closest('.modal')) return;
    var tag = e.target.tagName;
    if (!['INPUT','SELECT'].includes(tag)) return;
    e.preventDefault();
    var focusables = Array.prototype.slice.call(this.querySelectorAll('input:not([type="hidden"]), select, textarea, button, a.btn'))
        .filter(function(el) {
            return el.offsetParent !== null && !el.disabled && el.tabIndex !== -1;
        });
    var idx = focusables.indexOf(e.target);
    if (idx >= 0 && idx < focusables.length - 1) focusables[idx + 1].focus();
});

/* Ganti gudang */
document.getElementById('gudang_id_input').addEventListener('change', function(){
    var el = this;
    var gid = this.value;
    if (!gid) { stockCache=[]; stockLoaded=false; document.getElementById('gudang-hint').classList.remove('d-none'); return; }
    document.getElementById('gudang-hint').classList.add('d-none');

    var adaBarang=false;
    document.querySelectorAll('#item-body tr').forEach(function(tr){
        var i=tr.dataset.idx; if(!i) return;
        if((document.getElementById('kd_'+i)||{value:''}).value) adaBarang=true;
    });

    if (adaBarang) {
        salesConfirm({
            title: 'Ganti gudang?',
            text: 'Mengganti gudang akan menghapus semua item yang sudah dipilih.',
            icon: 'warning',
            confirmText: 'Ya, ganti gudang',
            confirmColor: '#dc2626'
        }).then(function(ok) {
            if (!ok) {
                el.value = el.dataset.prevVal || '';
                return;
            }
            document.getElementById('item-body').innerHTML='';
            rowIdx=0;
            tambahBaris({});
            hitungGrand(); hitungTK();
            el.dataset.prevVal=gid;
            stockCache=[]; stockLoaded=false;
        });
        return;
    }
    this.dataset.prevVal=gid;
    stockCache=[]; stockLoaded=false;
});

/* Submit */
var soSubmitConfirmed = false;
function simpanDraftSoCreate() {
    var form = document.getElementById('form-so');
    var fields = {};
    ['no_so', 'tanggal', 'salesman', 'customer_id', 'customer_name', 'customer_plafon', 'gudang_id', 'cara_pembayaran', 'catatan'].forEach(function(name) {
        var field = form.elements.namedItem(name);
        if (field && !Array.isArray(field)) fields[name] = field.value;
    });
    fields.is_test_market = document.getElementById('is_test_market') && document.getElementById('is_test_market').checked ? 1 : 0;
    fields.is_faktur_z = document.getElementById('is_faktur_z') && document.getElementById('is_faktur_z').checked ? 1 : 0;

    var items = [];
    document.querySelectorAll('#item-body tr').forEach(function(row) {
        var idx = row.dataset.idx;
        function val(prefix) {
            var field = document.getElementById(prefix + idx);
            return field ? field.value : '';
        }
        items.push({
            kd_barang: val('kd_'), nama_barang: val('nm_'), satuan: val('sat_'),
            hrg_pokok: val('pk_'), kode_akun: row.querySelector('[name="kode_akun[]"]')?.value || '',
            berat_gram: val('bg_'), kubikasi_m3: val('km_'), isi_per_box: val('isi_'),
            expired_date: val('exp_'), no_lot: val('lot_'),
            qty_box: val('qtybox_'), qty_satuan: val('qtyecer_'), hrg_satuan: val('hrg_'),
            disc: val('disc_'), tempo_hari: val('tempo_hari_'),
            harga_approval_by: val('hargaapproval_'), available_stock: val('avail-ecer_')
                ? (document.getElementById('avail-ecer_' + idx).dataset.availTotal || 0) : 0
        });
    });
    try {
        localStorage.setItem(SO_DRAFT_STORAGE_KEY, JSON.stringify({fields: fields, items: items, saved_at: Date.now()}));
    } catch (error) {
        // Draft di browser tidak wajib untuk melanjutkan penyimpanan SO.
    }
}

function pulihkanDraftSoCreate() {
    if (!HAS_SO_FORM_ERROR) {
        try { localStorage.removeItem(SO_DRAFT_STORAGE_KEY); } catch (error) {}
        return;
    }
    var saved;
    try { saved = JSON.parse(localStorage.getItem(SO_DRAFT_STORAGE_KEY) || 'null'); } catch (error) { saved = null; }
    if (!saved || !saved.fields) return;

    var form = document.getElementById('form-so');
    Object.keys(saved.fields).forEach(function(name) {
        var field = form.elements.namedItem(name);
        if (field && !Array.isArray(field)) field.value = saved.fields[name];
    });
    document.getElementById('is_test_market').checked = String(saved.fields.is_test_market || 0) === '1';
    document.getElementById('is_faktur_z').checked = String(saved.fields.is_faktur_z || 0) === '1';
    document.getElementById('customer_display').value = saved.fields.customer_name || '';

    document.getElementById('item-body').innerHTML = '';
    rowIdx = 0;
    (saved.items || []).forEach(function(item) { tambahBaris(item); });
    if (!(saved.items || []).length) tambahBaris({});
    document.querySelectorAll('#item-body tr').forEach(function(row) {
        var idx = row.dataset.idx;
        var expiration = document.getElementById('exp_' + idx);
        if (expiration && expiration.value) expiration.dispatchEvent(new Event('change', {bubbles: true}));
        hitungBaris(idx);
    });
    hitungGrand();
    hitungTK();
    updateSelectedCustomerPlafon(saved.fields.customer_id || '', saved.fields.customer_plafon || '');
}

document.getElementById('form-so').addEventListener('submit', function(e){
    terapkanTempoTestMarket();
    if (CAN_SELECT_SALESMAN && elSalesmanSelect && !String(elSalesmanSelect.value || '').trim()) {
        e.preventDefault();
        salesToast('warning', 'Pilih salesman terlebih dahulu.');
        elSalesmanSelect.focus();
        return;
    }
    if (!document.getElementById('customer_id').value) {
        e.preventDefault();
        document.getElementById('customer_validation').style.display='block';
        document.getElementById('customer_display').focus();
        salesToast('warning', 'Pilih customer terlebih dahulu.');
        return;
    }
    var custPlafon = parsePlafonNumber(document.getElementById('customer_plafon').value);
    var cp = ((document.getElementById('cara_pembayaran') || {}).value || '').toLowerCase().trim();
    if (custPlafon !== null && custPlafon === 1000) {
        if (cp === 'bg') {
            e.preventDefault();
            salesToast('error', 'Customer dengan plafon 1.000 hanya boleh menggunakan cara pembayaran Cash atau Transfer.');
            return;
        }
    }
    var rows=document.querySelectorAll('#item-body tr');
    var grandTotal = 0;
    rows.forEach(function(tr) {
        var i = tr.dataset.idx;
        var hrg = parseHargaInput((document.getElementById('hrg_'+i)||{value:0}).value);
        var qB  = parseFloat((document.getElementById('qtybox_'+i)||{value:0}).value)||0;
        var qE  = parseFloat((document.getElementById('qtyecer_'+i)||{value:0}).value)||0;
        var d   = parseFloat((document.getElementById('disc_'+i)||{value:0}).value)||0;
        var qK  = (qB * getIsi(i)) + qE;
        grandTotal += hrg * qK * (1 - d / 100);
    });
    // Pembayaran Cash dapat dilakukan oleh semua customer berapapun jumlah transaksinya tanpa memperdulikan plafon
    if (cp !== 'cash' && custPlafon !== null && custPlafon !== 1000 && grandTotal > custPlafon) {
        e.preventDefault();
        var kdCust = (document.getElementById('customer_id').value || '').trim();
        var ssoUrl = BASE_URL + 'sales_order/open_plafon_sso?kd_customer=' + encodeURIComponent(kdCust);
        var alertEl = document.getElementById('plafon-insufficient-alert');
        var detailEl = document.getElementById('plafon-insufficient-detail');
        var btnSso = document.getElementById('btn-open-plafon-sso');

        if (detailEl) {
            detailEl.textContent = 'Grand total SO (Rp ' + Math.round(grandTotal).toLocaleString('id-ID') + ') melebihi plafon customer (Rp ' + Math.round(custPlafon).toLocaleString('id-ID') + '). Harus Open Plafon Sementara.';
        }
        if (btnSso) {
            btnSso.href = ssoUrl;
        }
        if (alertEl) {
            alertEl.style.display = '';
            alertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        salesConfirm({
            title: 'Plafon Customer Tidak Cukup',
            text: 'Grand total SO (Rp ' + Math.round(grandTotal).toLocaleString('id-ID') + ') melebihi plafon customer (Rp ' + Math.round(custPlafon).toLocaleString('id-ID') + '). Lanjutkan pengajuan Open Plafon Sementara?',
            icon: 'warning',
            confirmText: 'Open Plafon Sementara',
            cancelText: 'Tutup'
        }).then(function(ok) {
            if (ok && kdCust !== '') {
                window.open(ssoUrl, '_blank');
            }
        });
        return;
    }
    var alertElOk = document.getElementById('plafon-insufficient-alert');
    if (alertElOk) alertElOk.style.display = 'none';
    var rows=document.querySelectorAll('#item-body tr');
    if (!rows.length) { e.preventDefault(); salesToast('warning', 'Minimal 1 item barang harus ditambahkan.'); return; }
    var errs=[];
    rows.forEach(function(tr){
        var i=tr.dataset.idx;
        var qB=parseFloat((document.getElementById('qtybox_'+i)||{value:0}).value)||0;
        var qE=parseFloat((document.getElementById('qtyecer_'+i)||{value:0}).value)||0;
        var nm=(document.getElementById('nm_'+i)||{value:'(barang)'}).value||'(barang)';
        var elE=document.getElementById('avail-ecer_'+i);
        var avT=elE?parseFloat(elE.dataset.availTotal||0):0;
        var qK=(qB*getIsi(i))+qE;
        if(qB<=0&&qE<=0) errs.push(nm+': qty 0');
        else if(qB>Math.floor(avT/getIsi(i))) errs.push(nm+': qty box melebihi stok');
        else if(qK>avT) errs.push(nm+': total '+qK+' pcs melebihi stok '+avT+' pcs');
    });
    if(errs.length){ e.preventDefault(); salesToast('error', errs.join('<br>')); return; }

    var totalTonase = 0;
    rows.forEach(function(tr){
        var i=tr.dataset.idx;
        var qB=parseFloat((document.getElementById('qtybox_'+i)||{value:0}).value)||0;
        var qE=parseFloat((document.getElementById('qtyecer_'+i)||{value:0}).value)||0;
        var bg=parseFloat((document.getElementById('bg_'+i)||{value:0}).value)||0;
        totalTonase += ((qB*getIsi(i))+qE) * bg / 1000000;
    });
    if(totalTonase > BATAS_TONASE){
        e.preventDefault();
        salesToast('error', 'Tonase melebihi batas maksimal '+fmtNum(BATAS_TONASE,0)+' ton. Total: '+fmtNum(totalTonase,3)+' ton.');
        return;
    }

    if (!soSubmitConfirmed) {
        e.preventDefault();
        var form = this;
        salesConfirm({
            title: 'Simpan Sales Order?',
            text: 'Pastikan customer, gudang, dan item barang sudah benar.',
            icon: 'question',
            confirmText: 'Ya, simpan SO',
            confirmColor: '#2563eb'
        }).then(function(ok) {
            if (!ok) return;
            soSubmitConfirmed = true;
            simpanDraftSoCreate();
            salesLoading(true, 'Menyimpan Sales Order...');
            form.submit();
        });
    }
});

/* ================================================================
   INIT
================================================================ */
(function(){
    var elG = document.getElementById('gudang_id_input');

    // Navbar, sidebar, breadcrumb, dan footer tidak ikut urutan Tab pada
    // halaman input SO. Fokus keyboard dibatasi pada form serta modal aktif.
    document.querySelectorAll('body a, body button, body input, body select, body textarea, body [tabindex]').forEach(function(el) {
        if (el.closest('#form-so') || el.closest('#modal-stock') || el.closest('#modal-customer')) return;
        el.setAttribute('tabindex', '-1');
    });

    if (EDIT_DETAILS.length) {
        if (elG) elG.dataset.prevVal = GUDANG_AWAL;
        EDIT_DETAILS.forEach(function(d){ tambahBaris(d); });
        hitungGrand(); hitungTK();
        terapkanTempoTestMarket();

        stockLoaded = false;
        stockCache = [];
    } else {
        if (elG) elG.dataset.prevVal='';
        tambahBaris({});
        hitungGrand(); hitungTK();
    }

    pulihkanDraftSoCreate();

    // Inisialisasi status customer dan piutang jika sudah terpilih (misal Edit SO)
    var initialKdCustomer = document.getElementById('customer_id') ? document.getElementById('customer_id').value : '';
    if (initialKdCustomer) {
        var initialPlafon = document.getElementById('customer_plafon') ? document.getElementById('customer_plafon').value : '';
        updateSelectedCustomerPlafon(initialKdCustomer, initialPlafon);
        updateCustomerPiutangView(initialKdCustomer);
    }

    // Mencegah scroll mouse mengubah nilai pada kolom input number (qty box, eceran, disc)
    document.addEventListener('wheel', function(e) {
        if (e.target && e.target.matches && e.target.matches('input[type="number"]')) {
            e.target.blur();
        }
    }, { passive: true });

    setTimeout(function() {
        var firstField = document.querySelector('#form-so input[name="no_so"]');
        if (firstField) {
            firstField.focus();
            firstField.select();
        }
    }, 100);
})();

var IS_ATASAN_USER = <?= !empty($is_atasan) ? 'true' : 'false' ?>;

function openModalCancelSo(idSo, noSo) {
    if (!window.Swal) {
        var reason = prompt('Masukkan alasan pembatalan Sales Order ' + (noSo || '') + ':');
        if (!reason) return;
        submitCancelSoRequest(idSo, reason, '0');
        return;
    }

    var directHtml = IS_ATASAN_USER 
        ? '<div class="text-left mt-3 p-2 bg-light border rounded"><label class="small font-weight-bold text-dark mb-0" style="cursor:pointer;"><input type="checkbox" id="swal-direct-cancel" value="1" class="mr-1"> Sebagai MNGSC (Manager SC), langsung setujui pembatalan sekarang (Auto-Approve)</label></div>' 
        : '';

    Swal.fire({
        title: 'Batalkan Sales Order?',
        html: '<div class="text-left mb-2 text-muted small">Pembatalan Sales Order ' + (noSo ? '<b>' + noSo + '</b>' : '') + ' memerlukan persetujuan dari <b>MNGSC (Manager SC)</b>. Harap masukkan alasan pembatalan:</div>' +
              '<textarea id="swal-cancel-reason" class="swal2-textarea m-0 w-100" placeholder="Tuliskan alasan pembatalan secara jelas..." style="box-sizing:border-box; font-size:14px; min-height:80px;"></textarea>' +
              directHtml,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-paper-plane mr-1"></i> Ajukan Pembatalan',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        focusConfirm: false,
        preConfirm: function() {
            var el = document.getElementById('swal-cancel-reason');
            var reason = el ? el.value.trim() : '';
            if (!reason) {
                Swal.showValidationMessage('Alasan pembatalan wajib diisi!');
                return false;
            }
            var direct = document.getElementById('swal-direct-cancel') ? (document.getElementById('swal-direct-cancel').checked ? '1' : '0') : '0';
            return { alasan: reason, direct_cancel: direct };
        }
    }).then(function(result) {
        if (!result.isConfirmed || !result.value) return;
        submitCancelSoRequest(idSo, result.value.alasan, result.value.direct_cancel);
    });
}

function submitCancelSoRequest(idSo, alasan, directCancel) {
    $.ajax({
        url: BASE_URL + 'sales_order/request_cancel_so',
        type: 'POST',
        data: {
            id_so: idSo,
            alasan: alasan,
            direct_cancel: directCancel || '0'
        },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Menunggu Approval Atasan',
                        text: res.message || 'Permintaan pembatalan SO berhasil diajukan dan sedang menunggu persetujuan atasan.',
                        confirmButtonText: 'OK'
                    }).then(function() {
                        window.location.reload();
                    });
                } else {
                    alert(res.message);
                    window.location.reload();
                }
            } else {
                if (window.Swal) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Terjadi kesalahan.' });
                } else {
                    alert(res.message || 'Gagal');
                }
            }
        },
        error: function(xhr) {
            var msg = 'Terjadi kesalahan koneksi server.';
            try { var err = JSON.parse(xhr.responseText); if (err && err.message) msg = err.message; } catch(e){}
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: msg });
            } else {
                alert(msg);
            }
        }
    });
}

function handleApproveCancelSo(idRequest, idSo) {
    Swal.fire({
        title: 'Setujui Pembatalan SO?',
        text: 'Sales Order ini akan resmi DIBATALKAN dan alokasi stok akan dilepas.',
        icon: 'question',
        input: 'text',
        inputPlaceholder: 'Catatan approval (opsional)...',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check mr-1"></i> Ya, Setujui',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#28a745'
    }).then(function(result) {
        if (!result.isConfirmed) return;
        Swal.fire({ title: 'Menyetujui...', allowOutsideClick: false, didOpen: function(){ Swal.showLoading(); } });
        $.ajax({
            url: BASE_URL + 'sales_order/approve_cancel_so',
            type: 'POST',
            data: { id_request: idRequest, id_so: idSo, catatan: result.value || '' },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Disetujui', text: res.message }).then(function() {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menyetujui pembatalan.' });
            }
        });
    });
}

function handleRejectCancelSo(idRequest, idSo) {
    Swal.fire({
        title: 'Tolak Pembatalan SO?',
        text: 'Permintaan pembatalan akan ditolak dan Sales Order akan tetap berjalan.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Alasan penolakan wajib diisi...',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-times mr-1"></i> Tolak Permintaan',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc3545',
        inputValidator: function(val) {
            if (!val || !val.trim()) return 'Alasan penolakan wajib diisi!';
        }
    }).then(function(result) {
        if (!result.isConfirmed || !result.value) return;
        Swal.fire({ title: 'Menolak...', allowOutsideClick: false, didOpen: function(){ Swal.showLoading(); } });
        $.ajax({
            url: BASE_URL + 'sales_order/reject_cancel_so',
            type: 'POST',
            data: { id_request: idRequest, id_so: idSo, catatan: result.value },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Ditolak', text: res.message }).then(function() {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Terjadi kesalahan saat menolak pembatalan.' });
            }
        });
    });
}
</script>
<script>
function processReturnToSales(requestId, approve) {
    if (!confirm(approve ? 'Setujui pengembalian SO ini ke Sales?' : 'Tolak permintaan pengembalian SO ini?')) return;
    $.post('<?= base_url('sales_order/') ?>' + (approve ? 'approve_return_to_sales' : 'reject_return_to_sales'), {
        request_id: requestId
    }, function(res) {
        alert(res.message || 'Proses selesai.');
        if (res.status) window.location.reload();
    }, 'json').fail(function() { alert('Terjadi kesalahan koneksi.'); });
}
</script>
</body>
