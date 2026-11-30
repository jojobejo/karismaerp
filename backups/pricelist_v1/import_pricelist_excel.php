<?php
/**
 * Script & Library Ekstraksi + Smart Auto-Matcher Excel Pricelist KARISMA ERP
 *
 * Dapat dijalankan langsung via CLI:
 *   php scripts/import_pricelist_excel.php [optional_excel_path]
 * Atau dipanggil dari aplikasi CI3 melalui fungsi run_pricelist_excel_sync($db, $excelPath, $user).
 */

if (!function_exists('pl_normalize_text')) {
    function pl_normalize_text($str)
    {
        $s = strtolower(trim((string)$str));
        $s = preg_replace('/\([^)]*\)/', ' ', $s);
        $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim($s);
    }
}

if (!function_exists('pl_strip_pack_tokens')) {
    function pl_strip_pack_tokens($str)
    {
        $s = strtolower(trim((string)$str));
        // Hapus pola kemasan seperti "100 x 100 ml", "10 x 1 ltr", "20x500gr"
        $s = preg_replace('/\b\d+\s*[x×]\s*\d+(?:[.,]\d+)?\s*(?:ml|ltr|l|cc|gr|g|kg|pcs|btl|sct|tab|btr)?\b/i', ' ', $s);
        $s = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:ml|ltr|l|cc|gr|g|kg|pcs|btl|sct|tab|btr)\b/i', ' ', $s);
        return pl_normalize_text($s);
    }
}

if (!function_exists('pl_normalize_unit_qty')) {
    function pl_normalize_unit_qty($qty, $unit)
    {
        $q = (float)$qty;
        $u = strtolower(trim((string)$unit));
        if ($q <= 0) {
            return [0.0, ''];
        }
        if (in_array($u, ['ltr', 'l', 'liter'], true)) {
            return [$q * 1000.0, 'vol'];
        }
        if (in_array($u, ['ml', 'cc'], true)) {
            return [$q, 'vol'];
        }
        if ($u === 'kg') {
            return [$q * 1000.0, 'wt'];
        }
        if (in_array($u, ['gr', 'g', 'gram'], true)) {
            return [$q, 'wt'];
        }
        return [$q, $u];
    }
}

if (!function_exists('pl_extract_erp_pack_info')) {
    function pl_extract_erp_pack_info($namaBarang, $isi, $kemasan, $satuan)
    {
        $boxQty = (float)$isi;
        $packVal = (float)$kemasan;
        $packType = '';

        $lower = strtolower((string)$namaBarang);
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*[x×]\s*(\d+(?:[.,]\d+)?)\s*(ml|ltr|l|cc|gr|g|kg)\b/i', $lower, $m)) {
            if ($boxQty <= 0) {
                $boxQty = (float)str_replace(',', '.', $m[1]);
            }
            list($normVal, $normType) = pl_normalize_unit_qty((float)str_replace(',', '.', $m[2]), $m[3]);
            if ($normVal > 0) {
                $packVal = $normVal;
                $packType = $normType;
            }
        } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(ml|ltr|l|cc|gr|g|kg)\b/i', $lower, $m)) {
            list($normVal, $normType) = pl_normalize_unit_qty((float)str_replace(',', '.', $m[1]), $m[2]);
            if ($normVal > 0) {
                $packVal = $normVal;
                $packType = $normType;
            }
        }

        if ($packVal > 0 && $packType === '') {
            $satLower = strtolower(trim((string)$satuan));
            if (in_array($satLower, ['btl', 'botol', 'drg', 'jrg'], true)) {
                $packType = 'vol';
            } elseif (in_array($satLower, ['pack', 'pak', 'sct', 'sachet', 'sak', 'zak', 'bgk', 'bks'], true)) {
                $packType = 'wt';
            }
        }

        return [$boxQty, $packVal, $packType];
    }
}

