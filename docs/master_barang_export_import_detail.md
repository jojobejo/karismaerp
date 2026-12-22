# Ekspor dan Template Detail Master Barang

Pada halaman Master Barang tersedia **Export Detail** untuk mengunduh seluruh kolom tabel `tbpo_barang` dalam file Excel. Ekspor mengikuti kolom pencarian dan kelompok barang yang sedang dipilih.

Di jendela **Import CSV**, tombol **Template Import Detail** mengunduh template dengan seluruh kolom master yang dapat diperbarui. Kolom `id_barang` tidak dimasukkan karena sistem mencocokkan baris berdasarkan `kode_barang`. Nilai yang kosong diabaikan secara bawaan, dan pembaruan tetap mengikuti hak akses akun.

Kolom data turunan seperti `nama_suplier` tidak dimasukkan ke template karena nama supplier ditampilkan dari relasi; gunakan `kd_suplier` untuk mengubah supplier barang.

Fitur unggah dokumen izin/legalisasi per barang dijelaskan di [Dokumen Izin dan Legalisasi Master Barang](master_barang_dokumen_legalisasi.md).
