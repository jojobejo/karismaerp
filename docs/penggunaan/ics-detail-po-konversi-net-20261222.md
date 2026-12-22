# Penggunaan konversi Qty Kecil pada draft penerimaan

1. Buka **ICS → Detail PO**, lalu pilih PO yang akan diterima.
2. Klik tombol **plus hijau** pada barang untuk membuka **Draft Penerimaan Barang**.
3. Tunggu empat informasi net muncul. Nilainya diambil dari master berdasarkan **kode barang**.
4. Periksa faktor yang ditampilkan, lalu isi **Qty Diterima** dalam satuan PO. **Qty Kecil** otomatis menampilkan jumlah dalam **satuan dasar master barang**. Kolom **Satuan** mengikuti satuan dasar yang sama.
5. Isi lot dan expired date sesuai barang. Tambahkan baris bila penerimaan terbagi dalam beberapa lot.
6. Klik **Simpan Draft**. Sistem menghitung ulang Qty Kecil pada server dan menolak jumlah yang melebihi sisa PO.

Contoh: Convey dengan net 20 ml per pack (0,02 Ltr), diterima 170 Ltr dan satuan dasar master Pack → **8500 Pack**. Untuk Atonik dengan net 500 ml per botol dan 7,5 Ltr per box, diterima 2 Box dan satuan dasar master Btl → **30 Btl**. Jika satuan dasar master adalah Kg dengan net 7,5 Kg per box, penerimaan 2 Box menghasilkan **15 Kg**. Jika PO dan master sama-sama Kg, penerimaan 170 Kg menghasilkan Qty Kecil **170 Kg**.

Qty Diterima tetap menggunakan satuan PO. Qty Kecil, Qty Sisa Kecil, dan kolom Satuan menggunakan satuan dasar dari Master Barang, bukan label PCS tetap. Satuan tidak dapat diubah melalui modal; bila satuan dasar master kosong, simpan draft diblokir sampai master dilengkapi. Empat field net ditampilkan hanya-baca; koreksi melalui **Master Barang → Informasi Purchasing** oleh Purchasing/Admin. Perubahan net dibaca kembali saat modal dibuka.

Qty Kecil dibulatkan dua desimal per baris. Jika net belum lengkap, modal memberitahukan bahwa konversi PO sebelumnya sedang digunakan. Bila data gagal dimuat, tutup lalu buka kembali modal sebelum mengisi penerimaan.

Jika net belum cukup untuk menghitung tujuan Kg/Ltr/gr/ml atau Box/Zak, tombol simpan dinonaktifkan sampai informasi net dilengkapi. Faktor lama masih dapat digunakan untuk tujuan satuan kemasan bila tersedia.

Setelah perubahan net, periksa kembali draft lama untuk memastikan Qty Diterima sesuai fisik barang. Sistem tidak mengubah angka draft dan LPB lama secara massal. Draft lama yang dahulu dibuat dengan satuan berbeda perlu diperiksa dan disimpan ulang sesuai fisik barang sebelum finalisasi.
