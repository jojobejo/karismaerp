# Integrasi PO komersil DONE dari Kiupo

## Penggunaan

Buka `ics/icspo`. ERP mengambil API Kiupo sebelum membaca tabel layar. PO komersil yang telah disetujui (`DONE`) tersedia pada Data PO dan filter Data PO Supplier, kemudian dapat diproses sebagai LPB dengan alur yang sudah ada. Filter supplier tetap harus dipilih untuk tab Data PO Supplier.

Sinkronisasi manual melalui `POST sync_pre_po_erp` memakai sumber yang sama. `detailPO/{kd_po}` dan `postatus` di Kiupo tetap menjadi layar sumber persetujuan; integrasi membaca data tanpa mengubah proses tersebut. PO nonkomersil tidak diekspor.

## Sumber dan konfigurasi

- API sumber: `GET http://localhost/kiupobaru/get_data_pre_po_erp`; alias `get_po` tetap didukung.
- Konfigurasi ERP: `application/config/po_integration.php`.
- Pada hosting, tetapkan environment `KIUPO_API_URL` ke URL API Kiupo yang sebenarnya. Nilai bawaan ditujukan untuk folder lokal ini.
- `po_auto_sync`: aktifkan/nonaktifkan pengambilan otomatis; `po_api_timeout`: batas waktu pengambilan dalam detik.
- Metadata dan checksum disimpan di `application/cache/pre_po_sync_last.json`. Pastikan file dapat ditulis oleh PHP server. Checksum menghindari penulisan ulang saat pembukaan modul apabila respons API sama; sumber tetap diperiksa. Sinkronisasi manual selalu memproses ulang.
- Bila API gagal, data ERP tersimpan tetap ditampilkan dengan pemberitahuan. Kegagalan dicatat dalam log aplikasi.

## Pemetaan database

| Sumber API | Tujuan ERP | Perlakuan |
|---|---|---|
| `po_header` | `tbpo_po` | Impor header PO baru berdasarkan `kd_po`, termasuk status DONE, PPN, total dan TOP |
| `po_detail` | `tbpo_detail_po` | Seluruh baris PO baru, termasuk bonus, qty kecil, isi, kemasan, harga include/exclude dan diskon |
| `po_barang` | `tbpo_barang` | Tambahkan kode barang yang belum ada; master yang sudah ada dipertahankan |
| `nama_suplier`, `kd_suplier` | `tbpo_suplier` | Tambahkan supplier yang belum ada |
| Kolom datar API | `tb_pre_po` | Kompatibilitas sinkronisasi lama; kuantitas dan harga menggunakan desimal |
| `histori_diskon` | `tb_pre_po_diskon_history` | Riwayat diskon sumber |
| Harga, pajak, diskon datar | `tb_pre_po_invoice_adjustment` | Data pembanding invoice sumber |

ID header, detail, dan barang sumber tidak disalin sebagai primary key ERP. ID diskon merek sumber tidak disalin sebagai relasi lokal. Jika master barang sumber tidak ditemukan berdasarkan kode dan supplier, API menyertakan identitas dan konversi yang tersedia dari detail PO.

Header dan detail PO yang sudah ada di ERP tidak ditimpa, agar revisi dan penerimaan lokal tetap berlaku. Perubahan atau pembatalan PO sumber setelah impor tidak otomatis mengubah header/detail yang sudah tersimpan; gunakan proses revisi ERP. Tabel LPB, stok, dan jurnal tidak ditulis oleh integrasi. Status `DONE` dari persetujuan sumber terpisah dari status numerik penerimaan `tb_pre_po` (1 awal, 2 selesai); status penerimaan 2 tetap dipertahankan oleh sinkronisasi lama.

Impor native, data pre PO, dan riwayat memakai satu transaksi. `GET_LOCK` database mencegah dua sinkronisasi menulis bersamaan. Query daftar PO dan batch invoice dibatasi ukurannya untuk parser CI3 serta batas paket database XAMPP.

## Migrasi

Cadangkan tabel terkait sebelum menjalankan migrasi. Perintah berikut menggunakan konfigurasi database ERP yang aktif:

```sh
php scripts/migrate_po_integration.php
php scripts/migrate_po_integration.php --apply
```

Perintah pertama hanya menampilkan rencana. Migrasi memulihkan primary key/auto-increment yang hilang pada enam tabel integrasi serta `tb_tmp_po_received`, `tb_lpb`, dan `tb_lpb_detail`. ID penerimaan harus dibuat otomatis agar draft dan detail LPB berelasi ke header yang benar. Migrasi juga menambahkan indeks unik invoice `(kd_po, kd_barang)`, dan mengubah `tb_pre_po.qty` menjadi `DECIMAL(18,4)` serta harga menjadi `DECIMAL(24,4)`. Data sumber berisi pecahan dan nilai sampai Rp27,6 miliar sehingga kolom INT sebelumnya memotong nilai dan menyebabkan impor berulang. ID ganda akan menghentikan migrasi untuk diperbaiki manual.

Backup lokal sebelum perubahan tersedia pada `backups/po_integration_20261128/before.sql`, `master_barang_before.sql`, dan `lpb_before.sql`. Backup ditujukan untuk pemulihan manual; jangan dipulihkan setelah transaksi ERP baru tanpa rekonsiliasi.

## Verifikasi

```sh
php scripts/verify_po_integration.php
```

Verifikasi hanya membaca API dan database: status DONE, kecocokan kuantitas/konversi/harga, keberadaan master barang, serta duplikasi header/pre PO. Setelah sinkronisasi manual, jalankan kembali untuk memastikan `inserted=0`, `updated=0`, dan jumlah tabel tetap sama.

Validasi lokal 28 November 2026: 3.882 PO sumber, 8.837 detail, 49 kuantitas pecahan, dan 254 total baris melampaui INT. Impor mempertahankan 7 header/9 detail lokal yang telah ada dan menambahkan 99 master barang. Pengujian HTTP API dan layar `ics/icspo` berhasil; sinkronisasi ulang tidak menambah atau mengubah pre PO.

### Uji otomatis PO baru ke draft LPB

```sh
php scripts/test_po_auto_lpb.php --local-fixture
```

Khusus database XAMPP lokal, uji membuat PO sementara dengan master barang/supplier yang sudah ada, lalu:

1. Membuka `ics/icspo` dan memastikan status ON PROGRESS tidak terimpor.
2. Mengubah PO uji menjadi DONE, membuka `ics/icspo` kembali, dan memastikan nomor PO muncul pada HTML serta tabel ERP. Endpoint sinkron manual tidak dipanggil.
3. Memastikan PO tersedia dalam filter supplier dan detail penerimaan mempunyai sisa qty.
4. Menyimpan draft penerimaan melalui endpoint LPB dan memastikan draft memperoleh ID positif.
5. Membuka ulang modul untuk memeriksa header/detail/pre PO tidak berlipat.

Blok `finally` membersihkan PO sumber/ERP dan draft uji serta memulihkan metadata checksum sebelumnya. Uji tidak melakukan finalisasi/posting LPB, stok, maupun jurnal. Skrip ditolak jika konfigurasi mengarah ke database di luar profil lokal. Pada pembukaan normal, API selalu diambil terlebih dahulu; checksum hanya menghemat penulisan ketika respons terbaru memang identik. PO yang baru DONE mengubah respons dan diimpor sebelum query layar dijalankan.
