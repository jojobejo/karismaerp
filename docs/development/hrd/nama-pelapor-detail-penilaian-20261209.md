# Nama lengkap pelapor pada detail penilaian

Tanggal: 9 Desember 2026.

## Perubahan aplikasi

Rute `dashboard_penilaian` menggunakan view `content/hrd/penilaian_lingkungan/admin_dashboard.php`. Modal **Detail Penilaian: Ruang Keuangan** mengambil data melalui `get_environment_assessment_list()` dan `M_Hrd::get_assessment_list()`.

Query sebelumnya tidak mengambil nama lengkap dari `tb_users` dan memiliki fallback username. Resolusi nama kini menggunakan `tb_users.nama_lngkp` untuk akun utama, `tb_karyawan.nm_karyawan` untuk akun karyawan lama, atau `tb_user.nama_lengkap` untuk akun lama lainnya. Nama dipangkas dari spasi di awal/akhir. Jika nama tidak tersedia, tampilkan `-`, tanpa username atau ID akun. Bila ID terdapat di beberapa tabel, prioritas tabel adalah `tb_users`, lalu `tb_karyawan`, lalu `tb_user`, mengikuti akun utama autentikasi saat ini. Sumber tabel akun tidak tersimpan pada penilaian lama sehingga benturan ID historis tetap perlu ditelusuri bila ditemukan.

Logika yang sama dipakai untuk daftar penilaian dan detail satu penilaian agar nama konsisten. Berlaku untuk seluruh lokasi, termasuk Ruang Keuangan. ID pelapor dan filter tetap menggunakan identitas tersimpan.

## Database

Tidak ada perubahan skema, migrasi, atau pembaruan data database. Perubahan hanya pada query baca aplikasi, dengan kolom yang tersedia dalam database acuan master.

## Cara penggunaan

1. Buka `dashboard_penilaian` menggunakan akun yang memiliki akses.
2. Pada peringkat lokasi, klik **Detail** untuk **Ruang Keuangan**.
3. Kolom **Pelapor** menampilkan nama lengkap. Data tanpa nama lengkap menampilkan `-`.
4. Tombol detail/edit penilaian menggunakan nama lengkap yang sama.

## Validasi

- Pemeriksaan sintaks PHP pada model.
- Pemeriksaan diff untuk memastikan query penilaian memakai nama lengkap tanpa fallback username.
- Verifikasi melalui browser dengan sesi login dan data aktual belum dilakukan.
