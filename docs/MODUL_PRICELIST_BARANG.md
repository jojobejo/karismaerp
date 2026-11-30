# Modul Pricelist Barang (Terintegrasi Excel & Master Barang ERP)

Dokumentasi teknis dan panduan operasional **Modul Pricelist Barang** pada **KARISMA ERP**.

---

## 1. Ringkasan & Latar Belakang
Modul Pricelist Barang dibangun untuk mendigitalisasi, menstandarisasi, dan mengintegrasikan daftar harga dari file acuan operasional **`pricelistexcel.xls.xlsx`** (102 sheet / 92 sheet produk aktif / 4.109 baris varian & kemasan) ke dalam database **KARISMA ERP** yang berbasis pada **Master Barang Resmi (`tbpo_barang`)** dan **Master Supplier (`tbpo_suplier`)**.

### Kebijakan Sumber Data & Hak Akses
1. **Mode Aktif — Berbasis Nama Barang & Sheet Excel (Tanpa Wajib `kode_barang`)**: Seluruh **4.109 baris varian produk dari 92 sheet Excel** ditampilkan langsung pada Direktori Perusahaan, Workspace Kalkulasi Pricelist, dan Katalog Ringkas Sales berdasarkan Nama Barang & Kemasan. Tautan ke `tbpo_barang.kode_barang` bersifat opsional melalui Tab 4.
2. **Rollback Instan ke Versi V1 (Mode Wajib `kode_barang`)**: Tersedia snapshot lengkap versi V1 di folder `backups/pricelist_v1/` dan tabel `tb_pricelist_barang_v1_backup`. Super Admin dapat melakukan rollback kapan saja melalui tombol **"Rollback ke Kode Barang (V1)"** di header modul atau menjalankan `php scripts/rollback_pricelist_v1.php`.
3. **Akses Khusus Super Admin**: Untuk saat ini, menu dan seluruh endpoint modul Pricelist dikunci ketat hanya untuk **Super Admin** (`username === 'admin'`, `lv >= 99`, atau `is_admin_dashboard === true`).

---

## 2. Arsitektur Database

Modul ini menggunakan 4 tabel utama di database `kiucoid_karismaerp_local`:

| Tabel | Fungsi |
| :--- | :--- |
| `tb_pricelist_barang` | Tabel master pricelist per `kd_barang` (unik mengacu ke `tbpo_barang.kode_barang`), menyimpan HPP (Lama/Baru/Prog/Avg LPB), Harga Jual (Partai/R1/R2), Potongan (Sales Value, Program 1, Program 2), Net Price, Laba/Rugi (Rp & %), Kategori Grade (`A`/`B`/`C`/`0`), dan Flag Promo (`P`/`0`). |
| `tb_pricelist_excel_staging` | Tabel staging hasil parsing seluruh sheet aktif file Excel (`pricelistexcel.xls.xlsx`), menyimpan data mentah Excel, skor kemiripan (`match_score`), dan status (`MATCHED`, `SUGGESTED`, `UNMATCHED`). |
| `tb_pricelist_barang_history` | Audit trail yang mencatat setiap perubahan HPP, Harga Jual R1/R2, Net Price, Margin %, dan user pelaku perubahan. |
| `tb_barang_hpp_average` | Ringkasan HPP rata-rata tertimbang (*Moving Weighted Average*) hasil kalkulasi dari `tb_lpb_detail` dan `tbpo_detail_po`. |

---

## 3. Rumus Kalkulasi Standar Excel

Seluruh perhitungan dijalankan secara konsisten di backend (`M_Pricelist::compute_pricing_metrics`) maupun secara *real-time* di modal kalkulator frontend:

1. **HPP Aktif (`hpp_aktif`)**
   Prioritas nilai HPP yang digunakan untuk menghitung laba/rugi:
   $$\text{HPP Aktif} = \begin{cases} \text{HPP Program}, & \text{jika } > 0 \\ \text{HPP Baru}, & \text{jika } > 0 \\ \text{HPP Lama}, & \text{jika } > 0 \\ \text{HPP Avg LPB}, & \text{selainnya} \end{cases}$$

2. **Basis Harga Jual (`base_sell_price`)**
   Prioritas harga jual sebelum potongan:
   `Harga R1 (Quantity)` $\rightarrow$ `Harga R2 (Kios)` $\rightarrow$ `Harga Partai (Utama)`.

