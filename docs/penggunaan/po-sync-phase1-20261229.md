# Penggunaan sinkronisasi PO komersil tahap 1

Implementasi tersedia, tetapi sinkronisasi belum diaktifkan. Data lama tidak diubah atau dipulihkan. Tahap ini belum memasang scheduler baru.

## Konfigurasi operator

Isi konfigurasi pemasangan melalui environment atau `application/config/po_sync_local.php` yang diabaikan Git. Environment mempunyai prioritas.

| Environment | Konfigurasi | Isi |
| --- | --- | --- |
| `KIUPO_PO_SYNC_ENABLED` | `po_sync_enabled` | `1` untuk aktif, selainnya nonaktif. Default false. Pada file lokal gunakan boolean true/false. |
| `KIUPO_PO_MIN_SOURCE_ID` | `po_sync_min_source_id` | ID header sumber positif paling awal yang diizinkan. Default kosong, sehingga proses ditolak. |
| `KIUPO_API_URL` | `po_source_url` | Endpoint seluruh status `.../get_data_pre_po_erp` atau `.../get_po`. |
| `KIUPO_API_KEY` | `po_api_key` | API key pemasangan; tetap dikirim melalui header yang sudah tersedia. |

Namespace `po_source_system` harus sama dengan sumber dan konsisten; jangan mengganti namespace untuk melewati benturan data lama. `po_auto_sync` mengendalikan polling halaman dan tidak menggantikan sakelar backend. Mengubah batas ID setelah PO baru sudah diimpor mengubah signature cakupan dan dapat menahan pembaruan PO tersebut; lakukan perencanaan transisi dahulu.

Batas ID ditetapkan berdasarkan sumber yang benar dan keputusan cakupan operasional, bukan nomor cetak atau tanggal DONE. PO dengan ID lebih kecil tetap dikecualikan walaupun baru DONE sesudah aktivasi. Jangan mengisi 1 untuk sekadar melewati validasi setelah reset karena itu dapat mencakup histori.

## Sebelum pilot

1. Pastikan konfigurasi database aplikasi mengarah ke target yang benar. Pada checkout ini nama konfigurasi masih `u676129830_kiuaccdev_bck`; belum dialihkan ke baseline lokal.
2. Periksa migrasi tahap 1 dan readiness pada target. Struktur sudah diterapkan hanya pada baseline lokal `kiucoid_karismaerp_local`, bukan production.
3. Tetapkan cakupan ID sumber dan endpoint seluruh status. URL `/api/v1/purchase-orders` ditolak oleh importer tahap 1.
4. Siapkan mapping supplier untuk cakupan baru pada `tbpo_sync_supplier_map`, dengan namespace, ID/kode supplier sumber dan PK master tujuan yang benar. Resolusi kode supplier ERP pada `tbpo_supplier_code_resolution` harus menunjuk PK yang sama. Tidak ada pengisian otomatis atau UI mapping baru pada tahap ini; pengelolaan oleh operator database berwenang tetap memerlukan pemeriksaan identitas bisnis.
5. Pastikan kode barang PO ada tepat sekali pada master ERP. Importer tidak menambahkan barang atau mengubah nama/harga/konversi master.
6. Setelah pemeriksaan tersebut, aktifkan sakelar dan jalankan pilot melalui jalur manual/CLI yang sama. Jangan menjalankan verifier lama pada database pengguna untuk pengujian fixture.

## Alur penggunaan

Pengguna membuat, menyetujui, dan menyelesaikan PO pada aplikasi sumber seperti biasa. PO dalam cakupan dengan status DONE+ACC, mapping valid dan barang tersedia dapat masuk Data PO ERP. Impor tidak membuat LPB, stok, invoice atau jurnal.

CLI existing adalah `php index.php po-sync/run`. Task/jadwal yang sudah ada baru dapat memproses setelah konfigurasi lengkap. Pembukaan browser tidak diperlukan untuk CLI; polling halaman menjadi pelengkap setelah backend diaktifkan.

Pada `ics/po-sync-history`, lihat riwayat run dan log BLOCKED/ERROR. PO baru yang blocked tidak mempunyai header ERP; alasan tampil pada log run. PO kelolaan yang kemudian blocked dapat difilter dengan **Ditahan validasi** dan penerimaan ditahan. Sesudah input/mapping valid, retry dapat memprosesnya.

CONFLICT tetap memerlukan pemeriksaan berizin, khususnya bila sudah ada draft/LPB. Pembatalan atau pencabutan ACC tidak menghapus penerimaan historis. SOURCE_MISSING hanya menyatakan PO kelolaan tidak terlihat setelah scan penuh berhasil, bukan bukti penghapusan fisik.

Benturan dengan data legacy sengaja ditolak, termasuk ID detail lama yang hendak dipakai pada pembaruan. Jangan mengatasi penolakan dengan menghapus data lama, memasukkan baris managed manual, atau mengganti namespace. Itu membutuhkan keputusan data terpisah dan bukan bagian tahap 1.

Untuk menghentikan proses, ubah `KIUPO_PO_SYNC_ENABLED` menjadi `0` atau boolean konfigurasi false. Menutup browser atau hanya mematikan `po_auto_sync` tidak menghentikan CLI. Semua tabel dan data tetap dipertahankan.
