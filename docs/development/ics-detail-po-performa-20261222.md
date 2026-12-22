# Perbaikan performa pemuatan Detail PO

## Masalah dan penyebab

Route `ics/detail_po?no_po=...&kd_suplier=...` menggunakan query yang menyisipkan ekspresi konversi net secara berulang pada kolom jumlah, sisa, dan status. Setelah penyesuaian satuan dasar, ukuran satu query mencapai **887.878 byte**. Selain itu, halaman awal mengambil ulang detail melalui AJAX meskipun data yang sama baru dirender oleh server.

## Perubahan aplikasi

`application/models/M_Logistik.php`:

- Perhitungan konversi dipisah menjadi lapisan query: ambil detail PO terpilih dan master, normalisasi satuan/net, hitung faktor net, pilih faktor akhir, lalu hitung Qty Kecil. Kolom hasil dipakai ulang tanpa menyisipkan ulang seluruh rumus.
- Setiap lapisan dibatasi menggunakan `LIMIT 18446744073709551615` agar MariaDB tidak menggabungkan ulang lapisan dan menghitung ekspresi berulang untuk setiap kolom keluaran. Data yang dimaterialisasi hanya baris PO/item yang diminta.
- Master barang dicari melalui indeks kode barang dan ID terkecil per kode; nama fallback tetap mempertahankan perilaku MAX nama agar hasil lama konsisten jika terdapat kode duplikat.
- Agregasi LPB dan draft pada detail dibatasi ke PO/supplier yang diminta. Agregasi sisa item juga dibatasi berdasarkan PO terkait.
- Konteks ringkas yang sama dipakai saat membaca draft per item, ringkasan draft, sisa PO, dan sisa item untuk simpan/finalisasi.
- Hasil pemeriksaan keberadaan empat kolom net disimpan selama satu request. Tidak ada cache data bisnis antar-request yang dapat membuat net/satuan lama tetap dipakai.

`application/views/content/logistik/ics/detail_po.php`:

- Pemuatan awal memanggil `reloadSummaryTable(false)` sehingga hanya ringkasan draft diambil. Detail PO dari render server tetap dipakai.
- Setelah draft disimpan/dihapus/finalisasi, pemanggilan biasa tetap menyegarkan detail PO agar angka terbaru terlihat.

## Pengukuran lokal

MariaDB 10.4.27, database lokal. Pembandingan pada tiga PO dengan jumlah baris terbesar; pengukuran mencakup pemanggilan model Detail PO, bukan waktu halaman/browser keseluruhan.

| Sampel | Baris | Sebelum (ms) | Sesudah (ms) |
|---|---:|---:|---:|
| PO terbesar 1 | 38 | 256,231 | 48,559 |
| PO terbesar 2 | 36 | 273,462 | 17,721 |
| PO terbesar 3 | 35 | 274,412 | 13,993 |
| Total | 109 | 804,105 | 80,273 |

Ukuran SQL utama turun dari **887.878** menjadi **9.749 byte** (sekitar 98,9%). Total pengukuran sampel sekitar **10 kali lebih cepat**. Angka dapat berubah sesuai cache server, data, dan lingkungan. Waktu query awal mencakup biaya pemeriksaan skema; sampel selanjutnya memakai hasil pemeriksaan dalam request pengujian yang sama.

## Verifikasi

- `scripts/benchmark_ics_detail_po.php`: alat baca-saja untuk mencatat waktu dan ukuran query, menyimpan snapshot respons, lalu membandingkan hasil setelah optimasi. Ketiga sampel memiliki daftar kolom, jumlah baris, dan nilai yang setara; angka diperiksa dengan toleransi pembulatan kecil.
- `scripts/test_ics_po_net_conversion.php`: pengujian query pada tabel sementara mencakup satuan dasar, net nol, fallback lama, pembulatan, pembacaan dan ringkasan draft, konsistensi sisa, serta status PARTIAL dan jumlah LPB setelah penerimaan.
- Lint PHP serta pemeriksaan sintaks JavaScript dilakukan. Pengujian browser dengan sesi login belum dilakukan.

Cara mengukur pada lingkungan lokal:

```powershell
& C:/xampp/php/php.exe scripts/benchmark_ics_detail_po.php --capture=C:/Users/bram/AppData/Local/Temp/ics_detail_po_before.json
# Setelah perubahan, bandingkan dengan snapshot sebelum perubahan:
& C:/xampp/php/php.exe scripts/benchmark_ics_detail_po.php --compare=C:/Users/bram/AppData/Local/Temp/ics_detail_po_before.json
```

Snapshot mencerminkan data saat diambil. Jika data PO/master/penerimaan berubah di antaranya, perbedaan hasil perlu dianalisis sebelum menyimpulkan regresi. Benchmark tidak mengubah data bisnis.

## Penggunaan dan deployment

Alur pengguna tetap membuka Detail PO lalu memilih barang/draft. Tidak ada langkah tambahan atau perubahan hak akses. Deploy model dan view bersama [migrasi indeks](../database/ics-detail-po-performa-20261222.md). Panduan penerimaan tetap mengikuti [panduan konversi Qty Kecil](../penggunaan/ics-detail-po-konversi-net-20261222.md).
