# Panduan Operasional KARISMA ERP: LPB sampai Penjualan dan Pembayaran

Panduan ini membantu pengguna menjalankan proses operasional dari penerimaan barang sampai pembayaran customer dan supplier. Langkah mengikuti alur aplikasi yang tersedia; nama menu dapat berbeda sesuai hak akses pengguna.

## Ringkasan Alur

```text
PO → Penerimaan fisik → LPB final → Verifikasi Purchasing / jurnal
                                      ↓
Master stok → Sales Order → SO Siap Loading → Plan & Loading / Checker
                                      ↓
                              Siap Faktur → Faktur → DO / Pengiriman
                                      ↓
                     Pembayaran customer / piutang

LPB final → (Retur Pembelian bila ada) → Pembayaran Supplier / pelunasan hutang
```

## Peran Utama

| Peran | Tanggung jawab dalam alur |
|---|---|
| Logistik / Admin LPB | Penerimaan fisik, lot, tanggal kedaluwarsa, gudang, dan pembuatan LPB. |
| Purchasing | Verifikasi invoice dan harga LPB, finalisasi LPB, serta verifikasi retur pembelian. |
| Checker Gudang | Memeriksa barang yang benar-benar dimuat ke armada. |
| Sales / Sales Counter | Membuat Sales Order dan mengajukan harga khusus sesuai kewenangan. |
| Admin Logistik | Menyusun rencana pengiriman, armada, pengemudi, dan urutan muat. |
| Admin SC | Membuat faktur dari SO yang lolos pemeriksaan loading dan mengelola DO. |
| Collection / Kasir / Keuangan | Mencatat pembayaran customer, memantau piutang, dan menangani BG. |
| Keuangan / Accounting | Membayar hutang supplier, memeriksa alokasi, jurnal, dan koreksi pembayaran. |

## 1. Penerimaan Barang dan LPB

LPB mencatat barang yang benar-benar diterima. Cocokkan barang dan kuantitas fisik dengan PO serta dokumen pengiriman supplier sebelum merekam penerimaan.

### 1.1 LPB dari PO

