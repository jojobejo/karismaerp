"""Menyusun ulang panduan Word dan HTML dari dokumen operasional asli."""
from pathlib import Path
import json
import re
import html
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT = Path(__file__).resolve().parents[3]
OUT = ROOT / 'docs/panduan-kiu-accounting'
SOURCE = ROOT / 'docs/Guide book Kiu Accounting.docx'
original = Document(SOURCE)
paragraphs = original.paragraphs


def clean(text):
    text = re.sub(r'^\s*\d+\.\s*', '', text.strip())
    return text.replace('antrian', 'antrean').replace('hutang', 'utang').replace('Hutang', 'Utang').replace('Potong Utang', 'Potong Hutang')


def texts(start, end):
    return [clean(paragraphs[i].text) for i in range(start, end + 1) if paragraphs[i].text.strip()]


def part(title, start=None, end=None, items=None, kind='steps'):
    return dict(title=title, kind=kind, items=items if items is not None else texts(start, end))


chapters = []


def chapter(number, title, roles, purpose, ready, result, parts):
    chapters.append(dict(id=f'bab-{number}', number=number, title=title, roles=roles,
                         purpose=purpose, ready=ready, result=result, parts=parts))


chapter(1, 'Penerimaan barang dan LPB', ['Logistik / Admin LPB', 'Purchasing', 'Accounting'],
        clean(paragraphs[44].text), 'Siapkan PO, surat jalan supplier, dan hasil pemeriksaan barang fisik.',
        'LPB final berstatus POST; referensi supplier, invoice, dan jurnal pembelian sudah diperiksa.', [
            part('1.1 Membuat LPB dari PO', 46, 55),
            part('1.2 Verifikasi Purchasing dan finalisasi', 57, 62),
            part('Kontrol penerimaan', items=texts(63, 63), kind='note')])
chapter(2, 'Sales Order reguler dan khusus', ['Sales / Sales Counter', 'Admin SC', 'Purchasing'],
        'Sales Order (SO) mencatat pesanan customer sebelum faktur penjualan diterbitkan.',
        'Siapkan customer/kios, gudang, item, batch/lot, harga, dan kesepakatan pembayaran.',
        'SO direkam sesuai jenis transaksi; gudang, jumlah, status, dan tindak lanjut faktur sudah diperiksa.', [
            part('2.1 Membuat SO reguler', 66, 72),
            part('2.2 Mengelompokkan SO untuk pengiriman', 74, 77),
            part('2.3 SO konsinyasi dan Faktur K', 79, 84),
            part('2.4 Membuat SO Test Market', items=[
                'Buat SO seperti biasa dengan Gudang Induk sebagai sumber barang.',
                *texts(86, 88), paragraphs[89].text.split('\n')[0].removeprefix('5. ')]),
            part('2.5 Faktur T dan pemantauan Test Market', items=[
                'Lanjutkan SO melalui pengiriman dan pemeriksaan checker sampai jumlah siap difakturkan.',
                'Admin SC membuka form faktur dari SO. Periksa nomor berawalan T dan tempo 0 hari.',
                'Terbitkan hanya barang dan kuantitas yang sesuai. Berdasarkan panduan SO khusus, faktur T memindahkan barang ke posisi virtual Test Market di Kios; penerbitannya belum mengakui penjualan dan HPP komersial.',
                'Buka menu Test Market. Periksa tab Barang Test Market di Kios dan Barang yang Sudah Dibeli Kios; gunakan filter kios, barang, atau status bila diperlukan.',
                'Ketika kios membeli barang, catat realisasi sesuai prosedur Test Market dan cocokkan jumlah dititipkan, dibeli, serta sisa dengan mutasi/retur yang sudah tercatat.']),
            part('2.6 SO dan Faktur Z induk', 90, 93),
            part('2.7 Memecah Faktur Z menjadi Faktur H', items=[
                'Buka menu Pecah Faktur dan cari kios atau Faktur Z yang akan dibagi.',
                'Pilih aksi Pecah. Pastikan faktur induk, kios sumber, alokasi sebelumnya, dan sisa kuantitas benar.',
                'Tentukan customer/kontak penerima untuk setiap Faktur H. Alokasikan barang per item dan batch; proses setiap induk Z secara terpisah.',
                'Pastikan total kuantitas H tidak melebihi sisa kuantitas induk. Periksa pembagian batch otomatis atau manual pada layar.',
                'Periksa skema nilai yang disetujui pada layar. Panduan SO khusus menyebut pilihan auto-split potongan 20%, potongan 40%, atau tanpa potongan; jangan menganggap satu skema berlaku untuk semua transaksi.',
                'Simpan/terbitkan pecahan. Aplikasi membuat nomor berawalan H. Buka detail dan cocokkan induk, penerima, item, batch, jumlah, nilai, potongan, dan pajak sebelum mencetak.']),
            part('Kontrol transaksi khusus', items=[
                'Faktur K memerlukan tindak lanjut Tracking/Penyelesaian Konsinyasi oleh Purchasing; penerbitannya sendiri bukan jurnal penjualan final.',
                'Test Market dan Faktur Z tidak dipilih bersamaan pada satu SO.',
                'Faktur Z menjadi sumber pengeluaran stok; Faktur H tidak mengeluarkan stok gudang untuk kedua kalinya. Periksa jurnal pengganti dan status pembayaran sesuai panduan SO khusus.',
                'Untuk koreksi Faktur H atau Reset Faktur Z, gunakan panduan khusus serta kewenangan yang sesuai; tinjau pembayaran, jurnal, dan dokumen yang telah dikirim.'], kind='note')])
