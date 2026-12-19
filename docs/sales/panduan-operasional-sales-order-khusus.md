# Panduan Operasional Sales Order Khusus

Panduan ini melengkapi panduan alur Sales Order (SO) KARISMA ERP dengan prosedur **SO konsinyasi, SO Test Market, Faktur Z, dan Faktur H**. Isinya mengikuti form, validasi, status, dan proses yang tersedia di aplikasi. Nama menu dapat berbeda menurut hak akses.

## 1. Alur umum Sales Order

1. Buka **Sales Order → Buat SO** (`sales_order/create`).
2. Isi tanggal, pilih customer/kios, gudang, cara pembayaran, dan salesman bila kolom tersebut tersedia untuk akun Anda.
3. Tambahkan barang. Untuk setiap item, pilih batch/lot dan tanggal kedaluwarsa yang sesuai, lalu isi jumlah. Periksa stok tersedia, harga, diskon, serta kesesuaian tempo antarbarang.
4. Periksa plafon, piutang tertunggak, persetujuan harga di bawah pricelist, tonase, dan kubikasi. Selesaikan permintaan persetujuan yang muncul sebelum melanjutkan.
5. Simpan SO. SO berstatus `Draft` masih dapat diperiksa dan diedit.
6. Dari detail SO, lakukan perekaman (`Rekam SO`). Status berubah menjadi `Open`, dan stok dipesan/reserved. Jika barang seluruhnya atau sebagian belum dapat dipesan, tinjau pesan sistem dan minta bantuan supervisor.
7. Lanjutkan pengelompokan rute, penjadwalan, verifikasi fisik checker, dan pembuatan faktur menurut alur umum perusahaan. Jumlah faktur tidak boleh melampaui jumlah yang lolos verifikasi checker.

Jangan membatalkan dokumen hanya untuk memperbaiki data yang dapat diedit. Jika SO sudah masuk alur berikutnya, gunakan mekanisme permintaan pembatalan/persetujuan yang tersedia dan ikuti SOP perusahaan.

## 2. Sales Order Konsinyasi

SO konsinyasi adalah SO yang menggunakan **Gudang Konsinyasi**, bukan penanda khusus di form. Sistem saat ini hanya menyediakan gudang SO yang aktif dengan ID 2 atau 13; gudang ID 13 dikenali sebagai gudang konsinyasi. Nama gudang dapat berbeda sesuai data master setempat. Pastikan label gudang pada pilihan dan detail SO benar sebelum menyimpan.

### Membuat SO dan faktur

1. Pada form Buat SO, pilih customer dan **Gudang Konsinyasi**.
2. Tambahkan barang yang tersedia pada gudang tersebut. Sistem memvalidasi stok, batch, kedaluwarsa dan tempo produk.
3. Periksa cara pembayaran, harga dan kuantitas, kemudian simpan serta rekam SO.
4. Teruskan pemenuhan dan pemeriksaan barang melalui alur pengiriman yang berlaku.
5. Admin SC membuka SO yang siap difakturkan dan menerbitkan faktur. Nomor faktur konsinyasi mendapat awalan **K**. Contoh formatnya mengikuti nomor yang dibuat aplikasi.
6. Setelah faktur terbit, sistem mencatat barang laku yang menunggu penyelesaian konsinyasi. Faktur K **tidak membuat jurnal penjualan otomatis pada saat penerbitan**. Ikuti proses Tracking/Penyelesaian Konsinyasi oleh Purchasing untuk memasukkan harga beli serta dokumen invoice supplier dan menyelesaikan posting sesuai kewenangan.

### Pemeriksaan dan koreksi

- Cocokkan gudang, batch, kuantitas, customer, dan nomor SO pada faktur K.
- Untuk melihat alur barang laku dan penyelesaian, buka **Purchasing → Konsinyasi** (`purchasing/konsinyasi`): tab **Tracking** untuk posisi/ringkasan barang dan tab **Penyelesaian** untuk transaksi barang laku.
- Catat batch penerimaan dan invoice supplier sesuai dokumen sumber. Jangan menganggap faktur K sendiri sebagai bukti pelunasan supplier atau jurnal final.
- Jika ada salah gudang atau jumlah, hentikan proses lanjutan dan minta koreksi dari petugas berwenang. Jangan mengganti jenis gudang hanya untuk mendapatkan awalan faktur tertentu.

