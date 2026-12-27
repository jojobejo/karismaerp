# Analisa Cutover Zahir ke KARISMA ERP untuk Tahun 2027

## Tujuan dan tanggal cutover

KARISMA ERP mulai menjadi sistem pencatatan transaksi pada 1 Januari 2027. Data saldo pembuka diambil setelah transaksi Zahir ditutup per 31 Desember 2026. Data historis Zahir tetap disimpan sebagai arsip/read-only; yang dimigrasikan ke ERP adalah master aktif, saldo akhir, dan dokumen open yang masih perlu ditagih, dibayar, atau diselesaikan.

Karena tanggal saat persiapan masih sebelum akhir tahun, lakukan migrasi percobaan memakai snapshot terbaru. Ekstrak final dan selisih transaksi hanya diambil setelah cut-off 31 Desember disetujui.

## Data minimum dari Zahir

| Kelompok | Data yang diekstrak | Tujuan di KARISMA ERP |
| --- | --- | --- |
| Neraca saldo | Saldo setiap akun neraca per 31-12-2026, debit/kredit dan mata uang | `tbkeu_saldo_awal_akun`, kemudian jurnal `OPENING_BALANCE` |
| Piutang customer | Setiap invoice yang belum lunas: nomor, customer, tanggal, jatuh tempo, nilai invoice, sisa, pembayaran/retur/potongan, salesman | Subledger faktur agar pembayaran dan aging dapat dilakukan per invoice |
| Hutang supplier | Setiap invoice supplier yang belum lunas: supplier, nomor, tanggal, jatuh tempo, nilai invoice, sisa, pembayaran, retur/debit note, pajak | Subledger hutang per supplier dan nomor dokumen agar pembayaran dapat dialokasikan |
| Persediaan | Barang, gudang/lokasi, lot, expired, satuan, qty fisik, HPP satuan, nilai stok, qty hold/reservasi | `tberp_stock_batch` dan `tberp_stock_ledger`; nilai total harus sama dengan akun persediaan |
| Kas dan bank | Saldo buku dan saldo rekening yang sudah direkonsiliasi; cek/giro keluar dan deposit dalam perjalanan | Saldo akun kas/bank ditambah daftar item rekonsiliasi yang masih outstanding |
| Aktiva tetap | Kode aset, biaya perolehan, tanggal perolehan, akumulasi penyusutan, nilai buku, umur sisa, metode dan jadwal penyusutan | Saldo GL dan register aset; jangan hanya memindahkan angka neto jika modul aset akan dipakai |
| Pajak dan kewajiban | PPN masukan/keluaran, PPh, utang gaji, pinjaman, bunga, biaya masih harus dibayar, uang muka dan deposit | Saldo akun neraca beserta rincian yang masih perlu dilunasi/dilaporkan |
| Dokumen operasional open | PO belum diterima, penerimaan belum ditagih, SO belum dikirim/faktur, barang dalam perjalanan, retur dan konsinyasi yang belum selesai | Dokumen open yang memang akan diteruskan prosesnya di KARISMA; jangan dibuat ulang sebagai transaksi baru |

## Temuan pada implementasi saat ini

