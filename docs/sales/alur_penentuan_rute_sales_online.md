# Alur Penanganan SO Sales Online

## Tujuan

SO Sales Online dibuat oleh sales. Manager Distribusi menentukan apakah order masuk pengiriman truk perusahaan dengan memilih trip aktif yang sesuai.

## Penanganan OL Shop

Jika rute efektif SO/customer adalah `OL Shop`, SO langsung diproses Admin SC untuk difakturkan. SO ini tidak masuk antrean plotting Manager Distribusi.

## Plot ke trip aktif

SO Online berstatus `open` atau `partial`, belum memiliki trip, dan rute efektifnya bukan `OL Shop` tersedia pada tombol **SO Online** di halaman **Logistik → SO Siap Loading**. Manager Distribusi memilih trip aktif berjenis rute LK/KK, seperti trip SBY, kemudian menandai SO yang akan digabungkan.

Saat disimpan, sistem memeriksa status trip dan kapasitas, mengisi `tbso_sales_order.kd_rute` dengan rute trip, mengikat `tbso_sales_order.id_trip`, dan mengubah status menjadi `sedang_verifikasi`. Order kemudian terlihat bersama SO lain pada antrean loading trip terpilih.

Trip yang sudah memiliki DO hanya menerima SO tambahan jika sedang berada dalam status `MENUNGGU_TAMBAHAN` atau `PROSES_TAMBAHAN`. Order tambahan mengikuti plan pengiriman trip tersebut.
