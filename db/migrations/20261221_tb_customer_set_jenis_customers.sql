-- Tandai data pada tabel customer sebagai Customers jika jenisnya masih kosong.
UPDATE `tb_customer`
SET `jenis` = 'customers'
WHERE `jenis` IS NULL OR TRIM(`jenis`) = '';