1. Login menggunakan akun Logistik atau Admin LPB.
2. Buka menu ICS/PO, umumnya melalui route [https://karismaerp.test/ics/icspo](https://karismaerp.test/ics/icspo).
3. Pilih PO yang barangnya datang, lalu buka detail PO ([https://karismaerp.test/ics/detail_po](https://karismaerp.test/ics/detail_po)).
4. Pada baris barang yang diterima, tambahkan draft penerimaan.
5. Isi kuantitas diterima, satuan, nomor lot/batch, tanggal kedaluwarsa, gudang, dan data surat jalan sesuai dokumen serta kondisi fisik.
6. Simpan draft. Ulangi untuk barang atau lot lain yang diterima.
7. Periksa ringkasan draft sementara. Jangan masukkan kuantitas yang tidak diterima; kuantitas harus mengikuti sisa PO dan validasi aplikasi.
8. Pastikan nomor LPB, tanggal, gudang, nomor surat jalan, jenis LPB, dan keterangan benar.
9. Simpan penerimaan untuk membentuk LPB final.
10. Buka detail LPB ([https://karismaerp.test/ics/detail_record_lpb](https://karismaerp.test/ics/detail_record_lpb)) atau laporan LPB untuk memastikan nomor dan rincian penerimaan sudah benar.

### 1.2 Verifikasi Purchasing dan finalisasi

1. Purchasing membuka detail LPB yang masih `UNPOST`.
2. Cocokkan supplier, PO, item, harga, invoice supplier, tanggal invoice, dan faktur pajak dengan dokumen sumber.
3. Isi atau perbarui nomor dan tanggal invoice/faktur pajak. Gunakan fitur pecah invoice jika satu LPB ditagih dengan beberapa invoice.
4. Periksa kembali harga dan data pajak. Bila harga invoice berbeda dari LPB yang sudah berjalan, gunakan proses Adjustment LPB yang tersedia, bukan mengubah stok atau harga langsung.
5. Klik **Rekam** untuk memfinalisasi LPB. Setelah berhasil, LPB berubah menjadi `POST` dan detail tidak lagi diedit melalui form biasa.
6. Accounting memeriksa jurnal pembelian otomatis di menu Jurnal / Jurnal Pembelian. Cocokkan referensi LPB, supplier, nilai, dan keseimbangan debit-kredit.

> Jika penerimaan tidak memiliki PO, gunakan LPB Manual hanya jika proses bisnis dan hak akses mengizinkan. LPB Manual berdampak langsung pada stok dan perlu ketelitian setara LPB dari PO.

## 2. Membuat Sales Order (SO)

1. Sales atau Sales Counter membuka menu **Sales Order → Buat SO**.
2. Pilih customer/kios, alamat tujuan, salesman, dan metode pembayaran/tempo sesuai kesepakatan.
3. Tambahkan barang. Pilih gudang serta lot/batch yang sesuai; periksa stok tersedia dan tanggal kedaluwarsa.
4. Periksa jumlah pesanan, harga, diskon, rute, plafon, dan peringatan piutang jatuh tempo.
5. Jika sistem meminta persetujuan harga khusus atau dispensasi overdue, ikuti workflow persetujuan sebelum melanjutkan.
6. Simpan sebagai draft untuk pemeriksaan, lalu klik **Rekam SO** setelah data benar.
7. Pastikan SO muncul di daftar dengan status `Open`. Pada status ini stok dapat dialokasikan untuk pesanan.

### Mengelompokkan SO untuk pengiriman

1. Koordinator membuka **SO Lobby** atau daftar SO per rute.
2. Tinjau customer, barang, jumlah, rute, tonase, dan kubikasi.
3. Pilih SO yang siap dijadwalkan dan gunakan aksi **Siap Loading**.
4. Pastikan SO muncul pada antrian loading/checker yang sesuai.

## 3. Plan Pengiriman dan Loading

### 3.1 Plan oleh Admin Logistik

1. Buka halaman Logistik / Plan Pengiriman dan pilih daftar SO berstatus **Siap Loading**.
2. Kelompokkan pesanan berdasarkan rute dan tanggal pengiriman.
3. Buat plan dengan tanggal, jenis ekspedisi, armada/nomor polisi, pengemudi, serta data pendamping yang diminta aplikasi.
4. Atur urutan muat. Susun barang dengan mempertimbangkan urutan pemberhentian agar barang tujuan pertama mudah diturunkan.
5. Simpan plan dan pastikan semua SO yang dipilih terhubung ke rencana pengiriman yang benar.

### 3.2 Pemeriksaan oleh Checker Gudang

1. Checker membuka antrian loading sesuai rute/armada.
2. Cocokkan setiap item dengan barang fisik, jumlah, batch, dan tujuan SO.
3. Catat item sebagai dimuat atau tidak dimuat sesuai keadaan fisik. Jika terjadi kekurangan atau kerusakan, catat jumlah yang tidak terkirim melalui kolom/status yang disediakan.
4. Jangan menandai selesai sebelum semua baris memiliki hasil pemeriksaan.
5. Setelah pemeriksaan lengkap, klik **Selesai Loading**.
6. Pastikan SO berpindah ke status **Siap Faktur**. Jika proses belum lengkap atau terjadi kesalahan, hubungi Admin Logistik/Supervisor untuk koreksi melalui workflow aplikasi.

## 4. Pembuatan Faktur dan DO

1. Admin SC membuka daftar **SO Siap Faktur**.
2. Pilih SO dan periksa kembali customer, barang yang lolos loading, kuantitas, harga, pajak, dan metode pembayaran.
3. Pilih item serta jumlah yang akan diterbitkan pada faktur. Jangan melebihi jumlah yang sudah diverifikasi checker.
4. Tentukan jenis/kode faktur dan tanggal jatuh tempo sesuai aturan transaksi dan customer.
5. Simpan/terbitkan faktur. Catat nomor faktur yang diberikan aplikasi.
6. Bila transaksi menggunakan Faktur Z dan perlu dialokasikan ke beberapa kios, lakukan proses pecah faktur sesuai prosedur khusus Faktur Z.
7. Buat dan cetak Delivery Order (DO)/surat jalan dari transaksi yang sudah siap dikirim.
8. Serahkan dokumen kepada pengiriman. Setelah pengiriman, simpan bukti serah terima sesuai prosedur perusahaan.
9. Pastikan status pengiriman/DO diperbarui. Piutang customer dipantau dari faktur yang sudah menyelesaikan proses DO.

## 5. Pembayaran Customer

### 5.1 Mencatat penerimaan

1. Collection atau Kasir membuka **Keuangan → Pembayaran Customer** dan mencari customer/faktur.
2. Cocokkan nomor faktur, customer, sisa piutang, serta histori pembayaran.
3. Pilih faktur yang akan dibayar dan masukkan tanggal, metode, nominal, diskon (bila disetujui), akun kas/bank, serta keterangan/bukti sesuai layar.
4. Pastikan jumlah pembayaran dan diskon tidak melampaui sisa piutang.
5. Untuk pembayaran tunai/transfer, periksa akun kas/bank dan bukti penerimaan sebelum menyimpan/posting.
6. Untuk pembayaran menggunakan saldo retur, pastikan saldo retur customer yang dapat digunakan mencukupi.
7. Simpan/posting, lalu periksa histori pembayaran dan sisa piutang yang diperbarui.

### 5.2 Bilyet Giro (BG)

1. Pilih metode BG dan isi nomor serta tanggal estimasi pencairan sesuai bilyet.
2. Simpan penerimaan BG dan pastikan statusnya **Pending**.
3. BG pending belum mengurangi piutang yang dianggap sudah dibayar. Pantau BG pada daftar pembayaran yang akan jatuh tempo.
4. Setelah dana benar-benar masuk bank, buka transaksi BG dan lakukan aksi **Cair** sesuai prosedur.
5. Pastikan status berubah menjadi **Cair**, jumlah masuk ke pembayaran efektif, dan sisa piutang berkurang.
6. Jangan menandai BG cair hanya berdasarkan tanggal estimasi; verifikasi mutasi/rekening bank terlebih dahulu.

## 6. Retur Penjualan dan Nota Retur

Retur penjualan dimulai dari pengajuan **SPR (Surat Permohonan Retur)**, dilanjutkan persetujuan, pemeriksaan barang kembali, pembuatan Nota Retur, dan penyelesaian saldo customer. Hak untuk melihat atau memproses setiap tahap mengikuti peran pengguna.

### 6.1 Pengajuan SPR oleh Sales / Sales Counter

1. Buka menu Retur Penjualan / SPR ([https://karismaerp.test/retur_penjualan](https://karismaerp.test/retur_penjualan)).
2. Buat pengajuan baru dan pilih customer serta faktur asal.
3. Isi tipe dan alasan retur sesuai kondisi. Masukkan barang, jumlah, batch/lot, tanggal kedaluwarsa, serta keterangan dengan mengacu pada faktur dan kondisi barang.
4. Periksa kembali rincian dan lampiran/bukti yang diminta pada form.
5. Simpan dan ajukan SPR agar masuk ke antrean pemeriksaan.

### 6.2 Pemeriksaan dan persetujuan SPR

SPR diproses bertahap sesuai antrean yang ditampilkan aplikasi:

1. Koordinator / Manager SC memeriksa kelengkapan alasan dan data pengajuan.
2. Untuk pengajuan komoditas Jagung, Kadep Unit Bisnis (Kadep UB) melakukan pemeriksaan tambahan sesuai antrean.
3. Admin Penjualan / Admin Retur memeriksa dokumen dan rincian barang.
4. Kadep SC menyetujui pengajuan pada tingkat departemen.
5. Jika disetujui, status SPR menjadi `disetujui_kadep` dan dapat diproses Admin LPB/ADMLPB menjadi Nota Retur. Jika ditolak, periksa catatan penolakan dan lakukan perbaikan melalui form yang tersedia.

### 6.3 Penerimaan fisik dan pembuatan Nota Retur

1. Admin LPB membuka antrean SPR yang sudah disetujui Kadep.
2. Cocokkan barang yang dikembalikan dengan SPR, faktur asal, jumlah, batch/lot, dan tanggal kedaluwarsa.
3. Pilih gudang penerimaan retur yang sesuai. Untuk retur konsinyasi, sistem menggunakan gudang konsinyasi.
4. Buat dan simpan Nota Retur berdasarkan barang yang benar-benar diterima.
5. Jika jumlah, batch, atau tanggal kedaluwarsa berbeda dari SPR, selesaikan pengajuan adjustment dan dapatkan persetujuan yang diminta aplikasi sebelum merekam perbedaan.
6. Pastikan Nota Retur tampil pada daftar/detail Retur Penjualan: [https://karismaerp.test/retur_penjualan/retur](https://karismaerp.test/retur_penjualan/retur).

### 6.4 Approval Nota Retur

1. Admin Retur memverifikasi Nota Retur dan hasil pemeriksaan fisik.
2. Setelah lolos verifikasi, dokumen mengikuti approval berjenjang sesuai status dan role yang ditampilkan aplikasi: Manager Account, Manager SC, Kadep UB jika diperlukan, Manager SE, Kadep SC, Direktur Operasional, lalu Direktur Utama jika tahap tersebut diminta.
3. Setiap pemberi persetujuan memeriksa nilai, barang, customer, alasan, dan catatan tahap sebelumnya sebelum memilih setuju atau tolak.
4. Setelah persetujuan akhir, pastikan status retur dan nilai saldo retur sudah diperbarui. Untuk tipe retur pengganti barang, servis, konsinyasi, atau revisi, saldo refund/jurnal dapat berbeda dari retur biasa.

### 6.5 Penyelesaian oleh Collection dan Kasir

**Potong piutang melalui Collection**

1. Collection membuka antrean retur yang menunggu penanganan pada halaman Retur Penjualan.
2. Cocokkan customer dan saldo retur yang tersedia dengan faktur customer yang masih memiliki sisa piutang.
3. Pilih faktur dan tentukan nominal potongan. Nominal tidak boleh melebihi sisa piutang maupun saldo retur customer yang tersedia.
4. Simpan instruksi potong. Dokumen diteruskan ke antrean Kasir/Keuangan untuk eksekusi; instruksi Collection sendiri belum berarti uang telah dibayarkan.
5. Kasir memeriksa instruksi, nominal, faktur, dan bukti pendukung, lalu menyelesaikan transaksi melalui form Kasir.

**Pengembalian dana**

1. Jika penyelesaian yang disetujui adalah pengembalian uang, Collection meneruskan retur sesuai alur yang tersedia.
2. Kasir memeriksa penerima, nominal, metode, dan persetujuan sebelum melakukan pembayaran/refund.
3. Rekam penyelesaian di aplikasi dan periksa bahwa status retur menjadi selesai serta histori/audit trail tercatat.

Jangan menganggap status persetujuan sebagai bukti bahwa uang sudah ditransfer. Cocokkan penyelesaian Kasir dengan bukti kas/bank.

### 6.6 Riwayat dan dokumen

- Daftar Retur Penjualan: [https://karismaerp.test/retur_penjualan/retur](https://karismaerp.test/retur_penjualan/retur).
- Riwayat Retur Penjualan: [https://karismaerp.test/retur_penjualan/retur/history](https://karismaerp.test/retur_penjualan/retur/history).
- Buka detail nomor retur untuk melihat status, rincian barang, persetujuan, catatan, dan histori.
- Cetak dokumen dari halaman detail bila diperlukan dan pastikan nomor SPR serta Nota Retur cocok.

## 7. Retur Pembelian

Retur pembelian dibuat dari LPB final. Proses ini merekam barang yang keluar kembali ke supplier serta dampaknya terhadap stok dan hutang.

1. Buka **ICS → Retur Pembelian** ([https://karismaerp.test/ics/retur/pembelian](https://karismaerp.test/ics/retur/pembelian)).
2. Cari supplier, PO, atau nomor LPB, kemudian pilih LPB final yang menjadi sumber barang.
3. Periksa item, batch, tanggal kedaluwarsa, kuantitas LPB, retur sebelumnya, stok fisik, dan harga.
4. Isi kuantitas retur pada item yang benar-benar dikembalikan. Isi alasan item dan alasan retur.
5. Pilih jenis penyelesaian sesuai kesepakatan supplier dan pilihan yang tersedia. Untuk **Potong Hutang**, retur menjadi nilai yang dapat dialokasikan ke hutang supplier.
6. Klik **Buat Draft Retur**, tinjau kembali seluruh item, lalu **Submit**.
7. Purchasing melakukan verifikasi dokumen, kuantitas, harga, supplier, dan jenis penyelesaian.
8. Accounting memeriksa dampak nilai hutang, pajak, akun, dan jurnal.
9. Setelah verifikasi lengkap (`ACCOUNTING_VERIFIED`), petugas berwenang melakukan **Post**.
10. Pastikan retur berstatus `POSTED`, stok/ledger berkurang sesuai kuantitas, dan jurnal retur tersedia.

Jika dokumen posted harus dibatalkan, gunakan **Void** dengan alasan dan kewenangan yang sesuai. Sistem mempertahankan audit trail serta membuat pembalik; jangan menghapus data atau membetulkannya langsung di database.

## 8. Pembayaran Supplier

Pembayaran hutang supplier bersumber dari dokumen hutang LPB yang sudah final dan tercatat di jurnal.

1. Keuangan membuka **Keuangan → Pembayaran Supplier** ([https://karismaerp.test/keuangan/pembayaran-supplier](https://karismaerp.test/keuangan/pembayaran-supplier)).
2. Pilih supplier dan buka detail hutangnya.
3. Periksa dokumen terbuka: LPB/invoice, nilai hutang, pembayaran sebelumnya, retur yang sudah diposting, dan sisa hutang.
4. Pilih dokumen yang akan dibayar. Bila memakai retur **Potong Hutang**, gunakan aksi **Potong Hutang Retur** dan alokasikan nilai retur ke dokumen hutang sesuai pasangan dokumen.
5. Pada pembayaran kas/bank, isi tanggal dan nomor pembayaran (atau gunakan nomor otomatis), pilih akun kas/bank, nominal, dan alokasi per dokumen.
6. Pastikan total pembayaran sama dengan total alokasi dan setiap alokasi tidak melebihi sisa hutang dokumen.
7. Klik **Posting Pembayaran**.
8. Periksa hasil di histori pembayaran supplier dan pastikan status `POSTED`, nominal, alokasi, serta jurnal sesuai.

## 9. Koreksi atau Pembatalan Pembayaran (“Retur Pembayaran”)

Di aplikasi, koreksi pembayaran dijalankan melalui **Unpost** untuk pembayaran customer atau **Void** untuk pembayaran supplier. Ini berbeda dari retur pembelian: retur barang harus dibuat sebagai dokumen retur tersendiri. Pembayaran yang sudah diposting tidak dihapus langsung.

### 9.1 Pembayaran customer yang salah

1. Buka detail customer/faktur dan temukan baris pembayaran yang salah.
2. Periksa status transaksi dan jurnal terkait.
3. Gunakan aksi **Unpost Pembayaran** hanya jika pembayaran memang perlu dikeluarkan dari perhitungan piutang/jurnal. Isi alasan koreksi bila diminta.
4. Setelah unpost, pastikan pembayaran berstatus `UNPOST`, jurnal terkait tidak lagi posted, dan sisa piutang kembali bertambah.
5. Jika data perlu diperbaiki, buka draft/unposted melalui halaman pembayaran, koreksi informasi, lalu posting ulang sesuai bukti yang benar.
6. Untuk uang yang benar-benar dikembalikan kepada customer, ikuti proses kas/refund yang disetujui perusahaan; unpost hanya membalik pencatatan sistem dan tidak dengan sendirinya memindahkan uang.

### 9.2 Pembayaran supplier yang salah

1. Buka histori pembayaran supplier ([https://karismaerp.test/keuangan/pembayaran-supplier/history](https://karismaerp.test/keuangan/pembayaran-supplier/history)).
2. Temukan pembayaran `POSTED`, cocokkan supplier, nominal, alokasi, akun, dan jurnal.
3. Klik **Void**, masukkan alasan, dan konfirmasi sesuai kewenangan.
4. Pastikan status menjadi `VOID`, jurnal reversal tercatat, dan outstanding hutang kembali dihitung dengan benar.
5. Buat pembayaran pengganti hanya setelah nominal, akun, dan alokasi sudah diverifikasi.

### 9.3 Prinsip koreksi

- Simpan bukti awal dan alasan koreksi.
- Pastikan pembayaran benar-benar salah atau ada instruksi refund yang sah sebelum membalik transaksi.
- Verifikasi dampak pada piutang/hutang, saldo kas/bank, BG, saldo retur, dan jurnal setelah koreksi.
- Jika status atau dampak tidak sesuai, hentikan transaksi lanjutan dan hubungi Keuangan/Accounting serta administrator aplikasi.

## Pemeriksaan Penutup Harian

- LPB yang diterima fisik sudah tercatat dengan gudang, jumlah, lot, dan tanggal kedaluwarsa yang benar.
- LPB final dan jurnal pembeliannya dapat ditelusuri ke invoice supplier.
- SO yang selesai loading sudah sesuai pemeriksaan checker sebelum dibuatkan faktur.
- Faktur, DO, dan bukti serah terima merujuk pada customer serta kuantitas yang benar.
- SPR, pemeriksaan fisik, Nota Retur Penjualan, persetujuan, dan penyelesaian Collection/Kasir dapat ditelusuri.
- Pembayaran customer telah dicocokkan dengan bukti kas/bank; BG pending dipisahkan dari BG cair.
- Retur pembelian telah mendapat verifikasi sebelum diposting.
- Pembayaran supplier cocok antara total pembayaran dan alokasi dokumen.
- Unpost, void, atau refund memiliki alasan, bukti, dan audit trail.

## Dokumen Acuan

- `docs/purchasing/penggunaan-lpb-terpadu-per-user-20260723.md`
- `docs/sales/panduan-alur-operasional-sales-order-dan-katalog-modul-karismaerp.md`
- `docs/sales/penggunaan-alur-sales-order-hingga-faktur-dan-logistik-20260731.md`
- `docs/sales/panduan-alur-operasional-sales-order-dan-katalog-modul-karismaerp.md` (bagian SPR dan Retur Penjualan)
- `docs/keuangan/alur-penggunaan-pembayaran-hutang-supplier-20260728.md`
- `docs/keuangan/penggunaan-pembayaran-hutang-supplier-20260728.md`
- `docs/retur-pembelian/penggunaan-retur-pembelian-lpb-final-20260722.md`
- `docs/retur-pembelian/penggunaan-retur-pembelian-potong-hutang-20260820.md`
- `docs/keuangan/penggunaan-unpost-dan-print-pembayaran-faktur-customer-20260902.md`
