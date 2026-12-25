# Pembaruan Master OP Plat 2026

## Pemetaan kolom

| Data sumber | Kolom `tb_op_plat` |
|---|---|
| KODE | `nm_truk` |
| D/E | `tipe_kendaraan` |
| THN | `tahun` |
| NO, KEND | `noplat` |

Master menampilkan dan mengizinkan pengeditan nomor polisi, kode truk, tipe kendaraan, dan tahun.

## Penerapan

Jalankan migrasi `db/migrations/20261225_update_master_op_plat.sql` satu kali pada database tujuan. Migrasi mempertahankan ID kendaraan yang masih dipakai, menambahkan lima kendaraan baru, memperbarui kode Q dengan format dua digit, serta menghapus empat kode lama yang tidak ada dalam daftar terbaru dan tidak memiliki referensi pada data pengiriman/servis.

Salinan data sebelum pembaruan tersimpan di `db/backups/tb_op_plat_sebelum_update_20261225.sql`.
