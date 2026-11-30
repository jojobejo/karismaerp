#!/usr/bin/env python3
"""
Parser Dinamis File Excel Pricelist KARISMA ERP.
Membaca seluruh sheet produk aktif, mendeteksi posisi kolom header secara dinamis,
menangani pewarisan baris parent-child (nama produk & tanggal), dan mengeluarkan JSON.
"""

import json
import sys
import re
from datetime import datetime, date
import openpyxl


def to_float(val):
    """Konversi aman nilai sel Excel ke float."""
    if val is None or isinstance(val, bool):
        return 0.0
    if isinstance(val, (int, float)):
        return float(val)
    s = str(val).strip()
    if not s or s.startswith('#') or s.startswith('='):
        return 0.0
    s = s.replace('Rp', '').replace('rp', '').replace(' ', '')
    # Tangani format ribuan titik atau koma
    if ',' in s and '.' in s:
        s = s.replace('.', '').replace(',', '.')
    elif ',' in s:
        parts = s.split(',')
        if len(parts[-1]) <= 2:
            s = s.replace(',', '.')
        else:
            s = s.replace(',', '')
    try:
        return float(s)
    except ValueError:
        return 0.0


def norm_text(val):
    """Normalisasi teks sel Excel."""
    if val is None:
        return ''
    if isinstance(val, (datetime, date)):
        return val.strftime('%Y-%m-%d')
    s = str(val).strip()
    if s.startswith('#') or s.startswith('='):
        return ''
    return re.sub(r'\s+', ' ', s)


def detect_columns(sheet):
    """Mendeteksi indeks kolom secara dinamis pada baris header (row 4..8)."""
    cols = {
        'no': 2,
        'nama': 3,
        'hpp_lama': None,
        'hpp_baru': None,
        'hpp_prog': None,
        'tanggal': None,
        'ket': None,
        'harga_start': None,
        'harga_r1': None,
        'harga_r2': None,
        'sales_pct': None,
        'sales_rp': None,
        'prog1_pct': None,
        'prog1_rp': None,
        'prog2_rp': None,
        'max_main_col': 26,
    }

    # Pindai baris 4..8 untuk label header utama
    for r in range(4, 9):
        for c in range(1, min(35, sheet.max_column + 1)):
            v = norm_text(sheet.cell(r, c).value).lower()
            if not v:
                continue
            if v == 'no' and c <= 4:
                cols['no'] = c
            elif 'nama barang' in v and c <= 5:
                cols['nama'] = c
            elif 'hpp from company' in v:
                cols['hpp_lama'] = c
                cols['hpp_baru'] = c + 1
                cols['hpp_prog'] = c + 2
            elif v == 'lama' and cols['hpp_lama'] is None and 7 <= c <= 14:
                cols['hpp_lama'] = c
            elif v in ('baru', 'dd') and cols['hpp_baru'] is None and 8 <= c <= 15:
                cols['hpp_baru'] = c
            elif v == 'prog' and cols['hpp_prog'] is None and 9 <= c <= 16:
                cols['hpp_prog'] = c
            elif 'tanggal' in v and c <= 18:
                cols['tanggal'] = c
            elif v in ('ket', 'keterangan') and cols['ket'] is None and 10 <= c <= 18:
                cols['ket'] = c
            elif 'harga jual karisma' in v and cols['harga_start'] is None:
                cols['harga_start'] = c
            elif v in ('r1', 'quantity', 'qty', 'r 1') and cols['harga_r1'] is None and 14 <= c <= 20:
                cols['harga_r1'] = c
            elif v in ('r2', 'kios', 'r 2') and cols['harga_r2'] is None and 15 <= c <= 22:
                cols['harga_r2'] = c
            elif v in ('sales', 'value') and cols['sales_pct'] is None and 16 <= c <= 24:
                if v == 'sales':
                    cols['sales_pct'] = c
                    cols['sales_rp'] = c + 1
            elif 'program 1' in v and cols['prog1_pct'] is None:
                cols['prog1_pct'] = c
                cols['prog1_rp'] = c + 1
            elif v == 'program' and cols['prog1_pct'] is not None and c > cols['prog1_pct'] + 1 and cols['prog2_rp'] is None:
                cols['prog2_rp'] = c
            elif 'net price' in v:
                cols['max_main_col'] = c

    # Fallback standar jika header tidak lengkap
    if cols['hpp_lama'] is None:
        cols['hpp_lama'] = 10
    if cols['hpp_baru'] is None:
        cols['hpp_baru'] = cols['hpp_lama'] + 1
    if cols['hpp_prog'] is None:
        cols['hpp_prog'] = cols['hpp_lama'] + 2
    if cols['tanggal'] is None:
        cols['tanggal'] = cols['hpp_prog'] + 1
    if cols['ket'] is None:
        cols['ket'] = cols['tanggal'] + 1
    if cols['harga_start'] is None:
        cols['harga_start'] = cols['ket'] + 1
    if cols['harga_r1'] is None:
        cols['harga_r1'] = cols['harga_start'] + 1
    if cols['harga_r2'] is None:
        cols['harga_r2'] = cols['harga_r1'] + 1
    if cols['sales_pct'] is None:
        cols['sales_pct'] = cols['harga_r2'] + 1
    if cols['sales_rp'] is None:
        cols['sales_rp'] = cols['sales_pct'] + 1
    if cols['prog1_pct'] is None:
        cols['prog1_pct'] = cols['sales_rp'] + 1
    if cols['prog1_rp'] is None:
        cols['prog1_rp'] = cols['prog1_pct'] + 1
    if cols['prog2_rp'] is None:
        cols['prog2_rp'] = cols['prog1_rp'] + 1

    return cols


