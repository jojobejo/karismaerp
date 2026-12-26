-- Pemulihan reservasi untuk faktur yang gagal setelah impor stok.
-- Jalankan pada database online kiuaccdev setelah mencocokkan hasil pratinjau.
-- Dua SO D dialihkan ke lot lain yang stok fisiknya tersedia di gudang yang sama.

-- Pratinjau kondisi. Hasil harus cocok dengan nilai di komentar sebelum blok perubahan dijalankan.
SELECT so.no_so, so.status, so.gudang_id, d.kd_barang, d.no_lot, d.expired_date,
       d.qty, d.qty_faktur, b.qty_on_hand, b.qty_reserved
FROM tbso_sales_order so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
LEFT JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang AND b.gudang_id = so.gudang_id
 AND b.no_lot = d.no_lot AND b.expired_date = d.expired_date
WHERE so.no_so IN ('B26018298', 'B26018300', 'B26018352', 'D26018027', 'D26018028')
ORDER BY so.no_so, d.id;

SELECT kd_barang, gudang_id, no_lot, expired_date, qty_on_hand, qty_reserved
FROM tberp_stock_batch
WHERE gudang_id = 2
  AND ((kd_barang = 'QJAGU100' AND no_lot = '261104AF01' AND expired_date = '2027-08-01')
    OR (kd_barang = 'QJAGU104' AND no_lot = '2252103' AND expired_date = '2027-09-01'));

-- Jika pratinjau cocok, jalankan blok ini.
START TRANSACTION;

-- Kunci reservasi SO B26018298 pada batch yang masih memiliki 24 pcs fisik.
UPDATE tberp_stock_batch
SET qty_reserved = 24, update_at = CURRENT_TIMESTAMP
WHERE kd_barang = 'QGREE03' AND gudang_id = 2
  AND no_lot = 'PNB41003386' AND expired_date = '2031-09-01'
  AND qty_on_hand >= 24 AND qty_reserved = 0;

-- Pulihkan seluruh kebutuhan SO aktif pada batch QMELO26 (610 pcs dari snapshot dump).
UPDATE tberp_stock_batch
SET qty_reserved = 610, update_at = CURRENT_TIMESTAMP
WHERE kd_barang = 'QMELO26' AND gudang_id = 2
  AND no_lot = '260915AF02' AND expired_date = '2028-03-17'
  AND qty_on_hand >= 610 AND qty_reserved = 5;

-- Alihkan SO D26018027 ke lot QJAGU100 yang masih tersedia.
UPDATE tbso_sales_order_detail d
JOIN tbso_sales_order so ON so.id_so = d.id_so
JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang AND b.gudang_id = so.gudang_id
 AND b.no_lot = '261104AF01' AND b.expired_date = '2027-08-01'
SET d.no_lot = '261104AF01', d.expired_date = '2027-08-01'
WHERE so.no_so = 'D26018027' AND d.kd_barang = 'QJAGU100'
  AND d.no_lot = '260923AF01' AND d.expired_date = '2027-06-23'
  AND d.qty = 80 AND COALESCE(d.qty_faktur, 0) = 0
  AND b.qty_on_hand - b.qty_reserved >= 80;

UPDATE tberp_stock_batch
SET qty_reserved = 1120, update_at = CURRENT_TIMESTAMP
WHERE kd_barang = 'QJAGU100' AND gudang_id = 2
  AND no_lot = '261104AF01' AND expired_date = '2027-08-01'
  AND qty_reserved = 1040 AND qty_on_hand >= 1120
  AND EXISTS (
    SELECT 1 FROM tbso_sales_order so
    JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
    WHERE so.no_so = 'D26018027' AND d.kd_barang = 'QJAGU100'
      AND d.no_lot = '261104AF01' AND d.expired_date = '2027-08-01'
  );

-- Alihkan SO D26018028 ke lot QJAGU104 yang masih tersedia.
UPDATE tbso_sales_order_detail d
JOIN tbso_sales_order so ON so.id_so = d.id_so
JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang AND b.gudang_id = so.gudang_id
 AND b.no_lot = '2252103' AND b.expired_date = '2027-09-01'
SET d.no_lot = '2252103', d.expired_date = '2027-09-01'
WHERE so.no_so = 'D26018028' AND d.kd_barang = 'QJAGU104'
  AND d.no_lot = '2251866' AND d.expired_date = '2027-08-01'
  AND d.qty = 120 AND COALESCE(d.qty_faktur, 0) = 0
  AND b.qty_on_hand - b.qty_reserved >= 120;