chapter(3, 'Rencana pengiriman dan loading', ['Admin Logistik', 'Checker Gudang'],
        'Jadwalkan SO yang siap dikirim, lalu verifikasi barang yang benar-benar dimuat.',
        'Pastikan SO masuk antrean Siap Loading dan data rute serta armada tersedia.',
        'Hasil pemeriksaan semua item tercatat dan SO yang selesai loading berstatus Siap Faktur.', [
            part('3.1 Menyusun plan pengiriman', 97, 101), part('3.2 Pemeriksaan Checker Gudang', 103, 108)])
chapter(4, 'Pembuatan faktur dan DO', ['Admin SC'],
        'Terbitkan faktur dari hasil loading yang sudah diperiksa, kemudian siapkan dokumen pengiriman.',
        'Pastikan SO berstatus Siap Faktur dan jumlah yang lolos checker sudah benar.',
        'Nomor faktur, DO, bukti serah terima, serta status pengiriman dapat ditelusuri.',
        [part('4.1 Menerbitkan faktur dan dokumen pengiriman', 111, 119)])
chapter(5, 'Pembayaran customer dan BG', ['Collection / Kasir / Keuangan'],
        'Catat penerimaan sesuai bukti dan periksa kembali sisa piutang customer.',
        'Siapkan faktur, histori pembayaran, bukti penerimaan, serta akun kas/bank yang sesuai.',
        'Histori dan sisa piutang sesuai pembayaran efektif; BG Pending tetap dipantau hingga Cair.',
        [part('5.1 Mencatat penerimaan', 122, 128), part('5.2 Menerima dan mencairkan Bilyet Giro', 130, 135)])
chapter(6, 'Retur penjualan dan Nota Retur', ['Sales / Sales Counter', 'Pemberi persetujuan', 'Logistik / Admin LPB', 'Collection / Kasir / Keuangan'],
        clean(paragraphs[137].text), 'Siapkan faktur asal, alasan retur, rincian barang, dan bukti pendukung.',
        'SPR, persetujuan, penerimaan fisik, Nota Retur, serta penyelesaian saldo dapat ditelusuri.', [
            part('6.1 Mengajukan SPR', 139, 143), part('6.2 Memeriksa dan menyetujui SPR', 146, 150),
            part('6.3 Menerima barang dan membuat Nota Retur', 152, 157),
            part('6.4 Persetujuan Nota Retur', 159, 162),
            part('6.5 Penyelesaian dengan potong piutang', 165, 169),
            part('6.6 Penyelesaian dengan pengembalian dana', 171, 173),
            part('Kontrol penyelesaian', 174, 174, kind='note'),
            part('6.7 Menelusuri riwayat dan dokumen', 176, 179, kind='bullets')])
chapter(7, 'Retur pembelian', ['Purchasing', 'Accounting', 'Logistik / Admin LPB'],
        clean(paragraphs[181].text), 'Gunakan LPB final dan cocokkan stok fisik, retur sebelumnya, serta kesepakatan supplier.',
        'Retur berstatus POSTED; kuantitas stok/ledger dan jurnal retur sesuai dokumen.', [
            part('7.1 Membuat, memverifikasi, dan memposting retur', 182, 191),
            part('Kontrol pembatalan', 192, 192, kind='note')])
