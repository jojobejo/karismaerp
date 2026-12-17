# Penghapusan Kolom Klasifikasi Customer

Field Klasifikasi tidak lagi ditampilkan atau dikelola pada halaman Data Customers. Migrasi `db/migrations/20261217_tb_customer_hapus_klasifikasi.sql` menghapus kolom `klasifikasi` dari tabel `tb_customer`.

Pastikan backup tersedia sebelum menjalankan migrasi karena nilai yang tersimpan pada kolom tersebut akan hilang. Penggunaan istilah klasifikasi untuk modul lain, seperti klasifikasi akun keuangan, tidak terkait dengan kolom customer ini.
