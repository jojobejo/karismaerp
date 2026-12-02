# Audit migrasi database kiupobaru

Sumber: `db_kiupobaru`. Tujuan: `kiucoid_karismaerp_local`. Waktu audit: 2026-11-30T19:30:21.195758+07:00.

Audit ini baca-saja. Belum ada perubahan skema maupun data pada kedua database.

- Objek sumber: 106; tujuan: 339.
- Nama tabel sama: 47; objek hanya di sumber: 59; hanya di tujuan: 292.
- Kesamaan field meliputi tipe, NULL, default, extra, charset, collation, ekspresi generated, dan komentar.
- Posisi field tersedia di audit.json; urutan field tidak dianggap sebagai perbedaan definisi.
- Kesamaan ID memakai PRIMARY KEY sumber bila kolom tersedia di tujuan serta nilainya unik dan tidak NULL di tujuan. PK yang tidak terpasang di tujuan tetap dilaporkan. Nilai field bersama dibandingkan secara biner dan NULL-safe.
- Field bersama bernilai sama belum membuktikan kedua baris adalah entitas bisnis yang sama.
- Audit lintas tabel bukan snapshot transaksi tunggal; ulangi saat aplikasi berhenti menulis sebelum eksekusi migrasi.

## Ringkasan tabel dengan nama sama

