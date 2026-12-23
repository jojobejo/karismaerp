# Dokumen Izin dan Legalisasi Master Barang

Halaman Master Barang menyediakan unggahan satu dokumen izin atau legalisasi untuk setiap barang. Dokumen PDF, JPG, JPEG, dan PNG dengan ukuran maksimal 10 MB dapat diunggah atau diganti melalui tombol unggah pada kolom Aksi. Tombol lihat membuka dokumen yang tersimpan.

Metadata dokumen disimpan terpisah di tabel `tb_master_barang_legal_documents`, yang dibuat otomatis saat daftar Master Barang dimuat. Tabel ini menyimpan ID barang, nama file asli, nama file penyimpanan acak, pengunggah, dan waktu unggah. Berkas disimpan di `uploads/master_barang_legal/`; berkas lama dihapus setelah penggantian berhasil.

Endpoint internal:

- `POST admin/stockopname/master_barang/document/upload` dengan field `master_barang_id` dan `document`.
- `GET admin/stockopname/master_barang/document/view/{id}` untuk membuka dokumen.

Unggahan memakai autentikasi dan guard controller Master Barang, validasi ekstensi dan MIME CodeIgniter, serta batas ukuran 10 MB.
