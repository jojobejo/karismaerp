# Pemilihan lot pada draft penerimaan PO

Fitur tersedia di `ics/detail_po`, pada modal **Draft Penerimaan Barang**. Implementasi berada pada proyek `karismaerp`.

## Cara penggunaan

1. Buka draft barang dari baris PO.
2. Klik dua kali kolom **No Lot**, atau fokuskan kolom lalu tekan Enter.
3. Modal menampilkan pasangan lot dan expired date untuk kode barang tersebut. Filter gudang mengikuti gudang tujuan yang sudah dipilih pada header penerimaan; jika belum dipilih, semua gudang ditampilkan. Filter ini hanya membatasi sumber pilihan lot dan tidak mengubah gudang tujuan penerimaan.
4. Cari nomor lot atau tanggal, kemudian tekan **Pilih Lot**. Nomor lot dan expired date langsung mengisi baris draft yang dibuka.
5. Untuk lot baru, tekan **Tambah Data Lot Baru**, isi nomor lot maksimal 50 karakter dan expired date, kemudian tekan **Gunakan Lot Baru**.
6. Simpan draft seperti biasa. Lot baru menjadi bagian draft; stok batch dan ledger baru ditulis mengikuti proses finalisasi penerimaan yang sudah ada.

## Sumber dan penggabungan data

Endpoint GET `ics/ajax_get_po_receipt_lots` menerima `kd_po`, `kd_barang`, serta `gudang_id` opsional. Endpoint memerlukan sesi login dan memvalidasi barang terhadap PO serta keberadaan gudang.

Model `M_Logistik::get_po_receipt_lot_options()` mengambil identitas lot dari `tberp_stock_ledger` dan `tberp_stock_batch`, lalu menghubungkannya ke `tb_gudang`. Query menggunakan parameter terikat. Data transaksi tidak dijumlahkan menjadi stok; daftar ini merupakan referensi lot untuk penerimaan barang, termasuk riwayat lot yang stoknya sudah habis.

Pilihan dikelompokkan berdasarkan nomor lot yang sudah di-trim dan expired date. Lot sama pada beberapa gudang atau beberapa transaksi tampil sekali dengan daftar gudang dan sumber unik. Lot sama dengan tanggal berbeda tetap tampil sebagai pilihan terpisah. Lot kosong diabaikan. Tanggal kosong atau `0000-00-00` tidak direka dan ditampilkan sebagai `-`; pemilihan tanggal kosong juga mengosongkan tanggal lama pada baris draft.

## Berkas dan validasi

- Route didaftarkan pada konfigurasi utama dan route modul `kiupo`.
- Tampilan memakai partial `receipt_lot_modal.php` dan `receipt_lot_js.php`, diikutkan dari `detail_po.php`.
- Nomor lot dan tanggal pada baris draft hanya diisi melalui pemilih untuk menjaga kesesuaian pasangan data. Form lot baru mengharuskan nomor lot dan tanggal valid. Backend penyimpanan draft memvalidasi panjang nomor lot dan tanggal yang diisi; nilai kosong pada draft lama tetap didukung.
- Respons AJAX lama diabaikan setelah filter berubah atau modal ditutup. Penutupan pemilih mempertahankan modal draft dan posisi gulir modalnya.
- Tidak memerlukan migrasi database atau perubahan saldo stok.

## Pengujian

`php tests/po_receipt_lot_options.php` menjalankan SQL model terhadap tabel sementara MariaDB, tanpa menulis tabel aplikasi. Gunakan konfigurasi socket PHP lokal bila diperlukan, misalnya `php -d mysqli.default_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock tests/po_receipt_lot_options.php`.

Uji meliputi duplikasi transaksi dan sumber, lot lintas gudang, tanggal berbeda pada lot sama, lot kosong, tanggal kosong, filter barang/gudang, parameter khusus, serta sumber tabel yang tidak tersedia.

Pengujian JavaScript `tests/po_receipt_lot_ui.js` memakai jsdom dan jQuery proyek untuk menguji pemilihan per baris, tanggal otomatis, lot baru, pencarian, escaping teks dan pengabaian respons AJAX lama. Jalankan dengan jsdom tersedia melalui `NODE_PATH`.

## Deploy production

Terpasang pada `kiuaccdev.karismaerp.com` tanggal 30 Desember 2026 pukul 08:32:31 UTC. Tujuh file lolos lint dan pemeriksaan hash setelah pemasangan; cadangan file existing tersedia. Verifikasi UI memastikan daftar lot dari ledger/gudang tampil, Pilih Lot mengisi expired date otomatis, dan form lot baru tampil. Tidak menyimpan draft atau transaksi saat verifikasi. Rincian rilis tersedia pada `deployment/receipt-lot-20261230/README.md`.