if (!function_exists('pl_resolve_supplier_map')) {
    function pl_resolve_supplier_map($suppliers, $sheetNamesWithTitles)
    {
        // Pemetaan manual eksplisit untuk singkatan nama sheet Excel yang umum
        $aliasMap = [
            'advansia' => 'ADVAN',
            'agm' => 'AGROG',
            'agricon' => 'AGRIC',
            'arysta' => 'ARYST',
            'basf' => 'BASF',
            'bayer' => 'BAYER',
            'behn' => 'BEHN',
            'bca' => 'BENIH',
            'dalzon' => 'DALZO',
            'bina gk' => 'BINA',
            'dow' => 'DOW',
            'dupont' => 'DUPON',
            'excel meg indo' => 'EXCEL',
            'nufarm' => 'NUFAR',
            'pertiwi' => 'AGRIM',
            'syngenta' => 'SYNGE',
            'syngenta seed' => 'SYNGE',
            'tanindo' => 'TANIN',
            'upl' => 'UPL',
            'kujang' => 'KUJAN',
            'petro k' => 'PETRO',
            'petro s' => 'PETRO',
            'saprotan' => 'SAPRO',
            'mahakam' => 'MAHAK',
            'javamas' => 'JAVAM',
            'javamas1' => 'JAVAM',
            'indotani' => 'INDOT',
            'artha' => 'ARTHA',
            'tani murni' => 'TANIM',
            'royal agro' => 'ROYAL',
            'sanitas' => 'SANIT',
            'sari kresna' => 'SARIK',
            'trisna' => 'TRISN',
            'farmco' => 'FARMC',
            'danken' => 'DANKE',
            'sumans' => 'SUMAN',
            'starmetal' => 'STARM',
            'binangun' => 'BINAN',
            'deli std' => 'DELI',
            'wPKA' => 'WPKA',
        ];

        $normSuppliers = [];
        foreach ($suppliers as $sup) {
            $kd = trim((string)$sup['kd_suplier']);
            $nm = strtolower(trim((string)$sup['nama_suplier']));
            $cleanNm = trim(preg_replace('/\b(pt|cv|ud|tbk|indonesia|agro|indo)\b\.?/i', ' ', $nm));
            $cleanNm = preg_replace('/[^a-z0-9\s]/', ' ', $cleanNm);
            $cleanNm = trim(preg_replace('/\s+/', ' ', $cleanNm));
            $normSuppliers[] = [
                'kd_suplier' => $kd,
                'nama_raw' => $nm,
                'nama_clean' => $cleanNm,
            ];
        }

        $result = [];
        foreach ($sheetNamesWithTitles as $sheetName => $title) {
            $sLower = strtolower(trim((string)$sheetName));
            $tLower = strtolower(trim((string)$title));
            $tClean = trim(preg_replace('/\b(pt|cv|ud|tbk|indonesia)\b\.?/i', ' ', $tLower));
            $tClean = trim(preg_replace('/[^a-z0-9\s]/', ' ', $tClean));

            $bestKd = null;
            $bestScore = 0;

            // 1. Cek alias prefix kd_suplier
            if (isset($aliasMap[$sLower])) {
                $pref = $aliasMap[$sLower];
                foreach ($normSuppliers as $ns) {
                    if (stripos($ns['kd_suplier'], $pref) === 0) {
                        $bestKd = $ns['kd_suplier'];
                        $bestScore = 90;
                        break;
                    }
                }
            }

            // 2. Cocokkan kemiripan nama sheet/title dengan nama_suplier
            foreach ($normSuppliers as $ns) {
                if ($ns['nama_clean'] === '') {
                    continue;
                }
                if ($sLower !== '' && strpos($ns['nama_raw'], $sLower) !== false) {
                    $sc = 85;
                } elseif ($tClean !== '' && strpos($ns['nama_clean'], $tClean) !== false) {
                    $sc = 85;
                } else {
                    similar_text($tClean ?: $sLower, $ns['nama_clean'], $pct);
                    $sc = $pct;
                }
                if ($sc > $bestScore && $sc >= 65) {
                    $bestScore = $sc;
                    $bestKd = $ns['kd_suplier'];
                }
            }

            $result[$sheetName] = $bestKd;
        }

        return $result;
    }
}

