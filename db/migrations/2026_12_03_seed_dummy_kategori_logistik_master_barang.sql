-- Dummy Data: Kategori Logistik untuk seluruh Master Barang (tbpo_barang)
-- Tanggal : 2026-12-03
-- Tujuan  :
--   1. Memastikan seluruh kode barang yang ada di tberp_stock_batch terdaftar di tbpo_barang
--      sehingga tidak ada barang stok gudang yang tidak memiliki klasifikasi di ICS Daily Control.
--   2. Mengisi kategori_logistik untuk 100% baris pada tbpo_barang agar siap diuji.
-- Distribusi:
--   - BENIH           : Barang dengan kelompok/kategori/nama mengandung BENIH / BIBIT / JAGUNG HIBRIDA
--   - OBAT_TANPA_LOT  : Barang non-benih dengan id_barang genap (mengabaikan perbedaan No. Lot pada Exp Date sama)
--   - OBAT_DENGAN_LOT : Barang non-benih dengan id_barang ganjil (menghitung per Expired Date + No. Lot)

-- Langkah 1: Tambahkan kode barang dari tberp_stock_batch yang belum ada di tbpo_barang (data dummy)
INSERT INTO `tbpo_barang` (
    `kode_barang`,
    `kd_suplier`,
    `nama_barang`,
    `satuan`,
    `merk_barang`,
    `kelompok_barang`,
    `kategori_barang`,
    `is_active`,
    `is_lot`,
    `kategori_logistik`
)
SELECT
    src.kd_barang AS kode_barang,
    'DUMMY-SUP' AS kd_suplier,
    src.kd_barang AS nama_barang,
    'PCS' AS satuan,
    '' AS merk_barang,
    CASE
        WHEN UPPER(src.kd_barang) LIKE '%BNH%' OR UPPER(src.kd_barang) LIKE '%BENIH%' THEN 'Benih'
        ELSE 'Obat'
    END AS kelompok_barang,
    'Sync Stock Batch' AS kategori_barang,
    'T' AS is_active,
    'T' AS is_lot,
    '' AS kategori_logistik
FROM (
    SELECT DISTINCT TRIM(b.kd_barang) AS kd_barang
    FROM tberp_stock_batch b
    WHERE b.kd_barang IS NOT NULL AND TRIM(b.kd_barang) != ''
) src
LEFT JOIN tbpo_barang p ON p.kode_barang = src.kd_barang
WHERE p.kode_barang IS NULL;

-- Langkah 2: Isi kategori_logistik untuk seluruh baris tbpo_barang yang masih kosong
UPDATE `tbpo_barang`
SET `kategori_logistik` = CASE
    WHEN UPPER(COALESCE(`kelompok_barang`, '')) LIKE '%BENIH%'
      OR UPPER(COALESCE(`kategori_barang`, '')) LIKE '%BENIH%'
      OR UPPER(COALESCE(`nama_barang`, '')) LIKE '%BENIH%'
      OR UPPER(COALESCE(`kategori_barang`, '')) LIKE '%JAGUNG HIBRIDA%'
      OR UPPER(COALESCE(`kelompok_barang`, '')) LIKE '%BIBIT%'
      THEN 'BENIH'
    WHEN MOD(`id_barang`, 2) = 0
      THEN 'OBAT_TANPA_LOT'
    ELSE 'OBAT_DENGAN_LOT'
END
WHERE `kategori_logistik` IS NULL OR `kategori_logistik` = '';
