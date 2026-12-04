# Dokumentasi Modul ICS Daily Control (`ics/dailycontrol`)

## 1. Gambaran Umum
Modul **ICS Daily Control** (Inventory Control System Harian) adalah sub-modul di bawah `ics/` yang berfungsi melakukan rekonsiliasi harian antara **keseluruhan Stock Qty gudang**, **Qty Transaksi**, dan **Stock Fisik Gudang**:
- **Stock Qty**: Diambil dari `tberp_stock_batch` per gudang, kode barang, no lot, dan expired date.
- **Qty Transaksi**: Akumulasi transaksi masuk (`+`) dan keluar (`-`) yang terjadi sesuai **mode compare aktif** dan rentang jamnya.
- **Target Fisik**: `Stock Qty + Qty Transaksi`.
- **Stock Fisik Gudang & Tanda Status (`KLOP` / `TIDAK KLOP`)**:
  - **Belum Dicek (`BELUM_DICEK`)**: Selisih langsung dihitung dari **`Qty Transaksi`** (`Target Fisik - Stock Buku`). Jika terdapat selisih transaksi (`|Qty Transaksi| > 0`), item langsung ditandai **`TIDAK KLOP`** beserta label **`BELUM DICEK`** agar ICS langsung melihat barang mana yang berselisih meskipun belum diinput pengecekannya; jika `Qty Transaksi = 0`, item ditandai **`KLOP`** beserta label **`BELUM DICEK`**.
  - **Sudah Dicek (`KLOP` / `SELISIH`)**: Setelah admin ICS menginput angka fisik, selisih dihitung dari **`ICS - Stock Buku`**, dan ditampilkan dengan tanda **`KLOP`** / **`TIDAK KLOP`** beserta label **`SUDAH DICEK`**.
- **Detail Transaksi (No. Referensi, Jenis, Sumber)**: Tidak ditampilkan pada tabel utama; seluruh rinciannya disajikan di **Modal Detail Transaksi** yang dibuka melalui tombol icon pada kolom **Aksi**.

Modul ini bersifat **pencatatan kontrol & audit** (tidak mengubah stok utama ERP secara otomatis).

## 2. Sistem Switch 2 Mode Compare (Development Switch)
Karena masih dalam tahap pengembangan dan menunggu persetujuan final klien, modul ini menyediakan **2 sistem compare** yang dapat di-switch secara langsung dari header halaman:

1. **Mode Compare H-1 (`H_MINUS_1`) — Default Aktif**:
   - Data yang di-compare oleh logistik hari ini menggunakan transaksi **1 hari sebelumnya (H-1)** pada rentang jam baku **`08:00` – `16:00`**.
   - Contoh: jika tanggal compare adalah **`2026-12-02`**, maka sumber transaksi ERP yang ditarik dan dihitung adalah tanggal **`2026-12-01`** dari pukul `08:00:00` sampai `16:00:00`.
   - Pengaturan jam terkunci pada `08:00 - 16:00` agar konsisten dengan aturan baku H-1.
2. **Mode Compare Hari Ini (`SAME_DAY`)**:
   - Data yang di-compare menggunakan transaksi **pada hari yang sama** (`source_tanggal = tanggal`).
   - Rentang jam transaksi dapat disetting per sesi (default `07:00` – `16:00`) melalui input jam dan tombol **Set** di header.

Pilihan switch mode tersimpan secara persisten di tabel `tb_ics_daily_setting` (`setting_key = 'compare_mode'`), dan sesi kedua mode dipisahkan oleh unique key `(tanggal, gudang_id, compare_mode)` sehingga tidak saling menimpa.

## 3. Sumber Transaksi & Pengelolaan Data Sample
1. **Otomatis dari ERP (`SYSTEM`)**:
   - Barang Masuk (LPB — `tb_lpb` & `tb_lpb_detail`)
   - Barang Keluar (Delivery Order — `tb_do` & `tb_detail_do`)
   - Retur Pembelian (`tb_retur_pembelian` & `tb_retur_pembelian_detail`)
   - Retur Penjualan (`tbrp_retur_penjualan_header` & `tbrp_retur_penjualan_detail`)
2. **Input Manual (`MANUAL`)**: Admin ICS dapat menambahkan transaksi di luar sistem beserta jam transaksinya (mengikuti `source_tanggal` sesi aktif).
3. **Input Transaksi ERP (Testing)**, **Generate 5 Sample**, & **Hapus Data Sample**:
   - **Generate 5 Sample**: Membuat 5 transaksi sample ERP (2 Barang Masuk LPB, Penjualan DO, Retur Jual, Retur Beli) mengikuti mode aktif. Pada mode `H_MINUS_1`, sample dibuat pada tanggal **H-1** pada jam `08:30`–`15:00` dan langsung di-sync ke sesi hari ini.
   - **Hapus Data Sample**: Menghapus seluruh data sample testing (prefiks `TEST-` / `PO-TEST`) dari tabel ERP beserta item sample pada sesi `OPEN`, lalu menghitung ulang ringkasan stok sesi terdampak.

