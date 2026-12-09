<?php
/* ---------- util ---------- */
function authorize($ability, $d = null)
{
    $u = Auth::user();
    $args = $d === null ? [$u] : [$u, $d];
    if (!call_user_func_array(['Policy', $ability], $args)) {
        abort(403, 'Anda tidak memiliki izin untuk tindakan ini.');
    }
}
/** Halaman khusus Developer (pantau semua + kelola akun). */
function require_dev()
{
    if (!Policy::kelolaUser(Auth::user())) { abort(403, 'Hanya Developer yang boleh membuka halaman ini.'); }
}
function load_doc($id)
{
    $d = Document::find((int) $id);
    if (!$d) { abort(404, 'Dokumen tidak ditemukan.'); }
    authorize('view', $d);
    return $d;
}
function post($k, $default = '') { return isset($_POST[$k]) ? $_POST[$k] : $default; }
/** Normalisasi input uang: "1.000.000" / "Rp 1.000.000" -> "1000000"; "1.000,50" -> "1000.50". */
function clean_money($v)
{
    $v = trim((string) $v);
    if ($v === '') { return ''; }
    $v = preg_replace('/[^0-9,.\-]/', '', $v);
    if (strpos($v, ',') !== false) {
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
        $v = str_replace('.', '', $v);
    }
    return $v;
}
/** Normalisasi input desimal (qty, persen): koma -> titik. */
function clean_decimal($v)
{
    $v = trim((string) $v);
    if ($v === '') { return ''; }
    return str_replace(',', '.', preg_replace('/[^0-9,.\-]/', '', $v));
}
/** Peta pesan error -> id kolom, supaya pesan tampil tepat di bawah kolom yang salah. */
function field_for_error($msg)
{
    $map = [
        'Dept terkait' => 'related_department_id', 'Subjek wajib' => 'subject', 'Vendor wajib' => 'vendor',
        'Alamat vendor' => 'vendor_address', 'Tipe bayar' => 'pay_type', 'Diskon' => 'discount', 'PPN' => 'ppn_percent', 'Faktur pajak' => 'tax_invoice_no',
        'Proposal rujukan' => 'ref_document_id', 'Isi barang proposal' => 'body',
    ];
    foreach ($map as $prefix => $field) {
        if (strpos($msg, $prefix) === 0) { return $field; }
    }
    return null;
}
function fail_back($route, $params, $errors)
{
    $_SESSION['ferr'] = [];
    foreach ((array) $errors as $m) {
        flash_set('errors', $m);
        $f = field_for_error($m);
        if ($f !== null) { $_SESSION['ferr'][$f] = $m; }
    }
    old_keep($_POST);
    redirect($route, $params);
}
/** Nomor halaman dari query string, minimal 1. */
function page_num($key = 'page')
{
    return max(1, (int) (isset($_GET[$key]) ? $_GET[$key] : 1));
}
/** Pagination bernomor: Sebelumnya 1 2 [3] 4 ... 9 Berikutnya. */
function pager_html($total, $page, $per, $route, $params, $key = 'page')
{
    $pages = (int) ceil($total / $per);
    if ($pages <= 1) { return ''; }
    $page = min(max(1, $page), $pages);
    $href = function ($p) use ($route, $params, $key) { return e(url($route, array_merge($params, [$key => $p]))); };

    $nums = [1, $pages];
    for ($i = $page - 1; $i <= $page + 1; $i++) { if ($i >= 1 && $i <= $pages) { $nums[] = $i; } }
    $nums = array_values(array_unique($nums));
    sort($nums);

    $h = '<nav class="pager" aria-label="Halaman">';
    $h .= $page > 1 ? '<a class="btn sm" href="' . $href($page - 1) . '" rel="prev">' . icon('back') . ' Sebelumnya</a>' : '<span class="off">' . icon('back') . ' Sebelumnya</span>';
    $prev = 0;
    foreach ($nums as $n) {
        if ($n - $prev > 1) { $h .= '<span class="gap">&hellip;</span>'; }
        $h .= $n === $page ? '<span class="on" aria-current="page">' . $n . '</span>' : '<a href="' . $href($n) . '">' . $n . '</a>';
        $prev = $n;
    }
    $h .= $page < $pages ? '<a class="btn sm" href="' . $href($page + 1) . '" rel="next">Berikutnya ' . icon('next') . '</a>' : '<span class="off">Berikutnya ' . icon('next') . '</span>';
    $h .= '<span class="info">' . (int) $total . ' data</span></nav>';
    return $h;
}

/* ---------- auth ---------- */
function auth_form()
{
    if (Auth::check()) { redirect('dashboard'); }
    render('login', ['title' => 'Masuk'], null);
}
function auth_login()
{
    $email = trim((string) post('email'));
    $pass = (string) post('password');
    if ($email === '' || $pass === '' || !Auth::attempt($email, $pass)) {
        flash_set('errors', 'Email atau password salah.');
        old_keep(['email' => $email]);
        redirect('login');
    }
    redirect('dashboard');
}
function auth_logout() { Auth::logout(); redirect('login'); }

/* ---------- dashboard ---------- */
/** Dashboard hanya ringkasan angka. Daftar dokumen ada di halaman Dokumen (dengan filter dari kartu yang diklik). */
function dashboard_index()
{
    $u = Auth::user();
    $isDev = Policy::isDev($u);
    list($vis, $params) = Document::visibleSql($u, 'd');

    $thisStart = date('Y-m-01');
    $nextStart = date('Y-m-01', strtotime('+1 month', strtotime($thisStart)));
    $prevStart = date('Y-m-01', strtotime('-1 month', strtotime($thisStart)));

    // Jumlah dokumen yang dibuat bulan ini dan bulan lalu, per jenis dan status.
    $month = [];
    foreach (['PO', 'PRP'] as $t) { $month[$t] = ['total' => 0, 'prev' => 0, 'status' => []]; }
    $rows = DB::all(
        'SELECT d.type, d.status, (d.created_at >= ?) AS cur, COUNT(*) AS c
         FROM documents d
         WHERE ' . $vis . ' AND d.created_at >= ? AND d.created_at < ?
         GROUP BY d.type, d.status, cur',
        array_merge([$thisStart], $params, [$prevStart, $nextStart])
    );
    foreach ($rows as $r) {
        if (!isset($month[$r['type']])) { continue; }
        $n = (int) $r['c'];
        if ((int) $r['cur'] === 1) {
            $month[$r['type']]['total'] += $n;
            $month[$r['type']]['status'][$r['status']] = $n;
        } else {
            $month[$r['type']]['prev'] += $n;
        }
    }

    $depts = [];
    if ($isDev) {
        $depts = DB::all(
            "SELECT dp.id, dp.code, dp.name,
                    SUM(d.type = 'PO' AND d.created_at >= ? AND d.created_at < ?) AS po,
                    SUM(d.type = 'PRP' AND d.created_at >= ? AND d.created_at < ?) AS prp,
                    SUM(d.status = 'terbit' AND NOT EXISTS (SELECT 1 FROM document_attachments a WHERE a.document_id = d.id)) AS tanpa_bukti
             FROM departments dp
             JOIN documents d ON d.department_id = dp.id
             GROUP BY dp.id, dp.code, dp.name
             ORDER BY dp.code",
            [$thisStart, $nextStart, $thisStart, $nextStart]
        );
    }

    render('dashboard', [
        'title' => 'Dashboard',
        'mode' => $isDev ? 'dev' : 'admin',
        'monthKey' => date('Y-m', strtotime($thisStart)),
        'monthNum' => (int) date('n', strtotime($thisStart)),
        'monthYear' => date('Y', strtotime($thisStart)),
        'month' => $month,
        'counts' => Document::countsByStatus($vis, $params),
        'tanpaBukti' => Document::terbitTanpaBukti($vis, $params),
        'depts' => $depts,
    ]);
}

