# Rilis pemilih lot penerimaan PO

Target: `kiuaccdev.karismaerp.com`, root `/home/u676129830/domains/karismaerp.com/public_html/kiuaccdev`.

Status 30 Desember 2026: **sudah terpasang di production**, waktu deploy `2026-12-30T08:32:31+00:00`. Laporan `DEPLOYED.json` berstatus true, tujuh hash file production diperiksa ulang dan semuanya PASS. Database tidak diubah oleh installer.

Direktori rilis server: `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/receipt-lot_20261230_01/`. Cadangan lima file existing berada pada subdirektori `backup/`; manifest hash sebelum/sesudah tersimpan bersama cadangan dan laporan deploy.

Saat pemeriksaan, file tampilan production menggunakan CRLF. Seluruh empat anchor tampilan terbukti cocok setelah normalisasi baris. Patch tampilan pada staging disesuaikan ke CRLF untuk mempertahankan format production; patch LF asli dicadangkan sebagai `patches.json.lf-original`. Perubahan ini tidak mengubah logika fitur.

Verifikasi UI production pada PO `KPO301226SAPRO030065`, barang `QZAPA01`: modal draft terbuka, klik dua kali No Lot membuka daftar berisi pasangan lot `0` / expired date `2029-12-01` / Gdg. Induk / Ledger dan Stok gudang. Pilih Lot mengisi nomor lot dan tanggal tersebut otomatis ke baris draft. Tombol Tambah Data Lot Baru menampilkan input nomor lot, expired date dan Gunakan Lot Baru. Kedua modal ditutup tanpa menyimpan draft atau transaksi production.

## Isi paket

`receipt-lot_20261230_01.zip` berisi direktori `receipt-lot_20261230_01/` dengan installer, patch perubahan terarah untuk lima file existing, dan dua partial tampilan baru. Data PO testing lokal, konfigurasi database, kredensial, dan perubahan fitur lain tidak disertakan.

SHA-256 arsip: `ce72543d9f03ea258aa2637cc637c0883a35732c702c0a143d5ca8dcfd13abaa`.

Lima file existing:

- `application/controllers/logistik/C_Ics.php`
- `application/models/M_Logistik.php`
- `application/config/routes.php`
- `application/modules/kiupo/routes.php`
- `application/views/content/logistik/ics/detail_po.php`

Dua file baru:

- `application/views/content/logistik/ics/receipt_lot_modal.php`
- `application/views/content/logistik/ics/receipt_lot_js.php`

## Pemasangan

Unggah dan ekstrak arsip ke direktori privat di luar public_html, misalnya direktori rilis existing `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/`. Lalu jalankan:

```sh
php receipt-lot_20261230_01/deploy.php --check
php receipt-lot_20261230_01/deploy.php --apply
```

`--check` memeriksa anchor perubahan dan lint seluruh hasil PHP sebelum pemasangan. Jika anchor berbeda, installer berhenti agar perbedaan production dapat ditinjau terlebih dahulu. `--apply` mencadangkan file existing ke `backup/`, mencatat hash sebelum/sesudah, memasang file baru lebih dulu, kemudian memperbarui file existing. Kegagalan pemasangan mengembalikan file yang sudah berubah dari cadangan. Hasil sukses dicatat pada `DEPLOYED.json`.

Tidak ada migrasi atau penulisan database pada installer. Jangan mengatur `RECEIPT_LOT_TEST_ROOT` pada server; variabel tersebut hanya dipakai dalam pengujian salinan lokal.

## Verifikasi

Installer sudah diuji pada salinan source terisolasi: check tujuh file, lint PHP, backup, pemasangan, dan hash akhir seluruhnya PASS. Uji fungsi query lot, alur JavaScript serta regresi konversi Qty PO juga sudah lulus pada tahap implementasi; pengguna telah mengonfirmasi pengujian lokal berhasil.

Setelah pemasangan production, periksa hash terhadap `DEPLOYED.json`, buka detail PO dengan akun penerimaan, klik dua kali kolom No Lot, periksa daftar dan filter gudang, pilih lot dan verifikasi expired date otomatis. Periksa form Tambah Data Lot Baru tanpa menyimpan transaksi production hanya untuk verifikasi tampilan.
