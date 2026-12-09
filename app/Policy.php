<?php
/**
 * Aturan siapa boleh apa. Semua pengecekan dilakukan di server
 * (tombol yang disembunyikan di view bukan pengaman).
 *
 * Peran:
 *   admin : terikat satu departemen. Membuat/mengubah/menerbitkan/mengunggah
 *           bukti/menutup/membatalkan/revisi dokumen departemennya sendiri.
 *   dev   : memantau semua departemen, boleh membuka & mengunduh PDF,
 *           mengelola akun. TIDAK boleh membuat atau mengubah dokumen.
 */
class Policy
{
    private static function isRole($u, $r) { return isset($u['role']) && $u['role'] === $r; }

    /** Departemen dokumen sama dengan departemen user. */
    private static function sameDept($u, $d)
    {
        return $u['department_id'] !== null && (int) $u['department_id'] === (int) $d['department_id'];
    }

    /** Dokumen menyebut departemen user sebagai departemen terkait. */
    private static function relatedDept($u, $d)
    {
        return $u['department_id'] !== null && $d['related_department_id'] !== null
            && (int) $u['department_id'] === (int) $d['related_department_id'];
    }

    public static function isDev($u) { return self::isRole($u, 'dev'); }
    public static function isAdmin($u) { return self::isRole($u, 'admin'); }

    public static function view($u, $d)
    {
        return self::isDev($u) || self::sameDept($u, $d) || self::relatedDept($u, $d);
    }

    /** Hanya admin departemen yang boleh membuat dokumen. Dev tidak. */
    public static function create($u) { return self::isAdmin($u) && $u['department_id'] !== null; }

    /** Harga/nominal hanya untuk departemen pemilik dokumen (dev boleh). */
    public static function seePrices($u, $d) { return self::isDev($u) || self::sameDept($u, $d); }

    public static function update($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && in_array($d['status'], Document::EDITABLE, true);
    }

    /** Terbitkan nomor. */
    public static function terbitkan($u, $d) { return self::update($u, $d); }

    /** Hapus: hanya draft tanpa nomor. */
    public static function delete($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && $d['status'] === 'draft' && $d['number'] === null;
    }

    /** Batalkan: hanya dokumen bernomor (draft hasil revisi atau terbit). */
    public static function batalkan($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d)
            && $d['number'] !== null && in_array($d['status'], ['draft', 'terbit'], true);
    }

    /** Tutup: hanya status terbit (dan minimal satu bukti, dicek di Workflow). */
    public static function tutup($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && $d['status'] === 'terbit';
    }

    public static function revisi($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && in_array($d['status'], Document::REVISABLE, true);
    }

    public static function bukaKembali($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && in_array($d['status'], Document::REOPENABLE, true);
    }

    /** Unggah bukti tanda tangan. */
    public static function uploadBukti($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && in_array($d['status'], Document::ATTACHABLE, true);
    }

    /** Hapus bukti. Dokumen closed hanya boleh kalau masih menyisakan satu bukti. */
    public static function hapusBukti($u, $d)
    {
        return self::uploadBukti($u, $d);
    }

    /** Unggah lampiran pendukung (mis. Excel ATK). Boleh sejak draft. */
    public static function uploadLampiran($u, $d)
    {
        return self::isAdmin($u) && self::sameDept($u, $d) && in_array($d['status'], Document::LAMPIRAN_ATTACHABLE, true);
    }

    /** Hapus lampiran pendukung. */
    public static function hapusLampiran($u, $d)
    {
        return self::uploadLampiran($u, $d);
    }

    /** PDF boleh diunduh saat terbit atau closed. Tidak untuk draft/batal. */
    public static function download($u, $d)
    {
        return self::view($u, $d) && self::seePrices($u, $d)
            && in_array($d['status'], Document::DOWNLOADABLE, true);
    }

    /** Berkas lampiran/bukti berisi dokumen lengkap; hanya pemilik departemen atau dev. */
    public static function downloadBukti($u, $d)
    {
        return self::view($u, $d) && self::seePrices($u, $d);
    }

    public static function kelolaUser($u) { return self::isDev($u); }

    public static function lihatAktivitas($u) { return self::isDev($u); }
}

