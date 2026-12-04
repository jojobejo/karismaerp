# Card Dashboard Buffer Stock dan Pricelist Barang — KARISMA ERP

## 1. Ringkasan Fitur

Penambahan dan penyelarasan kartu (card) menu pada halaman **Dashboard** (`/dashboard`) beserta proteksi akses di sisi server agar sesuai dengan pembagian peran berikut:

1. **Card `Buffer Stock`** (`menu_key: buffer_stock`, rute: `stock/buffer`)
   - Dapat diakses oleh peran **Purchasing**, **Sales**, dan **Admin**.
   - Muncul di tab **PURCHASING**, **KEUANGAN & SALES** (khusus user Sales/Admin), dan **ADMIN**.
   - Akun **Sales/SC** tetap berjalan dalam mode **hanya lihat (read-only)** sesuai pembatasan `stock_buffer_is_read_only()`.
   - Akun **Purchasing** (termasuk `ADMINPURCHASING`, `admin_purchasing`, `ADMIN PO KOMERSIL`, `MT ADMIN PO NON KOMERSIL`, `MT ADMIN PURCHASING`, `MT KADEP PURCHASING`) dan **Admin** dapat memantau sekaligus mengelola minimum stok, note barang/PO, dan ekspor CSV.
2. **Card `Pricelist Barang`** (`menu_key: pricelist_barang`, rute: `pricelist`)
   - Dapat diakses oleh peran **Sales**, **Keuangan**, dan **Admin**.
   - Muncul di tab **KEUANGAN & SALES** (khusus user Sales, Keuangan, dan Admin) serta tab **ADMIN**.
   - Konfigurasi bawaan tab, kolom, aksi, dan mode tampilan mengikuti aturan `GLOBAL:DEFAULT` pada `tb_pricelist_view_config` (secara default membuka tab `UTAMA`, `MULSA`, `PRODUK_ABC` serta aksi `export_excel`, sementara kolom HPP LPB tetap tersembunyi untuk non-admin kecuali diizinkan secara eksplisit oleh Admin).

---

## 2. Matriks Hak Akses Peran

| Kelompok Peran | Contoh Jobdesk / Departemen | Card `Buffer Stock` (`stock/buffer`) | Card `Pricelist Barang` (`pricelist`) |
| :--- | :--- | :--- | :--- |
| **Admin (Strict Admin)** | `ADMIN` (`lv >= 99`, `username = admin`, `SUPERADMIN`) | **Ya** (Akses Penuh) | **Ya** (Akses Penuh) |
| **Purchasing** | `PURCHASING`, `ADMINPURCHASING`, `admin_purchasing`, `MT ADMIN PURCHASING`, `MT KADEP PURCHASING`, `ADMIN PO KOMERSIL`, `MT ADMIN PO NON KOMERSIL` | **Ya** (Akses Penuh) | **Tidak** |
| **Sales / Unit Bisnis** | `SALES`, `SALES COUNTER`, `MT SALES COUNTER`, `SALES EXECUTIVE`, `ADMINSC`, `MANAGERSC`, `KADEPSC`, `ADMPNJ`, `KEPALA UNIT BISNIS`, `SE`/`ABM`/`MDO`/`SME` | **Ya** (Hanya Lihat) | **Ya** (Sesuai Config View) |
| **Keuangan / Accounting / Kasir / Collection** | `ADMINKEU`, `KIUKEU`, `ADMIN FINANCE`, `ADMIN JURNAL PAJAK`, `MT ADMIN ACCOUNTING`, `MT MANAGER KEUANGAN`, `KASIR`, `TEAM COLLECTION`, `ADMRETUR`, `DATA ANALIS` | **Tidak** | **Ya** (Sesuai Config View) |
| **Gabungan Keuangan & Sales** | `MT KADEP KEUANGAN & SALES`, `KADEPKS` | **Ya** (Hanya Lihat) | **Ya** (Sesuai Config View) |
| **Logistik / ICS / HRD / IT Non-Admin** | `ADMINICS`, `LOGISTIK`, `CHECKER`, `STOCKOPNAME`, `HRD`, `IT SOFTWARE` (`lv < 99`) | **Tidak** | **Tidak** |

