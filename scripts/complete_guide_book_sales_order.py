from docx import Document
from docx.enum.style import WD_STYLE_TYPE
from docx.shared import Pt


path = "docs/Guide book Kiu Accounting.docx"
document = Document(path)

# Sinkronkan daftar isi dan judul alur faktur dengan rincian yang tersedia.
for paragraph in document.paragraphs:
    if paragraph.text.strip() == "4. Pembuatan Faktur dan DO":
        if paragraph.style.name == "Normal":
            paragraph.text = "4. Pembuatan Faktur, Faktur Khusus Z/H, dan DO"
    elif paragraph.text.strip() == "Mengelompokkan SO untuk pengiriman" and paragraph.style.name == "Normal":
        paragraph.text = "Mengelompokkan SO untuk pengiriman"
    elif paragraph.text.strip() == "4. Pembuatan Faktur, Faktur Khusus Z/H, dan DO" and paragraph.style.name.startswith("Heading"):
        paragraph.text = "4. Pembuatan Faktur dan DO"

# Lengkapi daftar isi statis yang sudah ada di awal buku.
toc_start = next(i for i, p in enumerate(document.paragraphs) if p.text.strip() == "Daftar Isi")
toc_end = next(
    i for i, p in enumerate(document.paragraphs)
    if i > toc_start and p.style.name == "Heading 1" and p.text.startswith("Panduan Operasional KARISMA")
)
toc_entries = [p.text.strip() for p in document.paragraphs[toc_start + 1:toc_end]]
for label, anchor in [
    ("2. Membuat Sales Order (SO)", "2. Membuat Sales Order (SO)"),
    ("2.1 Mengelompokkan SO untuk pengiriman", "2.1 Mengelompokkan SO untuk pengiriman"),
    ("3. Plan Pengiriman dan Loading", "3. Plan Pengiriman dan Loading"),
    ("4. Pembuatan Faktur dan DO", "4. Pembuatan Faktur dan DO"),
    ("Panduan Sales Order Khusus", "Panduan Sales Order Khusus: Konsinyasi, Test Market, dan Faktur Z/H"),
    ("   SO Konsinyasi dan Faktur K", "SO Konsinyasi dan Faktur K"),
    ("   SO Test Market dan Faktur T", "SO Test Market dan Faktur T"),
    ("   Faktur Z induk dan pecah Faktur H", "Faktur Z induk dan pecah Faktur H"),
]:
    if label.strip() not in [entry.strip() for entry in toc_entries]:
        toc_anchor = next((p for p in document.paragraphs if p.text.strip() == anchor), None)
        if toc_anchor:
            toc_anchor.insert_paragraph_before(label)

