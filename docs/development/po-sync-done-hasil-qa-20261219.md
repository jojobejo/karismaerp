# Hasil QA integrasi PO — 19 Desember 2026

## Hasil database dan API

| Pemeriksaan | Hasil |
|---|---:|
| PO DONE sumber / tersimpan native ERP | 3.860 / 3.860 |
| Detail sumber / detail native ERP | 8.767 / 8.767 |
| Detail pre PO ERP | 8.767 |
| Detail bertanggal kosong/zero yang tetap terimpor | 297 |
| PO yang sebelumnya terlewat akibat tanggal detail | 136 |
| Record snapshot/audit sumber | 39.326 |
| Log awal INSERT | 39.321 |
| Log kondisi supplier NEEDS_MAPPING | 5 |
| Header/detail/pre PO dengan identitas sumber ganda | 0 |

API lama dengan token mengembalikan HTTP 200, 3.860 PO dan 8.767 detail. API kontrak versi 2 juga telah diverifikasi per halaman terhadap seluruh nilai kuantitas, harga, dan konversi ERP. Request tanpa token atau dengan token salah ditolak HTTP 401.

Sinkronisasi ulang tidak menambah/mengubah PO dan tidak menambah log perubahan. Semua 3.941 header sumber dipindai; 81 header selain DONE tidak diimpor sebagai PO baru. Hasil scheduler yang telah diperiksa: run #7, aktor `scheduler/cli`, SUCCESS, 0 insert, 0 update, 0 gagal; Windows Task Scheduler mengembalikan LastTaskResult 0. Setelah indeks ditambahkan, contoh run tersebut selesai dalam sekitar 9 detik; durasi dapat berubah sesuai beban/data.

## Pengujian

Perintah `C:\xampp\php\php.exe index.php po-sync/verify` berhasil dengan 29 pemeriksaan, meliputi cakupan seluruh data, audit per detail, identitas unik, tambah/update/hapus detail, agregasi produk berulang, perubahan nomor/kode, pembatalan, konflik draft/LPB, validasi rekonsiliasi, perlindungan LPB historis, payload ganda, token, escaping snapshot berbahaya, dan penolakan sinkronisasi paralel.

Fixture menggunakan transaksi rollback pada ERP lokal; tidak ada perubahan pada data sumber. PHP lint lulus pada file PHP yang diubah/ditambahkan. `git diff --check` tidak menemukan kesalahan whitespace pada perubahan yang diperiksa. Query model Data PO dan Data PO Supplier telah diuji. Pengujian render log dilakukan melalui view server dan escaping; navigasi dengan sesi login pengguna pada browser belum diuji secara interaktif.

## Lima PO yang membutuhkan verifikasi supplier

| Kode PO sumber | Kode supplier lama | Masalah |
|---|---|---|
| MKPO300424BERKA010002 | BERKA01 | Lebih dari satu supplier; ID supplier header kosong |
| NKPO051124BERKA010009 | BERKA01 | Lebih dari satu supplier; ID supplier header kosong |
| NKPO060225SUBUR010002 | SUBUR01 | Lebih dari satu supplier; ID supplier header kosong |
| NKPO170525BERKA010008 | BERKA01 | Lebih dari satu supplier; ID supplier header kosong |
| NKPO041125CHAMP010001 | CHAMP01 | Lebih dari satu supplier; ID supplier header kosong |

Seluruh PO/detail tersebut sudah tersimpan, termasuk kandidat supplier pada snapshot. Sistem menggunakan label supplier perlu verifikasi dan menahan penerimaan baru, bukan menentukan salah satu supplier tanpa bukti. Perbaiki identitas header di sumber berdasarkan dokumen pengadaan yang sah; sinkronisasi berikutnya akan memperbarui pemetaan. Data sumber tidak diubah untuk menebak identitas tersebut.

## Operasi dan batasan

Task `KarismaERP-PO-Sync` aktif setiap 5 menit pada akun Windows saat ini. Komputer, sesi akun, Apache, dan MySQL harus aktif. Mode layanan tanpa login memerlukan akun scheduler server. Sinkronisasi menangkap kondisi sumber yang teramati saat pemeriksaan, bukan seluruh edit sementara di antara dua interval. Konflik dengan penerimaan nyata tetap memerlukan pemeriksaan/revisi dokumen sesuai panduan pengguna.
