# Penggunaan sinkronisasi PO DONE

Nama tabel internal modul telah disesuaikan menjadi `tbpo_sync_*`. Cara penggunaan, URL, tombol, ID record, dan riwayat yang sudah tersimpan tetap sama.

## Melihat PO

1. Selesaikan proses PO pada `kiupobaru_dev` melalui `postatus` sampai status DONE.
2. Tunggu jadwal sinkronisasi berikutnya, maksimal sekitar 5 menit ditambah durasi proses. Komputer harus aktif, akun scheduler login, serta Apache dan MySQL berjalan.
3. Buka `ics/icspo`. Tab **Data PO** menyajikan PO tersimpan; tab **Data PO Supplier** menyaring rincian barang berdasarkan supplier.
4. Untuk pemeriksaan segera, buka **Riwayat sinkronisasi PO dan konflik**, lalu **Sinkronkan sekarang**. Tombol hanya tersedia bagi pengguna berizin edit Data PO.
5. Gunakan **Log PO** pada baris Data PO/Data PO Supplier untuk membuka record terkait.

DONE pada sumber berarti proses PO selesai, bukan barang sudah diterima. Status Belum/Partial/Done pada penerimaan tetap dihitung dari LPB ERP.

## Membaca log

Halaman `ics/po-sync-history` menyediakan filter kode PO dan kondisi record. Klik **Buka log** untuk melihat sebelum/sesudah dan kolom yang berubah. Record berisi entitas header, detail, produk, supplier, pre PO, diskon, invoice, atau dokumen PO lengkap (`po`). Angka ID pada record ERP berbeda dengan ID sumber karena ID ERP dibuat lokal.

- APPLIED: snapshot telah diterapkan.
- CONFLICT: sumber berubah setelah draft/LPB; perubahan sudah tercatat, operasional belum ditimpa.
- NEEDS_MAPPING: identitas supplier belum pasti. Supplier sementara bertuliskan **Perlu verifikasi supplier**. Perbaiki ID supplier PO di sumber, lalu sinkronkan kembali.
- SOURCE_MISSING: PO pernah diimpor, tetapi tidak ditemukan pada pemindaian sumber lengkap. Periksa aplikasi sumber dan riwayatnya.
- DELETED: detail dihapus dari sumber dan proyeksi operasional; jejak sebelumnya tetap tersimpan.

Daftar eksekusi terakhir menunjukkan SUCCESS, PARTIAL, atau FAILED. SUCCESS menyatakan pemeriksaan selesai; tetap periksa filter konflik dan supplier karena kondisi tersebut tidak membatalkan penyimpanan snapshot. PARTIAL/FAILED memerlukan pemeriksaan pesan ERROR atau koneksi API. Record identik tidak menghasilkan log perubahan tambahan.

## Menangani konflik

1. Buka Log PO dan pilih record entitas **po** dengan kondisi CONFLICT.
2. Bandingkan perubahan sumber, versi yang sudah diterapkan, draft, serta LPB terkait.
3. Jika hanya ada draft, hapus draft melalui alur penerimaan yang tersedia, kemudian sinkronkan kembali. Jangan menghapus penerimaan nyata hanya untuk melewati validasi.
4. Jika sudah ada LPB, Purchasing/Keuangan/IT yang berwenang dapat mengisi alasan pemeriksaan dan memilih **Terapkan perubahan PO yang sudah diperiksa**.
5. Sistem mengambil ulang sumber dan memvalidasi penerimaan. Draft yang belum kosong, perubahan identitas/status/supplier/satuan, atau qty di bawah penerimaan ditolak. Gunakan prosedur revisi/unpost LPB bila perubahan dokumen memang memerlukannya.
6. Penerapan PO tidak mengubah nilai LPB/jurnal historis. Jika harga LPB perlu diperbaiki, lanjutkan di modul revisi LPB sesuai kewenangan.

Sistem menahan penyimpanan penerimaan baru untuk PO dengan masalah yang belum selesai. Penghapusan draft tetap tersedia. Alasan dan pengguna yang melakukan rekonsiliasi tercatat pada log RECONCILE.

## Bantuan operasional

- Jika mendapat pesan sinkronisasi sedang berjalan, tunggu selesai lalu ulangi penyimpanan. Jangan menekan tombol berulang kali.
- Jika data belum muncul, periksa status DONE pada sumber, hasil eksekusi terakhir, dan pesan ERROR. Tanggal detail kosong tidak lagi menyebabkan detail dikeluarkan.
- Nominal pada log mengikuti hak akses tampilan nominal LPB.
- Scheduler Windows bernama **KarismaERP-PO-Sync**. Administrator dapat memeriksa jadwal dan hasilnya melalui Task Scheduler atau skrip pada dokumentasi pengembangan.
