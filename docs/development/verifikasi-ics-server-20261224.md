# Verifikasi aplikasi ICS Daily Control pada server

Tanggal pemeriksaan: 24 Desember 2026. URL: https://kiuaccdev.karismaerp.com/ics/dailycontrol.

## Gejala dan hasil

Browser awalnya menampilkan notifikasi gagal memuat sesi. Pemeriksaan endpoint `ics/dailycontrol/load` untuk tanggal 2026-12-24, gudang 0, SAME_DAY tanpa auto-sync berhasil mengembalikan sesi ID 1 dan stok kosong. Permintaan berikutnya dengan `auto_sync=1` berhasil membentuk 2.058 baris ringkasan. Halaman utama dimuat ulang dan pagination menampilkan 1–50 dari 2.058 data. Penyebab error awal belum dapat dipastikan karena respons kegagalan awal tidak terekam.

Tidak ada perubahan source code atau deployment oleh agen pada pemeriksaan ini. Perubahan source code yang sudah ada di working tree berasal dari pekerjaan sebelumnya dan dibiarkan.

## Cara penggunaan

1. Buka halaman dan pilih tanggal 24 Desember 2026 serta All Gudang untuk mencocokkan hasil pemeriksaan.
2. Gunakan Keseluruhan Stock dan Semua Kategori untuk melihat seluruh ringkasan.
3. Bila data ERP berubah, gunakan Tarik / Sync Transaksi ERP pada sesi OPEN, lalu tunggu proses selesai.
4. Jika notifikasi gagal muncul kembali, rekam status HTTP dan respons request `ics/dailycontrol/load` melalui Network browser serta log aplikasi server sebelum mengubah database.
5. Isi kuantitas fisik berdasarkan pemeriksaan gudang. Angka status KLOP pada barang BELUM DICEK bukan bukti pemeriksaan fisik telah selesai.

Perbaikan struktur yang disarankan dan SQL pemeriksaan dijelaskan terpisah dalam [dokumentasi database server](../database/diagnosis-ics-server-20261224.md).
