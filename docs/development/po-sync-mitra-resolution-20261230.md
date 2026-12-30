# Resolusi supplier PO KPO291226MITRA010052

## Koreksi akhir sesuai acuan KarismaERP

Pengguna menegaskan kode supplier harus tetap MITRA01. Pemeriksaan database lokal `kiucoid_karismaerp_local.tbpo_suplier` menunjukkan master ID 582 / ID transaksi 268 berkode MITRA01, demikian pula master ID 171 / transaksi 617. Database hosting bernama `u676129830_karismaerp` yang tersedia lewat konfigurasi pos-security mempunyai tabel supplier kosong dan tidak dipakai sebagai bukti identitas supplier.

Kode master 582 di `kiuaccdev` dikembalikan dari MITRAD01 menjadi MITRA01 sesuai instruksi pengguna dan acuan lokal. Mapping sumber 133 tetap ke master 582; resolusi MITRA01 → 582 tetap dipakai. Perubahan master dan penerapan ulang PO dilakukan dalam satu transaksi dengan lock importer, backup sebelum perubahan, pemeriksaan ulang tidak ada LPB/draft, serta audit `supplier_code`.

Hasil akhir run 49: master 582 / transaksi 268 berkode MITRA01; header PO lokal 47 DONE dengan MITRA01; satu detail juga MITRA01; pending nol. Bukti dan backup koreksi disimpan di subdirektori privat server `mitra54-resolution/restore-mitra01/` (`before.json`, `result.json`). Resolusi tambahan MITRAD01 dari run sebelumnya masih tersimpan sebagai riwayat konfigurasi; importer untuk master 582 sekarang memakai MITRA01. Catatan run 48 di bawah merupakan kondisi sebelum koreksi dan bukan hasil akhir.

## Riwayat sebelum koreksi

Perbaikan data production `kiuaccdev.karismaerp.com`, database `u676129830_kiuaccdev`, tanggal 30 Desember 2026.

Mapping aktif namespace `poerp_komersil`: supplier sumber 133 / MITRA01 mengarah ke `tbpo_suplier.id=582`, nama PT.Mitra Kreasi Dharma, ID transaksi `id_suplier=268`. Kode master ERP saat pemeriksaan adalah MITRAD01. Master lain ID 171 memakai MITRA01 dan ID transaksi 617. Mapping tetap memakai master 582 sesuai identitas supplier dan transaksi PO yang sudah ada.

Penyebab penahanan: `tbpo_supplier_code_resolution` hanya memiliki MITRA01 → 582, sementara resolver importer mencari kode master ERP terbaru MITRAD01. Ditambahkan MITRAD01 → 582 melalui `M_PoSyncMaintenance`, dengan preview digest dan audit. Resolusi lama tidak diubah dalam pekerjaan ini.

Backup privat server: `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/mitra54-resolution/`. Berisi `before.json`, `plan.json`, `preview.json`, `apply.json`, `validation.json`, dan `postcheck.json`. Backup mencakup master terkait, mapping, resolusi, header, detail, pre-PO, rekam sinkronisasi, serta kepemilikan PO.

Validasi memakai snapshot sumber terbaru hanya untuk source PO 54, melalui importer produksi dengan lock database dan transaksi. Tidak ada LPB maupun draft penerimaan sebelum penerapan. Run 48 berhasil (`updated`): header PO lokal 47 berstatus DONE, ID transaksi supplier 268, kode MITRAD01. Satu detail PO memakai MITRAD01; seluruh entitas audit berstatus APPLIED, audit terakhir RESOLVED pada run 48, dan jumlah pending PO ini nol. Tidak ada perubahan source code untuk koreksi data ini.