if (!function_exists('run_pricelist_excel_sync')) {
    /**
     * Mengeksekusi parser Python, melakukan Smart Auto-Matching ke tbpo_barang,
     * mengisi tb_pricelist_excel_staging, dan menerapkan baris MATCHED ke tb_pricelist_barang.
     *
     * @param CI_DB_query_builder|mysqli $dbDriver
     * @param string $excelPath
     * @param string $user
     * @param bool $isMysqli
     * @return array
     */
    function run_pricelist_excel_sync($dbDriver, $excelPath, $user = 'SYSTEM_EXCEL', $isMysqli = false)
    {
        if (!file_exists($excelPath)) {
            return ['success' => false, 'message' => 'File Excel tidak ditemukan: ' . $excelPath];
        }

        $parserScript = dirname(__FILE__) . '/parse_pricelist_excel.py';
        if (!file_exists($parserScript)) {
            return ['success' => false, 'message' => 'Script parser Python tidak ditemukan.'];
        }

        $cmd = 'python3 ' . escapeshellarg($parserScript) . ' ' . escapeshellarg($excelPath) . ' 2>/dev/null';
        $jsonOut = shell_exec($cmd);
        $parsed = json_decode((string)$jsonOut, true);
        if (!is_array($parsed) || empty($parsed['rows'])) {
            return ['success' => false, 'message' => 'Gagal membaca data dari file Excel atau data kosong.'];
        }

        // Helper query lintas CI3 DB atau mysqli langsung
        $fetchAll = function ($sql) use ($dbDriver, $isMysqli) {
            if ($isMysqli) {
                $res = $dbDriver->query($sql);
                $out = [];
                if ($res) {
                    while ($r = $res->fetch_assoc()) {
                        $out[] = $r;
                    }
                }
                return $out;
            }
            return $dbDriver->query($sql)->result_array();
        };

        $execSql = function ($sql) use ($dbDriver, $isMysqli) {
            if ($isMysqli) {
                return $dbDriver->query($sql);
            }
            return $dbDriver->query($sql);
        };

        $escape = function ($val) use ($dbDriver, $isMysqli) {
            if ($val === null) {
                return 'NULL';
            }
            if ($isMysqli) {
                return "'" . $dbDriver->real_escape_string((string)$val) . "'";
            }
            return $dbDriver->escape((string)$val);
        };

        // Muat Master Barang & Master Supplier
        $erpItemsRaw = $fetchAll("SELECT kode_barang, nama_barang, kd_suplier, satuan, isi, kemasan, bhn_aktif FROM tbpo_barang WHERE is_active = 'T'");
        $suppliersRaw = $fetchAll("SELECT kd_suplier, nama_suplier FROM tbpo_suplier");

        $sheetTitles = [];
        foreach ($parsed['sheets'] as $sh) {
            $sheetTitles[$sh['sheet']] = $sh['title'];
        }
        $sheetSupMap = pl_resolve_supplier_map($suppliersRaw, $sheetTitles);

        // Bangun indeks terstruktur untuk pencocokan cepat
        $erpItems = [];
        $tokenIndex = [];
        foreach ($erpItemsRaw as $idx => $item) {
            $coreName = pl_strip_pack_tokens($item['nama_barang']);
            $tokens = array_values(array_filter(explode(' ', $coreName), function ($t) {
                return strlen($t) >= 2;
            }));
            list($boxQty, $packVal, $packType) = pl_extract_erp_pack_info(
                $item['nama_barang'],
                $item['isi'],
                $item['kemasan'],
                $item['satuan']
            );

            $erpItems[$idx] = [
                'kode_barang' => $item['kode_barang'],
                'nama_barang' => $item['nama_barang'],
                'kd_suplier' => $item['kd_suplier'],
                'bhn_aktif' => $item['bhn_aktif'],
                'satuan' => $item['satuan'],
                'core_name' => $coreName,
                'tokens' => $tokens,
                'box_qty' => $boxQty,
                'pack_val' => $packVal,
                'pack_type' => $packType,
            ];

            // Indeks berdasarkan token pertama & semua token >= 3 huruf
            foreach ($tokens as $tok) {
                if (strlen($tok) >= 3) {
                    $tokenIndex[$tok][] = $idx;
                }
            }
        }

        // Kosongkan staging sebelumnya agar bersih sesuai file terbaru
        $execSql("TRUNCATE TABLE tb_pricelist_excel_staging");

        $matchedCount = 0;
        $suggestedCount = 0;
        $unmatchedCount = 0;
        $bestPerKodeBarang = [];
        $insertBatch = [];

        foreach ($parsed['rows'] as $row) {
            $sheetName = $row['sheet_name'];
            $expectedSup = $sheetSupMap[$sheetName] ?? null;

            $exCore = pl_strip_pack_tokens($row['raw_nama_barang']);
            $exTokens = array_values(array_filter(explode(' ', $exCore), function ($t) {
                return strlen($t) >= 2;
            }));
            list($exPackVal, $exPackType) = pl_normalize_unit_qty($row['kemasan_qty'], $row['kemasan_satuan']);
            $exBoxQty = (float)$row['volume_per_box'];

            // Kumpulkan kandidat dari inverted index token
            $candidateMap = [];
            foreach ($exTokens as $tok) {
                if (strlen($tok) >= 3 && isset($tokenIndex[$tok])) {
                    foreach ($tokenIndex[$tok] as $itemIdx) {
                        $candidateMap[$itemIdx] = ($candidateMap[$itemIdx] ?? 0) + 1;
                    }
                }
            }

            // Jika tidak ada token >= 3 huruf yang cocok, cek dengan token >= 2 huruf
            if (empty($candidateMap) && !empty($exTokens)) {
                $firstTok = $exTokens[0];
                foreach ($erpItems as $itemIdx => $ei) {
                    if (in_array($firstTok, $ei['tokens'], true)) {
                        $candidateMap[$itemIdx] = 1;
                    }
                }
            }

            $bestScore = 0.0;
            $bestItem = null;

            if (!empty($candidateMap) && !empty($exTokens)) {
                arsort($candidateMap);
                $topCandidates = array_slice(array_keys($candidateMap), 0, 35, true);

                foreach ($topCandidates as $itemIdx) {
                    $ei = $erpItems[$itemIdx];

                    // 1. Skor Kemiripan Nama (maks 60)
                    $commonTokens = array_intersect($exTokens, $ei['tokens']);
                    $tokenRatio = count($commonTokens) / max(1, count($exTokens));
                    similar_text($exCore, $ei['core_name'], $simPct);
                    $nameScore = ($tokenRatio * 40.0) + (($simPct / 100.0) * 20.0);

                    // Bonus jika token pertama (merek utama) sama persis
                    if (!empty($ei['tokens']) && $exTokens[0] === $ei['tokens'][0]) {
                        $nameScore += 8.0;
                    }

                    // 2. Skor Kemasan & Box (maks 25)
                    $packScore = 0.0;
                    if ($exPackVal > 0 && $ei['pack_val'] > 0) {
                        if (abs($exPackVal - $ei['pack_val']) < 0.01 && ($exPackType === '' || $ei['pack_type'] === '' || $exPackType === $ei['pack_type'])) {
                            $packScore += 18.0;
                        } else {
                            // Penalti keras jika ukuran kemasan beda (misal 100ml vs 500ml)
                            $packScore -= 22.0;
                        }
                    }
                    if ($exBoxQty > 0 && $ei['box_qty'] > 0 && abs($exBoxQty - $ei['box_qty']) < 0.01) {
                        $packScore += 7.0;
                    }

                    // 3. Skor Supplier (maks 15)
                    $supScore = 0.0;
                    if ($expectedSup !== null && $ei['kd_suplier'] === $expectedSup) {
                        $supScore = 15.0;
                    }

                    $totalScore = max(0.0, min(100.0, round($nameScore + $packScore + $supScore, 2)));
                    if ($totalScore > $bestScore) {
                        $bestScore = $totalScore;
                        $bestItem = $ei;
                    }
                }
            }

            if ($bestItem !== null && $bestScore >= 72.0) {
                $status = 'MATCHED';
                $matchedCount++;
            } elseif ($bestItem !== null && $bestScore >= 48.0) {
                $status = 'SUGGESTED';
                $suggestedCount++;
            } else {
                $status = 'UNMATCHED';
                $unmatchedCount++;
                if ($bestScore < 30.0) {
                    $bestItem = null;
                    $bestScore = 0.0;
                }
            }

            $matchedKd = $bestItem ? $bestItem['kode_barang'] : null;
            $matchedSup = $bestItem ? $bestItem['kd_suplier'] : $expectedSup;
            $isApplied = ($status === 'MATCHED') ? 1 : 0;

            $insertBatch[] = "(" .
                $escape($sheetName) . "," .
                $escape($row['sheet_title']) . "," .
                (int)$row['row_number'] . "," .
                $escape($row['raw_nama_barang']) . "," .
                $escape($row['raw_bahan_aktif']) . "," .
                $escape($row['raw_packing_str']) . "," .
                (float)$row['volume_per_box'] . "," .
                (float)$row['kemasan_qty'] . "," .
                $escape($row['kemasan_satuan']) . "," .
                $escape($row['ukuran_kemasan']) . "," .
                (float)$row['hpp_lama'] . "," .
                (float)$row['hpp_baru'] . "," .
                (float)$row['hpp_prog'] . "," .
                $escape($row['tgl_berlaku_text']) . "," .
                $escape($row['keterangan']) . "," .
                (float)$row['harga_partai'] . "," .
                (float)$row['harga_r1'] . "," .
                (float)$row['harga_r2'] . "," .
                (float)$row['sales_value_pct'] . "," .
                (float)$row['sales_value_rp'] . "," .
                (float)$row['prog1_pct'] . "," .
                (float)$row['prog1_rp'] . "," .
                (float)$row['prog2_rp'] . "," .
                ($matchedSup ? $escape($matchedSup) : "NULL") . "," .
                ($matchedKd ? $escape($matchedKd) : "NULL") . "," .
                (float)$bestScore . "," .
                $escape($status) . "," .
                $isApplied .
                ")";

            if (count($insertBatch) >= 250) {
                $sqlIns = "INSERT INTO tb_pricelist_excel_staging (
                    sheet_name, sheet_title, row_number, raw_nama_barang, raw_bahan_aktif, raw_packing_str,
                    volume_per_box, kemasan_qty, kemasan_satuan, ukuran_kemasan,
                    hpp_lama, hpp_baru, hpp_prog, tgl_berlaku_text, keterangan,
                    harga_partai, harga_r1, harga_r2, sales_value_pct, sales_value_rp,
                    prog1_pct, prog1_rp, prog2_rp, matched_kd_suplier, matched_kd_barang,
                    match_score, match_status, is_applied
                ) VALUES " . implode(',', $insertBatch);
                $execSql($sqlIns);
                $insertBatch = [];
            }

            if ($status === 'MATCHED' && $matchedKd !== null) {
                $prevScore = $bestPerKodeBarang[$matchedKd]['score'] ?? -1;
                if ($bestScore >= $prevScore) {
                    $bestPerKodeBarang[$matchedKd] = [
                        'score' => $bestScore,
                        'row' => $row,
                        'item' => $bestItem,
                    ];
                }
            }
        }

        if (!empty($insertBatch)) {
            $sqlIns = "INSERT INTO tb_pricelist_excel_staging (
                sheet_name, sheet_title, row_number, raw_nama_barang, raw_bahan_aktif, raw_packing_str,
                volume_per_box, kemasan_qty, kemasan_satuan, ukuran_kemasan,
                hpp_lama, hpp_baru, hpp_prog, tgl_berlaku_text, keterangan,
                harga_partai, harga_r1, harga_r2, sales_value_pct, sales_value_rp,
                prog1_pct, prog1_rp, prog2_rp, matched_kd_suplier, matched_kd_barang,
                match_score, match_status, is_applied
            ) VALUES " . implode(',', $insertBatch);
            $execSql($sqlIns);
        }

        // Ambil mapping id_staging terbaru per matched_kd_barang untuk direferensikan
        $stagingIds = [];
        $stRows = $fetchAll("SELECT id_staging, matched_kd_barang FROM tb_pricelist_excel_staging WHERE match_status = 'MATCHED' AND matched_kd_barang IS NOT NULL");
        foreach ($stRows as $sr) {
            $stagingIds[$sr['matched_kd_barang']] = (int)$sr['id_staging'];
        }

        // Terapkan seluruh baris MATCHED ke tb_pricelist_barang dengan kalkulasi rumus Excel
        $appliedCount = 0;
        foreach ($bestPerKodeBarang as $kdBarang => $pack) {
            $r = $pack['row'];
            $it = $pack['item'];

            $hppLama = (float)$r['hpp_lama'];
            $hppBaru = (float)$r['hpp_baru'];
            $hppProg = (float)$r['hpp_prog'];
            $hppAktif = $hppProg > 0 ? $hppProg : ($hppBaru > 0 ? $hppBaru : $hppLama);

            $hargaPartai = (float)$r['harga_partai'];
            $hargaR1 = (float)$r['harga_r1'];
            $hargaR2 = (float)$r['harga_r2'];
            $baseSell = $hargaR1 > 0 ? $hargaR1 : ($hargaR2 > 0 ? $hargaR2 : $hargaPartai);

            $svPct = (float)$r['sales_value_pct'];
            $svRp = $svPct > 0 ? round($baseSell * ($svPct / 100), 2) : (float)$r['sales_value_rp'];
            $p1Pct = (float)$r['prog1_pct'];
            $p1Rp = $p1Pct > 0 ? round($baseSell * ($p1Pct / 100), 2) : (float)$r['prog1_rp'];
            $p2Rp = (float)$r['prog2_rp'];

            $netPrice = $baseSell > 0 ? max(0.0, round($baseSell - $svRp - $p1Rp - $p2Rp, 2)) : 0.0;
            $labaRugiRp = ($baseSell > 0 && $hppAktif > 0) ? round($netPrice - $hppAktif, 2) : 0.0;
            $labaRugiPct = ($hppAktif > 0 && $labaRugiRp > 0 && $netPrice > 0) ? round(($labaRugiRp / $netPrice) * 100, 2) : 0.0;

            if ($labaRugiPct >= 21) {
                $katMargin = 'A';
            } elseif ($labaRugiPct >= 16) {
                $katMargin = 'B';
            } elseif ($labaRugiPct >= 11) {
                $katMargin = 'C';
            } else {
                $katMargin = '0';
            }

            $flagPromo = ($svRp > 0 || $p1Rp > 0 || $p2Rp > 0) ? 'P' : '0';
            $bahanAktif = trim((string)$it['bhn_aktif']) !== '' ? $it['bhn_aktif'] : $r['raw_bahan_aktif'];
            $stId = $stagingIds[$kdBarang] ?? 'NULL';

            $sqlUpsert = "INSERT INTO tb_pricelist_barang (
                kd_barang, kd_suplier, nama_barang, bahan_aktif, satuan, volume_per_box, ukuran_kemasan,
                hpp_lama, hpp_baru, hpp_prog, hpp_avg_lpb, hpp_aktif, tgl_berlaku_text, keterangan,
                harga_partai, harga_r1, harga_r2, sales_value_pct, sales_value_rp,
                prog1_pct, prog1_rp, prog2_rp, net_price, laba_rugi_rp, laba_rugi_pct,
                kategori_margin, flag_promo, excel_sheet_source, excel_staging_id, status, updated_by, updated_at
            ) VALUES (
                " . $escape($kdBarang) . ",
                " . $escape($it['kd_suplier']) . ",
                " . $escape($it['nama_barang']) . ",
                " . $escape($bahanAktif) . ",
                " . $escape($it['satuan']) . ",
                " . (float)$r['volume_per_box'] . ",
                " . $escape($r['ukuran_kemasan']) . ",
                " . $hppLama . ",
                " . $hppBaru . ",
                " . $hppProg . ",
                0,
                " . $hppAktif . ",
                " . $escape($r['tgl_berlaku_text']) . ",
                " . $escape($r['keterangan']) . ",
                " . $hargaPartai . ",
                " . $hargaR1 . ",
                " . $hargaR2 . ",
                " . $svPct . ",
                " . $svRp . ",
                " . $p1Pct . ",
                " . $p1Rp . ",
                " . $p2Rp . ",
                " . $netPrice . ",
                " . $labaRugiRp . ",
                " . $labaRugiPct . ",
                " . $escape($katMargin) . ",
                " . $escape($flagPromo) . ",
                " . $escape($r['sheet_name']) . ",
                " . $stId . ",
                'ACTIVE',
                " . $escape($user) . ",
                NOW()
            ) ON DUPLICATE KEY UPDATE
                kd_suplier = VALUES(kd_suplier),
                nama_barang = VALUES(nama_barang),
                bahan_aktif = VALUES(bahan_aktif),
                volume_per_box = VALUES(volume_per_box),
                ukuran_kemasan = VALUES(ukuran_kemasan),
                hpp_lama = VALUES(hpp_lama),
                hpp_baru = VALUES(hpp_baru),
                hpp_prog = VALUES(hpp_prog),
                hpp_aktif = VALUES(hpp_aktif),
                tgl_berlaku_text = VALUES(tgl_berlaku_text),
                keterangan = VALUES(keterangan),
                harga_partai = VALUES(harga_partai),
                harga_r1 = VALUES(harga_r1),
                harga_r2 = VALUES(harga_r2),
                sales_value_pct = VALUES(sales_value_pct),
                sales_value_rp = VALUES(sales_value_rp),
                prog1_pct = VALUES(prog1_pct),
                prog1_rp = VALUES(prog1_rp),
                prog2_rp = VALUES(prog2_rp),
                net_price = VALUES(net_price),
                laba_rugi_rp = VALUES(laba_rugi_rp),
                laba_rugi_pct = VALUES(laba_rugi_pct),
                kategori_margin = VALUES(kategori_margin),
                flag_promo = VALUES(flag_promo),
                excel_sheet_source = VALUES(excel_sheet_source),
                excel_staging_id = VALUES(excel_staging_id),
                updated_by = VALUES(updated_by),
                updated_at = NOW()";

            $execSql($sqlUpsert);
            $appliedCount++;
        }

        return [
            'success' => true,
            'total_sheets' => count($parsed['sheets']),
            'total_rows' => count($parsed['rows']),
            'matched_rows' => $matchedCount,
            'suggested_rows' => $suggestedCount,
            'unmatched_rows' => $unmatchedCount,
            'applied_to_master' => $appliedCount,
        ];
    }
}

