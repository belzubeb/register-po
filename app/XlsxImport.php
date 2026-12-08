<?php
/**
 * Parser .xlsx sederhana (ZipArchive + SimpleXML), tanpa library eksternal.
 * Untuk impor daftar barang ke editor proposal. Mengembalikan baris barang saja.
 */
class XlsxImport
{
    const MAX_ROWS = 500;

    public static function maxBytes() { return 5 * 1024 * 1024; }

    /**
     * Parse file xlsx dan kembalikan [rows, errors, meta].
     * rows: array of ['name','spec','brand','qty','unit','price','remark','_excel_row','_has_error']
     */
    public static function parseItems($filePath)
    {
        if (!class_exists('ZipArchive')) {
            return [[], ['Ekstensi PHP ZipArchive tidak aktif di server.'], ['fatal' => true]];
        }
        if (!is_file($filePath)) {
            return [[], ['File tidak ditemukan.'], ['fatal' => true]];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [[], ['File .xlsx tidak bisa dibuka (bukan xlsx valid atau rusak).'], ['fatal' => true]];
        }

        $shared = self::readSharedStrings($zip);
        $sheetPath = self::firstSheetPath($zip);
        if ($sheetPath === null) {
            $zip->close();
            return [[], ['Sheet tidak ditemukan di file xlsx.'], ['fatal' => true]];
        }
        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();
        if ($sheetXml === false || trim($sheetXml) === '') {
            return [[], ['Sheet kosong / tidak terbaca.'], ['fatal' => true]];
        }

        $rows = self::readSheetRows($sheetXml, $shared);
        if (!$rows) {
            return [[], ['Sheet kosong.'], ['fatal' => true]];
        }

        // Cari baris header (cek beberapa baris awal yang tidak kosong)
        $headerIdx = -1;
        $map = null;
        $checked = 0;
        foreach ($rows as $i => $r) {
            $nonEmpty = array_filter($r, function ($v, $k) {
                return $k !== '__rowNum' && trim((string) $v) !== '';
            }, ARRAY_FILTER_USE_BOTH);
            if (!$nonEmpty) { continue; }
            $checked++;
            $detected = self::detectColumns($r);
            if ($detected !== null) {
                $headerIdx = $i;
                $map = $detected;
                break;
            }
            if ($checked >= 5) { break; }
        }

        if ($map === null) {
            // Tanpa header: gunakan urutan kolom template-barang.xlsx
            $map = ['name' => 0, 'spec' => 1, 'brand' => 2, 'qty' => 3, 'unit' => 4, 'price' => 5, 'remark' => 6];
            $startRow = 0;
        } else {
            $startRow = $headerIdx + 1;
        }

        $out = [];
        $errors = [];
        $skipped = 0;
        $truncated = false;

        for ($i = $startRow; $i < count($rows); $i++) {
            $r = $rows[$i];
            $excelRow = isset($r['__rowNum']) ? (int) $r['__rowNum'] : ($i + 1);

            $get = function ($key) use ($r, $map) {
                if (!isset($map[$key])) { return ''; }
                $idx = $map[$key];
                return isset($r[$idx]) ? trim((string) $r[$idx]) : '';
            };

            $name   = $get('name');
            $spec   = $get('spec');
            $brand  = $get('brand');
            $qty    = $get('qty');
            $unit   = $get('unit');
            $price  = $get('price');
            $remark = $get('remark');

            // Abaikan baris kosong (termasuk baris yang hanya mengisi kolom non-item seperti Kelompok)
            if ($name === '' && $spec === '' && $brand === '' && $qty === '' && $unit === '' && $price === '' && $remark === '') {
                $skipped++;
                continue;
            }

            $nameLower = strtolower($name);
            // Abaikan baris contoh dari template
            if (strpos($nameLower, 'contoh') === 0) {
                $skipped++;
                continue;
            }
            // Abaikan baris total/subtotal bawaan sheet jika bukan baris item
            if (preg_match('/^(total|subtotal|sub total|grand total)$/i', $name) && $qty === '' && $unit === '') {
                $skipped++;
                continue;
            }

            $rowErrors = [];
            $qtyNorm = self::normalizeNumber($qty);
            $priceNorm = self::normalizeNumber($price);

            if ($name === '') {
                $rowErrors[] = "Baris Excel $excelRow: nama barang kosong (kolom Nama).";
            }
            if ($qty !== '' && $qtyNorm === null) {
                $rowErrors[] = "Baris Excel $excelRow: qty '$qty' bukan angka valid.";
            } elseif ($qtyNorm !== null && $qtyNorm < 0) {
                $rowErrors[] = "Baris Excel $excelRow: qty tidak boleh negatif.";
            }
            if ($price !== '' && $priceNorm === null) {
                $rowErrors[] = "Baris Excel $excelRow: harga '$price' bukan angka valid.";
            } elseif ($priceNorm !== null && $priceNorm < 0) {
                $rowErrors[] = "Baris Excel $excelRow: harga tidak boleh negatif.";
            }

            foreach ($rowErrors as $re) { $errors[] = $re; }

            if (count($out) >= self::MAX_ROWS) {
                $truncated = true;
                break;
            }

            $out[] = [
                'name'       => $name,
                'spec'       => $spec,
                'brand'      => $brand,
                'qty'        => $qtyNorm !== null ? $qtyNorm : ($qty === '' ? 0 : $qty),
                'unit'       => $unit,
                'price'      => $priceNorm !== null ? $priceNorm : ($price === '' ? '' : $price),
                'remark'     => $remark,
                '_excel_row' => $excelRow,
                '_has_error' => count($rowErrors) > 0,
            ];
        }

        if ($truncated) {
            $errors[] = 'Jumlah baris melebihi batas maksimal ' . self::MAX_ROWS . ' baris. Baris selebihnya diabaikan.';
        }

        $errors = array_values(array_unique($errors));
        return [$out, $errors, ['skipped' => $skipped, 'total' => count($out), 'truncated' => $truncated, 'fatal' => false]];
    }