def extract_packing(sheet, row_idx, start_col, end_col):
    """Mengekstrak info packing (volume per box, ukuran kemasan, teks packing)."""
    tokens = []
    nums = []
    unit = ''
    for c in range(start_col, end_col):
        val = sheet.cell(row_idx, c).value
        if val is None:
            continue
        if isinstance(val, (int, float)):
            num_val = float(val)
            if num_val > 0:
                nums.append(num_val)
                tokens.append(str(int(num_val)) if num_val.is_integer() else str(num_val))
        else:
            s = norm_text(val)
            if not s:
                continue
            tokens.append(s)
            if s.lower() not in ('x', '×', '*', '-'):
                # Deteksi satuan seperti ml, ltr, l, gr, g, kg, cc, pcs, btl, sct, tablet, butir
                m = re.match(r'^([0-9]+(?:[.,][0-9]+)?)\s*([a-zA-Z]+)$', s)
                if m:
                    nums.append(to_float(m.group(1)))
                    unit = m.group(2)
                elif re.match(r'^[a-zA-Z]+$', s):
                    unit = s

    raw_pack = ' '.join(tokens).strip()
    volume_per_box = 0.0
    kemasan_qty = 0.0
    ukuran_kemasan = ''

    if len(nums) >= 3:
        # Format bertingkat misal 24 x 40 x 1 gr -> box = 24*40 = 960, kemasan = 1 gr
        volume_per_box = nums[0] * nums[1]
        kemasan_qty = nums[2]
    elif len(nums) == 2:
        # Format standar misal 100 x 100 ml -> box = 100, kemasan = 100 ml
        volume_per_box = nums[0]
        kemasan_qty = nums[1]
    elif len(nums) == 1:
        volume_per_box = 1.0
        kemasan_qty = nums[0]

    if kemasan_qty > 0:
        q_str = str(int(kemasan_qty)) if kemasan_qty.is_integer() else str(kemasan_qty)
        ukuran_kemasan = (q_str + ' ' + unit).strip()
    elif unit:
        ukuran_kemasan = unit
    elif raw_pack:
        ukuran_kemasan = raw_pack[:100]

    return raw_pack[:100], round(volume_per_box, 2), round(kemasan_qty, 2), unit[:50], ukuran_kemasan[:100]


def looks_like_active_ingredient(text):
    """Deteksi apakah teks kolom nama pada baris anak adalah bahan aktif (bukan produk baru)."""
    s = text.strip()
    if not s:
        return False
    # Bahan aktif sering diawali huruf kecil, mengandung '+' atau '%' tanpa kapitalisasi merek
    if s[0].islower():
        return True
    if '%' in s and s.lower() == s:
        return True
    return False


