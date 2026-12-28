# Hasil Reset Transaksi untuk Persiapan 2027

## Informasi Pelaksanaan

- Tanggal: 27 Desember 2026.
- Database: `u676129830_kiuaccdev` (database aktif aplikasi lokal, salinan database online).
- Tabel transaksi, stok, dan jurnal yang dikosongkan: 147 tabel.
- Tabel target diverifikasi dengan `COUNT(*)`; seluruhnya berisi 0 baris.
- `FOREIGN_KEY_CHECKS` aktif kembali setelah reset.
- `tberp_stock_batch` dan `tberp_stock_ledger` masing-masing 0 baris.

## Cakupan

Reset mengosongkan transaksi penjualan dan retur, pembelian dan penerimaan barang, kas masuk/keluar, pembayaran, jurnal umum dan jurnal terposting, mutasi dan saldo stok, batch serta ledger stok, transaksi konsinyasi/bundling, dan transaksi stock opname.

Master barang, akun, pelanggan, pemasok, checker, pengguna, gudang, serta master dan konfigurasi lain tetap dipertahankan. Contoh pemeriksaan setelah reset: akun 497 baris, barang purchasing 8.238 baris, customer 8.221 baris, supplier 759 baris. Tabel periode fiskal juga dipertahankan dan berisi 1 baris.

## Catatan Tampilan Stok

Tabel sumber stok batch dan ledger sudah kosong. Tampilan `v_stockbarangnk` belum dapat dievaluasi karena definernya (`u676129830_kiuaccdev`@`127.0.0.1`) tidak ada pada server MySQL lokal; MySQL mengembalikan error 1449. Ini tidak mengubah hasil reset tabel sumber stok, tetapi tampilan tersebut perlu diperbaiki terpisah agar laporan stok non-komersial dapat dibuka.

## Backup dan Pemulihan

Backup penuh database sebelum reset, termasuk routines, triggers, dan events:

`backups/u676129830_kiuaccdev_sebelum_reset_transaksi_2027_20261227.sql`

- Ukuran: 463.377.132 byte.
- SHA-256: `C3618B42B821CDFA279EC1B62801285C2E4B2B8798DEEBA6E8F11FB17051CA12`.

Untuk memulihkan ke kondisi sebelum reset, jalankan dari PowerShell setelah memastikan target database benar:

```powershell
Get-Content "C:\laragon\www\karismaerp\backups\u676129830_kiuaccdev_sebelum_reset_transaksi_2027_20261227.sql" -Raw | & "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -u root u676129830_kiuaccdev
```

Skrip SQL reset yang dipakai:

`docs/database/reset_transaksi_persiapan_2027_u676129830_kiuaccdev.sql`
