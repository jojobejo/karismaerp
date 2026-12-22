# Pembaruan data net master barang dari spreadsheet

## Cakupan

Tidak ada perubahan skema baru untuk konversi draft. Fitur memakai empat kolom hasil migrasi `db/migrations/2026_12_22_tbpo_barang_net_purchasing.sql`.

| Sumber sheet Master | Kolom tbpo_barang |
|---|---|
| A — Kode | Kunci pencocokan `kode_barang` |
| I — Net (gr/ml) | `net_gr_ml` |
| J — Net /Pack -Btl (Kg) | `net_pack_btl_kg` |
| K — Net /Box | `net_box` |
| L — Net /Box (Kg) | `net_box_kg` |

Kolom lain, termasuk nama, supplier, dimensi, harga, dan stok, tidak masuk perintah UPDATE. Kode yang tidak ada di spreadsheet tetap mempertahankan nilainya. Impor tidak membuat master barang baru.

## Artefak

- [SQL pembaruan data](../../db/migrations/2026_12_22_master_barang_net_dari_spreadsheet.sql).
- [Cadangan net sebelum impor lokal](../../db/backups/2026_12_22_master_barang_net_sebelum_impor.sql): hanya empat nilai net per ID barang; digunakan untuk pemulihan pada database lokal yang sama.
- `scripts/build_master_barang_net_import.py`: membaca nilai dan cache formula dari XML XLSX, memeriksa konsistensi J=I/1000, K=E×F×G×I, L=K/1000, presisi DECIMAL(15,6), serta konflik nilai pada kode berulang. Menghasilkan SQL; tidak mengeksekusi database dan tidak mengubah workbook.

Contoh pembuatan ulang SQL:

```powershell
& C:/Users/bram/.cache/codex-runtimes/codex-primary-runtime/dependencies/python/python.exe scripts/build_master_barang_net_import.py 'C:/Users/bram/Downloads/Konversi Net Berat-Packaging.xlsx' db/migrations/2026_12_22_master_barang_net_dari_spreadsheet.sql
```

Hash SHA256 sumber dicatat pada header SQL. File mengandung data dari 7.968 kode sumber unik, memuatnya ke tabel sementara, lalu memperbarui empat field melalui UPDATE JOIN dalam transaksi. Impor ulang akan menyesuaikan kembali nilai net dengan spreadsheet, termasuk menimpa perubahan manual yang dilakukan sesudah impor pertama.

## Bukti pelaksanaan lokal — 22 Desember 2026

Database `kiucoid_karismaerp_local`, MariaDB 10.4.27:

| Pemeriksaan | Hasil |
|---|---:|
| Baris sumber Master, baris 3–7973 | 7.971 |
| Kode sumber unik | 7.968 |
| Kode sumber cocok dengan master lokal | 7.968 |
| Kode sumber tidak ditemukan | 0 |
| Selisih empat nilai net sesudah UPDATE | 0 |
| Jumlah seluruh master barang | 8.238 |
| Master di luar sumber | 270 |

Kode `QJIDO01`, `QJIDO02`, dan `QJIDO03` masing-masing muncul dua kali di spreadsheet dengan empat nilai net identik; SQL menyatukannya menjadi satu baris per kode. Tidak ditemukan konflik nilai atau ketidaksesuaian hasil formula pada 7.971 baris sumber.

Cadangan dibuat sebelum UPDATE. Data pembaruan sudah diterapkan dan diverifikasi pada database lokal. Deploy ke server lain membutuhkan pelaksanaan SQL tersendiri: cadangkan empat nilai net di server tujuan, jalankan migrasi kolom bila belum tersedia, lalu jalankan SQL pembaruan data dan periksa hasil `kode_cocok` serta `selisih_net`.

Pemulihan lokal dapat dilakukan menggunakan cadangan tersebut setelah meninjau perubahan manual yang mungkin dibuat setelah impor. Cadangan berbasis ID lokal ini tidak ditujukan untuk database dengan pemetaan ID berbeda. Tidak ada pembaruan massal pada draft/LPB lama atau detail PO.

## Penyesuaian satuan dasar master

Tidak diperlukan kolom atau migrasi tambahan. Sumber satuan dasar adalah `tbpo_barang.satuan` berdasarkan `kode_barang`. Draft baru menyimpan Qty Kecil dalam satuan dasar tersebut pada `tb_tmp_po_received.qty_diterima`, dan menyimpan label satuan dasarnya pada `tb_tmp_po_received.satuan`. Satuan PO tetap tersedia dari `tbpo_detail_po.satuan` untuk input Qty Diterima dan perhitungan harga per satuan PO.

Pembacaan draft dan ringkasannya mengembalikan satuan master sebagai `satuan`/`base_unit`, serta satuan asal PO sebagai `po_unit`. Nilai master dengan satuan kosong memblokir penyimpanan draft. Tidak ada perubahan massal terhadap nilai atau unit transaksi lama; khusus data lama yang sebelumnya dicatat dengan satuan berbeda, periksa ulang draft sebelum finalisasi.

Metadata `conversion_ready` merupakan hasil perhitungan respons, bukan kolom database. Nilai 0 menolak penyimpanan jika satuan dasar kosong atau net belum cukup untuk konversi ke satuan berat/volume/box.
