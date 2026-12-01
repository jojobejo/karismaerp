# Filter Laporan Pembelian dan Hutang

## Ringkasan

Filter laporan pembelian mengikuti jenis laporan yang tersedia di halaman Laporan Pembelian. Pilihan pemasok, karyawan bagian pembelian, klasifikasi departemen, periode, dan status dikirim ke endpoint data sehingga memengaruhi hasil laporan. Filter eFaktur mencakup pemasok, periode, status ekspor SPT, dan keberadaan nomor seri faktur.

Pada laporan pengiriman pembelian, filter pemasok, karyawan, klasifikasi departemen, periode, dan status tersedia. Laporan Pembayaran Hutang (padanan laporan Uang Pemasok) menyediakan pemasok dan periode. Tab Hutang Usaha menyediakan pemasok, basis tanggal transaksi/jatuh tempo, saldo nol, cakupan transaksi pembelian/pembayaran, dan periode pada laporan rincian, kartu, dan rangkuman. Laporan mutasi memakai periode dan kontrol klasifikasi alamat.

## Sumber Filter

- Pemasok: `tbpo_suplier`.
- Karyawan bagian pembelian: `tbpo_detail_po.kd_user`, dipasangkan ke `tb_karyawan.username`.
- Klasifikasi bagian pembelian: `tb_karyawan.departemen`.
- Status transaksi: kolom status pada tabel transaksi terkait.
- Status ekspor eFaktur: `tblpb_faktur_pajak.lapor_spt_masa`.
- Status nomor seri eFaktur: nomor seri pada `tblpb_faktur_pajak.no_seri_fp` atau `tb_lpb.kode_faktur_pajak`.
- Pembayaran pemasok: `tbkeu_pembayaran` dengan `payment_type = SUPPLIER_PAYMENT`.

Skema pemasok saat ini tidak memiliki kolom klasifikasi pemasok, sehingga pilihan Klasifikasi pada laporan Hutang Usaha dan Klasifikasi Pemasok pada eFaktur ditampilkan sebagai Semua dan dinonaktifkan. Filter “Terpakai” belum mempunyai kolom sumber yang dapat dipastikan pada model laporan pengiriman.

## Laporan yang Belum Tersedia

Jenis “Jurnal - Denda Keterlambatan” dan “Laporan Permintaan” pada gambar acuan belum memiliki jenis laporan atau query tersendiri pada modul ini. Keduanya perlu dipetakan ke sumber transaksi yang benar sebelum filter dan hasil laporannya dapat dibuat.
