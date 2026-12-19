# Alur Sales Online dan Plotting Trip

## Tujuan

SO Sales Online dimiliki oleh sales yang membuatnya. Jobdesk `MT SALES ONLINE` otomatis memberi sumber `ONLINE`; form tidak memakai ceklis jenis order.

## Order customer dengan rute OL Shop

Jika rute efektif SO/customer adalah `OL Shop`, SO langsung masuk antrean Admin SC untuk difakturkan. SO ini tidak perlu ditetapkan atau diplot oleh Manager Distribusi.

## Order Online untuk pengiriman truk

SO Online berstatus `open` atau `partial`, belum terikat trip, dan rute efektifnya bukan `OL Shop` tampil melalui tombol **SO Online** pada halaman **Logistik → SO Siap Loading**. Tombol tersebut hanya tersedia untuk Manager Distribusi.

Amar memilih trip aktif LK/KK yang sudah ada, misalnya trip SBY, lalu memilih satu atau beberapa SO Online. Sistem memeriksa status trip serta kapasitas tonase dan kubikasi. Jika berhasil, sistem menetapkan rute SO sesuai rute trip, mengikat SO ke `id_trip`, mencatat activity log, dan memindahkannya ke status `sedang_verifikasi` agar langsung tampil di antrean loading trip tersebut.

SO pada trip yang sudah memiliki DO hanya bisa ditambahkan saat trip berada pada status `MENUNGGU_TAMBAHAN` atau `PROSES_TAMBAHAN`. Setelah trip dipilih, order mengikuti plan pengiriman trip yang sama.

## Catatan teknis

- Pemilik SO disimpan di `create_by`; sumber order disimpan di `so_source`.
- Rute customer default disimpan di `tb_customer.kd_rute`; rute trip menjadi rute pengiriman untuk SO yang diplot.
- Relasi trip tersimpan di `tbso_sales_order.id_trip`.
