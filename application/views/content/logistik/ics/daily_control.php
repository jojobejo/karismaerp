<style>
  .ics-dc-wrapper {
    background: #f4f6f9;
    min-height: calc(100vh - 110px);
    padding-bottom: 40px;
  }
  .ics-dc-hero {
    background: linear-gradient(135deg, #0f766e 0%, #0d9488 55%, #14b8a6 100%);
    color: #fff;
    border-radius: 14px;
    padding: 20px 24px;
    box-shadow: 0 10px 25px rgba(13, 148, 136, 0.18);
    margin-bottom: 18px;
  }
  .ics-dc-hero h2 {
    font-weight: 700;
    margin: 0;
    font-size: 1.5rem;
    letter-spacing: -0.01em;
  }
  .ics-dc-hero p {
    margin: 4px 0 0;
    opacity: 0.9;
    font-size: 0.88rem;
  }
  .ics-kpi-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 18px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    height: 100%;
  }
  .ics-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
  }
  .ics-kpi-label {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #6b7280;
    font-weight: 600;
  }
  .ics-kpi-value {
    font-size: 1.75rem;
    font-weight: 700;
    color: #111827;
    line-height: 1.2;
    margin-top: 4px;
  }
  .ics-kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
  }
  .ics-progress-card {
    background: #fff;
    border-radius: 12px;
    padding: 14px 18px;
    border: 1px solid #e5e7eb;
    margin-bottom: 18px;
  }
  .ics-filter-pills .btn {
    border-radius: 999px;
    font-weight: 600;
    font-size: 0.84rem;
    padding: 6px 14px;
    margin-right: 6px;
    margin-bottom: 6px;
  }
  .ics-filter-pills .btn.active {
    background-color: #0f766e;
    border-color: #0f766e;
    color: #fff;
  }
  .ics-table-card {
    background: #fff;
    border-radius: 12px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    padding: 12px;
  }
  .ics-table-card .dataTables_wrapper .row:first-child {
    margin-bottom: 8px;
  }
  .ics-table-card .dataTables_wrapper .row:last-child {
    margin-top: 10px;
  }
  .ics-table thead th {
    background: #1e293b;
    color: #f8fafc;
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    border: none;
    vertical-align: middle;
    white-space: nowrap;
  }
  .ics-table tbody tr {
    transition: background-color 0.15s ease;
  }
  .ics-table tbody tr.row-selisih {
    background-color: #fef2f2;
  }
  .ics-table tbody tr.row-klop {
    background-color: #f0fdf4;
  }
  .ics-qty-input {
    width: 105px;
    font-weight: 700;
    text-align: right;
    margin: 0 auto;
  }
  .ics-note-input {
    min-width: 165px;
    font-size: 0.84rem;
  }
  .ics-icon-btn {
    width: 28px;
    height: 28px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
  }
  .badge-jenis {
    font-size: 0.72rem;
    padding: 4px 8px;
    border-radius: 6px;
    font-weight: 700;
  }
  .ics-autocomplete-list {
    position: absolute;
    z-index: 1060;
    width: 100%;
    max-height: 220px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #d1d5db;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    display: none;
  }
  .ics-autocomplete-item {
    padding: 8px 12px;
    cursor: pointer;
    border-bottom: 1px solid #f3f4f6;
    font-size: 0.86rem;
  }
  .ics-autocomplete-item:hover {
    background: #f0fdfa;
  }
  .ics-mode-switch-bar {
    background: rgba(15, 23, 42, 0.22);
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 10px;
    padding: 8px 12px;
  }
  .ics-mode-btn {
    border-radius: 8px !important;
    font-weight: 600;
    font-size: 0.8rem;
    padding: 5px 12px;
    transition: all 0.15s ease;
  }
  .ics-mode-btn.active {
    background: #ffffff !important;
    color: #0f766e !important;
    border-color: #ffffff !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.18);
  }
</style>

