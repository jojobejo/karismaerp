# Filter Laporan Penjualan

Buka **Laporan → Penjualan → tab Penjualan**, lalu pilih laporan. Gunakan **Filter Data** untuk mengubah kriteria dan **OK** untuk memuat hasil. **Batal** membuang perubahan yang belum diterapkan. Periode awal mengikuti bulan berjalan.

| Laporan | Filter yang tersedia |
| --- | --- |
| Penjualan dan retur | Nama dan klasifikasi pelanggan, karyawan dan klasifikasi salesman, periode, status transaksi |
| eFaktur Penjualan | Nama dan klasifikasi pelanggan, periode, status ekspor, keberadaan nomor seri |
| Jurnal Penjualan dan Jurnal Potongan Penjualan | Periode pada tab Standar, keterangan dan nomor jurnal pada tab Pencarian |
| Uang Muka | Nama pelanggan atau supplier, periode, status transaksi kas |

## Piutang Usaha

Filter menyesuaikan jenis laporan:

| Laporan | Filter yang tersedia |
| --- | --- |
| Kartu Piutang | Pelanggan, klasifikasi pelanggan, tanggal transaksi atau jatuh tempo, tampilkan saldo nol, serta tanggal berlaku untuk penjualan/pembelian, pembayaran, atau keduanya |
| Mutasi Piutang | Klasifikasi pelanggan dan periode |
| Pembayaran Pelanggan | Pelanggan dan periode pada tab Standar; pencarian pelanggan/nomor faktur pada tab Pencarian |
| Piutang Usaha dan Surat Tagihan | Pelanggan, klasifikasi pelanggan, tanggal transaksi atau jatuh tempo, dan pilihan tampilkan saldo nol |

Filter pelanggan dan klasifikasi memakai master pelanggan. Tanggal Kartu Piutang dapat dibatasi terpisah untuk transaksi dan pembayaran atau diterapkan ke keduanya.

Klasifikasi pelanggan memakai karakteristik kios dari master pelanggan. Klasifikasi salesman memakai pengelompokan berdasarkan nama sales pada master pelanggan dan memakai nama salesman dari transaksi bila kelompoknya kosong.

Laporan Uang Muka mengambil nilai baris akun uang muka pada kas masuk dan kas keluar. Akun dikenali dari pemetaan aktif `UANG_MUKA_CUSTOMER` dan `UANG_MUKA_SUPPLIER`, serta kode akun standar `22110` dan `15110`.

Sumber faktur penjualan saat ini belum menyediakan status ekspor atau nomor seri eFaktur. Pilihan **Ekspor tercatat** dan **Ada nomor seri** menghasilkan daftar kosong selama informasi tersebut belum tersedia dari sumber laporan.
