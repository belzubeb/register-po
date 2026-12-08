<?php
class Document
{
    /**
     * Status alur "Pengajuan dan Arsip".
     *
     * draft  : sedang disusun atau sedang direvisi. Belum bernomor (kecuali
     *          dokumen yang dibuka kembali lewat revisi: nomor lama dipertahankan).
     * terbit : nomor sudah terbit, siap dicetak, menunggu bukti tanda tangan.
     * closed : bukti tanda tangan sudah diunggah, dokumen selesai.
     * batal  : dibatalkan. Nomor tetap tercatat, tidak dipakai lagi.
     */
    const STATUSES = [
        'draft'  => 'Draft',
        'terbit' => 'Terbit (menunggu bukti)',
        'closed' => 'Selesai',
        'batal'  => 'Batal',
    ];

    /** Boleh diunduh/dicetak. Batal tidak boleh. */
    const DOWNLOADABLE = ['terbit', 'closed'];

    /** Boleh diedit langsung lewat form. */
    const EDITABLE = ['draft'];

    /** Boleh dimulai revisi (nomor tetap, revisi naik). */
    const REVISABLE = ['terbit'];

    /** Boleh dibuka kembali dari status closed. */
    const REOPENABLE = ['closed'];

    /** Boleh diunggah bukti tanda tangannya. */
    const ATTACHABLE = ['terbit', 'closed'];

    /** Boleh diunggah lampiran pendukung (mis. Excel ATK). */
    const LAMPIRAN_ATTACHABLE = ['draft', 'terbit', 'closed'];

    public static function statusLabel($s) { return isset(self::STATUSES[$s]) ? self::STATUSES[$s] : $s; }
    public static function typeLabel($d) { return $d['type'] === 'PO' ? 'PO' : 'Proposal'; }

    public static function displayNumber($d)
    {
        return $d['number'] ? $d['number'] . ' (Rev. ' . $d['revision'] . ')' : 'Belum bernomor';
    }

    public static function find($id)
    {
        return DB::one(
            "SELECT d.*, dp.code AS dept_code, dp.name AS dept_name, rp.code AS rel_code, rp.name AS rel_name,
                    cu.name AS creator_name, rd.number AS ref_number,
                    (SELECT COUNT(*) FROM document_attachments a WHERE a.document_id = d.id AND a.kind = 'bukti') AS attach_count
             FROM documents d
             JOIN departments dp ON dp.id = d.department_id
             LEFT JOIN departments rp ON rp.id = d.related_department_id
             LEFT JOIN users cu ON cu.id = d.created_by
             LEFT JOIN documents rd ON rd.id = d.ref_document_id
             WHERE d.id = ?",
            [$id]
        );
    }

    public static function items($id)
    {
        return DB::all('SELECT * FROM document_items WHERE document_id = ? ORDER BY id', [$id]);
    }

