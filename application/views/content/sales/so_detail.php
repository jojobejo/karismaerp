<!-- views/content/sales/so_detail.php -->
<?php
$jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
$hide_activity_log = in_array($jobdesk, ['SC', 'SALES COUNTER', 'MT SALES COUNTER'], true);
$back_url = base_url('sales_order');
$back_label = 'Kembali';
$format_date = function($date) {
    return !empty($date) ? date('d/m/Y', strtotime($date)) : '-';
};
$format_payment = function($value) {
    $value = strtolower(trim((string)$value));
    $labels = [
        'cash'     => 'Cash',
        'transfer' => 'Transfer',
        'tempo'    => 'Tempo',
        'bg'       => 'BG',
    ];
    return $labels[$value] ?? ($value !== '' ? strtoupper($value) : '-');
};
?>
<style>
    .faktur-detail-panel {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 10px;
    }
    .faktur-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 10px;
    }
    .faktur-summary-item {
        min-height: 58px;
        border: 1px solid #e5e7eb;
        border-left: 3px solid #17a2b8;
        border-radius: 4px;
        background: #f8fafc;
        padding: 7px 9px;
    }
    .faktur-summary-item.total {
        border-left-color: #28a745;
    }
    .faktur-summary-label {
        display: block;
        color: #6c757d;
        font-size: 11px;
        line-height: 1.15;
        margin-bottom: 3px;
    }
    .faktur-summary-value {
        display: block;
        color: #1f2937;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }
    .faktur-summary-note {
        display: block;
        color: #6c757d;
        font-size: 11px;
        line-height: 1.2;
        margin-top: 2px;
    }
    .faktur-detail-table-wrap {
        overflow-x: auto;
    }
    .faktur-detail-table {
        min-width: 760px;
        background: #fff;
    }
    .faktur-detail-table th,
    .faktur-detail-table td {
        vertical-align: middle;
    }
    @media (max-width: 991.98px) {
        .faktur-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 575.98px) {
        .faktur-summary-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
<body class="hold-transition sidebar-mini sidebar-collapse">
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
                        <i class="fas fa-file-invoice mr-2"></i>
                        Detail SO: <strong><?= htmlspecialchars($so['no_so']) ?></strong>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                        <li class="breadcrumb-item">
                            <a href="<?= $back_url ?>">Sales Order</a>
                        </li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($so['no_so']) ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            <!-- FLASH MESSAGE -->
            <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $cls): ?>
                <?php if ($msg = $this->session->flashdata($key)): ?>
                    <div class="alert alert-<?= $cls ?> alert-dismissible fade show">
                        <?= $msg ?>
                        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- TOMBOL AKSI -->
            <div class="sales-action-bar mb-3">
                <a href="<?= $back_url ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> <?= $back_label ?>
                </a>
                <?php if ($so['status'] === 'draft'): ?>
                    <a href="<?= base_url('sales_order/edit/' . $so['id_so']) ?>"
                       class="btn btn-warning btn-sm">
                        <i class="fas fa-pencil-alt"></i> Edit SO
                    </a>
                    <a href="<?= base_url('sales_order/rekam/' . $so['id_so']) ?>"
                       class="btn btn-primary btn-sm"
                       data-confirm-title="Rekam SO?"
                       data-confirm-text="Status akan berubah menjadi Open dan SO tidak dapat diedit lagi.">
                        <i class="fas fa-check"></i> Rekam SO
                    </a>
                <?php elseif (!empty($is_admin_user) && $so['status'] === 'open' && empty($fakturs)): ?>
                    <a href="<?= base_url('sales_order/edit/' . $so['id_so']) ?>"
                       class="btn btn-warning btn-sm">
                        <i class="fas fa-pencil-alt"></i> Edit SO
                    </a>
                <?php endif; ?>

                <?php if (!in_array($so['status'], ['completed', 'cancelled'], true) && empty($cancel_request_pending) && empty($fakturs)): ?>
                    <button type="button" class="btn btn-danger btn-sm" onclick="openModalCancelSo(<?= (int)$so['id_so'] ?>, '<?= htmlspecialchars($so['no_so'], ENT_QUOTES) ?>')">
                        <i class="fas fa-times-circle mr-1"></i> Batalkan SO
                    </button>
                <?php endif; ?>
            </div>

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
                            <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="handleApproveCancelSo(<?= (int)$cancel_request_pending['id'] ?>, <?= (int)$so['id_so'] ?>)">
                                <i class="fas fa-check mr-1"></i> Setujui Pembatalan
                            </button>
                            <button type="button" class="btn btn-sm btn-danger font-weight-bold" onclick="handleRejectCancelSo(<?= (int)$cancel_request_pending['id'] ?>, <?= (int)$so['id_so'] ?>)">
                                <i class="fas fa-times mr-1"></i> Tolak
                            </button>
                        </div>
                    <?php else: ?>
                        <span class="badge badge-warning px-3 py-2 text-dark font-weight-bold"><i class="fas fa-clock mr-1"></i> Menunggu Approval MNGSC</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            $badge_map = [
                'draft'              => 'secondary',
                'open'               => 'primary',
                'sedang_verifikasi'  => 'warning',
                'siap_faktur'        => 'info',
                'partial'            => 'warning',
                'completed'          => 'success',
                'cancelled'          => 'danger',
            ];
            $label_map = [
                'draft'              => 'Draft',
                'open'               => 'Open',
                'sedang_verifikasi'  => 'Verifikasi',
                'siap_faktur'        => 'Siap Faktur',
                'partial'            => 'Partial',
                'completed'          => 'Completed',
                'cancelled'          => 'Cancelled',
            ];
            $badge = $badge_map[$so['status']] ?? 'secondary';
            $label = $label_map[$so['status']] ?? $so['status'];
            $pct   = $total_order > 0 ? round(($total_faktur / $total_order) * 100, 1) : 0;
            ?>

            <!-- SUMMARY CARDS -->
            <div class="row">
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-boxes"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Order</span>
                            <span class="info-box-number"><?= number_format($total_order) ?></span>
                            <span class="info-box-text small">pcs</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-file-invoice"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Sudah Difakturkan</span>
                            <span class="info-box-number"><?= number_format($total_faktur) ?></span>
                            <span class="info-box-text small">pcs</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon <?= $total_outstanding > 0 ? 'bg-danger' : 'bg-secondary' ?> elevation-1">
                            <i class="fas fa-hourglass-half"></i>
                        </span>
                        <div class="info-box-content">
                            <span class="info-box-text">Outstanding</span>
                            <span class="info-box-number <?= $total_outstanding > 0 ? 'text-danger' : '' ?>">
                                <?= number_format($total_outstanding) ?>
                            </span>
                            <span class="info-box-text small">pcs</span>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="info-box shadow-sm">
                        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-weight-hanging"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Tonase</span>
                            <span class="info-box-number"><?= number_format($so['total_tonase'], 3) ?></span>
                            <span class="info-box-text small">ton</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PROGRESS BAR -->
            <?php if ($total_order > 0): ?>
            <div class="card card-outline card-<?= $pct >= 100 ? 'success' : 'warning' ?> mb-3">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="text-muted font-weight-bold">
                            <i class="fas fa-chart-line mr-1"></i> Progress Pemenuhan Order
                        </small>
                        <span class="badge badge-<?= $pct >= 100 ? 'success' : ($pct > 0 ? 'warning' : 'secondary') ?>">
                            <?= $pct ?>%
                        </span>
                    </div>
                    <div class="progress" style="height:18px; border-radius:4px;">
                        <div class="progress-bar bg-<?= $pct >= 100 ? 'success' : 'warning' ?> progress-bar-striped"
                             style="width:<?= $pct ?>%; font-size:11px; line-height:18px;">
                            <?= $pct > 10 ? $pct . '%' : '' ?>
                        </div>
                    </div>
                    <small class="text-muted">
                        <?= number_format($total_faktur) ?> dari <?= number_format($total_order) ?> pcs sudah difakturkan
                        &mdash; Status: <span class="badge badge-<?= $badge ?>"><?= $label ?></span>
                    </small>
                </div>
            </div>
            <?php endif; ?>

            <!-- INFORMASI & ITEM SO -->
            <div class="card card-outline card-primary mb-3">
                <div class="card-header py-2">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle mr-1"></i> Informasi & Item Sales Order
                        <span class="badge badge-info ml-1"><?= count($details) ?> item</span>
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="row no-gutters">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted pl-3" width="45%">No. SO</td>
                                    <td><strong><?= htmlspecialchars($so['no_so']) ?></strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted pl-3">Tanggal</td>
                                    <td><?= date('d/m/Y', strtotime($so['tanggal_transaksi'])) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted pl-3">Customer</td>
                                    <td><strong><?= htmlspecialchars($so['customer_name']) ?></strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted pl-3">Rute / Regional</td>
                                    <td>
                                        <?php
                                        $so_route = $so['kd_rute'] ?? '';
                                        $customer_route = $so['customer_kd_rute'] ?? '';
                                        $effective_route = $so_route !== '' ? $so_route : $customer_route;
                                        ?>
                                        <?= $effective_route !== '' ? htmlspecialchars($effective_route) : '<span class="text-muted">-</span>' ?>
                                        <?php if ($so_route !== '' && $customer_route !== '' && $so_route !== $customer_route): ?>
                                            <br><small class="text-muted">Master: <?= htmlspecialchars($customer_route) ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted pl-3">Gudang</td>
                                    <td><strong><?= !empty($so['nama_gudang']) ? htmlspecialchars($so['nama_gudang']) : htmlspecialchars($so['gudang_id']) ?></strong></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted pl-3" width="45%">Status</td>
                                    <td><span class="badge badge-<?= $badge ?> px-3 py-1"><?= $label ?></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted pl-3">Dibuat oleh</td>
                                    <td><?= htmlspecialchars($so['create_by']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted pl-3">Kubikasi</td>
                                    <td><?= number_format($so['total_kubikasi'], 4) ?> m³</td>
                                </tr>
                                <?php if (!empty($so['is_test_market'])): ?>
                                <tr>
                                    <td class="text-muted pl-3">Jenis SO</td>
                                    <td><span class="badge badge-info"><i class="fas fa-flask mr-1"></i>Barang Test Market (Faktur T)</span></td>
                                </tr>
                                <?php endif; ?>
                                <?php if (!empty($so['catatan'])): ?>
                                <tr>
                                    <td class="text-muted pl-3">Catatan</td>
                                    <td><?= nl2br(htmlspecialchars($so['catatan'])) ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                    <div class="border-top">
                        <table class="table table-sm table-bordered table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Barang</th>
                                    <th>Lot / Exp</th>
                                    <th class="text-right">Qty Order</th>
                                    <th class="text-right">Difakturkan</th>
                                    <th class="text-right">Outstanding</th>
                                    <th class="text-right">Harga</th>
                                    <th class="text-right">Total Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($details)): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-3">Tidak ada item</td></tr>
                                <?php else: ?>
                                    <?php foreach ($details as $i => $d):
                                        $outstanding_item = (float)$d['qty'] - (float)$d['qty_faktur'];
                                        $isi     = max(1, (int)($d['isi_per_box'] ?? 1));
                                        $ord_box = floor($d['qty'] / $isi);
                                        $ord_pcs = fmod($d['qty'], $isi);
                                        $fak_box = floor($d['qty_faktur'] / $isi);
                                        $fak_pcs = fmod($d['qty_faktur'], $isi);
                                        $out_box = floor($outstanding_item / $isi);
                                        $out_pcs = fmod($outstanding_item, $isi);
                                        $row_total_harga = (float)($d['total_harga'] ?? 0);
                                        if ($row_total_harga <= 0) {
                                            $row_subtotal = (float)($d['qty'] ?? 0) * (float)($d['hrg_satuan'] ?? 0);
                                            $row_total_harga = $row_subtotal * (1 - ((float)($d['disc'] ?? 0) / 100));
                                        }
                                    ?>
                                    <tr class="<?= $outstanding_item <= 0 ? 'table-success' : '' ?>">
                                        <td><?= $i + 1 ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($d['nama_barang']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($d['kd_barang']) ?></small>
                                        </td>
                                        <td>
                                            <small>
                                                <?php if (!empty($d['no_lot'])): ?>
                                                    Lot: <code><?= htmlspecialchars($d['no_lot']) ?></code><br>
                                                <?php endif; ?>
                                                Exp: <?= !empty($d['expired_date']) ? date('d/m/Y', strtotime($d['expired_date'])) : '-' ?>
                                            </small>
                                        </td>
                                        <td class="text-right">
                                            <?= $ord_box > 0 ? $ord_box . ' box' : '' ?>
                                            <?= $ord_pcs > 0 ? ($ord_box > 0 ? ' + ' : '') . (int)$ord_pcs . ' pcs' : '' ?>
                                            <?php if ($ord_box == 0 && $ord_pcs == 0): ?><?= (int)$d['qty'] ?> pcs<?php endif; ?>
                                        </td>
                                        <td class="text-right text-success">
                                            <?php if ($d['qty_faktur'] > 0): ?>
                                                <?= $fak_box > 0 ? $fak_box . ' box' : '' ?>
                                                <?= $fak_pcs > 0 ? ($fak_box > 0 ? ' + ' : '') . (int)$fak_pcs . ' pcs' : '' ?>
                                                <?php if ($fak_box == 0 && $fak_pcs == 0): ?><?= (int)$d['qty_faktur'] ?> pcs<?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right <?= $outstanding_item > 0 ? 'text-danger font-weight-bold' : 'text-muted' ?>">
                                            <?php if ($outstanding_item > 0): ?>
                                                <?= $out_box > 0 ? $out_box . ' box' : '' ?>
                                                <?= $out_pcs > 0 ? ($out_box > 0 ? ' + ' : '') . (int)$out_pcs . ' pcs' : '' ?>
                                                <?php if ($out_box == 0 && $out_pcs == 0): ?><?= (int)$outstanding_item ?> pcs<?php endif; ?>
                                            <?php else: ?>
                                                <i class="fas fa-check text-success"></i> Lunas
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?php
                                                $is_below_pl = !empty($d['is_below_pricelist']);
                                                $harga_pl = isset($d['harga_pricelist']) ? (float)$d['harga_pricelist'] : 0.0;
                                            ?>
                                            <span class="<?= $is_below_pl ? 'text-danger font-weight-bold' : '' ?>">
                                                Rp <?= number_format($d['hrg_satuan'], 0, ',', '.') ?>
                                            </span>
                                            <?php if ($is_below_pl): ?>
                                                <br><small class="text-danger font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i>Di bawah pricelist<?= $harga_pl > 0 ? ' (Rp ' . number_format($harga_pl, 0, ',', '.') . ')' : '' ?></small>
                                            <?php elseif ($harga_pl > 0): ?>
                                                <br><small class="text-muted">PL: Rp <?= number_format($harga_pl, 0, ',', '.') ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($d['harga_approval_by'])): ?>
                                                <?php
                                                    $harga_approval_labels = [
                                                        'direksi' => 'Direksi',
                                                        'koor sc' => 'Koor SC',
                                                        'kadep keu & sc' => 'Kadep Keu & SC',
                                                    ];
                                                    $harga_approval_label = $harga_approval_labels[strtolower((string)$d['harga_approval_by'])]
                                                        ?? $d['harga_approval_by'];
                                                ?>
                                                <br><small class="badge badge-warning">
                                                    Approval: <?= htmlspecialchars($harga_approval_label) ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right font-weight-bold">
                                            Rp <?= number_format($row_total_harga, 0, ',', '.') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- FAKTUR PENJUALAN -->
            <div class="card card-outline card-success mb-3">
                <div class="card-header py-2">
                    <h3 class="card-title">
                        <i class="fas fa-file-invoice-dollar mr-1"></i>
                        Faktur Penjualan
                        <span class="badge badge-success ml-1"><?= count($fakturs) ?></span>
                    </h3>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($fakturs)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-file-invoice fa-2x mb-2 d-block"></i>
                            Belum ada Faktur Penjualan.
                            <?php if ($so['status'] === 'draft'): ?>
                                <br><small>Rekam SO terlebih dahulu untuk dapat membuat Faktur.</small>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>No. Faktur</th>
                                    <th>Tanggal</th>
                                    <th class="text-right">Tonase</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fakturs as $n => $f):
                                    $collapse_id = 'detailFaktur' . (int)$f['id_faktur'];
                                    $items_faktur = $faktur_details[(int)$f['id_faktur']] ?? [];
                                    $tempo_hari = $f['jtempo'] ?? $f['tempo'] ?? null;
                                    $jatuh_tempo = $f['tanggal_jatuh_tempo'] ?? null;
                                    if (empty($jatuh_tempo) && $tempo_hari !== null && $tempo_hari !== '' && !empty($f['tanggal_faktur'])) {
                                        $jatuh_tempo = date('Y-m-d', strtotime($f['tanggal_faktur'] . ' +' . (int)$tempo_hari . ' days'));
                                    }
                                    $total_nilai_faktur = 0;
                                    $total_pajak = 0;
                                    $grand_total = 0;
                                    $tax_rates = [];
                                    foreach ($items_faktur as $item_summary) {
                                         $total_harga = (float)($item_summary['total_harga'] ?? 0);
                                         if ($total_harga <= 0) {
                                             $total_harga = (float)($item_summary['qty'] ?? 0) * (float)($item_summary['hrg_satuan'] ?? 0);
                                             $total_harga *= (1 - ((float)($item_summary['disc'] ?? 0) / 100));
                                         }
                                         $tax_rate = (float)($item_summary['pajak'] ?? 0);
                                         $nilai_faktur = $total_harga / (1 + $tax_rate / 100);
                                         $tax_value = $total_harga - $nilai_faktur;
 
                                         $total_nilai_faktur += $nilai_faktur;
                                         $total_pajak += $tax_value;
                                         $grand_total += $total_harga;
                                         if ($tax_rate > 0) {
                                             $tax_rates[(string)$tax_rate] = $tax_rate;
                                         }
                                    }
                                    $tax_label = !empty($tax_rates)
                                        ? implode(', ', array_map(function($rate) { return number_format($rate, 0) . '%'; }, $tax_rates))
                                        : '0%';
                                    $salesman_label = trim((string)($f['salesman'] ?? ''));
                                ?>
                                <tr>
                                    <td><?= $n + 1 ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($f['no_faktur']) ?></strong>
                                        <?php if (!empty($f['is_split_parent'])): ?>
                                            <br><span class="badge badge-warning" style="font-size: 75%; font-weight: normal;"><i class="fas fa-cut mr-1"></i>Split Induk</span>
                                        <?php endif; ?>
                                        <?php if (!empty($f['parent_id_faktur'])): ?>
                                            <br><span class="badge badge-info" style="font-size: 75%; font-weight: normal;"><i class="fas fa-link mr-1"></i>Turunan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($f['tanggal_faktur'])) ?></td>
                                    <td class="text-right"><?= number_format($f['total_tonase'], 3) ?> ton</td>
                                    <td class="text-center">
                                        <?php
                                        $fs_badge = [
                                            'confirmed'   => 'success',
                                            'draft'       => 'warning',
                                            'cancelled'   => 'danger',
                                            'proses_do'   => 'info',
                                            'selesai'     => 'success',
                                            'selesai_do'  => 'success',
                                        ];
                                        $fs_label = [
                                            'confirmed'   => 'Confirmed',
                                            'draft'       => 'Draft',
                                            'cancelled'   => 'Cancelled',
                                            'proses_do'   => 'Proses DO',
                                            'selesai'     => 'Selesai',
                                            'selesai_do'  => 'Selesai',
                                        ];
                                        ?>
                                        <span class="badge badge-<?= $fs_badge[$f['status']] ?? 'secondary' ?>">
                                            <?= $fs_label[$f['status']] ?? $f['status'] ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-xs btn-info btn-faktur-detail"
                                                data-target="#<?= $collapse_id ?>"
                                                aria-expanded="false"
                                                aria-controls="<?= $collapse_id ?>"
                                                title="Tampilkan barang faktur">
                                            <i class="fas fa-chevron-down"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr class="faktur-detail-row bg-light d-none" id="<?= $collapse_id ?>">
                                    <td colspan="6" class="p-2">
                                        <div class="faktur-detail-panel">
                                            <div class="faktur-summary-grid">
                                                <div class="faktur-summary-item">
                                                    <span class="faktur-summary-label">Pajak</span>
                                                    <span class="faktur-summary-value"><?= htmlspecialchars($tax_label) ?></span>
                                                    <span class="faktur-summary-note">Rp <?= number_format($total_pajak, 0, ',', '.') ?></span>
                                                </div>
                                                <div class="faktur-summary-item">
                                                    <span class="faktur-summary-label">Tempo</span>
                                                    <span class="faktur-summary-value"><?= ($tempo_hari !== null && $tempo_hari !== '') ? (int)$tempo_hari . ' Hari' : '-' ?></span>
                                                    <span class="faktur-summary-note">Jatuh tempo: <?= $format_date($jatuh_tempo) ?></span>
                                                </div>
                                                <div class="faktur-summary-item">
                                                    <span class="faktur-summary-label">Cara Pembayaran</span>
                                                    <span class="faktur-summary-value"><?= htmlspecialchars($format_payment($f['cara_pembayaran'] ?? '')) ?></span>
                                                    <span class="faktur-summary-note"><?= $salesman_label !== '' ? 'Sales: ' . htmlspecialchars($salesman_label) : '&nbsp;' ?></span>
                                                </div>
                                                <div class="faktur-summary-item total">
                                                    <span class="faktur-summary-label">Grand Total</span>
                                                    <span class="faktur-summary-value">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
                                                    <span class="faktur-summary-note">Sebelum pajak: Rp <?= number_format($total_nilai_faktur, 0, ',', '.') ?></span>
                                                </div>
                                            </div>
                                            <?php if (empty($items_faktur)): ?>
                                                <div class="text-center text-muted py-2">Detail barang faktur tidak tersedia.</div>
                                            <?php else: ?>
                                                <div class="faktur-detail-table-wrap">
                                                    <table class="table table-sm table-bordered table-hover mb-0 faktur-detail-table">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="width:40px">No</th>
                                                                <th>Barang</th>
                                                                <th style="width:150px">Lot / Exp</th>
                                                                <th class="text-right" style="width:110px">Qty</th>
                                                                <th class="text-right" style="width:130px">Harga</th>
                                                                <th class="text-right" style="width:140px">Total</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($items_faktur as $idx => $item): ?>
                                                                <tr>
                                                                    <td class="text-center"><?= $idx + 1 ?></td>
                                                                    <td>
                                                                        <strong><?= htmlspecialchars($item['nama_barang'] ?? '-') ?></strong>
                                                                        <br><small class="text-muted"><?= htmlspecialchars($item['kd_barang'] ?? '-') ?></small>
                                                                    </td>
                                                                    <td>
                                                                        <small>
                                                                            <?php if (!empty($item['no_lot'])): ?>
                                                                                Lot: <code><?= htmlspecialchars($item['no_lot']) ?></code><br>
                                                                            <?php endif; ?>
                                                                            Exp: <?= !empty($item['expired_date']) ? date('d/m/Y', strtotime($item['expired_date'])) : '-' ?>
                                                                        </small>
                                                                    </td>
                                                                    <td class="text-right"><?= number_format((float)($item['qty'] ?? 0), 2) ?></td>
                                                                    <?php
                                                                        $is_item_below_pl = !empty($item['is_below_pricelist']);
                                                                        $item_pl = isset($item['harga_pricelist']) ? (float)$item['harga_pricelist'] : 0.0;
                                                                    ?>
                                                                    <td class="text-right <?= $is_item_below_pl ? 'text-danger font-weight-bold' : '' ?>">
                                                                        Rp <?= number_format((float)($item['hrg_satuan'] ?? 0), 0, ',', '.') ?>
                                                                        <?php if ($is_item_below_pl): ?>
                                                                            <br><small class="text-danger font-weight-bold">Di bawah pricelist<?= $item_pl > 0 ? ' (Rp ' . number_format($item_pl, 0, ',', '.') . ')' : '' ?></small>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="text-right font-weight-bold">Rp <?= number_format((float)($item['total_harga'] ?? 0), 0, ',', '.') ?></td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$hide_activity_log): ?>
            <!-- ACTIVITY LOG -->
            <div class="card card-outline card-secondary">
                <div class="card-header py-2">
                    <h3 class="card-title"><i class="fas fa-history mr-1"></i> Activity Log</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-0" id="logContainer">
                    <div class="text-center py-3 text-muted">
                        <i class="fas fa-spinner fa-spin"></i> Memuat activity log...
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </section>
</div>

