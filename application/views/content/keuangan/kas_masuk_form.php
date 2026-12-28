<!-- application/views/content/keuangan/kas_masuk_form.php -->
<style>
    :root {
        --zahir-blue: #127fad;
        --zahir-dark-blue: #0f6c94;
        --zahir-light-bg: #f5f8fa;
        --zahir-card-border: #cbd5e1;
        --zahir-text: #1e293b;
    }

    body.hold-transition {
        background-color: var(--zahir-light-bg);
    }

    .form-container {
        font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: var(--zahir-text);
        padding: 20px;
    }

    .zahir-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .card-header-zahir {
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 15px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .card-header-zahir h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: var(--zahir-blue);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-group-zahir {
        margin-bottom: 12px;
    }

    .form-group-zahir label {
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 4px;
        color: #475569;
    }

    .form-control-zahir {
        font-size: 13px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        padding: 6px 10px;
        height: 34px;
        transition: border-color 0.15s ease-in-out;
    }

    .form-control-zahir:focus {
        border-color: var(--zahir-blue);
        box-shadow: 0 0 0 2px rgba(18, 127, 173, 0.15);
        outline: none;
    }

    /* Table grid */
    .table-grid {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    .table-grid th {
        background-color: var(--zahir-blue);
        color: #fff;
        font-weight: 500;
        font-size: 13px;
        padding: 8px 12px;
        text-align: left;
    }

    .table-grid td {
        border: 1px solid #e2e8f0;
        padding: 4px 8px;
        background: #fff;
    }

    .table-grid input {
        width: 100%;
        border: 1px solid transparent;
        background: transparent;
        padding: 4px 6px;
        font-size: 13px;
    }

    .table-grid input:focus {
        border-color: var(--zahir-blue);
        background: #fff;
        outline: none;
        border-radius: 2px;
    }

    .table-grid tr:hover td {
        background: #f8fafc;
    }

    .footer-actions {
        background-color: #f8fafc;
        border-top: 1px solid #e2e8f0;
        padding: 15px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .btn-zahir {
        font-weight: 600;
        font-size: 13px;
        padding: 6px 20px;
        border-radius: 4px;
        transition: all 0.2s;
    }

    .btn-zahir-primary {
        background-color: var(--zahir-blue);
        border: 1px solid var(--zahir-dark-blue);
        color: #fff;
    }

    .btn-zahir-primary:hover {
        background-color: var(--zahir-dark-blue);
        color: #fff;
    }

    .btn-zahir-secondary {
        background-color: #fff;
        border: 1px solid #cbd5e1;
        color: #475569;
    }

    .btn-zahir-secondary:hover {
        background-color: #f8fafc;
        color: #1e293b;
    }

    .btn-zahir-danger {
        background-color: #ef4444;
        border: 1px solid #dc2626;
        color: #fff;
    }

    .btn-zahir-danger:hover {
        background-color: #dc2626;
        color: #fff;
    }

    .input-lookup-wrap {
        display: flex;
        align-items: center;
    }

    .input-lookup-wrap input {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }

    .btn-lookup-trigger {
        border: 1px solid #cbd5e1;
        border-left: none;
        background-color: #f1f5f9;
        height: 34px;
        padding: 0 12px;
        border-top-right-radius: 4px;
        border-bottom-right-radius: 4px;
        color: #475569;
        cursor: pointer;
    }

    .btn-lookup-trigger:hover {
        background-color: #e2e8f0;
    }

    .account-table-select {
        max-height: 350px;
        overflow-y: auto;
    }
</style>

<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <div class="content-wrapper">
        <div class="form-container">
            <form id="form-kas-masuk">
                <input type="hidden" name="id_kas_masuk" id="id_kas_masuk" value="<?= $header ? $header['id_kas_masuk'] : '' ?>">
                
                <div class="zahir-card">
                    <div class="card-header-zahir">
                        <h3><i class="fas fa-money-bill-wave"></i> Kas Masuk</h3>
                        <div class="d-flex" style="gap: 15px;">
                            <div class="custom-control custom-checkbox mt-1">
                                <input class="custom-control-input" type="checkbox" name="is_inclusive_tax" id="inclusive-tax" tabindex="-1" value="1" <?= ($header && $header['is_inclusive_tax']) ? 'checked' : '' ?>>
                                <label class="custom-control-label" for="inclusive-tax" style="font-size: 13px;"><u>I</u>nclusive Tax</label>
                            </div>
                            <div class="custom-control custom-checkbox mt-1">
                                <input class="custom-control-input" type="checkbox" name="is_giro" id="giro" tabindex="-1" value="1" <?= ($header && $header['is_giro']) ? 'checked' : '' ?>>
                                <label class="custom-control-label" for="giro" style="font-size: 13px;"><u>G</u>iro</label>
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <!-- Left Column -->
                            <div class="col-md-6">
                                <div class="form-group row form-group-zahir">
                                    <label class="col-sm-3 col-form-label">Akun Kas : <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="hidden" name="id_akun_kas" id="id_akun_kas" value="<?= $header ? (int)$header['id_akun_kas'] : '' ?>">
                                        <input type="text" class="form-control form-control-zahir" id="akun_kas_search" list="akun_kas_options" autocomplete="off" placeholder="Ketik kode atau nama akun kas/bank..." value="<?= $header ? htmlspecialchars(($header['kode_akun_kas'] ?? '') . ' - ' . ($header['nama_akun_kas'] ?? '')) : '' ?>" autofocus required>
                                        <datalist id="akun_kas_options">
                                            <?php foreach ($cash_accounts as $acc): ?>
                                                <option data-id="<?= (int)$acc['id_akun'] ?>" value="<?= htmlspecialchars($acc['kode_akun'] . ' - ' . $acc['nama_akun'], ENT_QUOTES, 'UTF-8') ?>"></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div class="form-group row form-group-zahir">
                                    <label class="col-sm-3 col-form-label">Disetor Oleh : <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control form-control-zahir" name="diterima_dari" id="diterima_dari" list="diterima_dari_user_options" autocomplete="off" value="<?= $header ? html_escape($header['diterima_dari']) : '' ?>" placeholder="Ketik nama lengkap penyetor..." required>
                                        <datalist id="diterima_dari_user_options">
                                            <?php foreach (($recipient_users ?? []) as $user): ?>
                                                <option value="<?= html_escape($user['nama_lngkp']) ?>" label="<?= html_escape($user['username']) ?>"></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                </div>

                                <div class="form-group row form-group-zahir">
                                    <label class="col-sm-3 col-form-label">Sebesar :</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control form-control-zahir" id="total_amount_display" value="Rp 0,00" readonly tabindex="-1" style="font-weight: bold; font-size: 15px; color: var(--zahir-blue); background-color: #f8fafc;">
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column -->
                            <div class="col-md-6">
                                <div class="form-group row form-group-zahir">
                                    <label class="col-sm-3 col-form-label">No. Referensi: <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control form-control-zahir w-100" name="no_referensi" id="no_referensi" value="<?= htmlspecialchars($next_ref) ?>" required>
                                    </div>
                                </div>

                                <div class="form-group row form-group-zahir">
                                    <label class="col-sm-3 col-form-label">Tanggal : <span class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <?php $tanggalIso = $header ? $header['tanggal'] : date('Y-m-d'); ?>
                                        <input type="hidden" name="tanggal" id="tanggal" value="<?= html_escape($tanggalIso) ?>">
                                        <div class="d-flex align-items-center" style="gap:6px;">
                                            <input type="text" class="form-control form-control-zahir text-center" id="tanggal_hari" value="<?= html_escape(date('d', strtotime($tanggalIso))) ?>" inputmode="numeric" maxlength="2" autocomplete="off" aria-label="Hari" title="Hari" style="max-width:62px;" required>
                                            <span>/</span>
                                            <input type="text" class="form-control form-control-zahir text-center" id="tanggal_bulan" value="<?= html_escape(date('m', strtotime($tanggalIso))) ?>" inputmode="numeric" maxlength="2" autocomplete="off" aria-label="Bulan" title="Bulan" style="max-width:62px;" required>
                                            <span>/</span>
                                            <input type="text" class="form-control form-control-zahir text-center" id="tanggal_tahun" value="<?= html_escape(date('Y', strtotime($tanggalIso))) ?>" inputmode="numeric" maxlength="4" autocomplete="off" aria-label="Tahun" title="Tahun" style="max-width:86px;" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row form-group-zahir">
                                    <label class="col-sm-3 col-form-label">Memo :</label>
                                    <div class="col-sm-9">
                                        <input type="text" class="form-control form-control-zahir w-100" name="memo" id="memo" value="<?= $header ? htmlspecialchars($header['memo']) : '' ?>" placeholder="Catatan transaksi...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Grid Alokasi Dana -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <h5 style="font-size: 14px; font-weight: 700; color: #475569; border-bottom: 2px solid #cbd5e1; padding-bottom: 6px;">Alokasi Dana</h5>
                                <div class="table-responsive">
                                    <table class="table-grid" id="table-alokasi-dana">
                                        <thead>
                                            <tr>
                                                <th style="width: 25%">Kode</th>
                                                <th style="width: 50%">Nama Akun</th>
                                                <th style="width: 25%; text-align: right;">Nilai (Cr)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="alokasi-dana-body">
                                            <!-- Dynamic Rows -->
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-2">
                                    <button type="button" class="btn btn-xs btn-outline-primary" id="btn-tambah-baris">
                                        <i class="fas fa-plus mr-1"></i> Tambah Baris
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="footer-actions">
                        <!-- Left Buttons -->
                        <div style="gap: 10px; display: flex;">
                            <button type="button" class="btn btn-zahir btn-zahir-danger" id="btn-hapus-baris">
                                Hapus Baris
                            </button>
                            <button type="button" class="btn btn-zahir btn-zahir-secondary" id="btn-rekam-ulang">
                                Rekam Ulang
                            </button>
                            <button type="button" class="btn btn-zahir btn-zahir-secondary" id="btn-buka-ulang">
                                Buka Ulang
                            </button>
                        </div>
                        
                        <!-- Right Buttons -->
                        <div style="gap: 10px; display: flex; align-items: center;">
                            <div class="custom-control custom-checkbox mr-3">
                                <input class="custom-control-input" type="checkbox" id="print-direct" checked>
                                <label class="custom-control-label" for="print-direct" style="font-size: 13px;">Cetak</label>
                            </div>
                            <button type="button" class="btn btn-zahir btn-zahir-secondary" id="btn-batal">
                                Batal
                            </button>
                            <button type="button" class="btn btn-zahir btn-zahir-secondary" id="btn-rekam-draft">
                                Rekam Draft
                            </button>
                            <button type="submit" class="btn btn-zahir btn-zahir-primary" id="btn-rekam" title="Rekam (Alt+R)">
                                <u>R</u>ekam
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL LOOKUP AKUN -->
    <div class="modal fade zahir-modal" id="modalLookupAkun" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 1060;">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Daftar Akun (Perkiraan)</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="input-group input-group-sm mb-3">
                        <input type="text" class="form-control" id="search-lookup-akun" placeholder="Cari Kode atau Nama Akun...">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                    </div>
                    
                    <div class="account-table-select">
                        <table class="table table-sm table-bordered table-hover">
                            <thead class="bg-light">
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Akun</th>
                                </tr>
                            </thead>
                            <tbody id="lookup-akun-body">
                                <!-- Loaded via Ajax -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div>
                        <button type="button" class="btn btn-sm btn-danger" id="btn-lookup-new" disabled>Baru</button>
                        <button type="button" class="btn btn-sm btn-secondary" id="btn-lookup-edit" disabled>Edit</button>
                        <button type="button" class="btn btn-sm btn-secondary" id="btn-lookup-update" disabled>Update</button>
                    </div>
                    <div>
                        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-primary" id="btn-confirm-akun">OK</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let rowIndex = 0;
    let activeRow = null;

    // Load initial empty row or edit details
    <?php if ($header && !empty($header['details'])): ?>
        <?php foreach ($header['details'] as $detail): ?>
            addRow(<?= $detail['id_akun'] ?>, "<?= $detail['kode_akun'] ?>", "<?= $detail['nama_akun'] ?>", <?= (float)$detail['nilai'] ?>);
        <?php endforeach; ?>
    <?php else: ?>
        addRow();
        addRow();
        addRow();
    <?php endif; ?>
    while ($('#alokasi-dana-body tr').length < 3) addRow();

    // Check if posted
    <?php if ($header && $header['status'] === 'POSTED'): ?>
        disableForm();
    <?php endif; ?>

    // Spelled / Terbilang calculation initially
    calculateTotal();

    // Add Row Click
    $('#btn-tambah-baris').click(function() {
        addRow();
        $('#alokasi-dana-body tr:last .detail-kode').trigger('focus');
    });

    // Delete Row Click
    $('#btn-hapus-baris').click(function() {
        if (activeRow) {
            activeRow.remove();
            activeRow = null;
            calculateTotal();
        } else {
            alert('Pilih baris alokasi dana terlebih dahulu.');
        }
    });

    // Batal / Cancel button
    $('#btn-batal').click(function() {
        window.location.href = "<?= base_url('keuangan/kas_masuk') ?>";
    });

    // Focus row selection in table-grid
    $(document).on('click', '#alokasi-dana-body tr', function() {
        $('#alokasi-dana-body tr').css('background-color', '#fff');
        $(this).css('background-color', '#bbdefb');
        activeRow = $(this);
    });

    // Dynamic keyup for calculation
    $(document).on('keyup change', '.detail-nilai', function() {
        calculateTotal();
    });

    // Input lookup triggers on row Kode cell click
    $(document).on('click', '.detail-kode, .detail-nama', function() {
        if ($('#form-kas-masuk').data('disabled') === true) return;
        activeRow = $(this).closest('tr');
        $('#search-lookup-akun').val('');
        loadAccountsLookup('');
        $('#modalLookupAkun').modal('show');
    });

    $(document).on('keydown', '.detail-kode, .detail-nama', function(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            $(this).trigger('click');
        }
    });

    $(document).on('keydown', '.detail-kode, .detail-nama, .detail-nilai', function(event) {
        let columns = ['.detail-kode', '.detail-nama', '.detail-nilai'];
        let currentColumn = columns.findIndex(function(selector) { return $(event.currentTarget).is(selector); });
        let row = $(this).closest('tr');
        let rowIndex = $('#alokasi-dana-body tr').index(row);
        let nextColumn = currentColumn;
        let nextRow = rowIndex;

        if (event.key === 'ArrowLeft') nextColumn = Math.max(0, currentColumn - 1);
        else if (event.key === 'ArrowRight') nextColumn = Math.min(columns.length - 1, currentColumn + 1);
        else if (event.key === 'ArrowUp') nextRow = Math.max(0, rowIndex - 1);
        else if (event.key === 'ArrowDown') {
            if (rowIndex === $('#alokasi-dana-body tr').length - 1) addRow();
            nextRow = Math.min($('#alokasi-dana-body tr').length - 1, rowIndex + 1);
        } else return;

        event.preventDefault();
        let target = $('#alokasi-dana-body tr').eq(nextRow).find(columns[nextColumn]);
        if (target.length) {
            $('#alokasi-dana-body tr').css('background-color', '#fff');
            target.closest('tr').css('background-color', '#bbdefb');
            activeRow = target.closest('tr');
            target.trigger('focus');
            if (target.is('.detail-nilai')) target.trigger('select');
        }
    });

    $(document).on('keydown', '.detail-nilai', function(event) {
        if (event.key === ' ') {
            event.preventDefault();
            addRow();
            $('#alokasi-dana-body tr:last .detail-kode').trigger('focus');
        }
    });

    $('#akun_kas_search').on('input change', function() {
        let typed = $.trim($(this).val());
        let option = $('#akun_kas_options option').filter(function() { return this.value === typed; }).first();
        let accountId = option.length ? option.data('id') : '';
        $('#id_akun_kas').val(accountId);
        if (accountId && !$('#id_kas_masuk').val()) refreshReferenceNumber(accountId);
    });

    let referenceRequest = 0;
    function refreshReferenceNumber(accountId) {
        let requestId = ++referenceRequest;
        $.getJSON("<?= base_url('keuangan/kas_masuk/ref_no_ajax') ?>", {id_akun_kas: accountId, tanggal: $('#tanggal').val()}, function(response) {
            if (requestId === referenceRequest && response.success && !$('#id_kas_masuk').val()) {
                $('#no_referensi').val(response.ref_no || '');
            }
        });
    }

    function setTanggalKeyboard(date) {
        let year = date.getFullYear();
        let month = String(date.getMonth() + 1).padStart(2, '0');
        let day = String(date.getDate()).padStart(2, '0');
        $('#tanggal').val(year + '-' + month + '-' + day);
        $('#tanggal_hari').val(day);
        $('#tanggal_bulan').val(month);
        $('#tanggal_tahun').val(year);
    }

    $('#tanggal_hari, #tanggal_bulan, #tanggal_tahun').on('input change blur', function() {
        let day = Number($('#tanggal_hari').val());
        let month = Number($('#tanggal_bulan').val());
        let year = Number($('#tanggal_tahun').val());
        if ($('#tanggal_hari').val().length < 1 || $('#tanggal_bulan').val().length < 1 || $('#tanggal_tahun').val().length !== 4) {
            $('#tanggal').val('');
            return;
        }
        let date = new Date(year, month - 1, day);
        if (date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day) {
            let mm = String(month).padStart(2, '0');
            let dd = String(day).padStart(2, '0');
            $('#tanggal').val(year + '-' + mm + '-' + dd);
            let accountId = $('#id_akun_kas').val();
            if (accountId && !$('#id_kas_masuk').val()) refreshReferenceNumber(accountId);
        } else $('#tanggal').val('');
    });

    $('#tanggal_hari, #tanggal_bulan, #tanggal_tahun').on('keydown', function(event) {
        if (event.key !== '+' && event.key !== '-' && event.key !== '=' && event.key !== '_') return;
        event.preventDefault();
        let current = $('#tanggal').val();
        let date = current ? new Date(current + 'T12:00:00') : new Date();
        if (Number.isNaN(date.getTime())) date = new Date();
        let direction = (event.key === '+' || event.key === '=') ? 1 : -1;
        date.setDate(date.getDate() + direction);
        setTanggalKeyboard(date);
        let accountId = $('#id_akun_kas').val();
        if (accountId && !$('#id_kas_masuk').val()) refreshReferenceNumber(accountId);
    });

    $('#form-kas-masuk').on('keydown', function(event) {
        if (event.key !== 'Tab' || $('#modalLookupAkun').hasClass('show')) return;
        let fields = $(this).find('input:visible:not([disabled]):not([type="hidden"]), select:visible:not([disabled]), textarea:visible:not([disabled]), button:visible:not([disabled]), a:visible').filter(function() {
            return $(this).attr('tabindex') !== '-1' && !$(this).is('#total_amount_display');
        });
        if (!fields.length) return;
        let currentIndex = fields.index(document.activeElement);
        let nextIndex = event.shiftKey ? currentIndex - 1 : currentIndex + 1;
        if (currentIndex < 0) nextIndex = event.shiftKey ? fields.length - 1 : 0;
        if (nextIndex < 0) nextIndex = fields.length - 1;
        if (nextIndex >= fields.length) nextIndex = 0;
        event.preventDefault();
        fields.eq(nextIndex).trigger('focus');
    });

    $('#modalLookupAkun').on('shown.bs.modal', function() {
        $('#search-lookup-akun').trigger('focus');
    });
    $('#modalLookupAkun').on('hidden.bs.modal', function() {
        if (activeRow) activeRow.find('.detail-nilai').trigger('focus');
    });
    $('#modalLookupAkun').on('keydown', function(event) {
        if (event.key !== 'Tab') return;
        let fields = $(this).find('input:visible:not([disabled]), tr[tabindex="0"]:visible, button:visible:not([disabled])');
        if (!fields.length) return;
        let first = fields[0], last = fields[fields.length - 1];
        if (!event.shiftKey && document.activeElement.id === 'search-lookup-akun') {
            event.preventDefault();
            let firstResult = $('#lookup-akun-body tr[tabindex="0"]').first();
            if (firstResult.length) firstResult.trigger('focus');
            else $('#btn-lookup-new').trigger('focus');
            return;
        }
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    // Lookup accounts list Ajax
    $('#search-lookup-akun').on('keyup input', function() {
        loadAccountsLookup($(this).val());
    });

    $('#search-lookup-akun').on('keydown', function(event) {
        let rows = $('#lookup-akun-body tr[data-id]');
        let selected = rows.index(rows.filter('.selected'));
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            selected = event.key === 'ArrowDown' ? Math.min(selected + 1, rows.length - 1) : Math.max(selected - 1, 0);
            rows.removeClass('selected');
            rows.eq(selected).addClass('selected');
        } else if (event.key === 'Enter' && rows.length) {
            event.preventDefault();
            confirmAccountSelection(rows.eq(Math.max(selected, 0)));
        }
    });

    $(document).on('keydown', '#lookup-akun-body tr[tabindex="0"]', function(event) {
        let rows = $('#lookup-akun-body tr[tabindex="0"]');
        let current = rows.index(this);
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            let next = event.key === 'ArrowDown' ? Math.min(current + 1, rows.length - 1) : Math.max(current - 1, 0);
            rows.removeClass('selected');
            rows.eq(next).addClass('selected').trigger('focus');
        } else if (event.key === 'Enter') {
            event.preventDefault();
            confirmAccountSelection($(this));
        }
    });

    $(document).on('click', '#lookup-akun-body tr', function() {
        if ($(this).data('id')) {
            confirmAccountSelection($(this));
        }
    });

    $('#btn-confirm-akun').click(function() {
        let selectedRow = $('#lookup-akun-body tr.selected');
        if (selectedRow.length > 0) {
            confirmAccountSelection(selectedRow);
        } else {
            $('#modalLookupAkun').modal('hide');
        }
    });

    function confirmAccountSelection(rowElement) {
        let id = rowElement.data('id');
        let code = rowElement.data('code');
        let name = rowElement.data('name');

        if (activeRow && id) {
            activeRow.find('.detail-id-akun').val(id);
            activeRow.find('.detail-kode').val(code);
            activeRow.find('.detail-nama').val(name);
        }
        $('#modalLookupAkun').modal('hide');
    }

    function loadAccountsLookup(searchQuery) {
        $.ajax({
            url: "<?= base_url('keuangan/kas_masuk/accounts_lookup') ?>",
            type: "GET",
            data: { search: searchQuery },
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    let html = '';
                    if (response.data.length > 0) {
                        response.data.forEach(function(row) {
                            html += `<tr tabindex="0" role="option" data-id="${row.id_akun}" data-code="${row.kode_akun}" data-name="${row.nama_akun}">
                                <td style="width: 30%; font-weight: bold; color: var(--zahir-blue);">${row.kode_akun}</td>
                                <td>${row.nama_akun}</td>
                            </tr>`;
                        });
                        $('#lookup-akun-body').html(html).find('tr[data-id]').first().addClass('selected');
                    } else {
                        html = '<tr><td colspan="2" class="text-center text-muted">Akun tidak ditemukan.</td></tr>';
                        $('#lookup-akun-body').html(html);
                    }
                }
            }
        });
    }

    // Add Row helper
    function addRow(id_akun = '', kode = '', nama = '', nilai = '') {
        rowIndex++;
        let rowHtml = `<tr id="row-${rowIndex}">
            <td>
                <input type="hidden" name="details[${rowIndex}][id_akun]" class="detail-id-akun" value="${id_akun}">
                <input type="text" class="detail-kode" value="${kode}" readonly placeholder="Klik untuk pilih akun..." style="font-weight: bold; color: var(--zahir-blue); cursor: pointer;">
            </td>
            <td>
                <input type="text" class="detail-nama" value="${nama}" readonly style="cursor: pointer;">
            </td>
            <td>
                <input type="number" step="0.01" name="details[${rowIndex}][nilai]" class="detail-nilai text-right" value="${nilai}" placeholder="0.00" style="text-align: right; font-weight: bold;">
            </td>
        </tr>`;
        $('#alokasi-dana-body').append(rowHtml);
    }

    function calculateTotal() {
        let total = 0.0;
        $('.detail-nilai').each(function() {
            let val = parseFloat($(this).val());
            if (!isNaN(val)) {
                total += val;
            }
        });

        // Display Rupiah Format
        $('#total_amount_display').val('Rp ' + total.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

    }

    function disableForm() {
        $('#form-kas-masuk').data('disabled', true);
        $('#form-kas-masuk input, #form-kas-masuk select, #form-kas-masuk textarea').prop('disabled', true);
        $('#btn-tambah-baris, #btn-hapus-baris, #btn-rekam-draft, #btn-rekam').hide();
        $('#btn-buka-ulang, #btn-rekam-ulang').show();
    }

    function enableForm() {
        $('#form-kas-masuk').data('disabled', false);
        $('#form-kas-masuk input, #form-kas-masuk select, #form-kas-masuk textarea').prop('disabled', false);
        $('#total_amount_display').prop('disabled', true);
        $('#btn-tambah-baris, #btn-hapus-baris, #btn-rekam-draft, #btn-rekam').show();
    }

    // Button Buka Ulang Handler (Unpost/Reopen for editing)
    $('#btn-buka-ulang').click(function() {
        enableForm();
        alert('Form telah dibuka kembali. Anda sekarang dapat mengedit transaksi ini dan mengklik Rekam atau Rekam Draft.');
    });

    // Button Rekam Ulang Handler (Duplicate/Create New from Template)
    $('#btn-rekam-ulang').click(function() {
        $('#id_kas_masuk').val('');
        enableForm();
        
        $.ajax({
            url: "<?= base_url('keuangan/kas_masuk/ref_no_ajax') ?>",
            type: "GET",
            data: {id_akun_kas: $('#id_akun_kas').val(), tanggal: $('#tanggal').val()},
            dataType: "json",
            success: function(res) {
                if (res.success && res.ref_no) {
                    $('#no_referensi').val(res.ref_no);
                }
            }
        });
        
        alert('Form telah disiapkan sebagai transaksi baru. Silakan sesuaikan data lalu klik Rekam atau Rekam Draft.');
    });

    // Submit handlers
    $('#btn-rekam').click(function(e) {
        e.preventDefault();
        if ($('input[name="post_now"]').length === 0) {
            $('#form-kas-masuk').append('<input type="hidden" name="post_now" value="1">');
        }
        $('#form-kas-masuk').submit();
    });

    $(document).on('keydown', function(event) {
        if ($('#modalLookupAkun').hasClass('show')) return;

        const key = String(event.key).toLowerCase();
        if (event.altKey && key === 'r') {
            const button = $('#btn-rekam');
            if (button.is(':visible') && !button.prop('disabled')) {
                event.preventDefault();
                button.trigger('click');
            }
            return;
        }

        if (event.ctrlKey && !event.altKey && !event.shiftKey && (key === 'i' || key === 'g')) {
            const checkbox = key === 'i' ? $('#inclusive-tax') : $('#giro');
            if (checkbox.length && !checkbox.prop('disabled')) {
                event.preventDefault();
                checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
            }
        }
    });

    $('#btn-rekam-draft').click(function(e) {
        e.preventDefault();
        $('input[name="post_now"]').remove();
        $('#form-kas-masuk').submit();
    });

    $('#form-kas-masuk').submit(function(e) {
        e.preventDefault();

        let idAkunKas = $('#id_akun_kas').val();
        let diterimaDari = $.trim($('#diterima_dari').val());
        let noRef = $.trim($('#no_referensi').val());

        if (!idAkunKas || !diterimaDari || !noRef) {
            alert('Mohon lengkapi semua kolom bertanda bintang (*).');
            return false;
        }

        let hasValidDetail = false;
        $('.detail-id-akun').each(function() {
            let idAkun = $(this).val();
            let nilaiRow = parseFloat($(this).closest('tr').find('.detail-nilai').val()) || 0;
            if (idAkun && nilaiRow > 0) {
                hasValidDetail = true;
            }
        });

        if (!hasValidDetail) {
            alert('Minimal harus ada 1 alokasi dana dengan akun valid dan nilai lebih dari nol.');
            return false;
        }
        
        let btnRekam = $('#btn-rekam, #btn-rekam-draft');
        btnRekam.prop('disabled', true);
        
        let formData = $(this).serialize();

        $.ajax({
            url: "<?= base_url('keuangan/kas_masuk/save') ?>",
            type: "POST",
            data: formData,
            dataType: "json",
            success: function(res) {
                btnRekam.prop('disabled', false);
                if (res.success) {
                    alert(res.message);
                    window.location.href = "<?= base_url('keuangan/kas_masuk/form') ?>";
                } else {
                    alert(res.message || 'Gagal menyimpan transaksi.');
                }
            },
            error: function(xhr, status, err) {
                btnRekam.prop('disabled', false);
                alert('Terjadi kesalahan koneksi/server saat menyimpan transaksi.');
            }
        });
    });

});
</script>
</body>