    /**
     * Kosongkan kolom harga/nominal pada HTML body proposal bila pengguna
     * tidak berhak melihat harga (Policy::seePrices = false).
     */
    public static function stripPricesFromHtml($html)
    {
        $html = (string) $html;
        if (trim($html) === '' || stripos($html, '<table') === false) {
            return $html;
        }
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__r');
        if (!$root) { return $html; }

        $normHdr = function ($s) {
            $s = strtolower(trim((string) $s));
            $s = str_replace('.', '', $s);
            return preg_replace('/\s+/', ' ', $s);
        };

        foreach ($root->getElementsByTagName('table') as $tbl) {
            $rows = [];
            foreach ($tbl->getElementsByTagName('tr') as $tr) {
                // Pastikan milik tabel ini (bukan nested table)
                $p = $tr->parentNode;
                while ($p && strtolower($p->nodeName) !== 'table') { $p = $p->parentNode; }
                if ($p === $tbl) { $rows[] = $tr; }
            }
            if (!$rows) { continue; }

            $headerRow = $rows[0];
            foreach ($rows as $r) {
                if ($r->parentNode && strtolower($r->parentNode->nodeName) === 'thead') {
                    $headerRow = $r;
                    break;
                }
            }

            $colLabels = [];
            $colIdx = 0;
            foreach ($headerRow->childNodes as $cell) {
                if ($cell->nodeType !== XML_ELEMENT_NODE) { continue; }
                $tag = strtolower($cell->nodeName);
                if ($tag !== 'th' && $tag !== 'td') { continue; }
                $span = max(1, (int) $cell->getAttribute('colspan'));
                $lbl = $normHdr($cell->textContent);
                for ($s = 0; $s < $span; $s++) {
                    $colLabels[$colIdx++] = $lbl;
                }
            }

            $hasQtyCol = false;
            $hasPriceCol = false;
            foreach ($colLabels as $lbl) {
                if (in_array($lbl, ['qty', 'kuantitas', 'quantity', 'volume', 'vol'], true)) { $hasQtyCol = true; }
                if (preg_match('/^(harga|harga satuan|unit price|price|hrg)$/', $lbl)) { $hasPriceCol = true; }
            }

            $priceCols = [];
            foreach ($colLabels as $idx => $lbl) {
                if (preg_match('/^(harga|harga satuan|unit price|price|hrg|total|subtotal|sub total|grand total|amount|jumlah harga|total harga|nominal)$/', $lbl)) {
                    $priceCols[$idx] = true;
                } elseif ($lbl === 'jumlah' && ($hasQtyCol || $hasPriceCol)) {
                    $priceCols[$idx] = true;
                }
            }

            foreach ($rows as $r) {
                if ($r === $headerRow) { continue; }
                $cells = [];
                foreach ($r->childNodes as $cell) {
                    if ($cell->nodeType === XML_ELEMENT_NODE) {
                        $tag = strtolower($cell->nodeName);
                        if ($tag === 'th' || $tag === 'td') { $cells[] = $cell; }
                    }
                }
                if (!$cells) { continue; }

                $rowText = $normHdr($r->textContent);
                $firstText = $normHdr($cells[0]->textContent);
                $isSummaryRow = (bool) preg_match('/^(total|subtotal|sub total|grand total|ppn|diskon|discount|total biaya)/', $firstText);

                $cIdx = 0;
                foreach ($cells as $ci => $cell) {
                    $span = max(1, (int) $cell->getAttribute('colspan'));
                    $hit = false;
                    for ($s = 0; $s < $span; $s++) {
                        if (isset($priceCols[$cIdx + $s])) { $hit = true; break; }
                    }
                    if ($hit || ($isSummaryRow && $ci > 0) || (!$priceCols && $span > 1 && $ci === count($cells) - 1 && preg_match('/\d/', $cell->textContent))) {
                        $cell->textContent = '';
                    }
                    $cIdx += $span;
                }
                if ($isSummaryRow && count($cells) === 1 && strpos($rowText, 'rp') !== false) {
                    $cells[0]->textContent = '';
                }
            }
        }

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $c) { $out .= $doc->saveHTML($c); }
        return $out;
    }

    public static function attachments($id, $kind = null)
    {
        $sql = 'SELECT a.*, u.name AS user_name FROM document_attachments a
             LEFT JOIN users u ON u.id = a.uploaded_by
             WHERE a.document_id = ?';
        $params = [$id];
        if ($kind !== null) {
            $sql .= ' AND a.kind = ?';
            $params[] = $kind;
        }
        $sql .= ' ORDER BY a.id';
        return DB::all($sql, $params);
    }

    public static function attachmentCount($id, $kind = null)
    {
        $sql = 'SELECT COUNT(*) AS c FROM document_attachments WHERE document_id = ?';
        $params = [$id];
        if ($kind !== null) {
            $sql .= ' AND kind = ?';
            $params[] = $kind;
        }
        $r = DB::one($sql, $params);
        return (int) $r['c'];
    }

    public static function total($items)
    {
        $t = 0.0;
        foreach ($items as $i) { $t += (float) $i['qty'] * (float) $i['price']; }
        return $t;
    }

    public static function discountType($d) { return isset($d['discount_type']) && $d['discount_type'] === 'percent' ? 'percent' : 'amount'; }
    public static function discountValue($d) { return isset($d['discount']) ? (float) $d['discount'] : 0.0; }
    public static function ppnPercent($d) { return isset($d['ppn_percent']) ? (float) $d['ppn_percent'] : 0.0; }
    public static function taxInvoiceNo($d) { return isset($d['tax_invoice_no']) ? (string) $d['tax_invoice_no'] : ''; }

    /** Nominal diskon dalam Rupiah, dihitung dari tipe (amount/percent). */
    public static function discountAmount($d, $subtotal = null)
    {
        $sub = $subtotal !== null ? (float) $subtotal : self::total($d['items'] ?? []);
        $val = self::discountValue($d);
        if (self::discountType($d) === 'percent') {
            $val = $sub * ($val / 100);
        }
        return max(0.0, min($sub, round($val, 2)));
    }

    /** Kompatibilitas lama: nominal diskon rupiah. */
    public static function discountOf($d, $subtotal = null) { return self::discountAmount($d, $subtotal); }

    /** Total setelah diskon, sebelum PPN. */
    public static function afterDiscount($d, $items)
    {
        $sub = self::total($items);
        return max(0.0, $sub - self::discountAmount($d, $sub));
    }

    /** Nominal PPN. */
    public static function ppnAmount($d, $items)
    {
        $ppn = self::ppnPercent($d);
        if ($ppn <= 0) { return 0.0; }
        return round(self::afterDiscount($d, $items) * ($ppn / 100), 2);
    }

    /** Total akhir = subtotal - diskon + PPN. */
    public static function grandTotal($d, $items)
    {
        return max(0.0, self::afterDiscount($d, $items) + self::ppnAmount($d, $items));
    }

    /** Tabel HTML dari barang lama (proposal yang dibuat sebelum ada WYSIWYG). */
    public static function legacyItemsHtml($items)
    {
        if (!$items) { return ''; }
        $h = '<table border="1" style="border-collapse: collapse; width: 100%;"><thead><tr>'
           . '<th>No.</th><th>Nama Part</th><th>Qty</th><th>Stn</th><th>Harga</th><th>Total</th></tr></thead><tbody>';
        foreach ($items as $k => $i) {
            $h .= '<tr><td style="text-align: center;">' . ($k + 1) . '</td><td>' . e($i['name']) . '</td>'
                . '<td style="text-align: center;">' . e(num($i['qty'])) . '</td><td style="text-align: center;">' . e($i['unit']) . '</td>'
                . '<td style="text-align: right;">' . e(rp($i['price'])) . '</td><td style="text-align: right;">' . e(rp($i['qty'] * $i['price'])) . '</td></tr>';
        }
        return $h . '<tr><th colspan="5" style="text-align: right;">Total Biaya</th><th style="text-align: right;">' . e(rp(self::total($items))) . '</th></tr></tbody></table>';
    }

    /** HTML isi proposal yang aman ditampilkan. Kalau belum ada isi WYSIWYG, pakai barang lama. */
    public static function bodyHtml($d, $items)
    {
        $b = isset($d['body']) ? (string) $d['body'] : '';
        if (Sanitizer::hasContent($b)) { return Sanitizer::clean($b); }
        return self::legacyItemsHtml($items);
    }

    public static function w5($d) { return $d['w5'] ? (json_decode($d['w5'], true) ?: []) : []; }

    /**
     * Batas data yang boleh dilihat user.
     * Dev melihat semua. Admin hanya departemennya sendiri atau departemen terkait.
     */
    public static function visibleSql($u, $alias = 'd')
    {
        if ($u['role'] === 'dev') { return ['1=1', []]; }
        return ["($alias.department_id = ? OR $alias.related_department_id = ?)", [$u['department_id'], $u['department_id']]];
    }

    public static function log($docId, $userId, $action, $note = null)
    {
        DB::run('INSERT INTO activity_logs (document_id, user_id, action, note, created_at) VALUES (?,?,?,?,?)',
            [$docId, $userId, $action, $note, now_sql()]);
    }

    public static function listRows($where, $params, $limit = 50, $offset = 0)
    {
        return DB::all(
            "SELECT d.*, dp.code AS dept_code, rp.code AS rel_code,
                    (SELECT COUNT(*) FROM document_attachments a WHERE a.document_id = d.id AND a.kind = 'bukti') AS attach_count
             FROM documents d
             JOIN departments dp ON dp.id = d.department_id
             LEFT JOIN departments rp ON rp.id = d.related_department_id
             WHERE " . $where . " ORDER BY d.id DESC LIMIT " . (int) $limit . " OFFSET " . (int) $offset,
            $params
        );
    }

    public static function countsByStatus($where, $params)
    {
        $out = [];
        foreach (DB::all('SELECT status, COUNT(*) AS c FROM documents d WHERE ' . $where . ' GROUP BY status', $params) as $r) {
            $out[$r['status']] = (int) $r['c'];
        }
        return $out;
    }

    /** Jumlah dokumen terbit yang belum ada bukti tanda tangannya. */
    public static function terbitTanpaBukti($where, $params)
    {
        $r = DB::one(
            'SELECT COUNT(*) AS c FROM documents d WHERE ' . $where . " AND d.status = 'terbit'
             AND NOT EXISTS (SELECT 1 FROM document_attachments a WHERE a.document_id = d.id AND a.kind = 'bukti')",
            $params
        );
        return (int) $r['c'];
    }
}