/* ---------- dokumen ---------- */
function documents_index()
{
    $u = Auth::user();
    list($vis, $params) = Document::visibleSql($u, 'd');
    $where = [$vis];
    $filters = [];

    if (!empty($_GET['type']) && in_array($_GET['type'], ['PRP', 'PO'], true)) {
        $where[] = 'd.type = ?'; $params[] = $_GET['type']; $filters['type'] = $_GET['type'];
    }
    if (!empty($_GET['status']) && isset(Document::STATUSES[$_GET['status']])) {
        $where[] = 'd.status = ?'; $params[] = $_GET['status']; $filters['status'] = $_GET['status'];
    }
    if (!empty($_GET['year'])) {
        $where[] = 'd.year = ?'; $params[] = (int) $_GET['year']; $filters['year'] = (int) $_GET['year'];
    }
    if (Policy::isDev($u) && !empty($_GET['dept'])) {
        $where[] = 'd.department_id = ?'; $params[] = (int) $_GET['dept']; $filters['dept'] = (int) $_GET['dept'];
    }
    if (!empty($_GET['month']) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $_GET['month'])) {
        $ms = $_GET['month'] . '-01';
        $me = date('Y-m-01', strtotime('+1 month', strtotime($ms)));
        $where[] = 'd.created_at >= ? AND d.created_at < ?';
        array_push($params, $ms, $me);
        $filters['month'] = $_GET['month'];
    }
    if (!empty($_GET['bukti']) && $_GET['bukti'] === 'belum') {
        $where[] = 'd.status = ? AND NOT EXISTS (SELECT 1 FROM document_attachments a WHERE a.document_id = d.id)';
        $params[] = 'terbit';
        $filters['bukti'] = 'belum';
    }
    if (!empty($_GET['q'])) {
        $q = '%' . trim((string) $_GET['q']) . '%';
        $where[] = '(d.number LIKE ? OR d.vendor LIKE ? OR d.subject LIKE ?)';
        array_push($params, $q, $q, $q);
        $filters['q'] = trim((string) $_GET['q']);
    }

    $w = implode(' AND ', $where);
    $isDev = Policy::isDev($u);
    $page = page_num('page');

    $view = [
        'title' => 'Dokumen',
        'filters' => $filters,
        'canCreate' => Policy::create($u),
        'isDev' => $isDev,
        'departments' => $isDev ? DB::all('SELECT id, code, name FROM departments ORDER BY code') : [],
        'years' => DB::all("SELECT DISTINCT year FROM documents WHERE year IS NOT NULL ORDER BY year DESC"),
    ];

    if ($isDev) {
        // Developer: dokumen dikelompokkan per departemen (satu kartu per departemen).
        if (!empty($filters['dept'])) {
            // Satu departemen dipilih: satu kartu, dokumennya dipaginasi.
            $per = 15;
            $dept = DB::one('SELECT id, code, name FROM departments WHERE id = ?', [(int) $filters['dept']]);
            $c = (int) DB::one('SELECT COUNT(*) AS c FROM documents d WHERE ' . $w, $params)['c'];
            $page = min($page, max(1, (int) ceil($c / $per)));
            $cards = $dept ? [['dept' => $dept, 'total' => $c, 'docs' => Document::listRows($w, $params, $per, ($page - 1) * $per), 'single' => true]] : [];
            $view['pager'] = pager_html($c, $page, $per, 'documents', $filters);
        } else {
            // Semua departemen: kartu dipaginasi, tiap kartu menampilkan beberapa dokumen terbaru.
            $perCards = 4;
            $peek = 5;
            $rows = DB::all('SELECT dp.id, dp.code, dp.name, COUNT(d.id) AS total
                             FROM documents d JOIN departments dp ON dp.id = d.department_id
                             WHERE ' . $w . ' GROUP BY dp.id, dp.code, dp.name ORDER BY dp.code', $params);
            $totalCards = count($rows);
            $page = min($page, max(1, (int) ceil($totalCards / $perCards)));
            $cards = [];
            foreach (array_slice($rows, ($page - 1) * $perCards, $perCards) as $r) {
                $cards[] = [
                    'dept' => ['id' => $r['id'], 'code' => $r['code'], 'name' => $r['name']],
                    'total' => (int) $r['total'],
                    'docs' => Document::listRows($w . ' AND d.department_id = ?', array_merge($params, [(int) $r['id']]), $peek, 0),
                    'single' => false,
                ];
            }
            $view['pager'] = pager_html($totalCards, $page, $perCards, 'documents', $filters);
        }
        $view['cards'] = $cards;
        render('documents/list', $view);
        return;
    }

    // Admin: daftar biasa, dipaginasi.
    $per = 15;
    $c = (int) DB::one('SELECT COUNT(*) AS c FROM documents d WHERE ' . $w, $params)['c'];
    $page = min($page, max(1, (int) ceil($c / $per)));
    $view['docs'] = Document::listRows($w, $params, $per, ($page - 1) * $per);
    $view['pager'] = pager_html($c, $page, $per, 'documents', $filters);
    render('documents/list', $view);
}

/**
 * Vendor yang pernah dipakai di PO departemen ini, beserta alamat dari PO terbarunya.
 * Dipakai untuk saran nama vendor + isi otomatis alamat di form. Tanpa tabel baru.
 */
