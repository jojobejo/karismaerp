<script>
    $(function() {
        const baseEndpoint = "<?= base_url('master_supplier') ?>";
        const canManage = <?= !empty($can_manage) ? 'true' : 'false' ?>;

        function esc(value) {
            return $('<div>').text(value === null || typeof value === 'undefined' ? '' : String(value)).html();
        }

        function notify(icon, title, text) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: icon, title: title, text: text });
            } else {
                alert((title ? title + ': ' : '') + text);
            }
        }

        const table = $('#tbMasterSupplier').DataTable({
            processing: true,
            serverSide: true,
            searching: false,
            pageLength: 25,
            order: [[2, 'asc']],
            ajax: {
                url: baseEndpoint + "/list",
                type: "POST",
                data: function(d) {
                    d.q = $('#filterSearchSupplier').val();
                    d.pengakuan_konsinyasi = $('#filterPengakuanSupplier').val();
                },
                dataSrc: function(json) {
                    if (json && json.summary) {
                        $('#kpiTotalSupplier').text(json.summary.total_supplier || 0);
                        $('#kpiSaatLpb').text(json.summary.saat_lpb || 0);
                        $('#kpiSaatTerjual').text(json.summary.saat_terjual || 0);
                    }
                    if (json && json.log_summary) {
                        $('#kpiSupplierLogs').text(json.log_summary.total_logs || 0);
                    }
                    return (json && json.data) ? json.data : [];
                }
            },
            columns: [
                {
                    data: 'id_suplier',
                    render: function(val, type, row) {
                        return '<span class="badge badge-light border">#' + esc(val || row.id) + '</span>';
                    }
                },
                {
                    data: 'kd_suplier',
                    render: function(val) {
                        return val ? '<code>' + esc(val) + '</code>' : '<span class="text-muted">-</span>';
                    }
                },
                {
                    data: 'nama_suplier',
                    render: function(val) {
                        return '<strong>' + esc(val || '-') + '</strong>';
                    }
                },
                {
                    data: 'alamat_suplier',
                    render: function(val) {
                        return val ? '<small>' + esc(val) + '</small>' : '<span class="text-muted">-</span>';
                    }
                },
                {
                    data: 'no_telpon',
                    render: function(val, type, row) {
                        const telp = val && val !== '-' ? '<div><i class="fas fa-phone fa-xs text-muted mr-1"></i>' + esc(val) + '</div>' : '';
                        const fax = row.no_fax && row.no_fax !== '-' ? '<div class="text-muted"><small>Fax: ' + esc(row.no_fax) + '</small></div>' : '';
                        return (telp || fax) ? (telp + fax) : '<span class="text-muted">-</span>';
                    }
                },
                {
                    data: 'email',
                    render: function(val) {
                        return (val && val !== '-') ? '<small>' + esc(val) + '</small>' : '<span class="text-muted">-</span>';
                    }
                },
                {
                    data: 'pengakuan_konsinyasi',
                    render: function(val) {
                        if (val === 'SAAT_TERJUAL') {
                            return '<span class="badge badge-warning">SAAT_TERJUAL</span>';
                        }
                        return '<span class="badge badge-info">SAAT_LPB</span>';
                    }
                },
                {
                    data: 'jumlah_barang',
                    className: 'text-center',
                    render: function(val) {
                        const qty = parseInt(val || 0, 10);
                        const cls = qty > 0 ? 'badge-success' : 'badge-secondary';
                        return '<span class="badge ' + cls + '">' + qty + ' item</span>';
                    }
                },
                {
                    data: 'id',
                    orderable: false,
                    className: 'text-center',
                    render: function(id, type, row) {
                        let btns = '<div class="btn-group btn-group-sm">'
                            + '<button type="button" class="btn btn-info btn-detail-sup" data-id="' + id + '" title="Detail & Riwayat"><i class="fas fa-eye"></i></button>';
                        if (canManage) {
                            btns += '<button type="button" class="btn btn-warning btn-edit-sup" data-id="' + id + '" title="Edit Supplier"><i class="fas fa-edit"></i></button>'
                                + '<button type="button" class="btn btn-danger btn-delete-sup" data-id="' + id + '" data-name="' + esc(row.nama_suplier) + '" title="Hapus Supplier"><i class="fas fa-trash"></i></button>';
                        }
                        btns += '</div>';
                        return btns;
                    }
                }
            ]
        });

        let searchTimer = null;
        $('#filterSearchSupplier').on('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                table.ajax.reload();
            }, 300);
        });

        $('#filterPengakuanSupplier').on('change', function() {
            table.ajax.reload();
        });

        $('#btnReloadSupplier').on('click', function() {
            table.ajax.reload(null, false);
        });

        $('#btnAddSupplier').on('click', function() {
            $('#formMasterSupplier')[0].reset();
            $('#sup_id').val(0);
            $('#pengakuan_konsinyasi').val('SAAT_LPB');
            $('#modalFormSupplierTitle').text('Tambah Master Supplier');
            $('#modalFormSupplier').modal('show');
        });

        $(document).on('click', '.btn-edit-sup', function() {
            const id = $(this).data('id');
            $.getJSON(baseEndpoint + '/detail/' + id, function(resp) {
                if (!resp || !resp.status || !resp.data) {
                    notify('error', 'Gagal', (resp && resp.message) || 'Data tidak ditemukan.');
                    return;
                }
                const d = resp.data;
                $('#sup_id').val(d.id);
                $('#kd_suplier').val(d.kd_suplier || '');
                $('#nama_suplier').val(d.nama_suplier || '');
                $('#alamat_suplier').val(d.alamat_suplier || '');
                $('#no_telpon').val(d.no_telpon || '');
                $('#no_fax').val(d.no_fax || '');
                $('#email').val(d.email || '');
                $('#gbr_logo').val(d.gbr_logo || '');
                $('#pengakuan_konsinyasi').val(d.pengakuan_konsinyasi || 'SAAT_LPB');
                $('#sup_note').val('');
                $('#modalFormSupplierTitle').text('Edit Master Supplier (' + (d.kd_suplier || '-') + ')');
                $('#modalFormSupplier').modal('show');
            }).fail(function() {
                notify('error', 'Error', 'Gagal mengambil detail supplier.');
            });
        });

        $('#formMasterSupplier').on('submit', function(e) {
            e.preventDefault();
            const id = parseInt($('#sup_id').val() || 0, 10);
            const url = id > 0 ? (baseEndpoint + '/update') : (baseEndpoint + '/store');

            $('#btnSaveSupplier').prop('disabled', true);
            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                data: $(this).serialize(),
                success: function(resp) {
                    $('#modalFormSupplier').modal('hide');
                    notify('success', 'Berhasil', (resp && resp.message) || 'Data supplier berhasil disimpan.');
                    table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menyimpan data supplier.';
                    notify('error', 'Gagal', msg);
                },
                complete: function() {
                    $('#btnSaveSupplier').prop('disabled', false);
                }
            });
        });

        function executeDelete(id, force, note) {
            $.ajax({
                url: baseEndpoint + '/delete',
                type: 'POST',
                dataType: 'json',
                data: {
                    id: id,
                    force: force ? 1 : 0,
                    note: note || ''
                },
                success: function(resp) {
                    notify('success', 'Terhapus', (resp && resp.message) || 'Supplier berhasil dihapus.');
                    table.ajax.reload(null, false);
                },
                error: function(xhr) {
                    const json = xhr.responseJSON || {};
                    if (xhr.status === 409 && json.requires_force) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Supplier Masih Terhubung',
                                html: esc(json.message) + '<br><small class="text-muted">Masukkan alasan jika tetap ingin menghapus:</small>',
                                input: 'text',
                                inputPlaceholder: 'Alasan penghapusan...',
                                showCancelButton: true,
                                confirmButtonColor: '#d33',
                                confirmButtonText: 'Tetap Hapus Paksa',
                                cancelButtonText: 'Batal'
                            }).then(function(res) {
                                if (res.isConfirmed) {
                                    executeDelete(id, true, res.value || 'Hapus paksa via UI');
                                }
                            });
                        } else if (confirm(json.message + '\n\nTetap hapus paksa?')) {
                            executeDelete(id, true, 'Hapus paksa via UI');
                        }
                        return;
                    }
                    notify('error', 'Gagal', json.message || 'Gagal menghapus supplier.');
                }
            });
        }

        $(document).on('click', '.btn-delete-sup', function() {
            const id = $(this).data('id');
            const name = $(this).data('name') || '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: 'Hapus Supplier?',
                    text: 'Anda akan menghapus supplier "' + name + '". Riwayat penghapusan akan dicatat.',
                    input: 'text',
                    inputPlaceholder: 'Catatan/alasan hapus (opsional)',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(function(res) {
                    if (res.isConfirmed) {
                        executeDelete(id, false, res.value || '');
                    }
                });
            } else if (confirm('Hapus supplier "' + name + '"?')) {
                executeDelete(id, false, '');
            }
        });

        function renderLogRows(logs) {
            if (!logs || !logs.length) {
                return '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat perubahan tercatat.</td></tr>';
            }
            return logs.map(function(log) {
                const actionBadge = log.action === 'CREATE'
                    ? '<span class="badge badge-success">CREATE</span>'
                    : (log.action === 'UPDATE' ? '<span class="badge badge-warning">UPDATE</span>' : '<span class="badge badge-danger">DELETE</span>');
                const sourceBadge = log.source === 'API'
                    ? '<span class="badge badge-primary">API</span>'
                    : '<span class="badge badge-secondary">WEB</span>';
                const fieldsText = Array.isArray(log.changed_fields) && log.changed_fields.length
                    ? log.changed_fields.map(esc).join(', ')
                    : '-';
                return '<tr>'
                    + '<td><small>' + esc(log.created_at || '-') + '</small></td>'
                    + '<td>' + actionBadge + '</td>'
                    + '<td>' + sourceBadge + '</td>'
                    + '<td><code>' + esc(log.record_code || '-') + '</code></td>'
                    + '<td>' + esc(log.record_name || '-') + '</td>'
                    + '<td><div>' + esc(log.actor_name || '-') + '</div><small class="text-muted">' + esc(log.ip_address || '') + '</small></td>'
                    + '<td><small>' + fieldsText + '</small>' + (log.note ? '<div class="text-muted"><small>' + esc(log.note) + '</small></div>' : '') + '</td>'
                    + '</tr>';
            }).join('');
        }

        $(document).on('click', '.btn-detail-sup', function() {
            const id = $(this).data('id');
            $('#modalDetailSupplierBody').html('<div class="text-center text-muted py-4">Memuat detail supplier...</div>');
            $('#modalDetailSupplier').modal('show');

            $.getJSON(baseEndpoint + '/detail/' + id, function(resp) {
                if (!resp || !resp.status || !resp.data) {
                    $('#modalDetailSupplierBody').html('<div class="alert alert-danger">Data tidak ditemukan.</div>');
                    return;
                }
                const d = resp.data;
                const deps = resp.dependencies || {};
                const items = resp.sample_items || [];
                const logs = resp.logs || [];

                let itemsHtml = '<div class="text-muted small">Tidak ada barang terhubung dengan kode supplier ini.</div>';
                if (items.length) {
                    itemsHtml = '<ul class="list-group list-group-flush">' + items.map(function(it) {
                        return '<li class="list-group-item py-1 px-0 d-flex justify-content-between align-items-center">'
                            + '<span><code>' + esc(it.kode_barang) + '</code> ' + esc(it.nama_barang) + '</span>'
                            + '<span class="badge badge-light border">' + esc(it.satuan || '-') + '</span>'
                            + '</li>';
                    }).join('') + '</ul>';
                }

                const html = ''
                    + '<div class="row mb-3">'
                    + '  <div class="col-md-7">'
                    + '    <table class="table table-sm table-bordered mb-0">'
                    + '      <tr><th style="width:180px;">ID / ID Supplier</th><td>#' + esc(d.id) + ' / <strong>' + esc(d.id_suplier) + '</strong></td></tr>'
                    + '      <tr><th>Kode Supplier</th><td><code>' + esc(d.kd_suplier || '-') + '</code></td></tr>'
                    + '      <tr><th>Nama Supplier</th><td><strong>' + esc(d.nama_suplier || '-') + '</strong></td></tr>'
                    + '      <tr><th>Alamat</th><td>' + esc(d.alamat_suplier || '-') + '</td></tr>'
                    + '      <tr><th>Telepon / Fax</th><td>' + esc(d.no_telpon || '-') + ' / ' + esc(d.no_fax || '-') + '</td></tr>'
                    + '      <tr><th>Email</th><td>' + esc(d.email || '-') + '</td></tr>'
                    + '      <tr><th>Konsinyasi</th><td><span class="badge badge-info">' + esc(d.pengakuan_konsinyasi || 'SAAT_LPB') + '</span></td></tr>'
                    + '    </table>'
                    + '  </div>'
                    + '  <div class="col-md-5">'
                    + '    <div class="card card-light border mb-0 h-100">'
                    + '      <div class="card-header py-2"><strong>Relasi Data</strong> <span class="badge badge-primary ml-1">' + esc(deps.barang_count || 0) + ' Barang</span> <span class="badge badge-secondary ml-1">' + esc(deps.po_count || 0) + ' PO</span></div>'
                    + '      <div class="card-body py-2">' + itemsHtml + '</div>'
                    + '    </div>'
                    + '  </div>'
                    + '</div>'
                    + '<h6 class="font-weight-bold mb-2"><i class="fas fa-history mr-1"></i> Riwayat Perubahan Supplier Ini</h6>'
                    + '<div class="table-responsive">'
                    + '  <table class="table table-sm table-bordered mb-0">'
                    + '    <thead class="thead-light"><tr><th style="width:140px;">Waktu</th><th style="width:80px;">Aksi</th><th style="width:70px;">Sumber</th><th>Kode</th><th>Nama</th><th>Aktor</th><th>Kolom / Catatan</th></tr></thead>'
                    + '    <tbody>' + renderLogRows(logs) + '</tbody>'
                    + '  </table>'
                    + '</div>';

                $('#modalDetailSupplierBody').html(html);
            }).fail(function() {
                $('#modalDetailSupplierBody').html('<div class="alert alert-danger">Gagal memuat detail supplier.</div>');
            });
        });

        $('#btnAllSupplierLogs').on('click', function() {
            $('#supplierLogsTableBody').html('<tr><td colspan="7" class="text-center text-muted py-3">Memuat log...</td></tr>');
            $('#modalSupplierLogs').modal('show');
            $.getJSON(baseEndpoint + '/logs?limit=40', function(resp) {
                const rows = (resp && resp.status && Array.isArray(resp.data)) ? resp.data : [];
                $('#supplierLogsTableBody').html(renderLogRows(rows));
            }).fail(function() {
                $('#supplierLogsTableBody').html('<tr><td colspan="7" class="text-center text-danger py-3">Gagal memuat log perubahan.</td></tr>');
            });
        });
    });
</script>
