# Alur Sales Online dan Plotting Trip

## Tujuan

SO Sales Online dimiliki oleh sales yang membuatnya. Jobdesk `MT SALES ONLINE` otomatis memberi sumber `ONLINE`; form tidak memakai ceklis jenis order.

## Order customer dengan rute OL Shop

Jika `tb_customer.kd_rute = 'OL Shop'` dan `tbso_sales_order.kd_rute` masih kosong, SO langsung masuk antrean Admin SC untuk difakturkan. SO ini tidak perlu ditetapkan oleh Manager Distribusi.

## Order yang perlu plotting truk

SO Online dengan customer selain rute OL Shop, atau SO yang secara eksplisit memiliki `tbso_sales_order.kd_rute = 'OL Shop'`, masuk ke menu **Logistik → Tentukan Rute SO Online**. Manager Distribusi memilih rute tujuan dari `tb_rutecs` berjenis `LK` atau `KK`.

Setelah rute ditetapkan:

1. SO tersedia di halaman Penentuan Rute untuk plotting.
2. SO dapat ditambahkan ke trip aktif pada rute yang sama atau dikonfirmasi untuk loading sesuai alur rute.
3. Kapasitas trip diperiksa dan perubahan dicatat pada activity log.

## Catatan teknis

- Pemilik SO disimpan di `create_by`; sumber order disimpan di `so_source`.
- Rute customer default disimpan di `tb_customer.kd_rute`; rute penugasan/plotting SO disimpan di `tbso_sales_order.kd_rute`.
- Relasi trip tersimpan di `tbso_sales_order.id_trip`.
