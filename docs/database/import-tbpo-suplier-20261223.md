# Impor supplier — 23 Desember 2026

Database tujuan: `kiucoid_karismaerp_local`, tabel `tbpo_suplier` (sesuai nama aktual aplikasi).
Sumber: `C:/Users/bram/Downloads/tbpo_suplier.sql` (database asal pada dump: `kiupodev`). Hanya struktur tabel sementara dan INSERT data yang diambil; dump tidak dijalankan langsung pada tabel proyek.

## Pelaksanaan dan hasil

- Sebelum impor: 135 baris. Ditambahkan: 313 baris. Total akhir: 448 baris.
- Seluruh 313 baris sumber diverifikasi cocok untuk delapan kolom sumber serta `pengakuan_konsinyasi = 'SAAT_LPB'`.
- Seluruh 448 baris tujuan memiliki pengakuan `SAAT_LPB`; 135 baris lama sudah bernilai demikian sebelum impor.
- Tidak ada perubahan skema atau pembaruan data lama. Primary key `id` dihasilkan database. `id_suplier` baru = 135 + ID sumber, sehingga tidak bertabrakan dengan ID lama; seluruh 448 ID supplier unik.
- Sesuai persetujuan pengguna, seluruh kode ganda (`CHAMP01`, `KINGA01`, `SUBUR01`) dan dua supplier berkode kosong diimpor tanpa penggabungan. Relasi berdasarkan kode dapat menghasilkan lebih dari satu kecocokan.
- Cadangan sebelum impor: `db/backups/tbpo_suplier_sebelum_import_20261223_153736.sql`.
- SQL: `db/migrations/2026_12_23_import_tbpo_suplier_saat_lpb.sql`.
- Eksekusi kedua terverifikasi menambahkan 0 baris; total tetap 448. Pencegahan pengulangan mencocokkan seluruh atribut sumber dan mode pengakuan, bukan kode saja.

## Penggunaan SQL

Pilih database tujuan sebelum menjalankan SQL melalui phpMyAdmin atau klien MariaDB. SQL menggunakan tabel sementara dalam satu koneksi dan transaksi INSERT. Pada eksekusi ini, runner PHP mysqli menghentikan pemrosesan dan melakukan rollback jika terjadi kesalahan SQL.

Cadangan berisi struktur dan data sebelum impor. Pemulihan penuh mengganti isi tabel dan menghapus perubahan setelah waktu cadangan; lakukan hanya setelah menilai relasi transaksi serta mencadangkan keadaan terbaru.

File acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak tersedia di checkout ini. Struktur tujuan diverifikasi langsung dari database aktif melalui SHOW CREATE TABLE.

## Pembaruan setelah impor awal
Keadaan 448 supplier di atas adalah riwayat tahap awal. Penggantian berikutnya menyisakan tepat 313 supplier sumber. Lihat [dokumentasi penggantian](penggantian-supplier-sumber-20261223.md).