| Tabel | Baris sumber / tujuan | Field sama / beda / hanya sumber / hanya tujuan | ID sama / nilai berbeda |
|---|---:|---:|---:|
| `tbpo_barang` | 3966 / 7966 | 38 / 1 / 0 / 3 | 3966 / 3966 |
| `tbpo_barang_nk` | 949 / 875 | 14 / 2 / 1 / 0 | 875 / 813 |
| `tbpo_barang_nk_lokasi` | 9 / 9 | 1 / 1 / 0 / 0 | 9 / 0 |
| `tbpo_detail_po` | 8918 / 9 | 29 / 1 / 1 / 0 | 9 / 9 |
| `tbpo_detail_po_nk` | 2189 / 0 | 12 / 7 / 4 / 0 | 0 / 0 |
| `tbpo_detail_req` | 6816 / 0 | 11 / 4 / 0 / 0 | 0 / 0 |
| `tbpo_diskon` | 1902 / 0 | 4 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_diskon_merk` | 0 / 0 | 7 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_file_bukti_beli` | 1398 / 0 | 6 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_file_nk` | 34 / 0 | 6 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_formula` | 0 / 0 | 11 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_formula_result` | 0 / 0 | 9 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_formula_variable` | 0 / 0 | 9 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_generate_kd` | 1916 / 0 | 2 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_generate_kd_ponk` | 4290 / 0 | 2 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_generateqrcode` | 810 / 0 | 2 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_kat_br` | 2 / 2 | 3 / 1 / 0 / 0 | 2 / 0 |
| `tbpo_note_barang` | 3886 / 0 | 5 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_note_direktur` | 40980 / 21 | 8 / 1 / 0 / 0 | 21 / 21 |
| `tbpo_note_pembelian` | 1554 / 0 | 4 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_notetemplate` | 35 / 34 | 9 / 1 / 0 / 0 | 34 / 34 |
| `tbpo_nt_tmp_pembelian` | 2 / 0 | 3 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_po` | 3933 / 7 | 22 / 1 / 1 / 0 | 7 / 7 |
| `tbpo_po_nk` | 1397 / 0 | 13 / 7 / 4 / 0 | 0 / 0 |
| `tbpo_realisasi_detail_po_nk` | 1 / 0 | 17 / 1 / 2 / 0 | 0 / 0 |
| `tbpo_realisasi_harganyata_log` | 11 / 0 | 7 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_realisasi_po_nk` | 1 / 0 | 6 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_req_masterbarang` | 20 / 0 | 4 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_req_nk` | 4271 / 0 | 9 / 4 / 3 / 0 | 0 / 0 |
| `tbpo_satuan` | 25 / 23 | 1 / 1 / 0 / 0 | 23 / 0 |
| `tbpo_set_note` | 0 / 0 | 1 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_set_tax` | 4 / 4 | 1 / 1 / 0 / 0 | 4 / 0 |
| `tbpo_sosialisasi` | 2 / 2 | 5 / 1 / 0 / 0 | 2 / 2 |
| `tbpo_suplier` | 309 / 307 | 0 / 8 / 0 / 2 | 307 / 2 |
| `tbpo_tmp_diskon` | 1 / 0 | 4 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_tmp_item` | 7 / 0 | 17 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_tmp_item_nk` | 2 / 0 | 13 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_tmp_note_barang` | 1 / 0 | 3 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_tmp_tax` | 2 / 0 | 2 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_tracking_po` | 0 / 0 | 3 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_transaksi` | 12069 / 0 | 14 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_transaksi_tmp` | 10 / 0 | 14 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_transaksi_trashbin` | 215 / 0 | 13 / 1 / 0 / 0 | 0 / 0 |
| `tbpo_user` | 36 / 32 | 6 / 1 / 3 / 0 | 31 / 31 |
| `tbq_module` | 0 / 0 | 7 / 1 / 0 / 0 | 0 / 0 |
| `tbq_review_pic` | 0 / 0 | 7 / 1 / 0 / 0 | 0 / 0 |
| `tbq_review_q` | 0 / 0 | 6 / 1 / 0 / 0 | 0 / 0 |

## Rincian field pada tabel dengan nama sama

### tbpo_barang

- sama: `berat`, `bhn_aktif`, `golongan`, `grup`, `hpp_average`, `hpp_fifo`, `hpp_lifo`, `is_active`, `is_beli`, `is_inventori`, `is_jual`, `is_lot`, `isi`, `kategori_barang`, `kd_suplier`, `kelompok`, `kelompok_barang`, `kelompok_dagang`, `kemasan`, `kode_akun_harga_pokok`, `kode_akun_pengiriman_beli`, `kode_akun_pengiriman_jual`, `kode_akun_penjualan`, `kode_akun_persediaan`, `kode_akun_retur_penjualan`, `kode_barang`, `komposisi`, `kubikasi`, `lebar`, `merk_barang`, `nama_barang`, `panjang`, `produk_fokus`, `produsen`, `satuan`, `spesifikasi_merk`, `stock_minimum`, `tinggi`.
- berbeda: `id_barang`.
- hanya_sumber: tidak ada.
- hanya_tujuan: `min_margin_percent`, `note_barang`, `notepo`.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_barang']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `berat`: 3420, `bhn_aktif`: 3966, `golongan`: 2, `grup`: 2, `is_beli`: 1, `is_inventori`: 1, `is_jual`: 1, `is_lot`: 3966, `isi`: 2609, `kategori_barang`: 3966, `kd_suplier`: 3806, `kelompok`: 2, `kelompok_barang`: 3966, `kelompok_dagang`: 3966, `kemasan`: 2607, `kode_akun_harga_pokok`: 1456, `kode_akun_pengiriman_beli`: 1445, `kode_akun_pengiriman_jual`: 1445, `kode_akun_penjualan`: 1456, `kode_akun_persediaan`: 1456, `kode_akun_retur_penjualan`: 1444, `kode_barang`: 3966, `komposisi`: 2, `kubikasi`: 954, `lebar`: 3966, `merk_barang`: 3966, `nama_barang`: 3943, `panjang`: 3966, `produk_fokus`: 3966, `produsen`: 2, `satuan`: 3966, `spesifikasi_merk`: 2, `stock_minimum`: 174, `tinggi`: 3966.
  - `id_barang` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_barang_nk

- sama: `create_at`, `descnk`, `gbr_barang`, `inputer`, `kat_barang`, `kd_barang`, `kd_br_adm`, `kd_lokasi`, `last_updated`, `minimum_stock`, `nama_barang`, `qrcode_data`, `qrcode_path`, `update_at`.
- berbeda: `id_brg_nk`, `satuan`.
- hanya_sumber: `status_master`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_brg_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `descnk`: 5, `inputer`: 7, `kd_lokasi`: 1, `minimum_stock`: 15, `nama_barang`: 3, `update_at`: 813.
  - `id_brg_nk` (sumber → tujuan): EXTRA: `auto_increment` → ``.
  - `satuan` (sumber → tujuan): COLUMN_TYPE: `int(5)` → `int(11)`.

### tbpo_barang_nk_lokasi

- sama: `nama_lokasi`.
- berbeda: `id_lokasi`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_lokasi']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_lokasi` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_detail_po

