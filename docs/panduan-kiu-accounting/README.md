# Panduan Penggunaan Kiu Accounting

Panduan operasional KARISMA ERP, edisi 19 Desember 2026. Mencakup penerimaan barang, Sales Order reguler dan khusus, loading, faktur, DO, pembayaran, retur, serta koreksi pembayaran.

## Memilih format

- **`panduan-interaktif.html`**: buka dengan Edge, Chrome, atau browser modern. Materi dapat dibaca tanpa internet dan tanpa instalasi tambahan.
- **`Panduan Penggunaan Kiu Accounting.docx`**: buka dengan Microsoft Word untuk membaca, mencetak, atau menyunting. Klik daftar isi atau gunakan panel Navigasi. Tautan Word umumnya menggunakan Ctrl+klik.
- **`isi-panduan.json`**: data materi untuk pemeliharaan dokumentasi; pengguna operasional cukup membuka HTML atau Word. HTML sudah memuat seluruh data sehingga tidak membutuhkan pemuatan berkas JSON saat dibuka.

## Menggunakan panduan interaktif

1. Pilih peran Anda atau biarkan **Semua peran**.
2. Ketik kata pada pencarian, misalnya **giro**, **LPB**, atau **retur**. Pencarian menyaring seluruh isi bab. Filter peran dan kata pencarian berlaku bersamaan; subbab lain dalam bab yang cocok tetap tersedia sebagai konteks.
3. Klik judul bab untuk membuka/menutup langkah. Gunakan **Buka semua** atau **Tutup semua** bila diperlukan.
4. Baca **Sebelum mulai**, jalankan langkah, kemudian cocokkan **Periksa hasil akhir**.
5. Gunakan navigasi bab untuk langsung berpindah. Memilih bab dari navigasi akan menghapus filter agar tujuan terlihat.
6. Buka **Checklist penutup harian**, lalu centang pemeriksaan yang sudah dilakukan. Indikator menunjukkan jumlah pemeriksaan selesai. **Kosongkan checklist** menghapus semua centang.
7. Pilih **Cetak panduan** untuk mencetak seluruh bab atau menyimpan sebagai PDF melalui browser. Seluruh bab dibuka selama pencetakan; filter dan kondisi buka/tutup dipulihkan setelah dialog cetak selesai.

Checklist hanya tersimpan dalam memori tab. Memuat ulang atau menutup halaman mengosongkan centang. Checklist bukan bukti audit dan tidak mengubah status transaksi ERP.

Pada ponsel, daftar bab di bagian atas dapat digeser ke samping. Tautan sumber relatif memerlukan susunan folder `docs` tetap sama; isi panduan sendiri tetap dapat dibaca jika HTML disalin sendirian. Jika membagikan Word bersama HTML, simpan keduanya dalam folder yang sama agar tautan ke Word tetap berfungsi.

## Acuan dan batas pemeriksaan

Sumber utama: [dokumen asli](../Guide%20book%20Kiu%20Accounting.docx). Bab Faktur T, pecahan H, dan kontrol transaksi khusus dilengkapi dari [panduan Sales Order khusus](../sales/panduan-operasional-sales-order-khusus.md).

Nama menu, label, status, dan izin mengikuti versi ERP serta hak akses pengguna. `karismaerp.test` pada langkah sumber adalah alamat lingkungan contoh/lokal. Gunakan alamat ERP perusahaan.

Revisi ini memperbaiki penyajian dokumentasi. Tidak ada perubahan aplikasi atau database, dan alur transaksi belum diuji ulang pada aplikasi. Pengujian mencakup fungsi HTML serta pemeriksaan visual 13 halaman hasil ekspor Word.

Catatan pemeliharaan: [dokumentasi pengembangan](../development/guide-book-kiu-accounting/README.md).
