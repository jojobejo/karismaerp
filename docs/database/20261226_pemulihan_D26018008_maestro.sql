-- Pemulihan stok faktur D26018008 untuk Maestro 200 EC 10 X 1 ltr.
-- Dari dump 26/12: SO qty 250, lot awal 20260502 hanya tersisa 34,
-- lot pengganti 20260528 memiliki stok fisik 1.450 dan expired yang sama.
-- Periksa pratinjau pada database online sebelum menjalankan transaksi.

SELECT
    so.no_so, so.status, so.gudang_id,
    d.id AS id_so_detail, d.kd_barang, d.nama_barang,
    d.no_lot AS lot_so, d.expired_date AS expired_so,
    d.qty, d.qty_faktur,
    asal.qty_on_hand AS qty_lot_so, asal.qty_reserved AS reserved_lot_so,
    tujuan.no_lot AS lot_pengganti,
    tujuan.expired_date AS expired_pengganti,
    tujuan.qty_on_hand AS qty_lot_pengganti,
    tujuan.qty_reserved AS reserved_lot_pengganti
FROM tbso_sales_order so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
LEFT JOIN tberp_stock_batch asal
  ON asal.kd_barang = d.kd_barang
 AND asal.gudang_id = so.gudang_id
 AND asal.no_lot = d.no_lot
 AND asal.expired_date = d.expired_date
LEFT JOIN tberp_stock_batch tujuan
  ON tujuan.kd_barang = d.kd_barang
 AND tujuan.gudang_id = so.gudang_id
 AND tujuan.no_lot = '20260528'
 AND tujuan.expired_date = '2031-05-01'
WHERE so.no_so = 'D26018008';

START TRANSACTION;

-- Pindahkan SO ke lot yang tersedia jika baris masih memakai lot lama.
UPDATE tbso_sales_order_detail d
JOIN tbso_sales_order so ON so.id_so = d.id_so
JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang
 AND b.gudang_id = so.gudang_id
 AND b.no_lot = '20260528'
 AND b.expired_date = '2031-05-01'
SET d.no_lot = '20260528',
    d.expired_date = '2031-05-01'
WHERE so.no_so = 'D26018008'
  AND d.kd_barang = 'QMAES01'
  AND d.no_lot = '20260502'
  AND d.expired_date = '2031-05-01'
  AND d.qty = 250
  AND COALESCE(d.qty_faktur, 0) = 0
  AND b.qty_on_hand - b.qty_reserved >= 250;

-- Tambahkan reservasi satu kali untuk SO ini pada lot pengganti.
UPDATE tberp_stock_batch b
SET b.qty_reserved = b.qty_reserved + 250,
    b.update_at = CURRENT_TIMESTAMP
WHERE b.kd_barang = 'QMAES01'
  AND b.gudang_id = 2
  AND b.no_lot = '20260528'
  AND b.expired_date = '2031-05-01'
  AND b.qty_on_hand - b.qty_reserved >= 250
  AND EXISTS (
      SELECT 1
      FROM tbso_sales_order so
      JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
      WHERE so.no_so = 'D26018008'
        AND d.kd_barang = 'QMAES01'
        AND d.no_lot = '20260528'
        AND d.expired_date = '2031-05-01'
        AND d.qty = 250
        AND COALESCE(d.qty_faktur, 0) = 0
  )
  AND NOT EXISTS (
      SELECT 1 FROM tberp_stock_ledger
      WHERE ref_no = 'REPAIR-D26018008-20261226'
        AND kd_barang = 'QMAES01'
        AND gudang_id = 2
        AND no_lot = '20260528'
        AND expired_date = '2031-05-01'
        AND tipe = 'RESERVE'
  );

INSERT INTO tberp_stock_ledger
    (kd_barang, gudang_id, no_lot, expired_date, qty, tipe, ref_no, ref_type, created_at)
SELECT
    'QMAES01', 2, '20260528', '2031-05-01', 250, 'RESERVE',
    'REPAIR-D26018008-20261226', 'STOCK_RESERVATION_REPAIR', CURRENT_TIMESTAMP
WHERE EXISTS (
    SELECT 1 FROM tbso_sales_order so
    JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
    JOIN tberp_stock_batch b
      ON b.kd_barang = d.kd_barang
     AND b.gudang_id = so.gudang_id
     AND b.no_lot = d.no_lot
     AND b.expired_date = d.expired_date
    WHERE so.no_so = 'D26018008'
      AND d.kd_barang = 'QMAES01'
      AND d.no_lot = '20260528'
      AND d.expired_date = '2031-05-01'
      AND d.qty = 250
      AND COALESCE(d.qty_faktur, 0) = 0
      AND b.qty_reserved >= 250
)
AND NOT EXISTS (
    SELECT 1 FROM tberp_stock_ledger
    WHERE ref_no = 'REPAIR-D26018008-20261226'
);

SELECT
    so.no_so, so.status, d.kd_barang, d.nama_barang,
    d.no_lot, d.expired_date, d.qty, d.qty_faktur,
    b.qty_on_hand, b.qty_reserved,
    CASE
        WHEN b.id IS NULL THEN 'BATCH_TIDAK_DITEMUKAN'
        WHEN b.qty_on_hand < d.qty - COALESCE(d.qty_faktur, 0) THEN 'STOK_FISIK_KURANG'
        WHEN b.qty_reserved < d.qty - COALESCE(d.qty_faktur, 0) THEN 'RESERVASI_MASIH_KURANG'
        WHEN so.status NOT IN ('siap_faktur', 'partial') THEN 'SO_BELUM_SIAP_FAKTUR'
        ELSE 'SIAP_DICOBA_FAKTUR'
    END AS hasil
FROM tbso_sales_order so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
LEFT JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang
 AND b.gudang_id = so.gudang_id
 AND b.no_lot = d.no_lot
 AND b.expired_date = d.expired_date
WHERE so.no_so = 'D26018008'
  AND d.kd_barang = 'QMAES01';

COMMIT;