- sama: `create_at`, `diskon_satuan_kecil`, `harga_satuan_exclude`, `harga_satuan_kecil`, `harga_satuan_kecil_exclude`, `harga_satuan_kecil_setelah_diskon`, `hrg_diskon`, `hrg_satuan`, `hrg_total`, `hrg_total_diskon`, `id_diskon_merk`, `is_bonus`, `isi`, `kd_barang`, `kd_po`, `kd_suplier`, `kd_user`, `kemasan`, `keterangan_bonus`, `keterangan_harga_ppn`, `nama_barang`, `no_po`, `nominal_diskon`, `qty`, `qty_kecil`, `satuan`, `satuan_diskon`, `tgl_transaksi`, `total_harga_setelah_diskon`.
- berbeda: `id_det_po`.
- hanya_sumber: `no_urut`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_det_po']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `create_at`: 9, `harga_satuan_exclude`: 9, `harga_satuan_kecil`: 9, `harga_satuan_kecil_exclude`: 9, `harga_satuan_kecil_setelah_diskon`: 9, `hrg_diskon`: 9, `hrg_satuan`: 9, `hrg_total`: 9, `hrg_total_diskon`: 9, `isi`: 9, `kd_barang`: 9, `kd_po`: 9, `kd_suplier`: 9, `kd_user`: 9, `kemasan`: 9, `keterangan_harga_ppn`: 9, `nama_barang`: 9, `no_po`: 9, `qty`: 8, `qty_kecil`: 9, `satuan`: 8, `tgl_transaksi`: 9, `total_harga_setelah_diskon`: 9.
  - `id_det_po` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_detail_po_nk

- sama: `create_at`, `deskripsi`, `gbr_produk`, `kat_barang`, `kd_barang`, `kd_bsys`, `kd_po_nk`, `kd_po_req`, `kd_user`, `keterangan`, `nama_barang`, `tgl_transaksi`.
- berbeda: `hrg_nyata`, `hrg_satuan`, `id_det_po_nk`, `qty`, `satuan`, `total_harga`, `total_nyata`.
- hanya_sumber: `source_draft_id`, `source_material_id`, `source_module`, `source_reference`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_det_po_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `hrg_nyata` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.
  - `hrg_satuan` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.
  - `id_det_po_nk` (sumber → tujuan): EXTRA: `auto_increment` → ``.
  - `qty` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`.
  - `satuan` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`.
  - `total_harga` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.
  - `total_nyata` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.

### tbpo_detail_req

- sama: `create_at`, `deskripsi`, `kat_barang`, `kd_barang`, `kd_bsys`, `kd_po_nk`, `kd_user`, `keterangan`, `nama_barang`, `status`, `tgl_transaksi`.
- berbeda: `id_det_po_nk`, `qty`, `satuan`, `sts_done`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_det_po_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_det_po_nk` (sumber → tujuan): EXTRA: `auto_increment` → ``.
  - `qty` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`.
  - `satuan` (sumber → tujuan): COLUMN_TYPE: `int(2)` → `int(11)`.
  - `sts_done` (sumber → tujuan): COLUMN_TYPE: `int(2)` → `int(11)`.

### tbpo_diskon

- sama: `kd_po`, `kd_suplier`, `keterangan`, `nominal`.
- berbeda: `id_diskon`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_diskon']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_diskon` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_diskon_merk

- sama: `created_at`, `created_by`, `merk_barang`, `no_po`, `nominal_diskon`, `satuan_diskon`, `updated_at`.
- berbeda: `id_diskon`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_diskon']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_diskon` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_file_bukti_beli

- sama: `create_at`, `file_name`, `file_uploaded`, `kd_po_nk`, `keterangan`, `user_upload`.
- berbeda: `id_fk_bukti`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_fk_bukti']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_fk_bukti` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_file_nk

- sama: `create_at`, `file_name`, `file_uploaded`, `kd_po_nk`, `keterangan`, `user_upload`.
- berbeda: `id_file_nk`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_file_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_file_nk` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_formula

- sama: `created_at`, `decimal_place`, `deskripsi`, `formula_expression`, `kode_formula`, `nama_formula`, `output_label`, `output_unit`, `rounding_mode`, `status`, `updated_at`.
- berbeda: `id_formula`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_formula']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_formula` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_formula_result

- sama: `created_at`, `created_by`, `formula_expression`, `id_formula`, `id_po_detail`, `input_json`, `result_label`, `result_unit`, `result_value`.
- berbeda: `id_result`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_result']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_result` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_formula_variable