function saved_vendors($deptId)
{
    return DB::all(
        "SELECT d.vendor, d.vendor_address
           FROM documents d
           JOIN (SELECT vendor, MAX(id) AS mid FROM documents
                  WHERE type = 'PO' AND department_id = ? AND vendor IS NOT NULL AND vendor <> ''
                  GROUP BY vendor) m ON m.mid = d.id
          ORDER BY d.vendor
          LIMIT 500",
        [$deptId]
    );
}
function form_data($d)
{
    $u = Auth::user();
    return [
        'd' => $d,
        'departments' => DB::all('SELECT * FROM departments WHERE id <> ? ORDER BY code', [(int) $u['department_id']]),
        'proposals' => DB::all("SELECT id, number, subject FROM documents WHERE type = 'PRP' AND department_id = ? AND number IS NOT NULL AND status <> 'batal' ORDER BY id DESC", [(int) $u['department_id']]),
        'vendors' => saved_vendors((int) $u['department_id']),
        'items' => $d ? Document::items($d['id']) : [],
        'bodyHtml' => $d ? Document::bodyHtml($d, Document::items($d['id'])) : '',
    ];
}
function documents_create()
{
    authorize('create');
    render('documents/form', ['title' => 'Dokumen baru'] + form_data(null));
}
function documents_edit()
{
    $d = load_doc(isset($_GET['id']) ? $_GET['id'] : 0);
    authorize('update', $d);
    render('documents/form', ['title' => 'Ubah dokumen'] + form_data($d));
}

/** Validasi input form. Kembalikan [data, daftar_error, items]. */
function parse_doc_input($type, $deptId)
{
    $errors = [];
    $in = [];
    $rel = post('related_department_id', '');
    $in['related_department_id'] = null;
    if ($rel !== '') {
        if ((int) $rel === (int) $deptId) { $errors[] = 'Dept terkait tidak boleh sama dengan departemen sendiri.'; }
        elseif (DB::one('SELECT id FROM departments WHERE id = ?', [(int) $rel])) { $in['related_department_id'] = (int) $rel; }
        else { $errors[] = 'Dept terkait tidak valid.'; }
    }
    $prio = post('priority', 'sedang');
    if (!in_array($prio, ['tinggi', 'sedang', 'rendah'], true)) { $errors[] = 'Prioritas tidak valid.'; $prio = 'sedang'; }
    $in['priority'] = $prio;

    $subject = trim((string) post('subject'));
    $vendor = trim((string) post('vendor'));
    if ($type === 'PRP' && $subject === '') { $errors[] = 'Subjek wajib diisi untuk proposal.'; }
    if ($type === 'PO' && $vendor === '') { $errors[] = 'Vendor wajib diisi untuk PO.'; }
    if (strlen($subject) > 255 || strlen($vendor) > 255) { $errors[] = 'Subjek atau vendor terlalu panjang.'; }
    $in['subject'] = $subject !== '' ? $subject : null;
    $in['vendor'] = $type === 'PO' ? $vendor : null;

    $addr = trim(str_replace("\r\n", "\n", (string) post('vendor_address')));
    if (mb_strlen($addr) > 500) { $errors[] = 'Alamat vendor maksimal 500 karakter.'; }
    $in['vendor_address'] = ($type === 'PO' && $addr !== '') ? $addr : null;

    $pay = post('pay_type', '');
    $in['pay_type'] = null;
    if ($type === 'PO' && $pay !== '') {
        if (in_array($pay, ['cash', 'tempo'], true)) { $in['pay_type'] = $pay; } else { $errors[] = 'Tipe bayar tidak valid.'; }
    }

    $in['discount_type'] = post('discount_type', 'amount') === 'percent' ? 'percent' : 'amount';
    $in['discount'] = 0.0;
    $disc = $in['discount_type'] === 'percent' ? clean_decimal(post('discount', '')) : clean_money(post('discount', ''));
    if ($type === 'PO' && $disc !== '') {
        if (is_numeric($disc) && (float) $disc >= 0) {
            $in['discount'] = round((float) $disc, 2);
            if ($in['discount_type'] === 'percent' && $in['discount'] > 100) {
                $errors[] = 'Diskon persen tidak boleh lebih dari 100%.';
            }
        } else { $errors[] = 'Diskon harus angka dan tidak boleh negatif.'; }
    }

    $in['ppn_percent'] = 0.0;
    $ppn = clean_decimal(post('ppn_percent', ''));
    if ($ppn !== '') {
        if (is_numeric($ppn) && (float) $ppn >= 0 && (float) $ppn <= 100) {
            $in['ppn_percent'] = round((float) $ppn, 2);
        } else {
            $errors[] = 'PPN harus angka antara 0 sampai 100.';
        }
    }

    $inv = trim((string) post('tax_invoice_no', ''));
    if (mb_strlen($inv) > 60) { $errors[] = 'Faktur pajak maksimal 60 karakter.'; }
    $in['tax_invoice_no'] = $inv !== '' ? $inv : null;

    $in['ref_document_id'] = null;
    $ref = post('ref_document_id', '');
    if ($type === 'PO' && $ref !== '') {
        $ok = DB::one("SELECT id FROM documents WHERE id = ? AND type = 'PRP' AND department_id = ? AND number IS NOT NULL AND status <> 'batal'", [(int) $ref, (int) $deptId]);
        if ($ok) { $in['ref_document_id'] = (int) $ref; } else { $errors[] = 'Proposal rujukan tidak valid.'; }
    }

    $in['w5'] = null;
    if ($type === 'PRP') {
        $w5 = [];
        foreach (['what', 'why', 'who', 'when', 'where', 'how'] as $k) {
            $v = isset($_POST['w5'][$k]) ? trim((string) $_POST['w5'][$k]) : '';
            if (strlen($v) > 2000) { $errors[] = 'Isian 5W1H terlalu panjang.'; $v = substr($v, 0, 2000); }
            $w5[$k] = $v;
        }
        $in['w5'] = json_encode($w5, JSON_UNESCAPED_UNICODE);
    }

    // Proposal: barang ditulis bebas di editor WYSIWYG (disanitasi di server). PO: tabel barang biasa.
    $in['body'] = null;
    if ($type === 'PRP') {
        $rawBody = (string) post('body');
        if (strlen($rawBody) > Sanitizer::MAX_BYTES) {
            $errors[] = 'Isi proposal terlalu besar (gambar terlalu banyak atau terlalu berat). Kecilkan atau kurangi gambar.';
        } else {
            $clean = Sanitizer::clean($rawBody);
            if (!Sanitizer::hasContent($clean)) { $errors[] = 'Isi barang proposal wajib diisi.'; }
            $in['body'] = $clean;
        }
    }

    $items = [];
    $raw = ($type === 'PO' && isset($_POST['items']) && is_array($_POST['items'])) ? $_POST['items'] : [];
    foreach ($raw as $it) {
        $name = isset($it['name']) ? trim((string) $it['name']) : '';
        $qty = isset($it['qty']) ? clean_decimal($it['qty']) : '';
        $price = isset($it['price']) ? clean_money($it['price']) : '';
        $unit = isset($it['unit']) ? trim((string) $it['unit']) : '';
        if ($name === '') {
            if (is_numeric($price) && (float) $price > 0) { $errors[] = 'Nama barang wajib diisi untuk setiap baris yang memiliki harga.'; }
            continue;
        }
        if (!is_numeric($qty) || $qty < 0 || !is_numeric($price) || $price < 0) { $errors[] = 'Qty dan harga harus angka dan tidak boleh negatif.'; continue; }
        if ($unit === '' || mb_strlen($unit) > 20 || mb_strlen($name) > 255) { $errors[] = 'Satuan wajib diisi (maks. 20 karakter), nama barang maks. 255.'; continue; }
        $items[] = ['name' => $name, 'qty' => (float) $qty, 'unit' => $unit, 'price' => (float) $price];
    }
    if ($type === 'PO' && !$items) { $errors[] = 'Isi minimal satu barang.'; }
    if ($type === 'PO' && $items) {
        $subtotal = Document::total($items);
        $discAmt = $in['discount_type'] === 'percent' ? ($subtotal * ($in['discount'] / 100)) : $in['discount'];
        if ($discAmt - $subtotal > 0.00001) { $errors[] = 'Diskon tidak boleh lebih besar dari subtotal barang.'; }
    }

    return [$in, array_values(array_unique($errors)), $items];
}
function insert_items($docId, $items)
{
    foreach ($items as $i) {
        DB::run('INSERT INTO document_items (document_id, name, qty, unit, price) VALUES (?,?,?,?,?)', [$docId, $i['name'], $i['qty'], $i['unit'], $i['price']]);
    }
}

