# Sinkronisasi GitHub dengan Git LFS

Tanggal: 23 Desember 2026.

File SQL besar berikut disimpan melalui Git LFS agar dapat diunggah ke GitHub:

- `db/kiucoid_karismaerp_local_bram_dev.sql`
- `db/backups/sebelum_penggantian_supplier_20261223.sql`

Aturan penyimpanan tercatat di `.gitattributes`. Dua commit lokal yang belum terunggah dikonversi ke LFS; branch cadangan sebelum konversi adalah `backup/pre-lfs-sync-20261223-434794aa`.

## Penggunaan

Pastikan Git LFS terpasang. Setelah clone atau pull, jalankan:

```bash
git lfs install
git lfs pull
```

Tambahkan dan commit perubahan file seperti biasa, kemudian jalankan `git push origin development_karismaerp`. Hook Git LFS mengunggah isi file besar.

## Dampak database

Perubahan ini hanya mengatur penyimpanan file di Git. Tidak ada SQL yang dijalankan dan tidak ada perubahan skema database. Dokumentasi modul aplikasi dan perubahan database yang sudah ada tetap berada pada dokumen masing-masing.