- sama: `created_at`, `default_value`, `id_formula`, `input_type`, `is_required`, `sort_order`, `unit`, `variable_key`, `variable_label`.
- berbeda: `id_variable`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_variable']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_variable` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_generate_kd

- sama: `create_at`, `kd_barang`.
- berbeda: `id`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_generate_kd_ponk

- sama: `create_at`, `kd_barang`.
- berbeda: `id`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_generateqrcode

- sama: `create_at`, `kd_qrcode`.
- berbeda: `id_gqrcode`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_gqrcode']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_gqrcode` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_kat_br

- sama: `kd_kat`, `keterangan`, `nama_kategori`.
- berbeda: `id_kat_br`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_kat_br']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_kat_br` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_note_barang

- sama: `color_box`, `create_at`, `isi_note`, `kd_po`, `kd_suplier`.
- berbeda: `id_nt_barang`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_nt_barang']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_nt_barang` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_note_direktur

- sama: `create_at`, `isi_note`, `kd_po`, `kd_user`, `log_create`, `nama_user`, `note_for`, `update_status`.
- berbeda: `id_note`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_note']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `create_at`: 7, `isi_note`: 15, `kd_po`: 21, `kd_user`: 18, `log_create`: 21, `nama_user`: 18.
  - `id_note` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_note_pembelian

- sama: `create_at`, `kd_po`, `kd_user`, `keterangan`.
- berbeda: `id_nt_pembelian`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_nt_pembelian']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_nt_pembelian` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_notetemplate

- sama: `alamat_ship`, `cp_shipment`, `create_at`, `kd_nt_template`, `ket_1`, `ket_2`, `nama_note`, `no_cp`, `shipment_to`.
- berbeda: `id_nt_template`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_nt_template']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `create_at`: 34.
  - `id_nt_template` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_nt_tmp_pembelian

- sama: `create_at`, `kd_user`, `keterangan`.
- berbeda: `id_tmp_nt_pembelian`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_tmp_nt_pembelian']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_tmp_nt_pembelian` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_po

- sama: `acc_with`, `create_at`, `gdg_pengiriman`, `hrg_pajak`, `jml_item`, `kd_po`, `kd_printout_note`, `kd_suplier`, `keterangan_harga_ppn`, `no_po`, `status`, `tax`, `tgl_perubahan_po`, `tgl_transaksi`, `tmpo_pembayaran`, `top`, `total_harga`, `total_harga_diskon`, `total_harga_diskon_exlude`, `total_harga_diskon_include`, `total_harga_exlude`, `total_harga_include`.
- berbeda: `id_po`.
- hanya_sumber: `id_suplier`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_po']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `acc_with`: 3, `create_at`: 7, `gdg_pengiriman`: 5, `hrg_pajak`: 3, `jml_item`: 4, `kd_po`: 7, `kd_suplier`: 7, `keterangan_harga_ppn`: 7, `no_po`: 7, `status`: 1, `tax`: 3, `tgl_transaksi`: 7, `tmpo_pembayaran`: 7, `total_harga`: 7, `total_harga_diskon`: 7, `total_harga_diskon_exlude`: 7, `total_harga_diskon_include`: 7, `total_harga_exlude`: 7, `total_harga_include`: 7.
  - `id_po` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_po_nk

- sama: `acc_with`, `acc_with_kadep`, `create_at`, `departemen`, `kd_po_nk`, `kd_po_req`, `kd_user`, `nm_user`, `nopo`, `status`, `status_hrg_nyata`, `tgl_transaksi`, `tj_pembelian`.
- berbeda: `hrg_nyata`, `hrg_pajak`, `id_po_nk`, `jml_item`, `jns_po`, `tax`, `total_harga`.
- hanya_sumber: `source_module`, `source_reference`, `source_spk_no`, `source_spk_version`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_po_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `hrg_nyata` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.
  - `hrg_pajak` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.
  - `id_po_nk` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`; EXTRA: `auto_increment` → ``.
  - `jml_item` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`.
  - `jns_po` (sumber → tujuan): COLUMN_TYPE: `int(5)` → `int(11)`.
  - `tax` (sumber → tujuan): COLUMN_TYPE: `int(3)` → `int(11)`.
  - `total_harga` (sumber → tujuan): COLUMN_TYPE: `int(25)` → `int(11)`.

### tbpo_realisasi_detail_po_nk