<body class="hold-transition sidebar-mini sidebar-collapse">
  <div class="wrapper">
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <div class="content-wrapper ics-dc-wrapper">
      <section class="content pt-3">
        <div class="container-fluid">

          <!-- Hero Header & Kontrol Sesi + Setting Rentang Jam -->
          <div class="ics-dc-hero">
            <div class="row align-items-center">
              <div class="col-lg-4 mb-2 mb-lg-0">
                <div class="d-flex align-items-center">
                  <div class="mr-3">
                    <i class="fas fa-clipboard-check fa-2x"></i>
                  </div>
                  <div>
                    <h2>ICS Daily Control</h2>
                    <p id="heroSubtitle">Rekonsiliasi Real-Time Stock Qty vs Transaksi Hari Ini (rentang jam setting) vs Stock Fisik Gudang</p>
                  </div>
                </div>
              </div>
              <div class="col-lg-8">
                <div class="row align-items-end justify-content-lg-end">
                  <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <label class="small font-weight-bold mb-1 text-white">Tanggal</label>
                    <input type="date" id="dcTanggal" class="form-control form-control-sm" value="<?= html_escape($default_tanggal) ?>">
                  </div>
                  <div class="col-6 col-md-3 mb-2 mb-md-0">
                    <label class="small font-weight-bold mb-1 text-white">Gudang</label>
                    <select id="dcGudang" class="form-control form-control-sm">
                      <option value="0" <?= ((int) $default_gudang_id === 0) ? 'selected' : '' ?>>All Gudang (Semua Gudang)</option>
                      <?php if (!empty($gudang_list)) : ?>
                        <?php foreach ($gudang_list as $g) : ?>
                          <option value="<?= (int) $g['id_gudang'] ?>" <?= ((int) $g['id_gudang'] === (int) $default_gudang_id) ? 'selected' : '' ?>>
                            <?= html_escape($g['nama_gudang']) ?> (<?= html_escape($g['tipe']) ?>)
                          </option>
                        <?php endforeach; ?>
                      <?php else : ?>
                        <option value="1">Gudang Utama</option>
                      <?php endif; ?>
                    </select>
                  </div>
                  <div class="col-8 col-md-4 mb-2 mb-md-0">
                    <label class="small font-weight-bold mb-1 text-white d-flex align-items-center justify-content-between">
                      <span>Aturan Jam Transaksi</span>
                    </label>
                    <div class="input-group input-group-sm">
                      <input type="time" id="dcJamMulai" class="form-control" value="07:00" title="Jam Mulai">
                      <div class="input-group-prepend input-group-append">
                        <span class="input-group-text bg-white border-0 px-1 font-weight-bold text-dark">-</span>
                      </div>
                      <input type="time" id="dcJamSelesai" class="form-control" value="16:00" title="Jam Selesai">
                      <div class="input-group-append">
                        <button type="button" id="btnSaveTimeWindow" class="btn btn-warning font-weight-bold" title="Terapkan aturan rentang jam transaksi">
                          <i class="fas fa-clock"></i> Set
                        </button>
                      </div>
                    </div>
                  </div>
                  <div class="col-4 col-md-auto text-right">
                    <span id="dcSessionBadge" class="badge badge-light px-3 py-2 font-weight-bold" style="font-size: 0.85rem;">
                      MEMUAT...
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Baris Tombol Aksi Utama (Terpisah) -->
            <div class="row mt-3 pt-2" style="border-top: 1px solid rgba(255,255,255,0.2);">
              <div class="col-12 d-flex flex-wrap align-items-center justify-content-between">
                <div class="d-flex flex-wrap align-items-center">
                  <button type="button" id="btnSyncErp" class="btn btn-light btn-sm font-weight-bold mr-2 mb-1">
                    <i class="fas fa-sync-alt text-teal mr-1"></i> Tarik / Sync Transaksi ERP
                  </button>
                  <button type="button" id="btnOpenErpTrxModal" class="btn btn-primary btn-sm font-weight-bold mr-2 mb-1 d-none" aria-hidden="true">
                    <i class="fas fa-flask mr-1"></i> Input Transaksi ERP (Testing)
                  </button>
                  <button type="button" id="btnSeedErpSample" class="btn btn-success btn-sm font-weight-bold mr-2 mb-1 d-none" aria-hidden="true">
                    <i class="fas fa-magic mr-1"></i> <span id="btnSeedErpSampleLabel">Generate 5 Sample Hari Ini</span>
                  </button>
                  <button type="button" id="btnClearErpSample" class="btn btn-danger btn-sm font-weight-bold mr-2 mb-1 d-none" aria-hidden="true" title="Hapus seluruh data sample testing (prefiks TEST-)">
                    <i class="fas fa-trash-alt mr-1"></i> Hapus Data Sample
                  </button>
                  <button type="button" id="btnOpenManualModal" class="btn btn-warning btn-sm font-weight-bold mr-2 mb-1 d-none" aria-hidden="true">
                    <i class="fas fa-plus-circle mr-1"></i> Input Transaksi Manual
                  </button>
                  <button type="button" id="btnOpenHistoryModal" class="btn btn-outline-light btn-sm font-weight-bold mr-2 mb-1">
                    <i class="fas fa-history mr-1"></i> Riwayat Sesi
                  </button>
                  <button type="button" id="btnOpenSessionLogs" class="btn btn-outline-light btn-sm font-weight-bold mr-2 mb-1">
                    <i class="fas fa-list-alt mr-1"></i> Log Audit
                  </button>
                </div>
                <div class="d-flex flex-wrap align-items-center">
                  <button type="button" id="btnCloseSession" class="btn btn-dark btn-sm font-weight-bold mb-1">
                    <i class="fas fa-lock mr-1"></i> Closing Harian
                  </button>
                  <?php if (!empty($can_approve)) : ?>
                    <button type="button" id="btnReopenSession" class="btn btn-danger btn-sm font-weight-bold mb-1 d-none">
                      <i class="fas fa-unlock mr-1"></i> Buka Kembali Sesi
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- Dashboard KPI Real-time -->
          <div class="row mb-3">
            <div class="col-6 col-lg-3 mb-2">
              <div class="ics-kpi-card d-flex align-items-center justify-content-between">
                <div>
                  <div class="ics-kpi-label">Total Item Stock</div>
                  <div class="ics-kpi-value" id="kpiTotal">0</div>
                  <div class="small text-muted mt-1">Ada transaksi (<span id="kpiWindowLabel">07:00-16:00</span>): <strong id="kpiWithTrx">0</strong></div>
                </div>
                <div class="ics-kpi-icon bg-light text-primary">
                  <i class="fas fa-cubes"></i>
                </div>
              </div>
            </div>
            <div class="col-6 col-lg-3 mb-2">
              <div class="ics-kpi-card d-flex align-items-center justify-content-between">
                <div>
                  <div class="ics-kpi-label">Sudah Dicek</div>
                  <div class="ics-kpi-value text-info" id="kpiDicek">0</div>
                  <div class="small text-muted mt-1">Belum dicek: <strong id="kpiBelum">0</strong> (<span id="kpiProgressPct">0%</span>)</div>
                </div>
                <div class="ics-kpi-icon" style="background:#e0f2fe; color:#0284c7;">
                  <i class="fas fa-tasks"></i>
                </div>
              </div>
            </div>
            <div class="col-6 col-lg-3 mb-2">
              <div class="ics-kpi-card d-flex align-items-center justify-content-between">
                <div>
                  <div class="ics-kpi-label">Status Klop</div>
                  <div class="ics-kpi-value text-success" id="kpiKlop">0</div>
                  <div class="small text-muted mt-1">Sudah dicek: <strong id="kpiKlopChecked">0</strong> &bull; Belum dicek: <strong id="kpiKlopUnchecked">0</strong> (<span id="kpiKlopPct">0%</span>)</div>
                </div>
                <div class="ics-kpi-icon" style="background:#dcfce7; color:#16a34a;">
                  <i class="fas fa-check-double"></i>
                </div>
              </div>
            </div>
            <div class="col-6 col-lg-3 mb-2">
              <div class="ics-kpi-card d-flex align-items-center justify-content-between">
                <div>
                  <div class="ics-kpi-label">Tidak Klop / Selisih</div>
                  <div class="ics-kpi-value text-danger" id="kpiSelisih">0</div>
                  <div class="small text-muted mt-1">Belum dicek: <strong id="kpiSelisihUnchecked">0</strong> &bull; Pending approval: <strong id="kpiPendingApproval">0</strong></div>
                </div>
                <div class="ics-kpi-icon" style="background:#fee2e2; color:#dc2626;">
                  <i class="fas fa-exclamation-triangle"></i>
                </div>
              </div>
            </div>
          </div>

          <!-- Progress Bar Harian -->
          <div class="ics-progress-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="small font-weight-bold text-secondary">
                <i class="fas fa-chart-line mr-1 text-teal"></i> Progress Pengecekan Stock Fisik Gudang
              </span>
              <span class="small font-weight-bold" id="progressSummaryLabel">0 / 0 item selesai dicek (0%)</span>
            </div>
            <div class="progress" style="height: 12px; border-radius: 999px; background: #e5e7eb;">
              <div id="barKlop" class="progress-bar bg-success" role="progressbar" style="width: 0%" title="Klop"></div>
              <div id="barSelisih" class="progress-bar bg-danger" role="progressbar" style="width: 0%" title="Selisih"></div>
            </div>
            <div class="d-flex justify-content-between mt-2 small text-muted" id="sessionClosingMeta">
              <span>Status sesi: <strong id="metaSessionStatus">OPEN</strong> &bull; Formula: <code>Belum Dicek &rarr; Selisih = Qty Transaksi</code> | <code>Sudah Dicek &rarr; Selisih = ICS - Stock Buku</code></span>
              <span id="metaClosedInfo"></span>
            </div>
          </div>

          <!-- Filter Cepat & Pencarian -->
          <div class="card mb-3" style="border-radius: 12px; border: 1px solid #e5e7eb;">
            <div class="card-body py-3">
              <div class="row align-items-center">
                <div class="col-lg-8 mb-2 mb-lg-0">
                  <div class="ics-filter-pills" id="scopeFilterPills">
                    <button type="button" class="btn btn-outline-secondary active" data-scope="ALL">
                      Keseluruhan Stock <span class="badge badge-light ml-1" id="cntAll">0</span>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-scope="WITH_TRX">
                      <i class="fas fa-exchange-alt text-teal mr-1"></i> <span id="scopeTrxLabel">Ada Transaksi H-1</span> <span class="badge badge-light ml-1" id="cntWithTrx">0</span>
                    </button>
                  </div>
                </div>
                <div class="col-lg-4">
                  <select id="filterStatusCek" class="form-control form-control-sm">
                    <option value="ALL">Semua Status</option>
                    <option value="TIDAK_KLOP">Tidak Klop / Ada Selisih (Sudah &amp; Belum Dicek)</option>
                    <option value="KLOP">Klop (Sudah &amp; Belum Dicek)</option>
                    <option value="BELUM_DICEK_SELISIH">Belum Dicek — Tidak Klop (Ada Selisih)</option>
                    <option value="SUDAH_DICEK_SELISIH">Sudah Dicek — Tidak Klop (Selisih Fisik)</option>
                    <option value="BELUM_DICEK">Belum Dicek (Semua)</option>
                    <option value="SUDAH_DICEK">Sudah Dicek (Semua)</option>
                  </select>
                </div>
              </div>
              <div class="row align-items-center mt-2 pt-2 border-top">
                <div class="col-12">
                  <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <small class="text-muted font-weight-bold mr-1"><i class="fas fa-filter mr-1"></i>Kategori Logistik:</small>
                    <div class="ics-filter-pills d-inline-flex flex-wrap" id="kategoriLogistikPills">
                      <button type="button" class="btn btn-outline-secondary btn-sm active" data-katlog="ALL">
                        Semua Kategori <span class="badge badge-light ml-1" id="cntKatAll">0</span>
                      </button>
                      <button type="button" class="btn btn-outline-success btn-sm" data-katlog="BENIH" title="Qty dijumlahkan per Expired Date &amp; No. Lot">
                        <i class="fas fa-seedling mr-1"></i> Benih <span class="badge badge-light ml-1" id="cntKatBenih">0</span>
                      </button>
                      <button type="button" class="btn btn-outline-primary btn-sm" data-katlog="OBAT_TANPA_LOT" title="Qty dijumlahkan per Expired Date sama (abaikan Lot berbeda)">
                        <i class="fas fa-flask mr-1"></i> Obat Tanpa Lot <span class="badge badge-light ml-1" id="cntKatObatTanpaLot">0</span>
                      </button>
                      <button type="button" class="btn btn-outline-info btn-sm" data-katlog="OBAT_DENGAN_LOT" title="Qty dijumlahkan per Expired Date &amp; No. Lot">
                        <i class="fas fa-vials mr-1"></i> Obat Dengan Lot <span class="badge badge-light ml-1" id="cntKatObatDenganLot">0</span>
                      </button>
                      <button type="button" class="btn btn-outline-warning btn-sm d-none" id="btnKatUnset" data-katlog="UNSET" title="Barang belum diklasifikasikan pada Master Barang">
                        <i class="fas fa-question-circle mr-1"></i> Belum Diset <span class="badge badge-light ml-1" id="cntKatUnset">0</span>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tabel Utama Rekonsiliasi Stock Buku vs Inputan ICS -->
          <div class="ics-table-card">
            <div class="table-responsive">
              <table class="table table-hover table-sm mb-0 ics-table" id="tableDailyControl">
                <thead>
                  <tr>
                    <th style="width: 40px;" class="text-center">#</th>
                    <th>Barang</th>
                    <th>Lot / Exp Date</th>
                    <th class="text-right">Stock Buku</th>
                    <th class="text-center" style="width: 130px;">ICS</th>
                    <th class="text-right">Selisih</th>
                    <th>Status &amp; Approval</th>
                    <th class="text-center" style="width: 130px;">Aksi</th>
                  </tr>
                </thead>
                <tbody id="tbodyDailyControl">
                  <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                      <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data stock buku &amp; kontrol ICS...
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </section>
    </div>

    <?php $this->load->view('partial/main/footer') ?>
  </div>

  <!-- Modal Detail Transaksi (No. Referensi, Jenis, Sumber, Waktu, Qty) -->
  <div class="modal fade" id="modalDetailTrx" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title"><i class="fas fa-list-ul mr-1"></i> Detail Transaksi Barang</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-light border mb-3" id="detailTrxHeaderInfo"></div>
          <div class="table-responsive" style="max-height: 420px;">
            <table class="table table-sm table-bordered table-striped mb-0">
              <thead class="thead-dark">
                <tr>
                  <th style="width: 40px;" class="text-center">#</th>
                  <th>Waktu</th>
                  <th>No. Referensi</th>
                  <th>Jenis Transaksi</th>
                  <th>Sumber</th>
                  <th class="text-right">Qty</th>
                  <th>Catatan</th>
                  <th class="text-center" style="width: 60px;">Aksi</th>
                </tr>
              </thead>
              <tbody id="tbodyDetailTrx"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Input Transaksi Manual -->
  <div class="modal fade" id="modalManualItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header bg-teal text-white">
          <h5 class="modal-title"><i class="fas fa-plus-circle mr-1"></i> Input Transaksi Manual ICS</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <form id="formManualItem">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-4 form-group">
                <label>Jenis Transaksi <span class="text-danger">*</span></label>
                <select name="jenis_transaksi" class="form-control" required>
                  <option value="MASUK">Barang Masuk (LPB)</option>
                  <option value="KELUAR">Barang Keluar (Penjualan/DO)</option>
                  <option value="RETUR_BELI">Retur Pembelian</option>
                  <option value="RETUR_JUAL">Retur Penjualan</option>
                </select>
              </div>
              <div class="col-md-5 form-group">
                <label>No. Referensi / Dokumen <span class="text-danger">*</span></label>
                <input type="text" name="no_referensi" class="form-control" placeholder="Contoh: SJ-MANUAL-001" required>
              </div>
              <div class="col-md-3 form-group">
                <label>Jam Transaksi</label>
                <input type="time" name="jam_transaksi" id="manualJamTrx" class="form-control" value="10:00">
              </div>
            </div>

            <div class="row">
              <div class="col-md-5 form-group position-relative">
                <label>Cari Barang (Kode / Nama) <span class="text-danger">*</span></label>
                <input type="text" id="manualBarangSearch" class="form-control" placeholder="Ketik minimal 2 huruf..." autocomplete="off">
                <div id="manualBarangDropdown" class="ics-autocomplete-list"></div>
                <small class="text-muted">Pilih dari daftar atau isi manual di kolom samping.</small>
              </div>
              <div class="col-md-3 form-group">
                <label>Kode Barang <span class="text-danger">*</span></label>
                <input type="text" name="kd_barang" id="manualKdBarang" class="form-control" required>
              </div>
              <div class="col-md-4 form-group">
                <label>Nama Barang <span class="text-danger">*</span></label>
                <input type="text" name="nama_barang" id="manualNamaBarang" class="form-control" required>
              </div>
            </div>

            <div class="row">
              <div class="col-md-3 form-group">
                <label>Satuan</label>
                <input type="text" name="satuan" id="manualSatuan" class="form-control" placeholder="PCS / BOX">
              </div>
              <div class="col-md-4 form-group">
                <label>No. Lot / Batch</label>
                <input type="text" name="no_lot" class="form-control" placeholder="Opsional">
              </div>
              <div class="col-md-5 form-group">
                <label>Expired Date</label>
                <input type="date" name="expired_date" class="form-control">
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 form-group">
                <label>Qty Transaksi <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0.01" name="qty_sistem" class="form-control" required>
              </div>
              <div class="col-md-8 form-group">
                <label>Catatan</label>
                <input type="text" name="catatan" class="form-control" placeholder="Keterangan transaksi manual (opsional)">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-teal bg-teal text-white font-weight-bold">
              <i class="fas fa-save mr-1"></i> Simpan Transaksi Manual
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Input Transaksi ERP (Testing Fungsional ICS) -->
  <div class="modal fade" id="modalErpTrxInput" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"><i class="fas fa-flask mr-1"></i> Input Transaksi ERP (Testing Sync ICS)</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <form id="formErpTrxInput">
          <input type="hidden" name="trx_type" id="erpTrxType" value="MASUK">
          <div class="modal-body">
            <div class="alert alert-info py-2 small mb-3">
              <i class="fas fa-info-circle mr-1"></i>
              Transaksi akan disimpan ke tabel ERP asli (LPB, DO, Retur Jual, Retur Beli) dan terhitung ke kolom <strong>Qty Transaksi</strong> bila jamnya masuk dalam aturan waktu sesi.
            </div>

            <!-- Pilihan 4 Jenis Transaksi ERP -->
            <div class="mb-3">
              <label class="font-weight-bold d-block mb-1">Pilih Jenis Transaksi ERP</label>
              <div class="btn-group btn-group-sm flex-wrap" id="erpTrxTypeTabs" role="group">
                <button type="button" class="btn btn-primary active" data-type="MASUK">
                  <i class="fas fa-arrow-down mr-1"></i> Barang Masuk (LPB)
                </button>
                <button type="button" class="btn btn-outline-primary" data-type="KELUAR">
                  <i class="fas fa-shopping-cart mr-1"></i> Penjualan (DO)
                </button>
                <button type="button" class="btn btn-outline-primary" data-type="RETUR_JUAL">
                  <i class="fas fa-undo mr-1"></i> Retur Penjualan
                </button>
                <button type="button" class="btn btn-outline-primary" data-type="RETUR_BELI">
                  <i class="fas fa-reply mr-1"></i> Retur Pembelian
                </button>
              </div>
            </div>

            <div class="row">
              <div class="col-md-3 form-group">
                <label>Tanggal <span class="text-danger">*</span></label>
                <input type="date" name="tanggal" id="erpTrxTanggal" class="form-control" required>
              </div>
              <div class="col-md-2 form-group">
                <label>Jam <span class="text-danger">*</span></label>
                <input type="time" name="jam_transaksi" id="erpTrxJam" class="form-control" value="10:00" required>
              </div>
              <div class="col-md-4 form-group">
                <label id="erpTrxGudangLabel">Gudang <span class="text-danger">*</span></label>
                <select name="gudang_id" id="erpTrxGudang" class="form-control" required>
                  <?php if (!empty($gudang_list)) : ?>
                    <?php foreach ($gudang_list as $g) : ?>
                      <option value="<?= (int) $g['id_gudang'] ?>"><?= html_escape($g['nama_gudang']) ?></option>
                    <?php endforeach; ?>
                  <?php else : ?>
                    <option value="1">Gudang Utama</option>
                  <?php endif; ?>
                </select>
              </div>
              <div class="col-md-3 form-group d-none" id="erpTrxGudangTujuanWrap">
                <label>Gudang Tujuan <span class="text-danger">*</span></label>
                <select name="gudang_tujuan" id="erpTrxGudangTujuan" class="form-control">
                  <?php if (!empty($gudang_list)) : ?>
                    <?php foreach ($gudang_list as $g) : ?>
                      <option value="<?= (int) $g['id_gudang'] ?>"><?= html_escape($g['nama_gudang']) ?></option>
                    <?php endforeach; ?>
                  <?php else : ?>
                    <option value="1">Gudang Utama</option>
                  <?php endif; ?>
                </select>
              </div>
              <div class="col-md-3 form-group" id="erpTrxNoRefWrap">
                <label>No. Referensi</label>
                <input type="text" name="no_referensi" id="erpTrxNoRef" class="form-control" placeholder="Otomatis">
              </div>
            </div>

            <div class="row">
              <div class="col-md-5 form-group position-relative">
                <label>Cari Barang Master <span class="text-danger">*</span></label>
                <input type="text" id="erpBarangSearch" class="form-control" placeholder="Ketik minimal 2 huruf..." autocomplete="off">
                <div id="erpBarangDropdown" class="ics-autocomplete-list"></div>
                <small class="text-muted">Atau isi Kode &amp; Nama Barang di kolom samping.</small>
              </div>
              <div class="col-md-3 form-group">
                <label>Kode Barang <span class="text-danger">*</span></label>
                <input type="text" name="kd_barang" id="erpKdBarang" class="form-control" required>
              </div>
              <div class="col-md-4 form-group">
                <label>Nama Barang <span class="text-danger">*</span></label>
                <input type="text" name="nama_barang" id="erpNamaBarang" class="form-control" required>
              </div>
            </div>

            <div class="row">
              <div class="col-md-3 form-group">
                <label>Satuan</label>
                <input type="text" name="satuan" id="erpSatuan" class="form-control" value="PCS">
              </div>
              <div class="col-md-3 form-group">
                <label>No. Lot / Batch</label>
                <input type="text" name="no_lot" id="erpNoLot" class="form-control" placeholder="Contoh: LOT-001">
              </div>
              <div class="col-md-3 form-group">
                <label>Expired Date</label>
                <input type="date" name="expired_date" id="erpExpiredDate" class="form-control">
              </div>
              <div class="col-md-3 form-group">
                <label>Qty Transaksi <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0.01" name="qty" id="erpQty" class="form-control" value="10" required>
              </div>
            </div>

            <div class="row align-items-center">
              <div class="col-md-7 form-group mb-0">
                <label>Keterangan</label>
                <input type="text" name="keterangan" id="erpKeterangan" class="form-control" placeholder="Catatan transaksi testing (opsional)">
              </div>
              <div class="col-md-5 form-group mb-0 pt-3">
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input" id="erpAutoSync" name="auto_sync" value="1" checked>
                  <label class="custom-control-label font-weight-bold text-teal" for="erpAutoSync">
                    Langsung Sync ke tabel ICS setelah simpan
                  </label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary font-weight-bold">
              <i class="fas fa-save mr-1"></i> Simpan Transaksi ERP
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Approval Selisih Supervisor -->
  <div class="modal fade" id="modalApproveSelisih" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title"><i class="fas fa-user-check mr-1"></i> Approval Selisih Fisik</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <form id="formApproveSelisih">
          <input type="hidden" name="item_id" id="approveItemId">
          <div class="modal-body">
            <div class="alert alert-light border small" id="approveItemInfo"></div>
            <div class="form-group">
              <label>Catatan Approval Supervisor <span class="text-danger">*</span></label>
              <textarea name="supervisor_note" id="approveNote" class="form-control" rows="3" placeholder="Jelaskan tindak lanjut atau persetujuan selisih..." required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-danger font-weight-bold">
              <i class="fas fa-check mr-1"></i> Approve Selisih
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Closing Harian -->
  <div class="modal fade" id="modalCloseSession" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title"><i class="fas fa-lock mr-1"></i> Closing Kontrol Harian ICS</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <form id="formCloseSession">
          <div class="modal-body">
            <p class="small text-muted">
              Setelah di-closing, seluruh data rekonsiliasi Stock Qty dan pengecekan fisik pada tanggal dan gudang ini akan dikunci sebagai arsip audit harian.
            </p>
            <div class="form-group">
              <label>Catatan Closing Harian</label>
              <textarea name="catatan_closing" id="closeSessionNote" class="form-control" rows="3" placeholder="Ringkasan kondisi gudang hari ini (opsional)..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-dark font-weight-bold">
              <i class="fas fa-lock mr-1"></i> Konfirmasi Closing
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Log Audit -->
  <div class="modal fade" id="modalAuditLogs" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header bg-secondary text-white">
          <h5 class="modal-title"><i class="fas fa-list-alt mr-1"></i> Log Audit Aktivitas ICS</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body p-0">
          <div class="table-responsive" style="max-height: 420px;">
            <table class="table table-sm table-striped mb-0">
              <thead class="thead-dark">
                <tr>
                  <th>Waktu</th>
                  <th>Aksi</th>
                  <th>Keterangan</th>
                  <th>Oleh</th>
                </tr>
              </thead>
              <tbody id="tbodyAuditLogs"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Riwayat Sesi -->
  <div class="modal fade" id="modalHistorySessions" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
      <div class="modal-content">
        <div class="modal-header bg-info text-white">
          <h5 class="modal-title"><i class="fas fa-history mr-1"></i> Riwayat Sesi ICS Daily Control</h5>
          <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body p-0">
          <div class="table-responsive" style="max-height: 460px;">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-dark">
                <tr>
                  <th>Tanggal</th>
                  <th>Gudang</th>
                  <th>Mode &amp; Tgl Sumber</th>
                  <th>Jam Kontrol</th>
                  <th>Status</th>
                  <th class="text-center">Total Stock</th>
                  <th class="text-center">Klop</th>
                  <th class="text-center">Selisih</th>
                  <th>Closed By</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody id="tbodyHistorySessions"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function() {
      var BASE = '<?= site_url('ics/dailycontrol') ?>';
      var CAN_APPROVE = <?= !empty($can_approve) ? 'true' : 'false' ?>;

      var state = {
        session: null,
        summary: null,
        items: [],
        compareMode: '<?= html_escape($default_compare_mode ?? 'H_MINUS_1') ?>',
        scope: 'ALL',
        status: 'ALL',
        kategoriLogistik: 'ALL',
        search: ''
      };

      function notify(type, msg) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: type,
            title: type === 'success' ? 'Berhasil' : (type === 'error' ? 'Gagal' : 'Info'),
            text: msg,
            timer: type === 'success' ? 2000 : undefined,
            showConfirmButton: type !== 'success'
          });
        } else {
          alert(msg);
        }
      }

      function escHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function formatQty(val) {
        if (val === null || val === undefined || val === '') return '-';
        var n = parseFloat(val);
        if (isNaN(n)) return '-';
        return Number.isInteger(n) ? n.toString() : n.toFixed(2);
      }

      function formatSignedQty(val) {
        var n = parseFloat(val || 0);
        if (isNaN(n) || Math.abs(n) <= 0.001) return '0';
        return (n > 0 ? '+' : '') + formatQty(n);
      }

      function jenisBadge(jenis) {
        var map = {
          'MASUK': { label: 'MASUK (LPB)', cls: 'badge-success' },
          'KELUAR': { label: 'KELUAR (DO)', cls: 'badge-primary' },
          'RETUR_BELI': { label: 'RETUR BELI', cls: 'badge-warning text-dark' },
          'RETUR_JUAL': { label: 'RETUR JUAL', cls: 'badge-warning text-dark' },
          'MUTASI_MASUK': { label: 'MUTASI MASUK', cls: 'badge-info' },
          'MUTASI_KELUAR': { label: 'MUTASI KELUAR', cls: 'badge-secondary' }
        };
        var cfg = map[jenis] || { label: jenis, cls: 'badge-dark' };
        return '<span class="badge badge-jenis ' + cfg.cls + '">' + cfg.label + '</span>';
      }

      function kategoriLogistikBadge(kat) {
        var val = String(kat || '').toUpperCase().trim();
        if (val === 'BENIH') {
          return '<span class="badge badge-success" style="font-size:0.68rem;" title="Qty dijumlahkan per Expired Date &amp; No. Lot"><i class="fas fa-seedling mr-1"></i>Benih</span>';
        }
        if (val === 'OBAT_TANPA_LOT') {
          return '<span class="badge badge-primary" style="font-size:0.68rem;" title="Qty dijumlahkan per Expired Date sama (abaikan Lot berbeda)"><i class="fas fa-flask mr-1"></i>Obat Tanpa Lot</span>';
        }
        if (val === 'OBAT_DENGAN_LOT') {
          return '<span class="badge badge-info" style="font-size:0.68rem;" title="Qty dijumlahkan per Expired Date &amp; No. Lot"><i class="fas fa-vials mr-1"></i>Obat Dengan Lot</span>';
        }
        return '';
      }

      function loadSession(withAutoSync) {
        var tanggal = $('#dcTanggal').val();
        var gudangId = $('#dcGudang').val();

        $.ajax({
          url: BASE + '/load',
          type: 'GET',
          dataType: 'json',
          data: {
            tanggal: tanggal,
            gudang_id: gudangId,
            compare_mode: state.compareMode,
            scope: state.scope,
            status: state.status,
            kategori_logistik: state.kategoriLogistik,
            search: state.search,
            auto_sync: withAutoSync ? '1' : '0'
          },
          success: function(res) {
            if (!res || !res.status) {
              notify('error', (res && res.message) ? res.message : 'Gagal memuat sesi.');
              return;
            }
            state.session = res.session;
            if (res.session && res.session.compare_mode) {
              state.compareMode = res.session.compare_mode;
            } else if (res.active_compare_mode) {
              state.compareMode = res.active_compare_mode;
            }
            state.summary = res.summary;
            state.items = res.items || [];
            renderHeaderState();
            renderSummary();
            renderTable();
          },
          error: function() {
            notify('error', 'Terjadi kesalahan jaringan saat memuat sesi.');
          }
        });
      }

      function renderHeaderState() {
        var ses = state.session;
        if (!ses) return;

        var sourceTgl = ses.source_tanggal || ses.tanggal;
        var jm = (ses.jam_mulai || '07:00:00').substring(0, 5);
        var js = (ses.jam_selesai || '16:00:00').substring(0, 5);

        $('#dcJamMulai').val(jm);
        $('#dcJamSelesai').val(js);
        $('#kpiWindowLabel').text(sourceTgl + ' • ' + jm + '-' + js);
        $('#heroSubtitle').text('Rekonsiliasi Real-Time Stock Qty vs Transaksi Hari Ini (' + sourceTgl + ' • ' + jm + ' - ' + js + ') vs Stock Fisik Gudang');
        $('#scopeTrxLabel').text('Ada Transaksi Hari Ini (' + sourceTgl + ')');

        var isClosed = ses.status === 'CLOSED';
        var $badge = $('#dcSessionBadge');
        if (isClosed) {
          $badge.removeClass('badge-light badge-success').addClass('badge-danger').html('<i class="fas fa-lock mr-1"></i> CLOSED');
          $('#btnSyncErp, #btnCloseSession, #btnSaveTimeWindow').addClass('d-none');
          $('#dcJamMulai, #dcJamSelesai').prop('disabled', true);
          if (CAN_APPROVE) $('#btnReopenSession').removeClass('d-none');
          $('#metaSessionStatus').text('CLOSED').removeClass('text-success').addClass('text-danger');
          $('#metaClosedInfo').text('Ditutup oleh ' + (ses.closed_by || '-') + ' pada ' + (ses.closed_at || '-'));
        } else {
          $badge.removeClass('badge-danger').addClass('badge-light text-teal').html('<i class="fas fa-lock-open mr-1"></i> OPEN');
          $('#btnSyncErp, #btnCloseSession, #btnSaveTimeWindow').removeClass('d-none');
          $('#dcJamMulai, #dcJamSelesai').prop('disabled', false);
          if (CAN_APPROVE) $('#btnReopenSession').addClass('d-none');
          $('#metaSessionStatus').text('OPEN').removeClass('text-danger').addClass('text-success');
          $('#metaClosedInfo').text('');
        }
      }

      function renderSummary() {
        var s = state.summary;
        if (!s) return;

        var totalKlop = (s.total_klop !== undefined) ? s.total_klop : (s.klop || 0);
        var totalTidakKlop = (s.total_tidak_klop !== undefined) ? s.total_tidak_klop : (s.selisih || 0);
        var totalKlopPct = (s.total_klop_pct !== undefined) ? s.total_klop_pct : (s.klop_pct || 0);

        $('#kpiTotal').text(s.total);
        $('#kpiWithTrx').text(s.with_trx);
        $('#kpiBelum').text(s.belum_dicek);
        $('#kpiDicek').text(s.sudah_dicek);
        $('#kpiProgressPct').text(s.progress_pct + '%');
        $('#kpiKlop').text(totalKlop);
        $('#kpiKlopChecked').text(s.klop || 0);
        $('#kpiKlopUnchecked').text(s.belum_dicek_klop || 0);
        $('#kpiKlopPct').text(totalKlopPct + '%');
        $('#kpiSelisih').text(totalTidakKlop);
        $('#kpiSelisihUnchecked').text(s.belum_dicek_tidak_klop || 0);
        $('#kpiPendingApproval').text(s.selisih_pending);

        $('#cntAll').text(s.total || 0);
        $('#cntWithTrx').text(s.with_trx || 0);

        $('#cntKatAll').text(s.total_all_kategori !== undefined ? s.total_all_kategori : (s.total || 0));
        $('#cntKatBenih').text(s.cnt_benih || 0);
        $('#cntKatObatTanpaLot').text(s.cnt_obat_tanpa_lot || 0);
        $('#cntKatObatDenganLot').text(s.cnt_obat_dengan_lot || 0);
        var cntUnset = parseInt(s.cnt_unset || 0, 10) || 0;
        $('#cntKatUnset').text(cntUnset);
        $('#btnKatUnset').toggleClass('d-none', cntUnset <= 0);

        $('#progressSummaryLabel').text(s.sudah_dicek + ' / ' + s.total + ' item selesai dicek (' + s.progress_pct + '%)');
        var klopWidth = s.total > 0 ? ((totalKlop / s.total) * 100).toFixed(1) : 0;
        var selisihWidth = s.total > 0 ? ((totalTidakKlop / s.total) * 100).toFixed(1) : 0;
        $('#barKlop').css('width', klopWidth + '%');
        $('#barSelisih').css('width', selisihWidth + '%');
      }

      var dailyTable = null;

      function renderTable() {
        var $table = $('#tableDailyControl');
        var $tbody = $('#tbodyDailyControl');
        var items = state.items || [];
        var isClosed = state.session && state.session.status === 'CLOSED';

        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tableDailyControl')) {
          $table.DataTable().destroy();
          dailyTable = null;
        }

        if (!items.length) {
          $tbody.html(
            '<tr><td colspan="8" class="text-center py-5 text-muted">' +
            '<i class="fas fa-inbox fa-2x mb-2 d-block"></i>' +
            'Tidak ada data stok barang untuk filter ini.' +
            '</td></tr>'
          );
          return;
        }

        var html = '';
        items.forEach(function(item, idx) {
          var isChecked = item.status_cek !== 'BELUM_DICEK';
          var qtyTrxNum = parseFloat(item.qty_transaksi || 0) || 0;
          var selisihNum = isChecked
            ? (parseFloat(item.selisih || 0) || 0)
            : (item.selisih !== null && item.selisih !== undefined ? parseFloat(item.selisih) : qtyTrxNum);
          var isKlop = Math.abs(selisihNum) <= 0.001;

          var rowCls = '';
          if (!isKlop) {
            rowCls = 'row-selisih';
          } else if (isChecked && isKlop) {
            rowCls = 'row-klop';
          }

          var katLogVal = String(item.kategori_logistik || '').toUpperCase().trim();
          var katBadgeHtml = kategoriLogistikBadge(katLogVal);

          var lotExp = '';
          if (katLogVal === 'OBAT_TANPA_LOT') {
            lotExp += '<div><span class="badge badge-light border text-primary" style="font-size:0.68rem;" title="Qty digabung berdasarkan Expired Date yang sama (abaikan Lot berbeda)"><i class="fas fa-layer-group mr-1"></i>Abaikan Lot</span></div>';
          } else if (item.no_lot) {
            lotExp += '<div><small class="text-muted">Lot:</small> <strong>' + escHtml(item.no_lot) + '</strong></div>';
          }
          if (item.expired_date) lotExp += '<div><small class="text-muted">Exp:</small> ' + escHtml(item.expired_date) + '</div>';
          if (!lotExp) lotExp = '<span class="text-muted small">-</span>';

          var qtyFisikVal = (item.qty_fisik !== null && item.qty_fisik !== undefined) ? item.qty_fisik : '';
          var selisihHtml = '';
          if (isKlop) {
            selisihHtml = '<span class="text-success font-weight-bold">0</span>';
          } else {
            selisihHtml = '<span class="text-danger font-weight-bold">' + formatSignedQty(selisihNum) + '</span>';
            if (!isChecked) {
              selisihHtml += '<div class="text-muted" style="font-size: 0.7rem;">Selisih Trx</div>';
            }
          }

          // Tanda utama Klop / Tidak Klop selalu tampil untuk item sudah dicek maupun belum dicek
          var statusHtml = '';
          if (isKlop) {
            statusHtml = '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>KLOP</span>';
          } else {
            statusHtml = '<span class="badge badge-danger" title="' + escHtml(item.catatan || 'Terdapat selisih dengan data transaksi saat ini') + '"><i class="fas fa-times-circle mr-1"></i>TIDAK KLOP</span>';
          }

          if (isChecked) {
            statusHtml += '<div class="mt-1"><span class="badge badge-info"><i class="fas fa-check-double mr-1"></i>SUDAH DICEK</span></div>';
          } else {
            statusHtml += '<div class="mt-1"><span class="badge badge-secondary"><i class="far fa-clock mr-1"></i>BELUM DICEK</span></div>';
          }

          if (item.status_cek === 'SELISIH') {
            if (item.supervisor_status === 'PENDING') {
              statusHtml += '<div class="mt-1"><span class="badge badge-warning text-dark">Pending Supervisor</span></div>';
            } else if (item.supervisor_status === 'APPROVED') {
              statusHtml += '<div class="mt-1"><span class="badge badge-info" title="' + escHtml(item.supervisor_note || '') + '">Approved: ' + escHtml(item.approved_by || '') + '</span></div>';
            }
          }

          var disabledAttr = isClosed ? 'disabled' : '';
          // Seluruh tombol di kolom Aksi hanya menggunakan icon (tanpa tombol centang hijau)
          var actionBtns = '';
          actionBtns += '<button type="button" class="btn btn-info btn-xs ics-icon-btn btn-detail-trx mr-1" data-id="' + item.id + '" title="Detail Transaksi (No. Referensi, Jenis & Sumber)"><i class="fas fa-list-ul"></i></button>';
          if (!isClosed) {
            actionBtns += '<button type="button" class="btn btn-primary btn-xs ics-icon-btn btn-save-check mr-1" data-id="' + item.id + '" title="Simpan Input ICS"><i class="fas fa-save"></i></button>';
            if (item.status_cek === 'SELISIH' && item.supervisor_status === 'PENDING' && CAN_APPROVE) {
              actionBtns += '<button type="button" class="btn btn-danger btn-xs ics-icon-btn btn-open-approve mr-1" data-id="' + item.id + '" title="Approve Selisih Supervisor"><i class="fas fa-user-check"></i></button>';
            }
          }
          actionBtns += '<button type="button" class="btn btn-outline-secondary btn-xs ics-icon-btn btn-item-logs" data-id="' + item.id + '" title="Lihat Log Audit"><i class="fas fa-history"></i></button>';

          html += '<tr class="' + rowCls + '" data-item-id="' + item.id + '" data-qty-stock="' + item.qty_stock + '" data-qty-transaksi="' + qtyTrxNum + '" data-catatan="' + escHtml(item.catatan || '') + '">';
          html += '<td class="text-center align-middle">' + (idx + 1) + '</td>';
          html += '<td class="align-middle"><div class="font-weight-bold text-dark" style="font-size: 0.96rem; line-height: 1.25;">' + escHtml(item.nama_barang) + '</div><div class="text-muted mt-1" style="font-size: 0.74rem;">Kode: ' + escHtml(item.kd_barang) + (katBadgeHtml ? ' &bull; ' + katBadgeHtml : '') + '</div></td>';
          html += '<td class="align-middle">' + lotExp + '</td>';
          html += '<td class="align-middle text-right font-weight-bold">' + formatQty(item.qty_stock) + ' <small class="text-muted">' + escHtml(item.satuan || '') + '</small></td>';
          html += '<td class="align-middle text-center"><input type="number" step="0.01" class="form-control form-control-sm ics-qty-input js-qty-fisik" value="' + escHtml(qtyFisikVal) + '" placeholder="0" title="Isi qty ICS lalu tekan Enter atau ubah nilai untuk simpan otomatis" ' + disabledAttr + '></td>';
          html += '<td class="align-middle text-right js-live-selisih">' + selisihHtml + '</td>';
          html += '<td class="align-middle">' + statusHtml + '</td>';
          html += '<td class="align-middle text-center text-nowrap">' + actionBtns + '</td>';
          html += '</tr>';
        });

        $tbody.html(html);

        if ($.fn.DataTable) {
          dailyTable = $table.DataTable({
            pageLength: 50,
            lengthMenu: [[50, 100, 250, -1], [50, 100, 250, 'Semua']],
            searching: true,
            ordering: true,
            paging: true,
            info: true,
            autoWidth: false,
            columnDefs: [
              { orderable: false, targets: [4, 7] }
            ],
            language: {
              search: 'Cari Barang / Lot:',
              lengthMenu: 'Tampilkan _MENU_ data',
              info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
              infoEmpty: 'Tidak ada data',
              infoFiltered: '(disaring dari _MAX_ total data)',
              zeroRecords: 'Data tidak ditemukan',
              paginate: {
                first: 'Awal',
                last: 'Akhir',
                previous: 'Sebelumnya',
                next: 'Berikutnya'
              }
            }
          });
        }
      }

      function saveInlineIcs($tr, qtyFisik, catatan) {
        var id = $tr.data('item-id');
        $.post(BASE + '/save-check', {
          item_id: id,
          qty_fisik: qtyFisik,
          catatan: catatan
        }, function(res) {
          if (res && res.status) {
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal menyimpan input ICS.');
          }
        }, 'json');
      }

      function submitInlineIcsCheck($tr) {
        var $input = $tr.find('.js-qty-fisik');
        var raw = $input.val();
        if (raw === '' || isNaN(parseFloat(raw))) {
          return;
        }
        var qtyFisik = parseFloat(raw);
        var qtyStock = parseFloat($tr.data('qty-stock')) || 0;
        var diff = Math.round((qtyFisik - qtyStock) * 100) / 100;
        var existingNote = ($tr.attr('data-catatan') || '').trim();

        if (Math.abs(diff) <= 0.001) {
          saveInlineIcs($tr, qtyFisik, existingNote || 'Klop sesuai Stock Buku');
          return;
        }

        // Jika terdapat selisih, minta catatan alasan melalui dialog
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            title: 'Catatan Selisih ICS (' + formatSignedQty(diff) + ')',
            input: 'textarea',
            inputLabel: 'Stock Buku: ' + formatQty(qtyStock) + ' | Input ICS: ' + formatQty(qtyFisik),
            inputValue: existingNote,
            inputPlaceholder: 'Tuliskan alasan selisih...',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            inputValidator: function(value) {
              if (!value || !value.trim()) {
                return 'Catatan alasan selisih wajib diisi!';
              }
            }
          }).then(function(result) {
            if (result.isConfirmed) {
              saveInlineIcs($tr, qtyFisik, result.value.trim());
            } else {
              loadSession(false);
            }
          });
        } else {
          var note = prompt('Terdapat selisih (' + formatSignedQty(diff) + '). Masukkan catatan alasan selisih:', existingNote);
          if (note !== null && note.trim() !== '') {
            saveInlineIcs($tr, qtyFisik, note.trim());
          } else {
            loadSession(false);
          }
        }
      }

      // Live preview selisih saat admin mengetik inputan total qty ICS
      $(document).on('input', '.js-qty-fisik', function() {
        var $tr = $(this).closest('tr');
        var qtyStock = parseFloat($tr.data('qty-stock')) || 0;
        var qtyTrx = parseFloat($tr.data('qty-transaksi')) || 0;
        var raw = $(this).val();
        var $cell = $tr.find('.js-live-selisih');
        if (raw === '' || isNaN(parseFloat(raw))) {
          if (Math.abs(qtyTrx) <= 0.001) {
            $cell.html('<span class="text-success font-weight-bold">0</span>');
          } else {
            $cell.html('<span class="text-danger font-weight-bold">' + formatSignedQty(qtyTrx) + '</span><div class="text-muted" style="font-size: 0.7rem;">Selisih Trx</div>');
          }
          return;
        }
        var diff = Math.round((parseFloat(raw) - qtyStock) * 100) / 100;
        if (Math.abs(diff) <= 0.001) {
          $cell.html('<span class="text-success font-weight-bold">0</span>');
        } else {
          $cell.html('<span class="text-danger font-weight-bold">' + formatSignedQty(diff) + '</span>');
        }
      });

      // Inline editing: simpan otomatis saat Enter atau nilai ICS berubah
      $(document).on('keydown', '.js-qty-fisik', function(e) {
        if (e.key === 'Enter' || e.which === 13) {
          e.preventDefault();
          $(this).data('submitted-enter', true);
          submitInlineIcsCheck($(this).closest('tr'));
        }
      });

      $(document).on('change', '.js-qty-fisik', function() {
        if ($(this).data('submitted-enter')) {
          $(this).data('submitted-enter', false);
          return;
        }
        submitInlineIcsCheck($(this).closest('tr'));
      });

      // Simpan manual via tombol icon save
      $(document).on('click', '.btn-save-check', function() {
        var $tr = $(this).closest('tr');
        var raw = $tr.find('.js-qty-fisik').val();
        if (raw === '') {
          notify('warning', 'Masukkan qty ICS terlebih dahulu.');
          return;
        }
        submitInlineIcsCheck($tr);
      });

      // Buka Modal Detail Transaksi (No. Referensi, Jenis, Sumber)
      function openDetailTransactions(stockId) {
        if (!state.session) return;
        $.getJSON(BASE + '/detail-trx', {
          session_id: state.session.id,
          stock_id: stockId
        }, function(res) {
          if (!res || !res.status) {
            notify('error', (res && res.message) ? res.message : 'Gagal memuat detail transaksi.');
            return;
          }

          var st = res.stock || {};
          var ses = res.session || {};
          var isHMinus1 = (ses.compare_mode || 'H_MINUS_1') === 'H_MINUS_1';
          var jm = isHMinus1 ? '08:00' : (ses.jam_mulai || '07:00:00').substring(0, 5);
          var js = isHMinus1 ? '16:00' : (ses.jam_selesai || '16:00:00').substring(0, 5);
          var srcTgl = ses.source_tanggal || ses.tanggal || '-';
          var modeLabel = isHMinus1 ? 'Mode H-1' : 'Mode Hari Ini';
          var isClosed = ses.status === 'CLOSED';

          var katLogHeader = kategoriLogistikBadge(st.kategori_logistik || '');
          var lotHeaderText = String(st.kategori_logistik || '').toUpperCase() === 'OBAT_TANPA_LOT'
            ? 'Abaikan Lot (Gabung per Exp Date sama)'
            : escHtml(st.no_lot || '-');

          $('#detailTrxHeaderInfo').html(
            '<div class="d-flex flex-wrap justify-content-between align-items-center">' +
            '<div><strong>' + escHtml(st.kd_barang) + ' - ' + escHtml(st.nama_barang) + '</strong> ' +
            (katLogHeader ? '<span class="ml-1">' + katLogHeader + '</span> ' : '') +
            '<span class="text-muted small ml-2">Lot: ' + lotHeaderText + ' | Exp: ' + escHtml(st.expired_date || '-') + '</span></div>' +
            '<div class="small"><span class="badge badge-info mr-1">' + modeLabel + ' (' + escHtml(srcTgl) + ')</span> Rentang Jam: <strong>' + jm + ' - ' + js + '</strong> | Stock Qty: <strong>' + formatQty(st.qty_stock) + '</strong> | Netto Trx: <strong>' + formatSignedQty(st.qty_transaksi) + '</strong></div>' +
            '</div>'
          );

          var list = res.transactions || [];
          var h = '';
          if (!list.length) {
            h = '<tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada transaksi pada rentang jam ' + jm + ' - ' + js + ' untuk barang ini.</td></tr>';
          } else {
            list.forEach(function(t, i) {
              var srcBadge = t.source_type === 'MANUAL'
                ? '<span class="badge badge-dark">MANUAL</span>'
                : '<span class="badge badge-light border">ERP (' + escHtml(t.source_table || '-') + ')</span>';
              var waktuStr = t.waktu_transaksi ? escHtml(t.waktu_transaksi) : '-';
              var delBtn = (t.source_type === 'MANUAL' && !isClosed)
                ? '<button type="button" class="btn btn-outline-danger btn-xs ics-icon-btn btn-delete-manual-detail" data-id="' + t.id + '" data-stock-id="' + st.id + '" title="Hapus Transaksi Manual"><i class="fas fa-trash"></i></button>'
                : '<span class="text-muted small">-</span>';

              var lotMeta = t.no_lot ? '<div class="text-muted" style="font-size:0.72rem;">Lot: ' + escHtml(t.no_lot) + '</div>' : '';

              h += '<tr>' +
                '<td class="text-center">' + (i + 1) + '</td>' +
                '<td class="text-nowrap small">' + waktuStr + '</td>' +
                '<td class="font-weight-bold">' + escHtml(t.no_referensi) + lotMeta + '</td>' +
                '<td>' + jenisBadge(t.jenis_transaksi) + '</td>' +
                '<td>' + srcBadge + '</td>' +
                '<td class="text-right font-weight-bold">' + formatQty(t.qty_sistem) + '</td>' +
                '<td class="small">' + escHtml(t.catatan || '-') + '</td>' +
                '<td class="text-center">' + delBtn + '</td>' +
                '</tr>';
            });
          }
          $('#tbodyDetailTrx').html(h);
          $('#modalDetailTrx').modal('show');
        });
      }

      $(document).on('click', '.btn-detail-trx', function() {
        openDetailTransactions($(this).data('id'));
      });

      $(document).on('click', '.btn-delete-manual-detail', function() {
        var id = $(this).data('id');
        var stockId = $(this).data('stock-id');
        if (!confirm('Hapus transaksi manual ini?')) return;
        $.post(BASE + '/delete-manual', { item_id: id }, function(res) {
          if (res && res.status) {
            loadSession(false);
            openDetailTransactions(stockId);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal menghapus.');
          }
        }, 'json');
      });

      // Simpan pengaturan rentang jam transaksi
      $('#btnSaveTimeWindow').on('click', function() {
        if (!state.session) return;
        $.post(BASE + '/update-time-window', {
          session_id: state.session.id,
          jam_mulai: $('#dcJamMulai').val(),
          jam_selesai: $('#dcJamSelesai').val()
        }, function(res) {
          if (res && res.status) {
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal memperbarui aturan waktu.');
          }
        }, 'json');
      });

      // Sync transaksi ERP
      $('#btnSyncErp').on('click', function() {
        if (!state.session) return;
        var $btn = $(this).prop('disabled', true);
        $.post(BASE + '/sync', { session_id: state.session.id }, function(res) {
          $btn.prop('disabled', false);
          if (res && res.status) {
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal sinkronisasi.');
          }
        }, 'json').fail(function() {
          $btn.prop('disabled', false);
          notify('error', 'Terjadi kesalahan saat menarik data ERP.');
        });
      });

      // Switch Mode Compare (H-1 vs Hari Ini)
      $(document).on('click', '.js-switch-mode', function() {
        var targetMode = $(this).data('mode');
        if (!targetMode || targetMode === state.compareMode) {
          return;
        }
        $.post(BASE + '/switch-mode', { compare_mode: targetMode }, function(res) {
          if (res && res.status) {
            state.compareMode = res.compare_mode || targetMode;
            notify('success', res.message);
            loadSession(true);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal mengubah mode compare.');
          }
        }, 'json').fail(function() {
          notify('error', 'Terjadi kesalahan saat mengubah mode compare.');
        });
      });

      // Perubahan Tanggal atau Gudang
      $('#dcTanggal, #dcGudang').on('change', function() {
        loadSession(true);
      });

      // Filter cepat scope (Semua Stock vs Ada Transaksi)
      $('#scopeFilterPills').on('click', 'button', function() {
        $('#scopeFilterPills button').removeClass('active');
        $(this).addClass('active');
        state.scope = $(this).data('scope');
        loadSession(false);
      });

      // Filter status
      $('#filterStatusCek').on('change', function() {
        state.status = $(this).val();
        loadSession(false);
      });

      // Filter Kategori Logistik (Benih / Obat Tanpa Lot / Obat Dengan Lot)
      $('#kategoriLogistikPills').on('click', 'button', function() {
        $('#kategoriLogistikPills button').removeClass('active');
        $(this).addClass('active');
        state.kategoriLogistik = $(this).data('katlog') || 'ALL';
        loadSession(false);
      });

      // Modal Input Manual + Autocomplete Master Barang
      $('#btnOpenManualModal').on('click', function() {
        $('#formManualItem')[0].reset();
        $('#manualJamTrx').val('10:00');
        $('#manualBarangDropdown').hide();
        $('#modalManualItem').modal('show');
      });

      var barangTimer = null;
      $('#manualBarangSearch').on('input', function() {
        clearTimeout(barangTimer);
        var q = $(this).val().trim();
        if (q.length < 2) {
          $('#manualBarangDropdown').hide();
          return;
        }
        barangTimer = setTimeout(function() {
          $.getJSON(BASE + '/search-barang', { q: q }, function(res) {
            var $dd = $('#manualBarangDropdown');
            if (!res || !res.items || !res.items.length) {
              $dd.hide();
              return;
            }
            var h = '';
            res.items.forEach(function(b) {
              h += '<div class="ics-autocomplete-item js-manual-barang-pick" data-kode="' + escHtml(b.kode_barang) + '" data-nama="' + escHtml(b.nm_barang) + '" data-satuan="' + escHtml(b.satuan || '') + '">' +
                '<strong>' + escHtml(b.kode_barang) + '</strong> - ' + escHtml(b.nm_barang) +
                ' <span class="text-muted">(' + escHtml(b.satuan || '-') + ')</span></div>';
            });
            $dd.html(h).show();
          });
        }, 250);
      });

      $(document).on('click', '.js-manual-barang-pick', function() {
        $('#manualKdBarang').val($(this).data('kode'));
        $('#manualNamaBarang').val($(this).data('nama'));
        $('#manualSatuan').val($(this).data('satuan'));
        $('#manualBarangDropdown').hide();
      });

      $('#formManualItem').on('submit', function(e) {
        e.preventDefault();
        if (!state.session) return;
        var payload = $(this).serialize() + '&session_id=' + encodeURIComponent(state.session.id);
        $.post(BASE + '/add-manual', payload, function(res) {
          if (res && res.status) {
            $('#modalManualItem').modal('hide');
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal menyimpan transaksi manual.');
          }
        }, 'json');
      });

      // Approval Selisih Supervisor
      $(document).on('click', '.btn-open-approve', function() {
        var id = $(this).data('id');
        var item = state.items.find(function(x) { return parseInt(x.id, 10) === parseInt(id, 10); });
        if (!item) return;

        $('#approveItemId').val(item.id);
        $('#approveNote').val('');
        $('#approveItemInfo').html(
          '<strong>' + escHtml(item.kd_barang) + ' - ' + escHtml(item.nama_barang) + '</strong><br>' +
          'Lot: ' + escHtml(item.no_lot || '-') + ' | Exp: ' + escHtml(item.expired_date || '-') + '<br>' +
          'Stock Buku: <strong>' + formatQty(item.qty_stock) + '</strong> | Input ICS: <strong>' + formatQty(item.qty_fisik) + '</strong> | Selisih: <strong class="text-danger">' + formatSignedQty(item.selisih) + '</strong><br>' +
          'Catatan Admin: <em>' + escHtml(item.catatan || '-') + '</em>'
        );
        $('#modalApproveSelisih').modal('show');
      });

      $('#formApproveSelisih').on('submit', function(e) {
        e.preventDefault();
        $.post(BASE + '/approve-selisih', $(this).serialize(), function(res) {
          if (res && res.status) {
            $('#modalApproveSelisih').modal('hide');
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal approve selisih.');
          }
        }, 'json');
      });

      // Closing & Reopen Sesi
      $('#btnCloseSession').on('click', function() {
        $('#closeSessionNote').val('');
        $('#modalCloseSession').modal('show');
      });

      $('#formCloseSession').on('submit', function(e) {
        e.preventDefault();
        if (!state.session) return;
        $.post(BASE + '/close-session', {
          session_id: state.session.id,
          catatan_closing: $('#closeSessionNote').val()
        }, function(res) {
          if (res && res.status) {
            $('#modalCloseSession').modal('hide');
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal closing sesi.');
          }
        }, 'json');
      });

      $('#btnReopenSession').on('click', function() {
        if (!state.session) return;
        if (!confirm('Buka kembali sesi harian ini?')) return;
        $.post(BASE + '/reopen-session', { session_id: state.session.id }, function(res) {
          if (res && res.status) {
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal membuka kembali sesi.');
          }
        }, 'json');
      });

      // Log Audit
      function openLogs(itemId) {
        if (!state.session) return;
        $.getJSON(BASE + '/logs', {
          session_id: state.session.id,
          item_id: itemId || ''
        }, function(res) {
          var rows = (res && res.logs) ? res.logs : [];
          var h = '';
          if (!rows.length) {
            h = '<tr><td colspan="4" class="text-center py-4 text-muted">Belum ada log aktivitas.</td></tr>';
          } else {
            rows.forEach(function(l) {
              h += '<tr><td class="text-nowrap small">' + escHtml(l.created_at) + '</td>' +
                '<td><span class="badge badge-secondary">' + escHtml(l.action) + '</span></td>' +
                '<td class="small">' + escHtml(l.description) + '</td>' +
                '<td class="small">' + escHtml(l.actor) + '</td></tr>';
            });
          }
          $('#tbodyAuditLogs').html(h);
          $('#modalAuditLogs').modal('show');
        });
      }

      $('#btnOpenSessionLogs').on('click', function() { openLogs(null); });
      $(document).on('click', '.btn-item-logs', function() { openLogs($(this).data('id')); });

      // Riwayat Sesi
      $('#btnOpenHistoryModal').on('click', function() {
        $.getJSON(BASE + '/history', { gudang_id: $('#dcGudang').val() }, function(res) {
          var list = (res && res.sessions) ? res.sessions : [];
          var h = '';
          if (!list.length) {
            h = '<tr><td colspan="10" class="text-center py-4 text-muted">Belum ada riwayat sesi.</td></tr>';
          } else {
            list.forEach(function(s) {
              var st = s.status === 'CLOSED'
                ? '<span class="badge badge-danger">CLOSED</span>'
                : '<span class="badge badge-success">OPEN</span>';
              var sum = s.summary || {};
              var mode = s.compare_mode || 'H_MINUS_1';
              var isHMinus1 = mode === 'H_MINUS_1';
              var modeBadge = isHMinus1
                ? '<span class="badge badge-warning text-dark">H-1</span>'
                : '<span class="badge badge-info">Hari Ini</span>';
              var srcTgl = s.source_tanggal || s.tanggal;
              var jm = isHMinus1 ? '08:00' : (s.jam_mulai || '07:00:00').substring(0, 5);
              var js = isHMinus1 ? '16:00' : (s.jam_selesai || '16:00:00').substring(0, 5);
              h += '<tr>' +
                '<td><strong>' + escHtml(s.tanggal) + '</strong></td>' +
                '<td>' + escHtml(s.nama_gudang) + '</td>' +
                '<td class="small">' + modeBadge + ' <span class="text-muted">(' + escHtml(srcTgl) + ')</span></td>' +
                '<td class="small">' + jm + ' - ' + js + '</td>' +
                '<td>' + st + '</td>' +
                '<td class="text-center">' + (sum.total || 0) + '</td>' +
                '<td class="text-center text-success font-weight-bold">' + (sum.klop || 0) + '</td>' +
                '<td class="text-center text-danger font-weight-bold">' + (sum.selisih || 0) + '</td>' +
                '<td class="small">' + escHtml(s.closed_by || '-') + '</td>' +
                '<td class="text-center"><button type="button" class="btn btn-xs btn-info btn-jump-session" data-tanggal="' + escHtml(s.tanggal) + '" data-gudang="' + escHtml(s.gudang_id) + '" data-mode="' + escHtml(mode) + '">Buka</button></td>' +
                '</tr>';
            });
          }
          $('#tbodyHistorySessions').html(h);
          $('#modalHistorySessions').modal('show');
        });
      });

      $(document).on('click', '.btn-jump-session', function() {
        var targetTanggal = $(this).data('tanggal');
        var targetGudang = $(this).data('gudang');
        var targetMode = $(this).data('mode') || 'H_MINUS_1';
        $('#dcTanggal').val(targetTanggal);
        $('#dcGudang').val(targetGudang);
        $('#modalHistorySessions').modal('hide');

        if (targetMode !== state.compareMode) {
          $.post(BASE + '/switch-mode', { compare_mode: targetMode }, function() {
            state.compareMode = targetMode;
            loadSession(false);
          }, 'json');
        } else {
          loadSession(false);
        }
      });

      // --- Fitur Input Transaksi ERP (Testing) ---
      function setErpTrxType(type) {
        $('#erpTrxType').val(type);
        $('#erpTrxTypeTabs button').removeClass('active btn-primary').addClass('btn-outline-primary');
        $('#erpTrxTypeTabs button[data-type="' + type + '"]').removeClass('btn-outline-primary').addClass('active btn-primary');

        if (type === 'MUTASI') {
          $('#erpTrxGudangLabel').html('Gudang Asal <span class="text-danger">*</span>');
          $('#erpTrxGudangTujuanWrap').removeClass('d-none');
        } else {
          $('#erpTrxGudangLabel').html('Gudang <span class="text-danger">*</span>');
          $('#erpTrxGudangTujuanWrap').addClass('d-none');
        }
      }

      $('#btnOpenErpTrxModal').on('click', function(e) {
        e.preventDefault();
        $('#formErpTrxInput')[0].reset();
        $('#erpBarangDropdown').hide();
        var defaultTrxTanggal = (state.session && state.session.source_tanggal) ? state.session.source_tanggal : $('#dcTanggal').val();
        $('#erpTrxTanggal').val(defaultTrxTanggal);
        $('#erpTrxJam').val('10:00');
        var selectedGudang = $('#dcGudang').val();
        if (selectedGudang && parseInt(selectedGudang, 10) > 0) {
          $('#erpTrxGudang').val(selectedGudang);
        } else {
          $('#erpTrxGudang option:first').prop('selected', true);
        }
        $('#erpAutoSync').prop('checked', true);
        setErpTrxType('MASUK');
        $('#modalErpTrxInput').modal('show');
      });

      $('#erpTrxTypeTabs').on('click', 'button', function() {
        setErpTrxType($(this).data('type'));
      });

      var erpBarangTimer = null;
      $('#erpBarangSearch').on('input', function() {
        clearTimeout(erpBarangTimer);
        var q = $(this).val().trim();
        if (q.length < 2) {
          $('#erpBarangDropdown').hide();
          return;
        }
        erpBarangTimer = setTimeout(function() {
          $.getJSON(BASE + '/search-barang', { q: q }, function(res) {
            var $dd = $('#erpBarangDropdown');
            if (!res || !res.items || !res.items.length) {
              $dd.hide();
              return;
            }
            var h = '';
            res.items.forEach(function(b) {
              h += '<div class="ics-autocomplete-item js-erp-barang-pick" data-kode="' + escHtml(b.kode_barang) + '" data-nama="' + escHtml(b.nm_barang) + '" data-satuan="' + escHtml(b.satuan || 'PCS') + '">' +
                '<strong>' + escHtml(b.kode_barang) + '</strong> - ' + escHtml(b.nm_barang) +
                ' <span class="text-muted">(' + escHtml(b.satuan || '-') + ')</span></div>';
            });
            $dd.html(h).show();
          });
        }, 250);
      });

      $(document).on('click', '.js-erp-barang-pick', function() {
        $('#erpKdBarang').val($(this).data('kode'));
        $('#erpNamaBarang').val($(this).data('nama'));
        $('#erpSatuan').val($(this).data('satuan'));
        $('#erpBarangDropdown').hide();
      });

      $('#formErpTrxInput').on('submit', function(e) {
        e.preventDefault();
        var sessionId = state.session ? state.session.id : 0;
        var payload = $(this).serialize() + '&session_id=' + encodeURIComponent(sessionId);
        $.post(BASE + '/create-erp-trx', payload, function(res) {
          if (res && res.status) {
            $('#modalErpTrxInput').modal('hide');
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal menyimpan transaksi ERP.');
          }
        }, 'json').fail(function() {
          notify('error', 'Terjadi kesalahan saat menyimpan transaksi ERP.');
        });
      });

      $('#btnSeedErpSample').on('click', function(e) {
        e.preventDefault();
        if (!state.session) return;
        $.post(BASE + '/seed-erp-sample', {
          session_id: state.session.id,
          tanggal: $('#dcTanggal').val(),
          gudang_id: $('#dcGudang').val(),
          compare_mode: state.compareMode
        }, function(res) {
          if (res && res.status) {
            notify('success', res.message);
            loadSession(false);
          } else {
            notify('error', (res && res.message) ? res.message : 'Gagal membuat sample transaksi.');
          }
        }, 'json').fail(function() {
          notify('error', 'Terjadi kesalahan saat membuat sample transaksi ERP.');
        });
      });

      $('#btnClearErpSample').on('click', function(e) {
        e.preventDefault();
        var doClear = function() {
          $.post(BASE + '/clear-erp-sample', {}, function(res) {
            if (res && res.status) {
              notify('success', res.message);
              loadSession(false);
            } else {
              notify('error', (res && res.message) ? res.message : 'Gagal menghapus data sample.');
            }
          }, 'json').fail(function() {
            notify('error', 'Terjadi kesalahan saat menghapus data sample.');
          });
        };

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Hapus Data Sample?',
            text: 'Seluruh transaksi sample ERP (prefiks TEST-) dan item sample pada sesi OPEN akan dihapus.',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Ya, Hapus Sample',
            cancelButtonText: 'Batal'
          }).then(function(result) {
            if (result.isConfirmed) {
              doClear();
            }
          });
        } else if (confirm('Hapus seluruh data sample ERP (prefiks TEST-) dan item sample pada sesi OPEN?')) {
          doClear();
        }
      });

      // Muat awal saat halaman dibuka
      $(document).ready(function() {
        loadSession(true);
      });
    })();
  </script>
</body>
