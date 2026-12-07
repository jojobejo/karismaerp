# Reset Data Transaksi Database

## Pelaksanaan

- Tanggal: 7 Desember 2026.
- Database: `kiucoid_karismaerp_local` (MySQL 8.0.30).
- Hasil: berhasil; 123 tabel transaksi yang dipilih sudah diverifikasi kosong.
- Backup penuh sebelum reset: [kiucoid_karismaerp_local_before_transaksi_reset_20261207.sql](../../backups/kiucoid_karismaerp_local_before_transaksi_reset_20261207.sql) (40.928.893 byte).

## Cakupan yang dikosongkan

- Seluruh tabel `tbso_*` untuk sales order, faktur, approval, jurnal faktur, log, dan reservasi.
- Penjualan/logistik terkait: retur penjualan, DO dan detailnya, trip, loading LK/KK, log DO, data distribusi lama, dan tabel kerja sementara.
- Pembelian: PO dan detail, PO non-konsinyasi, permintaan/realisasi, lampiran serta catatan PO, log/retur pembelian, data kerja sementara, dan tabel `tb_pre_po*`.
- Seluruh tabel `tb_lpb*` dan `tblpb_faktur_pajak`.
- Keuangan: jurnal dan detail/log, pembayaran dan alokasinya, kas masuk/keluar, transaksi kasir, penyesuaian barang, log periode, data closing/reopen, pengecualian posting, serta nomor dokumen jurnal.
- Pengajuan OD dan data konsinyasi terkait transaksi.

## Data yang dipertahankan

- Master barang, customer, supplier, akun, user, rute, gudang, konfigurasi jurnal, dan periode fiskal.
- Setelah tabel `tberp_stock_batch` dan `tberp_stock_ledger` dikosongkan, file `C:\Users\prayoga\Documents\stok saldo awal.csv` diimpor sebagai saldo awal pada 7 Desember 2026. Sebanyak 2.445 baris data menjadi 2.438 kunci batch unik; tujuh baris duplikat dijumlahkan karena indeks batch unik. Kolom ID dan timestamp dari file tidak dipakai, `qty_reserved` diset 0, dan tanggal `DD/MM/YYYY` dikonversi ke `YYYY-MM-DD`.
- Batch dan ledger masing-masing berisi 2.438 baris saldo awal; total `qty_on_hand`/ledger 5.284.677,001 dan reservasi nol. Perbedaan batch-ledger terverifikasi nol. Backup kosong tepat sebelum impor tersedia di [tberp_stock_batch_ledger_before_csv_import_20261207.sql](../../backups/tberp_stock_batch_ledger_before_csv_import_20261207.sql).
- File sumber memiliki 14.826 baris kosong yang dilewati. Sebanyak 65 nilai `no_lot` dalam notasi ilmiah dipertahankan persis sebagai teks CSV karena nomor aslinya tidak dapat dipastikan dari file. Sebanyak 121 kode barang unik (178 baris) tidak ditemukan di master `tbpo_barang`; tetap diimpor sesuai instruksi, tetapi belum terhubung ke master barang.
- Berkas lampiran di folder uploads tidak dihapus.

## Pemeriksaan setelah reset

Sales order, faktur penjualan, purchase order, LPB, jurnal, pembayaran, header/detail DO, trip, dan loading LK/KK tetap kosong. Batch stok dan ledger sekarang masing-masing berisi 2.438 baris saldo awal. Master customer tetap 8.104 baris, master barang 7.966 baris, dan akun 497 baris.

## Pemulihan

Dump pada tautan backup berisi database lengkap sebelum reset. Pemulihan akan mengganti keadaan database saat ini dengan keadaan sebelum reset, termasuk master data dan tabel transaksi.
