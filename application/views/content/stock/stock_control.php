<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="Karisma" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <style>
        .stock-page .info-box{min-height:104px;border:1px solid #e5e7eb;background:#fff;box-shadow:none}
        .stock-page .info-box.is-active{border-color:#28a745;box-shadow:0 0 0 2px rgba(40,167,69,.12)}
        .stock-page .info-box-icon{width:58px;font-size:20px}
        .stock-page .info-box-text{font-weight:700;color:#1f2937;white-space:normal}
        .stock-page .stock-card-meta{display:block;color:#6b7280;font-size:12px;line-height:1.35}
        .stock-page .stock-toolbar{display:flex;gap:10px;align-items:flex-end;justify-content:space-between;flex-wrap:wrap}
        .stock-page .stock-search{max-width:420px;width:100%}
        .stock-page .stock-table th{white-space:nowrap}
        .stock-page .stock-table td{vertical-align:middle}
        .stock-page .stock-code{font-weight:700;color:#111827}
        .stock-page .pagination-info{font-size:13px;color:#6b7280}
        .stock-page .btn-icon{width:34px;height:31px;display:inline-flex;align-items:center;justify-content:center}
    </style>

    <div class="content-wrapper stock-page">
        <section class="content pt-3">
            <div class="container-fluid">
                <div class="mb-2 d-flex justify-content-between align-items-center">
                    <div>
                        <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary mr-1" title="Home">
                            <i class="fas fa-home"></i>
                        </a>
                        <a href="<?= base_url('stock/buffer') ?>" class="btn btn-warning font-weight-bold" title="Buffer Stock & Restock Warning">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Buffer Stock Control
                        </a>
                        <button type="button" class="btn btn-success font-weight-bold" data-toggle="modal" data-target="#modalImportStock">
                            <i class="fas fa-file-import mr-1"></i> Import / Update Stock
                        </button>
                    </div>
                </div>


                <input type="hidden" id="filter-gudang" value="">

                <div class="row" id="gudang-cards">
                    <?php foreach (($gudang_summary ?? []) as $g): ?>
                        <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12">
                            <button type="button" class="info-box btn btn-block text-left p-0 btn-gudang-card"
                                    data-gudang="<?= htmlspecialchars((string)$g['gudang_id'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="info-box-icon bg-primary"><i class="fas fa-warehouse"></i></span>
                                <span class="info-box-content">
                                    <span class="info-box-text"><?= htmlspecialchars($g['nama_gudang'] ?: ('Gudang ' . $g['gudang_id'])) ?></span>
                                    <span class="info-box-number"><?= number_format((float)$g['qty_on_hand'], 0, ',', '.') ?> pcs</span>
                                    <span class="stock-card-meta">
                                        <?= htmlspecialchars($g['tipe_gudang'] ?: '-') ?> |
                                        SKU <?= number_format((int)$g['total_sku'], 0, ',', '.') ?> |
                                        Lot <?= number_format((int)$g['total_batch'], 0, ',', '.') ?> |
                                        Expired <?= number_format((int)$g['expired_batch'], 0, ',', '.') ?>
                                    </span>
                                </span>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div class="stock-toolbar">
                            <div>
                                <h5 class="mb-1 font-weight-bold">List Stock Barang</h5>
                                <div class="text-muted small" id="selected-gudang-label">Semua data gudang</div>
                            </div>
                            <div class="stock-search">
                                <label class="mb-1" for="filter-search">Pencarian Barang</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="filter-search" placeholder="Nama barang atau kode barang">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="btn-reset-search" title="Reset pencarian">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-striped stock-table">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Kode Barang</th>
                                        <th>Nama Barang</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-right">Qty Box</th>
                                        <th class="text-right">Qty Pcs</th>
                                        <th class="text-center">#</th>
                                    </tr>
                                </thead>
                                <tbody id="items-body"></tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap mt-2">
                            <div class="pagination-info" id="pagination-info">Memuat data...</div>
                            <div class="btn-group" role="group" aria-label="Pagination stock">
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-prev-page">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm disabled" id="page-label">1</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-next-page">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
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
    <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<div class="modal fade" id="modalImportStock" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-file-import mr-2"></i>Import / Update Stock Gudang</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Impor saldo awal menerima CSV atau Excel. Mode tambah, update, dan sinkronkan menerima CSV. Update menetapkan saldo akhir dan mencatat selisih sebagai <strong>ADJIN</strong> atau <strong>ADJOUT</strong> pada ledger.</p>
                <a class="btn btn-outline-primary btn-sm mb-3" id="stock-import-template" href="<?= base_url('stock/import/template') ?>"><i class="fas fa-download mr-1"></i>Unduh Template CSV</a>
                <div class="form-group">
                    <label for="stock-import-mode">Mode impor</label>
                    <select class="form-control" id="stock-import-mode">
                        <option value="sync" selected>Sinkronkan (update yang sudah ada dan tambah yang belum ada)</option>
                        <option value="add">Tambah data baru (hanya kombinasi stok yang belum ada)</option>
                        <option value="update">Update stok yang sudah ada (hanya kombinasi stok yang sudah terdaftar)</option>
                        <option value="opening">Saldo awal cut-over (qty + nilai persediaan)</option>
                    </select>
                    <small class="form-text text-muted">Kombinasi ditentukan dari kode barang, gudang, nomor lot, dan tanggal expired.</small>
                </div>
                <div class="form-group d-none" id="stock-opening-cutoff-wrap">
                    <label for="stock-opening-cutoff">Tanggal saldo per</label>
                    <input type="date" class="form-control" id="stock-opening-cutoff" value="2026-12-31">
                    <small class="form-text text-muted">Tanggal harus satu hari sebelum transaksi pertama di sistem baru.</small>
                </div>
                <div class="form-group">
                    <label for="stock-import-file" id="stock-import-file-label">File CSV (maksimal 10 MB dan 5.000 baris)</label>
                    <input type="file" class="form-control-file" id="stock-import-file" accept=".csv,text/csv">
                    <small class="form-text text-muted" id="stock-import-help">Format batch: id, kd_barang, gudang_id, no_lot, expired_date, qty_on_hand, qty_reserved, created_at, update_at. Pencocokan memakai kode barang, gudang, lot, dan expired; kolom id dan qty_reserved pada file hanya informasi. Reservasi dihitung dari SO yang belum selesai.</small>
                </div>
                <div id="stock-import-result" class="mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-outline-primary" id="btn-preview-stock-import"><i class="fas fa-search mr-1"></i>Validasi / Pratinjau</button>
                <button type="button" class="btn btn-success" id="btn-apply-stock-import" disabled><i class="fas fa-check mr-1"></i>Terapkan Data</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var STOCK_URL = '<?= base_url('stock') ?>';
    var gudangRows = <?= json_encode(array_values($gudang_summary ?? []), JSON_UNESCAPED_UNICODE) ?>;
    var searchTimer = null;
    var requestToken = 0;
    var page = 1;
    var perPage = 15;

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function num(v) {
        var n = parseFloat(v || 0);
        return n.toLocaleString('id-ID', {maximumFractionDigits: 0});
    }

    function selectedGudang() {
        return document.getElementById('filter-gudang').value || '';
    }

    function selectedGudangName() {
        var id = selectedGudang();
        if (!id) return 'Semua data gudang';
        var found = gudangRows.find(function(g) { return String(g.gudang_id || '') === String(id); });
        return found ? found.nama_gudang : 'Gudang ' + id;
    }

    function itemUrl(kdBarang) {
        var url = STOCK_URL + '/detail?kd_barang=' + encodeURIComponent(kdBarang || '');
        var gdg = selectedGudang();
        return gdg ? url + '&gudang_id=' + encodeURIComponent(gdg) : url;
    }

    function filters(extra) {
        var q = [];
        var gdg = selectedGudang();
        var search = document.getElementById('filter-search').value;
        if (gdg) q.push('gudang_id=' + encodeURIComponent(gdg));
        if (search) q.push('search=' + encodeURIComponent(search));
        if (extra) {
            Object.keys(extra).forEach(function(k) {
                if (extra[k] !== null && extra[k] !== undefined && extra[k] !== '') {
                    q.push(encodeURIComponent(k) + '=' + encodeURIComponent(extra[k]));
                }
            });
        }
        return q.length ? '?' + q.join('&') : '';
    }

    function fetchJson(path, extra) {
        return fetch(STOCK_URL + path + filters(extra))
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(res) {
                if (res.status !== 'ok') throw new Error(res.message || 'Server error');
                return res.data;
            });
    }

    function totals(rows) {
        return rows.reduce(function(acc, r) {
            acc.total_sku += parseInt(r.total_sku || 0, 10);
            acc.total_batch += parseInt(r.total_batch || 0, 10);
            acc.qty_on_hand += parseFloat(r.qty_on_hand || 0);
            acc.expired_batch += parseInt(r.expired_batch || 0, 10);
            return acc;
        }, {total_sku: 0, total_batch: 0, qty_on_hand: 0, expired_batch: 0});
    }

    function gudangCard(g) {
        var selected = String(g.gudang_id || '') === String(selectedGudang());
        var icon = g.gudang_id === '' ? 'fa-boxes' : (String(g.tipe_gudang || '').toUpperCase() === 'EXPIRED' ? 'fa-calendar-times' : 'fa-warehouse');
        var color = selected ? 'bg-success' : (String(g.tipe_gudang || '').toUpperCase() === 'EXPIRED' ? 'bg-danger' : 'bg-primary');
        return '<div class="col-xl-3 col-lg-4 col-md-6 col-sm-12">'
            + '<button type="button" class="info-box btn btn-block text-left p-0 btn-gudang-card' + (selected ? ' is-active' : '') + '" data-gudang="' + esc(g.gudang_id || '') + '">'
            + '<span class="info-box-icon ' + color + '"><i class="fas ' + icon + '"></i></span>'
            + '<span class="info-box-content">'
            + '<span class="info-box-text">' + esc(g.nama_gudang || 'Semua Data Gudang') + '</span>'
            + '<span class="info-box-number">' + num(g.qty_on_hand) + ' pcs</span>'
            + '<span class="stock-card-meta">' + esc(g.tipe_gudang || 'ALL') + ' | SKU ' + num(g.total_sku) + ' | Lot ' + num(g.total_batch) + ' | Expired ' + num(g.expired_batch) + '</span>'
            + '</span></button></div>';
    }

    function renderGudangs(rows) {
        gudangRows = rows || [];
        var total = totals(gudangRows);
        total.gudang_id = '';
        total.nama_gudang = 'Semua Data Gudang';
        total.tipe_gudang = 'ALL';

        document.getElementById('gudang-cards').innerHTML = [gudangCard(total)]
            .concat(gudangRows.map(gudangCard))
            .join('');
        document.getElementById('selected-gudang-label').textContent = selectedGudangName();
    }

    function setLoading() {
        document.getElementById('items-body').innerHTML = '<tr><td colspan="6" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-1"></i>Memuat...</td></tr>';
    }

    function renderError(err) {
        document.getElementById('items-body').innerHTML = '<tr><td colspan="6" class="text-center text-danger py-3"><i class="fas fa-exclamation-triangle mr-1"></i>' + esc(err.message || err) + '</td></tr>';
        document.getElementById('pagination-info').textContent = 'Gagal memuat data.';
    }

    function renderItems(payload) {
        var rows = payload.rows || [];
        var pg = payload.pagination || {page: 1, total_pages: 1, total_rows: 0, per_page: perPage};
        if (!rows.length) {
            document.getElementById('items-body').innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data.</td></tr>';
        } else {
            document.getElementById('items-body').innerHTML = rows.map(function(r) {
                return '<tr>'
                    + '<td><span class="stock-code">' + esc(r.kd_barang) + '</span></td>'
                    + '<td>' + esc(r.nama_barang || '-') + '</td>'
                    + '<td class="text-right font-weight-bold">' + num(r.qty) + '</td>'
                    + '<td class="text-right">' + num(r.qty_box) + '</td>'
                    + '<td class="text-right">' + num(r.qty_pcs) + '</td>'
                    + '<td class="text-center"><a href="' + esc(itemUrl(r.kd_barang)) + '" class="btn btn-info btn-sm btn-icon" title="Detail barang"><i class="fas fa-eye"></i></a></td>'
                    + '</tr>';
            }).join('');
        }

        page = parseInt(pg.page || 1, 10);
        document.getElementById('page-label').textContent = page + ' / ' + Math.max(1, parseInt(pg.total_pages || 1, 10));
        document.getElementById('pagination-info').textContent = num(pg.total_rows) + ' data, menampilkan ' + num(rows.length) + ' data per halaman.';
        document.getElementById('btn-prev-page').disabled = page <= 1;
        document.getElementById('btn-next-page').disabled = page >= parseInt(pg.total_pages || 1, 10);
    }

    function loadItems() {
        var token = ++requestToken;
        setLoading();
        fetchJson('/items', {page: page, per_page: perPage})
            .then(function(payload) {
                if (token === requestToken) renderItems(payload);
            })
            .catch(renderError);
    }

    function refreshGudangs() {
        fetchJson('/gudangs')
            .then(renderGudangs)
            .catch(function() { renderGudangs(gudangRows); });
    }

    function submitStockImport(apply) {
        var input = document.getElementById('stock-import-file');
        var result = document.getElementById('stock-import-result');
        var applyButton = document.getElementById('btn-apply-stock-import');
        if (!input.files || !input.files.length) {
            result.innerHTML = '<div class="alert alert-warning mb-0">Pilih file CSV terlebih dahulu.</div>';
            applyButton.disabled = true;
            return;
        }
        var formData = new FormData();
        formData.append('file', input.files[0]);
        formData.append('apply', apply ? '1' : '0');
        formData.append('mode', document.getElementById('stock-import-mode').value);
        var openingMode = document.getElementById('stock-import-mode').value === 'opening';
        var endpoint = openingMode ? '/opening/import' : '/import';
        if (openingMode) formData.append('cutoff_date', document.getElementById('stock-opening-cutoff').value);
        result.innerHTML = '<div class="text-info"><i class="fas fa-spinner fa-spin mr-1"></i>' + (apply ? 'Menerapkan data...' : 'Memvalidasi file...') + '</div>';
        applyButton.disabled = true;

        fetch(STOCK_URL + endpoint, {method: 'POST', body: formData})
            .then(function(response) { return response.json().then(function(data) { if (!response.ok) throw new Error(data.message || 'Permintaan gagal.'); return data; }); })
            .then(function(data) {
                if (data.status !== 'ok') throw new Error(data.message || 'Impor gagal.');
                if (data.apply) {
                    var applyHtml = '<div class="alert alert-success">' + esc(data.message) + ' Referensi: <strong>' + esc(data.reference) + '</strong>. Baris diproses: ' + num(data.total_updated) + '.';
                    if (data.total_skipped) applyHtml += ' Baris dilewati: ' + num(data.total_skipped) + '.';
                    applyHtml += '</div>';
                    if (data.errors && data.errors.length) {
                        applyHtml += '<div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Baris dilewati</th><th>Kode Barang</th><th>Masalah</th></tr></thead><tbody>'
                            + data.errors.map(function(row) { return '<tr><td>' + esc(row.baris) + '</td><td>' + esc(row.kd_barang || '-') + '</td><td>' + esc(row.pesan) + '</td></tr>'; }).join('') + '</tbody></table></div>';
                    }
                    result.innerHTML = applyHtml;
                    input.value = '';
                    reloadFirstPage();
                    return;
                }
                var html = '<div class="alert ' + (data.errors && data.errors.length ? 'alert-danger' : 'alert-success') + '">' + esc(data.message) + ' Baris valid: <strong>' + num(data.total_valid) + '</strong>.</div>';
                if (data.errors && data.errors.length) {
                    html += '<div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Baris</th><th>Kode Barang</th><th>Masalah</th></tr></thead><tbody>'
                        + data.errors.map(function(row) { return '<tr><td>' + esc(row.baris) + '</td><td>' + esc(row.kd_barang || '-') + '</td><td>' + esc(row.pesan) + '</td></tr>'; }).join('') + '</tbody></table></div>';
                }
                if (data.rows && data.rows.length) {
                    var openingPreview = document.getElementById('stock-import-mode').value === 'opening';
                    html += '<div class="table-responsive"><table class="table table-sm table-striped"><thead><tr><th>Baris</th><th>Kode</th><th>Gudang</th><th>Lot</th><th>Expired</th><th class="text-right">Qty</th>' + (openingPreview ? '<th class="text-right">Nilai persediaan</th><th class="text-right">HPP satuan</th>' : '') + '</tr></thead><tbody>'
                            + data.rows.map(function(row) { return '<tr><td>' + esc(row.line) + '</td><td>' + esc(row.kd_barang) + '</td><td>' + esc(row.gudang_id) + '</td><td>' + esc(row.no_lot) + '</td><td>' + esc(row.expired_date) + '</td><td class="text-right">' + num(row.qty_on_hand) + '</td>' + (openingPreview ? '<td class="text-right">' + num(row.inventory_value) + '</td><td class="text-right">' + num(row.unit_cost) + '</td>' : '') + '</tr>'; }).join('') + '</tbody></table></div>';
                    if (data.total_valid > data.rows.length) html += '<div class="small text-muted">Menampilkan 100 baris pertama dari ' + num(data.total_valid) + '.</div>';
                }
                result.innerHTML = html;
                applyButton.disabled = !data.total_valid;
            })
            .catch(function(error) {
                result.innerHTML = '<div class="alert alert-danger mb-0">' + esc(error.message || error) + '</div>';
                applyButton.disabled = true;
            });
    }

    function reloadFirstPage() {
        page = 1;
        refreshGudangs();
        loadItems();
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderGudangs(gudangRows);

        document.getElementById('gudang-cards').addEventListener('click', function(e) {
            var btn = e.target.closest('.btn-gudang-card');
            if (!btn) return;
            document.getElementById('filter-gudang').value = btn.dataset.gudang || '';
            reloadFirstPage();
        });

        document.getElementById('filter-search').addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                page = 1;
                loadItems();
            }, 350);
        });

        document.getElementById('btn-reset-search').addEventListener('click', function() {
            document.getElementById('filter-search').value = '';
            page = 1;
            loadItems();
        });

        document.getElementById('btn-prev-page').addEventListener('click', function() {
            if (page <= 1) return;
            page -= 1;
            loadItems();
        });

        document.getElementById('btn-next-page').addEventListener('click', function() {
            page += 1;
            loadItems();
        });

        document.getElementById('btn-preview-stock-import').addEventListener('click', function() { submitStockImport(false); });
        document.getElementById('btn-apply-stock-import').addEventListener('click', function() { submitStockImport(true); });
        document.getElementById('stock-import-file').addEventListener('change', function() {
            document.getElementById('stock-import-result').innerHTML = '';
            document.getElementById('btn-apply-stock-import').disabled = true;
        });
        document.getElementById('stock-import-mode').addEventListener('change', function() {
            document.getElementById('stock-import-result').innerHTML = '';
            document.getElementById('btn-apply-stock-import').disabled = true;
            var opening = this.value === 'opening';
            document.getElementById('stock-opening-cutoff-wrap').classList.toggle('d-none', !opening);
            document.getElementById('stock-import-template').href = opening ? '<?= base_url('stock/opening/template') ?>' : '<?= base_url('stock/import/template') ?>';
            document.getElementById('stock-import-file-label').textContent = opening ? 'File CSV atau Excel (.xlsx/.xls, maksimal 10 MB dan 5.000 baris)' : 'File CSV (maksimal 10 MB dan 5.000 baris)';
            document.getElementById('stock-import-file').accept = opening ? '.csv,.xlsx,.xls,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel' : '.csv,text/csv';
            document.getElementById('stock-import-help').textContent = opening
                ? 'Header saldo awal: kd_barang, gudang_id, no_lot, expired_date, qty_on_hand, unit_cost, inventory_value. Isi HPP satuan dan total nilai persediaan; qty × HPP satuan harus sama dengan nilai persediaan. Tanggal expired menerima format YYYY-MM-DD atau DD/MM/YYYY. Mode ini hanya dapat diterapkan saat batch dan ledger stok kosong.'
                : 'Format batch: id, kd_barang, gudang_id, no_lot, expired_date, qty_on_hand, qty_reserved, created_at, update_at. Kolom id dan qty_reserved pada file hanya informasi; reservasi dihitung dari SO yang belum selesai.';
        });

        loadItems();
    });
})();
</script>
