# Akses baca saja Buffer Stock untuk Sales/SC

Tanggal: 30 November 2026

## Perilaku dan penggunaan

Akun sales/SC dapat membuka `stock/buffer` melalui menu **Buffer Stock — Lihat** di sidebar atau URL langsung. Label **Hanya lihat** menandai mode ini.

- Data hasil olah, ringkasan KPI, dan indikator note tetap ditampilkan.
- Filter gudang, status alert, note barang, note PO, pencarian, reset filter, refresh, pintasan KPI, dan pagination tetap tersedia.
- Tombol edit minimum, edit note, modal penyimpanan, kolom Aksi, ekspor CSV, serta tautan halaman menuju Dashboard, Stock Control, Master Barang, dan Detail Kartu Stok disembunyikan dari area modul.
- Navigasi global navbar/sidebar tetap mengikuti konfigurasi aplikasi.
- Permintaan langsung ke `stock/buffer/update-minimum`, `stock/buffer/update-note`, dan `stock/buffer/export` oleh sales/SC ditolak dengan HTTP 403 sebelum model perubahan/ekspor dipanggil. Aturan ini juga berlaku saat metode controller dipanggil melalui URL langsung.
- Kunci menu per pengguna yang sudah dikonfigurasi administrator tetap mengikuti `Dashboard_access_guard`.

## Penentuan peran dan fungsi

Helper `stock_buffer_is_read_only()` pada `application/helpers/stock_buffer_auth_helper.php` dipakai bersama oleh controller dan sidebar. Nilai sesi dinormalisasi dengan trim dan huruf kapital.

Akses baca saja berlaku bagi jobdesk yang mengandung `SALES`, serta alias `SC`, `KIUSCC`, `ADMINSC`, `ADMSC`, `MANAGERSC`, `MNGSC`, `MANAGER SC`, `KADEPSC`, `KADEPKS`, `LOBY`, `ADMINLOBY`, dan `MANAGERSE`. Departemen `SALES`, `SC`, `SALES COUNTER`, atau `SALES EXECUTIVE` juga mendapat pembatasan ini, menggunakan sesi `departemen` dengan fallback `departement`. Pembatasan sales/SC didahulukan terhadap atribut izin edit tambahan.

Controller `C_Stock::buffer()` mengirim status baca saja ke view. `buffer_update_min()` dan `buffer_export()` menolak sales/SC; `_canEditPurchasingNote()` memastikan `buffer_update_note()` juga menolak akun tersebut. Izin peran lain mengikuti perilaku sebelumnya; pengubahan note tetap hanya untuk Purchasing/Admin yang berhak.

View `stock_buffer.php` tidak merender kontrol perubahan dan tautan keluar modul pada mode baca saja. Jumlah kolom tabel dan status loading/kosong/error disesuaikan menjadi 16 untuk sales/SC, 17 untuk peran lain setelah penambahan kolom Isi / Box.

## Database

Tidak ada perubahan skema atau migrasi database. Berkas acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` yang disebut dalam pedoman tidak tersedia pada checkout ini; perubahan akses menggunakan pola sesi/peran aplikasi yang tersedia.

## Verifikasi

Jalankan `php scripts/test_stock_buffer_read_only.php`. Pengujian terisolasi tanpa koneksi database mencakup matriks jobdesk/departemen, respons 403 pada ketiga endpoint, izin note Purchasing/Admin, dan hasil render halaman untuk sales/SC, pengguna tanpa izin note, serta pengguna dengan izin note.

Untuk memeriksa JavaScript hasil render, isi variabel lingkungan `BUFFER_TEST_JS_DIR` dengan direktori sementara yang sudah dibuat, jalankan skrip tersebut, lalu jalankan `node --check` pada setiap berkas `.js` yang dihasilkan.

Pengujian ini tidak menggantikan pemeriksaan melalui browser menggunakan sesi akun sales/SC aktual dan data lokal.

Hasil verifikasi pada perubahan ini: lint PHP dan `git diff --check` lulus; uji matriks peran/endpoint/render lulus. JavaScript hasil render pada ketiga kombinasi izin lulus `node --check` serta simulasi DOM/fetch untuk pemuatan tabel, perubahan filter, pintasan KPI, pagination, reset, dan refresh. Pengujian browser dengan akun aktual belum dilakukan.

## Penyesuaian tampilan isi barang

Isi per box ditampilkan pada kolom tersendiri **Isi / Box (Pcs)** setelah Nama Barang / Supplier, menggunakan nilai `isi_per_box` yang sudah disediakan API. Baris metadata barang hanya menampilkan nama supplier; dimensi dihapus dari view tabel. Perhitungan stok, data API, dan ekspor tetap mengikuti perilaku sebelumnya. Pengujian browser oleh pengguna telah mengonfirmasi bahwa akses sales/SC dan filter memenuhi tujuan sebelum penyesuaian tampilan ini.
