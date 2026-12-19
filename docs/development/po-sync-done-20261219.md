# Pengembangan integrasi PO DONE Kiupo — 19 Desember 2026

## Tujuan dan hasil

Sumber pengadaan adalah proyek `C:\xampp\htdocs\kiupobaru_dev`, database `kiupodev`. KARISMA ERP menyimpan salinan PO yang sudah DONE untuk Data PO, Data PO Supplier, dan proses LPB. Integrasi memperbarui salinan berdasarkan ID sumber yang tetap, bukan nomor PO, kode barang, harga, atau kuantitas.

Impor pertama pada database `kiucoid_karismaerp_local` berhasil menyimpan 3.860 header DONE dan 8.767 detail. Sebanyak 136 PO / 297 detail yang sebelumnya tidak diekspor karena tanggal detail kosong kini ikut tersimpan. Sinkronisasi berikutnya tidak menambah PO/detail maupun log perubahan jika sumber identik.

## Arsitektur dan kontrak

1. API lama `GET /kiupobaru_dev/get_data_pre_po_erp` / alias `get_po` tetap tersedia dengan bentuk respons datar. Filter tanggal detail kosong telah dihapus. Seluruh endpoint PO sekarang memerlukan header `X-Integration-Token`.
2. Parameter `format=sync&limit=100&cursor=0` memakai kontrak versi 2. Respons berisi `source_system`, `upper_id`, `next_cursor`, `has_more`, dan `data`. Setiap elemen data memiliki `header`, `details`, `supplier`, `supplier_candidates`, `products`, dan `discounts`.
3. `cursor` adalah ID header terakhir, bukan offset detail. Seluruh detail satu PO berada dalam satu halaman. `upper_id` dari halaman pertama dikirim kembali pada halaman berikutnya untuk membatasi header baru di tengah pemindaian. Limit maksimum 200 header. Query detail, barang, dan diskon dibaca secara batch.
4. Setiap halaman dibaca dalam transaksi sumber. Halaman berbeda bukan satu snapshot global. Perubahan bersamaan akan dikoreksi oleh pemindaian berikutnya. Seluruh status ikut diekspor agar ERP mengetahui DONE yang berubah menjadi CANCEL/status lainnya; hanya PO DONE yang pertama kali dibuat di ERP.
5. `M_PoSync` mengunci sinkronisasi dan penulisan draft/finalisasi penerimaan dengan advisory lock database yang sama. Setiap PO disimpan dalam satu transaksi bersama snapshot dan audit. Kegagalan satu PO dicatat sebagai ERROR; PO lain tetap diproses. Ringkasan akhir menjadi PARTIAL jika ada kegagalan.
6. Sinkronisasi halaman utama dinonaktifkan secara bawaan agar pemuatan halaman tidak bergantung pada API. Task Windows `KarismaERP-PO-Sync` menjalankan pemeriksaan setiap 5 menit. Sinkronisasi manual tersedia pada halaman riwayat, bagi pemilik izin edit Data PO.

## Kebijakan identitas dan pembaruan

- Header: `(source_system, source_po_id)`; detail dan pre PO: `(source_system, source_detail_id)`. Primary key ERP tetap dibuat lokal dan dipertahankan saat update. Indeks unik juga menjaga kode PO, master barang, dan kode supplier lokal.
- Supplier dipetakan menjadi `KIU-S{ID_suplier_sumber}`. Kode supplier asli tetap ada pada snapshot. `id_suplier` header menunjuk identitas supplier lokal. Penggunaan ID menghindari lima kode supplier sumber yang tidak unik.
- Jika ID supplier tidak tersedia dan kode tidak dapat menentukan satu supplier, PO tetap disimpan menggunakan `KIU-U{ID_PO}` dengan nama `Perlu verifikasi supplier ...`. Record `supplier_issue` memuat kandidat sumber dan state NEEDS_MAPPING. Penerimaan ditahan sampai identitas sumber diperbaiki dan disinkronkan. Tidak ada pemilihan supplier secara acak.
- Master ERP tetap satu per kode barang. Variasi barang per supplier dipertahankan pada snapshot setiap record produk dan detail. Hanya produk kanonik (ID barang terkecil per kode) memperbarui atribut deskriptif/konversi master yang telah ada; variasi lain tidak bergantian menimpa master. Flag akun, margin, inventori, dan pengaturan ERP tidak disalin dari sumber.
- Snapshot konversi pada detail PO didahulukan atas konversi master saat menghitung penerimaan. Perubahan master tidak mengubah konversi PO lama yang telah memiliki snapshot valid.
- Kuantitas/harga/bonus/urutan/penambahan/penghapusan detail mengikuti sumber selama belum ada draft/LPB. Detail yang dihapus sumber dihapus dari tabel operasional dan tetap memiliki snapshot serta log DELETED.
- Jika kode/nomor PO berubah sebelum ada penerimaan, ID header/detail tetap sama dan pembanding invoice ikut dipindahkan. Tabrakan dengan PO lokal yang belum memiliki pemetaan sumber dihentikan sebagai ERROR untuk pemeriksaan manual.
- Pembanding invoice menjumlahkan baris produk yang sama, sehingga baris bonus/berulang tidak saling menimpa. Detail asli tidak digabung. Harga satuan pada agregat berasal dari baris pertama; nilai total adalah akumulasi dan harus menjadi acuan jika harga/satuan antarbaris berbeda.
- Tanggal detail tidak valid disimpan NULL pada proyeksi native, sedangkan nilai asli tersimpan utuh pada snapshot. Tanggal pre PO menggunakan tanggal detail valid, lalu header valid, lalu teks kosong.
- PO yang hilang secara fisik setelah pemindaian lengkap ditandai SOURCE_MISSING, bukan dihapus otomatis. Penerimaan baru ditahan. Pemeriksaan kehilangan tidak dijalankan jika ada PO gagal diproses atau pemindaian API terputus.

