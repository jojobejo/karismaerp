# Modul Pricelist Barang Terpadu — KARISMA ERP

Dokumentasi teknis dan panduan penggunaan **Modul Pricelist Barang Terpadu** yang terintegrasi dengan Master Barang (`tbpo_barang`), Kalkulasi HPP Average LPB (`tb_barang_hpp_average`), Sistem Hak Akses & Konfigurasi View Dinamis (`tb_pricelist_view_config`), serta file Excel acuan `db/Pricelist New sekali 1 ( Bram ).xlsx`.

---

## 1. Arsitektur & Ruang Lingkup Modul

Modul ini berjalan pada rute utama **`pricelist`** (`C_Pricelist` & `M_Pricelist`) dan menyatukan **5 Tab Terpadu** dalam 1 antarmuka aplikasi:

```mermaid
flowchart TD
    A["File Excel: db/Pricelist New sekali 1 ( Bram ).xlsx"] -->|Parser Native PHP ZipArchive + SimpleXMLElement| B["M_Pricelist::import_excel_file()"]
    B --> C1["Tab 1: Pricelist Utama / Kios (UTAMA)"]
    B --> C2["Tab 2: PL Mulsa Java Carlos (MULSA)"]
    B --> C3["Tab 3: PL Produk ABC / SE (PRODUK_ABC)"]
    D["Master Barang (tbpo_barang)"] <-->|Sinkronisasi 2 Arah & Filter 4 Status| C1
    E["Penerimaan Barang LPB (tb_lpb_detail)"] --> F["Tab 4: Kalkulasi HPP Average LPB (HPP_LPB)"]
    F -->|Indikator Margin & Peringatan < HPP| C1
    G["Tab 5: Pengaturan View & Hak Akses (tb_pricelist_view_config)"] -->|Server-Side Filtering & Guard| C1 & C2 & C3 & F
```

---

## 2. Skema Database (`utf8mb4_general_ci`)

Seluruh tabel dibuat secara otomatis oleh `M_Pricelist::ensure_schema()` dengan collation `utf8mb4_general_ci` agar kompatibel penuh saat `JOIN` dengan `tbpo_barang` dan `tbpo_suplier`:

1. **`tb_pricelist_sheet_items`**
   Menyimpan seluruh item pricelist lintas sheet (`sheet_type`: `'UTAMA'`, `'MULSA'`, `'PRODUK_ABC'`), lengkap dengan:
   - `sub_group_periode` (contoh: `'PER 20/5/2026'`, `'PER 20/11/2026'` pada Mulsa)
   - `kode_barang` & `is_master_linked` (`1` jika terdaftar di `tbpo_barang`, `0` jika item Excel Non-Master)
   - `deskripsi`, `kategori` (`A`/`B`/`C`), `suplier`, `kd_suplier`
   - `satuan_basis` (`PCS`, `BOX`, `ROLL`, `KG`, `LTR`) & `berat_roll_kg` (diekstrak otomatis dari deskripsi seperti `17 kg (Roll)`)
   - `harga_r1_raw`, `harga_r1_nominal`, `harga_r1_catatan`
   - `harga_r2_raw`, `harga_r2_nominal`, `harga_r2_catatan`
   - `harga_program_raw`, `harga_program_nominal`, `harga_program_catatan`
   - `catatan_promo`, `keterangan`, `tgl_info_date` (`DATE`), `tgl_info_text`, `asal_info`.
2. **`tb_pricelist_qty_headers`**
   Menyimpan definisi rentang harga bertingkat (Tier QTY) secara dinamis per `sheet_type` (23 header awal dari Sheet 1 `1-3 Box` s/d `26-50 box`, 2 header dari Sheet 3 `1-3 Box` & `4-6 Box`, serta header baru yang ditambahkan Admin seperti `25-30 Box`).
3. **`tb_pricelist_qty_values`**
   Menyimpan nilai harga per `id_item` dan `id_header` (`raw_value`, `harga_nominal`, `satuan_basis`, `catatan_promo`).
