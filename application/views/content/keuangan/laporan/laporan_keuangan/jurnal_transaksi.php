<?php
/**
 * Halaman Mutasi Jurnal pada menu Laporan Lainnya.
 */
$today = date('Y-m-d');
$monthStart = date('Y-m-01');
?>
<style>
    .mutasi-jurnal-page { font-family: 'Segoe UI', Arial, sans-serif; }
    .mutasi-jurnal-page .content-header { padding: 8px .5rem 0; }
    .mutasi-jurnal-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
        padding: 16px 20px;
        margin-bottom: 16px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, .05);
    }
    .mutasi-jurnal-toolbar .form-group { min-width: 170px; margin: 0; }
    .mutasi-jurnal-filter-dropdown { position: relative; min-width: 190px; }
    .mutasi-jurnal-filter-dropdown .dropdown-menu { min-width: 250px; padding: 10px 14px; }
    .mutasi-jurnal-filter-list { display: grid; grid-template-columns: 1fr; gap: 7px; max-height: 330px; overflow-y: auto; }
    .mutasi-jurnal-toolbar label {
        display: block;
        margin-bottom: 4px;
        color: #475569;
        font-size: 12px;
        font-weight: 700;
    }
    .mutasi-jurnal-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .mutasi-jurnal-actions .dt-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
    .mutasi-jurnal-container {
        padding: 18px 20px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, .06);
    }
    .mutasi-jurnal-meta {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-end;
        gap: 10px;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 2px solid #2d6b6b;
    }
    .mutasi-jurnal-title { margin: 0; color: #1e293b; font-size: 20px; font-weight: 800; }
    .mutasi-jurnal-sub { margin: 2px 0 0; color: #475569; font-size: 13px; }
    .mutasi-jurnal-period {
        padding: 6px 12px;
        color: #115e59;
        background: #f0fdfa;
        border: 1px solid #99f6e4;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 700;
    }
    .mutasi-jurnal-table-wrap { width: 100%; overflow-x: auto; }
    #tbl_jurnal { width: 100% !important; color: #0f172a; font-size: 12px; }
    #tbl_jurnal thead th { background: #e2eef6; white-space: nowrap; }
    #tbl_jurnal tbody tr:nth-child(even) { background: #f8fafc; }
    #tbl_jurnal tbody tr:hover { background: #eff6ff; }
    @media print {
        .main-header, .main-sidebar, .main-footer, .mutasi-jurnal-toolbar, .content-header { display: none !important; }
        .content-wrapper { margin-left: 0 !important; background: #fff !important; }
        .mutasi-jurnal-container { box-shadow: none; }
    }
</style>

<body class="hold-transition sidebar-mini sidebar-collapse mutasi-jurnal-page">
    <div class="wrapper">
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="Karisma" height="150" width="300">
        </div>

        <?php $this->load->view('partial/main/navbar'); ?>
        <?php $this->load->view('partial/main/sidebar'); ?>

        <div class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
                        <div class="d-flex align-items-center">
                            <a href="<?= base_url('laporan/lainnya') ?>" class="btn btn-sm btn-outline-secondary mr-2" title="Kembali ke Laporan Lainnya">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <h4 class="m-0 font-weight-bold text-dark">Mutasi Jurnal</h4>
                        </div>
                        <small class="text-muted">Laporan Lainnya / Mutasi Jurnal</small>
                    </div>
                </div>
            </div>

            <section class="content">
                <div class="container-fluid">
                    <div class="mutasi-jurnal-toolbar">
                        <div class="form-group">
                            <label for="start_date">Tanggal Mulai</label>
                            <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" value="<?= html_escape($monthStart) ?>">
                        </div>
                        <div class="form-group">
                            <label for="end_date">Tanggal Akhir</label>
                            <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" value="<?= html_escape($today) ?>">
                        </div>
                        <div class="form-group mutasi-jurnal-filter-dropdown">
                            <label>Jenis Mutasi</label>
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle w-100 text-left" id="btnFilterJenis" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Tampilkan Semua</button>
                                <div class="dropdown-menu" aria-labelledby="btnFilterJenis">
                                    <div class="mutasi-jurnal-filter-list">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="filter-all" checked>
                                    <label class="custom-control-label font-weight-bold" for="filter-all">Pilih Semua</label>
                                </div>
                                <?php
                                $jenisMutasi = [
                                    'kas_masuk' => 'Kas Masuk', 'kas_keluar' => 'Kas Keluar',
                                    'jurnal_umum' => 'Jurnal Umum', 'penjualan' => 'Penjualan',
                                    'pembelian' => 'Pembelian', 'retur_penjualan' => 'Retur Penjualan',
                                    'retur_pembelian' => 'Retur Pembelian',
                                    'pembayaran_customers' => 'Pembayaran Customers',
                                    'pembayaran_supplier' => 'Pembayaran Supplier',
                                ];
                                foreach ($jenisMutasi as $kodeJenis => $labelJenis):
                                ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input filter-jenis-mutasi" id="filter-<?= html_escape($kodeJenis) ?>" value="<?= html_escape($kodeJenis) ?>" checked>
                                    <label class="custom-control-label" for="filter-<?= html_escape($kodeJenis) ?>"><?= html_escape($labelJenis) ?></label>
                                </div>
                                <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mutasi-jurnal-actions">
                            <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnSearch">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                            <div id="mutasiJurnalExportButtons"></div>
                            <button type="button" class="btn btn-sm btn-secondary font-weight-bold" id="btnPrint">
                                <i class="fas fa-print mr-1"></i> Print
                            </button>
                        </div>
                    </div>

                    <div class="mutasi-jurnal-container">
                        <div class="mutasi-jurnal-meta">
                            <div>
                                <div class="text-muted small font-weight-bold">Laporan Lainnya</div>
                                <h1 class="mutasi-jurnal-title">Mutasi Jurnal</h1>
                                <p class="mutasi-jurnal-sub" id="lblPeriodeJurnal">Periode: <?= html_escape($monthStart) ?> s/d <?= html_escape($today) ?></p>
                            </div>
                            <div class="mutasi-jurnal-period">Mutasi transaksi jurnal</div>
                        </div>

                        <div class="mutasi-jurnal-table-wrap">
                            <table id="tbl_jurnal" class="table table-bordered table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nomor Jurnal</th>
                                        <th>Kode Akun</th>
                                        <th>Nama Akun</th>
                                        <th class="text-right">Debit</th>
                                        <th class="text-right">Kredit</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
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
    </div>

    <script>
        $(function() {
            var table = $('#tbl_jurnal').DataTable({
                processing: true,
                scrollX: true,
                autoWidth: false,
                pageLength: 25,
                lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'Semua']],
                dom: 'Blfrtip',
                buttons: [
                    {
                        extend: 'copyHtml5',
                        text: '<i class="fas fa-copy mr-1"></i> Copy',
                        className: 'btn btn-sm btn-outline-primary font-weight-bold',
                        title: 'Mutasi Jurnal',
                        exportOptions: { columns: ':visible' }
                    },
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fas fa-file-excel mr-1"></i> Export Excel',
                        className: 'btn btn-sm btn-success font-weight-bold',
                        title: 'Mutasi Jurnal',
                        filename: 'mutasi-jurnal',
                        exportOptions: { columns: ':visible', orthogonal: 'export' }
                    }
                ],
                ajax: {
                    url: '<?= base_url("laporan/keuangan/jurnal-transaksi-data") ?>',
                    type: 'POST',
                    data: function(data) {
                        data.start_date = $('#start_date').val();
                        data.end_date = $('#end_date').val();
                        data.categories = $('.filter-jenis-mutasi:checked').map(function() { return this.value; }).get();
                    },
                    dataSrc: function(json) {
                        return json && json.success ? json.data : [];
                    }
                },
                columns: [
                    {
                        data: 'tanggal',
                        render: function(data, type) {
                            if (!data || type === 'sort' || type === 'type') return data || '';
                            var parts = String(data).slice(0, 10).split('-');
                            if (parts.length !== 3) return data;
                            return parts[2] + '-' + parts[1] + '-' + parts[0];
                        }
                    },
                    { data: 'nomor_jurnal' },
                    { data: 'kd_akun' },
                    { data: 'nama_akun' },
                    {
                        data: 'debit',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'export') return Number(data) || 0;
                            return $.fn.dataTable.render.number('.', ',', 2).display(data);
                        }
                    },
                    {
                        data: 'kredit',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'export') return Number(data) || 0;
                            return $.fn.dataTable.render.number('.', ',', 2).display(data);
                        }
                    },
                    { data: 'keterangan' }
                ],
                order: [[0, 'asc'], [1, 'asc']],
                language: {
                    emptyTable: 'Tidak ada mutasi jurnal pada periode ini.',
                    processing: 'Memuat data...',
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ baris',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ baris',
                    infoEmpty: 'Tidak ada data',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                },
                initComplete: function() {
                    this.api().buttons().container().appendTo('#mutasiJurnalExportButtons');
                }
            });

            function reloadJurnal() {
                var startDate = $('#start_date').val();
                var endDate = $('#end_date').val();
                $('#lblPeriodeJurnal').text('Periode: ' + (startDate || 'Semua tanggal') + ' s/d ' + (endDate || 'Hari ini'));
                table.ajax.reload();
            }

            $('#btnSearch').on('click', reloadJurnal);
            $('.mutasi-jurnal-filter-dropdown .dropdown-menu').on('click', function(event) { event.stopPropagation(); });
            $('.filter-jenis-mutasi').on('change', function() {
                var total = $('.filter-jenis-mutasi').length;
                var checked = $('.filter-jenis-mutasi:checked').length;
                $('#filter-all').prop('checked', total === checked);
                updateFilterLabel();
            });
            $('#filter-all').on('change', function() {
                $('.filter-jenis-mutasi').prop('checked', this.checked);
                updateFilterLabel();
            });
            function updateFilterLabel() {
                var total = $('.filter-jenis-mutasi').length;
                var checked = $('.filter-jenis-mutasi:checked').length;
                $('#btnFilterJenis').text(checked === total ? 'Tampilkan Semua' : (checked ? checked + ' jenis dipilih' : 'Tidak ada jenis dipilih'));
            }
            $('#btnPrint').on('click', function() { window.print(); });
        });
    </script>
</body>