1. **Saldo awal GL tersedia.** Controller `C_Accounting` menyediakan input per akun dan layanan `Accounting_service` memeriksa bahwa debit sama dengan kredit sebelum membuat jurnal `OPENING_BALANCE`. Fitur ini hanya menerima akun, tanggal, debit/kredit, dan keterangan. Fitur ini belum membawa identitas invoice/customer/supplier untuk subledger.
2. **Piutang perlu dimigrasikan per faktur.** Laporan piutang lama membaca faktur dari `tbso_faktur_penjualan` dengan status `selesai` atau `selesai_do`, nilai dari jumlah detail `tbso_faktur_detail`, dan pembayaran dari `tbkeu_pembayaran_faktur`. Karena itu, angka sisa piutang total saja tidak cukup untuk collection dan aging.
3. **Hutang supplier dihitung dari jurnal detail.** `M_PembayaranSupplier` membentuk dokumen hutang dari jurnal posted pada akun kontrol HUTANG, dikelompokkan menurut `id_supplier` dan `nomor_dokumen`. UI saldo awal GL yang sekarang tidak menyediakan kedua field tersebut. Diperlukan jalur import saldo awal hutang per invoice yang membuat subledger dan jurnal secara konsisten.
4. **Import saldo awal stok sudah pernah dibuat sebagai skrip CLI, tetapi belum siap dipakai pada konfigurasi database aktif sekarang.** `scripts/import_saldo_awal_stock.php` menulis `SALDO_AWAL` ke batch dan ledger, namun nama database dan koneksinya masih di-hardcode ke `kiucoid_karismaerp_local`; konfigurasi aplikasi yang saya periksa saat analisa menunjuk ke `u676129830_kiuaccdev`. Skrip juga mensyaratkan file dengan format ekspor sembilan kolom dari `tberp_stock_batch`, bukan format laporan Zahir, serta hanya mengimpor kuantitas/reservasi, bukan valuasi HPP per lot. Skrip itu perlu diubah dan diuji pada salinan database sebelum dipakai.
5. **Saldo kuantitas stok perlu dibawa bersama nilai pembukanya.** Mode impor saldo awal pada halaman `/stock` kini menerima kuantitas dan nilai persediaan per barang/gudang/lot, mencatat nilai satuan dan total pada batch serta ledger `SALDO_AWAL`, lalu menjadi transaksi awal pada kartu stok dan kalkulasi HPP penjualan moving average. `tb_barang_hpp_average` tetap bukan sumber saldo pembuka karena tidak spesifik gudang/lot.
6. **Belum ada modul import saldo awal Zahir yang terpadu.** Route/fungsi yang ditemukan mencakup input saldo awal GL, import stok terpisah, dan importer domain lain seperti LPB; belum ada halaman/batch staging untuk satu set file GL, AR, AP, stok, mapping, preview, dan rekonsiliasi.
7. **Dokumentasi saldo awal lama berisi contoh yang tidak cocok dengan skema berjalan.** Contoh status faktur `POSTED`, kolom `total_tagihan` pada header faktur penjualan, dan tabel `tbkeu_saldo_awal_ap` tidak boleh langsung dijalankan. Status dan kolom itu tidak sesuai struktur/runtime yang ditemukan; desain import harus mengikuti skema aktual.

## Aturan agar tidak terjadi hitung ganda

- Saldo AR per GL harus sama dengan jumlah outstanding invoice AR yang dimigrasikan.
- Saldo AP per GL harus sama dengan jumlah outstanding invoice AP yang dimigrasikan.
- Saldo akun persediaan harus sama dengan jumlah nilai stok per barang/gudang/lot.
- Rincian AR/AP/stok adalah subledger, bukan tambahan di luar saldo GL. Bentuk jurnal pembuka satu kali dengan total kontrol yang sama.
- Jangan mengimpor invoice yang sudah lunas sebagai open. Jangan membawa transaksi penjualan/pembelian lama yang selesai ke transaksi baru 2027 kecuali diperlukan khusus untuk arsip/comparative reporting.
- Untuk laba rugi, gunakan hasil tutup buku 2026 dan saldo laba ditahan/modal sesuai keputusan Finance. Jangan menggandakan pendapatan dan beban 2026 sebagai saldo awal 2027.

## Tahapan cutover yang disarankan

1. **Validasi master dan mapping:** cocokkan kode barang, supplier, customer, gudang, rute, driver, satuan, akun COA, pajak, salesman, dan term pembayaran. Simpan crosswalk kode Zahir ke ID KARISMA.
2. **Ekstrak percobaan:** ambil neraca saldo, AR/AP aging detail, valuasi stok, kas/bank, aset tetap, pajak, dan dokumen open dari snapshot terbaru. Bersihkan duplikat dan akun/partner/barang yang tidak termapping.
3. **Bangun import saldo pembuka:** sediakan template staging, preview error, validasi duplikasi, dan apply idempotent untuk GL, AR invoice, AP invoice, serta stok per lot. Data detail dan jurnal pembuka harus terbentuk dalam satu proses yang dapat direkonsiliasi.
4. **Rekonsiliasi:** bandingkan neraca saldo, AR, AP, nilai stok, kas/bank, pajak dan aset tetap dengan Zahir per cut-off. Selisih tidak boleh ditutup dengan akun suspense tanpa alasan dan persetujuan Finance.
5. **Final cutover:** hentikan input di Zahir, ambil snapshot akhir 31-12-2026, apply delta dari simulasi, verifikasi lagi, lalu mulai transaksi KARISMA pada 01-01-2027.
6. **UAT transaksi lanjutan:** uji pelunasan satu invoice opening AR, pembayaran satu invoice opening AP, penerimaan/penjualan barang opening stock, retur, dan rekonsiliasi bank. Pastikan jurnal dan saldo dokumen berkurang tepat satu kali.

