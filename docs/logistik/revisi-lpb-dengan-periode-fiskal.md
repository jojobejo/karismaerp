# Revisi LPB pada Periode Fiskal Tertutup

## Aturan alur

Jurnal LPB menggunakan tanggal surat jalan (`tb_lpb.tgl_sj`). Karena itu, revisi LPB Januari harus dilakukan pada periode fiskal Januari yang berstatus `OPEN`. Periode Agustus yang sedang terbuka tidak mengizinkan jurnal bertanggal Januari.

## Langkah operasional

1. Buat request revisi LPB melalui menu Revisi Harga LPB.
2. Accounting meng-unpost faktur terkait. Jika periode tanggal LPB masih `CLOSED`, sistem menolak langkah ini. Ajukan reopen periode tersebut melalui menu Periode Fiskal dan selesaikan approval Manager serta Direktur.
3. Periode yang berhasil di-reopen tersedia untuk koreksi selama maksimal 24 jam. Pastikan jendela reopen masih berlaku.
4. Purchasing meng-unpost LPB, melakukan revisi, lalu merekam kembali LPB menjadi `POST`. Jurnal pembelian akan diposting menggunakan tanggal LPB dan `id_periode` Januari.
5. Tutup kembali periode fiskal Januari melalui workflow closing. Request revisi baru dapat ditandai selesai setelah periode LPB berstatus `CLOSED`.

Jika periode reopen kedaluwarsa sebelum posting ulang, periode harus ditutup dan proses reopen diajukan kembali. Periode baru tidak dipilih otomatis untuk memindahkan tanggal jurnal.

## Pengamanan aplikasi

- Posting ulang dan jurnal langsung memeriksa periode sesuai tanggal transaksi serta menyimpan `id_periode`.
- Unpost faktur dan LPB pada workflow revisi mensyaratkan periode tanggal LPB terbuka dan masa reopen belum berakhir.
- Penyelesaian request mensyaratkan periode tanggal LPB sudah ditutup kembali.
- Posting jurnal tetap membatalkan transaksi sumber bila validasi periode gagal.

## Lokasi implementasi

- `application/models/M_LpbRevisionRequest.php`: validasi periode saat unpost dan saat penyelesaian request.
- `application/libraries/Accounting_source_service.php`: tanggal jurnal LPB menggunakan `tgl_sj`.
- `application/libraries/Closing_service.php`: approval reopen dua tingkat, jendela koreksi, dan penutupan periode.