**Hasil yang diharapkan:** stok keluar dari lokasi konsinyasi mengikuti faktur; transaksi masuk ke tracking konsinyasi untuk rekonsiliasi. Tempo konsinyasi ditentukan aturan produk/gudang pada aplikasi (panduan tempo saat ini menyebut 90 hari); selalu periksa nilai yang ditampilkan di SO dan faktur.

## 3. Sales Order Test Market

Test Market dipakai untuk menitipkan barang kepada kios agar penjualan dan HPP diakui saat kios membeli barang, bukan ketika barang pertama kali dititipkan.

### Membuat dan merekam SO Test Market

1. Buat SO seperti biasa dengan **Gudang Induk** sebagai sumber barang.
2. Centang **Test Market** pada form SO. Jangan sekaligus memilih penanda Faktur Z untuk satu transaksi.
3. Masukkan barang, batch/lot, jumlah, dan tujuan kios. Tempo item Test Market ditetapkan **0 hari** oleh sistem.
4. Simpan SO sebagai draft dan periksa kembali item serta tujuan. Setelah benar, rekam SO.
5. Saat perekaman, sistem memutasikan stok SO dari Gudang Induk ke Gudang Test Market dan mencadangkannya untuk SO. Jika SO dibatalkan melalui alur aplikasi setelah mutasi, sistem menjalankan pembalikan mutasi.

### Menerbitkan Faktur T dan memantau barang di kios

1. Lanjutkan SO melalui proses pengiriman/checker yang berlaku sampai jumlahnya siap difakturkan.
2. Admin SC membuka form faktur dari SO. Nomor faktur Test Market berawalan **T** dan tempo faktur ditetapkan 0 hari.
3. Terbitkan faktur hanya untuk barang dan kuantitas yang sesuai. Saat faktur T diterbitkan, barang dipindahkan ke posisi virtual **Test Market di Kios**. Penerbitan ini tidak mengakui penjualan dan HPP komersial; tidak memotong plafon sebagai piutang penjualan biasa.
4. Untuk melihat posisi barang, jumlah dititipkan, dibeli, dan sisa, buka **Test Market** (`test-market`). Tab **Barang Test Market di Kios** menampilkan barang yang masih dititipkan; tab **Barang yang Sudah Dibeli Kios** menampilkan realisasi pembelian. Gunakan filter kios/barang/status bila diperlukan.
5. Ketika kios membeli barang, catat realisasi pembelian sesuai prosedur operasional Test Market yang berlaku dan periksa jumlah sisa setelah sinkronisasi.

**Kontrol penting:** Cocokkan jumlah dititipkan = jumlah dibeli + sisa di kios, dengan memperhatikan mutasi/retur yang sudah tercatat. Jika angka atau posisi tidak sesuai, jangan menerbitkan transaksi koreksi manual; eskalasi ke admin aplikasi agar mutasi dan histori diperiksa.

## 4. Sales Order dan Faktur Z

Faktur Z merupakan dokumen induk untuk skema distribusi khusus, bukan sinonim faktur konsinyasi. Nomor Faktur Z berawalan **Z**. Penanda **Faktur Z** dipilih pada form SO dan proses faktur kemudian menghasilkan faktur induk Z.

### Membuat Faktur Z induk

1. Buat SO dengan Gudang Induk, pilih customer/kios pemilik transaksi, dan centang penanda **Faktur Z**.
2. Lengkapi item serta detail transaksi. Simpan, rekam, dan lanjutkan lewat loading/checker seperti SO reguler.
3. Admin SC menerbitkan faktur Z dari SO yang siap faktur. Periksa nomor, customer, daftar barang, jumlah, batch, harga, pajak, dan nilai faktur sebelum menerbitkan.
4. Faktur Z induk membukukan pengeluaran stok sekali. Jika faktur induk akan dibagi ke kios/kontak penerima berbeda, gunakan menu **Pecah Faktur Z** setelah induk tercatat.

### Memecah Faktur Z menjadi Faktur H

