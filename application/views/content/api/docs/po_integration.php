<body class="hold-transition sidebar-mini sidebar-collapse">
<div class="wrapper">
    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>
    <div class="content-wrapper">
        <section class="content pt-3"><div class="container-fluid">
            <div class="card card-primary card-outline card-outline-tabs">
                <div class="card-header p-0 border-bottom-0"><ul class="nav nav-tabs">
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('api_docs') ?>"><i class="fas fa-book mr-1"></i> API Master Data</a></li>
                    <li class="nav-item"><a class="nav-link active" href="<?= base_url('api_docs/po-integrasi') ?>"><i class="fas fa-truck-loading mr-1"></i> API Integrasi PO</a></li>
                </ul></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start flex-wrap mb-3">
                        <div><h2 class="mb-1">API Integrasi PO Komersil</h2><p class="text-muted mb-0">Kesiapan jalur perubahan PO dari KIUPO ke inbox KarismaERP. Halaman ini hanya membaca status; tidak menjalankan impor atau mengubah PO.</p></div>
                        <a class="btn btn-outline-secondary" href="<?= base_url('api_docs') ?>"><i class="fas fa-arrow-left mr-1"></i> Dokumentasi API</a>
                    </div>
                    <h4>Tahapan integrasi 0–5</h4>
                    <p class="text-muted">Indikator menunjukkan kondisi database dan konfigurasi pada aplikasi ini. Status “nonaktif” adalah pagar aman konfigurasi, bukan kegagalan implementasi.</p>
                    <div class="table-responsive mb-3"><table class="table table-bordered table-sm">
                        <thead><tr><th>Tahap</th><th>Cakupan</th><th>Status saat ini</th></tr></thead>
                        <tbody>
                            <tr><td>0</td><td>Audit dan batas aman data</td><td><span class="badge badge-success">Audit terdokumentasi; tidak ada perbaikan/backfill data lama</span></td></tr>
                            <tr><td>1</td><td>Importer, scope, supplier mapping, dan perlindungan PO existing</td><td><span class="badge badge-<?= empty($scan_missing) ? 'success':'warning' ?>"><?= empty($scan_missing) ? 'Struktur siap':'Struktur belum lengkap' ?></span>; worker <?= $sync_enabled ? 'aktif':'nonaktif' ?>; batas ID <?= $min_source_id !== '' ? html_escape($min_source_id) : 'belum disetel' ?></td></tr>
                            <tr><td>2</td><td>Scheduler, retry, heartbeat dan monitoring</td><td><span class="badge badge-<?= in_array(($worker['job_state'] ?? ''), ['STALE','STALLED','UNAVAILABLE','SCHEMA_NOT_READY'], true) ? 'warning':'info' ?>"><?= html_escape($worker['job_state'] ?? 'UNAVAILABLE') ?></span> — <?= html_escape($worker['message'] ?? 'Monitoring belum tersedia') ?></td></tr>
                            <tr><td>3</td><td>Outbox KIUPO dan API antrean</td><td><?= $event_url !== '' ? 'Endpoint dikonfigurasi; ':'Endpoint belum dikonfigurasi; ' ?>key consumer <?= $api_key_configured ? 'tersedia':'belum tersedia' ?>. <a href="#source-queue-check">Uji API status KIUPO</a></td></tr>
                            <tr><td>4</td><td>Inbox event, idempotensi dan ACK ERP</td><td><span class="badge badge-<?= empty($event_missing) ? 'success':'warning' ?>"><?= empty($event_missing) ? 'Skema inbox siap':'Skema inbox belum lengkap' ?></span></td></tr>
                            <tr><td>5</td><td>Paket SQL production terpisah untuk ERP dan KIUPO</td><td><span class="badge badge-warning">File disiapkan; eksekusi production dan hasil row-count harus dikonfirmasi setelah dikerjakan operator</span></td></tr>
                        </tbody>
                    </table></div>
                    <div class="card" id="source-queue-check"><div class="card-header"><b>Health check koneksi API antrean KIUPO</b></div><div class="card-body">
                        <p>GET status hanya membaca jumlah event per status; tidak melakukan claim. API key tidak ditampilkan di halaman.</p>
                        <?= form_open('api_docs/po-integrasi') ?><input type="hidden" name="action" value="test_source_connection"><button class="btn btn-outline-primary"><i class="fas fa-heartbeat"></i> Uji koneksi KIUPO</button></form>
                        <?php if (!empty($connection_test)): ?><div class="alert alert-<?= $connection_test['ok'] ? 'success':'warning' ?> mt-2"><?= html_escape($connection_test['message']) ?><?php if (isset($connection_test['http_status'])): ?> (HTTP <?= (int)$connection_test['http_status'] ?>, <?= (int)$connection_test['elapsed_ms'] ?> ms)<?php endif ?></div><?php endif ?>
                    </div></div>
                    <div class="row">
                        <div class="col-lg-3 col-sm-6"><div class="small-box bg-<?= $sync_enabled ? 'success':'secondary' ?>"><div class="inner"><h3><?= $sync_enabled ? 'Aktif':'Nonaktif' ?></h3><p>Sinkronisasi backend</p></div><div class="icon"><i class="fas fa-sync-alt"></i></div></div></div>
                        <div class="col-lg-3 col-sm-6"><div class="small-box bg-<?= empty($scan_missing) ? 'success':'warning' ?>"><div class="inner"><h3><?= empty($scan_missing) ? 'Siap':'Belum siap' ?></h3><p>Skema scan/reconciliation</p></div><div class="icon"><i class="fas fa-database"></i></div></div></div>
                        <div class="col-lg-3 col-sm-6"><div class="small-box bg-<?= empty($event_missing) ? 'success':'warning' ?>"><div class="inner"><h3><?= empty($event_missing) ? 'Siap':'Belum siap' ?></h3><p>Inbox event PO</p></div><div class="icon"><i class="fas fa-inbox"></i></div></div></div>
                        <div class="col-lg-3 col-sm-6"><div class="small-box bg-info"><div class="inner"><h3><?= html_escape($worker['job_state'] ?? 'N/A') ?></h3><p>Heartbeat worker</p></div><div class="icon"><i class="fas fa-heartbeat"></i></div></div></div>
                    </div>
                    <div class="card"><div class="card-header"><b>Konfigurasi sumber dan autentikasi</b></div><div class="card-body table-responsive"><table class="table table-sm table-bordered">
                        <tr><th style="width:240px">Sistem sumber</th><td><?= html_escape($source_system) ?></td></tr>
                        <tr><th>Mode</th><td><?= html_escape($sync_mode) ?></td></tr>
                        <tr><th>Endpoint scan PO</th><td><code><?= html_escape($source_url) ?></code></td></tr>
                        <tr><th>Endpoint antrean perubahan</th><td><?= $event_url !== '' ? '<code>'.html_escape($event_url).'</code>' : '<span class="text-muted">Belum dikonfigurasi</span>' ?></td></tr>
                        <tr><th>API key consumer</th><td><?= $api_key_configured ? '<span class="badge badge-success">Tersedia (nilai disembunyikan)</span>' : '<span class="badge badge-warning">Belum dikonfigurasi</span>' ?></td></tr>
                        <tr><th>Batas ID sumber</th><td><?= $min_source_id !== '' ? html_escape($min_source_id) : '<span class="text-muted">Belum disetel</span>' ?></td></tr>
                        <tr><th>Status worker</th><td><?= html_escape($worker['message'] ?? 'Status tidak tersedia') ?><?php if (!empty($worker['heartbeat_at'])): ?><br><small>Heartbeat: <?= html_escape($worker['heartbeat_at']) ?> UTC</small><?php endif ?></td></tr>
                    </table></div></div>
                    <?php if ($scan_missing || $event_missing): ?><div class="alert alert-warning"><b>Struktur database belum lengkap.</b><ul class="mb-0">
                        <?php foreach ($scan_missing as $item): ?><li>Scan/reconciliation: <?= html_escape($item) ?></li><?php endforeach ?>
                        <?php foreach ($event_missing as $item): ?><li>Inbox event: <?= html_escape($item) ?></li><?php endforeach ?>
                    </ul> Terapkan file migrasi KarismaERP yang sesuai sebelum mengaktifkan worker.</div><?php endif ?>
                    <div class="alert alert-info"><b>Alur produksi:</b> PO berstatus selesai di KIUPO masuk outbox, worker KarismaERP mengambil perubahan secara terjadwal, menerapkan PO secara idempoten, lalu mengakui event. Aktifkan setelah konfigurasi key, source system, batas ID, mapping supplier dan migrasi database tervalidasi.</div>
                </div>
            </div>
        </div></section>
    </div>
</div>
</body>
