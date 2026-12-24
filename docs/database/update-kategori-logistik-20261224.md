# Pembaruan kategori logistik dari Excel

## Ruang lingkup dan sumber

SQL: [update-kategori-logistik-20261224.sql](update-kategori-logistik-20261224.sql).

Sumber: `C:/Users/bram/Documents/update_kategori_logistik.xlsx`, `Sheet1!A1:B8188`, dengan header `kode_barang` dan `kategori_logistik`. Sheet2 dan Sheet3 kosong. SHA256: `D8CB7AF21E7B49D5DE3138AFD6F53BF86E27BF72CF5B92F52B92C4FA032EF490`.

SQL hanya mengubah `tbpo_barang.kategori_logistik` berdasarkan `kode_barang`. Barang di luar Excel tidak menjadi target; kategori yang sudah sesuai dilewati. Tidak ada perubahan skema permanen. Tabel sementara mewarisi tipe dan collation kolom target. Spasi di tengah kode dan tanda baca dipertahankan.

| Kategori | Jumlah kode |
|---|---:|
| BENIH | 1.059 |
| OBAT_DENGAN_LOT | 170 |
| OBAT_TANPA_LOT | 6.958 |
| Total | 8.187 |

Seluruh kode unik, tanpa nilai kosong, spasi awal/akhir, formula, atau kategori tidak valid. Seluruh pasangan kode/kategori SQL telah dibandingkan dengan hasil pembacaan Excel.

File acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak ditemukan. Struktur kolom mengacu pada `db/migrations/2026_12_03_tbpo_barang_informasi_logistik.sql`; kategori resmi dikonfirmasi pada `application/models/M_IcsDailyControl.php`. Database tujuan belum diperiksa secara langsung.

## Cara penggunaan

1. Cadangkan `tbpo_barang` pada database tujuan. Pastikan kolom `kode_barang` dan `kategori_logistik` tersedia serta tabel memakai engine transaksional seperti InnoDB.
2. Pilih database yang benar di phpMyAdmin lalu impor seluruh berkas SQL dalam satu koneksi. Jalankan saat tidak ada perubahan master barang lain agar pemeriksaan dan pembaruan konsisten.
3. Hasil `kode_tidak_ditemukan` dan `kode_duplikat_database` harus kosong. Jika salah satu kode tidak ditemukan atau cocok lebih dari sekali, seluruh UPDATE ditahan. Perbaiki data/acuan sebelum mengulangi.
4. Hasil akhir harus `SELESAI`, dengan `jumlah_kode_excel = kode_ditemukan = baris_database_cocok = 8187` dan `kategori_belum_sesuai = 0`. `baris_diubah` bisa kurang dari 8.187 jika sebagian kategori sudah sesuai; eksekusi ulang bisa menghasilkan nol perubahan.
5. SQL menjalankan COMMIT otomatis. Jika terjadi error SQL, hentikan proses dan lakukan ROLLBACK pada koneksi yang sama sebelum mengulangi. Setelah COMMIT, pemulihan kategori memakai cadangan sebelumnya berdasarkan identitas barang; hindari menimpa perubahan kolom lain.

SQL langsung melewati pencatatan riwayat master barang aplikasi. Simpan cadangan dan hasil impor sebagai bukti perubahan. SQL ini tidak menyinkronkan sesi ICS yang sudah tersimpan.

## Status verifikasi

Validasi sumber dan cakupan pemetaan SQL telah dilakukan. SQL belum dieksekusi pada MariaDB/MySQL; kecocokan kode dengan database tujuan serta jumlah baris yang benar-benar berubah belum diverifikasi. Tidak ada pembaruan database langsung dalam pekerjaan ini.

## Pemulihan berkas SQL

Pada pemeriksaan ulang 24 Desember 2026, isi berkas SQL ditemukan hanya berupa teks `ics/dailycontrol`. Penyebab penimpaan tidak diketahui. Berkas dipulihkan dengan membaca ulang Excel asli; hash sumber tetap sama. Hasil akhir berukuran 258.009 byte, memuat 8.187 pasangan kode/kategori unik dengan nol perbedaan terhadap Excel. Pemulihan berkas ini tidak menjalankan pembaruan database.
