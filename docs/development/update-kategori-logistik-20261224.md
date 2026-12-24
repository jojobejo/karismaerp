# Pembaruan data kategori logistik berdasarkan Excel

## Tujuan dan hasil

Menyesuaikan klasifikasi logistik master barang dengan Excel pengguna untuk mendukung penggunaan Master Barang dan ICS Daily Control. Disiapkan SQL bagi 8.187 kode barang, dengan dokumentasi database terpisah di [panduan database](../database/update-kategori-logistik-20261224.md).

Tidak ada perubahan source code aplikasi, modul baru, atau skema permanen. SQL hanya menetapkan `tbpo_barang.kategori_logistik` sesuai `kode_barang` dari Excel.

## Cara memeriksa di aplikasi

Setelah SQL berhasil dijalankan sesuai panduan database, buka Master Barang melalui `master_barang` atau `purchase/listBarang`, cari kode dari Excel, lalu lihat tab Informasi Logistik. Cocokkan Kategori Logistik dengan Excel. Periksa contoh BENIH, OBAT_DENGAN_LOT, dan OBAT_TANPA_LOT sesuai hak akses pengguna.

Kategori digunakan ICS Daily Control untuk pengelompokan lot. SQL ini hanya mengubah master barang; sesi ICS yang sudah tersimpan tidak ikut diperbarui. Rujukan: [Informasi Logistik dan ICS Daily Control](../master_barang_informasi_logistik_ics_daily_control.md).

## Verifikasi dan keterbatasan

Excel dan seluruh pemetaan SQL sudah diperiksa, termasuk kode duplikat, nilai kosong, dan validitas kategori. Eksekusi database serta pengujian antarmuka aplikasi belum dilakukan. Pembaruan SQL langsung melewati riwayat master barang aplikasi; cadangan dan hasil impor perlu disimpan sesuai panduan database.