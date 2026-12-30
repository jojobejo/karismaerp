# Perubahan resolusi kode supplier oleh admin

Form detail PO pending sekarang menampilkan resolusi kode supplier saat ini dan tujuan resolusinya. Pilihan master memakai Select2 dan diisi awal dari mapping aktif. Acuan kode tetap kolom `tbpo_suplier.kd_suplier` KarismaERP; form ini mengubah tujuan resolusi, bukan mengganti kode master supplier.

Cara penggunaan akun admin dengan izin edit Data PO:

1. Centang **Perbaiki mapping supplier**, lalu pilih master ERP yang benar.
2. Periksa **Resolusi kode supplier saat ini** dan **Tujuan resolusi**. Jika tujuan berbeda, centang **Ubah resolusi kode ke master supplier tujuan di atas**.
3. Isi alasan minimal tiga karakter dan buat preview.
4. Periksa kode, master sebelum/sesudah, serta mapping aktif ke master sebelumnya. Simpan hanya setelah pemeriksaan selesai.
5. Jalankan validasi sinkronisasi. PO dengan penerimaan atau konflik operasional tetap mengikuti pemeriksaan importer.

Backend menolak konflik resolusi tanpa pilihan eksplisit. Penggantian resolusi masuk sebagai perubahan `resolution` tersendiri, dalam transaksi yang sama dengan mapping, dengan audit sebelum/sesudah, actor, alasan, dan digest preview. Lock importer, nonce sesi, pemeriksaan admin/izin edit, CSRF, serta masa berlaku preview tetap digunakan. Perubahan resolusi/snapshot/mapping setelah preview membuat digest berbeda sehingga penyimpanan ditolak. Preview juga menyertakan mapping aktif lintas namespace yang mengarah ke master sebelumnya; admin perlu meninjau dampaknya karena resolusi berlaku bersama per kode.

## Pengujian dan production

- `tests/po_sync_maintenance_guards.php`: preview tanpa penulisan, konflik tanpa persetujuan ditolak, penggantian eksplisit berhasil, audit resolusi sebelum/sesudah, dampak mapping lintas namespace, dan resolusi berubah setelah preview ditolak.
- `tests/po_sync_pending_presentation.php`: form admin tersedia, kendali resolusi tidak tampil bagi nonadmin, escaping HTML tetap berjalan.
- Uji Chrome terisolasi dengan view serta aset asli: Select2, pencarian master, perubahan tampilan resolusi, nilai checkbox dalam FormData, dan tanpa error JavaScript.
- Lint PHP tiga file lulus lokal dan pada staging server.

Deploy ke `kiuaccdev.karismaerp.com` menggunakan paket `deployment/supplier-resolution-20261230/supplier-resolution_20261230_01.zip`. Tiga file production diperiksa terhadap hash baseline, dicadangkan, lalu dipasang dan diperiksa kembali hash akhirnya. Tidak ada perubahan database selama deploy.

Backup dan manifest server berada di `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/supplier-resolution-staging/backup/`; hasil pemasangan di `DEPLOYED.json` pada direktori staging. Untuk rollback, pulihkan tiga file dari backup dan periksa hash `before` pada manifest.

Verifikasi UI production dilakukan pada PO `KPO301226MITRA010055`: kolom resolusi menampilkan MITRA01 → master #582. Pemilihan master #171 mengubah tujuan yang ditampilkan. Preview dengan pilihan penggantian resolusi berhasil menampilkan MITRA01 #582 → #171 dan satu mapping aktif terdampak. Tombol simpan tidak ditekan; form dikembalikan ke pilihan aktif #582. Uji production tidak mengganti mapping maupun resolusi bisnis.
