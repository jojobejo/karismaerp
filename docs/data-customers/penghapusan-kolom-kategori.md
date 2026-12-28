# Penghapusan Kolom Kategori Customer

Kolom `kategori` pada `tb_customer` dihapus karena klasifikasi customer menggunakan kolom `nama_sales` (Klasifikasi Sales). Form detail customer, endpoint detail/simpan, dan template impor CSV tidak lagi membaca atau mengirim kolom `kategori`.

Sebelum perubahan, ditemukan 10 dari 8.221 baris dengan nilai `kategori` berbeda dari `nama_sales` karena klasifikasi sales kosong atau berbeda. Data `nama_sales` tidak diubah. Nilai lama kolom `kategori` tersedia pada backup tabel sebelum perubahan:

`backups/tb_customer_sebelum_hapus_kategori_20261228.sql`

Migrasi database:

`db/migrations/20261228_hapus_kategori_tb_customer.sql`
