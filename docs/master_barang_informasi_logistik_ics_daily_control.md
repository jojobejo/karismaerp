# Informasi Logistik (Master Barang) & Aturan Perhitungan ICS Daily Control

## Ringkasan
- Penambahan tab baru **Informasi Logistik** pada halaman Master Barang (`master_barang` / `purchase/listBarang`).
- Field **Kategori Logistik** (`kategori_logistik`) disimpan di tabel `tbpo_barang` dengan 3 opsi checklist button (pilih salah satu):
  1. **Benih** (`BENIH`)
  2. **Obat Tanpa Lot** (`OBAT_TANPA_LOT`)
  3. **Obat Dengan Lot** (`OBAT_DENGAN_LOT`)
- Terintegrasi langsung dengan modul **ICS Daily Control** (`ics/dailycontrol`) untuk:
  - **Aturan perhitungan Qty (Stock Buku & Qty Transaksi)**
  - **Filter sajian data** berdasarkan kategori logistik.

## Skema Database
| Tabel | Kolom | Tipe | Nilai |
|---|---|---|---|
| `tbpo_barang` | `kategori_logistik` | `VARCHAR(30)` | `''`, `BENIH`, `OBAT_TANPA_LOT`, `OBAT_DENGAN_LOT` |
| `tb_ics_daily_stock` | `kategori_logistik` | `VARCHAR(30)` | `''`, `BENIH`, `OBAT_TANPA_LOT`, `OBAT_DENGAN_LOT` |

- **Auto-migrasi**: `M_LaporanPurchasing::ensure_schema()` & `M_IcsDailyControl::ensure_schema()`.
- **Migrasi SQL manual**: [2026_12_03_tbpo_barang_informasi_logistik.sql](file:///Applications/XAMPP/xamppfiles/htdocs/karismaerp/db/migrations/2026_12_03_tbpo_barang_informasi_logistik.sql)
- **Dummy data SQL (seluruh master barang)**: [2026_12_03_seed_dummy_kategori_logistik_master_barang.sql](file:///Applications/XAMPP/xamppfiles/htdocs/karismaerp/db/migrations/2026_12_03_seed_dummy_kategori_logistik_master_barang.sql)

## Aturan Hak Akses (Master Barang)
- Hak ubah tab **Informasi Logistik**: **Logistik & Admin saja** (`C_Keuangan::can_edit_logistik_master_barang()`).
- Role lain (Keuangan, Purchasing, dll.):
  - Tab **Informasi Logistik** tetap dapat dilihat (read-only / checklist button terkunci).
  - Saat menyimpan perubahan field lain, nilai `kategori_logistik` diabaikan di sisi server (`_include_logistik_fields = false`) sehingga tidak berubah.
- Validasi whitelist di server: nilai di luar `BENIH`, `OBAT_TANPA_LOT`, `OBAT_DENGAN_LOT` disimpan sebagai `''`.
- Setiap perubahan otomatis tercatat pada Riwayat Perubahan Master Barang (`M_MasterChangeLog`).

## Aturan Perhitungan Qty & Filter di ICS Daily Control
| Kategori Logistik | Aturan Pengelompokan (`item_key`) | Perhitungan Qty (Stock & Transaksi) | Tampilan Kolom Lot / Exp |
|---|---|---|---|
| **Benih** (`BENIH`) | `kd_barang \| no_lot \| expired_date` | Dijumlahkan per **Expired Date + No. Lot** | Menampilkan No. Lot & Expired Date |
| **Obat Dengan Lot** (`OBAT_DENGAN_LOT`) | `kd_barang \| no_lot \| expired_date` | Dijumlahkan per **Expired Date + No. Lot** | Menampilkan No. Lot & Expired Date |
| **Obat Tanpa Lot** (`OBAT_TANPA_LOT`) | `kd_barang \| __NO_LOT__ \| expired_date` | Dijumlahkan per **Expired Date yang sama** (mengabaikan perbedaan No. Lot) | Menampilkan badge **Abaikan Lot** + Expired Date |

- Pada **Modal Detail Transaksi** (`ics/dailycontrol/detail-trx`), untuk barang `OBAT_TANPA_LOT` seluruh transaksi dari berbagai lot dengan `expired_date` yang sama ikut digabung dan ditampilkan beserta informasi `Lot` asal masing-masing transaksi.
- Filter cepat **Kategori Logistik** tersedia di halaman `ics/dailycontrol` (`Semua Kategori`, `Benih`, `Obat Tanpa Lot`, `Obat Dengan Lot`) lengkap dengan jumlah item per kategori.

## Distribusi Dummy Data (`kiucoid_karismaerp_local`)
Seluruh **7.967** barang di `tbpo_barang` telah diisi dummy data:
- **Obat Tanpa Lot (`OBAT_TANPA_LOT`)**: 3.493 barang (642 barang aktif di `tberp_stock_batch`)
- **Obat Dengan Lot (`OBAT_DENGAN_LOT`)**: 3.492 barang (637 barang aktif di `tberp_stock_batch`)
- **Benih (`BENIH`)**: 982 barang (76 barang aktif di `tberp_stock_batch`)

Contoh barang `OBAT_TANPA_LOT` dengan multi-lot pada Expired Date yang sama untuk pengujian:
- `QABAC01` (Abacel 18 EC 10 X 1 ltr), Exp `2029-07-01`: Lot `5072026` (1.250) + Lot `50726` (80) → otomatis digabung menjadi **1.330** pada ICS Daily Control.

## File yang Diubah / Ditambahkan
- `db/migrations/2026_12_03_tbpo_barang_informasi_logistik.sql`
- `db/migrations/2026_12_03_seed_dummy_kategori_logistik_master_barang.sql`
- `application/models/M_LaporanPurchasing.php`
- `application/controllers/keuangan/C_Keuangan.php`
- `application/models/M_Keuangan.php`
- `application/views/content/keuangan/master_barang.php`
- `application/views/content/keuangan/ajax/ajax_master_barang.php`
- `application/controllers/logistik/C_IcsDailyControl.php`
- `application/models/M_IcsDailyControl.php`
- `application/views/content/logistik/ics/daily_control.php`

## Cara Uji
1. **Master Barang — Role Logistik / Admin**: Buka `master_barang` → pilih barang → buka tab **Informasi Logistik** → pilih salah satu checklist button (**Benih** / **Obat Tanpa Lot** / **Obat Dengan Lot**) → klik **Rekam** → refresh dan pastikan tersimpan.
2. **Master Barang — Role Purchasing / Keuangan**: Buka tab **Informasi Logistik** → pastikan checklist button terkunci (read-only) dan muncul keterangan khusus role Logistik & Admin.
3. **ICS Daily Control**: Buka `ics/dailycontrol` → klik **Sync ERP** (bila sesi sudah ada sebelumnya agar agregasi dibangun ulang) → uji filter **Kategori Logistik** (`Benih`, `Obat Tanpa Lot`, `Obat Dengan Lot`) → cari `QABAC01` pada filter **Obat Tanpa Lot** dan pastikan Exp `2029-07-01` tampil 1 baris dengan badge **Abaikan Lot** dan total Stock Buku **1330**.