chapter(8, 'Pembayaran supplier', ['Keuangan', 'Accounting'], clean(paragraphs[194].text),
        'Siapkan dokumen utang final, histori pembayaran, retur yang diposting, dan rencana alokasi.',
        'Pembayaran berstatus POSTED; total nominal, alokasi, sisa utang, dan jurnal sudah sesuai.',
        [part('8.1 Mengalokasikan dan memposting pembayaran', 195, 202)])
chapter(9, 'Koreksi atau pembatalan pembayaran', ['Collection / Kasir / Keuangan', 'Accounting'],
        clean(paragraphs[204].text), 'Siapkan transaksi asal, bukti kesalahan, alasan koreksi, dan kewenangan yang diperlukan.',
        'Status koreksi, saldo piutang/utang, jurnal pembalik, serta audit trail sudah diperiksa.', [
            part('9.1 Koreksi pembayaran customer', 206, 211),
            part('9.2 Koreksi pembayaran supplier', 213, 217),
            part('9.3 Prinsip koreksi', 219, 222, kind='bullets')])
daily = texts(224, 232)
roles = [[clean(c.text) for c in row.cells] for row in original.tables[0].rows][1:]
glossary = [
    ('LPB', 'Dokumen pencatatan barang yang diterima.'),
    ('SO', 'Sales Order; pesanan customer sebelum faktur diterbitkan.'),
    ('DO', 'Delivery Order; dokumen/surat jalan pengiriman.'),
    ('SPR', 'Surat Permohonan Retur; pengajuan sebelum Nota Retur diproses.'),
    ('BG', 'Bilyet Giro; penerimaan Pending perlu diverifikasi pencairannya.'),
    ('Batch/lot', 'Identitas kelompok barang untuk penelusuran stok dan kedaluwarsa.'),
    ('HPP', 'Harga Pokok Penjualan.'),
    ('Draft / Open', 'Draft untuk pemeriksaan; Open menunjukkan SO sudah direkam.'),
    ('UNPOST / POST / POSTED', 'Label pencatatan belum final atau sudah diposting; arti mengikuti modul.'),
    ('Unpost / Void', 'Aksi resmi untuk membalik pencatatan; bukan bukti pemindahan uang.'),
    ('Faktur K / T / Z / H', 'Konsinyasi / Test Market / induk Z / pecahan penerima dari induk Z.')]
OUT.mkdir(parents=True, exist_ok=True)
model = dict(chapters=chapters, roles=roles, daily=daily, glossary=glossary)
(OUT / 'isi-panduan.json').write_text(json.dumps(model, ensure_ascii=False, indent=2), encoding='utf-8')


def bookmark(paragraph, name, number):
    start = OxmlElement('w:bookmarkStart'); start.set(qn('w:id'), str(number)); start.set(qn('w:name'), name)
    end = OxmlElement('w:bookmarkEnd'); end.set(qn('w:id'), str(number))
    paragraph._p.insert(0, start); paragraph._p.append(end)


def link(paragraph, label, anchor):
    node = OxmlElement('w:hyperlink'); node.set(qn('w:anchor'), anchor)
    run = OxmlElement('w:r'); props = OxmlElement('w:rPr')
    color = OxmlElement('w:color'); color.set(qn('w:val'), '087F8C'); props.append(color)
    underline = OxmlElement('w:u'); underline.set(qn('w:val'), 'single'); props.append(underline)
    run.append(props); text = OxmlElement('w:t'); text.text = label; run.append(text); node.append(run); paragraph._p.append(node)


doc = Document()
section = doc.sections[0]
section.page_width = Inches(8.27); section.page_height = Inches(11.69)
section.top_margin = section.bottom_margin = Inches(.75)
section.left_margin = section.right_margin = Inches(.85)
section.header_distance = section.footer_distance = Inches(.3)
for name in ['Normal', 'Title', 'Subtitle', 'Heading 1', 'Heading 2', 'Heading 3', 'List Bullet', 'List Number', 'Caption']:
    style = doc.styles[name]; style.font.name = 'Calibri'; style.font.color.rgb = RGBColor.from_string('213547')
    style.font.size = Pt(11)
    style.paragraph_format.space_after = Pt(6)
    style.paragraph_format.line_spacing = 1.1
doc.styles['Title'].font.size = Pt(32)
doc.styles['Title'].font.bold = True
for name, size in [('Heading 1', 19), ('Heading 2', 13), ('Heading 3', 11)]:
    style = doc.styles[name]; style.font.size = Pt(size); style.font.bold = True
    style.font.color.rgb = RGBColor.from_string('087F8C')
    style.paragraph_format.space_before = Pt(15); style.paragraph_format.keep_with_next = True