3. **Potongan Sales Value & Program**
   * `Sales Value (Rp)` = $\text{Basis Harga Jual} \times (\text{Sales Value \%} / 100)$ (atau input nominal langsung jika `% = 0`).
   * `Program 1 (Rp)` = $\text{Basis Harga Jual} \times (\text{Program 1 \%} / 100)$ (atau input nominal langsung jika `% = 0`).
   * `Program 2 (Rp)` = Potongan program nominal (Rp).

4. **Net Price, Laba/Rugi, & Margin (%)**
   * `Net Price` = $\max(0,\ \text{Basis Harga Jual} - \text{Sales Value Rp} - \text{Program 1 Rp} - \text{Program 2 Rp})$
   * `Laba / Rugi (Rp)` = $\text{Net Price} - \text{HPP Aktif}$
   * `Margin (%)` = $\left(\frac{\text{Laba / Rugi (Rp)}}{\text{Net Price}}\right) \times 100$ (jika `Laba/Rugi > 0` dan `Net Price > 0`)

5. **Kategori Grade Margin (`kategori_margin`)**
   * **Grade A**: Margin $\ge 21\%$
   * **Grade B**: Margin $16\% - 20.99\%$
   * **Grade C**: Margin $11\% - 15.99\%$
   * **Grade 0**: Margin $< 11\%$

6. **Flag Promo (`flag_promo`)**
   * Bernilai **`P`** jika terdapat potongan Sales Value atau Program (`> 0`), dan **`0`** jika tidak ada.

---

## 4. Fitur & Antarmuka Pengguna (`C_Pricelist` & `views/content/pricelist/index.php`)

1. **5 Kartu KPI Interaktif**: Menampilkan total item `tbpo_barang` & persentase yang sudah terharga, total supplier & sheet Excel, distribusi Grade A/B/C/0, total item Promo (`P`), dan status rekonsiliasi Excel. Klik kartu untuk melompat langsung ke tab & filter terkait.
2. **Tab 1 — Direktori Supplier (Menu)**: Adaptasi modern dari sheet `menu` Excel dalam bentuk kartu perusahaan berisi progres kelengkapan harga, rata-rata margin, dan jumlah item Grade A/B/C.
3. **Tab 2 — Workspace Kalkulasi Pricelist**: Tabel DataTables server-side multi-header lengkap (Identitas ERP, HPP Company & LPB, Harga Jual Partai/R1/R2, Sales Value & Program, Kategori Grade, Net Price, Laba/Rugi), dilengkapi **Modal Kalkulator Live** dan **Modal Histori Perubahan**.
4. **Tab 3 — Katalog Ringkas Sales**: Tampilan bersih tanpa kolom HPP & Laba/Rugi (adaptasi kolom `AC–AI` Excel), siap cetak PDF (`pricelist/export_catalog`) atau ekspor ke CSV/Excel.
5. **Tab 4 — Rekonsiliasi & Mapping Excel**: Menampilkan seluruh baris hasil parsing `pricelistexcel.xls.xlsx` dengan status `SUGGESTED`, `UNMATCHED`, dan `MATCHED`. Dilengkapi Select2 pencarian `tbpo_barang`, tombol **Terapkan** per baris, tombol **Setujui Semua Suggested**, dan modal **Sync / Upload Excel**.

---

## 5. Daftar File Terkait

* **Controller**: `application/controllers/C_Pricelist.php`
* **Model**: `application/models/M_Pricelist.php`
* **Routes**: `application/config/routes.php` (`pricelist`, `pricelist/*`)
* **View Utama**: `application/views/content/pricelist/index.php`
* **View Cetak**: `application/views/content/pricelist/print_catalog.php`
* **Parser Python Excel**: `scripts/parse_pricelist_excel.py`
* **Seeder & Smart Auto-Matcher**: `scripts/import_pricelist_excel.php`
* **Navigasi Super Admin**: `application/views/partial/main/sidebar.php` dan `application/models/M_Dashboard.php`

---

## 6. Cara Menjalankan Sinkronisasi Excel via Terminal (CLI)

Jika ingin memproses ulang file `pricelistexcel.xls.xlsx` dari terminal:

```bash
php scripts/import_pricelist_excel.php
```

Atau arahkan ke file Excel lain:

```bash
php scripts/import_pricelist_excel.php /path/ke/file_pricelist_baru.xlsx
```