---

## 3. Interaksi dengan Pengaturan Admin & Override

1. **Kunci Menu Per User (`tb_user_dashboard_access`)**:
   - Apabila Admin menonaktifkan `buffer_stock` atau `pricelist_barang` untuk user tertentu pada menu **Akses Menu Dashboard** (`/master/akses-dashboard`), card tetap tampil dengan ikon gembok (`is_locked = true`) dan akses URL/endpoint-nya diblokir oleh hook `Dashboard_access_guard` (`HTTP 403`).
2. **Konfigurasi View Pricelist (`tb_pricelist_view_config`)**:
   - Evaluasi hak akses Pricelist mendahulukan **Strict Admin**, lalu aturan spesifik **`USER`** dan **`ROLE`** di `tb_pricelist_view_config`, baru kemudian aturan default peran **Sales & Keuangan**, dan terakhir fallback `GLOBAL:DEFAULT`.
   - Dengan demikian, Admin tetap dapat mengunci akun Sales/Keuangan tertentu (`allow_access = 0` di level `USER`/`ROLE`) atau membuka akses tambahan untuk user di luar Sales/Keuangan (`allow_access = 1` di level `USER`/`ROLE`).
3. **Pengaturan Menu Departemen (`tb_dashboard_section_menus`)**:
   - Tidak ada migrasi database yang dibutuhkan. Untuk section yang sudah dikustomisasi sebelumnya di `tb_dashboard_section_menus` (seperti `keuangan_sales`), `M_Dashboard::apply_section_menu_config()` dan `M_Sectionmenu::catalog_for_section()` otomatis menampilkan `buffer_stock` dan `pricelist_barang` selama belum disembunyikan secara eksplisit di konfigurasi departemen tersebut.

---

## 4. Daftar File Terkait

| Komponen | Lokasi File | Peran |
| :--- | :--- | :--- |
| Helper Klasifikasi Peran | `application/helpers/stock_buffer_auth_helper.php` | Sumber tunggal (`single source of truth`) penentuan peran Admin, Purchasing, Sales, dan Keuangan. |
| Model Dashboard | `application/models/M_Dashboard.php` | Definisi card `buffer_stock`, fallback menu departemen, `route_access_map()`, dan aturan tampil `has_buffer_stock_access()` / `has_pricelist_access()`. |
| Model Menu Departemen | `application/models/master/M_Sectionmenu.php` | Menyelaraskan status visibilitas bawaan `buffer_stock` & `pricelist_barang` pada halaman pengaturan Admin. |
| Model Pricelist | `application/models/M_Pricelist.php` | Membuka akses default Pricelist untuk Sales & Keuangan tanpa mengesampingkan override `USER`/`ROLE`. |
| Controller Buffer Stock | `application/controllers/stock/C_Stock.php` | Guard sisi server (`_requireBufferAccess`) pada halaman dan seluruh endpoint JSON/ekspor Buffer Stock serta konsistensi `_canEditPurchasingNote()`. |
| Skrip Uji Otomatis | `scripts/test_dashboard_buffer_pricelist_cards.php` | Verifikasi terisolasi matriks peran, visibilitas card dashboard, resolusi rute, dan proteksi controller/model. |

---

## 5. Cara Verifikasi

Jalankan perintah berikut dari root proyek:

```bash
php -l application/helpers/stock_buffer_auth_helper.php
php -l application/models/M_Dashboard.php
php -l application/models/master/M_Sectionmenu.php
php -l application/models/M_Pricelist.php
php -l application/controllers/stock/C_Stock.php
php scripts/test_stock_buffer_read_only.php
php scripts/test_dashboard_buffer_pricelist_cards.php
```