items = [
    ("heading", "Panduan Sales Order Khusus: Konsinyasi, Test Market, dan Faktur Z/H"),
    ("paragraph", "Bagian ini melengkapi alur Sales Order umum dengan prosedur transaksi khusus yang tersedia pada aplikasi. Pilih jenis transaksi dan gudang dengan benar sejak awal karena keduanya menentukan alur stok, nomor faktur, dan proses pencatatan berikutnya."),
    ("heading2", "Alur umum Sales Order"),
    ("number", "Buka Sales Order → Buat SO. Isi tanggal, customer/kios, gudang, cara pembayaran, salesman jika diminta, alamat tujuan, dan item."),
    ("number", "Untuk setiap item, pilih batch/lot serta tanggal kedaluwarsa yang sesuai. Periksa stok, jumlah, harga, diskon, tempo, rute, plafon, piutang tertunggak, dan batas tonase/kubikasi."),
    ("number", "Selesaikan persetujuan harga khusus atau dispensasi overdue jika diminta, lalu simpan SO. Status awal adalah Draft; periksa detailnya sebelum direkam."),
    ("number", "Rekam SO setelah data benar. Status berubah menjadi Open dan sistem mengalokasikan stok (reserved). SO berlanjut melalui penentuan rute, plan pengiriman, pemeriksaan checker, lalu pembuatan faktur."),
    ("number", "Faktur hanya boleh mencakup jumlah yang lolos verifikasi checker dan belum pernah difakturkan. Jika masih ada sisa kuantitas, SO dapat berstatus Partial sampai seluruh outstanding selesai."),
    ("heading2", "SO Konsinyasi dan Faktur K"),
    ("paragraph", "Jenis konsinyasi ditentukan dari Gudang Konsinyasi yang dipilih pada SO, bukan dari penanda Faktur Z. Saat ini daftar gudang SO menggunakan gudang aktif ID 2 dan 13; ID 13 dikenali kode sebagai gudang konsinyasi. Cocokkan nama gudang di layar dengan data master setempat."),
    ("number", "Pada form SO pilih customer/kios dan Gudang Konsinyasi. Tambahkan item yang tersedia pada gudang tersebut, periksa lot, jumlah, harga, cara pembayaran serta tempo produk."),
    ("number", "Simpan dan rekam SO. Lanjutkan melalui pemeriksaan dan loading yang berlaku."),
    ("number", "Admin SC menerbitkan faktur dari SO yang siap faktur. Nomor faktur gudang konsinyasi menggunakan awalan K."),
    ("number", "Faktur K tidak memposting jurnal penjualan otomatis saat diterbitkan. Sistem menyinkronkan barang laku ke modul Purchasing → Konsinyasi untuk tracking dan penyelesaian dengan harga beli serta invoice supplier."),
    ("paragraph", "Di Purchasing → Konsinyasi (purchasing/konsinyasi), buka tab Tracking untuk posisi/ringkasan barang dan tab Penyelesaian untuk barang laku. Cocokkan kuantitas, faktur, supplier, harga beli, dan invoice dengan dokumen sumber. Tempo konsinyasi dihitung sistem menurut aturan gudang/produk (panduan tempo yang ada menyebut 90 hari); periksa nilai aktual pada layar."),
    ("heading2", "SO Test Market dan Faktur T"),
    ("paragraph", "Test Market menitipkan barang di kios. Penerbitan Faktur T memindahkan barang ke posisi Test Market di kios; penjualan dan HPP komersial baru diakui ketika kios membeli barang."),
    ("number", "Buat SO dari Gudang Induk, lalu centang Test Market pada form SO. Jangan gabungkan dengan penanda Faktur Z pada transaksi yang sama."),
    ("number", "Isi kios tujuan, item, lot, jumlah, dan ketentuan lainnya. Sistem menetapkan tempo barang Test Market menjadi 0 hari. Simpan, tinjau, kemudian rekam SO."),
    ("number", "Ketika direkam, sistem memindahkan stok SO dari Gudang Induk ke Gudang Test Market dan mencadangkannya. Pembatalan melalui workflow aplikasi akan membalik mutasi yang telah dibuat."),
    ("number", "Setelah pemeriksaan/loading, Admin SC menerbitkan Faktur T dari SO. Tempo faktur T adalah 0 hari. Faktur ini mencatat posisi titipan di kios dan tidak memposting penjualan/HPP komersial atau memotong plafon seperti faktur reguler."),
    ("number", "Buka Test Market (test-market). Tab Barang Test Market di Kios menunjukkan jumlah dititipkan, dibeli, dan sisa. Tab Barang yang Sudah Dibeli Kios menampilkan realisasi pembelian. Gunakan filter kios, status, atau barang untuk pemeriksaan."),
    ("paragraph", "Rekonsiliasi jumlah dititipkan = jumlah dibeli + sisa di kios dengan mempertimbangkan transaksi retur/mutasi yang sudah tercatat. Jika jumlah tidak cocok, minta admin aplikasi memeriksa histori sebelum membuat koreksi."),
    ("heading2", "Faktur Z induk dan pecah Faktur H"),
    ("paragraph", "Faktur Z adalah dokumen induk untuk distribusi ke kios/kontak penerima yang berbeda. Nomor induk berawalan Z. Faktur H adalah dokumen pecahan penerima dengan nomor berawalan H."),
    ("number", "Buat SO dari Gudang Induk, pilih customer/kios pemilik transaksi, lalu centang penanda Faktur Z. Simpan, rekam, proses loading/checker, dan pastikan data induk benar."),
    ("number", "Admin SC menerbitkan faktur Z dari SO siap faktur. Periksa customer, item, kuantitas, batch, harga, pajak, tanggal, dan total sebelum menyimpan."),
    ("number", "Buka Pecah Faktur (sales_order/pecah_faktur). Cari kios atau Faktur Z yang belum dipecah. Gunakan aksi Pecah untuk satu induk atau pilih beberapa induk pada fitur batch."),
    ("number", "Pilih customer/kontak penerima untuk setiap H. Alokasikan kuantitas per item dan batch. Faktur Z induk diproses secara terpisah; jangan mencampur item antarinduk. Sistem menolak total pecahan yang melebihi sisa kuantitas induk."),
    ("number", "Periksa skema nilai sebelum simpan. Pilihan pada proses pemecahan mencakup potongan 20% (nilai 80%), potongan 40% (nilai 60%), atau tanpa potongan. Faktur Z menampilkan nilai awal; nilai Faktur H mengikuti skema yang disetujui dan dipilih di layar. Jangan menganggap seluruh transaksi selalu mendapat potongan 20%."),
    ("number", "Simpan/terbitkan Faktur H. Periksa nomor H, customer penerima, barang, jumlah, lot, skema potongan, pajak, total, dan rujukan ke Faktur Z. Cetak dokumen H untuk distribusi kepada penerima."),
    ("paragraph", "Dampak stok dan akuntansi: stok gudang dikeluarkan oleh Faktur Z induk. H tidak memotong stok lagi. Saat Z dipecah, jurnal induk di-VOID agar tidak dihitung ganda dan jurnal H yang valid menjadi sumber nilai pengganti. Periksa status jurnal H dan laporan keuangan sesuai hak akses."),
    ("paragraph", "Jika H harus dikoreksi, gunakan Unpost dengan alasan dan kewenangan yang berlaku; kuantitas kembali tersedia untuk alokasi induk. Jika seluruh pecahan dilepas/reset, jurnal induk Z dipulihkan oleh sistem. Reset membatalkan semua pecahan terkait—tinjau dahulu status pembayaran, dokumen yang sudah dikirim, jurnal, dan persetujuan internal. Jangan mengubah tabel database langsung."),
    ("heading2", "Checklist penutupan transaksi khusus"),
    ("bullet", "Jenis SO dan gudang benar: konsinyasi, Test Market, Faktur Z, atau reguler."),
    ("bullet", "Customer, nomor SO/faktur, item, batch, jumlah, harga, dan dokumen fisik cocok."),
    ("bullet", "Test Market: barang dititipkan, pembelian kios, dan sisa stok telah direkonsiliasi."),
    ("bullet", "Konsinyasi: barang laku dan dokumen invoice supplier diteruskan ke Purchasing."),
    ("bullet", "Z/H: kuantitas pecahan tidak melebihi induk; skema harga, status jurnal, dan penerima telah diperiksa."),
    ("paragraph", "Dokumen rinci: docs/sales/panduan-operasional-sales-order-khusus.md; docs/sales/alur-barang-so-test-market.md; docs/sales/penggunaan-modul-pecah-faktur-z-kode-h-20260922.md; docs/sales/jurnal_penjualan_faktur_h.md; docs/sales/unpost_faktur_pecahan_h_batch.md; docs/sales/tempo_produk_fokus_sales_order.md."),
]