## Konflik dan rekonsiliasi

Perubahan operasional header/detail/diskon setelah draft atau LPB menyebabkan CONFLICT. Snapshot terbaru dan log perubahan tetap disimpan; header/detail/pre PO/pembanding operasional tetap pada versi terakhir yang diterapkan. Konflik identik tidak membuat log baru. API penerimaan menolak penyimpanan baru saat PO memiliki CONFLICT, SOURCE_MISSING, NEEDS_MAPPING, atau status sumber bukan DONE.

Pengguna Purchasing/Keuangan/IT yang memiliki izin edit Data PO dan boleh melihat nominal dapat membuka record entitas `po` di riwayat lalu menerapkan perubahan setelah pemeriksaan, dengan alasan minimal 10 karakter. Sistem mengambil ulang sumber terbaru. Rekonsiliasi ditolak jika draft masih ada, supplier/kode/nomor/status berubah, kuantitas sumber di bawah penerimaan, atau satuan/konversi barang yang sudah diterima berubah. Perubahan supplier/status/identitas perlu alur revisi/unpost dokumen, bukan penerapan paksa.

Rekonsiliasi memperbarui PO dan pembanding, bukan nilai LPB historis, stok, atau jurnal. Perubahan harga LPB historis tetap memakai modul revisi LPB. Log RECONCILE menyimpan pemeriksa dan alasan. Konflik juga terselesaikan otomatis jika sumber kembali ke versi yang sebelumnya diterapkan, atau draft telah dihapus dan tidak ada LPB.

## Audit dan akses

`tbpo_sync_records` menyimpan snapshot terakhir serta snapshot terakhir yang diterapkan. `tbpo_sync_changes` menyimpan identitas record, run, aksi, sebelum/sesudah, daftar kolom berubah, aktor pemicu sinkronisasi, dan waktu. Native update juga menghasilkan LOCAL_UPDATE dengan nilai lokal sebelum/sesudah. INSERT, UPDATE, DELETED, CONFLICT, RESOLVED, SOURCE_MISSING, NEEDS_MAPPING, RECONCILE, dan ERROR dapat dilacak.

Audit merupakan perubahan yang teramati saat sinkronisasi. Perubahan sumber yang terjadi lalu dibatalkan di antara dua pemeriksaan tidak direkonstruksi. Aktor pada audit adalah pemicu sinkronisasi/reviewer ERP; payload dapat memuat metadata pengguna sumber, tetapi tidak dianggap pasti sebagai pelaku setiap edit sumber.

Riwayat memerlukan login dan izin view Data PO. Hak fasilitas `lpb.view_nominal` diterapkan pada snapshot sebelum/sesudah; nilai harga, pajak, diskon, dan nominal disamarkan bagi pengguna terbatas. Data sumber dirender sebagai teks yang di-escape.

## Konfigurasi dan operasi

- `application/config/po_integration.php`: URL sumber, identitas `kiupobaru_dev`, ukuran halaman, timeout, interval, dan pilihan pemeriksaan saat membuka halaman.
- `KIUPO_API_URL` dapat mengganti alamat, tetapi namespace sumber tidak boleh diganti sembarangan.
- `KIUPO_SYNC_TOKEN` atau file lokal `application/config/po_sync_local.php` pada kedua proyek harus berisi token yang sama. File lokal dibuat pada pengembangan ini, diabaikan Git, dan token tidak ditulis di dokumentasi. Jangan menaruh token pada query string.
- Produksi lintas server memakai HTTPS dan konfigurasi token melalui environment atau file lokal yang aman. Endpoint menolak redirect sehingga token tidak diteruskan ke alamat lain.
- Task yang dipasang memakai akun Windows saat ini, mode Interactive, hak Limited; task berjalan saat akun tersebut login dan Apache/MySQL aktif. Untuk server tanpa sesi login, administrator perlu memasang scheduler dengan akun layanan sesuai kebijakan server.

```powershell
C:\xampp\php\php.exe index.php po-sync/run
C:\xampp\php\php.exe index.php po-sync/verify
.\scripts\register_po_sync_task.ps1
Get-ScheduledTaskInfo -TaskName KarismaERP-PO-Sync
.\scripts\register_po_sync_task.ps1 -Remove
```

## Verifikasi

Pengujian mencakup cakupan seluruh PO/detail melalui API nyata, kecocokan qty/harga/konversi, audit per detail, indeks anti-duplikasi, fixture update/hapus/batal/rename, konflik draft dan LPB, rekonsiliasi aman, penolakan qty di bawah penerimaan, agregasi barang berulang, token invalid, serta query kedua tab. Fixture dibuat pada database lokal dalam transaksi yang di-rollback; data sumber tidak diubah oleh pengujian.

Dokumentasi database: `docs/database/po-sync-done-20261219.md`. Panduan pengguna: `docs/penggunaan/po-sync-done-20261219.md`. Dokumen lama `docs/INTEGRASI_PO_KOMERSIL_DONE.md` merupakan referensi implementasi sebelumnya; kebijakan insert-only dan alamat sumber di sana telah digantikan oleh dokumen ini.