1. Buka **Pecah Faktur** (`sales_order/pecah_faktur`), lalu cari kios atau Faktur Z yang akan dibagi. Modul menampilkan Faktur Z yang belum/sudah dipecah dan daftar Faktur H.
2. Pilih aksi **Pecah** untuk satu faktur, atau pilih beberapa Faktur Z untuk proses batch yang tersedia. Pastikan faktur induk, kios sumber, jumlah yang sudah dialokasikan, dan sisa kuantitas terlihat benar.
3. Tentukan customer/kontak penerima pada setiap faktur H. Alokasikan barang per item dan batch. Satu Faktur Z induk diproses terpisah; jangan mencampur barang dari induk berbeda.
4. Periksa kuantitas setiap pecahan. Total kuantitas H yang dibuat tidak boleh melebihi kuantitas yang masih tersedia pada induk. Batch dapat memakai pembagian otomatis atau alokasi manual sesuai tampilan.
5. Periksa skema nilai Faktur H yang tampil sebelum menyimpan. Pilihan yang tersedia pada proses auto-split adalah **potongan 20%** (nilai 80% dari harga dasar), **potongan 40%** (nilai 60%), atau **tanpa potongan**. Jangan mengasumsikan semua Faktur H selalu memakai potongan 20%; ikuti skema transaksi yang disetujui dan tercantum pada layar. Faktur Z induk menampilkan nilai awal, sedangkan nilai H mengikuti skema saat pemecahan.
6. Klik simpan/terbitkan pecahan. Aplikasi membuat nomor berawalan **H** secara otomatis dan menyimpan faktur pecahan pada modul khusus.
7. Buka detail H, cetak dokumen untuk penerima, dan cocokkan induk Z, customer, barang, kuantitas, nilai, potongan, pajak, serta nomor H. Untuk batch, periksa setiap hasil H.

### Dampak dan rekonsiliasi Faktur Z/H

- Faktur Z induk adalah sumber stok. Faktur H adalah dokumen pecahan penerima; proses H **tidak mengeluarkan stok gudang untuk kedua kalinya**.
- Ketika Z telah dipecah, jurnal induk Z dinonaktifkan/VOID untuk mencegah penghitungan ganda dan jurnal Faktur H yang valid menjadi sumber nilai pengganti. Periksa status jurnal pada detail/list H dan laporan keuangan bila kewenangan Anda mengizinkan.
- Untuk Faktur H yang dilunasi, cocokkan status bayar, nominal, dan jurnal yang tampil pada detail H.
- Koreksi atau pembatalan H mengembalikan kuantitas ke saldo yang dapat dipecah pada induk melalui fitur **Unpost**. Jika seluruh pecahan dilepas/reset, sistem memulihkan status jurnal Z induk. Gunakan aksi koreksi resmi dengan alasan dan persetujuan internal; jangan menghapus atau mengubah data langsung di database.
- Menu **Reset Faktur Z** membatalkan seluruh pecahan terkait. Pastikan status pembayaran, dokumen yang sudah dicetak/dikirim, jurnal, dan persetujuan sudah ditinjau sebelum petugas berwenang menggunakannya.

### Checklist sebelum menutup proses

- [ ] Tipe SO dan gudang sesuai: konsinyasi, Test Market, Faktur Z, atau reguler.
- [ ] Nomor SO dan faktur serta customer sumber/penerima dapat ditelusuri.
- [ ] Kuantitas dan lot sesuai dokumen serta pemeriksaan fisik.
- [ ] Untuk Test Market, barang dititipkan, realisasi dibeli, dan sisa di kios sudah direkonsiliasi.
- [ ] Untuk Konsinyasi, settlement dan invoice supplier diteruskan ke Purchasing.
- [ ] Untuk Z/H, total alokasi per item tidak melampaui induk; skema potongan sesuai persetujuan.
- [ ] Status stok, jurnal, pembayaran, dan dokumen cetak sudah diperiksa sebelum transaksi lanjutan.

## 5. Catatan akses dan dokumen rujukan

Menu mengikuti hak akses. Route teknis yang tersedia: `sales_order/create`, `sales_order/pecah_faktur`, `test-market`, dan `purchasing/konsinyasi`. Tidak semua peran memiliki izin pada setiap menu/aksi.

Dokumen pendukung: [alur barang SO Test Market](alur-barang-so-test-market.md), [panduan pecah Faktur Z/H](penggunaan-modul-pecah-faktur-z-kode-h-20260922.md), [jurnal Faktur H](jurnal_penjualan_faktur_h.md), [unpost Faktur H batch](unpost_faktur_pecahan_h_batch.md), [tempo produk pada SO](tempo_produk_fokus_sales_order.md), dan [alur SO hingga faktur/logistik](penggunaan-alur-sales-order-hingga-faktur-dan-logistik-20260731.md).

> Nama label dan hak akses mengikuti versi aplikasi serta konfigurasi lokal. Jika label halaman berbeda, gunakan menu/modul yang sesuai dan jangan mengubah nilai gudang, status, atau skema harga berdasarkan tebakan.
