# Pencarian supplier pada perbaikan mapping PO

Halaman `api/C_PoSyncPending/detail?kd_po=...` menggunakan Select2 pada pilihan supplier tujuan. Pencarian mencakup kode, nama, ID master dan ID transaksi yang ditampilkan pada label opsi. Aset Select2 dan tema Bootstrap 4 memakai layout existing; inisialisasi menunggu DOMContentLoaded karena footer memuat jQuery dan Select2 setelah view.

Perubahan terbatas pada `application/views/content/logistik/ics/po_sync_pending_detail.php`. Dropdown hanya ditingkatkan pada form pilihan admin, tidak pada preview atau halaman nonadmin. Jika plugin tidak tersedia, elemen select biasa tetap berfungsi. Label panjang dapat membungkus sesuai lebar panel.

Sumber master tetap tabel ERP `tbpo_suplier`. Nilai yang dikirim pada `local_supplier_id` adalah `id` baris master ERP, sedangkan `id_suplier` tetap identitas transaksi ERP. Tidak ada perubahan skema, migrasi, data supplier, mapping, token, permission, maupun proses apply/preview.

Verifikasi: lint PHP, suite `tests/po_sync_pending_presentation.php`, dan uji browser terisolasi dengan view aktual serta aset jQuery/Select2 aktual. Pemasangan production memakai paket satu view dan backup privat sebelum penggantian.

## Pembaruan batas alasan

Alasan dan hasil pemeriksaan minimal 3 karakter. Batas diterapkan pada minlength formulir, validasi preview controller, dan validasi apply model. Pengujian fixture menerima alasan `oke` dan menolak `ok` pada apply; suite pemeliharaan dan presentasi lulus.

Perubahan tiga file sudah dipasang di production kiuaccdev dengan lint PHP hosting dan checksum identik sumber lokal. Backup privat: `/home/u676129830/domains/karismaerp.com/po-sync-release-20261230/reason-min3-backup`. Halaman production telah dimuat ulang dan menampilkan “Minimal 3 karakter”. Tidak ada data mapping yang disimpan untuk pengujian.