    private static function normalizeNumber($v)
    {
        $v = trim((string) $v);
        if ($v === '') { return null; }
        $s = str_ireplace(["\xc2\xa0", ' ', 'rp', 'idr'], '', $v);
        if (strpos($s, ',') !== false && strpos($s, '.') !== false) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif (strpos($s, ',') !== false) {
            if (preg_match('/^-?\d{1,3}(,\d{3})+$/', $s)) { $s = str_replace(',', '', $s); }
            else { $s = str_replace(',', '.', $s); }
        } elseif (strpos($s, '.') !== false) {
            if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) { $s = str_replace('.', '', $s); }
        }
        if (!is_numeric($s)) { return null; }
        return (float) $s;
    }

    private static function detectColumns($hdr)
    {
        $map = [];
        $jumlahIdx = null;
        foreach ($hdr as $i => $v) {
            if ($i === '__rowNum') { continue; }
            $h = strtolower(trim((string) $v));
            $h = str_replace('.', '', $h);
            $h = preg_replace('/\s+/', ' ', $h);
            if ($h === '') { continue; }

            // Kolom kelompok / no / total harga diabaikan
            if (preg_match('/^(no|nomor|#|kelompok|group|kategori|total|subtotal|sub total|grand total|amount|jumlah harga|total harga)$/', $h)) {
                continue;
            }
            if (preg_match('/^(nama|nama barang|item|deskripsi|description|barang|uraian|nama part)$/', $h) || (strpos($h, 'nama') !== false && !isset($map['name']))) {
                if (!isset($map['name'])) { $map['name'] = $i; }
            } elseif (preg_match('/^(spec|spesifikasi|ukuran)$/', $h) || strpos($h, 'spesifikasi') !== false || strpos($h, 'spec') !== false) {
                if (!isset($map['spec'])) { $map['spec'] = $i; }
            } elseif (preg_match('/^(merk|brand|merek)$/', $h)) {
                if (!isset($map['brand'])) { $map['brand'] = $i; }
            } elseif (preg_match('/^(qty|kuantitas|quantity|volume|vol)$/', $h)) {
                if (!isset($map['qty'])) { $map['qty'] = $i; }
            } elseif ($h === 'jumlah') {
                $jumlahIdx = $i;
            } elseif (preg_match('/^(satuan|sat|unit|uom|stn)$/', $h)) {
                if (!isset($map['unit'])) { $map['unit'] = $i; }
            } elseif (preg_match('/^(harga|harga satuan|unit price|price|hrg)$/', $h) || (strpos($h, 'harga') !== false && strpos($h, 'jumlah') === false && strpos($h, 'total') === false)) {
                if (!isset($map['price'])) { $map['price'] = $i; }
            } elseif (preg_match('/^(ket|keterangan|remark|catatan|note)$/', $h)) {
                if (!isset($map['remark'])) { $map['remark'] = $i; }
            }
        }
        // Jika tidak ada kolom Qty khusus namun ada kolom "Jumlah" dan tidak ada kolom Harga, anggap Jumlah sebagai Qty
        if (!isset($map['qty']) && $jumlahIdx !== null && !isset($map['price'])) {
            $map['qty'] = $jumlahIdx;
        }
        if (!isset($map['name'])) { return null; }
        return $map;
    }

    private static function readSharedStrings($zip)
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) { return []; }
        $sx = @simplexml_load_string($xml);
        if (!$sx) { return []; }
        $out = [];
        foreach ($sx->si as $si) {
            $text = '';
            if (isset($si->t)) {
                $text = (string) $si->t;
            } else {
                foreach ($si->r as $run) { $text .= (string) $run->t; }
            }
            $out[] = $text;
        }
        return $out;
    }

    private static function firstSheetPath($zip)
    {
        $wb = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $targetById = [];
        if ($relsXml !== false) {
            $rels = @simplexml_load_string($relsXml);
            if ($rels) {
                foreach ($rels->Relationship as $rel) {
                    $targetById[(string) $rel['Id']] = (string) $rel['Target'];
                }
            }
        }
        if ($wb !== false) {
            $wbx = @simplexml_load_string($wb);
            if ($wbx && isset($wbx->sheets->sheet) && count($wbx->sheets->sheet) > 0) {
                $first = $wbx->sheets->sheet[0];
                $attrs = $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = isset($attrs['id']) ? (string) $attrs['id'] : '';
                if ($rid && isset($targetById[$rid])) {
                    $t = str_replace('\\', '/', $targetById[$rid]);
                    $t = ltrim($t, '/');
                    while (strpos($t, '../') === 0) { $t = substr($t, 3); }
                    if (strpos($t, 'xl/') === 0) { return $t; }
                    return 'xl/' . $t;
                }
            }
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#xl/worksheets/sheet1\.xml$#', $name)) { return $name; }
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#xl/worksheets/sheet\d+\.xml$#', $name)) { return $name; }
        }
        return null;
    }

    private static function readSheetRows($sheetXml, $shared)
    {
        $sx = @simplexml_load_string($sheetXml);
        if (!$sx || !isset($sx->sheetData)) { return []; }
        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $rowNum = (int) $row['r'];
            $cells = [];
            $maxCol = -1;
            $fallbackCol = 0;
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colIdx = $ref !== '' ? self::colIndex($ref) : $fallbackCol;
                $fallbackCol = $colIdx + 1;
                if ($colIdx < 0) { continue; }
                $type = (string) $c['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int) ((string) $c->v);
                    $val = isset($shared[$idx]) ? $shared[$idx] : '';
                } elseif ($type === 'inlineStr') {
                    if (isset($c->is->t)) {
                        $val = (string) $c->is->t;
                    } elseif (isset($c->is->r)) {
                        foreach ($c->is->r as $run) { $val .= (string) $run->t; }
                    }
                } elseif ($type === 'b') {
                    $val = ((string) $c->v) === '1' ? '1' : '0';
                } else {
                    $val = (string) $c->v;
                }
                $cells[$colIdx] = $val;
                if ($colIdx > $maxCol) { $maxCol = $colIdx; }
            }
            if ($maxCol < 0) { continue; }
            $arr = [];
            for ($k = 0; $k <= $maxCol; $k++) { $arr[$k] = isset($cells[$k]) ? $cells[$k] : ''; }
            $arr['__rowNum'] = $rowNum > 0 ? $rowNum : (count($rows) + 1);
            $rows[] = $arr;
        }
        return $rows;
    }

    private static function colIndex($cellRef)
    {
        if (!preg_match('/([A-Z]+)/i', $cellRef, $m)) { return -1; }
        $letters = strtoupper($m[1]);
        $n = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }
        return $n - 1;
    }
}