UPDATE tberp_stock_batch
SET qty_reserved = 120, update_at = CURRENT_TIMESTAMP
WHERE kd_barang = 'QJAGU104' AND gudang_id = 2
  AND no_lot = '2252103' AND expired_date = '2027-09-01'
  AND qty_reserved = 0 AND qty_on_hand >= 120
  AND EXISTS (
    SELECT 1 FROM tbso_sales_order so
    JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
    WHERE so.no_so = 'D26018028' AND d.kd_barang = 'QJAGU104'
      AND d.no_lot = '2252103' AND d.expired_date = '2027-09-01'
  );

-- Catat pemulihan agar ledger selaras dengan batch.
INSERT INTO tberp_stock_ledger
  (kd_barang, gudang_id, no_lot, expired_date, qty, tipe, ref_no, ref_type, created_at)
SELECT 'QGREE03', 2, 'PNB41003386', '2031-09-01', 24, 'RESERVE',
       'REPAIR-B26018298-20261226', 'STOCK_RESERVATION_REPAIR', CURRENT_TIMESTAMP
WHERE EXISTS (
  SELECT 1 FROM tberp_stock_batch
  WHERE kd_barang = 'QGREE03' AND gudang_id = 2
    AND no_lot = 'PNB41003386' AND expired_date = '2031-09-01'
    AND qty_reserved = 24
)
AND NOT EXISTS (
  SELECT 1 FROM tberp_stock_ledger WHERE ref_no = 'REPAIR-B26018298-20261226'
);

INSERT INTO tberp_stock_ledger
  (kd_barang, gudang_id, no_lot, expired_date, qty, tipe, ref_no, ref_type, created_at)
SELECT 'QMELO26', 2, '260915AF02', '2028-03-17', 605, 'RESERVE',
       'REPAIR-B26018300-B26018352-20261226', 'STOCK_RESERVATION_REPAIR', CURRENT_TIMESTAMP
WHERE EXISTS (
  SELECT 1 FROM tberp_stock_batch
  WHERE kd_barang = 'QMELO26' AND gudang_id = 2
    AND no_lot = '260915AF02' AND expired_date = '2028-03-17'
    AND qty_reserved = 610
)
AND NOT EXISTS (
  SELECT 1 FROM tberp_stock_ledger WHERE ref_no = 'REPAIR-B26018300-B26018352-20261226'
);

INSERT INTO tberp_stock_ledger
  (kd_barang, gudang_id, no_lot, expired_date, qty, tipe, ref_no, ref_type, created_at)
SELECT 'QJAGU100', 2, '261104AF01', '2027-08-01', 80, 'RESERVE',
       'D26018027', 'SALES_ORDER', CURRENT_TIMESTAMP
WHERE EXISTS (
  SELECT 1 FROM tbso_sales_order so
  JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
  WHERE so.no_so = 'D26018027' AND d.kd_barang = 'QJAGU100'
    AND d.no_lot = '261104AF01' AND d.expired_date = '2027-08-01'
)
AND NOT EXISTS (
  SELECT 1 FROM tberp_stock_ledger
  WHERE ref_no = 'D26018027' AND ref_type = 'SALES_ORDER'
    AND kd_barang = 'QJAGU100' AND no_lot = '261104AF01'
    AND expired_date = '2027-08-01' AND tipe = 'RESERVE'
);

INSERT INTO tberp_stock_ledger
  (kd_barang, gudang_id, no_lot, expired_date, qty, tipe, ref_no, ref_type, created_at)
SELECT 'QJAGU104', 2, '2252103', '2027-09-01', 120, 'RESERVE',
       'D26018028', 'SALES_ORDER', CURRENT_TIMESTAMP
WHERE EXISTS (
  SELECT 1 FROM tbso_sales_order so
  JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
  WHERE so.no_so = 'D26018028' AND d.kd_barang = 'QJAGU104'
    AND d.no_lot = '2252103' AND d.expired_date = '2027-09-01'
)
AND NOT EXISTS (
  SELECT 1 FROM tberp_stock_ledger
  WHERE ref_no = 'D26018028' AND ref_type = 'SALES_ORDER'
    AND kd_barang = 'QJAGU104' AND no_lot = '2252103'
    AND expired_date = '2027-09-01' AND tipe = 'RESERVE'
);

-- Periksa hasil sebelum commit. Jika tidak sesuai, jalankan ROLLBACK.
SELECT so.no_so, d.kd_barang, d.no_lot, d.expired_date, d.qty,
       b.qty_on_hand, b.qty_reserved
FROM tbso_sales_order so
JOIN tbso_sales_order_detail d ON d.id_so = so.id_so
LEFT JOIN tberp_stock_batch b
  ON b.kd_barang = d.kd_barang AND b.gudang_id = so.gudang_id
 AND b.no_lot = d.no_lot AND b.expired_date = d.expired_date
WHERE so.no_so IN ('B26018298', 'B26018300', 'B26018352', 'D26018027', 'D26018028')
ORDER BY so.no_so, d.id;

COMMIT;
