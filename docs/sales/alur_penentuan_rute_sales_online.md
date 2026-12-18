# Alur Penentuan Rute Sales Online

## Tujuan

SO Sales Online dibuat oleh sales tanpa menentukan rute. Manager Distribusi menetapkan tujuan pengiriman setelah SO tercatat.

## Penentuan rute dan tujuan faktur

- Jika `tb_customer.kd_rute` adalah `OL Shop` dan `tbso_sales_order.kd_rute` masih kosong, SO langsung masuk daftar Admin SC untuk difakturkan. SO ini tidak masuk antrean Manager Distribusi.
- Jika `tbso_sales_order.kd_rute` sudah berisi `OL Shop` atau customer memiliki rute lain, SO masuk antrean **Logistik → Tentukan Rute SO Online**. Manager Distribusi memilih rute truk dari `tb_rutecs` yang `jenis_rute`-nya `LK` atau `KK`.
- Setelah rute truk ditetapkan, SO dapat diplot ke trip dan mengikuti alur loading truk perusahaan.
- Akses menu dan penyimpanan penetapan rute dibatasi untuk jobdesk `MT MANAGER DISTRIBUSI`.

## Perilaku halaman

Antrean Manager menampilkan SO Online `open`/`partial` yang belum masuk trip dan membutuhkan plotting. Penetapan tujuan truk disimpan pada `tbso_sales_order.kd_rute` dan activity log. Customer dengan rute default `OL Shop` tanpa rute penugasan SO dikecualikan dari antrean ini agar langsung diproses Admin SC.