function documents_store()
{
    authorize('create');
    $u = Auth::user();
    $type = (string) post('type');
    if (!in_array($type, ['PRP', 'PO'], true)) { abort(422, 'Jenis dokumen tidak valid.'); }
    list($in, $errors, $items) = parse_doc_input($type, $u['department_id']);
    if ($errors) { fail_back('documents/create', [], $errors); }

    $id = DB::tx(function () use ($type, $u, $in, $items) {
        $now = now_sql();
        $id = DB::insert(
            'INSERT INTO documents (type, department_id, related_department_id, priority, subject, vendor, vendor_address, pay_type, discount, discount_type, ppn_percent, tax_invoice_no, ref_document_id, w5, body, created_by, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$type, $u['department_id'], $in['related_department_id'], $in['priority'], $in['subject'], $in['vendor'], $in['vendor_address'],
             $in['pay_type'], $in['discount'], $in['discount_type'], $in['ppn_percent'], $in['tax_invoice_no'], $in['ref_document_id'], $in['w5'], $in['body'], $u['id'], $now, $now]
        );
        insert_items($id, $items);
        Document::log($id, $u['id'], 'Dibuat (draft)');
        return $id;
    });

    // Lampiran opsional saat buat draft.
    $files = Attachment::incoming('lampiran');
    if ($files) {
        $d = Document::find($id);
        if ($d && Policy::uploadLampiran($u, $d)) {
            $saved = 0; $errs = [];
            foreach ($files as $f) {
                try { Attachment::store($d, $f, $u, Attachment::KIND_LAMPIRAN); $saved++; }
                catch (RuntimeException $e) { $errs[] = basename((string) (isset($f['name'])?$f['name']:'Berkas')) . ': ' . $e->getMessage(); }
                catch (Throwable $e) { error_log('Upload lampiran gagal: ' . (string) $e); $errs[] = basename((string) (isset($f['name'])?$f['name']:'Berkas')) . ': gagal disimpan.'; }
            }
            foreach ($errs as $m) { flash_set('errors', $m); }
            if ($saved > 0) { flash_set('ok', $saved . ' lampiran berhasil diunggah.'); }
        }
    }

    flash_set('ok', 'Draft tersimpan. Periksa isinya, lalu klik Terbitkan untuk mendapat nomor.');
    redirect('documents/show', ['id' => $id]);
}

function documents_update()
{
    $d = load_doc(post('id', 0));
    authorize('update', $d);
    $u = Auth::user();
    list($in, $errors, $items) = parse_doc_input($d['type'], $d['department_id']);
    if ($errors) { fail_back('documents/edit', ['id' => $d['id']], $errors); }
    $relDeptId = !empty($d['number']) ? $d['related_department_id'] : $in['related_department_id'];

    DB::tx(function () use ($d, $u, $in, $items, $relDeptId) {
        DB::run('UPDATE documents SET related_department_id = ?, priority = ?, subject = ?, vendor = ?, vendor_address = ?, pay_type = ?, discount = ?, discount_type = ?, ppn_percent = ?, tax_invoice_no = ?, ref_document_id = ?, w5 = ?, body = ?, updated_at = ? WHERE id = ?',
            [$relDeptId, $in['priority'], $in['subject'], $in['vendor'], $in['vendor_address'], $in['pay_type'], $in['discount'], $in['discount_type'], $in['ppn_percent'], $in['tax_invoice_no'], $in['ref_document_id'], $in['w5'], $in['body'], now_sql(), $d['id']]);
        DB::run('DELETE FROM document_items WHERE document_id = ?', [$d['id']]);
        insert_items($d['id'], $items);
        Document::log($d['id'], $u['id'], 'Diubah');
    });

    $files = Attachment::incoming('lampiran');
    if ($files) {
        $fresh = Document::find($d['id']);
        if ($fresh && Policy::uploadLampiran($u, $fresh)) {
            $saved = 0; $errs = [];
            foreach ($files as $f) {
                try { Attachment::store($fresh, $f, $u, Attachment::KIND_LAMPIRAN); $saved++; }
                catch (RuntimeException $e) { $errs[] = basename((string) (isset($f['name'])?$f['name']:'Berkas')) . ': ' . $e->getMessage(); }
                catch (Throwable $e) { error_log('Upload lampiran gagal: ' . (string) $e); $errs[] = basename((string) (isset($f['name'])?$f['name']:'Berkas')) . ': gagal disimpan.'; }
            }
            foreach ($errs as $m) { flash_set('errors', $m); }
            if ($saved > 0) { flash_set('ok', $saved . ' lampiran berhasil diunggah.'); }
        }
    }

    flash_set('ok', 'Perubahan tersimpan.');
    redirect('documents/show', ['id' => $d['id']]);
}

function documents_delete()
{
    $d = load_doc(post('id', 0));
    authorize('delete', $d);
    DB::run('DELETE FROM documents WHERE id = ?', [$d['id']]);
    flash_set('ok', 'Draft tanpa nomor dihapus.');
    redirect('documents');
}

