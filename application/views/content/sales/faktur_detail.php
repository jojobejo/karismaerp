<!-- views/content/sales/faktur_detail.php -->
<?php
$jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
$from_page = strtolower((string)$this->input->get('from', true));
$is_admin_sc_context = in_array($jobdesk, ['ADMINSC', 'ADMSC', 'ADMIN SALES COUNTER', 'MT ADMIN SALES COUNTER', 'SALESCOUNTER'], true) || $from_page === 'admin_sc';
$faktur_list_url = $is_admin_sc_context ? base_url('sales_order/admin_sc/faktur') : base_url('sales_order');
$faktur_list_label = $is_admin_sc_context ? 'Faktur Selesai' : 'Sales Order';
$so_detail_url = base_url('sales_order/detail/' . $so['id_so']);
$back_url = $is_admin_sc_context ? $faktur_list_url : $so_detail_url;
$back_label = $is_admin_sc_context ? 'Kembali ke Faktur Selesai' : 'Kembali ke SO';
?>
<style>
    .invoice-print-header {
        display: none;
    }

    .invoice-print-title {
        font-size: 22px;
        font-weight: 700;
        letter-spacing: 0;
        margin-bottom: 2px;
    }

    .invoice-print-meta {
        text-align: right;
        font-size: 12px;
    }
    .print-info-grid {
        display: block;
    }

    @media print {
        @page {
            size: A4;
            margin: 12mm;
        }

        body {
            background: #fff !important;
            color: #000 !important;
            font-size: 11px;
        }

        .main-header,
        .main-sidebar,
        .main-footer,
        .control-sidebar,
        .preloader,
        .content-header,
        .no-print {
            display: none !important;
        }

        .content-wrapper {
            margin-left: 0 !important;
            min-height: 0 !important;
            background: #fff !important;
        }

        .content,
        .container-fluid {
            padding: 0 !important;
            margin: 0 !important;
        }

        .invoice-print-header {
            display: flex !important;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .card {
            border: 1px solid #000 !important;
            box-shadow: none !important;
            margin-bottom: 10px !important;
        }

        .card-header {
            background: #f2f2f2 !important;
            color: #000 !important;
            border: 0 !important;
            border-bottom: 1px solid #000 !important;
            padding: 5px 8px !important;
        }

        .card-title {
            font-size: 12px !important;
            font-weight: 700 !important;
        }

        .card-body {
            border: 0 !important;
        }

        .table {
            width: 100% !important;
            font-size: 10.5px !important;
            color: #000 !important;
            margin-bottom: 0 !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            border: 1px solid #000 !important;
        }

        .table th,
        .table td {
            padding: 4px 5px !important;
            border: 0 !important;
            border-right: 1px solid #000 !important;
            border-bottom: 1px solid #000 !important;
            vertical-align: top !important;
        }

        .table th:last-child,
        .table td:last-child {
            border-right: 0 !important;
        }

        .table tbody tr:last-child td,
        .table tfoot tr:last-child th,
        .table tfoot tr:last-child td {
            border-bottom: 0 !important;
        }

        .table-borderless {
            border: 0 !important;
        }

        .table-borderless th,
        .table-borderless td {
            border: 0 !important;
        }

        .print-info-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr;
            column-gap: 14px;
            align-items: start;
        }

        .print-info-grid table {
            border: 0 !important;
        }

        .print-info-grid td {
            border: 0 !important;
            padding: 3px 0 !important;
        }

        .print-info-grid td:first-child {
            width: 42%;
        }

        .faktur-info-card .table-borderless tbody {
            display: grid !important;
            grid-template-columns: 1fr 1fr;
            column-gap: 14px;
            padding: 6px 8px !important;
        }

        .faktur-info-card .table-borderless tr {
            display: grid !important;
            grid-template-columns: 42% 58%;
            break-inside: avoid;
        }

        .faktur-info-card .table-borderless td {
            display: block !important;
            padding: 3px 0 !important;
        }

        .thead-dark th,
        .thead-light th {
            background: #e9ecef !important;
            color: #000 !important;
        }

        a {
            color: #000 !important;
            text-decoration: none !important;
        }

        .badge {
            border: 1px solid #000 !important;
            background: #fff !important;
            color: #000 !important;
        }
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
                        <i class="fas fa-file-invoice-dollar mr-2"></i>
                        Faktur: <strong><?= htmlspecialchars($faktur['no_faktur']) ?></strong>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                        <?php if ($is_admin_sc_context): ?>
                            <li class="breadcrumb-item"><a href="<?= base_url('sales_order/admin_sc') ?>">Admin SC</a></li>
                        <?php endif; ?>
                        <li class="breadcrumb-item"><a href="<?= $faktur_list_url ?>"><?= $faktur_list_label ?></a></li>
                        <?php if (!$is_admin_sc_context): ?>
                            <li class="breadcrumb-item">
                                <a href="<?= $so_detail_url ?>">
                                    <?= htmlspecialchars($so['no_so']) ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($faktur['no_faktur']) ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <?php $customer_kd_rute = $faktur['customer_kd_rute'] ?? $so['customer_kd_rute'] ?? ''; ?>

            <div class="invoice-print-header">
                <div>
                    <div class="invoice-print-title">FAKTUR PENJUALAN</div>
                    <div><strong>PT. Karisma Indoargo Universal</strong></div>
                    <div>No. Faktur: <?= htmlspecialchars($faktur['no_faktur']) ?></div>
                    <div>No. SO: <?= htmlspecialchars($so['no_so']) ?></div>
                </div>
                <div class="invoice-print-meta">
                    <div>Tanggal Faktur: <?= date('d/m/Y', strtotime($faktur['tanggal_faktur'])) ?></div>
                    <?php if (!empty($faktur['tanggal_jatuh_tempo'])): ?>
                        <div>Jatuh Tempo: <?= date('d/m/Y', strtotime($faktur['tanggal_jatuh_tempo'])) ?></div>
                    <?php endif; ?>
                    <div>Customer: <strong><?= htmlspecialchars($faktur['customer_name']) ?></strong></div>
                    <div>Rute / Regional: <strong><?= !empty($customer_kd_rute) ? htmlspecialchars($customer_kd_rute) : '-' ?></strong></div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="mb-3 no-print">
                <a href="<?= $back_url ?>"
                   class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> <?= $back_label ?>
                </a>
                <a href="<?= base_url('sales_order/detail_faktur/' . $faktur['id_faktur'] . '?print=1') ?>" target="_blank" class="btn btn-info btn-sm">
                    <i class="fas fa-print"></i> Cetak Faktur
                </a>
                <?php if (!empty($so['is_faktur_z']) && empty($faktur['is_split_parent'])): ?>
                    <button type="button" class="btn btn-warning btn-sm font-weight-bold ml-1" data-toggle="modal" data-target="#modalUbahCustomerDetail" title="Ubah Kios / Pindahkan Faktur Z ini ke Customer/Kios lain (koreksi salah import)">
                        <i class="fas fa-exchange-alt mr-1"></i> Ubah Kios / Customer
                    </button>
                <?php endif; ?>
                <?php if (!empty($faktur['is_split_parent'])): ?>
                    <a href="<?= base_url('sales_order/cetak_semua_faktur_pecah?parent_id_faktur=' . $faktur['id_faktur']) ?>" target="_blank" class="btn btn-primary btn-sm ml-1" title="Cetak Seluruh Faktur Pecahan Kode H ke Printer Dot-Matrix LX-310">
                        <i class="fas fa-print mr-1"></i> Cetak Semua Faktur H (LX-310)
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($faktur['is_split_parent'])): ?>
                <div class="alert alert-warning mb-3 no-print shadow-sm">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h5><i class="icon fas fa-exclamation-triangle"></i> Faktur Z Telah Dipecah!</h5>
                            Faktur Z induk ini telah dipecah ke faktur pecahan (Kode H) pada tabel terpisah:
                        </div>
                        <a href="<?= base_url('sales_order/cetak_semua_faktur_pecah?parent_id_faktur=' . $faktur['id_faktur']) ?>" target="_blank" class="btn btn-primary btn-sm font-weight-bold shadow-sm my-1">
                            <i class="fas fa-print mr-1"></i> Cetak Semua Faktur H (LX-310)
                        </a>
                    </div>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($child_fakturs as $cf): ?>
                            <?php 
                            $cf_url = !empty($cf['id_pecah']) ? base_url('sales_order/detail_faktur_pecah/' . $cf['id_pecah']) : base_url('sales_order/detail_faktur/' . ($cf['id_faktur'] ?? ''));
                            ?>
                            <li>
                                <a href="<?= $cf_url ?>" class="font-weight-bold text-dark" style="text-decoration: underline;">
                                    <i class="fas fa-tag mr-1 text-warning"></i><?= htmlspecialchars($cf['no_faktur']) ?>
                                </a> 
                                &bull; Customer Penerima: <strong><?= htmlspecialchars($cf['customer_name']) ?></strong>
                                <?php if (!empty($cf['id_pecah'])): ?>
                                    <a href="<?= base_url('sales_order/cetak_faktur_pecah/' . $cf['id_pecah']) ?>" target="_blank" class="badge badge-info ml-2 px-2 py-1" title="Cetak Format LX-310">
                                        <i class="fas fa-print mr-1"></i> Cetak (LX-310)
                                    </a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($faktur['parent_id_faktur']) && !empty($parent_faktur)): ?>
                <div class="alert alert-info mb-3 no-print">
                    <h5><i class="icon fas fa-info"></i> Faktur Turunan</h5>
                    Faktur ini merupakan faktur turunan yang dipecah dari Faktur Z Induk:
                    <a href="<?= base_url('sales_order/detail_faktur/' . $parent_faktur['id_faktur']) ?>" class="font-weight-bold text-white" style="text-decoration: underline;">
                        <?= htmlspecialchars($parent_faktur['no_faktur']) ?>
                    </a> (Customer Induk: <?= htmlspecialchars($parent_faktur['customer_name']) ?>).
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Info Faktur -->
                <div class="col-md-5">
                    <div class="card card-outline card-success faktur-info-card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-info-circle mr-1"></i> Informasi Faktur</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted" width="40%">No. Faktur</td>
                                    <td><strong><?= htmlspecialchars($faktur['no_faktur']) ?></strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Dari SO</td>
                                    <td>
                                        <?php if ($is_admin_sc_context): ?>
                                            <?= htmlspecialchars($so['no_so']) ?>
                                        <?php else: ?>
                                            <a href="<?= $so_detail_url ?>">
                                                <?= htmlspecialchars($so['no_so']) ?>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tanggal Faktur</td>
                                    <td><?= date('d/m/Y', strtotime($faktur['tanggal_faktur'])) ?></td>
                                </tr>
                                <?php if (!empty($faktur['tanggal_jatuh_tempo'])): ?>
                                <tr>
                                    <td class="text-muted">Tgl Jatuh Tempo</td>
                                    <td><?= date('d/m/Y', strtotime($faktur['tanggal_jatuh_tempo'])) ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td class="text-muted">Customer</td>
                                    <td>
                                        <strong><?= htmlspecialchars($faktur['customer_name']) ?></strong>
                                        <span class="badge badge-light border ml-1">[<?= htmlspecialchars($faktur['kd_customer']) ?>]</span>
                                        <?php if (!empty($so['is_faktur_z']) && empty($faktur['is_split_parent'])): ?>
                                            <a href="javascript:void(0)" class="btn btn-outline-info btn-xs ml-1 no-print font-weight-bold" data-toggle="modal" data-target="#modalUbahCustomerDetail" title="Ubah Kios / Pindahkan Faktur Z ini">
                                                <i class="fas fa-edit mr-1"></i> Ubah Kios
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Rute / Regional</td>
                                    <td><strong><?= !empty($customer_kd_rute) ? htmlspecialchars($customer_kd_rute) : '<span class="text-muted">-</span>' ?></strong></td>
                                </tr>
                                <?php if (!empty($faktur['salesman'])): ?>
                                <tr>
                                    <td class="text-muted">Salesman</td>
                                    <td><?= htmlspecialchars($faktur['salesman']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if (!empty($faktur['cara_pembayaran'])): ?>
                                <tr>
                                    <td class="text-muted">Cara Pembayaran</td>
                                    <td><span class="badge badge-info"><?= htmlspecialchars(ucfirst($faktur['cara_pembayaran'])) ?></span></td>
                                </tr>
                                <?php endif; ?>
                                <?php $tempo_hari = $faktur['jtempo'] ?? $faktur['tempo'] ?? null; ?>
                                <?php if ($tempo_hari !== null && $tempo_hari !== ''): ?>
                                <tr>
                                    <td class="text-muted">Tempo</td>
                                    <td><?= (int)$tempo_hari ?> Hari</td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td class="text-muted">Gudang</td>
                                    <td><?= htmlspecialchars($faktur['gudang_id']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Status</td>
                                    <td>
                                        <?php
                                        $fs_badge = [
                                            'confirmed'   => 'success',
                                            'draft'       => 'secondary',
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
                                        <span class="badge badge-<?= $fs_badge[$faktur['status']] ?? 'secondary' ?>">
                                            <?= $fs_label[$faktur['status']] ?? $faktur['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Total Tonase</td>
                                    <td><?= number_format($faktur['total_tonase'], 3) ?> ton</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Total Kubikasi</td>
                                    <td><?= number_format($faktur['total_kubikasi'], 4) ?> m³</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Dibuat oleh</td>
                                    <td><?= htmlspecialchars($faktur['create_by']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tanggal Buat</td>
                                    <td><?= date('d/m/Y H:i', strtotime($faktur['create_at'])) ?></td>
                                </tr>
                                <?php if (!empty($faktur['catatan'])): ?>
                                <tr>
                                    <td class="text-muted">Catatan</td>
                                    <td><?= nl2br(htmlspecialchars($faktur['catatan'])) ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Item Faktur -->
                <div class="col-md-7">
                    <div class="card card-outline card-info">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-list-ul mr-1"></i> Item Faktur</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Barang</th>
                                        <th>Lot / Exp</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Harga</th>
                                        <th class="text-right">Disc</th>
                                        <th class="text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php                                     $total_nilai_faktur = 0;
                                     $total_tax = 0;
                                     $grand_total = 0;
                                     $tax_rates = [];
                                     foreach ($details as $i => $d):
                                         $isi     = max(1, (int)($d['isi_per_box'] ?? 1));
                                         $qty_box = floor($d['qty'] / $isi);
                                         $qty_pcs = fmod($d['qty'], $isi);
                                         
                                         $total_harga = (float)($d['total_harga'] ?? 0);
                                         if ($total_harga <= 0) {
                                             $total_harga = (float)$d['qty'] * (float)$d['hrg_satuan'];
                                             $total_harga = $total_harga * (1 - ((float)($d['disc'] ?? 0) / 100));
                                         }
                                         
                                         $tax_rate = (float)($d['pajak'] ?? 0);
                                         $nilai_faktur = $total_harga / (1 + $tax_rate / 100);
                                         $tax_value = $total_harga - $nilai_faktur;
                                         
                                         $total_nilai_faktur += $nilai_faktur;
                                         $total_tax += $tax_value;
                                         $grand_total += $total_harga;
                                        if ($tax_rate > 0) {
                                            $tax_rates[(string)$tax_rate] = $tax_rate;
                                        }
                                    ?>
                                    <tr>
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
                                            <?= $qty_box > 0 ? number_format($qty_box, 0, ',', '.') . ' box' : '' ?>
                                            <?= $qty_pcs > 0 ? ($qty_box > 0 ? ' + ' : '') . number_format($qty_pcs, 0, ',', '.') . ' pcs' : '' ?>
                                        </td>
                                        <?php
                                            $is_below_pl = !empty($d['is_below_pricelist']);
                                            $harga_pl = isset($d['harga_pricelist']) ? (float)$d['harga_pricelist'] : 0.0;
                                        ?>
                                        <td class="text-right <?= $is_below_pl ? 'text-danger font-weight-bold' : '' ?>">
                                            Rp <?= number_format($d['hrg_satuan'], 0, ',', '.') ?>
                                            <?php if ($is_below_pl): ?>
                                                <br><small class="text-danger font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i>Di bawah pricelist<?= $harga_pl > 0 ? ' (Rp ' . number_format($harga_pl, 0, ',', '.') . ')' : '' ?></small>
                                            <?php elseif ($harga_pl > 0): ?>
                                                <br><small class="text-muted">PL: Rp <?= number_format($harga_pl, 0, ',', '.') ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?= $d['disc'] > 0 ? $d['disc'] . '%' : '-' ?>
                                        </td>
                                        <td class="text-right">
                                            <strong>Rp <?= number_format($d['total_harga'], 0, ',', '.') ?></strong>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="thead-light">
                                    <tr>
                                        <th colspan="6" class="text-right">Total Nilai Faktur:</th>
                                        <th class="text-right">
                                            <strong>Rp <?= number_format($total_nilai_faktur, 0, ',', '.') ?></strong>
                                        </th>
                                    </tr>
                                    <tr>
                                        <th colspan="6" class="text-right">
                                            Tax<?= !empty($tax_rates) ? ': ' . implode(', ', array_map(function($rate) { return number_format($rate, 0) . '(%)'; }, $tax_rates)) : ': 0(%)' ?>
                                        </th>
                                        <th class="text-right">
                                            <strong>Rp <?= number_format($total_tax, 0, ',', '.') ?></strong>
                                        </th>
                                    </tr>
                                    <tr>
                                        <th colspan="6" class="text-right">Grand Total Harga:</th>
                                        <th class="text-right">
                                            <strong>Rp <?= number_format($grand_total, 0, ',', '.') ?></strong>
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<?php if (!empty($so['is_faktur_z']) && empty($faktur['is_split_parent'])): ?>
<!-- MODAL UBAH KIOS / CUSTOMER FAKTUR Z -->
<div class="modal fade no-print" id="modalUbahCustomerDetail" tabindex="-1" role="dialog" aria-labelledby="modalUbahCustDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title font-weight-bold" id="modalUbahCustDetailLabel">
                    <i class="fas fa-exchange-alt mr-1"></i> Pindahkan Kios / Customer Faktur Z
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= base_url('sales_order/ubah_customer_faktur_z') ?>" method="post">
                <input type="hidden" name="id_faktur[]" value="<?= (int)$faktur['id_faktur'] ?>">
                <div class="modal-body p-3">
                    <div class="alert alert-light border small text-dark mb-3">
                        <i class="fas fa-info-circle text-info mr-1"></i>
                        Gunakan fitur ini jika terjadi <strong>salah input kode customer saat import template Faktur Z</strong>. Faktur akan dialihkan ke kios baru tanpa perlu di-import ulang.
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold small text-muted text-uppercase mb-1">Nomor Faktur Z:</label>
                        <div>
                            <span class="badge badge-primary px-2 py-1 font-weight-bold" style="font-size: 13px;">
                                <i class="fas fa-file-invoice mr-1"></i> <?= htmlspecialchars($faktur['no_faktur']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold small text-muted text-uppercase mb-1">Kios / Customer Saat Ini:</label>
                        <input type="text" class="form-control form-control-sm bg-light font-weight-bold text-dark" readonly value="<?= htmlspecialchars($faktur['customer_name'] . ' (' . $faktur['kd_customer'] . ')') ?>">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark mb-1">
                            <i class="fas fa-store text-info mr-1"></i> Pilih Kios / Customer Tujuan (Baru): <span class="text-danger">*</span>
                        </label>
                        <select name="kd_customer_baru" class="form-control select2" style="width: 100%;" required>
                            <option value="">-- Cari & Pilih Kios / Customer Tujuan --</option>
                            <?php if (!empty($all_customers)): ?>
                                <?php foreach ($all_customers as $ac): ?>
                                    <?php 
                                    $display_label = (!empty($ac['nama_kios']) && $ac['nama_kios'] !== $ac['nama_customer'])
                                        ? $ac['nama_kios'] . ' (' . $ac['nama_customer'] . ')'
                                        : (!empty($ac['nama_kios']) ? $ac['nama_kios'] : $ac['nama_customer']);
                                    $kontak_info = isset($ac['total_kontak_acak']) ? ' (' . (int)$ac['total_kontak_acak'] . ' Kontak Acak)' : '';
                                    $is_curr = ($ac['kd_customer'] === $faktur['kd_customer']);
                                    ?>
                                    <option value="<?= htmlspecialchars($ac['kd_customer']) ?>" <?= $is_curr ? 'disabled' : '' ?>>
                                        [<?= htmlspecialchars($ac['kd_customer']) ?>] <?= htmlspecialchars($display_label) ?><?= $kontak_info ?> <?= $is_curr ? '(Kios Saat Ini)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="form-text text-muted mt-1">
                            Hanya menampilkan Kios / Customer Induk yang terdaftar di Master Customer Acak (Faktur Z).
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-info btn-sm font-weight-bold shadow-sm">
                        <i class="fas fa-check mr-1"></i> Simpan & Pindahkan Faktur
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($this->input->get('print', true) === '1'): ?>
<script>
$(window).on('load', function() {
    window.print();
});
</script>
<?php endif; ?>
<footer class="main-footer">
        <strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block"><b>Version</b> 1.0</div>
    </footer>
    <aside class="control-sidebar control-sidebar-dark"></aside>
</div>
