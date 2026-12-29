# Dampak database kesiapan production PO

Tidak ada tabel/kolom ERP baru pada pekerjaan ini. Struktur memakai migrasi baseline integrasi 22 Desember serta tabel fase 1/2/4 yang sudah ada. Readiness tambahan memeriksa mapping/resolusi, master barang, dan kesamaan scope dengan managed PO tersimpan tanpa menulis PO.

State inbox tetap RECEIVED, APPLIED_PENDING_ACK, ACKED dan BLOCKED. Health kini menghitung state per source dari inbox. Runtime sumber dan ERP harus menggunakan namespace serta pagar ID yang sama; mengubah pagar mengubah scope signature sehingga managed PO lama memerlukan pemeriksaan terpisah.

Database aplikasi pengguna dan production tidak dimigrasi. Penulisan uji terbatas pada database acak yang dibersihkan setelah suite selesai. Mapping supplier/consumer production tidak dibuat dengan data asumsi; operator mengisi template paket berdasarkan ID yang telah diverifikasi.
