# Penyesuaian nama tabel modul sinkronisasi

Ketiga tabel khusus sinkronisasi pada KARISMA ERP kini menggunakan prefix `tbpo_`: `tbpo_sync_runs`, `tbpo_sync_records`, dan `tbpo_sync_changes`.

Referensi disesuaikan pada model sinkronisasi dan metadata API, controller riwayat/rekonsiliasi, penjaga penerimaan LPB, view riwayat, verifier, DDL instalasi baru, serta dokumentasi. Database sumber `kiupobaru_dev` tidak berubah.

Migrasi rename mempertahankan seluruh data dan log. Pemeriksaan checksum sebelum/sesudah identik pada ketiga tabel. Verifier integrasi setelah rename lulus 29 pemeriksaan, termasuk audit record, sinkronisasi identik, perubahan PO, konflik, rekonsiliasi, dan konkurensi. Dokumentasi database dan langkah penerapan tersedia pada `docs/database/po-sync-prefix-tbpo-20261219.md`.
