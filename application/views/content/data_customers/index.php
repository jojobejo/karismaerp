<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>

    <div class="content-wrapper">
        <div class="content-header py-2">
            <div class="container-fluid">
                <div class="row mb-1 align-items-center">
                    <div class="col-sm-6">
                        <h1 class="m-0 font-weight-bold h5 text-dark">
                            Data Nama &amp; Alamat
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right small mb-0">
                            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                            <li class="breadcrumb-item active">Data Customers</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <!-- CARD UTAMA APLIKASI (Layout Berbasis Bootstrap & Flexbox) -->
                <div class="card cust-main-card shadow-none mb-0">
                    <div class="card-body p-0 d-flex flex-column flex-md-row" style="height: 100%;">

                        <!-- ============================================== -->
                        <!-- PANEL KIRI: DAFTAR PILIHAN CUSTOMER            -->
                        <!-- ============================================== -->
                        <div class="cust-sidebar bg-light border-right d-flex flex-column">

                            <!-- Search Bar Header Panel Kiri -->
                            <div class="p-2 bg-white border-bottom">
                                <div class="input-group input-group-sm">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white border-right-0">
                                            <i class="fas fa-search text-muted" id="searchIcon"></i>
                                            <span class="spinner-border spinner-border-sm text-primary d-none" id="searchSpinner" role="status"></span>
                                        </span>
                                    </div>
                                    <input type="text" id="searchCustomer" class="form-control border-left-0" placeholder="Ketik nama kios, kode, rute..." autocomplete="off" style="color: #1e293b !important; background-color: #ffffff !important;">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary border-left-0 d-none" id="btnClearSearch" title="Reset pencarian">
                                            <i class="fas fa-times-circle"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2 px-1">
                                    <small class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">PILIHAN CUSTOMER</small>
                                    <span class="badge badge-primary" id="badgeCountCustomer"><?= number_format((int)$total_customers, 0, ',', '.') ?> Total</span>
                                </div>
                            </div>

                            <!-- List Item Container (Scrollable) -->
                            <div id="customerList" class="cust-list-container flex-grow-1 overflow-auto p-2" style="scrollbar-width: thin;">
                                <?php if (!empty($customers)): ?>
                                    <?php foreach ($customers as $c): ?>
                                        <?php
                                            $label = trim((string)($c->nama_kios ?: $c->nama_customer ?: ''));
                                            if ($label === '') $label = '— Tanpa Nama —';
                                            $phone = trim((string)($c->telp1 ?: '-'));
                                            $initial = strtoupper(mb_substr($label, 0, 1, 'UTF-8'));
                                        ?>
                                        <div class="cust-item card mb-1 border cursor-pointer"
                                             data-id="<?= $c->id ?>"
                                             data-label="<?= htmlspecialchars($label) ?>">
                                            <div class="card-body p-2 d-flex align-items-center">
                                                <div class="cust-avatar bg-white text-secondary rounded mr-2 d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-user"></i>
                                                </div>
                                                <div class="cust-info flex-grow-1 overflow-hidden" style="min-width: 0;">
                                                    <div class="font-weight-bold text-truncate small text-dark cust-title">
                                                        <?= htmlspecialchars($label) ?>
                                                    </div>
                                                    <div class="text-primary" style="font-size: 11px;"><?= htmlspecialchars(trim((string)($c->jenis ?? '')) !== '' ? $c->jenis : 'Jenis belum diisi') ?></div>
                                                    <div class="text-muted text-truncate" style="font-size: 11px;">
                                                        <i class="fas fa-phone-alt mr-1"></i><?= htmlspecialchars($phone) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted small" id="emptyStateCust">
                                        <i class="fas fa-info-circle mb-1"></i> Belum ada data customer.
                                    </div>
                                <?php endif; ?>

                                <!-- Loading More Indicator -->
                                <div id="loadingMore" class="text-center py-2 d-none">
                                    <span class="spinner-border spinner-border-sm text-primary"></span>
                                    <small class="text-muted ml-1">Memuat data berikutnya...</small>
                                </div>
                            </div>

                            <!-- Footer List Panel Kiri: Informasi Data (Tanpa Tombol Action) -->
                            <div class="p-2 bg-white border-top text-center">
                                <small class="text-muted">
                                    <i class="fas fa-database text-primary mr-1"></i>
                                    Menampilkan <span id="displayedCountText"><?= count($customers) ?></span> customer
                                </small>
                            </div>
                        </div>

                        <!-- ============================================== -->
                        <!-- PANEL KANAN: FORM DETAIL & TOOLBAR AKSI        -->
                        <!-- ============================================== -->
                        <div class="cust-detail-panel flex-grow-1 d-flex flex-column bg-white" style="min-width: 0;">

                            <!-- 1. Header Panel Kanan: Judul Customer & Toolbar Aksi Sisi Kanan -->
                            <div class="cust-header-bar p-3 bg-white border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                                <div class="d-flex align-items-center" style="gap: 12px; min-width: 0;">
                                    <div style="min-width: 0;">
                                                <h2 class="h4 font-weight-normal text-dark text-truncate mb-0" id="formTitle">
                                            Pilih Customer di Sisi Kiri
                                        </h2>
                                                <small class="text-muted text-truncate d-block d-none" id="headerSubtitle">
                                            Klik salah satu customer dari daftar untuk melihat atau mengedit informasi lengkap.
                                        </small>
                                    </div>
                                </div>

                                <!-- TOOLBAR AKSI DI SISI KANAN: TAMBAH, EDIT, HAPUS, IMPORT/EXPORT SALES & TC, REFRESH -->
                                <div class="cust-actions d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="newCustomer()" title="Tambah data customer baru">
                                        <i class="fas fa-plus mr-1"></i> Baru
                                    </button>
                                    <button type="button" id="btnEditHeader" class="btn btn-outline-primary btn-sm font-weight-bold" onclick="editCustomer()" disabled title="Edit customer yang sedang dipilih">
                                        <i class="fas fa-pencil-alt mr-1"></i> Edit
                                    </button>
                                    <button type="button" id="btnDeleteHeader" class="btn btn-outline-danger btn-sm font-weight-bold" onclick="deleteCustomer()" disabled title="Hapus customer yang sedang dipilih">
                                        <i class="fas fa-trash-alt mr-1"></i> Hapus
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="openSalesTcBulkModal()" title="Update massal data customer (Sales & TC) via Excel">
                                        <i class="fas fa-file-excel mr-1"></i> Update
                                    </button>
                                    <button type="button" class="btn btn-outline-info btn-sm" onclick="$('#modalCustomerImport').modal('show')" title="Import dan update customer dari CSV">
                                        <i class="fas fa-file-upload mr-1"></i> Import CSV
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="location.reload()" title="Muat ulang halaman">
                                        <i class="fas fa-sync-alt mr-1"></i> Refresh
                                    </button>
                                </div>
                            </div>

                            <!-- 2. Form Customer (Flex column dengan body scroll & footer sticky di bawah) -->
                            <form id="formCustomer" onsubmit="saveCustomer(event)" class="d-flex flex-column flex-grow-1" style="min-height: 0; margin-bottom: 0;">
                                <input type="hidden" name="id" id="custId">

                                <!-- Form Body: Scrollable -->
                                <div class="cust-form-body flex-grow-1 overflow-auto p-3 bg-light" style="scrollbar-width: thin;">
                                    <!-- Nav Tabs Bootstrap Standar -->
                                    <ul class="nav nav-tabs mb-3" id="customerTabs">
                                        <li class="nav-item">
                                            <a class="nav-link active font-weight-bold" data-toggle="tab" href="#tabUmum">
                                                <i class="fas fa-id-card text-primary mr-1"></i> Informasi Umum & Finansial
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link font-weight-bold" data-toggle="tab" href="#tabAlamat">
                                                <i class="fas fa-map-marker-alt text-danger mr-1"></i> Alamat & Operasional Kios
                                            </a>
                                        </li>
                                    </ul>

                                    <div class="tab-content">
                                        <!-- TAB 1: INFORMASI UMUM & FINANSIAL -->
                                        <div class="tab-pane fade show active" id="tabUmum">
                                            <div class="row">
                                                <!-- Kolom Kiri: Identitas Customer -->
                                                <div class="col-md-6 mb-3">
                                                    <div class="card card-default border mb-0">
                                                        <div class="card-header bg-white py-2">
                                                            <strong class="text-primary small text-uppercase">
                                                                <i class="fas fa-user-tag mr-1"></i> Identitas Customer
                                                            </strong>
                                                        </div>
                                                        <div class="card-body p-3">
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">ID / Kode Customer :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="kd_customer" id="kd_customer" class="form-control form-control-sm field-input" placeholder="Kode Customer" readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm font-weight-bold">Nama Kios / Usaha :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="nama_kios" id="nama_kios" class="form-control form-control-sm field-input font-weight-bold" placeholder="Nama Kios" readonly required>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Kontak Person (Nama) :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="nama_customer" id="nama_customer" class="form-control form-control-sm field-input" placeholder="Nama Pemilik" readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Jenis :</label>
                                                                <div class="col-sm-7">
                                                                    <select name="jenis" id="jenis" class="form-control form-control-sm field-input" disabled>
                                                                        <option value="">Pilih jenis</option>
                                                                        <option value="customers">Customers</option>
                                                                        <option value="suplier">Suplier</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Kategori :</label>
                                                                <div class="col-sm-7"><input type="text" name="kategori" id="kategori" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">NIK / Paspor :</label>
                                                                <div class="col-sm-7"><input type="text" name="nik_paspor" id="nik_paspor" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">NPWP :</label>
                                                                <div class="col-sm-7"><input type="text" name="npwp" id="npwp" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">BRN :</label>
                                                                <div class="col-sm-7"><input type="text" name="brn" id="brn" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">No. Telepon 1 :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="telp1" id="telp1" class="form-control form-control-sm field-input" placeholder="08xxxxxxxxxx" readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">No. Telepon 2 :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="telp2" id="telp2" class="form-control form-control-sm field-input" placeholder="Nomor cadangan" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Fax :</label>
                                                                <div class="col-sm-7"><input type="text" name="fax" id="fax" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Mobile :</label>
                                                                <div class="col-sm-7"><input type="text" name="mobile" id="mobile" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Email :</label>
                                                                <div class="col-sm-7"><input type="email" name="email" id="email" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Situs Web :</label>
                                                                <div class="col-sm-7"><input type="text" name="website" id="website" class="form-control form-control-sm field-input" readonly></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Kolom Kanan: Plafon Kredit, Sales & Rute -->
                                                <div class="col-md-6 mb-3">
                                                    <div class="card card-default border mb-0">
                                                        <div class="card-header bg-white py-2">
                                                            <strong class="text-success small text-uppercase">
                                                                <i class="fas fa-hand-holding-usd mr-1"></i> Plafon Kredit & Rute
                                                            </strong>
                                                        </div>
                                                        <div class="card-body p-3">
                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm font-weight-bold">Batas Kredit (Plafon) :</label>
                                                                <div class="col-sm-7">
                                                                    <div class="input-group input-group-sm">
                                                                        <div class="input-group-prepend">
                                                                            <span class="input-group-text font-weight-bold">Rp</span>
                                                                        </div>
                                                                        <input type="text" name="plafon_aktif" id="plafon_aktif" class="form-control form-control-sm field-input text-right font-weight-bold text-success" placeholder="0" readonly>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Klasifikasi (Sales) :</label>
                                                                <div class="col-sm-7">
                                                                    <select name="nama_sales" id="nama_sales" class="form-control form-control-sm field-input" disabled><option value="">Pilih Sales</option></select>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Collection :</label>
                                                                <div class="col-sm-7">
                                                                    <select name="nama_collection" id="nama_collection" class="form-control form-control-sm field-input" disabled><option value="">Pilih Collection</option></select>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Rute Pengiriman :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="kd_rute" id="kd_rute" class="form-control form-control-sm field-input" placeholder="Kode rute" readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Regional / Wilayah :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="regional" id="regional" class="form-control form-control-sm field-input" placeholder="Wilayah regional" readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Jam Operasional :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="jam_buka_tutup" id="jam_buka_tutup" class="form-control form-control-sm field-input" placeholder="Contoh: 08.00 - 17.00" readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row mb-2">
                                                                <label class="col-sm-5 col-form-label col-form-label-sm">Karakteristik Kios :</label>
                                                                <div class="col-sm-7">
                                                                    <input type="text" name="karakteristik_kios" id="karakteristik_kios" class="form-control form-control-sm field-input" placeholder="Karakteristik kios" readonly>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- TAB 2: ALAMAT & OPERASIONAL -->
                                        <div class="tab-pane fade" id="tabAlamat">
                                            <div class="card card-default border mb-0">
                                                <div class="card-header bg-white py-2">
                                                    <strong class="text-danger small text-uppercase">
                                                        <i class="fas fa-map-marker-alt mr-1"></i> Alamat & Lokasi Kios
                                                    </strong>
                                                </div>
                                                <div class="card-body p-3">
                                                    <div class="row">
                                                        <div class="col-lg-6">
                                                            <h6 class="text-primary font-weight-bold">Alamat Utama</h6>
                                                            <div class="form-group"><label>Alamat</label><textarea name="alamat_kios" id="alamat_kios" class="form-control field-input" rows="3" readonly></textarea></div>
                                                            <div class="form-group">
                                                                <label for="titik_poin">Titik Poin Google Maps</label>
                                                                <input type="text" name="titik_poin" id="titik_poin" class="form-control field-input" placeholder="Tempel tautan Google Maps atau isi latitude,longitude" readonly>
                                                                <small class="form-text text-muted">Contoh koordinat: -6.200000,106.816666</small>
                                                                <a href="#" id="btnBukaTitikPoin" class="btn btn-sm btn-outline-primary mt-2 d-none" target="_blank" rel="noopener noreferrer">
                                                                    <i class="fas fa-map-marked-alt mr-1"></i> Buka lokasi di Google Maps
                                                                </a>
                                                            </div>
                                                            <div class="form-row"><div class="form-group col-md-8"><label>Kota</label><input name="kota" id="kota" class="form-control field-input" readonly></div><div class="form-group col-md-4"><label>ZIP</label><input name="zip" id="zip" class="form-control field-input" readonly></div></div>
                                                            <div class="form-group"><label>Negara</label><input name="negara" id="negara" class="form-control field-input" readonly></div>
                                                            <div class="form-group"><label>Alamat Pengiriman</label><textarea name="alamat_pengiriman" id="alamat_pengiriman" class="form-control field-input" rows="3" readonly></textarea></div>
                                                            <div class="form-row"><div class="form-group col-md-8"><label>Kota Pengiriman</label><input name="kota_pengiriman" id="kota_pengiriman" class="form-control field-input" readonly></div><div class="form-group col-md-4"><label>ZIP Pengiriman</label><input name="zip_pengiriman" id="zip_pengiriman" class="form-control field-input" readonly></div></div>
                                                            <div class="form-group"><label>Negara Pengiriman</label><input name="negara_pengiriman" id="negara_pengiriman" class="form-control field-input" readonly></div>
                                                        </div>
                                                        <div class="col-lg-6">
                                                            <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input field-input" name="tidak_aktif" id="tidak_aktif" value="1" disabled><label class="custom-control-label" for="tidak_aktif">Tidak Aktif</label></div>
                                                            <div class="form-group"><label>Catatan</label><textarea name="catatan" id="catatan" class="form-control field-input" rows="4" readonly></textarea></div>
                                                            <div class="form-group"><label>Kontak Person 2</label><input name="kontak_person2" id="kontak_person2" class="form-control field-input" readonly></div>
                                                            <div class="form-group"><label>Kontak Person 3</label><input name="kontak_person3" id="kontak_person3" class="form-control field-input" readonly></div>
                                                            <div class="form-group"><label>Foto Customer</label><div class="border bg-light rounded d-flex align-items-center justify-content-center text-muted" style="height: 220px"><i class="fas fa-user fa-4x"></i></div><small class="text-muted">Foto belum tersedia pada struktur data customer saat ini.</small></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. FOOTER STICKY DI PALING BAWAH HALAMAN -->
                                <!-- Memuat Tombol Baru (Kiri), Batal & Rekam (Kanan) -->
                                <div class="cust-footer-bar p-3 bg-white border-top d-flex justify-content-between align-items-center">
                                    <div>
                                        <button type="button" class="btn btn-outline-primary btn-sm px-3 font-weight-bold" onclick="newCustomer()">
                                            <i class="fas fa-plus mr-1"></i> Baru
                                        </button>
                                    </div>
                                    <div class="d-flex align-items-center" style="gap: 8px;">
                                        <button type="button" id="btnBatal" class="btn btn-secondary btn-sm px-4 font-weight-bold" onclick="cancelEdit()" disabled>
                                            <i class="fas fa-times mr-1"></i> Batal
                                        </button>
                                        <button type="submit" id="btnRekam" class="btn btn-success btn-sm px-4 font-weight-bold shadow-sm" disabled>
                                            <i class="fas fa-save mr-1"></i> Rekam
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                    </div>
                </div><!-- /card cust-main-card -->
            </div>
        </section>
    </div>

