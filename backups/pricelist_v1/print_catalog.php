<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Katalog Pricelist — PT. KARISMA INDOARGO UNIVERSAL</title>
    <link rel="stylesheet" href="<?= base_url('assets/dist/css/adminlte.css') ?>">
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111827; padding: 20px; background: #fff; }
        .print-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px; }
        .print-title { font-size: 18px; font-weight: 800; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        th { background: #0f172a; color: #fff; font-size: 11px; text-transform: uppercase; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print mb-3">
        <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
    </div>

    <div class="print-header">
        <div>
            <h1 class="print-title">PT. KARISMA INDOARGO UNIVERSAL — KATALOG PRICELIST <?= $mode === 'admin' ? '(INTERNAL ADMIN)' : '(SALES)' ?></h1>
            <div class="small text-muted">Dicetak pada: <?= html_escape($generated_at) ?> | Total Item: <?= count($rows) ?></div>
        </div>
        <img src="<?= base_url('assets/images/Karisma.png') ?>" alt="Logo" style="height: 44px;">
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" width="35">No</th>
                <th width="95">Kode</th>
                <th>Nama Produk &amp; Bahan Aktif</th>
                <th>Supplier</th>
                <th class="text-center" width="60">Box</th>
                <th class="text-center" width="85">Kemasan</th>
                <?php if ($mode === 'admin'): ?>
                    <th class="text-right">HPP Aktif</th>
                    <th class="text-right">Partai (O)</th>
                <?php endif; ?>
                <th class="text-right">Harga R1</th>
                <th class="text-right">Harga R2</th>
                <?php if ($mode === 'admin'): ?>
                    <th class="text-right">Net Price</th>
                    <th class="text-center">Grade</th>
                <?php else: ?>
                    <th class="text-center">Promo</th>
                <?php endif; ?>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="12" class="text-center">Tidak ada data pricelist untuk filter yang dipilih.</td></tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rows as $r): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><strong><?= html_escape($r['kd_barang']) ?></strong></td>
                        <td>
                            <strong><?= html_escape($r['nama_barang']) ?></strong>
                            <?php if (!empty($r['bahan_aktif'])): ?>
                                <br><small><?= html_escape($r['bahan_aktif']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= html_escape($r['nama_suplier']) ?></td>
                        <td class="text-center"><?= (float)$r['volume_per_box'] > 0 ? $r['volume_per_box'] : '-' ?></td>
                        <td class="text-center"><?= html_escape($r['ukuran_kemasan'] ?: '-') ?></td>
                        <?php if ($mode === 'admin'): ?>
                            <td class="text-right"><?= (float)$r['hpp_aktif'] > 0 ? 'Rp ' . number_format((float)$r['hpp_aktif'], 0, ',', '.') : '-' ?></td>
                            <td class="text-right"><?= (float)$r['harga_partai'] > 0 ? 'Rp ' . number_format((float)$r['harga_partai'], 0, ',', '.') : '-' ?></td>
                        <?php endif; ?>
                        <td class="text-right"><strong><?= (float)$r['harga_r1'] > 0 ? 'Rp ' . number_format((float)$r['harga_r1'], 0, ',', '.') : '-' ?></strong></td>
                        <td class="text-right"><?= (float)$r['harga_r2'] > 0 ? 'Rp ' . number_format((float)$r['harga_r2'], 0, ',', '.') : '-' ?></td>
                        <?php if ($mode === 'admin'): ?>
                            <td class="text-right"><?= (float)$r['net_price'] > 0 ? 'Rp ' . number_format((float)$r['net_price'], 0, ',', '.') : '-' ?></td>
                            <td class="text-center"><strong><?= html_escape($r['kategori_margin']) ?></strong> (<?= number_format((float)$r['laba_rugi_pct'], 1) ?>%)</td>
                        <?php else: ?>
                            <td class="text-center"><?= $r['flag_promo'] === 'P' ? '<strong>P</strong>' : '-' ?></td>
                        <?php endif; ?>
                        <td><?= html_escape($r['keterangan'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