- sama: `alasan_realisasi`, `approved_at`, `approved_by`, `created_at`, `created_by`, `harga_nyata`, `harga_pengajuan`, `id_det_po_nk`, `kd_po_nk`, `qty_nyata`, `qty_pengajuan`, `selisih_harga`, `status_approval_harga`, `total_nyata`, `total_pengajuan`, `updated_at`, `updated_by`.
- berbeda: `id_realisasi_detail`.
- hanya_sumber: `catatan_keputusan_harga`, `harga_dipakai_lifo`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_realisasi_detail']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_realisasi_detail` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_realisasi_harganyata_log

- sama: `aksi`, `created_at`, `id_det_po_nk`, `kd_po_nk`, `kd_user`, `keterangan`, `nama_user`.
- berbeda: `id_log`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_log']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_log` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_realisasi_po_nk

- sama: `created_at`, `created_by`, `kd_po_nk`, `status_realisasi`, `updated_at`, `updated_by`.
- berbeda: `id_realisasi_po`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_realisasi_po']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_realisasi_po` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_req_masterbarang

- sama: `deskripsi`, `nama_barang`, `req_by`, `satuan`.
- berbeda: `id_reqmbarang`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_reqmbarang']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_reqmbarang` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_req_nk

- sama: `acc_with`, `create_at`, `departemen`, `kd_po_nk`, `kd_user`, `nm_user`, `tgl_ambil`, `tgl_transaksi`, `tj_pembelian`.
- berbeda: `id_po_nk`, `jml_item`, `jns_po`, `status`.
- hanya_sumber: `kadep_submitted_at`, `pickup_approval_requested_at`, `purchasing_opened_at`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_po_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_po_nk` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`; EXTRA: `auto_increment` → ``.
  - `jml_item` (sumber → tujuan): COLUMN_TYPE: `int(12)` → `int(11)`.
  - `jns_po` (sumber → tujuan): COLUMN_TYPE: `int(5)` → `int(11)`.
  - `status` (sumber → tujuan): COLUMN_TYPE: `varchar(50)` → `varchar(25)`.

### tbpo_satuan

- sama: `nm_satuan`.
- berbeda: `id_satuan`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_satuan']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_satuan` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_set_note

- sama: `note`.
- berbeda: `id_set_note`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_set_note']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_set_note` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_set_tax

- sama: `nm_tax`.
- berbeda: `id_tax`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_tax']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_tax` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_sosialisasi

- sama: `create_at`, `done_at`, `kd_user`, `module`, `status_nkomersil`.
- berbeda: `id`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `done_at`: 2.
  - `id` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_suplier

- sama: tidak ada.
- berbeda: `alamat_suplier`, `email`, `gbr_logo`, `id_suplier`, `kd_suplier`, `nama_suplier`, `no_fax`, `no_telpon`.
- hanya_sumber: tidak ada.
- hanya_tujuan: `id`, `pengakuan_konsinyasi`.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_suplier']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `alamat_suplier`: 2, `kd_suplier`: 1, `nama_suplier`: 1.
  - `alamat_suplier` (sumber → tujuan): COLUMN_TYPE: `text` → `varchar(255)`; IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.
  - `email` (sumber → tujuan): IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.
  - `gbr_logo` (sumber → tujuan): IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.
  - `id_suplier` (sumber → tujuan): IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`; EXTRA: `auto_increment` → ``.
  - `kd_suplier` (sumber → tujuan): COLUMN_TYPE: `varchar(25)` → `varchar(255)`; IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.
  - `nama_suplier` (sumber → tujuan): COLUMN_TYPE: `text` → `varchar(255)`; IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.
  - `no_fax` (sumber → tujuan): COLUMN_TYPE: `text` → `varchar(255)`; IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.
  - `no_telpon` (sumber → tujuan): COLUMN_TYPE: `text` → `varchar(255)`; IS_NULLABLE: `NO` → `YES`; COLUMN_DEFAULT: `None` → `NULL`.

### tbpo_tmp_diskon

- sama: `create_at`, `kd_suplier`, `nama_diskon`, `nominal`.
- berbeda: `id_tmp_diskon`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_tmp_diskon']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_tmp_diskon` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_tmp_item

