-- Sinkronisasi qty_reserved untuk SO yang gagal difakturkan.
-- Jalankan pada database online setelah memastikan database aktif benar.
-- Reservasi target diprioritaskan untuk SO dalam daftar. Jika stok fisik tidak cukup,
-- baris batch itu tidak diubah dan ditampilkan sebagai STOK_FISIK_KURANG.

DROP TEMPORARY TABLE IF EXISTS tmp_so_faktur_target;
CREATE TEMPORARY TABLE tmp_so_faktur_target (
    no_so VARCHAR(30) NOT NULL PRIMARY KEY
);

INSERT IGNORE INTO tmp_so_faktur_target (no_so) VALUES
('B26018352'), ('B26018298'), ('B26018300'), ('B26018340'),
('D26017986'), ('D26017985'), ('B26018341'), ('D26018052'),
('D26017992'), ('B26018354'), ('B26018355'), ('B26018302'),
('D26018019'), ('D26017995'), ('D26018005'), ('B26018253'),
('D26018028'), ('D26018027'), ('B26018347'), ('B26018315'),
('D26018032'), ('B26018267'), ('B26018297'), ('D26018008'),
('D26018007'), ('D26017983');

DROP TEMPORARY TABLE IF EXISTS tmp_so_faktur_target_batch;
CREATE TEMPORARY TABLE tmp_so_faktur_target_batch AS
SELECT
    so.gudang_id,
    d.kd_barang,
    d.no_lot,
    d.expired_date,
    SUM(GREATEST(COALESCE(d.qty, 0) - COALESCE(d.qty_faktur, 0), 0)) AS qty_target_so
FROM tmp_so_faktur_target target
JOIN tbso_sales_order so ON so.no_so = target.no_so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
WHERE so.status NOT IN ('completed', 'cancelled')
GROUP BY so.gudang_id, d.kd_barang, d.no_lot, d.expired_date;

DROP TEMPORARY TABLE IF EXISTS tmp_so_faktur_active_batch;
CREATE TEMPORARY TABLE tmp_so_faktur_active_batch AS
SELECT
    so.gudang_id,
    d.kd_barang,
    d.no_lot,
    d.expired_date,
    SUM(GREATEST(COALESCE(d.qty, 0) - COALESCE(d.qty_faktur, 0), 0)) AS qty_active_so
FROM tbso_sales_order so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
WHERE so.status NOT IN ('completed', 'cancelled')
GROUP BY so.gudang_id, d.kd_barang, d.no_lot, d.expired_date;

DROP TEMPORARY TABLE IF EXISTS tmp_so_faktur_ledger_batch;
CREATE TEMPORARY TABLE tmp_so_faktur_ledger_batch AS
SELECT
    gudang_id,
    kd_barang,
    no_lot,
    expired_date,
    SUM(CASE
        WHEN tipe = 'RESERVE' THEN COALESCE(qty, 0)
        WHEN tipe IN ('RELEASE', 'OUT') THEN -COALESCE(qty, 0)
        ELSE 0
    END) AS qty_ledger_reserved
FROM tberp_stock_ledger
GROUP BY gudang_id, kd_barang, no_lot, expired_date;

DROP TEMPORARY TABLE IF EXISTS tmp_so_faktur_repair;
CREATE TEMPORARY TABLE tmp_so_faktur_repair AS
SELECT
    target_batch.gudang_id,
    target_batch.kd_barang,
    target_batch.no_lot,
    target_batch.expired_date,
    b.id AS id_batch,
    b.qty_on_hand,
    b.qty_reserved AS qty_reserved_sekarang,
    target_batch.qty_target_so,
    GREATEST(COALESCE(active_batch.qty_active_so, 0) - target_batch.qty_target_so, 0) AS qty_so_lain,
    CASE
        WHEN b.id IS NOT NULL AND b.qty_on_hand >= target_batch.qty_target_so
        THEN target_batch.qty_target_so + LEAST(
            GREATEST(COALESCE(active_batch.qty_active_so, 0) - target_batch.qty_target_so, 0),
            GREATEST(b.qty_on_hand - target_batch.qty_target_so, 0)
        )
        ELSE COALESCE(b.qty_reserved, 0)
    END AS qty_reserved_baru,
    COALESCE(ledger_batch.qty_ledger_reserved, 0) AS qty_ledger_reserved
FROM tmp_so_faktur_target_batch target_batch
LEFT JOIN tberp_stock_batch b
  ON b.kd_barang = target_batch.kd_barang
 AND b.gudang_id = target_batch.gudang_id
 AND b.no_lot <=> target_batch.no_lot
 AND b.expired_date <=> target_batch.expired_date
