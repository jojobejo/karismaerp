# Data supplier hasil impor — 23 Desember 2026

Tidak ada perubahan kode aplikasi atau modul baru. Data dimasukkan ke tabel yang sudah dipakai Master Supplier.

## Cara penggunaan

1. Masuk ke aplikasi dengan akun yang memiliki akses Master Supplier.
2. Buka menu Master Supplier atau rute `master_supplier`.
3. Cari supplier berdasarkan nama atau kode. Data impor menggunakan pengakuan konsinyasi `SAAT_LPB`.
4. Untuk kode ganda atau kosong, periksa nama dan alamat sebelum memilih supplier. Seluruh baris sumber tetap dipertahankan sesuai permintaan pengguna.

Verifikasi dilakukan langsung pada database; tampilan browser belum diuji.

Rincian SQL, cadangan, pemetaan ID, dan hasil validasi tersedia di [dokumentasi database](../database/import-tbpo-suplier-20261223.md).

## Pembaruan
Penggantian supplier berikutnya mengubah pembacaan relasi dan sinkronisasi. Lihat [panduan terbaru](penggantian-supplier-sumber-20261223.md).
