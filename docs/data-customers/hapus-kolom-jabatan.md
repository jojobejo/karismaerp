# Penghapusan Kolom Jabatan Customer

Field Jabatan tidak lagi ditampilkan atau dikelola pada halaman Data Customers. Migrasi `db/migrations/20261217_tb_customer_hapus_jabatan.sql` menghapus kolom `jabatan` dari tabel `tb_customer`.

Pastikan backup tersedia sebelum menjalankan migrasi karena nilai yang tersimpan pada kolom tersebut akan hilang. Sebelum migrasi di server, periksa bahwa kolom `jabatan` memang ada pada `tb_customer`.
