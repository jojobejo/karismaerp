# Penyediaan migrasi SQL mandiri integrasi PO

Pengguna memerlukan berkas SQL untuk memperbaiki error tabel audit/kolom sumber yang belum tersedia pada database pemasangan. SQL audit sebelumnya hanya membuat tabel; ALTER kolom, indeks, primary key dan tipe numerik berada pada script PHP. Artefak baru menyatukan kebutuhan tersebut untuk impor phpMyAdmin.

Artefak:

- `db/migrations/20261222_po_integration_complete.sql`: migrasi bersyarat, penanganan prefix lama, pemeriksaan data dan lock importer.
- `db/migrations/20261222_po_integration_verify.sql`: pemeriksaan kolom, duplikasi dan indeks baca-saja.
- `scripts/test_po_schema_migration.php`: pengujian pada database sementara yang terisolasi, dengan pembandingan nilai data dan struktur.

Tidak ada perubahan alur aplikasi atau endpoint API. Kredensial tidak dimasukkan ke SQL. Perubahan database dan batasannya dijelaskan pada `docs/database/po-integration-complete-20261222.md`; langkah pengguna pada `docs/penggunaan/migrasi-integrasi-po-20261222.md`.

Pengujian PHP lint dan pengujian migrasi pada MariaDB 10.4.27 lulus. Pengujian mencakup skema yang kekurangan seluruh komponen integrasi, impor berulang, pelestarian data, rename histori, dan penolakan kondisi berisiko. Database ERP aktif tidak dimigrasikan pada pekerjaan ini.
