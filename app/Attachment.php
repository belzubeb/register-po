<?php
/**
 * Bukti tanda tangan / lampiran dokumen.
 *
 * Berkas fisik disimpan di luar folder public (default storage/attachments)
 * dengan nama acak, jadi tidak bisa diakses langsung lewat URL maupun dieksekusi.
 * Akses hanya lewat controller yang mengecek login dan hak lihat dokumen.
 */
class Attachment
{
    const KIND_BUKTI = 'bukti';
    const KIND_LAMPIRAN = 'lampiran';

    /** Ekstensi berbahaya: ditolak walau hanya muncul di tengah nama (mis. evil.php.pdf). */
    const DANGEROUS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'phps', 'pht', 'inc',
        'html', 'htm', 'xhtml', 'js', 'mjs', 'exe', 'sh', 'bat', 'cmd', 'com', 'scr',
        'vbs', 'ps1', 'jar', 'war', 'asp', 'aspx', 'jsp', 'cgi', 'pl', 'py', 'rb', 'svg',
    ];

    public static function normalizeKind($kind)
    {
        return $kind === self::KIND_LAMPIRAN ? self::KIND_LAMPIRAN : self::KIND_BUKTI;
    }

    public static function labelKind($kind)
    {
        return self::normalizeKind($kind) === self::KIND_LAMPIRAN ? 'Lampiran' : 'Bukti tanda tangan';
    }

    private static function cfg($key, $default)
    {
        $c = isset($GLOBALS['config']) ? $GLOBALS['config'] : [];
        return isset($c[$key]) ? $c[$key] : $default;
    }

    public static function dir()
    {
        return rtrim((string) self::cfg('attachment_dir', ROOT . '/storage/attachments'), '/\\');
    }

    public static function maxBytes() { return (int) self::cfg('max_upload_bytes', 10 * 1024 * 1024); }
    public static function maxCount() { return (int) self::cfg('max_attachments', 10); }

    /**
     * Ambil daftar berkas dari $_FILES, baik input tunggal maupun `name="bukti[]"`.
     * Berkas kosong (UPLOAD_ERR_NO_FILE) dilewati.
     *
     * @return array daftar berkas dengan struktur name/type/tmp_name/error/size
     */
    public static function incoming($field)
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field]) || !isset($_FILES[$field]['name'])) {
            return [];
        }
        $f = $_FILES[$field];
        if (!is_array($f['name'])) {
            return ((int) $f['error'] === UPLOAD_ERR_NO_FILE) ? [] : [$f];
        }

        $out = [];
        foreach ($f['name'] as $i => $name) {
            $err = isset($f['error'][$i]) ? (int) $f['error'][$i] : UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_NO_FILE) { continue; }
            $out[] = [
                'name' => $name,
                'type' => isset($f['type'][$i]) ? $f['type'][$i] : '',
                'tmp_name' => isset($f['tmp_name'][$i]) ? $f['tmp_name'][$i] : '',
                'error' => $err,
                'size' => isset($f['size'][$i]) ? (int) $f['size'][$i] : 0,
            ];
        }
        return $out;
    }

    public static function allowedExt()
    {
        $e = self::cfg('allowed_extensions', ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'zip']);
        return array_values(array_filter(array_map(function ($x) { return strtolower(trim($x)); }, (array) $e)));
    }

    public static function human($bytes)
    {
        $b = (int) $bytes;
        if ($b >= 1048576) { return round($b / 1048576, 1) . ' MB'; }
        if ($b >= 1024) { return round($b / 1024) . ' KB'; }
        return $b . ' B';
    }

    private static function errorMessage($code)
    {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'Ukuran berkas melebihi batas server (upload_max_filesize / post_max_size).';
            case UPLOAD_ERR_PARTIAL:
                return 'Berkas hanya terunggah sebagian. Coba lagi.';
            case UPLOAD_ERR_NO_FILE:
                return 'Pilih berkas yang akan diunggah.';
            case UPLOAD_ERR_NO_TMP_DIR:
            case UPLOAD_ERR_CANT_WRITE:
            case UPLOAD_ERR_EXTENSION:
                return 'Server gagal menerima berkas. Hubungi Developer.';
            default:
                return 'Berkas gagal diunggah.';
        }
    }

    private static function cleanName($name)
    {
        $n = str_replace("\0", '', (string) $name);
        $n = basename(str_replace('\\', '/', $n));
        $n = trim($n);
        if ($n === '' || $n === '.' || $n === '..') { $n = 'lampiran'; }
        if (function_exists('mb_substr')) { $n = mb_substr($n, 0, 255); } else { $n = substr($n, 0, 255); }
        return $n;
    }

    /** Pastikan folder ada dan tertutup dari akses web langsung (Apache). */
    public static function ensureDir()
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('Folder penyimpanan berkas tidak bisa dibuat.');
            }
        }
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht,
                "# Tolak akses langsung ke berkas lampiran/bukti\n"
                . "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
        if (!is_file($dir . '/index.html')) {
            @file_put_contents($dir . '/index.html', '');
        }
    }

    /**
     * Simpan satu berkas (bukti atau lampiran).
     *
     * @throws RuntimeException pesan siap tampil ke pengguna
     * @return int id baris document_attachments
     */
    public static function store($doc, $file, $user, $kind = 'bukti')
    {
        $kind = self::normalizeKind($kind);
        $label = self::labelKind($kind);

        if (!is_array($file) || !isset($file['tmp_name'])) {
            throw new RuntimeException('Berkas tidak ditemukan.');
        }
        $err = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($err !== UPLOAD_ERR_OK) { throw new RuntimeException(self::errorMessage($err)); }
        if (!is_uploaded_file($file['tmp_name'])) { throw new RuntimeException('Berkas tidak valid.'); }

        $size = (int) (isset($file['size']) ? $file['size'] : 0);
        if ($size <= 0) { throw new RuntimeException('Berkas kosong.'); }
        if ($size > self::maxBytes()) {
            throw new RuntimeException('Ukuran berkas melebihi batas ' . self::human(self::maxBytes()) . '.');
        }
        if (Document::attachmentCount($doc['id'], $kind) >= self::maxCount()) {
            throw new RuntimeException('Jumlah ' . strtolower($label) . ' sudah mencapai batas ' . self::maxCount() . ' berkas.');
        }

        $original = self::cleanName(isset($file['name']) ? $file['name'] : $kind);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowed = self::allowedExt();
        if ($ext === '' || !in_array($ext, $allowed, true)) {
            throw new RuntimeException('Jenis berkas tidak diizinkan. Gunakan: ' . strtoupper(implode(', ', $allowed)) . '.');
        }
        foreach (preg_split('/\./', $original) as $seg) {
            if (in_array(strtolower(trim($seg)), self::DANGEROUS, true)) {
                throw new RuntimeException('Nama berkas mengandung bagian yang tidak diizinkan.');
            }
        }

        if (!class_exists('finfo')) {
            throw new RuntimeException('Pemeriksaan tipe berkas tidak tersedia di server.');
        }
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $fi->file($file['tmp_name']));
        $map = self::cfg('allowed_mime', []);
        $okMime = isset($map[$ext]) ? array_map('strtolower', (array) $map[$ext]) : [];
        if (!$okMime || !in_array($mime, $okMime, true)) {
            throw new RuntimeException('Isi berkas tidak cocok dengan ekstensinya (' . $mime . ').');
        }

        self::ensureDir();
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = self::dir() . '/' . $stored;
        if (!@move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('Gagal menyimpan berkas. Periksa izin folder storage.');
        }
        @chmod($target, 0644);
        $sha = hash_file('sha256', $target);
        if ($sha === false) { $sha = ''; }

        try {
            $id = DB::tx(function () use ($doc, $kind, $label, $original, $stored, $mime, $size, $sha, $user) {
                DB::one('SELECT id FROM documents WHERE id = ? FOR UPDATE', [$doc['id']]);
                if (Document::attachmentCount($doc['id'], $kind) >= self::maxCount()) {
                    throw new RuntimeException('Jumlah ' . strtolower($label) . ' sudah mencapai batas ' . self::maxCount() . ' berkas.');
                }
                $id = DB::insert(
                    'INSERT INTO document_attachments (document_id, kind, original_name, stored_name, mime, size, sha256, uploaded_by, uploaded_at)
                     VALUES (?,?,?,?,?,?,?,?,?)',
                    [$doc['id'], $kind, $original, $stored, $mime, $size, $sha, $user['id'], now_sql()]
                );
                Document::log($doc['id'], $user['id'], $label . ' diunggah', $original . ' (' . self::human($size) . ')');
                return $id;
            });
        } catch (Throwable $e) {
            // Jangan tinggalkan berkas yatim kalau pencatatan database gagal.
            @unlink($target);
            throw $e;
        }
        return (int) $id;
    }

    /** Jenis yang aman ditampilkan langsung di browser. */
    const PREVIEW_MIME = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'];

    /** 'pdf' | 'image' | 'file' - dipakai tampilan untuk memilih ikon dan tombol pratinjau. */
    public static function kindFile($att)
    {
        $m = strtolower((string) (isset($att['mime']) ? $att['mime'] : ''));
        if ($m === 'application/pdf') { return 'pdf'; }
        if (strpos($m, 'image/') === 0 && in_array($m, self::PREVIEW_MIME, true)) { return 'image'; }
        return 'file';
    }

    /** Alias BC untuk pemanggil lama. */
    public static function kind($att) { return self::kindFile($att); }

    public static function previewable($att) { return self::kindFile($att) !== 'file'; }

    public static function find($id)
    {
        return DB::one(
            'SELECT a.*, u.name AS user_name, d.number AS doc_number, d.department_id
             FROM document_attachments a
             LEFT JOIN users u ON u.id = a.uploaded_by
             LEFT JOIN documents d ON d.id = a.document_id
             WHERE a.id = ?',
            [(int) $id]
        );
    }

    /** Path fisik yang aman (dipastikan masih di dalam folder bukti). */
    public static function path($att)
    {
        $dir = realpath(self::dir());
        if ($dir === false) { return null; }
        $p = realpath($dir . DIRECTORY_SEPARATOR . $att['stored_name']);
        if ($p === false) { return null; }
        $dirNorm = rtrim(str_replace('\\', '/', $dir), '/') . '/';
        $pNorm = str_replace('\\', '/', $p);
        if (strpos($pNorm, $dirNorm) !== 0) { return null; }
        return $p;
    }

    public static function delete($att, $user)
    {
        $path = self::path($att);
        $kind = isset($att['kind']) ? self::normalizeKind($att['kind']) : self::KIND_BUKTI;
        $label = self::labelKind($kind);
        DB::tx(function () use ($att, $user, $label) {
            DB::run('DELETE FROM document_attachments WHERE id = ?', [(int) $att['id']]);
            Document::log($att['document_id'], $user['id'], $label . ' dihapus', $att['original_name']);
        });
        // Hapus fisik setelah catatan database berhasil; kalau gagal, berkas
        // hanya menjadi yatim di storage, bukan record tanpa berkas.
        if ($path && is_file($path)) { @unlink($path); }
    }
}
