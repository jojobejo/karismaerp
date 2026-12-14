# Tutup Buku Bulanan, Rentang, dan Tahunan

## Bentuk periode fiskal

Satu baris periode fiskal dapat mencakup satu bulan, beberapa bulan penuh, atau satu tahun penuh. Tanggal mulai harus tanggal 1 dan tanggal selesai harus hari terakhir bulan. Rentang tidak boleh bertabrakan dengan periode lain.

Contoh periode rentang: 1 Juli–31 Desember. Jurnal tetap memakai `id_periode` yang sama selama tanggal transaksinya berada di rentang tersebut.

## Menutup periode

- **Tutup Bulan** tersedia untuk periode satu bulan kalender.
- **Tutup Rentang** tersedia untuk satu periode yang mencakup beberapa bulan kalender penuh.
- **Tutup Tahun** tersedia untuk periode yang berakhir 31 Desember. Validasi memastikan periode CLOSED sebelumnya dan periode yang sedang diajukan menutupi 1 Januari–31 Desember tanpa celah. Dengan pola periode bulanan, periode Januari–November harus sudah CLOSED sebelum tutup tahun Desember.

Untuk periode Juli–Desember, gunakan Tutup Rentang jika periode Januari–Juni tidak berada dalam cakupan tahun tersebut. Tutup Tahun akan gagal sampai cakupan Januari–Desember lengkap dan periode sebelumnya CLOSED.

## Validasi

Tutup rentang memeriksa jurnal DRAFT, keseimbangan semua jurnal POSTED dan detailnya, posting exception OPEN, serta pembayaran yang belum dialokasikan. Tutup tahun menambahkan pemeriksaan cakupan fiskal tahunan dan konfigurasi akun laba ditahan. Pesan validasi menampilkan aturan blocking yang harus diselesaikan.

Pengajuan yang gagal tetap tercatat dengan status DRAFT agar dapat divalidasi ulang setelah masalah diperbaiki.

## Reopen periode

Permohonan reopen normal memerlukan approval Manager dan Direktur dari pengguna yang berbeda dari pemohon dan satu sama lain. Akun `admin`/superuser dapat melakukan override untuk kedua tahap; catatan approval diberi penanda `[OVERRIDE ADMIN]` agar tindakan tersebut tetap terlihat di audit.
