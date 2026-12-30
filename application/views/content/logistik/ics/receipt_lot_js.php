var receiptLotTarget = null;
var receiptLotOptions = [];
var receiptLotRequestSeq = 0;
var receiptLotLoading = false;

function renderReceiptLotOptions() {
    var search = ($('#receiptLotSearch').val() || '').trim().toLowerCase();
    var body = $('#receiptLotRows').empty();
    if (receiptLotLoading) {
        body.html('<tr><td colspan="5" class="text-center">Memuat daftar lot...</td></tr>');
        return;
    }
    receiptLotOptions.forEach(function(option, index) {
        if (search && (option.no_lot + ' ' + (option.expired_date || '')).toLowerCase().indexOf(search) === -1) return;
        body.append('<tr><td>' + escHtml(option.no_lot) + '</td><td>' + escHtml(option.expired_date || '-') +
            '</td><td>' + escHtml(option.warehouses || '-') + '</td><td>' + escHtml(option.sources || '-') +
            '</td><td><button type="button" class="btn btn-sm btn-success js-receipt-lot-pick" data-index="' + index + '">Pilih Lot</button></td></tr>');
    });
    if (!body.children().length) body.html('<tr><td colspan="5" class="text-center text-muted">Lot tidak ditemukan. Gunakan Tambah Data Lot Baru untuk memasukkan lot.</td></tr>');
}

function loadReceiptLotOptions() {
    var requestSeq = ++receiptLotRequestSeq;
    receiptLotOptions = [];
    receiptLotLoading = true;
    $('#receiptLotError').hide();
    renderReceiptLotOptions();
    $.ajax({
        url: '<?= base_url('ics/ajax_get_po_receipt_lots') ?>',
        type: 'GET', dataType: 'json',
        data: {kd_po: currentItem.kd_po, kd_barang: currentItem.kd_barang, gudang_id: $('#receiptLotWarehouse').val()},
        success: function(response) {
            if (requestSeq !== receiptLotRequestSeq) return;
            receiptLotLoading = false;
            if (response.status !== 'success') {
                $('#receiptLotError').text(response.message || 'Daftar lot gagal dimuat.').show();
            } else {
                receiptLotOptions = response.rows || [];
            }
            renderReceiptLotOptions();
        },
        error: function() {
            if (requestSeq !== receiptLotRequestSeq) return;
            receiptLotLoading = false;
            renderReceiptLotOptions();
            $('#receiptLotError').text('Daftar lot gagal dimuat. Pilih ulang gudang untuk mencoba kembali.').show();
        }
    });
}

function applyReceiptLot(number, expiry) {
    if (!receiptLotTarget || !$.contains(document, receiptLotTarget[0])) return;
    receiptLotTarget.find('.js-lot-row').val(number).trigger('change');
    receiptLotTarget.find('.js-exp-row').val(expiry || '').trigger('change');
    $('#modalReceiptLot').modal('hide');
}

$('#tmpRowsBody').on('dblclick', '.js-lot-row', function() {
    receiptLotTarget = $(this).closest('tr');
    $('#receiptLotItem').text(currentItem.kd_barang + ' — ' + currentItem.nama_barang);
    $('#receiptLotWarehouse').val($('#final_gudang_id').val() || '');
    $('#receiptLotSearch').val('');
    $('#receiptLotNewForm').hide()[0].reset();
    $('#modalReceiptLot').modal({backdrop: 'static', show: true});
    loadReceiptLotOptions();
}).on('keydown', '.js-lot-row', function(event) {
    if (event.key === 'Enter') {
        event.preventDefault();
        $(this).trigger('dblclick');
    }
});
$('#receiptLotWarehouse').on('change', loadReceiptLotOptions);
$('#receiptLotSearch').on('input', renderReceiptLotOptions);
$('#receiptLotRows').on('click', '.js-receipt-lot-pick', function() {
    var option = receiptLotOptions[Number($(this).attr('data-index'))];
    if (option) applyReceiptLot(option.no_lot, option.expired_date);
});
$('#receiptLotAdd').on('click', function() {
    $('#receiptLotNewForm').show();
    if (receiptLotTarget) {
        $('#receiptLotNewNumber').val(receiptLotTarget.find('.js-lot-row').val());
        $('#receiptLotNewExpiry').val(receiptLotTarget.find('.js-exp-row').val());
    }
    $('#receiptLotNewNumber').focus();
});
$('#receiptLotNewNumber').on('input', function() { this.setCustomValidity(''); });
$('#receiptLotNewForm').on('submit', function(event) {
    event.preventDefault();
    var number = $('#receiptLotNewNumber').val().trim();
    var expiry = $('#receiptLotNewExpiry').val();
    $('#receiptLotNewNumber')[0].setCustomValidity(number ? '' : 'Nomor lot wajib diisi.');
    if (!number || !expiry || !this.checkValidity()) {
        this.reportValidity();
        return;
    }
    applyReceiptLot(number, expiry);
});
$('#modalReceiptLot').on('shown.bs.modal', function() {
    $('.modal-backdrop').last().css('z-index', 1060);
}).on('hidden.bs.modal', function() {
    ++receiptLotRequestSeq;
    var target = receiptLotTarget;
    receiptLotTarget = null;
    if ($('#modalTmpPoReceived').hasClass('show')) {
        $(document.body).addClass('modal-open');
        $('#modalTmpPoReceived').modal('handleUpdate');
        if (target) target.find('.js-lot-row').focus();
    }
});