def parse_workbook(excel_path):
    wb = openpyxl.load_workbook(excel_path, data_only=True)
    results = []
    sheet_stats = []

    for sheet_name in wb.sheetnames:
        clean_name = sheet_name.strip()
        if clean_name.lower() == 'menu' or clean_name.startswith('Lembar') or clean_name == '':
            continue

        sheet = wb[sheet_name]
        # Ambil judul perusahaan dari baris 2..4
        sheet_title = ''
        for r in (3, 2, 4):
            for c in (2, 3, 4):
                t = norm_text(sheet.cell(r, c).value)
                if t and t.lower() not in ('no', 'nama barang'):
                    sheet_title = t
                    break
            if sheet_title:
                break

        cols = detect_columns(sheet)
        current_name = ''
        current_merk = ''
        current_active = ''
        current_date = ''
        just_started_product = False
        row_count_in_sheet = 0
        max_r = min(sheet.max_row, 800)

        for r in range(8, max_r + 1):
            no_val = norm_text(sheet.cell(r, cols['no']).value)
            nama_val = norm_text(sheet.cell(r, cols['nama']).value)
            merk_or_extra = norm_text(sheet.cell(r, cols['nama'] + 1).value) if cols['hpp_lama'] > cols['nama'] + 2 else ''
            if merk_or_extra in ('"', '”'):
                merk_or_extra = current_merk
            elif merk_or_extra and merk_or_extra not in ('x', 'X') and not merk_or_extra.replace('.', '').isdigit() and not looks_like_active_ingredient(merk_or_extra):
                current_merk = merk_or_extra

            hpp_lama = to_float(sheet.cell(r, cols['hpp_lama']).value)
            hpp_baru = to_float(sheet.cell(r, cols['hpp_baru']).value)
            hpp_prog = to_float(sheet.cell(r, cols['hpp_prog']).value)
            tgl_val = norm_text(sheet.cell(r, cols['tanggal']).value)
            ket_val = norm_text(sheet.cell(r, cols['ket']).value)

            harga_partai = to_float(sheet.cell(r, cols['harga_start']).value)
            harga_r1 = to_float(sheet.cell(r, cols['harga_r1']).value)
            harga_r2 = to_float(sheet.cell(r, cols['harga_r2']).value)

            # Pada beberapa sheet (misal Jagung), kolom harga_start == harga_r1 jika tidak ada partai terpisah
            if cols['harga_start'] == cols['harga_r1']:
                harga_partai = 0.0

            sv_raw = to_float(sheet.cell(r, cols['sales_pct']).value)
            sv_pct = sv_raw * 100.0 if (0 < sv_raw < 1) else sv_raw
            if sv_pct < 0 or sv_pct > 100:
                sv_pct = 0.0
            sv_rp = to_float(sheet.cell(r, cols['sales_rp']).value)

            p1_raw = to_float(sheet.cell(r, cols['prog1_pct']).value)
            p1_pct = p1_raw * 100.0 if (0 < p1_raw < 1) else p1_raw
            if p1_pct < 0 or p1_pct > 100:
                p1_pct = 0.0
            p1_rp = to_float(sheet.cell(r, cols['prog1_rp']).value)
            p2_rp = to_float(sheet.cell(r, cols['prog2_rp']).value)

            raw_pack, vol_box, kem_qty, kem_unit, ukuran_kem = extract_packing(
                sheet, r, cols['nama'] + 1, cols['hpp_lama']
            )

            has_price = any(x > 0 for x in (hpp_lama, hpp_baru, hpp_prog, harga_partai, harga_r1, harga_r2))

            if nama_val:
                # Cek apakah baris ini adalah header sub-kategori tanpa harga
                if not has_price and not raw_pack:
                    current_name = nama_val
                    current_active = ''
                    just_started_product = False
                    continue

                if just_started_product and looks_like_active_ingredient(nama_val):
                    current_active = nama_val
                    just_started_product = False
                else:
                    # Ekstrak bahan aktif dalam tanda kurung jika ada, misal "Amolin (propi + difeno)"
                    m_paren = re.search(r'\(([^)]+)\)', nama_val)
                    if m_paren and len(m_paren.group(1)) > 2:
                        current_active = m_paren.group(1).strip()
                    else:
                        current_active = ''
                    current_name = nama_val
                    just_started_product = True
            else:
                just_started_product = False

            if tgl_val == '"' or tgl_val == '”':
                tgl_val = current_date
            elif tgl_val:
                current_date = tgl_val

            if not has_price or not current_name:
                continue

            # Gabungkan merk jika sheet memakai kolom merk (seperti BCA / Ksg 6)
            final_name = current_name
            if merk_or_extra and merk_or_extra not in ('"', '”', 'x', 'X') and not merk_or_extra.replace('.', '').isdigit():
                if merk_or_extra.lower() not in final_name.lower() and not looks_like_active_ingredient(merk_or_extra):
                    final_name = f"{current_name} {merk_or_extra}".strip()

            results.append({
                'sheet_name': sheet_name,
                'sheet_title': sheet_title[:250],
                'row_number': r,
                'raw_nama_barang': final_name[:250],
                'raw_bahan_aktif': current_active[:250],
                'raw_packing_str': raw_pack[:100],
                'volume_per_box': vol_box,
                'kemasan_qty': kem_qty,
                'kemasan_satuan': kem_unit,
                'ukuran_kemasan': ukuran_kem[:100],
                'hpp_lama': round(hpp_lama, 2),
                'hpp_baru': round(hpp_baru, 2),
                'hpp_prog': round(hpp_prog, 2),
                'tgl_berlaku_text': tgl_val[:100],
                'keterangan': ket_val[:500],
                'harga_partai': round(harga_partai, 2),
                'harga_r1': round(harga_r1, 2),
                'harga_r2': round(harga_r2, 2),
                'sales_value_pct': round(sv_pct, 4),
                'sales_value_rp': round(sv_rp, 2),
                'prog1_pct': round(p1_pct, 4),
                'prog1_rp': round(p1_rp, 2),
                'prog2_rp': round(p2_rp, 2),
            })
            row_count_in_sheet += 1

        if row_count_in_sheet > 0:
            sheet_stats.append({'sheet': sheet_name, 'title': sheet_title, 'rows': row_count_in_sheet})

    return {'rows': results, 'sheets': sheet_stats}


if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Path file Excel wajib diberikan'}))
        sys.exit(1)
    data = parse_workbook(sys.argv[1])
    print(json.dumps(data, ensure_ascii=False))