## 4. Hak Akses & Card Dashboard
- **Akses Halaman (`ics/dailycontrol`)**: Role **Admin** (`admin`, `is_admin_dashboard`, `IT`) dan **Logistik / Gudang / ICS / Checker**.
- **Card Dashboard**: Ditampilkan pada section **LOGISTIK** di `M_Dashboard` dengan key `ics_daily_control` dan terdaftar di `tb_dashboard_section_menus` (dapat diakses oleh Admin maupun user Logistik).
- **Approval Selisih & Reopen Sesi**: Khusus role Supervisor / Manager / Kadep / Admin (`lv >= 2`).

## 5. Arsitektur & Daftar File
- **Migrasi SQL**:
  - `db/migrations/2026_12_02_ics_daily_control.sql`
  - `db/migrations/2026_12_02_ics_daily_control_v2.sql`
  - `db/migrations/2026_12_02_ics_daily_control_v3.sql`
- **Model**: `application/models/M_IcsDailyControl.php`
- **Controller**: `application/controllers/logistik/C_IcsDailyControl.php`
- **View**: `application/views/content/logistik/ics/daily_control.php`
- **Routes**: `application/config/routes.php`
- **Dashboard Card & Menu Rule**: `application/models/M_Dashboard.php`

## 6. Skema Database
1. `tb_ics_daily_setting`: Pengaturan global modul (`setting_key`, `setting_value`), termasuk `compare_mode` (`H_MINUS_1` / `SAME_DAY`).
2. `tb_ics_daily_session`: Sesi harian per `(tanggal, gudang_id, compare_mode)` beserta `source_tanggal`, `jam_mulai`, `jam_selesai`, status (`OPEN` / `CLOSED`), catatan closing, dan user penutup.
3. `tb_ics_daily_item`: Daftar transaksi mentah hasil sync ERP atau input manual beserta `waktu_transaksi`, `no_referensi`, `jenis_transaksi`, dan `source_type` (ditampilkan di Modal Detail Transaksi).
4. `tb_ics_daily_stock`: Ringkasan rekonsiliasi per `(session_id, item_key)` berisi `qty_stock`, `qty_masuk`, `qty_keluar`, `qty_transaksi`, `qty_target_fisik`, `qty_fisik`, `selisih`, `trx_count`, `status_cek` (`BELUM_DICEK` / `KLOP` / `SELISIH`), `catatan`, dan `supervisor_status`.
5. `tb_ics_daily_log`: Log audit seluruh aktivitas.

## 7. Daftar Routes
| Route | Method Controller | Fungsi |
| :--- | :--- | :--- |
| `ics/dailycontrol` | `logistik/C_IcsDailyControl/index` | Halaman utama interaktif |
| `ics/dailycontrol/load` | `ajax_load_session` | Memuat/membuat sesi sesuai mode + ringkasan KPI + daftar Stock Qty |
| `ics/dailycontrol/switch-mode` | `ajax_switch_mode` | Switch mode compare aktif (`H_MINUS_1` / `SAME_DAY`) |
| `ics/dailycontrol/sync` | `ajax_sync_transactions` | Menarik transaksi ERP (`source_tanggal`) & menghitung ulang Stock Qty vs Qty Transaksi |
| `ics/dailycontrol/update-time-window` | `ajax_update_time_window` | Mengubah aturan rentang jam transaksi (khusus mode `SAME_DAY`) |
| `ics/dailycontrol/detail-trx` | `ajax_detail_transactions` | Mengambil detail transaksi (No. Referensi, Jenis, Sumber) untuk modal |
| `ics/dailycontrol/save-check` | `ajax_save_check` | Simpan input `Stock Fisik Gudang` & `catatan` |
| `ics/dailycontrol/quick-klop` | `ajax_quick_klop` | Aksi 1-klik menandai stock KLOP (`Stock Fisik = Target Fisik`) |
| `ics/dailycontrol/add-manual` | `ajax_add_manual` | Menambahkan transaksi manual |
| `ics/dailycontrol/delete-manual` | `ajax_delete_manual` | Menghapus transaksi manual saat sesi `OPEN` |
| `ics/dailycontrol/approve-selisih` | `ajax_approve_selisih` | Approval supervisor atas item `SELISIH` |
| `ics/dailycontrol/close-session` | `ajax_close_session` | Closing sesi harian |
| `ics/dailycontrol/reopen-session` | `ajax_reopen_session` | Membuka kembali sesi yang sudah `CLOSED` |
| `ics/dailycontrol/logs` | `ajax_logs` | Melihat log audit sesi/item |
| `ics/dailycontrol/history` | `ajax_history` | Melihat riwayat sesi kontrol harian |
| `ics/dailycontrol/search-barang` | `ajax_search_barang` | Autocomplete master barang |
| `ics/dailycontrol/create-erp-trx` | `ajax_create_erp_transaction` | Membuat transaksi ERP testing (LPB, DO, Mutasi, Retur Jual/Beli) |
| `ics/dailycontrol/seed-erp-sample` | `ajax_seed_erp_sample` | Generate 5 sample transaksi ERP sesuai mode (`H_MINUS_1` = H-1 jam 08:30–15:00) & sync ke sesi |
| `ics/dailycontrol/clear-erp-sample` | `ajax_clear_erp_sample` | Menghapus seluruh data sample testing (`TEST-`) di ERP & sesi ICS `OPEN` |
