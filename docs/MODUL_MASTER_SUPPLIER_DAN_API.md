# Modul Master Supplier, REST API v1 (Master Barang & Supplier), Audit Log Perubahan, dan Dokumentasi API

Dokumen ini menjelaskan implementasi modul **Master Supplier** (`tbpo_suplier`), **REST API v1** untuk operasi CRUD pada **Master Barang** (`tbpo_barang`) dan **Master Supplier** (`tbpo_suplier`), sistem **Audit Log Perubahan** (`tb_master_change_logs`), serta portal **Dokumentasi API Interaktif** (`api_docs`).

---

## 1. Ringkasan Arsitektur & File

### Database & Migrasi
- `db/migrations/2026_12_02_api_master_barang_supplier.sql`:
  - Memperbaiki data legacy pada `tbpo_suplier` (`id <= 0` dan `id_suplier IS NULL / <= 0`), menetapkan `id` sebagai `PRIMARY KEY AUTO_INCREMENT`, serta menambah index non-unique `idx_tbpo_suplier_id_suplier` dan `idx_tbpo_suplier_kd_suplier`.
  - Membuat tabel `tb_api_clients` (manajemen API Key, scope akses, whitelist IP, dan status aktif) + 1 API client default (`karisma_internal`).
  - Membuat tabel `tb_master_change_logs` untuk mencatat riwayat `CREATE`, `UPDATE`, dan `DELETE` pada modul `master_barang` dan `master_supplier`.

### Model & Library
- `application/models/M_MasterSupplier.php`: CRUD `tbpo_suplier`, auto-assign `id_suplier`, statistik, serta pengecekan relasi ke `tbpo_barang` dan `tbpo_po`.
- `application/models/M_MasterChangeLog.php`: Pencatatan audit log (otomatis menghitung `changed_fields`, menyimpan `before_data`, `after_data`, timestamp `Asia/Jakarta`, serta identitas aktor Web maupun API).
- `application/models/M_ApiClient.php`: Manajemen API Key (`kerp_...`), validasi status & whitelist IP, serta pemeriksaan scope.
- `application/libraries/Api_auth_service.php`: CORS handler, parsing JSON body, HTTP method override, serta autentikasi `X-API-Key` / `Authorization: Bearer`.
- `application/models/M_Keuangan.php`: Penambahan `master_barang_raw_by_id()` dan `master_barang_store_with_id()`.
- `application/models/Api/M_Api.php`: Perbaikan sinkronisasi pre-PO agar selalu mengisi `id_suplier` saat menyisipkan supplier baru.

### Controller & Views
- **Master Supplier (Web UI)**:
  - `application/controllers/master/C_MasterSupplier.php`
  - `application/views/content/master/supplier/index.php`
  - `application/views/content/master/supplier/ajax_supplier.php`
- **Master Barang (Integrasi Audit Log)**:
  - `application/controllers/keuangan/C_Keuangan.php`
  - `application/views/content/keuangan/master_barang.php`
  - `application/views/content/keuangan/ajax/ajax_master_barang.php`
- **REST API v1**:
  - `application/controllers/api/C_ApiMasterBarang.php`
  - `application/controllers/api/C_ApiMasterSupplier.php`
- **Dokumentasi API Interaktif**:
  - `application/controllers/api/C_ApiDocs.php`
  - `application/views/content/api/docs/index.php`
  - `application/views/content/api/docs/ajax_docs.php`

### Routing, Hook & Menu
- `application/config/routes.php`
- `application/hooks/Dashboard_access_guard.php` (`api/v1` dikecualikan dari guard dashboard)
- `.htaccess` (meneruskan header `Authorization` ke PHP)
- `application/models/M_Dashboard.php`, `application/models/master/M_Sectionmenu.php`, `application/views/partial/main/sidebar.php`

---

## 2. Cara Menjalankan Migrasi Database

Jalankan perintah berikut pada lingkungan target (Lokal / Staging / Produksi):

```bash
mysql -u <user> -p <nama_database> < db/migrations/2026_12_02_api_master_barang_supplier.sql
```