<footer class="main-footer">
    <strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong>
    All rights reserved.
    <div class="float-right d-none d-sm-inline-block"><b>Version</b> 1.0</div>
</footer>
<aside class="control-sidebar control-sidebar-dark"></aside>
</div><!-- /.wrapper -->

<script>
$(document).ready(function () {
    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }

    function salesToast(type, message) {
        if (window.Swal) {
            Swal.fire({ toast:true, position:'top-end', icon:type || 'info', title:message || '', timer:2600, showConfirmButton:false });
        } else {
            alert(message || '');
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
                confirmButtonColor: options.confirmColor || '#007bff'
            }).then(function(result){ return result.isConfirmed; });
        }
        return Promise.resolve(confirm((options.title ? options.title + '\n' : '') + (options.text || 'Lanjutkan proses ini?')));
    }

    function salesLoading(show, text) {}

    $(document).on('click', 'a[data-confirm-title]', function(e) {
        e.preventDefault();
        const href = this.href;
        const isDanger = $(this).hasClass('btn-danger');
        salesConfirm({
            title: $(this).data('confirm-title'),
            text: $(this).data('confirm-text'),
            icon: isDanger ? 'warning' : 'question',
            confirmText: isDanger ? 'Ya, batalkan' : 'Ya, rekam',
            confirmColor: isDanger ? '#dc2626' : '#2563eb'
        }).then(function(ok) {
            if (!ok) return;
            salesLoading(true, 'Memproses SO...');
            window.location.href = href;
        });
    });

    $(document).on('click', '.btn-faktur-detail', function() {
        const $btn = $(this);
        const $target = $($btn.data('target'));
        const isOpen = !$target.hasClass('d-none');

        $target.toggleClass('d-none', isOpen);
        $btn.attr('aria-expanded', isOpen ? 'false' : 'true');
        $btn.find('i')
            .toggleClass('fa-chevron-down', isOpen)
            .toggleClass('fa-chevron-up', !isOpen);
    });

    <?php if (!$hide_activity_log): ?>
    $.getJSON('<?= base_url('sales_order/activity_log_so/' . $so['id_so']) ?>', function(resp) {
        if (!resp.data || !resp.data.length) {
            $('#logContainer').html('<div class="text-center text-muted py-3">Belum ada aktivitas.</div>');
            return;
        }
        let html = '<table class="table table-sm table-bordered mb-0">'
            + '<thead class="thead-light"><tr>'
            + '<th>Waktu</th><th>Aksi</th><th>Keterangan</th><th>Oleh</th>'
            + '</tr></thead><tbody>';
        resp.data.forEach(function(log) {
            const oleh = log.dilakukan_oleh || log.created_by || log.create_by || '-';
            html += '<tr>'
                + '<td><small>' + escapeHtml(log.created_at) + '</small></td>'
                + '<td><span class="badge badge-secondary">' + escapeHtml(log.aksi) + '</span></td>'
                + '<td><small>' + escapeHtml(log.keterangan) + '</small></td>'
                + '<td><small>' + escapeHtml(oleh) + '</small></td>'
                + '</tr>';
        });
        html += '</tbody></table>';
        $('#logContainer').html(html);
    }).fail(function() {
        $('#logContainer').html('<div class="text-center text-muted py-2">Gagal memuat log.</div>');
    });
    <?php endif; ?>
});

var BASE_URL = '<?= base_url() ?>';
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
