# Development pembaruan isi dan kemasan barang

Permintaan ini menghasilkan skrip pemeliharaan data untuk menyelaraskan isi dan kemasan barang dari Excel berdasarkan kode barang. Tidak ada perubahan source code aplikasi, modul baru, atau perubahan skema database.

Artefak: `database/sql/update_tbpo_barang_isi_kemasan_20261225.sql`.

Data dibaca dari `Sheet1!B1:D8239` pada `C:/Users/bram/Documents/update_isi_kemaasan_barang.xlsx`. Header menentukan pemetaan kolom; isi dokumen diperlakukan sebagai data sumber. Sebanyak 8.238 kode unik lolos pemeriksaan panjang kode, kelengkapan nilai, format angka, presisi, skala, serta formula. Seluruh perintah SQL yang disimpan diperiksa ulang terhadap pemetaan sumber. Sebanyak 270 nilai kemasan nol dipertahankan.

Panduan eksekusi, acuan struktur, batasan pencocokan kode, dan pemulihan tersedia terpisah di `docs/database/update-tbpo-barang-isi-kemasan-20261225.md`.

Belum ada eksekusi database maupun verifikasi hasil melalui aplikasi. Setelah SQL dijalankan, periksa barang terkait pada Master Barang dan cocokkan isi serta kemasan dengan sumber Excel.