4. **`tb_pricelist_change_logs`**
   Audit trail yang merekam setiap perubahan harga, inline edit, modal edit, penambahan header QTY, dan penautan master barang (`old_value`, `new_value`, `field_name`, `tgl_info`, `asal_info`, `changed_by`, `changed_at`).
5. **`tb_pricelist_view_config`**
   Menyimpan aturan akses dan konfigurasi tampilan berdasarkan `target_type` (`'GLOBAL'`, `'ROLE'`, `'USER'`) dan `target_value`:
   - `allow_access` (`0` = terkunci, `1` = diizinkan & otomatis muncul di Dashboard)
   - `allowed_tabs_json`
   - `allowed_columns_json`
   - `allowed_actions_json`
   - `default_display_mode` (`'BADGE'` atau `'SPREADSHEET'`).
6. **`tb_barang_hpp_average`**, **`tb_pricelist_barang`**, **`tb_pricelist_barang_history`**
   Tabel kalkulasi Moving Weighted Average HPP dari LPB/PO yang tetap dipertahankan untuk integrasi modul LPB/Keuangan dan Tab 4 (`HPP_LPB`).

---

## 3. Prinsip Hak Akses & Keamanan Server-Side

* **Default Admin Only (`is_strict_admin`)**: Secara bawaan, konfigurasi `GLOBAL:DEFAULT` memiliki `allow_access = 0`. User non-admin tidak dapat melihat kartu menu di Dashboard/Sidebar dan ditolak (`HTTP 403` untuk AJAX atau redirect ke `dashboard`) bila mengakses URL `pricelist/*`.
* **Evaluasi Berjenjang**: Saat user non-admin mengakses modul (atau saat Admin menjalankan **Fitur Preview View**), sistem mengevaluasi konfigurasi dengan urutan prioritas:
  1. **`USER`** (username spesifik)
  2. **`ROLE`** (jobdesk / bagian pada `tb_users`)
  3. **`GLOBAL`** (`DEFAULT`)
* **Penyaringan Kolom di Sisi Backend (Server-Side Security)**:
  Kolom-kolom sensitif seperti `hpp_lpb`, `harga_r1`, `harga_r2`, `harga_program`, `tier_qty`, dan `asal_info` disaring langsung di `M_Pricelist::get_sheet_items_datatable()` dan `C_Pricelist::export_excel()`. Jika suatu kolom tidak dicentang pada `allowed_columns`, datanya **tidak dikirim** dalam payload JSON maupun file CSV/Excel hasil ekspor.

---

## 4. Fitur Utama & Cara Penggunaan

### A. Parsing Harga, Satuan Basis & Estimasi Roll Mulsa
* Sel harga dengan gabungan angka dan promo seperti `"180.500 ( 1 ltr = 1 pcs kaos )"` otomatis dipisah menjadi `harga_nominal = 180500` dan badge promo `"1 ltr = 1 pcs kaos"`.
* Pada Tab 2 (**PL Mulsa**), harga seperti `"40.000/kg"` pada barang `"Mulsa Hanoman 50 cm X 17 kg (Roll)*"` otomatis dikenali sebagai `harga_nominal = 40000`, `satuan_basis = 'KG'`, `berat_roll_kg = 17.00`, dan di tabel menampilkan:
  * **`Rp 40.000 / Kg`**
  * **`≈ Rp 680.000 / Roll (17 Kg)`**

### B. Filter 4 Status Master & Harga (Tab 1 Utama)
1. **Sudah Ada Harga di Pricelist (`PRICELIST_ONLY`)**: Menampilkan seluruh item pricelist dari Sheet Utama.
2. **Semua Master Barang (`tbpo_barang`) + Pricelist (`ALL_MASTER_AND_PL`)**: Menggabungkan seluruh item pricelist dengan seluruh master barang aktif di `tbpo_barang`.
3. **Master Barang Belum Ada Harga (`MASTER_NO_PRICE`)**: Menampilkan barang aktif di `tbpo_barang` yang belum memiliki harga di Pricelist. Ketika Admin mengklik **Inline Edit** atau **Modal Edit** pada barang ini, sistem otomatis membuatkan record pricelist-nya tanpa reload halaman.
4. **Item Excel Non-Master (`NON_MASTER`)**: Menampilkan item dari Excel yang belum terhubung ke `tbpo_barang` (ditandai badge merah `Non-Master`), dilengkapi tombol **"Tautkan / Daftar"** untuk:
   - Menautkan ke barang existing di `tbpo_barang` via pencarian Select2, atau
   - Mendaftarkannya sebagai barang baru langsung ke `tbpo_barang`.