function documents_show()
{
    $u = Auth::user();
    $d = load_doc(isset($_GET['id']) ? $_GET['id'] : 0);
    $items = Document::items($d['id']);
    render('documents/show', [
        'title' => Document::displayNumber($d),
        'd' => $d,
        'items' => $items,
        'w5' => Document::w5($d),
        'bodyHtml' => Policy::seePrices($u, $d) ? Document::bodyHtml($d, $items) : '',
        'derived' => DB::all('SELECT id, number FROM documents WHERE ref_document_id = ?', [$d['id']]),
        'attachments' => Document::attachments($d['id'], 'bukti'),
        'lampiran'    => Document::attachments($d['id'], 'lampiran'),
        'revisions' => DB::all('SELECT r.*, u.name AS user_name FROM document_revisions r LEFT JOIN users u ON u.id = r.created_by WHERE r.document_id = ? ORDER BY r.revision DESC', [$d['id']]),
        // Log aktivitas hanya ditampilkan untuk Developer.
        'logs' => Policy::lihatAktivitas($u)
            ? DB::all('SELECT l.*, u.name AS user_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.document_id = ? ORDER BY l.id DESC LIMIT 100', [$d['id']])
            : [],
        'showLog' => Policy::lihatAktivitas($u),
        'can' => [
            'view'           => Policy::view($u, $d),
            'update'         => Policy::update($u, $d),
            'delete'         => Policy::delete($u, $d),
            'terbitkan'      => Policy::terbitkan($u, $d),
            'batalkan'       => Policy::batalkan($u, $d),
            'tutup'          => Policy::tutup($u, $d),
            'revisi'         => Policy::revisi($u, $d),
            'reopen'         => Policy::bukaKembali($u, $d),
            'upload'         => Policy::uploadBukti($u, $d),
            'hapusBukti'     => Policy::hapusBukti($u, $d),
            'uploadLampiran' => Policy::uploadLampiran($u, $d),
            'hapusLampiran'  => Policy::hapusLampiran($u, $d),
            'download'       => Policy::download($u, $d),
            'downloadBukti'  => Policy::downloadBukti($u, $d),
            'prices'         => Policy::seePrices($u, $d),
        ],
    ]);
}

function documents_terbitkan()
{
    $d = load_doc(post('id', 0));
    authorize('terbitkan', $d);
    $no = Workflow::terbitkan($d, Auth::user());
    flash_set('ok', 'Dokumen diterbitkan. Nomor: ' . $no . '. Sekarang bisa diunduh/dicetak.');
    redirect('documents/show', ['id' => $d['id']]);
}

function documents_batalkan()
{
    $d = load_doc(post('id', 0));
    authorize('batalkan', $d);
    $reason = trim((string) post('reason'));
    if ($reason === '') {
        flash_set('errors', 'Alasan pembatalan wajib diisi.');
        redirect('documents/show', ['id' => $d['id']]);
    }
    Workflow::batalkan($d, Auth::user(), $reason);
    flash_set('ok', 'Dokumen dibatalkan. Nomor tetap tercatat.');
    redirect('documents/show', ['id' => $d['id']]);
}

function documents_tutup()
{
    $d = load_doc(post('id', 0));
    authorize('tutup', $d);
    if (Document::attachmentCount($d['id'], 'bukti') === 0) {
        flash_set('errors', 'Unggah minimal satu bukti tanda tangan sebelum menutup dokumen.');
        redirect('documents/show', ['id' => $d['id']]);
    }
    Workflow::tutup($d, Auth::user());
    flash_set('ok', 'Dokumen ditutup. Arsip lengkap.');
    redirect('documents/show', ['id' => $d['id']]);
}

function documents_revise()
{
    $d = load_doc(post('id', 0));
    authorize('revisi', $d);
    $reason = trim((string) post('reason'));
    if ($reason === '') {
        flash_set('errors', 'Alasan revisi wajib diisi.');
        redirect('documents/show', ['id' => $d['id']]);
    }
    Workflow::revisi($d, Auth::user(), $reason);
    flash_set('ok', 'Revisi dimulai (Rev. ' . ($d['revision'] + 1) . '). Ubah dokumen lalu terbitkan ulang.');
    redirect('documents/edit', ['id' => $d['id']]);
}

function documents_bukakembali()
{
    $d = load_doc(post('id', 0));
    authorize('bukaKembali', $d);
    $reason = trim((string) post('reason'));
    if ($reason === '') {
        flash_set('errors', 'Alasan buka kembali wajib diisi.');
        redirect('documents/show', ['id' => $d['id']]);
    }
    Workflow::bukaKembali($d, Auth::user(), $reason);
    flash_set('ok', 'Dokumen dibuka kembali (Rev. ' . ($d['revision'] + 1) . '). Bukti lama tetap tersimpan.');
    redirect('documents/edit', ['id' => $d['id']]);
}

/** Data yang dipakai template PDF (dipakai preview & download). */
function pdf_view_data($d)
{
    $items = Document::items($d['id']);
    $u = Auth::user();
    return [
        'd' => $d,
        'items' => $items,
        'w5' => Document::w5($d),
        'bodyHtml' => Document::bodyHtml($d, $items),
        'showPrices' => $u ? Policy::seePrices($u, $d) : false,
    ];
}

/** Pratinjau dokumen di browser + tombol cetak langsung (tanpa unduh). */
function documents_preview()
{
    $d = load_doc(isset($_GET['id']) ? $_GET['id'] : 0);
    authorize('download', $d);
    render('pdf', pdf_view_data($d) + ['print' => true, 'preview' => true], null);
}

/**
 * Render HTML ke Dompdf (A4 portrait).
 *
 * Tabel barang PO (id "po-items", baris class "po-row") yang panjang dan berlanjut ke lembar berikutnya
 * ditutup dulu dengan garis bawah di akhir tiap halaman. Dompdf sendiri tidak menggambar garis bawah di titik
 * potong halaman, jadi posisi baris terakhir per halaman dicatat saat render, lalu garis digambar di sana.
 * Halaman terakhir tidak diberi garis tambahan karena tabelnya sudah ditutup border tabel itu sendiri.
 *
 * Hal yang sama untuk bingkai luar proposal panjang (div.frame): kalau bingkai terpotong ke halaman berikutnya,
 * halaman yang berlanjut ditutup garis bawah dan halaman lanjutannya dibuka dengan garis atas.
 */
