<?php
/**
 * Alur dokumen "Pengajuan dan Arsip" (tanpa approval di dalam sistem).
 *
 *   draft --[Terbitkan]--> terbit --[Unggah bukti + Tutup]--> closed
 *                             |
 *                             +--[Batalkan + alasan]--> batal
 *
 * Revisi (dari terbit) dan Buka kembali (dari closed) mengembalikan dokumen
 * ke draft dengan nomor lama, revisi naik satu, dan isi sebelumnya disimpan
 * di document_revisions.
 */
class Workflow
{
    private static function need($d, $allowed)
    {
        if (!in_array($d['status'], $allowed, true)) {
            abort(422, 'Status dokumen tidak mengizinkan tindakan ini.');
        }
    }

    /** Pastikan isi dokumen cukup sebelum nomor diterbitkan. */
    private static function ensureContent($d)
    {
        $c = DB::one('SELECT COUNT(*) AS c FROM document_items WHERE document_id = ?', [$d['id']]);
        if ($d['type'] === 'PO') {
            if ((int) $c['c'] === 0) { abort(422, 'Isi minimal satu barang.'); }
            return;
        }
        if ((int) $c['c'] === 0 && !Sanitizer::hasContent(isset($d['body']) ? $d['body'] : '')) {
            abort(422, 'Isi proposal belum diisi.');
        }
    }

    /**
     * Draft -> Terbit. Nomor memakai NumberGenerator saat pertama kali, di dalam
     * transaksi + FOR UPDATE supaya tidak ada nomor kembar. Setelah ini dokumen
     * langsung boleh diunduh/dicetak.
     *
     * @return string nomor dokumen
     */
    public static function terbitkan($d, $u)
    {
        self::need($d, ['draft']);
        self::ensureContent($d);

        DB::tx(function () use ($d, $u) {
            $no = $d['number'];
            $seq = $d['seq'];
            $year = $d['year'];
            if (!$no) { list($seq, $year, $no) = NumberGenerator::next($d); }
            DB::run('UPDATE documents SET status = ?, number = ?, seq = ?, year = ?, updated_at = ? WHERE id = ?',
                ['terbit', $no, $seq, $year, now_sql(), $d['id']]);
            Document::log($d['id'], $u['id'], 'Diterbitkan', 'Nomor ' . $no . ' (Rev. ' . $d['revision'] . ')');
        });

        $r = DB::one('SELECT number FROM documents WHERE id = ?', [$d['id']]);
        return $r['number'];
    }

    /**
     * Terbit / draft bernomor -> Batal. Nomor tetap tercatat, alasan wajib.
     */
    public static function batalkan($d, $u, $reason)
    {
        self::need($d, ['draft', 'terbit']);
        if (empty($d['number'])) {
            abort(422, 'Draft yang belum bernomor sebaiknya dihapus, bukan dibatalkan.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') { abort(422, 'Alasan pembatalan wajib diisi.'); }

        DB::run('UPDATE documents SET status = ?, cancel_reason = ?, updated_at = ? WHERE id = ?',
            ['batal', $reason, now_sql(), $d['id']]);
        Document::log($d['id'], $u['id'], 'Dibatalkan', $reason);
    }

    /**
     * Terbit -> Selesai (closed). Wajib sudah ada minimal satu bukti tanda tangan.
     */
    public static function tutup($d, $u)
    {
        self::need($d, ['terbit']);
        $jumlah = Document::attachmentCount($d['id'], 'bukti');
        if ($jumlah === 0) {
            abort(422, 'Unggah minimal satu bukti tanda tangan sebelum menutup dokumen.');
        }

        DB::run('UPDATE documents SET status = ?, updated_at = ? WHERE id = ?',
            ['closed', now_sql(), $d['id']]);
        Document::log($d['id'], $u['id'], 'Ditutup', 'Bukti tanda tangan: ' . $jumlah . ' berkas (Rev. ' . $d['revision'] . ')');
    }

    /** Terbit -> Draft (revisi). Nomor tetap, revisi naik, isi lama disimpan. */
    public static function revisi($d, $u, $reason)
    {
        self::need($d, Document::REVISABLE);
        self::reopen($d, $u, $reason, 'Revisi dimulai');
    }

    /** Closed -> Draft (buka kembali). Bukti lama tetap tersimpan. */
    public static function bukaKembali($d, $u, $reason)
    {
        self::need($d, Document::REOPENABLE);
        self::reopen($d, $u, $reason, 'Dibuka kembali');
    }

    private static function reopen($d, $u, $reason, $label)
    {
        $reason = trim((string) $reason);
        if ($reason === '') { abort(422, 'Alasan wajib diisi.'); }

        DB::tx(function () use ($d, $u, $reason, $label) {
            $snapshot = [
                'status'         => $d['status'],
                'subject'        => $d['subject'],
                'vendor'         => $d['vendor'],
                'vendor_address' => isset($d['vendor_address']) ? $d['vendor_address'] : null,
                'body'           => isset($d['body']) ? $d['body'] : null,
                'pay_type'       => $d['pay_type'],
                'discount'       => isset($d['discount']) ? $d['discount'] : 0,
                'discount_type'  => isset($d['discount_type']) ? $d['discount_type'] : 'amount',
                'ppn_percent'    => isset($d['ppn_percent']) ? $d['ppn_percent'] : 0,
                'tax_invoice_no' => isset($d['tax_invoice_no']) ? $d['tax_invoice_no'] : null,
                'w5'             => Document::w5($d),
                'items'          => Document::items($d['id']),
                'attachments'    => array_map(function ($a) { return $a['stored_name']; }, Document::attachments($d['id'])),
            ];
            DB::run('INSERT INTO document_revisions (document_id, revision, snapshot, reason, created_by, created_at) VALUES (?,?,?,?,?,?)',
                [$d['id'], $d['revision'], json_encode($snapshot, JSON_UNESCAPED_UNICODE), $reason, $u['id'], now_sql()]);
            DB::run('UPDATE documents SET revision = revision + 1, status = ?, updated_at = ? WHERE id = ?',
                ['draft', now_sql(), $d['id']]);
            Document::log($d['id'], $u['id'], $label . ' (Rev. ' . ($d['revision'] + 1) . ')', $reason);
        });
    }
}