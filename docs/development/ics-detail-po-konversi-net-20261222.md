# Konversi net pada Draft Penerimaan Barang

## Tujuan

Route `ics/detail_po?no_po=...&kd_suplier=...` menghitung Qty Kecil dalam **satuan dasar master barang** pada modal **Draft Penerimaan Barang** dari net master barang yang dipasangkan melalui `tbpo_detail_po.kd_barang = tbpo_barang.kode_barang`. Tujuannya menyamakan jumlah kemasan kecil dengan acuan Purchasing, termasuk saat faktor `qty_kecil / qty` PO lama berbeda.

## Acuan spreadsheet

Sumber: `C:/Users/bram/Downloads/Konversi Net Berat-Packaging.xlsx`.

- `Master!A3:L7973`: kode barang dan empat nilai net pada I/J/K/L.
- `Master!J3 = I3 / 1000`: net per pack dalam satuan Kg/Ltr sesuai konvensi workbook.
- `Master!K3 = H3 × I3`, dengan `H3 = E3 × F3 × G3`: net per box dalam gr/ml.
- `Master!L3 = K3 / 1000`: net per box dalam satuan Kg/Ltr sesuai konvensi workbook.
- `Konversi Net!D6:E6`: jumlah Kg/Ltr dibagi net per box atau net per pack.
- `Konversi Net!K6`: jumlah box dikali net per box.
- `Konversi Net!Q6`: jumlah pack dikali net per pack.

Instruksi atau teks lain di workbook tidak dijadikan instruksi pengembangan. Workbook asli tidak diubah. Pencocokan aplikasi menggunakan **kode barang**, meskipun contoh lookup Excel menggunakan nama barang.

## Perilaku konversi

Kolom **Satuan** dan Qty Kecil mengikuti `tbpo_barang.satuan` berdasarkan kode barang. Qty Diterima tetap menggunakan satuan PO, dengan label tersendiri agar kedua nilai dapat dibedakan.

Faktor = net ekuivalen satu satuan PO / net ekuivalen satu satuan dasar master. Qty Kecil = Qty Diterima × faktor.

| Satuan | Net ekuivalen per satuan |
|---|---|
| Kg/Ltr beserta alias | 1 |
| Gr/ml beserta alias | 0,001 |
| Box/Zak/Dus/Karton | Net per Box |
| Kemasan, misalnya Btl/Pack/Pcs/Pail | Net per Pack |

Jika satuan PO dan satuan dasar sudah setara, faktor = 1. Contoh: master Btl, 2 Box berisi 15 botol masing-masing → 30 Btl. Master Kg dengan net 7,5 Kg per box, 2 Box → 15 Kg. Master Kg dengan PO 170 Kg → 170 Kg.

Prioritas net per pack: `net_pack_btl_kg`; bila nol, gunakan `net_gr_ml / 1000`. Prioritas net per box: `net_box_kg`; bila nol, gunakan `net_box / 1000`. Rumus mengikuti konvensi gr/ml → Kg/Ltr dalam workbook, tanpa menambahkan perhitungan massa jenis.

Apabila net yang dibutuhkan belum tersedia untuk konversi satuan berbeda, faktor PO sebelumnya tetap dipakai dan modal menampilkan keterangannya. Satuan dasar master yang kosong memblokir simpan draft dan harus dilengkapi melalui Master Barang. Pembagian nol dilindungi menggunakan `NULLIF`. Qty Kecil dibulatkan **dua desimal per baris** sesuai `tb_tmp_po_received.qty_diterima` dan `tb_lpb_detail.qty_diterima` yang bertipe DECIMAL(18,2). Hasil positif yang menjadi 0 setelah pembulatan ditolak server.

Fallback faktor lama hanya dapat disimpan untuk satuan dasar kemasan. Jika tujuan adalah Kg/Ltr/gr/ml atau Box/Zak dan net belum cukup untuk konversi satuan berbeda, metadata `conversion_ready=0` menonaktifkan simpan dan server menolak penyimpanan. Angka jumlah kemasan dari faktor lama tidak boleh langsung diberi label Kg atau Box. Pengujian mencakup kondisi ini serta satuan master kosong.

## Implementasi aplikasi

- `application/models/M_Logistik.php`: satu sumber ekspresi faktor net, jumlah order kecil, serta metadata net, `base_unit` (master), dan `po_unit` (PO). Faktor digunakan oleh detail PO, pembacaan draft, ringkasan draft, sisa item, dan validasi sisa saat finalisasi. Join master memilih satu record utuh per kode agar field dari duplikat tidak tercampur. Jika kolom net belum dimigrasikan, pembacaan menggunakan nilai 0 dan faktor lama.
- `application/controllers/logistik/C_Ics.php`: endpoint pembukaan draft mengirim metadata master terbaru; penyimpanan menghitung ulang Qty Kecil dari faktor server dan membandingkan jumlahnya dengan sisa PO. Nilai satuan yang dikirim divalidasi terhadap satuan dasar master dan disimpan dalam ejaan yang digunakan master, bukan satuan PO. Harga per kemasan kecil untuk konversi net dihitung dari harga exclude per satuan PO dibagi faktor baru, sehingga perubahan faktor tidak menggandakan nilai pembelian.
- `application/views/content/logistik/ics/detail_po.php`: empat field net hanya-baca, keterangan faktor, dan perhitungan Qty Kecil otomatis. Tombol simpan/tambah dinonaktifkan sampai metadata berhasil dimuat. Respons permintaan pembukaan item yang sudah diganti diabaikan untuk menghindari tertukarnya data antarbarang.

Nilai `tbpo_detail_po.qty_kecil`, transaksi LPB, dan draft lama tidak diperbarui massal. Sisa PO pada alur draft dihitung menggunakan faktor net terbaru, sedangkan penerimaan terdahulu tetap dikurangkan sebagai nilai satuan dasar yang tersimpan. Data lama yang dahulu dicatat dalam unit lain perlu ditinjau sebelum finalisasi; tidak ada konversi massal riwayat. Setelah memperbarui net untuk barang yang memiliki draft lama, periksa kembali Qty Diterima sebelum menyimpan/finalisasi karena tampilan satuan besar berasal dari Qty Kecil dibagi faktor terbaru.

## Validasi

`C:/xampp/php/php.exe scripts/test_ics_po_net_conversion.php` menjalankan query model pada tabel sementara MariaDB. Cakupan: contoh Convey 170 Kg/Ltr → 8500 kemasan, Atonik 1667 Box → 25005 kemasan, Zak, Pcs/Pack, master Kg/Btl/Zak/Ltr, satuan PO sama dengan master tanpa net, master tanpa satuan, faktor PO lama yang berbeda, fallback net nol, fallback kolom gr/ml, fallback net box, pecahan dan pembulatan, konsistensi sisa pada detail dan validasi final, penerimaan lama yang mengurangi sisa, serta satuan dasar pada pembacaan draft dan ringkasan draft. Pengujian tidak membuat LPB pada data aplikasi.

Seluruh pengujian lulus; lint PHP dan pemeriksaan sintaks JavaScript lulus. Uji visual browser dan penyimpanan/finalisasi HTTP melalui sesi login belum dilakukan.

Terkait: [Database dan bukti impor](../database/ics-detail-po-konversi-net-20261222.md), [Panduan penggunaan](../penggunaan/ics-detail-po-konversi-net-20261222.md).
