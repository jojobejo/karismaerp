# Import dan Update Stock Gudang

## Tujuan

Modul pada halaman `/stock` menerima file CSV untuk menambah atau memperbarui saldo barang berdasarkan gudang dan batch. Sistem menjaga `tberp_stock_ledger` sebagai sumber perhitungan stok dan menyelaraskan `tberp_stock_batch` sesudahnya.

## Cara menggunakan

1. Buka halaman Stock, lalu pilih **Import / Update Stock**.
2. Unduh template CSV dan isi kolom sesuai urutan template.
3. Pilih file, tekan **Validasi / Pratinjau**, lalu perbaiki semua baris yang dilaporkan bermasalah.
4. Setelah pratinjau lolos, tekan **Terapkan Data**.

Ukuran file maksimal 10 MB dan jumlah baris maksimal 5.000. File harus berformat CSV dengan pemisah koma atau titik koma.

## Kolom CSV

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `kd_barang` | Ya | Kode yang sudah terdaftar pada master barang. |
| `gudang_id` | Ya | ID gudang yang sudah terdaftar pada `tb_gudang`. |
| `no_lot` | Ya | Nomor lot batch. |
| `expired_date` | Ya | Tanggal `YYYY-MM-DD` atau `DD/MM/YYYY`. Gunakan `1000-01-01` untuk batch tanpa tanggal kedaluwarsa. |
| `qty_on_hand` | Ya | Saldo akhir fisik yang dituju; angka boleh memakai maksimal tiga desimal. |

Kombinasi `kd_barang`, `gudang_id`, `no_lot`, dan `expired_date` harus unik dalam satu file. Barang dan gudang yang belum terdaftar ditolak.

## Dampak ke database

Untuk setiap kombinasi batch, aplikasi menghitung selisih terhadap saldo ledger sekarang. Selisih positif ditulis sebagai `ADJIN`, selisih negatif sebagai `ADJOUT`, dengan `ref_type` `IMPORT_STOCK` dan satu nomor referensi impor. Baris ledger tidak ditimpa atau dihapus. Saldo `qty_on_hand` batch diperbarui ke saldo target.

Nilai `qty_reserved` dari CSV hanya informasi dan tidak menjadi sumber nilai reservasi. Saat pratinjau maupun penerapan, aplikasi menghitung reservasi dari qty tersisa pada SO yang statusnya belum `completed` atau `cancelled`. Impor menolak batch jika qty fisik target lebih kecil daripada reservasi SO aktif, agar impor stok tidak membatalkan pesanan yang masih berjalan. Jika nilai ledger reservasi berbeda dari SO aktif, impor menulis selisih sebagai `RESERVE` atau `RELEASE` untuk menyamakan batch dengan SO.

Mengimpor saldo target yang sama kembali tidak menambah penyesuaian ledger baru. Seluruh penerapan file dibungkus dalam transaksi database; kegagalan akan membatalkan seluruh baris.
