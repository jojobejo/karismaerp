# Sinkronisasi GitHub dengan Git LFS

File `db/kiucoid_karismaerp_local_bram_purchasing_lpb.sql` berukuran sekitar 170,82 MB sehingga ditolak oleh batas file GitHub sebesar 100 MB. File ini disimpan menggunakan Git LFS melalui aturan khusus dalam `.gitattributes`.

Commit lokal yang belum dipublikasikan diperbarui agar berisi pointer LFS. Cadangan commit awal tersedia pada branch lokal `backup/pre-lfs-20261222-72be0192`. Branch cadangan tidak perlu dikirim ke GitHub karena masih mengandung file besar dalam Git biasa.

## Penggunaan

1. Pasang Git LFS pada komputer pengembang.
2. Jalankan `git lfs install` sebelum clone atau pull repositori.
3. Pada checkout yang sudah ada, jalankan `git lfs pull` untuk mengambil isi file SQL.
4. Lakukan `git add`, commit, dan push seperti biasa; Git LFS mengelola unggahan file yang sesuai aturan secara otomatis.

Perubahan ini mengatur penyimpanan berkas dalam repositori. Tidak ada perubahan kode aplikasi atau eksekusi SQL ke database.
