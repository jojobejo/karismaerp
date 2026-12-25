# Pembaruan isi dan kemasan barang

## Artefak dan sumber

- SQL: `database/sql/update_tbpo_barang_isi_kemasan_20261225.sql`.
- Sumber: `C:/Users/bram/Documents/update_isi_kemaasan_barang.xlsx`, `Sheet1!B1:D8239`.
- Pemetaan: B = `kode_barang`, C = `isi`, D = `kemasan`. Sheet2 dan Sheet3 kosong.
- Jumlah: 8.238 baris data dengan kode unik, tanpa nilai kosong atau format angka tidak valid pada ketiga kolom tersebut. Sebanyak 270 nilai `kemasan` adalah nol dan dipertahankan sesuai sumber.

## Cakupan

SQL hanya memperbarui `tbpo_barang.isi` dan `tbpo_barang.kemasan` menggunakan kesamaan `kode_barang`. Tidak ada perubahan struktur, penambahan barang, atau perubahan kolom lain.

File acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak tersedia. Struktur diperiksa melalui `db/u676129830_apikarisma.sql`: `kode_barang VARCHAR(25)`, `isi DECIMAL(15,2)`, `kemasan DECIMAL(15,2)`, dan mesin InnoDB. Ini merupakan pemeriksaan dump, bukan konfirmasi struktur database aktif.

Pada dump tersebut, indeks `kode_barang` bukan UNIQUE. Apabila database tujuan memiliki lebih dari satu baris dengan kode sama, semua baris yang cocok diperbarui. Kode yang tidak ditemukan tidak menambahkan baris. Perbandingan kode mengikuti collation kolom database tujuan.

## Cara penggunaan

1. Pilih database tujuan di phpMyAdmin atau klien MariaDB/MySQL dan ekspor backup `tbpo_barang`.
2. Pastikan kolom serta mesin tabel sesuai acuan. Tinjau nilai nol dan kemungkinan duplikasi kode pada database tujuan.
3. Impor atau jalankan file SQL. File berisi `START TRANSACTION`, 8.238 perintah `UPDATE`, dan `COMMIT` di bagian akhir. Jalankan dengan klien yang berhenti saat terjadi kesalahan; jika ada kesalahan sebelum selesai, hentikan proses dan jalankan `ROLLBACK` pada koneksi yang sama.
4. Periksa hasil eksekusi dan cocokkan `kode_barang`, `isi`, `kemasan` dengan Excel. Jumlah baris berubah bisa lebih sedikit karena nilai sudah sama atau kode tidak ditemukan, maupun lebih banyak jika kode pada tabel berulang.
5. Setelah `COMMIT`, pemulihan nilai sebelumnya memerlukan backup; `ROLLBACK` tidak membatalkan transaksi yang sudah dikomit.

Contoh pemeriksaan hasil:

```sql
SELECT kode_barang, isi, kemasan
FROM tbpo_barang
WHERE kode_barang IN ('AABAC01', 'AABAC02', 'AABAC03', 'QPINA16');
```

## Validasi yang telah dilakukan

Seluruh 8.238 perintah dibaca ulang dan dicocokkan dengan sumber untuk setiap kode dan kedua nilainya; jumlah kode unik dan cakupan sesuai. Nilai numerik diperiksa agar sesuai presisi dan skala DECIMAL(15,2). Tidak ada formula pada sel data sumber.

SQL belum dieksekusi ke database. Keberadaan kode, duplikasi pada database aktif, jumlah baris terdampak, dan hasil transaksi belum diverifikasi.
