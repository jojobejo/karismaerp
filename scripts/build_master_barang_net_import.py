"""Membuat SQL empat field net dari sheet Master tanpa mengubah workbook."""
import argparse
from collections import Counter
from decimal import Decimal
import hashlib
import json
from pathlib import Path
import xml.etree.ElementTree as ET
import zipfile


def extract_rows(source):
    namespace = {"m": "http://schemas.openxmlformats.org/spreadsheetml/2006/main"}
    with zipfile.ZipFile(source) as archive:
        strings = ["".join(item.itertext()) for item in ET.fromstring(
            archive.read("xl/sharedStrings.xml")).findall("m:si", namespace)]
        sheet = ET.fromstring(archive.read("xl/worksheets/sheet2.xml"))
        rows = []
        for row in sheet.findall("m:sheetData/m:row", namespace):
            cells = {}
            for cell in row.findall("m:c", namespace):
                value = cell.find("m:v", namespace)
                value = value.text if value is not None else ""
                if cell.get("t") == "s":
                    value = strings[int(value)] if value else ""
                cells["".join(filter(str.isalpha, cell.get("r")))] = value
            if int(row.get("r")) == 2:
                assert cells.get("A") == "Kode" and cells.get("I") == "Net (gr/ml)", "Header sumber tidak sesuai"
            if int(row.get("r")) < 3 or not cells.get("A", "").strip():
                continue
            values = [Decimal(cells[column]) for column in "IJKL"]
            net, pack, box, box_kg = values
            dimensions = Decimal(cells["E"]) * Decimal(cells["F"]) * Decimal(cells["G"])
            assert pack == net / 1000 and box == net * dimensions and box_kg == box / 1000, "Rumus tidak konsisten pada baris " + row.get("r")
            assert all(0 <= value <= Decimal("999999999.999999") and value == value.quantize(Decimal(".000001")) for value in values), "Nilai di luar presisi database"
            rows.append((cells["A"].strip(), tuple(format(value, ".6f") for value in values)))
    return rows


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("source", type=Path)
    parser.add_argument("output", type=Path)
    arguments = parser.parse_args()
    rows = extract_rows(arguments.source)
    unique = {}
    for code, values in rows:
        if code in unique and unique[code] != values:
            raise ValueError("Kode berulang memiliki net berbeda: " + code)
        unique[code] = values
    columns = "`net_gr_ml`, `net_pack_btl_kg`, `net_box`, `net_box_kg`"
    sql = ["-- Sumber: Konversi Net Berat-Packaging.xlsx, Master!A3:L7973",
           "-- SHA256 sumber: " + hashlib.sha256(arguments.source.read_bytes()).hexdigest(),
           "-- Hanya empat field net diperbarui berdasarkan kode; barang baru tidak dibuat.",
           "CREATE TEMPORARY TABLE `tmp_master_barang_net_import` (`kode_barang` VARCHAR(100) PRIMARY KEY, " + ", ".join("`" + field + "` DECIMAL(15,6) NOT NULL" for field in ["net_gr_ml", "net_pack_btl_kg", "net_box", "net_box_kg"]) + ");"]
    items = sorted(unique.items())
    for start in range(0, len(items), 400):
        values = ["(CONVERT(0x" + code.encode("utf8").hex() + " USING utf8mb4), " + ", ".join(net_values) + ")" for code, net_values in items[start:start + 400]]
        sql.append("INSERT INTO `tmp_master_barang_net_import` (`kode_barang`, " + columns + ") VALUES\n" + ",\n".join(values) + ";")
    sql.extend([
        "SELECT COUNT(*) AS kode_sumber_unik, SUM(EXISTS(SELECT 1 FROM tbpo_barang b WHERE b.kode_barang = s.kode_barang)) AS kode_cocok FROM tmp_master_barang_net_import s;",
        "START TRANSACTION;",
        "UPDATE tbpo_barang b INNER JOIN tmp_master_barang_net_import s ON s.kode_barang = b.kode_barang SET b.net_gr_ml=s.net_gr_ml, b.net_pack_btl_kg=s.net_pack_btl_kg, b.net_box=s.net_box, b.net_box_kg=s.net_box_kg;",
        "COMMIT;",
        "SELECT s.kode_barang AS kode_tidak_ditemukan FROM tmp_master_barang_net_import s LEFT JOIN tbpo_barang b ON b.kode_barang=s.kode_barang WHERE b.id_barang IS NULL ORDER BY s.kode_barang;",
        "SELECT COUNT(*) AS baris_cocok, SUM(b.net_gr_ml<>s.net_gr_ml OR b.net_pack_btl_kg<>s.net_pack_btl_kg OR b.net_box<>s.net_box OR b.net_box_kg<>s.net_box_kg) AS selisih_net FROM tbpo_barang b INNER JOIN tmp_master_barang_net_import s ON s.kode_barang=b.kode_barang;",
        "DROP TEMPORARY TABLE tmp_master_barang_net_import;",
    ])
    arguments.output.parent.mkdir(parents=True, exist_ok=True)
    arguments.output.write_text("\n\n".join(sql) + "\n", encoding="utf8")
    counts = Counter(code for code, _ in rows)
    print(json.dumps({"baris_sumber": len(rows), "kode_unik": len(unique), "kode_berulang_identik": {code: count for code, count in counts.items() if count > 1}, "sql": str(arguments.output)}, indent=2))


if __name__ == "__main__":
    main()
