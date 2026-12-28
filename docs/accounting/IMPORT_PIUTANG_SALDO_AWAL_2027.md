# Impor Saldo Awal Piutang 2027

## Tujuan

Modul `keuangan/piutang-saldo-awal` menyimpan faktur Zahir yang masih memiliki saldo pada tanggal cutoff sebagai subledger piutang KARISMA. Data ini terpisah dari faktur penjualan reguler, sehingga impor tidak membuat ulang penjualan, mengurangi stok, menghitung HPP, atau memposting jurnal penjualan historis.

## Kolom file CSV

Unduh template dari tombol **Unduh Template CSV** di halaman Saldo Awal Piutang. File menggunakan satu baris per faktur dan mendukung pemisah koma maupun titik koma.

| Kolom | Isi |
| --- | --- |
| `no_faktur` | Nomor faktur sumber, harus unik dalam file dan database KARISMA. |
| `kd_customer` | Kode customer yang sudah ada di master customer KARISMA. Pemetaan kode Zahir ke kode KARISMA dilakukan sebelum mengunggah file. |
| `tanggal_faktur` | Tanggal faktur dengan format `YYYY-MM-DD`. |
| `tanggal_jatuh_tempo` | Tanggal jatuh tempo dengan format `YYYY-MM-DD`. |
| `nilai_faktur` | Nilai asli faktur. |
| `pembayaran_cutoff` | Pembayaran yang sudah terjadi sampai cutoff. |
| `kredit_cutoff` | Retur, potongan, atau kredit lain yang sudah mengurangi piutang sampai cutoff. |
| `saldo_awal` | Saldo terbuka yang dipindahkan; harus sama dengan nilai faktur dikurangi pembayaran dan kredit cutoff. |
| `keterangan` | Catatan opsional untuk referensi migrasi. |

Secara default halaman memakai cutoff `2026-12-31`. Faktur yang lunas sebelum cutoff tidak perlu disertakan. Untuk faktur yang masih terbuka, `saldo_awal` harus lebih besar dari nol.

## Alur penggunaan

1. Pastikan master customer KARISMA sudah memuat seluruh customer yang akan dipindahkan.
2. Unduh template, isi satu baris per faktur terbuka, dan hapus baris contoh.
3. Unggah CSV dan periksa hasil validasi. Baris dengan kode customer tidak dikenal, nomor faktur ganda, tanggal tidak valid, atau perhitungan saldo yang tidak cocok harus diperbaiki sebelum impor.
4. Cocokkan total `saldo_awal` file dengan saldo Piutang Usaha pada neraca saldo pembukaan 2027. Jurnal saldo awal GL tetap dicatat melalui proses jurnal saldo awal yang digunakan perusahaan; impor ini hanya menyiapkan rincian customer/faktur.
5. Setelah saldo berhasil diimpor, buka **Catat Pelunasan** pada faktur terkait. Tanggal, jumlah diterima, diskon, serta nama akun metode penerimaan dicatat. Aplikasi membuat jurnal debit kas/bank dan kredit Piutang Usaha pada periode fiskal yang berstatus `OPEN`.

## Tabel yang digunakan

- `tbkeu_piutang_saldo_awal`: satu baris untuk setiap faktur sumber dan saldo pembuka.
- `tbkeu_piutang_saldo_awal_pembayaran`: riwayat pelunasan, potongan, status, dan ID jurnal penerimaan.
- `tbkeu_jurnal` dan `tbkeu_jurnal_detail`: jurnal penerimaan untuk pelunasan setelah cutoff.

Tabel subledger dibuat otomatis saat halaman modul pertama kali dibuka. Nomor faktur yang sudah ada ditolak untuk mencegah impor ganda. Pembayaran yang melampaui sisa saldo, periode fiskal tertutup, atau akun metode penerimaan/piutang yang tidak tersedia akan dibatalkan.

## Batas integrasi

Saldo pembuka dan sisa piutang tampil pada halaman khusus **Saldo Awal Piutang**, yang juga dapat dibuka dari halaman Pembayaran Faktur. Dokumen ini tidak tampil sebagai faktur penjualan reguler atau dalam laporan penjualan. Laporan AR reguler yang hanya membaca `tbso_faktur_penjualan` belum otomatis menggabungkan subledger ini; untuk laporan konsolidasi seluruh piutang, modul laporan perlu ditambah dengan union atas kedua sumber. Karena belum ada ekspor Zahir, file ini menggunakan format netral KARISMA dan pemetaan master customer harus dilakukan sebelum impor.