## Berkas sumber Zahir yang perlu diminta

- Neraca saldo per 31 Desember 2026.
- Daftar rincian invoice piutang belum lunas per customer.
- Daftar rincian invoice hutang belum lunas per supplier.
- Stok akhir per gudang, lot, tanggal expired, qty dan HPP/nilai.
- Rekonsiliasi rekening bank dan daftar cek/giro/deposit outstanding.
- Daftar aktiva tetap dan penyusutannya.
- Daftar saldo pajak, pinjaman, uang muka/deposit, akrual, dan kewajiban lain.
- Daftar PO/SO/penerimaan/pengiriman/retur/konsinyasi yang belum selesai.
- Ekspor master COA dan mapping kode partner/barang/gudang jika belum identik.

## Rancangan proses import lintas database

Firebird dan MySQL tidak perlu mempunyai nama tabel atau header kolom yang sama. Jangan mengimpor tabel Firebird mentah ke tabel produksi KARISMA. Gunakan file ekspor laporan Zahir sebagai kontrak data, lalu petakan kode bisnis Zahir ke master KARISMA.

Alur yang disarankan:

```text
Laporan / ekspor Zahir
        -> CSV/XLSX per domain
        -> staging KARISMA (data mentah + hasil validasi)
        -> preview: cocok, tidak cocok, duplikat, selisih
        -> persetujuan Finance
        -> apply ke subledger + jurnal pembuka
        -> rekonsiliasi dengan laporan cut-off Zahir
```

File dari Zahir memakai kode sumber, bukan primary key database. Importer mencari ID KARISMA lewat crosswalk; baris yang belum terpetakan masuk daftar error dan tidak boleh ditebak otomatis.

### Format pertukaran yang disarankan

| File | Header minimal |
| --- | --- |
| `mapping_master.csv` | `jenis_master,kode_zahir,kode_karisma,nama_zahir,nama_karisma,status_mapping` |
| `opening_gl.csv` | `kode_akun_zahir,tanggal_saldo,debit,kredit,mata_uang,keterangan` |
| `opening_ar.csv` | `no_faktur_zahir,kode_customer_zahir,tanggal_faktur,jatuh_tempo,nilai_faktur,pembayaran_cutoff,retur_potongan,sisa_piutang,mata_uang` |
| `opening_ap.csv` | `no_invoice_zahir,kode_supplier_zahir,tanggal_invoice,jatuh_tempo,nilai_invoice,pembayaran_cutoff,retur_potongan,pajak,sisa_hutang,mata_uang` |
| `opening_stock.csv` | `kode_barang_zahir,kode_barang_karisma,kode_gudang_zahir,kode_gudang_karisma,no_lot,expired,satuan,qty,hpp_satuan,nilai_stok` |
| `open_documents.csv` | `jenis_dokumen,no_dokumen_zahir,kode_partner_zahir,tanggal,status_cutoff,nilai_sisa,referensi` |

Header final harus disesuaikan dengan laporan/ekspor yang benar-benar dapat dibuat dari instalasi Zahir. CSV harus menetapkan format tanggal `YYYY-MM-DD`, aturan pemisah desimal, encoding UTF-8, mata uang, dan arti kolom nilai. Jangan memakai satu file campuran untuk semua domain.

### Perilaku importer yang perlu dibangun

- Simpan file, hash file, batch, sheet/baris sumber, kode sumber dan raw row ke staging; jangan langsung menulis ke tabel transaksi.
- Tampilkan ringkasan sebelum apply: jumlah baris, total nominal/qty, jumlah kode tak dikenal, duplikat, dan selisih kontrol.
- Tolak apply bila kode master tidak termapping, invoice ganda, tanggal/nilai tidak valid, stok negatif tanpa persetujuan, invoice sisa tidak sama dengan perhitungan, atau neraca saldo tidak balance.
- Terapkan per batch dengan kunci idempotensi yang menyimpan `source_system`, jenis data, dan referensi sumber. Mengunggah file yang sama lagi tidak boleh menggandakan saldo.
- Simpan laporan hasil apply dan log error per baris. Koreksi file harus menghasilkan batch baru; jangan mengedit hasil posting secara langsung.
- Pisahkan batch uji dan batch final. Batch final memakai snapshot 31-12-2026 setelah Zahir dibekukan.

### Aturan pemetaan tiap domain