doc.styles['Subtitle'].font.size = Pt(16)
for border in doc.styles['Title'].element.xpath('./w:pPr/w:pBdr'):
    border.getparent().remove(border)
normal_lang = OxmlElement('w:lang'); normal_lang.set(qn('w:val'), 'id-ID')
doc.styles['Normal'].element.get_or_add_rPr().append(normal_lang)
header = section.header.paragraphs[0]; header.text = 'KARISMA ERP    /    KIU ACCOUNTING'
header.style = 'Caption'
footer = section.footer.paragraphs[0]; footer.text = 'Panduan penggunaan    •    Edisi 19 Desember 2026'
# Nomor halaman ditempatkan di kanan margin.
footer.text = 'Panduan penggunaan, edisi 19 Desember 2026'
tab = OxmlElement('w:ptab')
for key, value in [('alignment', 'right'), ('relativeTo', 'margin'), ('leader', 'none')]: tab.set(qn('w:' + key), value)
footer.add_run()._r.append(tab)
field = OxmlElement('w:fldSimple'); field.set(qn('w:instr'), 'PAGE'); footer._p.append(field)
for run in footer.runs: run.font.size = Pt(9)


def para(text, bold_label=None):
    previous = doc.paragraphs[-1] if doc.paragraphs else None
    p = doc.add_paragraph()
    p.paragraph_format.keep_together = True
    if bold_label == 'Periksa hasil akhir:' and previous is not None:
        previous.paragraph_format.keep_with_next = True
    if bold_label: p.add_run(bold_label + ' ').bold = True
    p.add_run(text)
    return p


def table(headers, rows, widths):
    t = doc.add_table(rows=1, cols=len(headers)); t.autofit = False
    for cell, width in zip(t.columns, widths): cell.width = Inches(width)
    for cell, text in zip(t.rows[0].cells, headers): cell.text = text
    repeat = OxmlElement('w:tblHeader'); t.rows[0]._tr.get_or_add_trPr().append(repeat)
    for row in rows:
        for cell, text in zip(t.add_row().cells, row): cell.text = text
    for i, row in enumerate(t.rows):
        row._tr.get_or_add_trPr().append(OxmlElement('w:cantSplit'))
        for cell, width in zip(row.cells, widths):
            cell.width = Inches(width)
            shade = OxmlElement('w:shd'); shade.set(qn('w:fill'), '12344A' if i == 0 else ('EFF6F7' if i % 2 else 'FFFFFF'))
            cell._tc.get_or_add_tcPr().append(shade)
            for p in cell.paragraphs:
                p.paragraph_format.space_after = Pt(5); p.paragraph_format.space_before = Pt(5)
                for r in p.runs:
                    r.font.size = Pt(10)
                    if i == 0: r.bold = True; r.font.color.rgb = RGBColor(255, 255, 255)
    return t


para('PANDUAN PENGGUNAAN').runs[0].font.color.rgb = RGBColor.from_string('087F8C')
doc.add_paragraph('Kiu Accounting', 'Title')
doc.add_paragraph('Dari penerimaan barang\nhingga pembayaran dan retur', 'Subtitle')
para('KARISMA ERP')
para('Ikuti langkah sesuai peran Anda, periksa hasil setiap tahap, lalu lanjutkan ke proses berikutnya.')
doc.add_heading('Alur yang akan Anda jalankan', 2)
for text in ['01  Penerimaan barang dan finalisasi LPB', '02  Sales Order, loading, faktur, dan DO', '03  Pembayaran customer dan pemantauan BG', '04  Retur penjualan, retur pembelian, dan pembayaran supplier', '05  Koreksi transaksi serta pemeriksaan harian']:
    para(text)
doc.add_heading('Gunakan panduan sesuai kebutuhan', 2)
para('Klik daftar isi untuk membuka bab. Gunakan panel Navigasi di Word untuk berpindah subbab. Di komputer, tautan internal Word umumnya dibuka dengan Ctrl+klik.')
para('Untuk mencari kata, membuka-tutup langkah, dan mencentang checklist harian, buka file panduan-interaktif.html di browser. Checklist hanya alat bantu pemeriksaan pribadi.')
para('Edisi 19 Desember 2026. Nama menu, izin, dan status mengikuti aplikasi yang digunakan. Isi disusun dari dokumen operasional internal; alur belum diuji ulang pada aplikasi dalam revisi editorial ini.')
doc.add_page_break()
p = doc.add_heading('Mulai di sini', 1); bookmark(p, 'daftar-isi', 1)
para('Pilih pekerjaan Anda, baca persiapannya, jalankan langkah, lalu cocokkan hasil akhir. Jangan melanjutkan bila dokumen atau kondisi fisik belum sesuai.')
for c in chapters:
    p = doc.add_paragraph(); link(p, f"{c['number']:02d}  {c['title']}", c['id'])
