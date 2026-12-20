# Import Master Customer Acak

## Tujuan

Menambahkan banyak kontak baru ke Master Customer Acak dari satu file Excel melalui halaman `sales_order/customer_acak`.

## Cara menggunakan

1. Buka halaman Master Customer Acak, lalu pilih **Import Customer Acak**.
2. Unduh template yang disediakan.
3. Isi satu kontak per baris mulai dari baris kedua. Jangan mengubah nama kolom pada baris pertama.
4. Unggah file `.xlsx`, `.xls`, atau `.csv`, lalu pilih **Proses Import**.

Kolom wajib adalah `Kode Customer Acak`, `Nama Toko`, dan `Kontak Person`. Kolom opsional: `Kode Customer Induk`, `Alamat`, `Kota`, `NIK`, dan `NPWP`. Kolom juga menerima nama field database seperti `kd_customer` dan `kontak_person`.

## Validasi dan hasil

- Kode customer disimpan dengan huruf kapital dan harus unik.
- Baris tanpa kode, nama toko, atau kontak person dilewati.
- Kode yang sudah ada atau berulang di dalam file dilewati.
- Kegagalan saat penyimpanan membatalkan seluruh batch agar tidak tersimpan sebagian.
- Halaman menampilkan jumlah kontak yang berhasil ditambahkan dan ringkasan baris yang dilewati.
- NPWP kosong disimpan dengan nilai `000000000000000`, mengikuti perilaku form tambah satuan.

## Struktur template

| Kode Customer Acak | Nama Toko | Kode Customer Induk | Kontak Person | Alamat | Kota | NIK | NPWP |
|---|---|---|---|---|---|---|---|
| CONTOH01AC | Nama Toko Contoh | CONTOH01 | Nama Penerima | Alamat toko | Jakarta | 0123456789012345 | 000000000000000 |