LEFT JOIN tmp_so_faktur_active_batch active_batch
  ON active_batch.kd_barang = target_batch.kd_barang
 AND active_batch.gudang_id = target_batch.gudang_id
 AND active_batch.no_lot <=> target_batch.no_lot
 AND active_batch.expired_date <=> target_batch.expired_date
LEFT JOIN tmp_so_faktur_ledger_batch ledger_batch
  ON ledger_batch.kd_barang = target_batch.kd_barang
 AND ledger_batch.gudang_id = target_batch.gudang_id
 AND ledger_batch.no_lot <=> target_batch.no_lot
 AND ledger_batch.expired_date <=> target_batch.expired_date;

-- Pratinjau: pastikan target SO dan statusnya benar sebelum sinkronisasi.
SELECT
    so.no_so, so.status, so.kd_rute, so.gudang_id,
    d.kd_barang, d.no_lot, d.expired_date,
    d.qty, d.qty_faktur
FROM tmp_so_faktur_target target
JOIN tbso_sales_order so ON so.no_so = target.no_so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
ORDER BY so.no_so, d.id;

-- Pratinjau batch dan jumlah reservasi yang akan diterapkan.
SELECT
    gudang_id, kd_barang, no_lot, expired_date,
    qty_on_hand, qty_reserved_sekarang,
    qty_target_so, qty_so_lain, qty_reserved_baru,
    CASE
        WHEN id_batch IS NULL THEN 'BATCH_TIDAK_DITEMUKAN'
        WHEN qty_on_hand < qty_target_so THEN 'STOK_FISIK_KURANG'
        ELSE 'SIAP_SINKRON'
    END AS hasil
FROM tmp_so_faktur_repair
ORDER BY hasil, kd_barang, no_lot;

SET @so_resync_ref = CONCAT(
    'SO-RESYNC-', DATE_FORMAT(NOW(), '%Y%m%d%H%i%s'), '-',
    LEFT(REPLACE(UUID(), '-', ''), 6)
);

START TRANSACTION;

-- Terapkan hanya jika batch tersedia dan stok fisik cukup untuk seluruh SO target.
UPDATE tberp_stock_batch b
JOIN tmp_so_faktur_repair repair ON repair.id_batch = b.id
SET b.qty_reserved = repair.qty_reserved_baru,
    b.update_at = CURRENT_TIMESTAMP
WHERE repair.id_batch IS NOT NULL
  AND b.qty_on_hand >= repair.qty_target_so;

-- Catat selisih pada ledger agar saldo ledger dan batch tetap sejalan.
INSERT INTO tberp_stock_ledger
    (kd_barang, gudang_id, no_lot, expired_date, qty, tipe, ref_no, ref_type, created_at)
SELECT
    repair.kd_barang,
    repair.gudang_id,
    repair.no_lot,
    repair.expired_date,
    ABS(repair.qty_reserved_baru - repair.qty_ledger_reserved),
    CASE
        WHEN repair.qty_reserved_baru > repair.qty_ledger_reserved THEN 'RESERVE'
        ELSE 'RELEASE'
    END,
    @so_resync_ref,
    'SO_RESYNC',
    CURRENT_TIMESTAMP
FROM tmp_so_faktur_repair repair
JOIN tberp_stock_batch b ON b.id = repair.id_batch
WHERE repair.id_batch IS NOT NULL
  AND b.qty_on_hand >= repair.qty_target_so
  AND b.qty_reserved = repair.qty_reserved_baru
  AND ABS(repair.qty_reserved_baru - repair.qty_ledger_reserved) > 0.0009;

-- Verifikasi sebelum COMMIT. Batch dengan stok fisik kurang tidak berubah.
SELECT
    so.no_so, so.status, so.kd_rute,
    d.kd_barang, d.no_lot, d.expired_date, d.qty, d.qty_faktur,
    b.qty_on_hand, b.qty_reserved,
    CASE
        WHEN b.id IS NULL THEN 'BATCH_TIDAK_DITEMUKAN'
        WHEN b.qty_on_hand < GREATEST(d.qty - COALESCE(d.qty_faktur, 0), 0) THEN 'STOK_FISIK_KURANG'
        WHEN b.qty_reserved < GREATEST(d.qty - COALESCE(d.qty_faktur, 0), 0) THEN 'RESERVASI_MASIH_KURANG'
        WHEN so.status NOT IN ('siap_faktur', 'partial') THEN 'SO_BELUM_SIAP_FAKTUR'
        ELSE 'SIAP_DICOBA_FAKTUR'
    END AS hasil
FROM tmp_so_faktur_target target
JOIN tbso_sales_order so ON so.no_so = target.no_so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
LEFT JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang
 AND b.gudang_id = so.gudang_id
 AND b.no_lot <=> d.no_lot
 AND b.expired_date <=> d.expired_date
ORDER BY hasil, so.no_so, d.id;

COMMIT;
