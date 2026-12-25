# Integrasi key production Kiupobaru — 24 Desember 2026

KarismaERP lokal memakai key klien yang sudah dibuat pada production Kiupobaru. Key tersimpan hanya pada `application/config/po_sync_local.php` yang diabaikan Git, dengan mode 0600 dan ACL baca untuk Apache (`daemon`). Nilai key tidak ditulis dalam dokumentasi atau output pemeriksaan. Environment `KIUPO_API_URL` dan `KIUPO_API_KEY` tetap memiliki prioritas.

Endpoint sinkronisasi adalah `https://kiupodev.karismaerp.com/get_data_pre_po_erp?format=sync`, sesuai `kiupobaru/docs/modules/integrasi-api-po.md`. Konfigurasi utama dan pembuat paket hosting diselaraskan agar memakai endpoint tersebut. Pilihan ini menggantikan endpoint daftar pada dokumentasi pemasangan 22 Desember. Namespace `kiupobaru_dev` dipertahankan agar pemetaan ID lama tetap digunakan.

Endpoint sinkronisasi mengirim seluruh status untuk mendeteksi pembatalan/perubahan persetujuan. Endpoint `/api/v1/purchase-orders` tetap tersedia untuk daftar DONE+ACC. Pemeriksa `scripts/check_po_api.php` kini menerima seluruh status pada endpoint sinkronisasi, memeriksa DONE memiliki ACC, dan mempertahankan pembatasan DONE+ACC untuk endpoint daftar. Pemeriksa hanya membaca API tanpa koneksi database.

Verifikasi production:

- Key valid HTTP 200; tanpa key dan key salah HTTP 401. Tidak mengikuti redirect dan verifikasi sertifikat TLS tetap aktif.
- Pemindaian 40 halaman: 3.938 PO, 3.859 DONE+ACC, 8.926 detail, tanpa identitas PO ganda atau detail ganda dalam dokumen; kontrak versi 2, namespace dan pagination sesuai.
- Status: CANCEL 64, DONE 3.859, REJECT 3, ACC DIREKTUR 6, PO REVISI 1, ON PROGRESS 4, ON DELIVERY 1.
- Impor ERP lokal run 99 berhasil: 1 PO diperbarui, tanpa insert, konflik atau kegagalan. Pengulangan run 100: ringkasan 0 pembaruan PO, tetapi masih ada 1 audit LOCAL_UPDATE harga satuan terkait selisih presisi 0,00001 pada kolom empat desimal; lihat catatan database untuk batasan ini. Lima supplier masih perlu pemetaan. Identitas sumber header/detail/pre PO tidak berulang.
- PHP lint konfigurasi utama/lokal dan pemeriksa API serta `git diff --check` lulus. File key tetap diabaikan Git; key tidak ditemukan pada file konfigurasi, scripts atau docs yang tidak diabaikan Git.
- UI browser dan eksekusi pembuat paket PowerShell belum diuji; perubahan URL pembuat paket diperiksa pada diff.

Sinkronisasi berjalan melalui `M_PoSync` yang sudah tersedia, termasuk transaksi, audit, penahanan konflik penerimaan dan checkpoint per endpoint. Tidak membuat key/fixture atau mengubah PO di server sumber production. Tidak melakukan deployment atau memasang scheduler baru.

Hasil database dicatat dalam `docs/database/po-production-key-20261224.md`. Panduan operasi: `docs/penggunaan/po-production-key-20261224.md`.
