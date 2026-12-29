<?php
$envProfiles = isset($env_profiles) && is_array($env_profiles) ? $env_profiles : [];
$activeEnv = isset($active_env) && isset($envProfiles[$active_env]) ? (string)$active_env : 'local';
$apiBase = isset($api_base_url) ? (string)$api_base_url : rtrim(base_url('api/v1'), '/');
$canManageKeys = !empty($can_manage_keys);
$clientList = isset($clients) && is_array($clients) ? $clients : [];
$defaultKey = isset($default_test_key) ? (string)$default_test_key : '';
$logSum = isset($log_summary) && is_array($log_summary) ? $log_summary : [];
$groups = isset($endpoint_groups) && is_array($endpoint_groups) ? $endpoint_groups : [];
$actorDefault = isset($actor_default_name) ? (string)$actor_default_name : 'Developer';
?>
<style>
    .api-docs-page .hero-banner {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #1788b8 100%);
        color: #fff;
        border-radius: 12px;
        padding: 22px 24px;
        margin-bottom: 18px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, .14);
        transition: background .3s ease;
    }
    .api-docs-page .hero-banner.env-production-active {
        background: linear-gradient(135deg, #0f172a 0%, #3b1d36 55%, #991b1b 100%);
    }
    .api-docs-page .hero-base-box {
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .24);
        border-radius: 8px;
        padding: 8px 12px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .api-docs-page .env-switch-group {
        display: inline-flex;
        align-items: center;
        background: rgba(15, 23, 42, .55);
        border: 1px solid rgba(255, 255, 255, .22);
        border-radius: 8px;
        padding: 3px;
        gap: 4px;
    }
    .api-docs-page .env-switch-btn {
        border: 0;
        background: transparent;
        color: rgba(255, 255, 255, .78);
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 6px;
        cursor: pointer;
        transition: all .2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .api-docs-page .env-switch-btn:hover {
        color: #fff;
        background: rgba(255, 255, 255, .12);
    }
    .api-docs-page .env-switch-btn.active[data-env="local"] {
        background: #0ea5e9;
        color: #fff;
        box-shadow: 0 2px 8px rgba(14, 165, 233, .45);
    }
    .api-docs-page .env-switch-btn.active[data-env="production"] {
        background: #ef4444;
        color: #fff;
        box-shadow: 0 2px 8px rgba(239, 68, 68, .45);
    }
    .api-docs-page .env-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        background: currentColor;
        opacity: .85;
    }
    .api-docs-page .method-badge {
        font-size: 11px;
        font-weight: 800;
        padding: 4px 8px;
        border-radius: 5px;
        letter-spacing: .4px;
        min-width: 68px;
        text-align: center;
        display: inline-block;
    }
    .api-docs-page .method-GET { background: #dcfce7; color: #166534; }
    .api-docs-page .method-POST { background: #dbeafe; color: #1d4ed8; }
    .api-docs-page .method-PUT,
    .api-docs-page .method-PATCH { background: #fef3c7; color: #92400e; }
    .api-docs-page .method-DELETE { background: #fee2e2; color: #991b1b; }
    .api-docs-page pre.code-block {
        background: #0f172a;
        color: #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        font-size: 12.5px;
        line-height: 1.5;
        overflow-x: auto;
        margin-bottom: 0;
        max-height: 360px;
    }
    .api-docs-page .endpoint-card {
        border: 1px solid #dbe3ec;
        border-radius: 10px;
        margin-bottom: 14px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .03);
    }
    .api-docs-page .endpoint-header {
        padding: 12px 16px;
        cursor: pointer;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .api-docs-page .endpoint-header:hover {
        background: #eef6fb;
    }
    .api-docs-page .kpi-mini {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
    }
    .api-docs-page .kpi-mini .label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
    }
    .api-docs-page .kpi-mini .val {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
    }
    .api-docs-page .diff-row-changed {
        background-color: #fffbeb;
    }
</style>

<body class="hold-transition sidebar-mini sidebar-collapse">
    <div class="wrapper api-docs-page">
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>" alt="KARISMA ERP" height="150" width="300">
        </div>

        <?php $this->load->view('partial/main/navbar') ?>
        <?php $this->load->view('partial/main/sidebar') ?>

        <div class="content-wrapper">
            <section class="content pt-3">
                <div class="container-fluid">
                    <div id="apiDocsHeroBanner" class="hero-banner <?= $activeEnv === 'production' ? 'env-production-active' : '' ?>">
                        <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap: 14px;">
                            <div>
                                <div class="d-flex align-items-center flex-wrap mb-2" style="gap: 8px;">
                                    <a href="<?= base_url('dashboard') ?>" class="btn btn-light btn-sm" title="Kembali ke Dashboard">
                                        <i class="fas fa-home"></i>
                                    </a>
                                    <span class="badge badge-warning px-2 py-1">REST API v1</span>
                                    <span class="badge badge-success px-2 py-1">Audit Log Aktif</span>
                                    <span id="heroEnvBadge" class="badge <?= $activeEnv === 'production' ? 'badge-danger' : 'badge-info' ?> px-2 py-1">
                                        <i class="fas fa-server mr-1"></i> ENV: <?= html_escape(strtoupper($envProfiles[$activeEnv]['short_label'] ?? $activeEnv)) ?>
                                    </span>
                                </div>
                                <h2 class="font-weight-bold mb-1">Dokumentasi API &amp; Audit Log Master Data</h2>
                                <p class="mb-2" style="opacity: .9; max-width: 760px;">
                                    Portal integrasi resmi untuk operasi <strong>CRUD Master Barang</strong> (<code>tbpo_barang</code>) dan
                                    <strong>Master Supplier</strong> (<code>tbpo_suplier</code>), lengkap dengan panduan integrasi, uji coba langsung,
                                    serta pelacakan riwayat perubahan (kapan diedit/dihapus dan siapa pelakunya).
                                </p>
                                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                                    <div class="env-switch-group" role="group" aria-label="Switch Environment API">
                                        <button type="button" class="env-switch-btn <?= $activeEnv === 'local' ? 'active' : '' ?>" data-env="local" title="Gunakan endpoint Lokal (Development)">
                                            <span class="env-dot"></span> Lokal
                                        </button>
                                        <button type="button" class="env-switch-btn <?= $activeEnv === 'production' ? 'active' : '' ?>" data-env="production" title="Gunakan endpoint Production (kiuaccdev.karismaerp.com)">
                                            <span class="env-dot"></span> Production
                                        </button>
                                    </div>
                                    <div class="hero-base-box">
                                        <span style="font-size: 12px; opacity: .85;">Base URL:</span>
                                        <code id="heroBaseUrl" class="text-white font-weight-bold"><?= html_escape($apiBase) ?></code>
                                        <button type="button" id="btnCopyHeroBaseUrl" class="btn btn-xs btn-light btn-copy-text" data-copy="<?= html_escape($apiBase) ?>">
                                            <i class="fas fa-copy mr-1"></i> Salin
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column align-items-md-end" style="gap: 8px;">
                                <div class="d-flex flex-wrap" style="gap: 8px;">
                                    <a href="<?= base_url('api_docs/postman?env=' . urlencode($activeEnv)) ?>" id="btnDownloadPostman" data-base-href="<?= base_url('api_docs/postman') ?>" class="btn btn-warning btn-sm font-weight-bold">
                                        <i class="fas fa-file-download mr-1"></i> Download Postman Collection
                                    </a>
                                    <a href="<?= base_url('master_barang') ?>" class="btn btn-light btn-sm">
                                        <i class="fas fa-boxes mr-1"></i> Master Barang
                                    </a>
                                    <a href="<?= base_url('master_supplier') ?>" class="btn btn-light btn-sm">
                                        <i class="fas fa-truck mr-1"></i> Master Supplier
                                    </a>
                                </div>
                                <small style="opacity: .85;">Timezone Server: <strong>Asia/Jakarta (WIB)</strong> &bull; Format: <strong>JSON UTF-8</strong></small>
                            </div>
                        </div>
                    </div>

                    <!-- Alert Peringatan Saat Mode Production Aktif -->
                    <div id="productionEnvAlert" class="alert alert-danger py-2 px-3 mb-3 <?= $activeEnv === 'production' ? '' : 'd-none' ?>">
                        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                            <small class="mb-0">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <strong>Mode Production Aktif:</strong> Seluruh contoh kode, Postman Collection, dan Live API Tester saat ini mengarah ke server live
                                (<code>https://kiuaccdev.karismaerp.com/api/v1</code>). Berhati-hatilah saat menjalankan metode <code>POST</code>, <code>PATCH</code>, atau <code>DELETE</code>.
                            </small>
                            <button type="button" class="btn btn-xs btn-outline-light text-white border-white env-switch-btn-inline" data-env="local">
                                Kembali ke Lokal
                            </button>
                        </div>
                    </div>

                    <!-- Panel Konfigurasi Cepat API Key untuk Snippet & Live Tester -->
                    <div class="card card-outline card-info mb-3">
                        <div class="card-body py-2">
                            <div class="row align-items-center" style="row-gap: 8px;">
                                <div class="col-md-5">
                                    <label class="small font-weight-bold mb-1">API Key Aktif (Untuk Live Tester &amp; Contoh Kode)</label>
                                    <div class="input-group input-group-sm">
                                        <?php if ($canManageKeys && !empty($clientList)) : ?>
                                            <select id="globalApiClientSelect" class="form-control" style="max-width: 190px;">
                                                <?php foreach ($clientList as $cl) : ?>
                                                    <option value="<?= html_escape($cl['api_key']) ?>" <?= (int)$cl['is_active'] === 1 ? '' : 'disabled' ?>>
                                                        <?= html_escape($cl['client_name']) ?> <?= (int)$cl['is_active'] === 1 ? '' : '(Nonaktif)' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                        <input type="text" id="globalTestApiKey" class="form-control" value="<?= html_escape($defaultKey) ?>" placeholder="Masukkan X-API-Key Anda (mis. kerp_...)">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary btn-copy-input" data-target="#globalTestApiKey" title="Salin API Key">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-weight-bold mb-1">Header Identitas Pelaku (<code>X-Actor-Name</code>)</label>
                                    <input type="text" id="globalTestActorName" class="form-control form-control-sm" value="<?= html_escape($actorDefault) ?>" placeholder="Nama user/aplikasi pengubah data">
                                </div>
                                <div class="col-md-3">
                                    <label class="small font-weight-bold mb-1">Header ID Pelaku (<code>X-Actor-Id</code>)</label>
                                    <input type="text" id="globalTestActorId" class="form-control form-control-sm" value="<?= html_escape((string)$this->session->userdata('username')) ?>" placeholder="ID/username opsional">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card card-primary card-outline card-outline-tabs">
                        <div class="card-header p-0 border-bottom-0">
                            <ul class="nav nav-tabs" id="apiDocsTabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link" href="<?= base_url('api_docs/po-integrasi') ?>">
                                        <i class="fas fa-truck-loading mr-1"></i> API Integrasi PO
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link active" id="tab-guide-link" data-toggle="pill" href="#tab-guide" role="tab">
                                        <i class="fas fa-book mr-1"></i> Panduan Integrasi
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tab-endpoints-link" data-toggle="pill" href="#tab-endpoints" role="tab">
                                        <i class="fas fa-plug mr-1"></i> Endpoint &amp; Live Tester
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tab-logs-link" data-toggle="pill" href="#tab-logs" role="tab">
                                        <i class="fas fa-history mr-1"></i> Log Perubahan
                                        <span class="badge badge-info ml-1" id="badgeTotalLogs"><?= (int)($logSum['total_logs'] ?? 0) ?></span>
                                    </a>
                                </li>
                                <?php if ($canManageKeys) : ?>
                                    <li class="nav-item">
                                        <a class="nav-link" id="tab-keys-link" data-toggle="pill" href="#tab-keys" role="tab">
                                            <i class="fas fa-key mr-1"></i> Manajemen API Key
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <div class="card-body">
                            <div class="tab-content">
                                <!-- TAB 1: PANDUAN INTEGRASI -->
                                <div class="tab-pane fade show active" id="tab-guide" role="tabpanel">
                                    <div class="row">
                                        <div class="col-lg-6 mb-3">
                                            <div class="card h-100 border">
                                                <div class="card-header bg-light font-weight-bold">
                                                    <i class="fas fa-shield-alt text-primary mr-1"></i> 1. Cara Autentikasi &amp; Header Wajib
                                                </div>
                                                <div class="card-body">
                                                    <p class="small">Seluruh endpoint CRUD dan pembacaan log membutuhkan <strong>API Key</strong> aktif (kecuali <code>GET /health</code>). Kirim API Key melalui salah satu metode berikut:</p>
                                                    <ul class="small">
                                                        <li><code>X-API-Key: &lt;API_KEY_ANDA&gt;</code> <em>(Direkomendasikan)</em></li>
                                                        <li><code>Authorization: Bearer &lt;API_KEY_ANDA&gt;</code></li>
                                                    </ul>
                                                    <p class="small mb-2"><strong>Pelacakan Aktor (Audit Trail):</strong> Untuk mencatat nama staf atau modul pengirim secara spesifik pada log perubahan, sertakan header opsional:</p>
                                                    <ul class="small mb-2">
                                                        <li><code>X-Actor-Name: Budi Santoso</code> &rarr; Tercatat sebagai <code>Budi Santoso [API: Nama Client]</code></li>
                                                        <li><code>X-Actor-Id: USR-014</code> &rarr; Tercatat sebagai ID aktor eksternal</li>
                                                    </ul>
                                                    <div class="alert alert-info small mb-0">
                                                        <i class="fas fa-info-circle mr-1"></i> Jika aplikasi klien tidak mendukung metode <code>PUT</code>/<code>PATCH</code>/<code>DELETE</code> secara langsung, kirim request <code>POST</code> dengan header <code>X-HTTP-Method-Override: PATCH</code> (atau field <code>_method</code>).
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-lg-6 mb-3">
                                            <div class="card h-100 border">
                                                <div class="card-header bg-light font-weight-bold">
                                                    <i class="fas fa-list-check text-success mr-1"></i> 2. Daftar Scope &amp; Kode Status HTTP
                                                </div>
                                                <div class="card-body">
                                                    <table class="table table-sm table-bordered small mb-3">
                                                        <thead class="thead-light">
                                                            <tr><th>Scope</th><th>Hak Akses</th></tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr><td><code>master_barang:read</code></td><td>GET daftar, detail, kode, dan log Master Barang</td></tr>
                                                            <tr><td><code>master_barang:write</code></td><td>POST, PUT, PATCH, DELETE Master Barang</td></tr>
                                                            <tr><td><code>master_supplier:read</code></td><td>GET daftar, detail, kode, dan log Master Supplier</td></tr>
                                                            <tr><td><code>master_supplier:write</code></td><td>POST, PUT, PATCH, DELETE Master Supplier</td></tr>
                                                        </tbody>
                                                    </table>
                                                    <table class="table table-sm table-bordered small mb-0">
                                                        <thead class="thead-light">
                                                            <tr><th style="width:90px;">HTTP Code</th><th>Arti</th></tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr><td><span class="badge badge-success">200 / 201</span></td><td>Sukses / Data baru berhasil dibuat</td></tr>
                                                            <tr><td><span class="badge badge-warning">400 / 422</span></td><td>JSON tidak valid atau validasi input gagal</td></tr>
                                                            <tr><td><span class="badge badge-danger">401 / 403</span></td><td>API Key tidak valid, nonaktif, atau scope kurang</td></tr>
                                                            <tr><td><span class="badge badge-secondary">404</span></td><td>Data tidak ditemukan</td></tr>
                                                            <tr><td><span class="badge badge-danger">409</span></td><td>Duplikat kode atau supplier masih berelasi (gunakan <code>force=1</code>)</td></tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card border mt-2">
                                        <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
                                            <span class="font-weight-bold"><i class="fas fa-code text-dark mr-1"></i> 3. Contoh Integrasi Cepat Multi-Platform</span>
                                            <ul class="nav nav-pills nav-pills-sm" id="guideLangTabs" role="tablist">
                                                <li class="nav-item"><a class="nav-link active py-1 px-2" data-toggle="pill" href="#guide-curl">cURL</a></li>
                                                <li class="nav-item"><a class="nav-link py-1 px-2" data-toggle="pill" href="#guide-php">PHP (cURL)</a></li>
                                                <li class="nav-item"><a class="nav-link py-1 px-2" data-toggle="pill" href="#guide-js">JavaScript (Fetch)</a></li>
                                                <li class="nav-item"><a class="nav-link py-1 px-2" data-toggle="pill" href="#guide-kotlin">Android (Kotlin / OkHttp)</a></li>
                                            </ul>
                                        </div>
                                        <div class="card-body">
                                            <div class="tab-content">
                                                <div class="tab-pane fade show active" id="guide-curl">
                                                    <div class="d-flex justify-content-end mb-2">
                                                        <button type="button" class="btn btn-xs btn-outline-primary btn-copy-code" data-target="#codeGuideCurl"><i class="fas fa-copy mr-1"></i> Salin cURL</button>
                                                    </div>
                                                    <pre class="code-block" id="codeGuideCurl"></pre>
                                                </div>
                                                <div class="tab-pane fade" id="guide-php">
                                                    <div class="d-flex justify-content-end mb-2">
                                                        <button type="button" class="btn btn-xs btn-outline-primary btn-copy-code" data-target="#codeGuidePhp"><i class="fas fa-copy mr-1"></i> Salin PHP</button>
                                                    </div>
                                                    <pre class="code-block" id="codeGuidePhp"></pre>
                                                </div>
                                                <div class="tab-pane fade" id="guide-js">
                                                    <div class="d-flex justify-content-end mb-2">
                                                        <button type="button" class="btn btn-xs btn-outline-primary btn-copy-code" data-target="#codeGuideJs"><i class="fas fa-copy mr-1"></i> Salin JavaScript</button>
                                                    </div>
                                                    <pre class="code-block" id="codeGuideJs"></pre>
                                                </div>
                                                <div class="tab-pane fade" id="guide-kotlin">
                                                    <div class="d-flex justify-content-end mb-2">
                                                        <button type="button" class="btn btn-xs btn-outline-primary btn-copy-code" data-target="#codeGuideKotlin"><i class="fas fa-copy mr-1"></i> Salin Kotlin</button>
                                                    </div>
                                                    <pre class="code-block" id="codeGuideKotlin"></pre>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 2: ENDPOINT & LIVE TESTER -->
                                <div class="tab-pane fade" id="tab-endpoints" role="tabpanel">
                                    <?php foreach ($groups as $gIdx => $group) : ?>
                                        <div class="mb-4">
                                            <h5 class="font-weight-bold text-primary mb-1"><?= html_escape($group['group_title']) ?></h5>
                                            <p class="text-muted small mb-2"><?= html_escape($group['group_desc']) ?></p>

                                            <?php foreach ($group['endpoints'] as $epIdx => $ep) :
                                                $collapseId = 'epCollapse_' . $ep['id'];
                                                $primaryMethod = explode(' ', $ep['method'])[0];
                                            ?>
                                                <div class="endpoint-card" data-ep-id="<?= html_escape($ep['id']) ?>">
                                                    <div class="endpoint-header" data-toggle="collapse" data-target="#<?= $collapseId ?>">
                                                        <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                                                            <span class="method-badge method-<?= html_escape($primaryMethod) ?>"><?= html_escape($ep['method']) ?></span>
                                                            <code class="font-weight-bold text-dark" style="font-size: 13.5px;"><?= html_escape('/api/v1' . $ep['path']) ?></code>
                                                            <span class="text-secondary small">&mdash; <?= html_escape($ep['title']) ?></span>
                                                        </div>
                                                        <div>
                                                            <span class="badge badge-light border"><?= html_escape($ep['scope']) ?></span>
                                                            <i class="fas fa-chevron-down ml-2 text-muted"></i>
                                                        </div>
                                                    </div>

                                                    <div id="<?= $collapseId ?>" class="collapse <?= ($gIdx === 0 && $epIdx === 0) ? 'show' : '' ?>">
                                                        <div class="p-3">
                                                            <p class="small mb-3"><?= html_escape($ep['description']) ?></p>

                                                            <div class="row">
                                                                <div class="col-lg-6 mb-3">
                                                                    <h6 class="font-weight-bold small text-uppercase text-muted">Parameter</h6>
                                                                    <?php if (empty($ep['params'])) : ?>
                                                                        <div class="text-muted small border rounded p-2 bg-light mb-3">Tidak memerlukan parameter tambahan.</div>
                                                                    <?php else : ?>
                                                                        <div class="table-responsive mb-3">
                                                                            <table class="table table-sm table-bordered small mb-0">
                                                                                <thead class="thead-light">
                                                                                    <tr><th>Nama</th><th>Lokasi</th><th>Tipe</th><th>Wajib</th><th>Keterangan</th></tr>
                                                                                </thead>
                                                                                <tbody>
                                                                                    <?php foreach ($ep['params'] as $prm) : ?>
                                                                                        <tr>
                                                                                            <td><code><?= html_escape($prm['name']) ?></code></td>
                                                                                            <td><?= html_escape($prm['in']) ?></td>
                                                                                            <td><small><?= html_escape($prm['type']) ?></small></td>
                                                                                            <td><?= !empty($prm['req']) ? '<span class="badge badge-danger">Ya</span>' : '<span class="badge badge-secondary">Opsional</span>' ?></td>
                                                                                            <td><?= html_escape($prm['desc']) ?></td>
                                                                                        </tr>
                                                                                    <?php endforeach; ?>
                                                                                </tbody>
                                                                            </table>
                                                                        </div>
                                                                    <?php endif; ?>

                                                                    <h6 class="font-weight-bold small text-uppercase text-muted">Contoh Response JSON</h6>
                                                                    <pre class="code-block"><?= html_escape(json_encode($ep['sample_response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
                                                                </div>

                                                                <div class="col-lg-6">
                                                                    <!-- Snippet Integrasi Per Endpoint -->
                                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                                        <h6 class="font-weight-bold small text-uppercase text-muted mb-0">Cara Integrasi</h6>
                                                                        <ul class="nav nav-pills nav-pills-sm ep-snippet-tabs" role="tablist">
                                                                            <li class="nav-item"><a class="nav-link active py-0 px-2 small" data-toggle="pill" href="#snip_curl_<?= $ep['id'] ?>">cURL</a></li>
                                                                            <li class="nav-item"><a class="nav-link py-0 px-2 small" data-toggle="pill" href="#snip_php_<?= $ep['id'] ?>">PHP</a></li>
                                                                            <li class="nav-item"><a class="nav-link py-0 px-2 small" data-toggle="pill" href="#snip_js_<?= $ep['id'] ?>">JS</a></li>
                                                                        </ul>
                                                                    </div>
                                                                    <div class="tab-content mb-3">
                                                                        <div class="tab-pane fade show active" id="snip_curl_<?= $ep['id'] ?>">
                                                                            <pre class="code-block ep-code-snippet" data-lang="curl" data-ep-id="<?= html_escape($ep['id']) ?>"></pre>
                                                                        </div>
                                                                        <div class="tab-pane fade" id="snip_php_<?= $ep['id'] ?>">
                                                                            <pre class="code-block ep-code-snippet" data-lang="php" data-ep-id="<?= html_escape($ep['id']) ?>"></pre>
                                                                        </div>
                                                                        <div class="tab-pane fade" id="snip_js_<?= $ep['id'] ?>">
                                                                            <pre class="code-block ep-code-snippet" data-lang="js" data-ep-id="<?= html_escape($ep['id']) ?>"></pre>
                                                                        </div>
                                                                    </div>

                                                                    <!-- Live Tester -->
                                                                    <div class="card border-info mb-0">
                                                                        <div class="card-header bg-info text-white py-2 d-flex justify-content-between align-items-center">
                                                                            <strong class="small"><i class="fas fa-play-circle mr-1"></i> Uji Coba Langsung (Try It Out)</strong>
                                                                            <?php if ($ep['method'] === 'PUT / PATCH') : ?>
                                                                                <select class="form-control form-control-sm tester-method-select" style="width: 110px; height: 26px; padding: 2px 6px;">
                                                                                    <option value="PATCH" selected>PATCH</option>
                                                                                    <option value="PUT">PUT</option>
                                                                                </select>
                                                                            <?php else : ?>
                                                                                <input type="hidden" class="tester-method-select" value="<?= html_escape($ep['method']) ?>">
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <div class="card-body p-2">
                                                                            <div class="form-group mb-2">
                                                                                <label class="small font-weight-bold mb-1">Path &amp; Query Target</label>
                                                                                <?php
                                                                                $defaultTesterPath = $ep['sample_path'] . (!empty($ep['sample_query']) ? ('?' . $ep['sample_query']) : '');
                                                                                ?>
                                                                                <input type="text" class="form-control form-control-sm tester-path-input" value="<?= html_escape($defaultTesterPath) ?>">
                                                                            </div>
                                                                            <?php if (!empty($ep['sample_body']) || in_array($primaryMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) : ?>
                                                                                <div class="form-group mb-2">
                                                                                    <label class="small font-weight-bold mb-1">Request Body (JSON)</label>
                                                                                    <textarea class="form-control form-control-sm font-monospace tester-body-input" rows="5" style="font-size: 12px;"><?= !empty($ep['sample_body']) ? html_escape(json_encode($ep['sample_body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : '{}' ?></textarea>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                                                <button type="button" class="btn btn-sm btn-primary btn-run-tester" data-auth="<?= html_escape($ep['auth']) ?>">
                                                                                    <i class="fas fa-paper-plane mr-1"></i> Kirim Request
                                                                                </button>
                                                                                <span class="small tester-status-label text-muted">Siap diuji</span>
                                                                            </div>
                                                                            <pre class="code-block tester-output d-none" style="max-height: 240px;"></pre>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- TAB 3: AUDIT LOG PERUBAHAN -->
                                <div class="tab-pane fade" id="tab-logs" role="tabpanel">
                                    <div class="row mb-3">
                                        <div class="col-md-2 col-6 mb-2">
                                            <div class="kpi-mini"><div class="label">Total Log</div><div class="val" id="logStatTotal"><?= (int)($logSum['total_logs'] ?? 0) ?></div></div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-2">
                                            <div class="kpi-mini"><div class="label">Create</div><div class="val text-success" id="logStatCreate"><?= (int)($logSum['total_create'] ?? 0) ?></div></div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-2">
                                            <div class="kpi-mini"><div class="label">Update</div><div class="val text-warning" id="logStatUpdate"><?= (int)($logSum['total_update'] ?? 0) ?></div></div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-2">
                                            <div class="kpi-mini"><div class="label">Delete</div><div class="val text-danger" id="logStatDelete"><?= (int)($logSum['total_delete'] ?? 0) ?></div></div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-2">
                                            <div class="kpi-mini"><div class="label">Via API</div><div class="val text-primary" id="logStatApi"><?= (int)($logSum['total_api'] ?? 0) ?></div></div>
                                        </div>
                                        <div class="col-md-2 col-6 mb-2">
                                            <div class="kpi-mini"><div class="label">Via Web ERP</div><div class="val text-secondary" id="logStatWeb"><?= (int)($logSum['total_web'] ?? 0) ?></div></div>
                                        </div>
                                    </div>

                                    <div class="row mb-3" style="row-gap: 8px;">
                                        <div class="col-md-2">
                                            <select id="logFilterModule" class="form-control form-control-sm">
                                                <option value="">Semua Modul</option>
                                                <option value="master_barang">Master Barang</option>
                                                <option value="master_supplier">Master Supplier</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select id="logFilterAction" class="form-control form-control-sm">
                                                <option value="">Semua Aksi</option>
                                                <option value="CREATE">CREATE</option>
                                                <option value="UPDATE">UPDATE</option>
                                                <option value="DELETE">DELETE</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select id="logFilterSource" class="form-control form-control-sm">
                                                <option value="">Semua Sumber</option>
                                                <option value="API">REST API</option>
                                                <option value="WEB">Web ERP</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <input type="date" id="logFilterDateFrom" class="form-control form-control-sm" title="Dari Tanggal">
                                        </div>
                                        <div class="col-md-2">
                                            <input type="date" id="logFilterDateTo" class="form-control form-control-sm" title="Sampai Tanggal">
                                        </div>
                                        <div class="col-md-2 d-flex" style="gap: 6px;">
                                            <input type="text" id="logFilterSearch" class="form-control form-control-sm" placeholder="Cari kode/aktor...">
                                            <button type="button" class="btn btn-sm btn-primary" id="btnRefreshLogs" title="Filter / Refresh">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered table-hover">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th style="width:145px;">Waktu Kejadian</th>
                                                    <th style="width:125px;">Modul</th>
                                                    <th style="width:85px;">Aksi</th>
                                                    <th style="width:70px;">Sumber</th>
                                                    <th style="width:115px;">Kode</th>
                                                    <th>Nama Data</th>
                                                    <th style="width:190px;">Siapa Pelakunya</th>
                                                    <th>Kolom Berubah / Catatan</th>
                                                    <th style="width:70px;" class="text-center">Diff</th>
                                                </tr>
                                            </thead>
                                            <tbody id="auditLogsTableBody">
                                                <tr><td colspan="9" class="text-center text-muted py-4">Klik tab atau muat ulang untuk melihat data log.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <small class="text-muted" id="auditLogPagingInfo">Halaman 1</small>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-secondary" id="btnLogPrevPage"><i class="fas fa-chevron-left"></i> Sebelumnya</button>
                                            <button type="button" class="btn btn-outline-secondary" id="btnLogNextPage">Berikutnya <i class="fas fa-chevron-right"></i></button>
                                        </div>
                                    </div>
                                </div>

                                <!-- TAB 4: MANAJEMEN API KEY -->
                                <?php if ($canManageKeys) : ?>
                                    <div class="tab-pane fade" id="tab-keys" role="tabpanel">
                                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 8px;">
                                            <div>
                                                <h6 class="font-weight-bold mb-0">Daftar API Key Terdaftar</h6>
                                                <small class="text-muted">Kelola token akses untuk aplikasi eksternal, mobile app, atau integrasi internal.</small>
                                            </div>
                                            <button type="button" class="btn btn-success btn-sm" id="btnOpenModalNewKey">
                                                <i class="fas fa-plus mr-1"></i> Buat API Key Baru
                                            </button>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered table-striped">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Nama Client</th>
                                                        <th>Kode</th>
                                                        <th>API Key</th>
                                                        <th>Scopes</th>
                                                        <th>IP Whitelist</th>
                                                        <th>Terakhir Dipakai</th>
                                                        <th>Status</th>
                                                        <th class="text-center" style="width:150px;">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="apiClientsTableBody">
                                                    <tr><td colspan="8" class="text-center text-muted py-3">Memuat daftar API client...</td></tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                <?php endif; ?>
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

    <!-- Modal Detail Diff Log Perubahan -->
    <div class="modal fade" id="modalLogDiffDetail" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="fas fa-code-branch mr-1"></i> Detail Perubahan Data (Sebelum vs Sesudah)</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="modalLogDiffBody">
                    <div class="text-center text-muted py-4">Memuat detail log...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Buat API Client Baru -->
    <?php if ($canManageKeys) : ?>
        <div class="modal fade" id="modalNewApiClient" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form id="formNewApiClient">
                    <div class="modal-content">
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title"><i class="fas fa-key mr-1"></i> Buat API Client &amp; Key Baru</h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="new_client_name">Nama Client / Aplikasi <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="new_client_name" name="client_name" maxlength="120" placeholder="Contoh: Aplikasi Warehouse Mobile" required>
                            </div>
                            <div class="form-group">
                                <label for="new_client_code">Kode Client (Unik) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="new_client_code" name="client_code" maxlength="60" placeholder="Contoh: warehouse_mobile" required>
                            </div>
                            <div class="form-group">
                                <label>Izin Scope</label>
                                <div class="row small">
                                    <div class="col-6"><label><input type="checkbox" name="scopes[]" value="master_barang:read" checked> master_barang:read</label></div>
                                    <div class="col-6"><label><input type="checkbox" name="scopes[]" value="master_barang:write" checked> master_barang:write</label></div>
                                    <div class="col-6"><label><input type="checkbox" name="scopes[]" value="master_supplier:read" checked> master_supplier:read</label></div>
                                    <div class="col-6"><label><input type="checkbox" name="scopes[]" value="master_supplier:write" checked> master_supplier:write</label></div>
                                </div>
                            </div>
                            <div class="form-group mb-0">
                                <label for="new_allowed_ips">Whitelist IP Address (Opsional, pisahkan koma/baris baru)</label>
                                <textarea class="form-control" id="new_allowed_ips" name="allowed_ips" rows="2" placeholder="Kosongkan jika boleh diakses dari IP manapun"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Generate API Key</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</body>