- sama: `harga_satuan`, `harga_satuan_exclude`, `harga_satuan_kecil`, `harga_satuan_kecil_exclude`, `is_bonus`, `isi`, `kd_user`, `kemasan`, `keterangan_bonus`, `keterangan_harga_ppn`, `kode_barang`, `kode_suplier`, `nama_barang`, `qty`, `qty_kecil`, `satuan`, `total_harga`.
- berbeda: `id_tmp`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_tmp']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_tmp` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_tmp_item_nk

- sama: `create_at`, `deskripsi`, `hrg_satuan`, `jnis_po`, `kat_barang`, `kd_barang`, `kd_bsys`, `kd_user`, `keterangan`, `nama_barang`, `qty`, `satuan`, `total_harga`.
- berbeda: `id_tmp_nk`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_tmp_nk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_tmp_nk` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_tmp_note_barang

- sama: `create_at`, `isi_note`, `kd_suplier`.
- berbeda: `id_nt_tmp_barang`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_nt_tmp_barang']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_nt_tmp_barang` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_tmp_tax

- sama: `kd_suplier`, `tax`.
- berbeda: `id_tmp_tax`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_tmp_tax']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_tmp_tax` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_tracking_po

- sama: `createat`, `kd_po`, `status`.
- berbeda: `id_po_tracking`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_po_tracking']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_po_tracking` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_transaksi

- sama: `create_at`, `inputer`, `kat_barang`, `kd_akun`, `kd_barang`, `kd_barangsys`, `kd_po_nk`, `keterangan`, `last_updated_by`, `req_by`, `satuan`, `tgl_transaksi`, `tr_qty`, `update_at`.
- berbeda: `id_transnk`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_transnk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_transnk` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_transaksi_tmp

- sama: `create_at`, `hrg_satuan`, `inputer`, `kat_barang`, `kd_akun`, `kd_barang`, `kd_barangsys`, `kd_po_nk`, `keterangan`, `last_updated_by`, `satuan`, `status`, `tr_qty`, `update_at`.
- berbeda: `id_transnk`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_transnk']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_transnk` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_transaksi_trashbin

- sama: `create_at`, `inputer`, `kat_barang`, `kd_akun`, `kd_barang`, `kd_barangsys`, `kd_po_nk`, `keterangan`, `last_updated_by`, `req_by`, `satuan`, `tgl_transaksi`, `tr_qty`.
- berbeda: `id_trashbin`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_trashbin']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_trashbin` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbpo_user

- sama: `aksess_lv`, `departement`, `kode_user`, `nama_user`, `password`, `username`.
- berbeda: `id_user`.
- hanya_sumber: `id_jobdesk`, `jabatan`, `permissions_configured`.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_user']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): `aksess_lv`: 2, `departement`: 3, `kode_user`: 2, `nama_user`: 5, `password`: 31, `username`: 4.
  - `id_user` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbq_module

- sama: `create_at`, `kd_module`, `lastupdated`, `m_status`, `nm_module`, `type_m`, `update_at`.
- berbeda: `id_qmodule`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_qmodule']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_qmodule` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbq_review_pic

- sama: `create_at`, `inputer`, `isi_review`, `kd_module`, `kd_reviewq`, `nilai`, `update_at`.
- berbeda: `id_review`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_review']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_review` (sumber → tujuan): EXTRA: `auto_increment` → ``.

### tbq_review_q

- sama: `create_at`, `inputer`, `kd_module`, `kd_reviewq`, `question`, `update_at`.
- berbeda: `id_reviewq`.
- hanya_sumber: tidak ada.
- hanya_tujuan: tidak ada.
- Indeks identik: tidak; rincian tersedia di audit.json.
- PK sumber: ['id_reviewq']; PK tujuan: []; kualitas calon kunci tujuan: {'duplicate_groups': 0, 'null_keys': 0}.
- Perbedaan nilai pada ID sama (field: jumlah baris): tidak ada.
  - `id_reviewq` (sumber → tujuan): EXTRA: `auto_increment` → ``.

## Objek hanya di sumber