# Perbaiki uraian lama yang mencampur Faktur Z dengan konsinyasi.
for paragraph in document.paragraphs:
    if "Faktur Z: Faktur dagang konsinyasi/induk khusus." in paragraph.text:
        paragraph.text = paragraph.text.replace(
            "Faktur Z: Faktur dagang konsinyasi/induk khusus.",
            "Faktur Z: Faktur induk khusus distribusi yang dapat dipecah menjadi Faktur H; berbeda dari faktur konsinyasi berkode K."
        )
for kind, text in items:
    if kind == "heading":
        paragraph = document.add_paragraph(style="Heading 1")
    elif kind == "heading2":
        paragraph = document.add_paragraph(style="Heading 2")
    elif kind == "number":
        paragraph = document.add_paragraph(style="List Number")
    elif kind == "bullet":
        paragraph = document.add_paragraph(style="List Bullet")
    else:
        paragraph = document.add_paragraph(style="Normal")
    paragraph.add_run(text)

# Tambahkan rujukan panduan rinci tepat di bagian Dokumen Acuan.
for index, paragraph in enumerate(document.paragraphs):
    if paragraph.text.strip() == "Dokumen Acuan":
        reference = document.paragraphs[index + 1].insert_paragraph_before(
            "docs/sales/panduan-operasional-sales-order-khusus.md"
        )
        break

# Hindari rujukan ganda jika skrip dijalankan kembali.
references = [p for p in document.paragraphs if p.text.strip() == "docs/sales/panduan-operasional-sales-order-khusus.md"]
for duplicate in references[1:]:
    duplicate._element.getparent().remove(duplicate._element)

# Jika skrip dijalankan ulang, ganti bagian tambahan sebelumnya, bukan menumpuk salinan.
markers = [i for i, p in enumerate(document.paragraphs) if p.text.strip() == "Panduan Sales Order Khusus"]
if markers:
    for paragraph in list(document.paragraphs[markers[0]:]):
        paragraph._element.getparent().remove(paragraph._element)

# Masukkan kembali bagian baru satu kali di akhir panduan utama.
for kind, text in items:
    if kind == "heading":
        paragraph = document.add_paragraph(style="Heading 1")
    elif kind == "heading2":
        paragraph = document.add_paragraph(style="Heading 2")
    elif kind == "number":
        paragraph = document.add_paragraph(style="List Number")
    elif kind == "bullet":
        paragraph = document.add_paragraph(style="List Bullet")
    else:
        paragraph = document.add_paragraph(style="Normal")
    paragraph.add_run(text)

document.save(path)