Setelah dijalankan, tabel `tb_api_clients` otomatis memiliki 1 key awal (`KARISMA Internal Integration`) yang dapat dilihat di menu **Dokumentasi API &rarr; Manajemen API Key**.

---

## 3. Cara Penggunaan Modul Web

1. **Master Supplier (`/master_supplier`)**:
   - Tersedia untuk peran Admin, Keuangan, dan Purchasing.
   - Mendukung pencarian cepat, filter `pengakuan_konsinyasi` (`SAAT_LPB` / `SAAT_TERJUAL`), tambah/edit data, lihat detail relasi barang/PO, serta modal riwayat perubahan per supplier maupun semua supplier.
   - Jika supplier masih terhubung dengan data barang/PO, sistem meminta konfirmasi eksplisit sebelum melakukan hapus paksa.

2. **API & Dokumentasi (`/api_docs` — Khusus Admin)**:
   - Card dashboard **API & Dokumentasi** hanya ditampilkan kepada akun **Strict Admin** (`is_strict_admin`), dan akses langsung oleh user non-admin diblokir dengan `403 Forbidden` pada `C_ApiDocs`.
   - **Tab Panduan Integrasi**: Penjelasan autentikasi, header aktor, scope, kode status HTTP, dan contoh kode siap salin (cURL, PHP, JavaScript Fetch, Android Kotlin/OkHttp).
   - **Tab Endpoint & Live Tester**: Katalog lengkap seluruh endpoint API v1 dengan parameter, contoh response, snippet per endpoint, serta tombol **Kirim Request** untuk uji coba langsung.
   - **Tab Log Perubahan**: Audit trail gabungan Web & API dengan filter modul, aksi (`CREATE`, `UPDATE`, `DELETE`), sumber (`API`/`WEB`), rentang tanggal, pencarian, serta modal **Diff Sebelum vs Sesudah**.
   - **Tab Manajemen API Key** *(Khusus Admin/IT)*: Buat key baru, atur scope, whitelist IP, aktif/nonaktifkan, regenerate key, dan unduh **Postman Collection v2.1** (`GET /api_docs/postman`).

---

## 4. Sistem Audit Log Perubahan (`tb_master_change_logs`)

Setiap perubahan pada `tbpo_barang` dan `tbpo_suplier` (baik lewat Web UI maupun REST API) otomatis mencatat:
- **Kapan terjadi**: `created_at` (zona waktu `Asia/Jakarta`).
- **Aksi & Sumber**: `CREATE`, `UPDATE`, atau `DELETE`, serta `WEB` atau `API` + `http_method` & `endpoint`.
- **Siapa pelakunya**:
  - Dari Web UI: `Nama (username) [Jobdesk]` dari session user login.
  - Dari REST API: `Nama Aktor [API: Nama Client]` jika header `X-Actor-Name` dikirim, atau `API Client: Nama Client` jika tidak dikirim.
- **Perbandingan data**: `changed_fields` (daftar kolom berubah), `before_data` (snapshot JSON sebelum diubah/dihapus), dan `after_data` (snapshot JSON sesudah dibuat/diubah; `null` saat dihapus).

---

## 5. Daftar Endpoint REST API v1 & Cara Integrasi

**Base URL**: `<BASE_URL>/api/v1`

### Header Autentikasi & Pelacakan Aktor
```http
X-API-Key: <API_KEY_ANDA>
# atau
Authorization: Bearer <API_KEY_ANDA>

# Opsional untuk mencatat identitas staf/aplikasi pengubah pada audit log:
X-Actor-Name: Budi Santoso
X-Actor-Id: USR-014
Content-Type: application/json
Accept: application/json
```

### Daftar Endpoint

