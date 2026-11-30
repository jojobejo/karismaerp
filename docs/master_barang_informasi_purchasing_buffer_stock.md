# Informasi Purchasing (Master Barang) & Buffer Stock Box/Pcs

## Ringkasan
- Tab baru **Informasi Purchasing** di `master_barang` / `purchase/listBarang`.
- Field **Note Barang** (Dead Stock / Slow Moving) dan **Note PO** (SP / TP), disimpan di `tbpo_barang`.
- `stock/buffer` menampilkan kedua status tersebut dan memisahkan Qty Box & Qty Pcs untuk 5 metrik.

## Skema Database (`tbpo_barang`)
| Kolom | Tipe | Nilai |
|---|---|---|
| `note_barang` | VARCHAR(30) | `''`, `DEAD_STOCK`, `SLOW_MOVING` |
| `notepo` | VARCHAR(10) | `''`, `SP`, `TP` |

- Auto-migrasi: `M_LaporanPurchasing::ensure_schema()` (dipanggil di `master_barang` & `C_Stock`).
- Script manual: `db/migrations/2026_11_30_tbpo_barang_informasi_purchasing.sql`.

## Aturan Bisnis
- Note Barang: **pilih salah satu** atau kosong (normal). Begitu juga Note PO.
- Hak edit tab Informasi Purchasing: **Purchasing & Admin saja** (`can_edit_purchasing_master_barang()`).
  - Role lain (Keuangan, Logistik) tetap bisa simpan field lain; nilai Note Barang/Note PO **tidak ikut diubah** (diabaikan di server).
- Validasi server: nilai di luar whitelist disimpan sebagai `''`.

## Rumus Buffer Stock
- **Isi per Box** = `panjang × lebar × tinggi`; jika 0 → `isi`; jika 0 → `1`.
- **Qty Box** = `floor(qty / isi_per_box)`; **Qty Pcs** = `qty mod isi_per_box`.
- Diterapkan pada: Min Buffer, Stok Fisik, Reserved, Available, Defisit, Rekomendasi Reorder.
- **Rekomendasi Reorder** = Defisit, dipecah dengan **pembulatan ke bawah** (Box) + sisa (Pcs).
- Defisit = `max(0, stock_minimum − available)`.

> Catatan: prioritas berubah dari sebelumnya (`isi` lebih dulu) menjadi dimensi P×L×T lebih dulu. Halaman `stock` (list & detail) yang memakai `_isiExpr()` ikut terpengaruh.

## Endpoint
| Route | Perubahan |
|---|---|
| `master_barang/detail`, `/list` | Mengembalikan `note_barang`, `notepo` |
| `master_barang/store`, `/update` | Menerima `note_barang`, `notepo` |
| `stock/buffer/items`, `/summary` | Filter baru `note_barang`, `notepo`; field `*_box`, `*_pcs`, `dimensi_label`, label note |
| `stock/buffer/export` | Kolom CSV Box/Pcs + Note Barang + Note PO + Dimensi |

## File yang Diubah
- `application/models/M_LaporanPurchasing.php`
- `application/models/M_Keuangan.php`
- `application/models/M_Stock.php`
- `application/controllers/keuangan/C_Keuangan.php`
- `application/controllers/stock/C_Stock.php`
- `application/views/content/keuangan/master_barang.php`
- `application/views/content/keuangan/ajax/ajax_master_barang.php`
- `application/views/content/stock/stock_buffer.php`

## Cara Uji
1. Login sebagai Purchasing → `master_barang` → pilih barang → tab Informasi Purchasing → centang Dead Stock + SP → Rekam.
2. Login sebagai Keuangan/Logistik → tab tampil terkunci (read-only).
3. Buka `stock/buffer` → badge muncul di kolom Note; uji filter Note Barang / Note PO; cek Box/Pcs sesuai dimensi.
4. Export CSV → pastikan kolom Box/Pcs dan note terisi.
