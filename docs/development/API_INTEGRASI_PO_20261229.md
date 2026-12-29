# Tab API Integrasi PO

## Route dan akses

- Route: `/api_docs/po-integrasi` melalui controller `api/C_ApiDocs::po_integration`.
- Menggunakan guard Strict Admin yang sama dengan portal `/api_docs`.
- Portal utama menampilkan tautan tab **API Integrasi PO**.

## Fungsi

Menampilkan konfigurasi source system, mode sinkronisasi, URL sumber/queue, status keberadaan API key tanpa membocorkan nilainya, batas ID sumber, heartbeat worker, serta hasil pemeriksaan readiness tabel scan/reconciliation dan inbox event.

Halaman juga merangkum tahap 0–5 dan menyediakan health check GET ke endpoint `/status` antrean KIUPO. Pemeriksaan ini tidak melakukan claim event, tetapi memperbarui catatan pemakaian key pada aplikasi sumber sesuai perilaku autentikasi API.

Halaman bersifat baca-saja: tidak menjalankan scheduler, claim event, impor, atau perubahan pada PO. Operator tetap perlu memvalidasi mapping supplier, konfigurasi scheduler, dan hasil run sebelum mengaktifkan sinkronisasi.

## Database

Tidak ada perubahan database. Readiness memakai model integrasi yang telah ada dan membaca tabel berprefix `tbpo_`. Catatan DB terpisah: `../database/API_INTEGRASI_PO_20261229.md`.
