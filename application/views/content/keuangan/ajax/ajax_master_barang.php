<script>
    $(function() {
        const hasSwal = typeof Swal !== 'undefined';
        const endpointBase = "<?= base_url($this->uri->uri_string() === 'purchase/listBarang' ? 'purchase/listBarang' : 'master_barang') ?>";
        const canFullEdit = <?= !empty($master_barang_access['can_full_edit']) ? 'true' : 'false' ?>;
        const canInfoLainEdit = <?= !empty($master_barang_access['can_info_lain_edit']) ? 'true' : 'false' ?>;
        const canPurchasingEdit = <?= !empty($master_barang_access['can_purchasing_edit']) ? 'true' : 'false' ?>;
        const canLogistikEdit = <?= !empty($master_barang_access['can_logistik_edit']) ? 'true' : 'false' ?>;
        const defaultImage = "<?= base_url('assets/images/Karisma.png') ?>";

        if ($.fn.select2) {
            $('#kd_suplier').select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: 'Pilih atau Ketik Supplier',
                allowClear: true,
                tags: true
            });
        }

        let currentId = 0;
        let currentSearch = '';
        let currentKelompokBarang = '';
        let currentRows = [];

        function notify(icon, title, text) {
            if (hasSwal) {
                Swal.fire({
                    icon: icon,
                    title: title,
                    text: text
                });
            } else {
                alert((title ? title + ': ' : '') + text);
            }
        }

        function debounce(fn, delay) {
            let timeoutId = null;
            return function() {
                const context = this;
                const args = arguments;
                clearTimeout(timeoutId);
                timeoutId = setTimeout(function() {
                    fn.apply(context, args);
                }, delay);
            };
        }

        function escapeHtml(value) {
            return $('<div>').text(value === null || typeof value === 'undefined' ? '' : value).html();
        }

        function formatText(value) {
            return value ? escapeHtml(value) : '-';
        }

        function setKelompokDagangValue(value, label) {
            const normalizedValue = value === null || typeof value === 'undefined' ? '' : String(value);
            const $select = $('#kelompok_dagang');

            if (normalizedValue !== '') {
                const optionExists = $select.find('option').filter(function() {
                    return $(this).val() === normalizedValue;
                }).length > 0;

                if (!optionExists) {
                    $select.append($('<option>', {
                        value: normalizedValue,
                        text: label || normalizedValue
                    }));
                }
            }

            $select.val(normalizedValue);
        }

        function updateKodeAkunDesc($select) {
            const $option = $select.find('option:selected');
            const target = $select.data('desc-target');
            const kode = $select.val() || '';
            const nama = $option.data('nama') || '';
            $(target).text(kode ? (nama || '-') : '-');
        }

        function setKodeAkunValue(selector, value) {
            const normalizedValue = value === null || typeof value === 'undefined' ? '' : String(value);
            const $select = $(selector);

            if (normalizedValue !== '') {
                const optionExists = $select.find('option').filter(function() {
                    return $(this).val() === normalizedValue;
                }).length > 0;

                if (!optionExists) {
                    $select.append($('<option>', {
                        value: normalizedValue,
                        text: normalizedValue
                    }));
                }
            }

            $select.val(normalizedValue);
            updateKodeAkunDesc($select);
        }

        function setSifatCheckbox(selector, value) {
            $(selector).prop('checked', (value || 'T') === 'F');
        }

        function setHppMethod(row) {
            const methods = {
                '#hpp_average': (row.hpp_average || 'T') === 'T',
                '#hpp_fifo': (row.hpp_fifo || 'F') === 'T',
                '#hpp_lifo': (row.hpp_lifo || 'F') === 'T'
            };
            const selected = Object.keys(methods).filter(function(selector) {
                return methods[selector];
            });

            $('.hpp-method-check').prop('checked', false);
            if (selected.length === 1) {
                $(selected[0]).prop('checked', true);
                return;
            }

            $('#hpp_average').prop('checked', true);
        }

        function resetKodeAkunDefaults() {
            $('.kode-akun-select').each(function() {
                setKodeAkunValue(this, $(this).data('default') || '');
            });
        }

        function setNoteBarangValue(val) {
            const normalized = String(val || '').trim().toUpperCase();
            $('.note-barang-check').prop('checked', false);
            $('#card_note_dead_stock').removeClass('is-checked-dead');
            $('#card_note_slow_moving').removeClass('is-checked-slow');

            if (normalized === 'DEAD_STOCK') {
                $('#chk_note_dead_stock').prop('checked', true);
                $('#card_note_dead_stock').addClass('is-checked-dead');
                $('#note_barang').val('DEAD_STOCK');
            } else if (normalized === 'SLOW_MOVING') {
                $('#chk_note_slow_moving').prop('checked', true);
                $('#card_note_slow_moving').addClass('is-checked-slow');
                $('#note_barang').val('SLOW_MOVING');
            } else {
                $('#note_barang').val('');
            }
        }

        function setNotepoValue(val) {
            const normalized = String(val || '').trim().toUpperCase();
            $('.notepo-check').prop('checked', false);
            $('#card_notepo_sp').removeClass('is-checked-sp');
            $('#card_notepo_tp').removeClass('is-checked-tp');

            if (normalized === 'SP') {
                $('#chk_notepo_sp').prop('checked', true);
                $('#card_notepo_sp').addClass('is-checked-sp');
                $('#notepo').val('SP');
            } else if (normalized === 'TP') {
                $('#chk_notepo_tp').prop('checked', true);
                $('#card_notepo_tp').addClass('is-checked-tp');
                $('#notepo').val('TP');
            } else {
                $('#notepo').val('');
            }
        }

        function setKategoriLogistikValue(val) {
            const normalized = String(val || '').trim().toUpperCase();
            $('.kategori-logistik-check').prop('checked', false);
            $('#card_katlog_benih').removeClass('is-checked-benih');
            $('#card_katlog_obat_tanpa_lot').removeClass('is-checked-obat-tanpa-lot');
            $('#card_katlog_obat_dengan_lot').removeClass('is-checked-obat-dengan-lot');

            if (normalized === 'BENIH') {
                $('#chk_katlog_benih').prop('checked', true);
                $('#card_katlog_benih').addClass('is-checked-benih');
                $('#kategori_logistik').val('BENIH');
            } else if (normalized === 'OBAT_TANPA_LOT') {
                $('#chk_katlog_obat_tanpa_lot').prop('checked', true);
                $('#card_katlog_obat_tanpa_lot').addClass('is-checked-obat-tanpa-lot');
                $('#kategori_logistik').val('OBAT_TANPA_LOT');
            } else if (normalized === 'OBAT_DENGAN_LOT') {
                $('#chk_katlog_obat_dengan_lot').prop('checked', true);
                $('#card_katlog_obat_dengan_lot').addClass('is-checked-obat-dengan-lot');
                $('#kategori_logistik').val('OBAT_DENGAN_LOT');
            } else {
                $('#kategori_logistik').val('');
            }
        }

        function setFormReadOnlyState() {
            const fullEditFields = [
                '#kode_barang',
                '#nama_barang',
                '#satuan',
                '#is_lot',
                '#status_active',
                '#is_active',
                '#kelompok_dagang',
                '#is_inventori',
                '#is_beli',
                '#is_jual',
                '#hpp_average',
                '#hpp_fifo',
                '#hpp_lifo',
                '.kode-akun-select',
                '#kelompok_barang',
                '#kategori_barang',
                '#bahan_aktif',
                '#merk_barang',
                '#produsen',
                '#spesifikasi_merk',
                '#golongan',
                '#kelompok',
                '#komposisi',
                '#grup',
                '#kd_suplier',
                '#stock_minimum',
                '#produk_fokus'
            ];

            $(fullEditFields.join(',')).prop('disabled', !canFullEdit);
            if ($.fn.select2) {
                $('#kd_suplier').prop('disabled', !canFullEdit).trigger('change.select2');
            }
            $('#kotak, #pcs, #dus, #kubikasi, #berat, #isi, #kemasan').prop('disabled', !canInfoLainEdit);
            $('.note-barang-check, .notepo-check, .purchasing-net-input').prop('disabled', !canPurchasingEdit);
            $('.kategori-logistik-check').prop('disabled', !canLogistikEdit);
        }

        function resetForm() {
            currentId = 0;
            $('#formMasterBarangModern')[0].reset();
            $('#master_id').val('');
            if ($.fn.select2) {
                $('#kd_suplier').val('').trigger('change');
            } else {
                $('#kd_suplier').val('');
            }
            $('.master-list-item').removeClass('active');
            $('#tab-informasi-link').tab('show');
            $('#tab-gambar img').attr('src', defaultImage);
            setStatusBarang(true);
            setSifatCheckbox('#is_inventori', 'T');
            setSifatCheckbox('#is_beli', 'T');
            setSifatCheckbox('#is_jual', 'T');
            setHppMethod({
                hpp_average: 'T',
                hpp_fifo: 'F',
                hpp_lifo: 'F'
            });
            resetKodeAkunDefaults();
            setNoteBarangValue('');
            setNotepoValue('');
            setKategoriLogistikValue('');
            $('#btnRiwayatItemMasterBarang').hide();
            setFormReadOnlyState();
        }

        function populateForm(row) {
            currentId = parseInt(row.id_barang || row.id || 0, 10);
            $('#btnRiwayatItemMasterBarang').toggle(currentId > 0);
            $('#btnUploadMasterBarangLegal').prop('disabled', currentId <= 0);
            var legalDocument = row.legal_document || null;
            if (legalDocument && legalDocument.id) {
                $('#masterBarangLegalDocument').html('<a class="btn btn-outline-success btn-sm" target="_blank" rel="noopener" href="<?= base_url('master_barang/document/view/') ?>' + encodeURIComponent(legalDocument.id) + '"><i class="fas fa-file-alt mr-1"></i>' + formatText(legalDocument.original_name || 'Lihat dokumen legalisasi') + '</a>');
            } else {
                $('#masterBarangLegalDocument').text(currentId > 0 ? 'Belum ada dokumen legalisasi untuk barang ini.' : 'Pilih barang untuk melihat dokumen legalisasinya.');
            }
            $('#master_id').val(currentId);
            $('#kode_barang').val(row.kode_barang || '');
            $('#nama_barang').val(row.nama_barang || '');
            $('#satuan').val(row.satuan || '');
            setKelompokDagangValue(row.kelompok_dagang || '', row.kelompok_dagang_label || '');
            $('#kelompok_barang').val(row.kelompok_barang || '');
            $('#kategori_barang').val(row.kategori_barang || '');
            $('#bahan_aktif').val(row.bahan_aktif || '');
            $('#merk_barang').val(row.merk_barang || '');
            $('#produsen').val(row.produsen || '');
            $('#spesifikasi_merk').val(row.spesifikasi_merk || '');
            $('#golongan').val(row.golongan || '');
            $('#kelompok').val(row.kelompok || '');
            $('#komposisi').val(row.komposisi || '');
            $('#grup').val(row.grup || '');
            const suplierVal = row.kd_suplier || '';
            if (suplierVal !== '' && $('#kd_suplier option[value="' + suplierVal.replace(/"/g, '\\"') + '"]').length === 0) {
                $('#kd_suplier').append($('<option>', {
                    value: suplierVal,
                    text: (row.nama_suplier ? row.nama_suplier + ' (' + suplierVal + ')' : suplierVal)
                }));
            }
            if ($.fn.select2) {
                $('#kd_suplier').val(suplierVal).trigger('change');
            } else {
                $('#kd_suplier').val(suplierVal);
            }
            $('#stock_minimum').val(row.stock_minimum || 0);
            $('#produk_fokus').val(row.produk_fokus || '');
            $('#kotak').val(row.kotak || 0);
            $('#pcs').val(row.pcs || 0);
            $('#dus').val(row.dus || 0);
            $('#kubikasi').val(row.kubikasi || 0);
            $('#berat').val(row.berat || 0);
            $('#isi').val(row.isi || 0);
            $('#kemasan').val(row.kemasan || 0);
            $('#is_lot').prop('checked', (row.is_lot || 'F') === 'T');
            setStatusBarang((row.is_active || 'T') !== 'F');
            setSifatCheckbox('#is_inventori', row.is_inventori || 'T');
            setSifatCheckbox('#is_beli', row.is_beli || 'T');
            setSifatCheckbox('#is_jual', row.is_jual || 'T');
            setHppMethod(row);
            setKodeAkunValue('#kode_akun_harga_pokok', row.kode_akun_harga_pokok || '51030');
            setKodeAkunValue('#kode_akun_penjualan', row.kode_akun_penjualan || '41032');
            setKodeAkunValue('#kode_akun_persediaan', row.kode_akun_persediaan || '14030');
            setKodeAkunValue('#kode_akun_pengiriman_beli', row.kode_akun_pengiriman_beli || '51032');
            setKodeAkunValue('#kode_akun_pengiriman_jual', row.kode_akun_pengiriman_jual || '64030');
            setKodeAkunValue('#kode_akun_retur_penjualan', row.kode_akun_retur_penjualan || '41034');
            setNoteBarangValue(row.note_barang || '');
            setNotepoValue(row.notepo || '');
            $('#net_gr_ml').val(row.net_gr_ml || 0);
            $('#net_pack_btl_kg').val(row.net_pack_btl_kg || 0);
            $('#net_box').val(row.net_box || 0);
            $('#net_box_kg').val(row.net_box_kg || 0);
            setKategoriLogistikValue(row.kategori_logistik || '');
            setFormReadOnlyState();
        }

        function renderList(items) {
            const $list = $('#masterBarangList');

            if (!items.length) {
                $list.html('<div class="empty-state">Data barang tidak ditemukan.</div>');
                return;
            }

            let html = '';
            items.forEach(function(item) {
                const activeClass = parseInt(item.id, 10) === currentId ? ' active' : '';
                const inactiveBadge = item.is_active === 'F' ? ' <span class="badge badge-secondary">Nonaktif</span>' : '';
                const kelompokLabel = item.kelompok_dagang_label ? ' &bull; ' + formatText(item.kelompok_dagang_label) : '';
                html += '' +
                    '<div class="master-list-item' + activeClass + '" data-id="' + item.id + '">' +
                    '  <div class="master-list-thumb"><img src="' + defaultImage + '" alt="Barang"></div>' +
                    '  <div class="master-list-meta">' +
                    '    <div class="master-list-code">' + formatText(item.kode_barang) + inactiveBadge + '</div>' +
                    '    <div class="master-list-name">' + formatText(item.nama_barang) + '</div>' +
                    '    <div class="master-list-supplier">' + formatText(item.nama_suplier) + kelompokLabel + '</div>' +
                    '  </div>' +
                    '</div>';
            });

            $list.html(html);
        }

        function loadDetail(id) {
            $.ajax({
                url: endpointBase + "/detail",
                type: "POST",
                dataType: "json",
                data: {
                    id: id
                },
                success: function(resp) {
                    if (!resp.status || !resp.data) {
                        notify('warning', 'Perhatian', resp.message || 'Data tidak ditemukan.');
                        return;
                    }

                    populateForm(resp.data);
                    $('.master-list-item').removeClass('active');
                    $('.master-list-item[data-id="' + id + '"]').addClass('active');
                },
                error: function(xhr) {
                    let message = 'Gagal mengambil detail data.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    notify('error', 'Gagal', message);
                }
            });
        }

        $('#btnUploadMasterBarangLegal').on('click', function () {
            if (currentId <= 0) { notify('warning', 'Pilih barang', 'Pilih barang terlebih dahulu.'); return; }
            $('#masterBarangLegalFile').trigger('click');
        });
        $('#masterBarangLegalFile').on('change', function () {
            if (!this.files || !this.files.length || currentId <= 0) return;
            const file = this.files[0];
            if (file.size > 10 * 1024 * 1024) { notify('warning', 'Ukuran terlalu besar', 'Ukuran dokumen maksimal 10 MB.'); this.value = ''; return; }
            const formData = new FormData();
            formData.append('master_barang_id', currentId);
            formData.append('document', file);
            const $button = $('#btnUploadMasterBarangLegal');
            $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Mengunggah');
            $.ajax({url: '<?= base_url('master_barang/document/upload') ?>', type: 'POST', data: formData, dataType: 'json', processData: false, contentType: false})
                .done(function (response) {
                    if (!response.status) { notify('error', 'Gagal', response.message || 'Dokumen gagal diunggah.'); return; }
                    notify('success', 'Berhasil', response.message || 'Dokumen legalisasi berhasil diunggah.');
                    loadDetail(currentId);
                })
                .fail(function (xhr) { notify('error', 'Gagal', (xhr.responseJSON && xhr.responseJSON.message) || 'Dokumen gagal diunggah.'); })
                .always(function () { $button.prop('disabled', currentId <= 0).html('<i class="fas fa-upload mr-1"></i> Unggah Dokumen Legalisasi'); $('#masterBarangLegalFile').val(''); });
        });

        function loadList(searchValue, kelompokBarangValue) {
            $.ajax({
                url: endpointBase + "/list",
                type: "POST",
                dataType: "json",
                data: {
                    search: searchValue || '',
                    kelompok_barang: kelompokBarangValue || '',
                    limit: 150
                },
                success: function(resp) {
                    if (!resp.status) {
                        notify('warning', 'Perhatian', resp.message || 'Gagal memuat daftar barang.');
                        return;
                    }

                    currentRows = resp.data || [];
                    $('#masterBarangCountLabel').text((resp.filtered || 0) + ' data');
                    renderList(currentRows);

                    if (!currentRows.length) {
                        resetForm();
                        return;
                    }

                    const selectedExists = currentRows.some(function(item) {
                        return parseInt(item.id, 10) === currentId;
                    });

                    if (!selectedExists) {
                        loadDetail(currentRows[0].id);
                    }
                },
                error: function() {
                    notify('error', 'Gagal', 'Gagal memuat daftar master barang.');
                }
            });
        }

        $('#masterBarangSearch').on('input', debounce(function() {
            currentSearch = $(this).val().trim();
            loadList(currentSearch, currentKelompokBarang);
        }, 300));

        $('#masterBarangKelompokFilter').on('change', function() {
            currentKelompokBarang = $(this).val() || '';
            loadList(currentSearch, currentKelompokBarang);
        });

        $('#masterBarangList').on('click', '.master-list-item', function() {
            const id = parseInt($(this).data('id'), 10);
            if (id > 0) {
                loadDetail(id);
            }
        });

        $('#btnBaruMasterBarang').on('click', function() {
            resetForm();
        });

        $('#btnBatalMasterBarang').on('click', function() {
            if (currentId > 0) {
                loadDetail(currentId);
                return;
            }
            resetForm();
        });

        function setStatusBarang(isActive) {
            $('#status_active').prop('checked', !!isActive);
            $('#is_active').prop('checked', !isActive);
        }

        $('#status_active').on('change', function() {
            setStatusBarang($(this).is(':checked'));
        });

        $('#is_active').on('change', function() {
            setStatusBarang(!$(this).is(':checked'));
        });

        $('.hpp-method-check').on('change', function() {
            if ($(this).is(':checked')) {
                $('.hpp-method-check').not(this).prop('checked', false);
                return;
            }

            if ($('.hpp-method-check:checked').length === 0) {
                $(this).prop('checked', true);
            }
        });

        $('.kode-akun-select').on('change', function() {
            updateKodeAkunDesc($(this));
        });

        $('.note-barang-check').on('change', function() {
            if ($(this).is(':checked')) {
                setNoteBarangValue($(this).val());
            } else {
                setNoteBarangValue('');
            }
        });

        $('.notepo-check').on('change', function() {
            if ($(this).is(':checked')) {
                setNotepoValue($(this).val());
            } else {
                setNotepoValue('');
            }
        });

        $('.kategori-logistik-check').on('change', function() {
            if ($(this).is(':checked')) {
                setKategoriLogistikValue($(this).val());
            } else {
                setKategoriLogistikValue('');
            }
        });

        $('#formMasterBarangModern').on('submit', function(e) {
            e.preventDefault();

            if (!canInfoLainEdit && !canLogistikEdit) {
                notify('warning', 'Perhatian', 'Akses anda hanya dapat melihat data master barang.');
                return;
            }

            if (!canFullEdit && currentId <= 0) {
                notify('warning', 'Perhatian', 'Akses logistik hanya dapat mengubah data barang yang sudah ada.');
                return;
            }

            const endpoint = currentId > 0 ? endpointBase + "/update" : endpointBase + "/store";

            $.ajax({
                url: endpoint,
                type: "POST",
                dataType: "json",
                data: {
                    id: currentId,
                    kode_barang: $('#kode_barang').val(),
                    kd_suplier: $('#kd_suplier').val(),
                    nama_barang: $('#nama_barang').val(),
                    satuan: $('#satuan').val(),
                    kelompok_dagang: $('#kelompok_dagang').val(),
                    kelompok_barang: $('#kelompok_barang').val(),
                    kategori_barang: $('#kategori_barang').val(),
                    bahan_aktif: $('#bahan_aktif').val(),
                    merk_barang: $('#merk_barang').val(),
                    stock_minimum: $('#stock_minimum').val(),
                    produk_fokus: $('#produk_fokus').val(),
                    kotak: $('#kotak').val(),
                    pcs: $('#pcs').val(),
                    dus: $('#dus').val(),
                    kubikasi: $('#kubikasi').val(),
                    berat: $('#berat').val(),
                    isi: $('#isi').val(),
                    kemasan: $('#kemasan').val(),
                    is_lot: $('#is_lot').is(':checked') ? 'T' : 'F',
                    is_active: $('#status_active').is(':checked') ? 'T' : 'F',
                    is_inventori: $('#is_inventori').is(':checked') ? 'F' : 'T',
                    is_beli: $('#is_beli').is(':checked') ? 'F' : 'T',
                    is_jual: $('#is_jual').is(':checked') ? 'F' : 'T',
                    hpp_average: $('#hpp_average').is(':checked') ? 'T' : 'F',
                    hpp_fifo: $('#hpp_fifo').is(':checked') ? 'T' : 'F',
                    hpp_lifo: $('#hpp_lifo').is(':checked') ? 'T' : 'F',
                    kode_akun_harga_pokok: $('#kode_akun_harga_pokok').val(),
                    kode_akun_penjualan: $('#kode_akun_penjualan').val(),
                    kode_akun_persediaan: $('#kode_akun_persediaan').val(),
                    kode_akun_pengiriman_beli: $('#kode_akun_pengiriman_beli').val(),
                    kode_akun_pengiriman_jual: $('#kode_akun_pengiriman_jual').val(),
                    kode_akun_retur_penjualan: $('#kode_akun_retur_penjualan').val(),
                    note_barang: $('#note_barang').val(),
                    notepo: $('#notepo').val(),
                    net_gr_ml: $('#net_gr_ml').val(),
                    net_pack_btl_kg: $('#net_pack_btl_kg').val(),
                    net_box: $('#net_box').val(),
                    net_box_kg: $('#net_box_kg').val(),
                    kategori_logistik: $('#kategori_logistik').val()
                },
                success: function(resp) {
                    if (!resp.status) {
                        notify('error', 'Gagal', resp.message || 'Proses gagal.');
                        return;
                    }

                    notify('success', 'Berhasil', resp.message || 'Data master barang berhasil disimpan.');
                    loadList(currentSearch, currentKelompokBarang);
                },
                error: function(xhr) {
                    let message = 'Terjadi kesalahan pada server.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    notify('error', 'Gagal', message);
                }
            });
        });

        function loadChangeLogs(recordId) {
            const url = "<?= base_url('master_barang/logs') ?>" + (recordId > 0 ? ("?record_id=" + recordId + "&limit=30") : "?limit=30");
            $('#modalRiwayatMasterBarangTitle').html('<i class="fas fa-history mr-1"></i> ' + (recordId > 0 ? 'Riwayat Perubahan Barang Terpilih' : 'Riwayat Perubahan Master Barang'));
            $('#riwayatMasterBarangBody').html('<tr><td colspan="7" class="text-center text-muted py-3">Memuat log perubahan...</td></tr>');
            $('#modalRiwayatMasterBarang').modal('show');

            $.getJSON(url, function(resp) {
                const rows = (resp && resp.status && Array.isArray(resp.data)) ? resp.data : [];
                if (!rows.length) {
                    $('#riwayatMasterBarangBody').html('<tr><td colspan="7" class="text-center text-muted py-3">Belum ada log perubahan tercatat.</td></tr>');
                    return;
                }
                const html = rows.map(function(log) {
                    const actionBadge = log.action === 'CREATE'
                        ? '<span class="badge badge-success">CREATE</span>'
                        : (log.action === 'UPDATE' ? '<span class="badge badge-warning">UPDATE</span>' : '<span class="badge badge-danger">DELETE</span>');
                    const sourceBadge = log.source === 'API'
                        ? '<span class="badge badge-primary">API</span>'
                        : '<span class="badge badge-secondary">WEB</span>';
                    const fieldsText = Array.isArray(log.changed_fields) && log.changed_fields.length
                        ? log.changed_fields.slice(0, 8).map(escapeHtml).join(', ') + (log.changed_fields.length > 8 ? ' (+' + (log.changed_fields.length - 8) + ' lagi)' : '')
                        : '-';
                    return '<tr>'
                        + '<td><small>' + escapeHtml(log.created_at || '-') + '</small></td>'
                        + '<td>' + actionBadge + '</td>'
                        + '<td>' + sourceBadge + '</td>'
                        + '<td><code>' + escapeHtml(log.record_code || '-') + '</code></td>'
                        + '<td>' + escapeHtml(log.record_name || '-') + '</td>'
                        + '<td><div>' + escapeHtml(log.actor_name || '-') + '</div><small class="text-muted">' + escapeHtml(log.ip_address || '') + '</small></td>'
                        + '<td><small>' + fieldsText + '</small>' + (log.note ? '<div class="text-muted"><small>' + escapeHtml(log.note) + '</small></div>' : '') + '</td>'
                        + '</tr>';
                }).join('');
                $('#riwayatMasterBarangBody').html(html);
            }).fail(function() {
                $('#riwayatMasterBarangBody').html('<tr><td colspan="7" class="text-center text-danger py-3">Gagal memuat log perubahan.</td></tr>');
            });
        }

        $('#btnRiwayatMasterBarang').on('click', function() {
            loadChangeLogs(0);
        });

        $('#btnRiwayatItemMasterBarang').on('click', function() {
            if (currentId > 0) {
                loadChangeLogs(currentId);
            }
        });

        function buildExportQueryString() {
            const params = new URLSearchParams();
            if (currentSearch) {
                params.set('search', currentSearch);
            }
            if (currentKelompokBarang) {
                params.set('kelompok_barang', currentKelompokBarang);
            }
            const qs = params.toString();
            return qs ? ('?' + qs) : '';
        }

        $('#btnExportExcelMasterBarang').on('click', function(e) {
            e.preventDefault();
            window.location.href = "<?= base_url('master_barang/export-excel') ?>" + buildExportQueryString();
        });

        $('#btnExportExcelDetailMasterBarang').on('click', function(e) {
            e.preventDefault();
            const query = buildExportQueryString();
            window.location.href = "<?= base_url('master_barang/export-excel') ?>" + query + (query ? '&' : '?') + 'detail=1';
        });

        $('#btnExportCsvMasterBarang').on('click', function(e) {
            e.preventDefault();
            window.location.href = "<?= base_url('master_barang/export-csv') ?>" + buildExportQueryString();
        });

        $('#btnImportCsvMasterBarang').on('click', function() {
            $('#formImportCsvMasterBarang')[0].reset();
            $('#importCsvMode').val('update');
            $('#importCsvIgnoreEmpty').prop('checked', true);
            $('#importCsvCreateWarning').addClass('d-none');
            $('#btnSubmitImportCsv').html('<i class="fas fa-upload mr-1"></i> Proses Import &amp; Update');
            $('#importCsvResultBox').addClass('d-none');
            $('#importCsvErrorList').addClass('d-none').empty();
            $('#modalImportCsvMasterBarang').modal('show');
        });

        $('#importCsvMode').on('change', function() {
            const isCreate = $(this).val() === 'create';
            $('#importCsvCreateWarning').toggleClass('d-none', !isCreate);
            $('#btnSubmitImportCsv').html(isCreate
                ? '<i class="fas fa-upload mr-1"></i> Proses Import &amp; Tambah'
                : '<i class="fas fa-upload mr-1"></i> Proses Import &amp; Update');
        });

        $('#formImportCsvMasterBarang').on('submit', function(e) {
            e.preventDefault();
            const fileInput = $('#importCsvFile')[0];
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                notify('warning', 'Perhatian', 'Silakan pilih file CSV terlebih dahulu.');
                return;
            }

            const formData = new FormData();
            formData.append('file_csv', fileInput.files[0]);
            formData.append('ignore_empty', $('#importCsvIgnoreEmpty').is(':checked') ? '1' : '0');
            formData.append('mode', $('#importCsvMode').val() || 'update');

            const $btn = $('#btnSubmitImportCsv');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');
            $('#importCsvResultBox').addClass('d-none');
            $('#importCsvErrorList').addClass('d-none').empty();

            $.ajax({
                url: "<?= base_url('master_barang/import-csv') ?>",
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(resp) {
                    const ok = !!(resp && resp.status);
                    const msg = (resp && resp.message) ? resp.message : 'Proses selesai.';
                    $('#importCsvResultBox').removeClass('d-none');
                    $('#importCsvResultAlert')
                        .removeClass('alert-success alert-danger alert-warning')
                        .addClass(ok ? (resp.summary && resp.summary.failed > 0 ? 'alert-warning' : 'alert-success') : 'alert-danger')
                        .html('<strong>' + escapeHtml(msg) + '</strong>');

                    if (resp && Array.isArray(resp.errors) && resp.errors.length) {
                        const errHtml = '<ul class="mb-0 pl-3">' + resp.errors.map(function(err) {
                            return '<li class="text-danger">' + escapeHtml(err) + '</li>';
                        }).join('') + '</ul>';
                        $('#importCsvErrorList').html(errHtml).removeClass('d-none');
                    }

                    if (ok && resp.summary && ((resp.summary.updated || 0) > 0 || (resp.summary.inserted || 0) > 0)) {
                        notify('success', 'Berhasil', msg);
                        loadList(currentSearch, currentKelompokBarang);
                    } else if (!ok) {
                        notify('error', 'Gagal', msg);
                    } else {
                        notify('info', 'Informasi', msg);
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html(originalHtml);
                    let message = 'Terjadi kesalahan saat mengunggah atau memproses file Master Barang.';
                    if (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.html_message)) {
                        message = xhr.responseJSON.message || xhr.responseJSON.html_message;
                    } else if (xhr.responseText) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            message = response.message || response.html_message || message;
                        } catch (e) {
                            if (xhr.status) {
                                message += ' (HTTP ' + xhr.status + ').';
                            }
                        }
                    }
                    notify('error', 'Import Master Barang Gagal', message);
                }
            });
        });

        setFormReadOnlyState();
        resetKodeAkunDefaults();

        const urlParams = new URLSearchParams(window.location.search);
        const initialKode = (urlParams.get('kode') || urlParams.get('search') || '').trim();
        if (initialKode) {
            currentSearch = initialKode;
            $('#masterBarangSearch').val(initialKode);
        }
        loadList(currentSearch, '');
    });
</script>
