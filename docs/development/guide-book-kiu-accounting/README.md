# Revisi dokumentasi penggunaan Kiu Accounting

Tanggal: 19 Desember 2026.

## Tujuan dan ruang lingkup

Memudahkan staf menemukan prosedur sesuai pekerjaan, mengikuti urutan yang konsisten, dan memeriksa hasil akhir sebelum melanjutkan transaksi. Revisi mencakup dokumentasi Word dan panduan HTML mandiri. Dokumen asli dipertahankan.

Rencana implementasi: ekstraksi dokumen, penataan ulang bab, penyusunan navigasi, pembuatan format interaktif, lalu pemeriksaan tata letak dan fungsi. Tidak diperlukan perubahan controller, model, view ERP, konfigurasi, atau basis data.

## Hasil

Hasil pengguna tersedia di `docs/panduan-kiu-accounting/`:

- `Panduan Penggunaan Kiu Accounting.docx`: 13 halaman, daftar isi bertaut, heading bertingkat, peta alur, tabel peran, langkah kerja, hasil akhir, checklist, dan istilah.
- `panduan-interaktif.html`: pencarian isi bab, filter peran, navigasi internal, buka/tutup bab, checklist dengan indikator, tata letak desktop/ponsel, dan pencetakan semua bab.
- `isi-panduan.json`: model isi yang sama untuk kedua format.
- `README.md`: tata cara penggunaan dan batasan.

Builder dan pengujian berada di folder ini. Tidak ada dependensi yang dipasang ke proyek ERP, skrip pihak ketiga, pemuatan aset eksternal, atau koneksi jaringan yang dibutuhkan HTML.

## Keputusan editorial

- Memperbaiki judul berulang, subbab yang menyatu dengan paragraf, ejaan Test Market, dan penomoran yang tidak konsisten.
- Mengganti daftar isi lama yang tidak sinkron dengan navigasi sesuai isi aktual.
- Menyajikan setiap bab sebagai pelaksana, tujuan, persiapan, langkah, kontrol, serta hasil akhir.
- Mempertahankan prosedur operasional asli. Materi Faktur T dan pecahan H ditambahkan dari `docs/sales/panduan-operasional-sales-order-khusus.md`, yang sebelumnya sudah dirujuk dokumen asal. Penambahan memiliki keterangan sumber di kedua format.
- Mempertahankan label aksi **Potong Hutang** sesuai sumber; narasi umum menggunakan ejaan **utang**.
- Tidak mengarang tangkapan layar aplikasi. Peta alur merupakan ringkasan dokumen, bukan tampilan aplikasi.
- Checklist tidak disimpan permanen untuk menghindari pemeriksaan hari sebelumnya terbaca sebagai pemeriksaan baru. Tanda centang tidak menjadi status ERP atau bukti audit.
- Tautan Word menggunakan bookmark statis agar tidak bergantung pada pembaruan daftar isi otomatis. Nomor halaman menggunakan field PAGE.

## Pemeliharaan

`build_guide.py` membaca sumber DOCX, membentuk model materi, menyusun Word, dan memasukkan model ke `template.html`. Jalankan dari direktori mana pun dengan Python yang menyediakan `python-docx`:

```powershell
python docs/development/guide-book-kiu-accounting/build_guide.py
```

**Builder menimpa ketiga berkas hasil Word, HTML, dan JSON.** Simpan perubahan materi pada builder atau sumber dengan hati-hati; jangan mengandalkan penyuntingan hasil yang akan ditimpa. Ekstraksi menggunakan posisi paragraf sumber saat revisi ini dibuat. Bila susunan sumber berubah, tinjau pemetaan indeks sebelum membangun ulang. Untuk revisi besar berikutnya, pertimbangkan model isi terkurasi sebagai sumber utama.

`template.html` mengatur tampilan dan perilaku browser. `verify_guide.cjs` memeriksa hasil HTML menggunakan Node.js, Playwright, dan Edge terpasang:

```powershell
node docs/development/guide-book-kiu-accounting/verify_guide.cjs
```

Jika Playwright tidak tersedia melalui resolusi modul biasa, tetapkan `PLAYWRIGHT_PACKAGE` ke lokasi paket yang sudah tersedia. Pada sesi ini, Python dan Node menggunakan runtime bawaan Codex; tidak ada paket baru yang ditambahkan.

## Verifikasi

- Pembuatan berhasil: 9 bab, 158 butir materi, 9 checklist, dan 11 istilah.
- Pengujian browser lulus: pencarian positif, hasil kosong, filter peran, navigasi yang membersihkan filter, buka/tutup, centang, reset checklist, serta persiapan dan pemulihan keadaan cetak.
- Tata letak desktop 1440 px dan ponsel 390 px diperiksa; tidak ada luapan horizontal halaman pada 390 px, termasuk setelah seluruh bab dibuka.
- Tidak ada galat JavaScript pada rangkaian pengujian.
- Word final dibuka melalui Microsoft Word COM, field diperbarui, disimpan, dan diekspor menjadi PDF internal. Seluruh 13 halaman diperiksa dari render PDF menggunakan PDFium. LibreOffice bawaan tidak tersedia pada lingkungan Windows ini.
- Bookmark dan tautan internal Word diperiksa secara struktural. Tidak ada hasil render pemeriksaan yang ditambahkan ke folder dokumentasi pengguna.

## Risiko dan batasan

Validasi tampilan serta interaksi panduan tidak membuktikan kebenaran implementasi transaksi ERP. Nama menu, akses, aturan jurnal, dan perilaku status perlu mengikuti aplikasi berjalan serta penanggung jawab modul. Materi operasional diambil dari dokumen internal, tanpa pengujian ulang transaksi atau akses database pada tugas ini.

HTML mandiri dapat disalin dan dibaca offline; tautan ke Word/sumber memerlukan berkas pendamping pada lokasi relatif yang sesuai. Checklist kosong kembali saat halaman dimuat ulang. Hasil cetak dapat berbeda menurut browser dan pengaturan printer.

## Database

Tidak ada perubahan skema, migrasi, SQL, data, atau koneksi database. Karena tidak ada pengembangan database, tidak dibuat dokumen migrasi. Folder `docs/database/` tetap terpisah dari dokumentasi pengembangan aplikasi ini.