- **GL:** map kode akun Zahir ke akun posting KARISMA; akun header tidak menerima saldo. Validasi total debit = kredit dan semua akun memiliki klasifikasi serta saldo normal.
- **AR:** map kode customer dan referensi faktur. Hitung ulang `sisa = nilai faktur - pembayaran - retur/potongan` sesuai definisi laporan Zahir, lalu pastikan sama dengan sisa yang diekspor. Invoice opening harus dapat ditagih tanpa menjalankan ulang goods issue/HPP.
- **AP:** map supplier dan nomor invoice. Rincian per invoice harus muncul pada daftar outstanding pembayaran supplier dan jumlahnya sama dengan akun kontrol hutang GL. Jangan membuat LPB/penerimaan barang palsu untuk membentuk hutang karena itu dapat menambah stok.
- **Stok:** map kode barang/gudang, normalisasi satuan dan tanggal expired, lalu rekonsiliasi qty dan nilai per item. Posting sebagai saldo awal, bukan pembelian baru.
- **HPP:** sepakati metode per barang. Untuk moving average, sumber perhitungan harus membawa qty awal dan nilai awal per gudang (atau dimensi yang disetujui), lalu menggabungkannya dengan penerimaan dan pengeluaran sesudah cut-off. Untuk FIFO/LIFO, simpan layer biaya per batch dengan qty tersisa dan biaya satuan. Nilai akun persediaan GL harus sama dengan jumlah nilai saldo stok. HPP pembuka tetap menjadi aset persediaan; HPP dibebankan saat barang terjual.
- **Kas/bank dan aset tetap:** saldo GL saja cukup untuk neraca, tetapi daftar item bank outstanding dan register aset diperlukan bila operasional rekonsiliasi/penyusutan akan dipakai di KARISMA.

Mode saldo awal kini tersedia pada halaman `/stock` dengan upload, preview, validasi master barang/gudang, tanggal cut-off, dan posting transaksional. Format CSV: `kd_barang,gudang_id,no_lot,expired_date,qty_on_hand,nilai_persediaan`. Nilai persediaan adalah nilai total baris; HPP satuan dihitung dari nilai dibagi qty. Terapkan hanya ketika tabel batch dan ledger kosong, sesudah cut-over, dan sebelum transaksi baru dibuat. Cocokkan total nilai impor dengan saldo akun persediaan pada jurnal pembukaan.

Kolom `unit_cost` dan `inventory_value` pada `tberp_stock_batch` serta `tberp_stock_ledger` ditambahkan otomatis oleh library `Stock_cost_schema` saat halaman stok/kartu stok atau model HPP dipanggil. Pada batch, nilai tersebut adalah nilai biaya pembuka yang ikut tersimpan bersama snapshot batch; kolom itu belum menjadi saldo nilai berjalan yang diperbarui oleh setiap mutasi. Ledger `SALDO_AWAL` menyimpan jejak nilai pembuka yang tidak diubah. Pergerakan penerimaan LPB dan pengeluaran faktur reguler juga menyimpan biaya dan nilai pada ledger, ditautkan melalui `source_detail_id`. HPP jurnal dihitung ulang sampai tanggal faktur dari nilai pembuka persis, LPB, retur, faktur, dan penyesuaian stok POSTED; snapshot HPP hasil posting disimpan kembali pada detail faktur dan ledger OUT. Jika HPP barang persediaan tidak dapat dihitung pada tanggal faktur, posting ditolak agar tidak membuat jurnal HPP nol atau memakai snapshot lama. Transaksi LPB memakai harga satuan pada detail LPB dengan fallback harga PO yang sama seperti jurnal pembelian, sedangkan penyesuaian qty tanpa harga mempertahankan average yang berlaku. Impor saldo awal yang memiliki baris invalid ditolak seluruhnya saat apply; preview tidak menulis data. Referensi impor dicatat sebagai `OPENING_BALANCE` dan saldo diletakkan pada tanggal cut-off pukul 23:59:59 agar masuk sebagai saldo awal periode berikutnya.

## Keputusan yang perlu disepakati Finance

- Apakah transaksi open dipertahankan dengan nomor dan tanggal asli atau diberi prefix migrasi tanpa mengubah referensi asal.
- Dasar valuasi stok: HPP Zahir, moving average, atau FIFO, termasuk perlakuan barang konsinyasi dan stok rusak/hold.
- Perlakuan uang muka customer/supplier, pembayaran lebih, giro belum cair, dan retur yang belum dipotong.
- Apakah saldo P&L 2026 ditutup ke laba ditahan sebelum saldo awal 2027 dibuat.
- Akun kontrol dan toleransi pembulatan yang disetujui untuk rekonsiliasi.