function pdf_render($html)
{
    $rowBottom = [];   // nomor halaman => y bawah baris item terakhir di halaman itu
    $box = null;       // x dan lebar tabel barang
    $frames = [];      // potongan bingkai proposal per halaman: [page, x, y, w, h]

    $pdf = new Dompdf\Dompdf([
        'defaultFont' => 'DejaVu Sans',
        'isHtml5ParserEnabled' => true,
        'isRemoteEnabled' => true,
        'chroot' => ROOT
    ]);
    $pdf->setCallbacks([[
        'event' => 'end_frame',
        'f' => function ($frame, $canvas) use (&$rowBottom, &$box, &$frames) {
            $node = $frame->get_node();
            if (!$node || $node->nodeType !== XML_ELEMENT_NODE) { return; }
            $tag = strtolower($node->nodeName);
            if ($tag === 'table' && $node->getAttribute('id') === 'po-items' && $box === null) {
                $b = $frame->get_border_box();
                $box = ['x' => $b['x'], 'w' => $b['w']];
            } elseif ($tag === 'div' && in_array('frame', preg_split('/\s+/', trim((string) $node->getAttribute('class'))), true)) {
                $b = $frame->get_border_box();
                $frames[] = ['page' => $canvas->get_page_number(), 'x' => $b['x'], 'y' => $b['y'], 'w' => $b['w'], 'h' => $b['h']];
            } elseif ($tag === 'tr' && strpos((string) $node->getAttribute('class'), 'po-row') !== false) {
                $b = $frame->get_border_box();
                $page = $canvas->get_page_number();
                $bottom = $b['y'] + $b['h'];
                if (!isset($rowBottom[$page]) || $bottom > $rowBottom[$page]) { $rowBottom[$page] = $bottom; }
            }
        }
    ]]);
    $pdf->loadHtml($html);
    $pdf->setPaper('A4', 'portrait');
    $pdf->render();

    if ($box !== null && count($rowBottom) > 1) {
        $lastPage = max(array_keys($rowBottom));
        unset($rowBottom[$lastPage]);   // halaman terakhir sudah tertutup border tabel
        $pdf->getCanvas()->page_script(function ($pageNumber, $pageCount, $canvas) use ($rowBottom, $box) {
            if (isset($rowBottom[$pageNumber])) {
                $y = $rowBottom[$pageNumber];
                $canvas->line($box['x'], $y, $box['x'] + $box['w'], $y, [0, 0, 0], 1.5);
            }
        });
    }
    // Bingkai proposal yang terpotong: tutup bawah di halaman yang berlanjut, buka atas di halaman lanjutannya
    if (count($frames) > 1) {
        $lastIdx = count($frames) - 1;
        $pdf->getCanvas()->page_script(function ($pageNumber, $pageCount, $canvas) use ($frames, $lastIdx) {
            foreach ($frames as $i => $f) {
                if ($f['page'] !== $pageNumber) { continue; }
                if ($i > 0) {
                    $y = $f['y'] + 0.75;
                    $canvas->line($f['x'], $y, $f['x'] + $f['w'], $y, [0, 0, 0], 1.5);
                }
                if ($i < $lastIdx) {
                    $y = $f['y'] + $f['h'] - 0.75;
                    $canvas->line($f['x'], $y, $f['x'] + $f['w'], $y, [0, 0, 0], 1.5);
                }
            }
        });
    }
    return $pdf;
}

function documents_download()
{
    $d = load_doc(isset($_GET['id']) ? $_GET['id'] : 0);
    authorize('download', $d);
    $u = Auth::user();
    Document::log($d['id'], $u['id'], 'PDF diunduh', 'Rev. ' . $d['revision']);
    $data = pdf_view_data($d);
    $name = str_replace('/', '-', $d['number']) . '-rev' . $d['revision'] . '.pdf';

    if (class_exists('Dompdf\\Dompdf')) {
        $html = view_string('pdf', $data + ['print' => false]);
        $pdf = pdf_render($html);
        $pdf->stream($name, ['Attachment' => true]);
        exit;
    }
    // Cadangan kalau Dompdf belum terpasang: halaman siap cetak (pilih "Simpan sebagai PDF").
    render('pdf', $data + ['print' => true], null);
}

/* ---------- bukti tanda tangan & lampiran ---------- */
function documents_bukti_upload()
{
    $d = load_doc(post('id', 0));
    authorize('uploadBukti', $d);
    $u = Auth::user();

    $files = Attachment::incoming('bukti');
    if (!$files) {
        flash_set('errors', 'Pilih minimal satu berkas bukti tanda tangan.');
        redirect('documents/show', ['id' => $d['id']]);
    }

    $saved = 0;
    $errors = [];
    foreach ($files as $f) {
        try {
            Attachment::store($d, $f, $u, Attachment::KIND_BUKTI);
            $saved++;
        } catch (RuntimeException $e) {
            $label = isset($f['name']) ? basename((string) $f['name']) : 'Berkas';
            $errors[] = $label . ': ' . $e->getMessage();
        } catch (Throwable $e) {
            error_log('Upload bukti gagal: ' . (string) $e);
            $label = isset($f['name']) ? basename((string) $f['name']) : 'Berkas';
            $errors[] = $label . ': gagal disimpan karena kesalahan server.';
        }
    }

    foreach ($errors as $m) { flash_set('errors', $m); }
    if ($saved > 0) {
        flash_set('ok', $saved . ' bukti tanda tangan berhasil diunggah.');
    }
    redirect('documents/show', ['id' => $d['id']]);
}


/** Preview import Excel (.xlsx) untuk disisipkan ke editor proposal -> JSON. */
function documents_xlsx_preview()
{
    $u = Auth::user();
    if (!$u) { json_out(['ok' => false, 'error' => 'Sesi berakhir. Muat ulang halaman.'], 401); return; }

    if (!isset($_FILES['xlsx']) || !is_array($_FILES['xlsx'])) {
        json_out(['ok' => false, 'error' => 'File .xlsx belum dipilih.']); return;
    }
    $f = $_FILES['xlsx'];
    $err = isset($f['error']) ? (int) $f['error'] : UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) { json_out(['ok' => false, 'error' => 'File .xlsx belum dipilih.']); return; }
    if ($err !== UPLOAD_ERR_OK) { json_out(['ok' => false, 'error' => 'Upload gagal (kode ' . $err . ').']); return; }
    $size = isset($f['size']) ? (int) $f['size'] : 0;
    if ($size <= 0) { json_out(['ok' => false, 'error' => 'File kosong.']); return; }
    if ($size > XlsxImport::maxBytes()) { json_out(['ok' => false, 'error' => 'Ukuran file melebihi batas 5 MB.']); return; }

    $name = isset($f['name']) ? (string) $f['name'] : 'barang.xlsx';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if ($ext !== 'xlsx') { json_out(['ok' => false, 'error' => 'Format harus .xlsx (Excel).']); return; }
    if (!is_uploaded_file($f['tmp_name'])) { json_out(['ok' => false, 'error' => 'File upload tidak valid.']); return; }

    if (class_exists('finfo')) {
        $fi = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $fi->file($f['tmp_name']));
        $ok = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed', 'application/octet-stream'];
        if (!in_array($mime, $ok, true) && strpos($mime, 'spreadsheet') === false) {
            json_out(['ok' => false, 'error' => 'Tipe file tidak dikenali sebagai .xlsx (' . $mime . ').']); return;
        }
    }

    list($rows, $errors, $meta) = XlsxImport::parseItems($f['tmp_name']);
    if (!empty($meta['fatal'])) {
        json_out(['ok' => false, 'error' => $errors ? implode(' ', $errors) : 'File tidak bisa dibaca.']);
        return;
    }

    json_out([
        'ok' => true,
        'rows' => $rows,
        'errors' => $errors,
        'skipped' => isset($meta['skipped']) ? (int) $meta['skipped'] : 0,
        'truncated' => !empty($meta['truncated']),
        'total' => count($rows),
    ]);
}