</div><!-- /wrapper -->

<style>
    /* Styling Ringan Berbasis Bootstrap 4 Sistem Karisma */
    .content-wrapper { background: #f7f7f7; }
    .content-header .container-fluid, .content > .container-fluid { max-width: none; }
    .cust-main-card {
        height: calc(100vh - 116px);
        min-height: 560px;
        border: 0;
        background: transparent;
    }

    .cust-sidebar {
        width: 310px;
        min-width: 280px;
        max-width: 340px;
        height: 100%;
        background: #f5f5f5 !important;
    }

    .cursor-pointer {
        cursor: pointer;
    }

    .cust-avatar {
        width: 80px;
        height: 80px;
        border: 1px solid #ced4da;
        font-size: 32px;
        flex-shrink: 0;
    }

    .cust-item {
        background-color: #e7e7e7;
        border: 0 !important;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .cust-item:hover {
        background-color: #d8eaf2;
    }

    .cust-item.active-item {
        background-color: #56a7c7 !important;
        border: 0 !important;
    }

    .cust-item.active-item .cust-title {
        color: #ffffff !important;
    }

    .cust-item.active-item .text-muted,
    .cust-item.active-item .badge { color: #fff !important; }
    .cust-header-bar { min-height: 76px; padding: 14px 22px !important; }
    .cust-form-body { background: #fff !important; padding: 8px 22px !important; }
    #customerTabs { border-bottom: 0; margin-bottom: 12px !important; }
    #customerTabs .nav-link { border: 0; border-radius: 0; color: #005b8e; padding: 7px 12px; }
    #customerTabs .nav-link.active { color: #fff; background: #1682b4; }
    .cust-form-body .card { border: 0 !important; box-shadow: none !important; }
    .cust-form-body .card-header { display: none; }
    .cust-form-body .card-body { padding: 0 !important; }
    .cust-form-body .form-group { margin-bottom: 10px; }
    .cust-form-body .form-control,
    .cust-form-body .input-group-text { border-radius: 0; background-color: #e9e9e9; border-color: #e9e9e9; }
    .cust-form-body .form-control:not([readonly]):not([disabled]) { background: #fff; border-color: #ced4da; }
    .cust-form-body label { font-size: 13px; font-weight: 400; }
    .cust-footer-bar { padding: 10px 22px !important; }

    .field-input[readonly],
    .field-input[disabled] {
        background-color: #f8f9fa !important;
        cursor: default;
    }

    .field-input:not([readonly]):not([disabled]) {
        background-color: #ffffff !important;
    }

    .field-input:not([readonly]):not([disabled]):focus {
        border-color: #007bff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
    }

    @media (max-width: 767.98px) {
        .cust-main-card {
            height: auto;
        }

        .cust-sidebar {
            width: 100%;
            max-width: 100%;
            height: 320px;
        }
        .cust-avatar { width: 58px; height: 58px; font-size: 24px; }
        .cust-header-bar { align-items: flex-start !important; }
    }
</style>

<script>
    let currentId = null;
    let isEditing = false;
    let currentOffset = 50;
    let isLoadingMore = false;
    let hasMoreData = true;
    let searchDebounceTimer = null;
    let currentSearchQuery = '';

    $(document).ready(function() {
        loadCustomerAssignmentOptions();
        $('#nama_sales, #nama_collection').select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: 'Pilih atau cari...',
            allowClear: true
        });

        // ============================================================
        // Pencarian Cepat via AJAX (Debounce 250ms)
        // ============================================================
        $('#searchCustomer').on('input', function() {
            const q = $(this).val().trim();
            currentSearchQuery = q;

            if (q.length > 0) {
                $('#btnClearSearch').removeClass('d-none');
            } else {
                $('#btnClearSearch').addClass('d-none');
            }

            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(function() {
                fetchCustomerList(q, 0, true);
            }, 250);
        });

        $('#btnClearSearch').on('click', function() {
            $('#searchCustomer').val('');
            $(this).addClass('d-none');
            currentSearchQuery = '';
            fetchCustomerList('', 0, true);
            $('#searchCustomer').focus();
        });

        // ============================================================
        // Infinite Scroll pada List Customer (Muat Otomatis saat Scroll Dasar)
        // ============================================================
        $('#customerList').on('scroll', function() {
            if (isLoadingMore || !hasMoreData) return;

            const container = $(this);
            if (container.scrollTop() + container.innerHeight() >= container[0].scrollHeight - 60) {
                $('#loadingMore').removeClass('d-none');
                fetchCustomerList(currentSearchQuery, currentOffset, false);
                setTimeout(function() { $('#loadingMore').addClass('d-none'); }, 600);
            }
        });

        // ============================================================
        // Pilih Customer dari List (Delegated Event)
        // ============================================================
        $(document).on('click', '.cust-item', function(e) {
            e.preventDefault();
            if (isEditing) {
                if (!confirm('Ada perubahan yang belum disimpan. Lanjut pindah customer?')) return;
                disableForm();
            }

            $('.cust-item').removeClass('active-item');
            $(this).addClass('active-item');

            const id = $(this).attr('data-id') || $(this).data('id');
            if (id) {
                loadDetail(id);
            }
        });

        // Format angka ribuan pada field plafon saat diedit
        $('#plafon_aktif').on('input', function() {
            let val = $(this).val().replace(/\D/g, '');
            if (val) {
                val = parseInt(val, 10).toLocaleString('id-ID');
            }
            $(this).val(val);
        });

    }); // end document.ready

    // ============================================================
    // Fungsi Fetch Customer List dari Server via AJAX
    // ============================================================
    function fetchCustomerList(query, offset, resetList) {
        if (resetList) {
            currentOffset = 0;
            hasMoreData = true;
            $('#searchIcon').addClass('d-none');
            $('#searchSpinner').removeClass('d-none');
        }

        isLoadingMore = true;

        $.ajax({
            url: "<?= base_url('data_customers/get_list') ?>",
            type: "GET",
            data: {
                q: query,
                offset: offset,
                limit: 50
            },
            dataType: "json",
            success: function(res) {
                $('#searchIcon').removeClass('d-none');
                $('#searchSpinner').addClass('d-none');
                isLoadingMore = false;

                if (!res || !res.data) return;

                hasMoreData = res.has_more;
                currentOffset = offset + res.data.length;

                if (resetList) {
                    $('#customerList .cust-item').remove();
                }

                if (res.data.length === 0 && resetList) {
                    if ($('#emptyStateCust').length === 0) {
                        $('#customerList').prepend('<div class="text-center py-4 text-muted small" id="emptyStateCust"><i class="fas fa-search mb-1 d-block text-secondary"></i> Tidak ditemukan customer dengan kata kunci tersebut.</div>');
                    }
                    $('#displayedCountText').text('0');
                    return;
                }

                $('#emptyStateCust').remove();

                let html = '';
                $.each(res.data, function(i, c) {
                    const label = (c.nama_kios || c.nama_customer || '— Tanpa Nama —').trim();
                    const phone = (c.telp1 || '-').trim();
                    const initial = label.charAt(0).toUpperCase() || 'C';
                    const activeClass = (currentId && currentId == c.id) ? 'active-item' : '';

                    html += `
                        <div class="cust-item card mb-1 border cursor-pointer ${activeClass}"
                             data-id="${c.id}"
                             data-label="${escapeHtml(label)}">
                            <div class="card-body p-2 d-flex align-items-center">
                                <div class="cust-avatar bg-white text-secondary rounded mr-2 d-flex align-items-center justify-content-center">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="cust-info flex-grow-1 overflow-hidden" style="min-width: 0;">
                                    <div class="font-weight-bold text-truncate small text-dark cust-title">
                                        ${escapeHtml(label)}
                                    </div>
                                    <div class="text-primary" style="font-size: 11px;">${escapeHtml((c.jenis || '').trim() || 'Jenis belum diisi')}</div>
                                    <div class="text-muted text-truncate" style="font-size: 11px;">
                                        <i class="fas fa-phone-alt mr-1"></i>${escapeHtml(phone)}
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                if (resetList) {
                    $('#customerList').html(html);
                } else {
                    $('#customerList').append(html);
                }

                $('#displayedCountText').text($('#customerList .cust-item').length);
            },
            error: function() {
                $('#searchIcon').removeClass('d-none');
                $('#searchSpinner').addClass('d-none');
                isLoadingMore = false;
            }
        });
    }

    // ============================================================
    // Load Detail Customer via AJAX
    // ============================================================
    function loadDetail(id) {
        if (!id) return;
        currentId = id;

        // Feedback loading
        $('#formTitle').html('<span class="spinner-border spinner-border-sm text-primary mr-1"></span> Memuat data customer...');
        $('#headerSubtitle').html('<span class="text-muted small">Mengambil informasi detail...</span>');

        $.ajax({
            url: "<?= base_url('data_customers/get_detail') ?>",
            type: "GET",
            data: { id: id },
            dataType: "json",
            success: function(data) {
                if (!data) {
                    Swal.fire('Error', 'Data customer tidak ditemukan.', 'error');
                    $('#formTitle').text('Pilih Customer di Sisi Kiri');
                    return;
                }
                fillForm(data);
                disableForm();

                const label = data.nama_kios || data.nama_customer || '— Tanpa Nama —';
                $('#formTitle').text(label);

                let subInfo = [];
                if (data.kd_customer) subInfo.push('Kode: <strong class="text-primary">' + escapeHtml(data.kd_customer) + '</strong>');
                if (data.nama_sales) subInfo.push('Sales: <strong>' + escapeHtml(data.nama_sales) + '</strong>');
                if (data.nama_collection) subInfo.push('Collection: <strong>' + escapeHtml(data.nama_collection) + '</strong>');
                if (data.kd_rute) subInfo.push('Rute: <strong>' + escapeHtml(data.kd_rute) + '</strong>');
                if (data.regional) subInfo.push('Wilayah: <strong>' + escapeHtml(data.regional) + '</strong>');

                $('#headerSubtitle').html(subInfo.length ? subInfo.join(' &middot; ') : 'Detail data customer');
                $('#headerIcon').attr('class', 'fas fa-store fa-lg mt-1 text-primary');

                // Aktifkan tombol Edit dan Hapus di Header Kanan
                $('#btnEditHeader').prop('disabled', false);
                $('#btnDeleteHeader').prop('disabled', false);
            },
            error: function(xhr, status, err) {
                $('#formTitle').text('Gagal memuat data');
                $('#headerSubtitle').html('<span class="text-danger small">Gagal mengambil detail customer dari server.</span>');
                Swal.fire('Error', 'Gagal memuat detail data customer.', 'error');
            }
        });
    }

    function fillForm(data) {
        $('#custId').val(data.id || '');
        $('#kd_customer').val(data.kd_customer || '');
        $('#nama_kios').val(data.nama_kios || '');
        setAssignmentValue('#nama_sales', data.nama_sales || '');
        setAssignmentValue('#nama_collection', data.nama_collection || '');
        $('#nama_customer').val(data.nama_customer || '');
        const jenisRaw = (data.jenis || '').toString().trim();
        const jenisNormalized = jenisRaw.toLowerCase();
        const jenisValue = ['customer', 'customers', 'customer/kios'].includes(jenisNormalized)
            ? 'customers'
            : (['supplier', 'suplier', 'suppliers', 'supliers'].includes(jenisNormalized) ? 'suplier' : jenisRaw);
        if (jenisValue && $('#jenis option').filter(function() { return this.value === jenisValue; }).length === 0) {
            $('#jenis').append(new Option(jenisRaw, jenisValue, false, false));
        }
        $('#jenis').val(jenisValue);
        $('#kategori').val(data.kategori || '');
        $('#nik_paspor').val(data.nik_paspor || '');
        $('#npwp').val(data.npwp || '');
        $('#brn').val(data.brn || '');
        $('#fax').val(data.fax || '');
        $('#mobile').val(data.mobile || '');
        $('#email').val(data.email || '');
        $('#website').val(data.website || '');
        $('#kd_rute').val(data.kd_rute || '');
        $('#telp1').val(data.telp1 || '');
        $('#telp2').val(data.telp2 || '');

        const plafon = parseFloat(data.plafon_aktif) || 0;
        $('#plafon_aktif').val(plafon > 0 ? plafon.toLocaleString('id-ID') : '0');

        $('#regional').val(data.regional || '');
        $('#jam_buka_tutup').val(data.jam_buka_tutup || '');
        $('#karakteristik_kios').val(data.karakteristik_kios || '');
        $('#alamat_kios').val(data.alamat_kios || data.alamat || '');
        $('#titik_poin').val(data.titik_poin || '');
        updateTitikPoinLink(data.titik_poin || '');
        $('#kota').val(data.kota || '');
        $('#zip').val(data.zip || '');
        $('#negara').val(data.negara || '');
        $('#alamat_pengiriman').val(data.alamat_pengiriman || '');
        $('#kota_pengiriman').val(data.kota_pengiriman || '');
        $('#zip_pengiriman').val(data.zip_pengiriman || '');
        $('#negara_pengiriman').val(data.negara_pengiriman || '');
        $('#kontak_person2').val(data.kontak_person2 || '');
        $('#kontak_person3').val(data.kontak_person3 || '');
        $('#catatan').val(data.catatan || '');
        $('#tidak_aktif').prop('checked', data.tidak_aktif == 1);
    }

    function updateTitikPoinLink(value) {
        const rawValue = (value || '').toString().trim();
        const link = $('#btnBukaTitikPoin');
        let mapUrl = '';

        if (/^https?:\/\//i.test(rawValue)) {
            mapUrl = rawValue;
        } else if (/^-?\d{1,2}(?:\.\d+)?\s*,\s*-?\d{1,3}(?:\.\d+)?$/.test(rawValue)) {
            mapUrl = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(rawValue);
        }

        if (mapUrl) {
            link.attr('href', mapUrl).removeClass('d-none');
        } else {
            link.attr('href', '#').addClass('d-none');
        }
    }

    $('#titik_poin').on('input change', function() {
        updateTitikPoinLink($(this).val());
    });

    function setAssignmentValue(selector, value) {
        const select = $(selector);
        const cleanValue = (value || '').toString();
        if (cleanValue && select.find('option').filter(function() { return this.value === cleanValue; }).length === 0) {
            select.append(new Option(cleanValue, cleanValue, false, false));
        }
        select.val(cleanValue).trigger('change');
    }

    function loadCustomerAssignmentOptions() {
        $.getJSON("<?= base_url('data_customers/get_filter_options') ?>", function(res) {
            if (!res || res.status !== 'success') return;
            const salesSelect = $('#nama_sales');
            const collectionSelect = $('#nama_collection');
            (res.sales || []).forEach(function(value) {
                if (salesSelect.find('option').filter(function() { return this.value === value; }).length === 0) {
                    salesSelect.append(new Option(value, value, false, false));
                }
            });
            (res.collection || []).forEach(function(value) {
                if (collectionSelect.find('option').filter(function() { return this.value === value; }).length === 0) {
                    collectionSelect.append(new Option(value, value, false, false));
                }
            });
            salesSelect.trigger('change.select2');
            collectionSelect.trigger('change.select2');
        });
    }

    function clearForm() {
        $('#formCustomer')[0].reset();
        $('#custId').val('');
        $('#tidak_aktif').prop('checked', false);
        $('#formTitle').text('— Tambah Customer Baru —');
        $('#headerSubtitle').html('<span class="text-success font-weight-bold">Mode Penginputan Data Baru</span>');
        $('#headerIcon').attr('class', 'fas fa-user-plus fa-lg mt-1 text-success');
    }

    // ============================================================
    // Aktifkan / Nonaktifkan Form
    // ============================================================
    function enableForm() {
        isEditing = true;
        $('.field-input').each(function() {
            if ($(this).is('select')) {
                $(this).prop('disabled', false);
            } else if ($(this).is(':checkbox')) {
                $(this).prop('disabled', false);
            } else {
                $(this).prop('readonly', false);
            }
        });

        $('#btnRekam').prop('disabled', false);
        $('#btnBatal').prop('disabled', false);
    }

    function disableForm() {
        isEditing = false;
        $('.field-input').each(function() {
            if ($(this).is('select')) {
                $(this).prop('disabled', true);
            } else if ($(this).is(':checkbox')) {
                $(this).prop('disabled', true);
            } else {
                $(this).prop('readonly', true);
            }
        });

        $('#btnRekam').prop('disabled', true);
        $('#btnBatal').prop('disabled', true);
    }

    // ============================================================
    // Aksi Tombol Pengelolaan
    // ============================================================
    function newCustomer() {
        $('.cust-item').removeClass('active-item');
        currentId = null;
        $('#btnEditHeader').prop('disabled', true);
        $('#btnDeleteHeader').prop('disabled', true);

        clearForm();
        enableForm();
        $('#customerTabs a[href="#tabUmum"]').tab('show');
        $('#kd_customer').focus();
    }

    function editCustomer() {
        if (!currentId) {
            Swal.fire('Perhatian', 'Pilih customer yang ingin diedit dari daftar terlebih dahulu!', 'warning');
            return;
        }
        enableForm();
        $('#customerTabs a[href="#tabUmum"]').tab('show');
        $('#nama_kios').focus();
    }

    function cancelEdit() {
        if (currentId) {
            loadDetail(currentId);
        } else {
            clearForm();
            disableForm();
            $('#formTitle').text('Pilih Customer di Sisi Kiri');
            $('#headerSubtitle').html('<span class="text-muted small">Klik salah satu customer dari daftar untuk melihat atau mengedit informasi lengkap.</span>');
            $('#headerIcon').attr('class', 'fas fa-store fa-lg mt-1 text-primary');
        }
    }

    function deleteCustomer() {
        if (!currentId) {
            Swal.fire('Perhatian', 'Pilih customer yang ingin dihapus terlebih dahulu!', 'warning');
            return;
        }

        const namaKios = $('#nama_kios').val() || $('#nama_customer').val() || 'Customer ini';

        Swal.fire({
            title: 'Hapus Customer?',
            html: 'Yakin ingin menghapus <strong>' + escapeHtml(namaKios) + '</strong>?<br><small class="text-danger">Tindakan ini tidak dapat dibatalkan!</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.post("<?= base_url('data_customers/delete') ?>", { id: currentId }, function(res) {
                    if (res && res.status === 'success') {
                        Swal.fire('Berhasil!', 'Data customer berhasil dihapus.', 'success')
                            .then(function() { location.reload(); });
                    } else {
                        Swal.fire('Gagal', res.message || 'Gagal menghapus data.', 'error');
                    }
                }, 'json').fail(function() {
                    Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
                });
            }
        });
    }

    function saveCustomer(e) {
        e.preventDefault();

        const rawPlafon = ($('#plafon_aktif').val() || '').toString().replace(/\./g, '').replace(',', '.');
        $('#plafon_aktif').val(rawPlafon);

        $.post("<?= base_url('data_customers/store') ?>", $('#formCustomer').serialize(), function(res) {
            if (res && res.status === 'success') {
                Swal.fire('Berhasil!', 'Data customer berhasil disimpan.', 'success')
                    .then(function() { location.reload(); });
            } else {
                Swal.fire('Gagal', res.message || 'Gagal menyimpan data.', 'error');
            }
        }, 'json').fail(function() {
            Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
    }
</script>

<!-- Modal Export Template & Import Massal Pergantian Sales & TC -->
<div class="modal fade" id="modalCustomerImport" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-file-upload mr-1"></i> Import CSV Customers</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formCustomerImport" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info small"><strong>Petunjuk:</strong> Impor mencocokkan customer berdasarkan <code>kode</code>. Kolom CSV: <code>kode</code> → Kode Customer, <code>perusahaan</code> → Nama Kios/Usaha, <code>kontak</code> → Kontak Person, <code>alamat1</code> → Alamat, <code>kota</code> → Kota, <code>kategori</code> → Kategori, <code>bataskredit</code> → Plafon. Gunakan mode Update agar plafon customer yang sudah ada diperbarui.</div>
                    <div class="form-group">
                        <label for="customerImportMode">Jenis Import</label>
                        <select class="form-control" name="mode" id="customerImportMode"><option value="update">Update customer yang sudah ada</option><option value="add">Tambah customer baru</option></select>
                    </div>
                    <div class="form-group">
                        <label for="customerImportFile">Pilih File CSV (.csv)</label>
                        <input class="form-control-file border rounded p-2" type="file" name="file_csv" id="customerImportFile" accept=".csv" required>
                    </div>
                    <div class="custom-control custom-checkbox" id="customerIgnoreEmptyWrap">
                        <input type="checkbox" class="custom-control-input" name="ignore_empty" id="customerIgnoreEmpty" value="1" checked>
                        <label class="custom-control-label" for="customerIgnoreEmpty">Abaikan sel kosong saat update</label>
                    </div>
                    <div class="small mt-3" id="customerImportResult"></div>
                </div>
                <div class="modal-footer">
                    <a href="<?= base_url('data_customers/template_csv') ?>" class="btn btn-outline-warning btn-sm mr-auto"><i class="fas fa-download mr-1"></i> Unduh Template CSV</a>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnCustomerImport"><i class="fas fa-upload mr-1"></i> Proses Import &amp; Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $('#customerImportMode').on('change', function() {
        $('#customerIgnoreEmptyWrap').toggle(this.value === 'update');
    });
    $('#formCustomerImport').on('submit', function(event) {
        event.preventDefault();
        var formData = new FormData(this);
        formData.set('ignore_empty', $('#customerIgnoreEmpty').is(':checked') ? '1' : '0');
        $('#btnCustomerImport').prop('disabled', true);
        $('#customerImportResult').html('<span class="text-info">Memproses file...</span>');
        $.ajax({url: "<?= base_url('data_customers/import_csv') ?>", method: 'POST', data: formData, processData: false, contentType: false, dataType: 'json'})
            .done(function(res) {
                var cls = res.status === 'success' ? 'text-success' : (res.status === 'warning' ? 'text-warning' : 'text-danger');
                var detail = res.counts ? '<br>Ditambah: ' + res.counts.added + ', diperbarui: ' + res.counts.updated + ', dilewati: ' + res.counts.skipped + ', gagal: ' + res.counts.errors : '';
                if (res.error_rows && res.error_rows.length) {
                    detail += '<br>Baris bermasalah: ' + res.error_rows.map(function(item) { return item.line + ' (' + item.message + ')'; }).join(', ');
                }
                $('#customerImportResult').html('<span class="' + cls + '">' + escapeHtml(res.message || 'Selesai') + detail + '</span>');
                if (res.status === 'success' || res.status === 'warning') setTimeout(function() { location.reload(); }, 2500);
            }).fail(function(xhr) {
                var message = 'Gagal menghubungi server untuk memproses CSV.';
                if (xhr.responseJSON && xhr.responseJSON.message) message = xhr.responseJSON.message;
                else if (xhr.responseText) message += ' (HTTP ' + xhr.status + ')';
                $('#customerImportResult').html('<span class="text-danger">' + escapeHtml(message) + '</span>');
            }).always(function() { $('#btnCustomerImport').prop('disabled', false); });
    });
</script>

<div class="modal fade" id="modalSalesTcBulk" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title font-weight-bold mb-0">
                    <i class="fas fa-file-excel mr-1"></i> Update Customers (Sales & TC)
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Langkah 1: Download Template -->
                <div class="card border mb-3">
                    <div class="card-header bg-light py-2">
                        <strong class="small text-uppercase text-primary">
                            <i class="fas fa-download mr-1"></i> Langkah 1: Export Template Excel (.xlsx)
                        </strong>
                    </div>
                    <div class="card-body py-3">
                        <div class="form-row align-items-start">
                            <div class="form-group col-md-5 mb-2 mb-md-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="small font-weight-bold mb-0">Filter Sales Saat Ini (Bisa Pilih Banyak)</label>
                                    <div class="custom-control custom-checkbox custom-control-inline mr-0">
                                        <input type="checkbox" class="custom-control-input" id="chkAllSales" checked onchange="toggleAllSales(this.checked)">
                                        <label class="custom-control-label small font-weight-bold text-primary" for="chkAllSales">Pilih Semua</label>
                                    </div>
                                </div>
                                <div id="bulkSalesCheckboxList" class="border rounded bg-light p-2" style="max-height: 115px; overflow-y: auto;">
                                    <div class="text-muted small">Memuat daftar sales...</div>
                                </div>
                            </div>
                            <div class="form-group col-md-4 mb-2 mb-md-0">
                                <div class="mb-2">
                                    <label class="small font-weight-bold mb-1">Filter TC Saat Ini</label>
                                    <select id="bulkFilterCollection" class="form-control form-control-sm" onchange="updateExportTargetCount()">
                                        <option value="">-- Pilih Semua (Semua TC) --</option>
                                        <option value="__EMPTY__">-- Belum Ada TC (Kosong) --</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="small font-weight-bold mb-1">Filter Rute</label>
                                    <select id="bulkFilterRute" class="form-control form-control-sm" onchange="updateExportTargetCount()">
                                        <option value="">-- Pilih Semua (Semua Rute) --</option>
                                        <option value="__EMPTY__">-- Tanpa Rute (Kosong) --</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-md-3 mb-0 d-flex flex-column justify-content-end" style="min-height: 115px;">
                                <span class="badge badge-info px-2 py-2 mb-2 text-wrap" id="lblExportTargetCount">Menghitung data...</span>
                                <button type="button" id="btnDownloadSalesTcTemplate" class="btn btn-success btn-sm btn-block font-weight-bold" onclick="downloadSalesTcTemplate()">
                                    <i class="fas fa-file-download mr-1"></i> Download Template Excel
                                </button>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Centang <strong>Pilih Semua</strong> untuk mendownload semua customer, atau hilangkan centangnya lalu pilih satu/beberapa sales yang diinginkan. Isi kolom <strong>Sales Baru</strong> (kolom I) dan/atau <strong>TC Baru</strong> (kolom J) hanya pada baris yang berubah.
                        </small>
                    </div>
                </div>

                <!-- Langkah 2: Upload & Preview -->
                <div class="card border mb-0">
                    <div class="card-header bg-light py-2">
                        <strong class="small text-uppercase text-info">
                            <i class="fas fa-upload mr-1"></i> Langkah 2: Upload File & Preview Perubahan
                        </strong>
                    </div>
                    <div class="card-body py-3">
                        <div class="form-row align-items-center">
                            <div class="col-md-8 mb-2 mb-md-0">
                                <input type="file" id="fileSalesTcImport" class="form-control-file border rounded p-1 bg-light" accept=".xlsx,.xls,.csv">
                            </div>
                            <div class="col-md-4">
                                <button type="button" id="btnPreviewSalesTc" class="btn btn-info btn-sm btn-block font-weight-bold" onclick="previewSalesTcImport()">
                                    <i class="fas fa-search mr-1"></i> Upload & Cek Preview
                                </button>
                            </div>
                        </div>

                        <div id="bulkPreviewSection" class="mt-3 d-none">
                            <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center py-2 mb-2" style="gap: 8px;">
                                <div class="small">
                                    <span class="badge badge-secondary mr-1">Total Baris: <span id="lblBulkTotal">0</span></span>
                                    <span class="badge badge-success mr-1">Akan Diubah: <span id="lblBulkChanged">0</span></span>
                                    <span class="badge badge-light border mr-1">Tidak Berubah: <span id="lblBulkUnchanged">0</span></span>
                                    <span class="badge badge-danger">Tidak Ditemukan: <span id="lblBulkNotFound">0</span></span>
                                </div>
                            </div>

                            <div class="table-responsive" style="max-height: 290px;">
                                <table class="table table-sm table-bordered table-hover mb-0 small">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 55px;">Baris</th>
                                            <th style="width: 110px;">Kode Cust</th>
                                            <th>Nama Kios</th>
                                            <th>Sales (Lama &rarr; Baru)</th>
                                            <th>TC (Lama &rarr; Baru)</th>
                                            <th style="width: 110px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bulkPreviewTbody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 bg-light">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
                <button type="button" id="btnApplySalesTc" class="btn btn-sm btn-primary font-weight-bold d-none" onclick="applySalesTcImport()">
                    <i class="fas fa-save mr-1"></i> Simpan Perubahan (<span id="lblApplyCount">0</span>)
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let bulkFilterLoaded = false;
    let pendingBulkUpdates = [];

    function openSalesTcBulkModal() {
        $('#modalSalesTcBulk').modal('show');
        if (!bulkFilterLoaded) {
            $.getJSON("<?= base_url('data_customers/get_filter_options') ?>", function(res) {
                if (!res || res.status !== 'success') return;
                bulkFilterLoaded = true;

                const salesBox = $('#bulkSalesCheckboxList');
                salesBox.empty();

                const salesList = (res.sales || []).slice();
                salesList.forEach(function(v, idx) {
                    const id = 'chkSalesItem_' + idx;
                    salesBox.append(
                        '<div class="custom-control custom-checkbox custom-control-inline mb-1" style="min-width: 140px;">' +
                            '<input type="checkbox" class="custom-control-input chk-bulk-sales" id="' + id + '" value="' + escapeHtml(v) + '" checked onchange="onSalesCheckboxChange()">' +
                            '<label class="custom-control-label small" for="' + id + '">' + escapeHtml(v) + '</label>' +
                        '</div>'
                    );
                });
                salesBox.append(
                    '<div class="custom-control custom-checkbox custom-control-inline mb-1" style="min-width: 140px;">' +
                        '<input type="checkbox" class="custom-control-input chk-bulk-sales" id="chkSalesItem_empty" value="__EMPTY__" checked onchange="onSalesCheckboxChange()">' +
                        '<label class="custom-control-label small text-muted" for="chkSalesItem_empty"><em>Belum Ada Sales (Kosong)</em></label>' +
                    '</div>'
                );

                (res.collection || []).forEach(function(v) {
                    $('#bulkFilterCollection').append('<option value="' + escapeHtml(v) + '">' + escapeHtml(v) + '</option>');
                });
                (res.rute || []).forEach(function(v) {
                    $('#bulkFilterRute').append('<option value="' + escapeHtml(v) + '">' + escapeHtml(v) + '</option>');
                });
                updateExportTargetCount();
            });
        } else {
            updateExportTargetCount();
        }
    }

    function toggleAllSales(isChecked) {
        $('.chk-bulk-sales').prop('checked', isChecked);
        updateExportTargetCount();
    }

    function onSalesCheckboxChange() {
        const totalItems = $('.chk-bulk-sales').length;
        const checkedItems = $('.chk-bulk-sales:checked').length;
        $('#chkAllSales').prop('checked', totalItems > 0 && checkedItems === totalItems);
        updateExportTargetCount();
    }

    function getSelectedSalesParams() {
        const isAll = $('#chkAllSales').is(':checked');
        const selected = [];
        if (!isAll) {
            $('.chk-bulk-sales:checked').each(function() {
                selected.push($(this).val());
            });
        }
        return {
            sales_all: isAll ? '1' : '0',
            sales: selected,
            collection: $('#bulkFilterCollection').val() || '',
            rute: $('#bulkFilterRute').val() || ''
        };
    }

    function updateExportTargetCount() {
        const params = getSelectedSalesParams();
        $('#lblExportTargetCount').removeClass('badge-danger badge-success').addClass('badge-info').text('Menghitung data...');
        $.getJSON("<?= base_url('data_customers/count_export_targets') ?>", params, function(res) {
            const total = (res && res.status === 'success') ? parseInt(res.total || 0, 10) : 0;
            const badge = $('#lblExportTargetCount');
            const btn = $('#btnDownloadSalesTcTemplate');
            if (total > 0) {
                badge.removeClass('badge-info badge-danger').addClass('badge-success')
                    .text('Siap download: ' + total.toLocaleString('id-ID') + ' customer');
                btn.prop('disabled', false);
            } else {
                badge.removeClass('badge-info badge-success').addClass('badge-danger')
                    .text(params.sales_all === '0' && !params.sales.length ? 'Pilih minimal 1 sales' : 'Tidak ada customer (0 data)');
                btn.prop('disabled', true);
            }
        });
    }

    function downloadSalesTcTemplate() {
        const params = $.param(getSelectedSalesParams());
        window.location.href = "<?= base_url('data_customers/export_sales_tc_template') ?>?" + params;
    }

    function previewSalesTcImport() {
        const fileInput = document.getElementById('fileSalesTcImport');
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
            Swal.fire('Perhatian', 'Silakan pilih file Excel (.xlsx / .xls / .csv) terlebih dahulu.', 'warning');
            return;
        }

        const formData = new FormData();
        formData.append('file_excel', fileInput.files[0]);

        const btn = $('#btnPreviewSalesTc');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Membaca...');

        $.ajax({
            url: "<?= base_url('data_customers/import_sales_tc_preview') ?>",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (!res || res.status !== 'success') {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal membaca file.', 'error');
                    return;
                }

                pendingBulkUpdates = res.updates || [];
                $('#lblBulkTotal').text(res.total_rows || 0);
                $('#lblBulkChanged').text(res.changed_count || 0);
                $('#lblBulkUnchanged').text(res.unchanged_count || 0);
                $('#lblBulkNotFound').text(res.not_found_count || 0);
                $('#lblApplyCount').text(pendingBulkUpdates.length);

                const tbody = $('#bulkPreviewTbody');
                tbody.empty();

                if (!res.preview || !res.preview.length) {
                    tbody.html('<tr><td colspan="6" class="text-center text-muted py-3">Tidak ada perubahan data yang ditemukan pada file ini.</td></tr>');
                } else {
                    res.preview.forEach(function(item) {
                        const isNotFound = item.status === 'NOT_FOUND';
                        const salesHtml = item.sales_changed
                            ? '<span class="text-muted">' + escapeHtml(item.old_sales || '-') + '</span> &rarr; <strong class="text-primary">' + escapeHtml(item.new_sales || '(kosong)') + '</strong>'
                            : '<span class="text-muted">' + escapeHtml(item.old_sales || '-') + '</span>';
                        const tcHtml = item.tc_changed
                            ? '<span class="text-muted">' + escapeHtml(item.old_tc || '-') + '</span> &rarr; <strong class="text-success">' + escapeHtml(item.new_tc || '(kosong)') + '</strong>'
                            : '<span class="text-muted">' + escapeHtml(item.old_tc || '-') + '</span>';
                        const badge = isNotFound
                            ? '<span class="badge badge-danger">Tidak Ditemukan</span>'
                            : '<span class="badge badge-success">Update (' + escapeHtml(item.note) + ')</span>';

                        tbody.append(
                            '<tr class="' + (isNotFound ? 'table-danger' : '') + '">' +
                                '<td>' + item.row_num + '</td>' +
                                '<td><strong>' + escapeHtml(item.kd_customer) + '</strong></td>' +
                                '<td>' + escapeHtml(item.nama_kios) + '</td>' +
                                '<td>' + salesHtml + '</td>' +
                                '<td>' + tcHtml + '</td>' +
                                '<td>' + badge + '</td>' +
                            '</tr>'
                        );
                    });
                }

                $('#bulkPreviewSection').removeClass('d-none');
                if (pendingBulkUpdates.length > 0) {
                    $('#btnApplySalesTc').removeClass('d-none');
                } else {
                    $('#btnApplySalesTc').addClass('d-none');
                }
            },
            error: function() {
                Swal.fire('Error', 'Gagal mengunggah atau memproses file.', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-search mr-1"></i> Upload & Cek Preview');
            }
        });
    }

    function applySalesTcImport() {
        if (!pendingBulkUpdates.length) return;

        Swal.fire({
            title: 'Simpan Perubahan Massal?',
            html: 'Sebanyak <strong>' + pendingBulkUpdates.length + '</strong> customer akan diperbarui data Sales / TC-nya.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Simpan Sekarang',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) return;

            const btn = $('#btnApplySalesTc');
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

            $.post("<?= base_url('data_customers/import_sales_tc_apply') ?>", {
                updates: JSON.stringify(pendingBulkUpdates)
            }, function(res) {
                if (res && res.status === 'success') {
                    Swal.fire('Berhasil!', res.message || 'Data Sales & TC berhasil diperbarui.', 'success')
                        .then(function() { location.reload(); });
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan perubahan.', 'error');
                    btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan (' + pendingBulkUpdates.length + ')');
                }
            }, 'json').fail(function() {
                Swal.fire('Error', 'Gagal terhubung ke server.', 'error');
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan (' + pendingBulkUpdates.length + ')');
            });
        });
    }
</script>
