# Penggunaan supplier dari SQL pengguna

Master Supplier kini berisi tepat 313 data sumber. Data lama digantikan dan relasi PO serta barang dialihkan ke kode sumber.

## Penggunaan

1. Buka Master Supplier (`master_supplier`). Cari supplier menggunakan kode dari SQL sumber.
2. Gunakan PO dan menu transaksi seperti biasa. Mode pengakuan seluruh supplier adalah `SAAT_LPB`.
3. SUBUR01 pada transaksi yang sudah ada menunjuk Subur Makmur, CV; CHAMP01 menunjuk Champion, PT, sesuai pilihan pengguna.
4. Dua supplier tanpa kode tetap tersimpan untuk kelengkapan sumber, tetapi belum dapat dipakai pada transaksi berbasis kode.
5. Untuk kode ganda, laporan dan pembacaan berdasarkan kode mengikuti satu supplier utama pada pemetaan database. Perubahan supplier utama harus ditinjau bersama transaksi terkait; pemilihan baris lain yang memiliki kode sama tidak otomatis membuat kode tersebut unik.

## Perubahan aplikasi

JOIN transaksi berdasarkan kode menggunakan view `vw_tbpo_supplier_by_code` untuk mencegah penggandaan hasil dan nilai agregat. JOIN berdasarkan ID tetap menggunakan master asli. Daftar master tetap menampilkan seluruh 313 baris.

Sinkronisasi PO menggunakan pemetaan ID lokal dari metadata yang sudah dimigrasikan. Sinkronisasi tidak membuat kembali kode KIU atau menimpa atribut master dari SQL. Supplier baru yang belum memiliki pemetaan tunggal ditolak sampai dipetakan; supplier tanpa kode ditolak pada transaksi berbasis kode. Perubahan identitas supplier sumber diperiksa agar tidak diam-diam menggunakan supplier lama.

Tidak ada modul baru. Perubahan mencakup pembacaan transaksi, laporan, accounting, konsinyasi, pembelian, logistik, dan sinkronisasi PO. Kode aplikasi memerlukan view dan tabel resolusi dari migrasi database.

## Pengujian

Lint seluruh file yang berubah lulus. Uji integrasi sinkronisasi untuk tiga PO dengan rollback lulus; master tetap 313 dan dua pemetaan pilihan pengguna tidak berubah. Browser dan transaksi LPB/keuangan terisi belum diuji.

Rincian migrasi, bukti validasi, dan cadangan tersedia di [dokumentasi database](../database/penggantian-supplier-sumber-20261223.md).