### C. Kelola Header Tier QTY Dinamis & Toggle Mode Tampilan
* Admin dapat beralih antara **Mode Ringkas (Badge)** dan **Mode Spreadsheet Lebar (Kolom Dinamis)** melalui dropdown di toolbar filter.
* Untuk menambah rentang QTY baru (misal `25-30 Box`), klik tombol **"Kelola Header QTY"** di header atas atau gunakan input cepat **"+ Tambah"** langsung di dalam **Modal Edit Detail Item**.

### D. Inline Quick-Edit & Audit Trail Histori
* Klik langsung pada nilai `Kategori`, `Harga R1`, `Harga R2`, `Harga Program`, `Keterangan`, `Tgl Info`, `Asal Info`, maupun sel `Tier QTY` (pada Mode Spreadsheet Lebar) untuk mengubah nilai secara instan (`Enter` atau klik di luar sel untuk menyimpan via AJAX).
* Seluruh perubahan tercatat di `tb_pricelist_change_logs` dan dapat ditinjau melalui tombol ikon **Histori (`fa-history`)** pada setiap baris.

---

## 5. Daftar Rute & Endpoint (`application/config/routes.php`)

| Rute | Controller Method | Deskripsi |
| :--- | :--- | :--- |
| `GET pricelist` | `C_Pricelist/index` | Halaman utama 5 Tab Terpadu (+ dukungan `?preview_type=...&preview_value=...`) |
| `POST pricelist/data` | `C_Pricelist/ajax_data` | DataTables server-side untuk Tab `UTAMA`, `MULSA`, `PRODUK_ABC` |
| `POST pricelist/hpp_data` | `C_Pricelist/ajax_hpp_data` | DataTables server-side untuk Tab `HPP_LPB` |
| `POST pricelist/inline_edit` | `C_Pricelist/inline_edit` | Simpan perubahan Inline Quick-Edit sel utama & sel Tier QTY |
| `POST pricelist/save_item` | `C_Pricelist/save_item` | Simpan detail lengkap item + Multi-Tier QTY dari Modal Edit / Tambah |
| `POST pricelist/save_qty_header` | `C_Pricelist/save_qty_header` | Tambah / edit / aktif-nonaktifkan header rentang Tier QTY dinamis |
| `POST pricelist/sync_master` | `C_Pricelist/sync_master` | Tautkan item Non-Master ke `tbpo_barang` atau daftarkan barang baru |
| `GET pricelist/search_master_barang` | `C_Pricelist/search_master_barang` | Pencarian `tbpo_barang` untuk dropdown Select2 |
| `POST pricelist/import_excel` | `C_Pricelist/import_excel` | Import / Sync ulang file `.xlsx` menggunakan parser native PHP |
| `GET pricelist/export_excel` | `C_Pricelist/export_excel` | Export CSV/Excel sesuai tab, filter, dan kolom yang diizinkan |
| `POST pricelist/recalculate` | `C_Pricelist/recalculate_all` | Hitung ulang Moving Weighted Average HPP dari LPB & PO |
| `GET pricelist/history` | `C_Pricelist/history` | Ambil histori perubahan harga per item / kode barang |
| `POST pricelist/save_view_config` | `C_Pricelist/save_view_config` | Simpan konfigurasi View & Hak Akses (`GLOBAL`, `ROLE`, `USER`) |
| `POST pricelist/delete_view_config` | `C_Pricelist/delete_view_config` | Hapus konfigurasi View spesifik |
