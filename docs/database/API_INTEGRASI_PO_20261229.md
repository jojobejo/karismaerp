# Dampak Database Tab API Integrasi PO

Tidak ada DDL maupun migrasi baru. Halaman `/api_docs/po-integrasi` hanya membaca hasil `checkReadiness()` untuk skema PO scan/event dan heartbeat worker. Seluruh tabel sinkronisasi yang diperiksa tetap memakai prefix `tbpo_`; halaman tidak membuat atau mengubah data.
