# Domain utama Digital PO

Default sumber PO KarismaERP dan paket upload hosting kini memakai `https://poerp.karismaerp.com/get_data_pre_po_erp`. Worker scan menambahkan `format=sync` untuk mengambil kontrak seluruh status sesuai implementasi.

Environment `KIUPO_API_URL` tetap memiliki prioritas atas default. Sebelum rilis production, perbarui override tersebut jika masih menunjuk domain lama. Halaman `/api_docs/po-integrasi` menampilkan endpoint efektif dan tombol uji API antrean jika mode event dikonfigurasi.

Pemeriksaan baca-saja dari workstation development berhasil resolve domain dan mendapat HTTP 401 dari endpoint PO tanpa key (401 diharapkan). Perubahan ini tidak mengubah DNS, SSL, environment hosting, atau melakukan deployment; pastikan override environment production sudah diperbarui sebelum rilis.

Dokumentasi database terpisah: `../database/domain-utama-digital-po-20261229.md`.
