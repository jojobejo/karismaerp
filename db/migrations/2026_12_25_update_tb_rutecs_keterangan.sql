-- Memperbarui keterangan rute sesuai daftar jalur terbaru.
-- Kueri aman dijalankan ulang dan tidak mengubah rute lain atau jenis rute.
START TRANSACTION;

UPDATE `tb_rutecs`
SET `keterangan` = CASE UPPER(TRIM(`kd_rute`))
    WHEN 'BLI-1' THEN 'KINTAMANI'
    WHEN 'BLI-2' THEN 'TABANAN'
    WHEN 'KD-1' THEN 'NGANJUK'
    WHEN 'KD-2' THEN 'TULUNGAGUNG'
    WHEN 'MD-1' THEN 'NGAWI'
    WHEN 'MD-2' THEN 'PONOROGO'
    WHEN 'MLG' THEN 'MALANG'
    WHEN 'P-1' THEN 'TUBAN'
    WHEN 'P-2' THEN 'BOJONEGORO'
    WHEN 'SBY' THEN 'SURABAYA'
    WHEN 'BWI-1' THEN 'SANGGAR KALIPAIT'
    WHEN 'BWI-2' THEN 'SEMPU MUNCAR'
    WHEN 'JWS' THEN 'WONGSOREJO'
    WHEN 'JBR' THEN 'SEMPOLAN'
    WHEN 'JUT' THEN 'SUKOWONO'
    WHEN 'JLS' THEN 'AMBULU KENCONG'
    WHEN 'LMJ' THEN 'LUMAJANG'
    WHEN 'PRB' THEN 'PROBOLINGGO'
    WHEN 'STB' THEN 'SITUBONDO'
    WHEN 'KRS' THEN 'KRAKSAAN'
    WHEN 'MDR' THEN 'MADURA'
    ELSE `keterangan`
END
WHERE UPPER(TRIM(`kd_rute`)) IN (
    'BLI-1', 'BLI-2', 'KD-1', 'KD-2', 'MD-1', 'MD-2', 'MLG',
    'P-1', 'P-2', 'SBY', 'BWI-1', 'BWI-2', 'JWS', 'JBR', 'JUT',
    'JLS', 'LMJ', 'PRB', 'STB', 'KRS', 'MDR'
);

COMMIT;