/** Ambil isi HTML proposal rujukan untuk ditarik ke form PO (menghormati Policy::view dan Policy::seePrices). */
function documents_ref_body()
{
    $u = Auth::user();
    if (!$u) { json_out(['ok' => false, 'error' => 'Sesi berakhir. Muat ulang halaman.'], 401); return; }

    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $d = Document::find($id);
    if (!$d || $d['type'] !== 'PRP' || $d['status'] === 'batal') {
        json_out(['ok' => false, 'error' => 'Proposal rujukan tidak ditemukan.'], 404);
        return;
    }
    if (!Policy::view($u, $d)) {
        json_out(['ok' => false, 'error' => 'Anda tidak memiliki izin mengakses proposal ini.'], 403);
        return;
    }

    $items = Document::items($d['id']);
    $html = Document::bodyHtml($d, $items);
    $canSeePrices = Policy::seePrices($u, $d);
    if (!$canSeePrices) {
        $html = Document::stripPricesFromHtml($html);
    }

    json_out([
        'ok' => true,
        'id' => (int) $d['id'],
        'number' => (string) ($d['number'] ?: 'Draft'),
        'subject' => (string) ($d['subject'] ?? ''),
        'body_html' => $html,
        'can_see_prices' => $canSeePrices,
    ]);
}