- `tbpo_admin_activity_log` (BASE TABLE, 0 baris).
- `tbpo_arsip_evident_ponk` (BASE TABLE, 0 baris).
- `tbpo_jasa_addition` (BASE TABLE, 0 baris).
- `tbpo_jasa_addition_approval` (BASE TABLE, 0 baris).
- `tbpo_jasa_approval` (BASE TABLE, 0 baris).
- `tbpo_jasa_bast` (BASE TABLE, 0 baris).
- `tbpo_jasa_batch_reservation` (BASE TABLE, 0 baris).
- `tbpo_jasa_biaya` (BASE TABLE, 0 baris).
- `tbpo_jasa_biaya_aktual` (BASE TABLE, 0 baris).
- `tbpo_jasa_cost_audit` (BASE TABLE, 0 baris).
- `tbpo_jasa_dokumen` (BASE TABLE, 0 baris).
- `tbpo_jasa_draft_pembelian` (BASE TABLE, 0 baris).
- `tbpo_jasa_evaluation` (BASE TABLE, 0 baris).
- `tbpo_jasa_evaluation_audit` (BASE TABLE, 0 baris).
- `tbpo_jasa_file` (BASE TABLE, 0 baris).
- `tbpo_jasa_log_aktivitas` (BASE TABLE, 0 baris).
- `tbpo_jasa_material` (BASE TABLE, 0 baris).
- `tbpo_jasa_material_usulan` (BASE TABLE, 0 baris).
- `tbpo_jasa_note` (BASE TABLE, 0 baris).
- `tbpo_jasa_notifikasi` (BASE TABLE, 0 baris).
- `tbpo_jasa_number_counter` (BASE TABLE, 0 baris).
- `tbpo_jasa_payment` (BASE TABLE, 0 baris).
- `tbpo_jasa_payment_audit` (BASE TABLE, 0 baris).
- `tbpo_jasa_pickup_detail` (BASE TABLE, 0 baris).
- `tbpo_jasa_pickup_request` (BASE TABLE, 0 baris).
- `tbpo_jasa_progress` (BASE TABLE, 0 baris).
- `tbpo_jasa_progress_action` (BASE TABLE, 0 baris).
- `tbpo_jasa_progress_evidence` (BASE TABLE, 0 baris).
- `tbpo_jasa_purchase_adjustment` (BASE TABLE, 0 baris).
- `tbpo_jasa_purchase_receipt` (BASE TABLE, 0 baris).
- `tbpo_jasa_purchase_submission` (BASE TABLE, 0 baris).
- `tbpo_jasa_purchase_submission_detail` (BASE TABLE, 0 baris).
- `tbpo_jasa_request` (BASE TABLE, 0 baris).
- `tbpo_jasa_request_detail` (BASE TABLE, 0 baris).
- `tbpo_jasa_revisi` (BASE TABLE, 0 baris).
- `tbpo_jasa_scope` (BASE TABLE, 0 baris).
- `tbpo_jasa_spk` (BASE TABLE, 0 baris).
- `tbpo_jasa_spk_archive` (BASE TABLE, 0 baris).
- `tbpo_jasa_spk_change` (BASE TABLE, 0 baris).
- `tbpo_jasa_spk_change_approval` (BASE TABLE, 0 baris).
- `tbpo_jasa_spk_change_item` (BASE TABLE, 0 baris).
- `tbpo_jasa_spk_revision` (BASE TABLE, 0 baris).
- `tbpo_jasa_stock_allocation` (BASE TABLE, 0 baris).
- `tbpo_jasa_stock_receipt` (BASE TABLE, 0 baris).
- `tbpo_jasa_stock_receipt_detail` (BASE TABLE, 0 baris).
- `tbpo_jasa_vendor_comparison` (BASE TABLE, 0 baris).
- `tbpo_jobdesk` (BASE TABLE, 2 baris).
- `tbpo_req_nk_supporting_file` (BASE TABLE, 0 baris).
- `tbpo_stock_lifo_allocation` (BASE TABLE, 6115 baris).
- `tbpo_stock_lifo_batch_nk` (BASE TABLE, 2692 baris).
- `tbpo_stock_lifo_harga_log` (BASE TABLE, 3 baris).
- `tbpo_stock_lifo_rebuild_issue` (BASE TABLE, 746 baris).
- `tbpo_stock_opname_nk` (BASE TABLE, 0 baris).
- `tbpo_stock_opname_nk_detail` (BASE TABLE, 0 baris).
- `tbpo_tmp_diskon_nk` (BASE TABLE, 0 baris).
- `tbpo_tmp_po_shipment` (BASE TABLE, 0 baris).
- `tbpo_user_permission` (BASE TABLE, 0 baris).
- `tbpo_vendor_jasa` (BASE TABLE, 0 baris).
- `v_stockbarangnk` (VIEW, 943 baris).