| Method | Endpoint | Scope | Keterangan |
|---|---|---|---|
| `GET` | `/api/v1/health` | Publik | Cek status server & waktu server |
| `GET` | `/api/v1/master-barang` | `master_barang:read` | Daftar barang + paginasi & filter (`q`, `kd_suplier`, `kelompok_dagang`, `is_active`, `is_lot`) |
| `POST` | `/api/v1/master-barang` | `master_barang:write` | Tambah barang baru (`kode_barang`, `nama_barang`, `kd_suplier` wajib) |
| `GET` | `/api/v1/master-barang/{id}` | `master_barang:read` | Detail barang berdasarkan `id_barang` |
| `GET` | `/api/v1/master-barang/kode/{kode_barang}` | `master_barang:read` | Detail barang berdasarkan `kode_barang` |
| `PUT` / `PATCH` | `/api/v1/master-barang/{id}` | `master_barang:write` | Update penuh (`PUT`) atau parsial (`PATCH`) data barang |
| `DELETE` | `/api/v1/master-barang/{id}` | `master_barang:write` | Hapus barang & simpan snapshot sebelum dihapus ke log |
| `GET` | `/api/v1/master-barang/logs` | `master_barang:read` | Riwayat perubahan semua Master Barang |
| `GET` | `/api/v1/master-barang/{id}/logs` | `master_barang:read` | Riwayat perubahan satu barang tertentu |
| `GET` | `/api/v1/master-supplier` | `master_supplier:read` | Daftar supplier (`q`, `pengakuan_konsinyasi`, paginasi, sorting) |
| `POST` | `/api/v1/master-supplier` | `master_supplier:write` | Tambah supplier baru (`kd_suplier`, `nama_suplier` wajib) |
| `GET` | `/api/v1/master-supplier/{id}` | `master_supplier:read` | Detail supplier berdasarkan `id` + jumlah relasi |
| `GET` | `/api/v1/master-supplier/kode/{kd_suplier}` | `master_supplier:read` | Detail supplier berdasarkan `kd_suplier` |
| `PUT` / `PATCH` | `/api/v1/master-supplier/{id}` | `master_supplier:write` | Update penuh (`PUT`) atau parsial (`PATCH`) data supplier |
| `DELETE` | `/api/v1/master-supplier/{id}` | `master_supplier:write` | Hapus supplier (tambahkan `?force=1` bila masih memiliki relasi barang/PO) |
| `GET` | `/api/v1/master-supplier/logs` | `master_supplier:read` | Riwayat perubahan semua Master Supplier |
| `GET` | `/api/v1/master-supplier/{id}/logs` | `master_supplier:read` | Riwayat perubahan satu supplier tertentu |
| `GET` | `/api/v1/change-logs` | `master_barang:read` \| `master_supplier:read` | Log perubahan gabungan Master Barang & Master Supplier |

### Contoh Integrasi (cURL)

```bash
# 1. Tambah Supplier Baru
curl -X POST "https://localhost/karismaerp/api/v1/master-supplier" \
  -H "X-API-Key: kerp_xxx" \
  -H "X-Actor-Name: Integrasi Purchasing" \
  -H "Content-Type: application/json" \
  -d '{
    "kd_suplier": "MITRA01",
    "nama_suplier": "PT. Mitra Agro Nusantara",
    "alamat_suplier": "Jl. Industri No. 88",
    "no_telpon": "031-8899001",
    "email": "halo@mitraagro.co.id",
    "pengakuan_konsinyasi": "SAAT_LPB",
    "note": "Registrasi awal supplier"
  }'

# 2. Tambah Barang Baru
curl -X POST "https://localhost/karismaerp/api/v1/master-barang" \
  -H "X-API-Key: kerp_xxx" \
  -H "X-Actor-Name: Integrasi Gudang" \
  -H "Content-Type: application/json" \
  -d '{
    "kode_barang": "BRG-MITRA-01",
    "kd_suplier": "MITRA01",
    "nama_barang": "PUPUK ORGANIK CAIR 1L",
    "satuan": "BTL",
    "stock_minimum": 20,
    "hpp_average": "T"
  }'

# 3. Update Parsial Barang (PATCH)
curl -X PATCH "https://localhost/karismaerp/api/v1/master-barang/1" \
  -H "X-API-Key: kerp_xxx" \
  -H "X-Actor-Name: Admin Gudang" \
  -H "Content-Type: application/json" \
  -d '{"stock_minimum": 35, "note": "Penyesuaian buffer stok"}'

# 4. Cek Audit Log Perubahan
curl -X GET "https://localhost/karismaerp/api/v1/change-logs?module=master_barang&action=UPDATE" \
  -H "X-API-Key: kerp_xxx"
```