// Eksekusi langsung jika dipanggil dari CLI
if (php_sapi_name() === 'cli' && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    $excelFile = $argv[1] ?? dirname(__DIR__) . '/pricelistexcel.xls.xlsx';
    $mysqli = new mysqli('127.0.0.1', 'root', '', 'kiucoid_karismaerp_local');
    if ($mysqli->connect_error) {
        fwrite(STDERR, "Gagal koneksi database: " . $mysqli->connect_error . "\n");
        exit(1);
    }
    $mysqli->set_charset('utf8mb4');

    // Pastikan tabel sudah terbuat terlebih dahulu
    $schemaQueries = [
        "CREATE TABLE IF NOT EXISTS `tb_barang_hpp_average` (
            `id_hpp` INT(11) NOT NULL AUTO_INCREMENT,
            `kd_barang` VARCHAR(100) NOT NULL,
            `total_qty_lpb` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_nilai_lpb` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `hpp_avg_dpp` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `hpp_avg_inc_ppn` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `last_lpb_id` INT(11) DEFAULT NULL,
            `last_lpb_date` DATE DEFAULT NULL,
            `last_updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_hpp`),
            UNIQUE KEY `uk_kd_barang` (`kd_barang`),
            KEY `idx_last_updated` (`last_updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS `tb_pricelist_barang` (
            `id_pricelist` INT(11) NOT NULL AUTO_INCREMENT,
            `kd_barang` VARCHAR(50) NOT NULL,
            `kd_suplier` VARCHAR(50) DEFAULT NULL,
            `nama_barang` VARCHAR(255) NOT NULL,
            `bahan_aktif` VARCHAR(255) DEFAULT NULL,
            `satuan` VARCHAR(50) NOT NULL DEFAULT 'Pcs',
            `volume_per_box` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `ukuran_kemasan` VARCHAR(100) DEFAULT NULL,
            `hpp_lama` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_baru` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_prog` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_avg_lpb` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_aktif` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `tgl_berlaku_text` VARCHAR(100) DEFAULT NULL,
            `keterangan` TEXT DEFAULT NULL,
            `harga_partai` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r1` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r2` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `sales_value_pct` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
            `sales_value_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `prog1_pct` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
            `prog1_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `prog2_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `net_price` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `laba_rugi_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `laba_rugi_pct` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            `kategori_margin` VARCHAR(5) NOT NULL DEFAULT '0',
            `flag_promo` VARCHAR(10) NOT NULL DEFAULT '0',
            `excel_sheet_source` VARCHAR(100) DEFAULT NULL,
            `excel_staging_id` INT(11) DEFAULT NULL,
            `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
            `updated_by` VARCHAR(100) DEFAULT NULL,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_pricelist`),
            UNIQUE KEY `uk_kd_barang` (`kd_barang`),
            KEY `idx_kd_suplier` (`kd_suplier`),
            KEY `idx_kategori_margin` (`kategori_margin`),
            KEY `idx_flag_promo` (`flag_promo`),
            KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS `tb_pricelist_excel_staging` (
            `id_staging` INT(11) NOT NULL AUTO_INCREMENT,
            `sheet_name` VARCHAR(100) NOT NULL,
            `sheet_title` VARCHAR(255) DEFAULT NULL,
            `row_number` INT(11) NOT NULL,
            `raw_nama_barang` VARCHAR(255) NOT NULL,
            `raw_bahan_aktif` VARCHAR(255) DEFAULT NULL,
            `raw_packing_str` VARCHAR(100) DEFAULT NULL,
            `volume_per_box` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `kemasan_qty` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `kemasan_satuan` VARCHAR(50) DEFAULT NULL,
            `ukuran_kemasan` VARCHAR(100) DEFAULT NULL,
            `hpp_lama` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_baru` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_prog` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `tgl_berlaku_text` VARCHAR(100) DEFAULT NULL,
            `keterangan` TEXT DEFAULT NULL,
            `harga_partai` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r1` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r2` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `sales_value_pct` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
            `sales_value_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `prog1_pct` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
            `prog1_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `prog2_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `matched_kd_suplier` VARCHAR(50) DEFAULT NULL,
            `matched_kd_barang` VARCHAR(50) DEFAULT NULL,
            `match_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `match_status` ENUM('MATCHED', 'SUGGESTED', 'UNMATCHED') NOT NULL DEFAULT 'UNMATCHED',
            `is_applied` TINYINT(1) NOT NULL DEFAULT 0,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_staging`),
            KEY `idx_sheet_name` (`sheet_name`),
            KEY `idx_match_status` (`match_status`),
            KEY `idx_matched_kd_barang` (`matched_kd_barang`),
            KEY `idx_matched_kd_suplier` (`matched_kd_suplier`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    ];
    foreach ($schemaQueries as $sq) {
        $mysqli->query($sq);
    }

    $res = run_pricelist_excel_sync($mysqli, $excelFile, 'CLI_SEED', true);
    echo json_encode($res, JSON_PRETTY_PRINT) . "\n";
}
