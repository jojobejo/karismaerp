# Migrasi SQL lengkap skema integrasi PO

## Masalah dan artefak

Pesan `Skema integrasi belum siap` menandakan database yang digunakan aplikasi tujuan belum memiliki tabel audit atau kolom pemetaan sumber. Keberhasilan sinkronisasi pada database lokal sebelumnya tidak membuktikan skema database hosting sudah sama.

Gunakan satu berkas `db/migrations/20261222_po_integration_complete.sql`, kemudian jalankan `db/migrations/20261222_po_integration_verify.sql`. Berkas lengkap menggabungkan kebutuhan migrasi audit/prefix yang sebelumnya tersebar pada SQL dan script PHP. Tidak perlu menjalankan SQL rename lama secara terpisah.

SQL ditujukan untuk MySQL 5.7+ / MariaDB 10.4+; pengujian nyata dilakukan pada MariaDB 10.4.27. Akun pelaksana memerlukan hak membuat/mengubah tabel dan indeks serta CREATE ROUTINE, ALTER ROUTINE, dan EXECUTE. Database tidak ditulis permanen dalam SQL; pilih database ERP yang sesuai konfigurasi server tujuan.

## Perubahan

| Tabel | Perubahan |
| --- | --- |
| tbpo_sync_runs, tbpo_sync_records, tbpo_sync_changes | Dibuat jika belum ada, mengikuti definisi audit 19 Desember |
| tb_po_sync_runs, tb_po_sync_records, tb_po_sync_changes | Diubah namanya ke tbpo_sync_* jika hanya nama lama tersedia; isi dan ID dipertahankan |
| tbpo_po | Kolom source_system, source_po_id, id_suplier; indeks unik kode PO dan pasangan identitas sumber |
| tbpo_detail_po | Kolom source_system, source_detail_id, no_urut; indeks unik sumber dan indeks kode PO/sumber |
| tb_pre_po | Kolom source_system, source_detail_id; indeks unik sumber; kode PO VARCHAR(255), qty DECIMAL(18,4), harga/total DECIMAL(24,4) |
| tbpo_barang, tbpo_suplier | Indeks pencarian kode nonunik, mengikuti script migrasi aktif |
| Delapan tabel dasar importer | Primary key dan AUTO_INCREMENT ID dilengkapi bila belum ada |
| tbpo_po.tgl_transaksi, tbpo_detail_po.tgl_transaksi | Tanggal nullable untuk detail historis tanpa tanggal valid |

Delapan tabel dasar: tbpo_po, tbpo_detail_po, tbpo_barang, tbpo_suplier, tb_pre_po, tb_pre_po_diskon_history, tb_pre_po_invoice_adjustment, tb_tmp_po_received. Tabel tersebut harus sudah tersedia dari skema ERP. SQL ini tidak membangun seluruh database ERP dari nol dan tidak memperbaiki sembarang struktur audit yang telah dimodifikasi manual.

Kolom sumber baru nullable supaya transaksi lokal lama tidak harus diberi identitas sumber secara spekulatif. SQL tidak mengimpor PO, memetakan supplier, mengadopsi transaksi lama, atau menghapus data ganda. Benturan kode PO saat impor tetap mengikuti pemeriksaan importer.

## Perlindungan dan batas penerapan

- Advisory lock memakai nama yang sama dengan importer/penerimaan: `ics_po_sync_` diikuti SHA1 nama database.
- ID ganda/NULL/nonpositif, primary key berbeda, kode PO ganda, indeks bernama sama dengan definisi berbeda, serta benturan tabel audit lama/baru menyebabkan migrasi berhenti.
- Nilai pre-PO yang tidak muat pada kontrak panjang kode/DECIMAL atau memerlukan pembulatan ditolak, bukan dipotong otomatis.
- DDL memiliki implicit commit; jika langkah berikutnya gagal, langkah DDL sebelumnya dapat sudah diterapkan. Tidak ada rollback destruktif otomatis. Setelah masalah diperbaiki, SQL dapat diimpor ulang.
- Prosedur sementara bernama `karisma_po_20261222_*` dihapus setelah sukses. Jika impor terhenti, prosedur tersebut dapat masih ada; impor ulang mengganti prosedur milik migrasi ini.
- Backup database harus disiapkan administrator sebelum impor; SQL tidak membuat berkas backup.

## Verifikasi

SQL verifikasi menampilkan 18 kolom prasyarat. Semua harus SIAP. Empat query duplikasi harus mengembalikan hasil kosong. Empat indeks unik harus tampil: uq_po_sync_identity pada header serta uq_po_sync_source pada header/detail/pre-PO, dengan bukan_unik=0.

Pengujian otomatis: `C:\xampp\php\php.exe scripts/test_po_schema_migration.php`. Script membuat database sementara dengan nama unik, menyalin struktur serta paling banyak satu baris dari masing-masing tabel dasar, lalu menyimulasikan skema tanpa integrasi dan tanpa primary key/AUTO_INCREMENT. Database aplikasi hanya dibaca. Database sementara dihapus pada akhir pengujian.

Pengujian lulus untuk pembuatan skema, 18 kolom prasyarat, pemulihan key, pelestarian seluruh nilai sampel termasuk pecahan, impor berulang tanpa perubahan struktur, rename histori, penolakan kode ganda, penolakan benturan nama audit, pengulangan setelah perbaikan, dan penolakan pecahan yang akan terpotong. Migrasi belum diterapkan pada database hosting pengguna.

Berkas master acuan `db/kiucoid_karismaerp_local _acuan_2026_agustus.sql` tidak tersedia di checkout. Definisi mengikuti migrasi project yang sudah digunakan importer dan diuji dengan salinan struktur database lokal aktif; tidak mengimpor dump pengganti.

Panduan langkah pemasangan: `docs/penggunaan/migrasi-integrasi-po-20261222.md`.
