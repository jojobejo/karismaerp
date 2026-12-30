# Data PO lokal untuk pengujian penerimaan dan pemilihan lot

Sebanyak **11 PO dengan 20 baris barang** diimpor ke database lokal `kiucoid_karismaerp_local` dari snapshot API production `https://poerp.karismaerp.com/get_data_pre_po_erp`, namespace `poerp_komersil`. Data diambil pada 30 Desember 2026. Ini adalah sampel PO asli untuk pengujian, bukan seluruh data production.

PO dipilih dari data berstatus DONE dengan persetujuan, identitas supplier yang cocok secara kode dan nama, master barang tunggal, satuan dasar yang tersedia, serta lot pada ledger/stok gudang lokal. Header, nomor PO, barang, jumlah, harga, diskon dan identitas sumber diproses melalui importer aplikasi yang tersedia. Master barang tidak diubah.

## Cara menguji

1. Login ke ERP lokal dengan akun yang dapat mengelola penerimaan barang.
2. Buka **Logistik → Data PO** (`ics/icspo`), lalu cari kode PO dalam tabel berikut, atau gunakan tautan detail.
3. Tekan tombol tambah draft pada barang. Isi Qty Diterima, lalu klik dua kali kolom No Lot.
4. Pilih lot dan periksa expired date yang terisi otomatis. Gudang **Gdg. Induk** menyediakan contoh lot untuk beberapa barang Syngenta.
5. Uji juga tombol Tambah Data Lot Baru dan Simpan Draft. Finalisasi penerimaan hanya dilakukan jika ingin melanjutkan pengujian perubahan stok lokal.

## Daftar PO

| Kode PO | Supplier | Baris barang | Pilihan lot total | Detail lokal |
| --- | --- | ---: | ---: | --- |
| KPO281226AGROM010011 | AGROM01 | 3 | 3 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q001%2FKIU%2FXII%2F2026B%2FQ022%2FKIU%2FXII%2F2026A&kd_suplier=AGROM01) |
| NKPO281226CORTE020023 | CORTE02 | 1 | 5 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q001%2FKIU%2FXII%2F2026D%2FQF35FEA6C&kd_suplier=CORTE02) |
| KPO291226CORTE020034 | CORTE02 | 1 | 5 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q002%2FKIU%2FXII%2F2026D%2FQF35FEA6C&kd_suplier=CORTE02) |
| KPO291226INTIE010037 | INTIE01 | 1 | 8 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q001%2FKIU%2FXII%2F2026L%2FQ005%2FKIU%2FX%2F2026&kd_suplier=INTIE01) |
| KPO301226OATMI010062 | OATMI01 | 1 | 3 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q001%2FKIU%2FXII%2F2026T%2FQ006%2FKIU%2FX%2F2026&kd_suplier=OATMI01) |
| KPO301226SARAN040077 | SARAN04 | 1 | 1 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q002%2FKIU%2FXII%2F2026L%2FQ014%2FKIU%2FXI%2F2026&kd_suplier=SARAN04) |
| KPO301226SARAN040078 | SARAN04 | 1 | 1 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q003%2FKIU%2FXII%2F2026F%2FQ015%2FKIU%2FXII%2F2026A&kd_suplier=SARAN04) |
| KPO301226SARIK020080 | SARIK02 | 1 | 1 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q002%2FKIU%2FXII%2F2026M%2FQ032%2FKIU%2FXII%2F2026&kd_suplier=SARIK02) |
| KPO301226SYNGE010098 | SYNGE01 | 1 | 4 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q006%2FKIU%2FXII%2F2026E%2FQ062%2FKIU%2FX%2F2026%2F1810879331&kd_suplier=SYNGE01) |
| KPO301226SYNGE010099 | SYNGE01 | 5 | 13 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q007%2FKIU%2FXII%2F2026C%2FQ065%2FKIU%2FXI%2F2026%2F1810886466&kd_suplier=SYNGE01) |
| KPO301226SYNGE010101 | SYNGE01 | 4 | 13 | [Buka](http://localhost/karismaerp/ics/detail_po?no_po=Q009%2FKIU%2FXII%2F2026%2FQ067%2FKIU%2FXI%2F2026%2F1810886491&kd_suplier=SYNGE01) |

## Contoh barang untuk pengujian

| Kode PO | Barang | Jumlah pilihan lot | Contoh lot | Expired date | Gudang |
| --- | --- | ---: | --- | --- | --- |
| NKPO281226CORTE020023 | QJAGU112 — Jagung P27 Lumigen 20 X 1 kg | 5 | 071DJMAFDRFG007 | 2027-03-19 | Gdg. Induk |
| KPO291226INTIE010037 | QMETI06 — Metindo 25 WP 40 X 500 gr* | 8 | 55852 | 2029-06-01 | Gudang Titipan Purchasing |
| KPO301226SYNGE010101 | QSCOR02 — Score 250 EC 40 X 250 ml | 6 | JAK6F25071 | 2028-06-01 | Gdg. Induk |
| KPO301226SYNGE010101 | QSCOR03 — Score 250 EC 50 X 80 ml | 3 | JAK6E21055 | 2028-05-01 | Gdg. Induk |
| KPO301226SYNGE010101 | QVIRT01 — Virtako 300 SC 10 X 20 X 10 ml | 2 | CBT6DS2030 | 2028-04-01 | Gdg. Induk |
| KPO301226SYNGE010101 | QVIRT02 — Virtako 300 SC 100 X 50 ml | 2 | JAK6DS2032 | 2028-04-01 | Gdg. Induk |

## Bukti dan batas perubahan

- Run importer lokal: `1`, aktor `local-testing/receipt-lot`.
- Pemeriksaan model daftar/detail PO menghasilkan jumlah baris yang sama dengan detail sumber, tanpa penggandaan akibat supplier.
- Seluruh 20 baris barang mempunyai konversi yang siap dan sisa jumlah penerimaan lebih dari nol.
- Pasangan lot dan expired date diperiksa melalui query yang digunakan modal pemilih lot.
- Jumlah batch, total qty on hand dan qty reserved dibandingkan sebelum/sesudah impor dan tetap sama.
- Tidak membuat draft, LPB, jurnal atau transaksi stok. Saldo stok lokal tetap tersedia untuk pengguna melanjutkan pengujian.
- Akses production hanya GET API; tidak mengonsumsi/ack antrean event dan tidak menulis database production.
- Konfigurasi sinkronisasi otomatis lokal tetap nonaktif; impor ini satu kali memakai snapshot.
- Cadangan sebelum impor, snapshot sumber dan laporan detail disimpan di `/Applications/XAMPP/xamppfiles/htdocs/karismaerp/backups/po_sync_receipt_testing_20261230_080110`. Berkas berada di direktori backup lokal yang diabaikan Git.