function json_out($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function documents_lampiran_upload()
{
    $d = load_doc(post('id', 0));
    authorize('uploadLampiran', $d);
    $u = Auth::user();

    $files = Attachment::incoming('lampiran');
    if (!$files) {
        flash_set('errors', 'Pilih minimal satu berkas lampiran.');
        redirect('documents/show', ['id' => $d['id']]);
    }

    $saved = 0;
    $errors = [];
    foreach ($files as $f) {
        try {
            Attachment::store($d, $f, $u, Attachment::KIND_LAMPIRAN);
            $saved++;
        } catch (RuntimeException $e) {
            $label = isset($f['name']) ? basename((string) $f['name']) : 'Berkas';
            $errors[] = $label . ': ' . $e->getMessage();
        } catch (Throwable $e) {
            error_log('Upload lampiran gagal: ' . (string) $e);
            $label = isset($f['name']) ? basename((string) $f['name']) : 'Berkas';
            $errors[] = $label . ': gagal disimpan karena kesalahan server.';
        }
    }

    foreach ($errors as $m) { flash_set('errors', $m); }
    if ($saved > 0) {
        flash_set('ok', $saved . ' lampiran berhasil diunggah.');
    }
    redirect('documents/show', ['id' => $d['id']]);
}

function documents_bukti_download()
{
    $att = Attachment::find(isset($_GET['id']) ? $_GET['id'] : 0);
    if (!$att) { abort(404, 'Berkas tidak ditemukan.'); }
    $d = load_doc($att['document_id']);
    authorize('downloadBukti', $d);
    $path = Attachment::path($att);
    if ($path === null) { abort(404, 'Berkas tidak ditemukan di server.'); }

    $kind = isset($att['kind']) ? Attachment::normalizeKind($att['kind']) : Attachment::KIND_BUKTI;
    $label = Attachment::labelKind($kind);
    Document::log($d['id'], Auth::user()['id'], $label . ' diunduh', $att['original_name']);

    $name = (string) $att['original_name'];
    $fallback = preg_replace('/[^\x20-\x7E]/', '_', $name);
    $fallback = str_replace(['"', '\\', "\r", "\n"], '_', $fallback);
    if ($fallback === '') { $fallback = $kind; }

    header('Content-Type: ' . ($att['mime'] ?: 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, no-store');
    header('Pragma: no-cache');
    readfile($path);
    exit;
}

/** Pratinjau berkas di browser (inline). Hanya PDF dan gambar; jenis lain tetap lewat unduh. */
function documents_bukti_preview()
{
    $att = Attachment::find(isset($_GET['id']) ? $_GET['id'] : 0);
    if (!$att) { abort(404, 'Berkas tidak ditemukan.'); }
    $d = load_doc($att['document_id']);
    authorize('downloadBukti', $d);
    if (!Attachment::previewable($att)) {
        abort(415, 'Jenis berkas ini tidak bisa dipratinjau. Silakan unduh berkasnya.');
    }
    $path = Attachment::path($att);
    if ($path === null) { abort(404, 'Berkas tidak ditemukan di server.'); }

    $kind = isset($att['kind']) ? Attachment::normalizeKind($att['kind']) : Attachment::KIND_BUKTI;
    $name = (string) $att['original_name'];
    $fallback = preg_replace('/[^\x20-\x7E]/', '_', $name);
    $fallback = str_replace(['"', '\\', "\r", "\n"], '_', $fallback);
    if ($fallback === '') { $fallback = $kind; }

    header('Content-Type: ' . $att['mime']);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    // Gambar: kunci total. PDF: viewer bawaan browser tidak jalan kalau di-sandbox, jadi tanpa CSP.
    if (strpos((string) $att['mime'], 'image/') === 0) {
        header("Content-Security-Policy: default-src 'none'; sandbox");
    }
    header('Content-Disposition: inline; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, no-store');
    header('Pragma: no-cache');
    readfile($path);
    exit;
}

function documents_bukti_delete()
{
    $att = Attachment::find(post('id', 0));
    if (!$att) { abort(404, 'Berkas tidak ditemukan.'); }
    $d = load_doc($att['document_id']);
    $kind = isset($att['kind']) ? Attachment::normalizeKind($att['kind']) : Attachment::KIND_BUKTI;

    if ($kind === Attachment::KIND_LAMPIRAN) {
        authorize('hapusLampiran', $d);
    } else {
        authorize('hapusBukti', $d);
        if ($d['status'] === 'closed' && Document::attachmentCount($d['id'], 'bukti') <= 1) {
            flash_set('errors', 'Dokumen closed harus menyisakan minimal satu bukti tanda tangan.');
            redirect('documents/show', ['id' => $d['id']]);
        }
    }

    Attachment::delete($att, Auth::user());
    flash_set('ok', Attachment::labelKind($kind) . ' dihapus.');
    redirect('documents/show', ['id' => $d['id']]);
}

/* ---------- panduan (untuk pengguna) ---------- */
function panduan_index()
{
    render('panduan', ['title' => 'Panduan']);
}

/* ---------- developer: log aktivitas ---------- */
/** Ekspresi SQL: departemen pelaku aktivitas. 0 = Developer / tanpa departemen. */
function log_dept_sql()
{
    return 'COALESCE(u.department_id, CASE WHEN u.id IS NULL THEN d.department_id END, 0)';
}
function activity_index()
{
    require_dev();
    $dsql = log_dept_sql();
    $from = 'FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id LEFT JOIN documents d ON d.id = l.document_id';

    // Rincian satu departemen (atau Developer): daftar aktivitas, dipaginasi.
    if (isset($_GET['dept']) && $_GET['dept'] !== '') {
        $deptId = (int) $_GET['dept'];
        $dept = $deptId === 0
            ? ['id' => 0, 'code' => 'DEV', 'name' => 'Developer']
            : DB::one('SELECT id, code, name FROM departments WHERE id = ?', [$deptId]);
        if (!$dept) { abort(404, 'Departemen tidak ditemukan.'); }

        $per = 20;
        $total = (int) DB::one('SELECT COUNT(*) AS c ' . $from . ' WHERE ' . $dsql . ' = ?', [$deptId])['c'];
        $page = min(page_num('page'), max(1, (int) ceil($total / $per)));
        $logs = DB::all('SELECT l.*, u.name AS user_name, d.number AS doc_number, d.id AS doc_id ' . $from
            . ' WHERE ' . $dsql . ' = ? ORDER BY l.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$deptId]);
        render('activity', [
            'title' => 'Log ' . $dept['code'],
            'mode' => 'detail',
            'dept' => $dept,
            'total' => $total,
            'logs' => $logs,
            'pager' => pager_html($total, $page, $per, 'activity', ['dept' => $deptId]),
        ]);
        return;
    }

    // Ringkasan: satu kartu per departemen + satu kartu Developer, dipaginasi.
    $depts = DB::all('SELECT id, code, name FROM departments ORDER BY code');
    $depts[] = ['id' => 0, 'code' => 'DEV', 'name' => 'Developer'];

    $stats = [];
    foreach (DB::all('SELECT ' . $dsql . ' AS dept_id, COUNT(*) AS total, MAX(l.created_at) AS last_at ' . $from . ' GROUP BY dept_id') as $r) {
        $stats[(int) $r['dept_id']] = $r;
    }

    $perCards = 6;
    $page = min(page_num('page'), max(1, (int) ceil(count($depts) / $perCards)));
    $cards = [];
    foreach (array_slice($depts, ($page - 1) * $perCards, $perCards) as $dp) {
        $id = (int) $dp['id'];
        $cards[] = [
            'dept' => $dp,
            'total' => isset($stats[$id]) ? (int) $stats[$id]['total'] : 0,
            'last_at' => isset($stats[$id]) ? $stats[$id]['last_at'] : null,
            'logs' => DB::all('SELECT l.*, u.name AS user_name, d.number AS doc_number, d.id AS doc_id ' . $from
                . ' WHERE ' . $dsql . ' = ? ORDER BY l.id DESC LIMIT 5', [$id]),
        ];
    }
    render('activity', [
        'title' => 'Log Aktivitas',
        'mode' => 'cards',
        'cards' => $cards,
        'pager' => pager_html(count($depts), $page, $perCards, 'activity', []),
    ]);
}

/* ---------- developer: kelola akun ---------- */
function users_index()
{
    require_dev();
    $per = 10;
    $total = (int) DB::one('SELECT COUNT(*) AS c FROM users')['c'];
    $page = min(page_num('page'), max(1, (int) ceil($total / $per)));
    render('users', [
        'title' => 'Pengguna',
        'users' => DB::all('SELECT u.*, d.code AS dept_code FROM users u LEFT JOIN departments d ON d.id = u.department_id ORDER BY u.role DESC, d.code, u.name LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per)),
        'totalUsers' => $total,
        'pager' => pager_html($total, $page, $per, 'users', []),
        'departments' => DB::all('SELECT * FROM departments ORDER BY code'),
    ]);
}

/** Validasi field akun yang dipakai bersama oleh tambah dan ubah. */
function validate_user_input($id = null)
{
    $errors = [];
    $name = trim((string) post('name'));
    $email = trim((string) post('email'));
    $role = (string) post('role');
    $dept = post('department_id', '');

    if ($name === '' || strlen($name) > 100) { $errors[] = 'Nama wajib diisi (maks. 100 karakter).'; }
    $validIdentity = strpos($email, '@') !== false
        ? (bool) filter_var($email, FILTER_VALIDATE_EMAIL)
        : (bool) preg_match('/^[a-zA-Z0-9._-]{2,100}$/', $email);
    if ($email === '' || strlen($email) > 190 || !$validIdentity) { $errors[] = 'Username atau email tidak valid.'; }
    else {
        $dup = DB::one('SELECT id FROM users WHERE email = ?', [$email]);
        if ($dup && ($id === null || (int) $dup['id'] !== (int) $id)) { $errors[] = 'Username atau email sudah dipakai.'; }
    }
    if (!in_array($role, ['admin', 'dev'], true)) { $errors[] = 'Peran tidak valid.'; }
    if ($role === 'admin' && $dept === '') { $errors[] = 'Departemen wajib untuk admin.'; }
    if ($dept !== '' && !DB::one('SELECT id FROM departments WHERE id = ?', [(int) $dept])) { $errors[] = 'Departemen tidak valid.'; }

    return [$errors, [
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'department_id' => $role === 'dev' ? null : ($dept === '' ? null : (int) $dept),
    ]];
}

function users_store()
{
    require_dev();
    $pass = (string) post('password');
    list($errors, $u) = validate_user_input(null);
    if (strlen($pass) < 8) { $errors[] = 'Password minimal 8 karakter.'; }
    if ($errors) { fail_back('users', [], $errors); }

    DB::run('INSERT INTO users (name, email, password, role, department_id) VALUES (?,?,?,?,?)',
        [$u['name'], $u['email'], password_hash($pass, PASSWORD_DEFAULT), $u['role'], $u['department_id']]);
    flash_set('ok', 'Pengguna dibuat.');
    redirect('users');
}

function users_update()
{
    require_dev();
    $id = (int) post('id');
    $target = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$target) { abort(404, 'Pengguna tidak ditemukan.'); }
    list($errors, $u) = validate_user_input($id);
    if ($errors) { fail_back('users', [], $errors); }

    DB::run('UPDATE users SET name = ?, email = ?, role = ?, department_id = ? WHERE id = ?',
        [$u['name'], $u['email'], $u['role'], $u['department_id'], $id]);
    flash_set('ok', 'Data pengguna diperbarui.');
    redirect('users');
}

function users_password()
{
    require_dev();
    $id = (int) post('id');
    $pass = (string) post('password');
    if (!DB::one('SELECT id FROM users WHERE id = ?', [$id])) { abort(404, 'Pengguna tidak ditemukan.'); }
    if (strlen($pass) < 8) { flash_set('errors', 'Password minimal 8 karakter.'); redirect('users'); }

    DB::run('UPDATE users SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
    flash_set('ok', 'Password pengguna direset.');
    redirect('users');
}

/* ---------- akun sendiri (ganti password) ---------- */
function akun_index()
{
    render('akun', ['title' => 'Akun saya']);
}

function akun_password()
{
    $u = Auth::user();
    $old = (string) post('password_lama');
    $baru = (string) post('password_baru');
    $ulang = (string) post('password_ulang');

    if (!password_verify($old, $u['password'])) { flash_set('errors', 'Password lama salah.'); redirect('akun'); }
    if (strlen($baru) < 8) { flash_set('errors', 'Password baru minimal 8 karakter.'); redirect('akun'); }
    if ($baru !== $ulang) { flash_set('errors', 'Ulangi password baru tidak cocok.'); redirect('akun'); }

    DB::run('UPDATE users SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
    flash_set('ok', 'Password berhasil diganti.');
    redirect('akun');
}