for label, anchor in [('Checklist penutup harian', 'checklist'), ('Istilah dan sumber panduan', 'istilah')]:
    link(doc.add_paragraph(), label, anchor)
doc.add_heading('Peta alur singkat', 2)
para('Barang datang → LPB → Verifikasi Purchasing → POST dan pemeriksaan jurnal.')
para('SO → Siap Loading → Plan dan Checker → Siap Faktur → Faktur dan DO → Pembayaran customer.')
para('Retur penjualan: SPR → Persetujuan → Barang diterima → Nota Retur → Persetujuan → Collection dan Kasir.')
para('Retur pembelian: LPB final → Draft retur → Verifikasi Purchasing dan Accounting → Post → Alokasi ke utang bila disetujui.')
doc.add_heading('Siapa mengerjakan apa?', 2)
table(['Peran', 'Tanggung jawab'], roles, [1.75, 4.8])
for c in chapters:
    p = doc.add_heading(f"{c['number']}. {c['title']}", 1); bookmark(p, c['id'], c['number'] + 1)
    link(doc.add_paragraph(), 'Kembali ke daftar isi', 'daftar-isi')
    para(', '.join(c['roles']), 'Pelaksana:')
    para(c['purpose'])
    para(c['ready'], 'Sebelum mulai:')
    for sub in c['parts']:
        doc.add_heading(sub['title'], 2)
        for i, text in enumerate(sub['items'], 1):
            if sub['kind'] == 'steps':
                p = doc.add_paragraph(); p.paragraph_format.left_indent = Inches(.23)
                p.paragraph_format.keep_together = True
                p.paragraph_format.first_line_indent = Inches(-.23)
                p.add_run(f'{i}. ').bold = True; p.add_run(text)
            elif sub['kind'] == 'bullets': doc.add_paragraph(text, 'List Bullet')
            else: para(text)
    para(c['result'], 'Periksa hasil akhir:')
p = doc.add_heading('Checklist penutup harian', 1); bookmark(p, 'checklist', 20)
para('Gunakan daftar ini setelah menelusuri dokumen hari berjalan. Centang hanya setelah bukti dan status diperiksa; tanda centang tidak mengubah status transaksi di aplikasi.')
for text in daily: para('☐  ' + text)
p = doc.add_heading('Istilah dan sumber panduan', 1); bookmark(p, 'istilah', 21)
table(['Istilah', 'Arti dalam panduan'], glossary, [1.65, 4.9])
doc.add_heading('Dokumen acuan', 2)
para('Sumber utama: docs/Guide book Kiu Accounting.docx. Materi operasional dipertahankan, dengan perbaikan bahasa, urutan subbab, dan penomoran.')
para('Pelengkap bab 2.5 dan 2.7 serta kontrol transaksi khusus: docs/sales/panduan-operasional-sales-order-khusus.md. Rincian Faktur T dan pecahan H berasal dari panduan tersebut; periksa panduan khusus sebelum koreksi atau reset.')
para('Alamat karismaerp.test pada langkah asal adalah alamat lingkungan contoh/lokal. Gunakan alamat ERP perusahaan Anda dan menu yang sesuai hak akses. Perbedaan label atau status perlu dikonfirmasi kepada penanggung jawab modul.')
doc.core_properties.title = 'Kiu Accounting — Panduan Penggunaan KARISMA ERP'
doc.core_properties.subject = 'Panduan operasional penerimaan, penjualan, pembayaran, dan retur'
doc.core_properties.author = 'KARISMA ERP'
doc.save(OUT / 'Panduan Penggunaan Kiu Accounting.docx')

template = (Path(__file__).parent / 'template.html').read_text(encoding='utf-8')
payload = json.dumps(model, ensure_ascii=False).replace('<', '\\u003c')
(OUT / 'panduan-interaktif.html').write_text(template.replace('__GUIDE_DATA__', payload), encoding='utf-8')
print(f'Selesai: {len(chapters)} bab, {sum(len(s["items"]) for c in chapters for s in c["parts"])} butir, {len(daily)} checklist.')
