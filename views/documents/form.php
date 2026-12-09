<?php
$o = $GLOBALS['__old'];
$type = isset($o['type']) ? $o['type'] : ($d ? $d['type'] : 'PO');
if (isset($o['items']) && is_array($o['items'])) {
    $rows = array_values($o['items']);
} elseif ($d) {
    $rows = array_map(function ($i) { return ['name' => $i['name'], 'qty' => num($i['qty']), 'unit' => $i['unit'], 'price' => num($i['price'])]; }, $items);
} else {
    $rows = [['name' => '', 'qty' => 1, 'unit' => 'pcs', 'price' => 0]];
}
$val = function ($k, $default = '') use ($o, $d) {
    if (isset($o[$k])) { return $o[$k]; }
    return ($d && isset($d[$k]) && $d[$k] !== null) ? $d[$k] : $default;
};
$w5d = $d ? Document::w5($d) : [];
$action = $d ? url('documents/update') : url('documents/store');
$backUrl = $d ? url('documents/show', ['id' => $d['id']]) : url('documents');
?>
<a class="back btn sm" href="<?= e($backUrl) ?>"><?= icon('back') ?> Kembali</a>
<div class="page-h">
    <div>
        <h1><?= $d ? 'Ubah ' . e(Document::displayNumber($d)) : 'Dokumen baru' ?></h1>
        <p class="sub">Nomor terbit saat dokumen diterbitkan, bukan saat draft.</p>
    </div>
</div>

<form id="doc-form" method="POST" action="<?= e($action) ?>" enctype="multipart/form-data"<?php if ($d && !empty($d['number'])): ?>
      data-confirm-title="Simpan perubahan dokumen?"
      data-confirm-message="Dokumen sudah bernomor. Perubahan akan disimpan dan tercatat di log."
      data-confirm-ok="Ya, simpan perubahan"
      data-confirm-tone="primary"<?php endif; ?>>
    <?= csrf_field() ?>
    <?php if ($d): ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><?php endif; ?>

    <div class="cols wide">
        <div>
            <section class="card">
                <div class="card-h"><h2>Informasi dokumen</h2></div>
                <div class="card-b">
                    <div class="g">
                        <div>
                            <label for="type">Jenis</label>
                            <?php if ($d): ?>
                                <input value="<?= e(Document::typeLabel($d)) ?>" disabled>
                            <?php else: ?>
                                <select id="type" name="type" onchange="toggleType()">
                                    <option value="PO"<?= sel($type === 'PO') ?>>PO</option>
                                    <option value="PRP"<?= sel($type === 'PRP') ?>>Proposal</option>
                                </select>
                                <div class="hint" id="type-hint"></div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="related_department_id">Departemen terkait <span class="opt">(opsional)</span></label>
                            <?php if ($d && !empty($d['number'])): ?>
                                <input id="related_department_id" value="<?= e(!empty($d['rel_code']) ? $d['rel_code'] . ' - ' . $d['rel_name'] : '- (dept sendiri)') ?>" disabled>
                                <div class="hint">Terkunci karena nomor dokumen sudah terbit.</div>
                            <?php else: ?>
                                <select id="related_department_id" name="related_department_id">
                                    <option value="">Tidak ada (hanya departemen saya)</option>
                                    <?php foreach ($departments as $dp): ?>
                                        <option value="<?= (int) $dp['id'] ?>"<?= sel((string) $val('related_department_id') === (string) $dp['id']) ?>><?= e($dp['code']) ?> - <?= e($dp['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= ferr_msg('related_department_id') ?>
                                <div class="hint">Isi jika dokumen ini juga melibatkan departemen lain.</div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="priority">Prioritas</label>
                            <select id="priority" name="priority">
                                <?php foreach (['tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'] as $k => $lab): ?>
                                    <option value="<?= $k ?>"<?= sel($val('priority', 'sedang') === $k) ?>><?= $lab ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="g po-only">
                        <div>
                            <label for="vendor">Vendor <span class="req" aria-hidden="true">*</span><span class="sr">(wajib)</span></label>
                            <input id="vendor" name="vendor" value="<?= e($val('vendor')) ?>" list="vendor-list" autocomplete="off"<?= ferr_attr('vendor') ?>>
                            <datalist id="vendor-list">
                                <?php foreach ($vendors as $v): ?><option value="<?= e($v['vendor']) ?>"></option><?php endforeach; ?>
                            </datalist>
                            <div class="hint">Ketik atau pilih vendor yang pernah dipakai; alamat terisi otomatis.</div>
                            <?= ferr_msg('vendor') ?>
                            <label for="vendor_address" style="margin-top:.6rem">Alamat vendor</label>
                            <textarea id="vendor_address" name="vendor_address" rows="3" maxlength="500" placeholder="Alamat lengkap vendor (tampil di bawah nama vendor pada PO)"<?= ferr_attr('vendor_address') ?>><?= e($val('vendor_address')) ?></textarea>
                            <?= ferr_msg('vendor_address') ?>
                            <div class="hint" id="vendor-note" hidden>Alamat diisi otomatis dari PO sebelumnya. Ubah jika alamat vendor berubah; PO berikutnya akan memakai alamat terbaru.</div>
                        </div>
                        <div>
                            <label for="pay_type">Cara pembayaran <span class="opt">(opsional)</span></label>
                            <select id="pay_type" name="pay_type">
                                <option value="">-</option>
                                <option value="cash"<?= sel($val('pay_type') === 'cash') ?>>Cash</option>
                                <option value="tempo"<?= sel($val('pay_type') === 'tempo') ?>>Tempo</option>
                            </select>
                        </div>
                        <div>
                            <label for="ref_document_id">Rujukan proposal <span class="opt">(opsional)</span></label>
                            <select id="ref_document_id" name="ref_document_id" data-url="<?= e(url('documents/ref-body', ['id' => '__ID__'])) ?>">
                                <option value="">Tanpa proposal</option>
                                <?php foreach ($proposals as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"<?= sel((string) $val('ref_document_id') === (string) $p['id']) ?>><?= e($p['number']) ?> - <?= e($p['subject']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="hint">Jika dipilih, daftar barang PO terisi otomatis dari tabel proposal.</div>
                        </div>
                    </div>

                    <div class="g prp-only">
                        <div><label for="subject">Subjek <span class="req" aria-hidden="true">*</span><span class="sr">(wajib)</span></label><input id="subject" name="subject" value="<?= e($val('subject')) ?>"<?= ferr_attr('subject') ?>><?= ferr_msg('subject') ?></div>
                    </div>

                    <div class="g">
                        <div>
                            <label for="ppn_percent">PPN <span class="opt">(opsional)</span></label>
                            <div style="display:flex;align-items:center;gap:.4rem">
                                <input id="ppn_percent" name="ppn_percent" type="number" step="any" min="0" max="100" value="<?= e(num($val('ppn_percent', 0))) ?>" aria-label="PPN persen"<?= ferr_attr('ppn_percent') ?>>
                                <span class="mut">%</span>
                            </div>
                            <?= ferr_msg('ppn_percent') ?>
                            <div class="hint">Isi 0 atau kosongkan kalau tanpa PPN.</div>
                        </div>
                        <div>
                            <label for="tax_invoice_no">Faktur pajak <span class="opt">(opsional)</span></label>
                            <input id="tax_invoice_no" name="tax_invoice_no" value="<?= e($val('tax_invoice_no')) ?>" maxlength="60"<?= ferr_attr('tax_invoice_no') ?>>
                            <?= ferr_msg('tax_invoice_no') ?>
                            <div class="hint">Nomor faktur pajak (mis. 010.001-26.00000001). Boleh diisi bersamaan dengan PPN.</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card po-only">
                <div class="card-h">
                    <h2>Barang</h2>
                    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                        <button type="button" class="btn sm" id="btn-pull-proposal" hidden>Tarik ulang dari proposal</button>
                    </div>
                </div>
                <div class="card-b">
                    <div id="po-pull-status" class="flash ok" hidden role="status" style="margin-bottom:.75rem"></div>
                    <div class="it head" aria-hidden="true"><span class="it-no">No</span><span>Nama barang</span><span>Qty</span><span>Satuan</span><span>Harga satuan</span><span></span></div>
                    <div id="items">
                        <?php foreach ($rows as $i => $it): ?>
                            <div class="it">
                                <span class="it-no num"><?= $i + 1 ?></span>
                                <input name="items[<?= $i ?>][name]" value="<?= e(isset($it['name']) ? $it['name'] : '') ?>" placeholder="Nama barang" aria-label="Nama barang">
                                <input name="items[<?= $i ?>][qty]" type="number" step="any" min="0" value="<?= e(isset($it['qty']) ? $it['qty'] : 1) ?>" aria-label="Qty">
                                <input name="items[<?= $i ?>][unit]" value="<?= e(isset($it['unit']) ? $it['unit'] : 'pcs') ?>" aria-label="Satuan">
                                <input name="items[<?= $i ?>][price]" type="text" inputmode="numeric" class="money" value="<?= e(isset($it['price']) ? $it['price'] : 0) ?>" aria-label="Harga satuan" placeholder="0">
                                <button type="button" class="btn remove-item" aria-label="Hapus baris">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn sm" onclick="addItem()"><?= icon('plus') ?> Tambah barang</button>
                    <div style="margin-top:1rem;max-width:22rem">
                        <label for="discount">Diskon <span class="opt">(opsional)</span></label>
                        <div style="display:flex;gap:.5rem;align-items:center">
                            <select id="discount_type" name="discount_type" aria-label="Tipe diskon" style="max-width:7rem">
                                <option value="amount"<?= sel($val('discount_type', 'amount') === 'amount') ?>>Rp</option>
                                <option value="percent"<?= sel($val('discount_type', 'amount') === 'percent') ?>>%</option>
                            </select>
                            <input id="discount" name="discount" type="text" inputmode="decimal" value="<?= e(num($val('discount', 0))) ?>" aria-label="Nilai diskon" placeholder="0"<?= ferr_attr('discount') ?>>
                        </div>
                        <?= ferr_msg('discount') ?>
                        <div class="hint">Pilih Rp untuk potongan langsung, atau % dari subtotal. Kosongkan/0 kalau tidak ada.</div>
                    </div>
                </div>
            </section>

            <section class="card prp-only">
                <div class="card-h">
                    <h2>Barang proposal <span class="req" aria-hidden="true">*</span></h2>
                    <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                        <a class="btn sm" href="<?= e(asset('templates/template-barang.xlsx')) ?>" download><?= icon('down') ?> Template xlsx</a>
                        <button type="button" class="btn sm p" id="btn-prp-xlsx">Impor dari template xlsx</button>
                        <input type="file" id="prp-xlsx-file" accept=".xlsx" data-url="<?= e(url('documents/xlsx-preview')) ?>" hidden>
                    </div>
                </div>
                <div class="card-b">
                    <p class="hint" style="margin:0 0 .6rem">Tulis bebas sepanjang yang dibutuhkan: teks, tabel, daftar, dan gambar (tempel, seret, atau tombol gambar). Atau gunakan tombol <b>Impor dari template xlsx</b> untuk menyisipkan tabel dari Excel.</p>
                    <textarea id="body" name="body" rows="14"><?= e($val('body', $bodyHtml)) ?></textarea>
                    <?= ferr_msg('body') ?>
                </div>
            </section>

            <section class="card prp-only">
                <div class="card-h"><h2>5W1H</h2></div>
                <div class="card-b">
                    <div class="g">
                        <?php foreach (['what' => 'What: apa yang diajukan', 'why' => 'Why: alasan atau kebutuhan', 'who' => 'Who: peminta dan pemakai', 'when' => 'When: kapan dibutuhkan', 'where' => 'Where: dipakai atau dikirim ke mana', 'how' => 'How: cara pengadaan'] as $k => $lab):
                            $v = isset($o['w5'][$k]) ? $o['w5'][$k] : (isset($w5d[$k]) ? $w5d[$k] : ''); ?>
                            <div><label for="w5_<?= $k ?>"><?= e($lab) ?></label><textarea id="w5_<?= $k ?>" name="w5[<?= $k ?>]"><?= e($v) ?></textarea></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </div>

        <aside>
            <section class="card sticky">
                <div class="card-h"><h2>Ringkasan</h2></div>
                <div class="card-b stack">
                    <div class="po-only">
                        <p class="mut small" style="margin:0">Rincian biaya dihitung otomatis dari daftar barang.</p>
                        <div class="sum-rows" id="po-summary">
                            <div class="sum-row"><span>Jumlah item</span><strong id="sum-items">0 item</strong></div>
                            <div class="sum-row"><span>Total qty</span><strong id="sum-qty">0</strong></div>
                            <div class="sum-row"><span>Subtotal</span><strong id="sum-subtotal">Rp 0</strong></div>
                            <div class="sum-row" id="sum-discount-row"><span id="sum-discount-label">Diskon</span><strong id="sum-discount">Rp 0</strong></div>
                            <div class="sum-row"><span>Setelah diskon</span><strong id="sum-after">Rp 0</strong></div>
                            <div class="sum-row" id="sum-ppn-row"><span id="sum-ppn-label">PPN</span><strong id="sum-ppn">Rp 0</strong></div>
                            <div class="sum-row total-row"><span>Total akhir</span><strong id="total">Rp 0</strong></div>
                        </div>
                    </div>
                    <p class="hint" style="margin:0"><span class="req" aria-hidden="true">*</span> wajib diisi. Simpan dulu sebagai draft; nomor baru dibuat saat Anda klik <b>Terbitkan</b> di halaman detail.</p>
                    <div class="form-actions">
                        <button type="submit" class="btn p"><?= $d && $d['number'] ? 'Simpan perubahan' : 'Simpan draft' ?></button>
                        <a class="btn" href="<?= e($backUrl) ?>">Batal</a>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</form>

<script>
    var n = <?= count($rows) ?>;
    window.__setItemsN = function(v){ n = v; };
    window.__getItemsN = function(){ return n; };
    function idr(v) { return 'Rp ' + Math.round(v).toLocaleString('id-ID'); }
    /* ---- Format ribuan otomatis untuk input uang (harga, diskon Rp) ---- */
    function onlyDigits(v) { return String(v == null ? '' : v).replace(/\D/g, ''); }
    function fmtMoney(v) {
        var d = onlyDigits(v);
        return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function attachMoney(el) {
        if (!el || el.dataset.moneyReady === '1') { return; }
        el.dataset.moneyReady = '1';
        el.value = fmtMoney(el.value);
        el.addEventListener('input', function () {
            var before = onlyDigits(this.value.slice(0, this.selectionStart)).length;
            this.value = fmtMoney(this.value);
            var pos = 0, seen = 0;
            while (pos < this.value.length && seen < before) {
                if (/\d/.test(this.value.charAt(pos))) { seen++; }
                pos++;
            }
            try { this.setSelectionRange(pos, pos); } catch (e) {}
        });
    }
    function numValue(v) { var x = parseFloat(String(v == null ? '' : v).replace(',', '.')); return isNaN(x) ? 0 : x; }
    function moneyValue(el) { return el ? (parseFloat(onlyDigits(el.value)) || 0) : 0; }
    function setText(id, value) { var el = document.getElementById(id); if (el) { el.textContent = value; } }
    function fmtQty(v) {
        var n = Number(v);
        if (!isFinite(n)) { return '0'; }
        return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
    }
    function recalc() {
        var s = 0, itemCount = 0, qtyTotal = 0;
        document.querySelectorAll('#items .it').forEach(function (r) {
            var nameEl = r.querySelector('[name$="[name]"]');
            var qEl = r.querySelector('[name$="[qty]"]');
            var pEl = r.querySelector('[name$="[price]"]');
            if (!qEl || !pEl) { return; }
            var q = numValue(qEl.value);
            var p = moneyValue(pEl);
            var name = nameEl ? String(nameEl.value || '').trim() : '';
            var filled = name !== '' || q !== 0 || p !== 0 || String(qEl.value || '').trim() !== '' || String(pEl.value || '').trim() !== '';
            if (filled) { itemCount++; }
            if (q > 0) { qtyTotal += q; }
            s += q * p;
        });
        var dc = document.getElementById('discount');
        var dt = document.getElementById('discount_type');
        var isPercent = dt && dt.value === 'percent';
        var discVal = isPercent ? numValue(dc ? dc.value : 0) : moneyValue(dc);
        var disc = isPercent ? (s * discVal / 100) : discVal;
        if (disc > s) { disc = s; }
        var ppnEl = document.getElementById('ppn_percent');
        var ppnP = ppnEl ? numValue(ppnEl.value) : 0;
        var after = Math.max(0, s - disc);
        var ppn = after * ppnP / 100;

        setText('sum-items', itemCount + ' item');
        setText('sum-qty', fmtQty(qtyTotal));
        setText('sum-subtotal', idr(s));
        setText('sum-discount-label', isPercent ? ('Diskon (' + fmtQty(discVal) + '%)') : 'Diskon');
        setText('sum-discount', disc > 0 ? ('- ' + idr(disc)) : idr(0));
        var discRow = document.getElementById('sum-discount-row');
        if (discRow) { discRow.style.opacity = disc > 0 ? '1' : '.75'; }
        setText('sum-after', idr(after));
        setText('sum-ppn-label', ppnP > 0 ? ('PPN (' + fmtQty(ppnP) + '%)') : 'PPN');
        setText('sum-ppn', ppn > 0 ? idr(ppn) : idr(0));
        var ppnRow = document.getElementById('sum-ppn-row');
        if (ppnRow) { ppnRow.style.opacity = ppn > 0 ? '1' : '.75'; }
        setText('total', idr(after + ppn));
    }
    function syncDiscountFormat() {
        var dc = document.getElementById('discount');
        var dt = document.getElementById('discount_type');
        if (!dc || !dt) { return; }
        if (dt.value === 'amount') {
            dc.value = fmtMoney(dc.value);
            dc.setAttribute('inputmode', 'numeric');
        } else {
            // Mode persen: pakai angka polos. Kalau nilai lama (Rp) > 100, kosongkan.
            var raw = numValue(dc.value);
            dc.value = raw > 100 ? '' : (raw ? String(raw).replace('.', ',') : '');
            dc.setAttribute('inputmode', 'decimal');
        }
        dt.dataset.prevType = dt.value;
    }
    document.querySelectorAll('.money').forEach(attachMoney);
    syncDiscountFormat();
    function renumberItems() {
        document.querySelectorAll('#items .it').forEach(function (row, idx) {
            var noEl = row.querySelector('.it-no');
            if (noEl) { noEl.textContent = idx + 1; }
        });
    }
    window.__renumberItems = renumberItems;
    function addItem() {
        var row = document.createElement('div');
        row.className = 'it';
        row.innerHTML = '<span class="it-no num"></span>' +
            '<input name="items[' + n + '][name]" placeholder="Nama barang" aria-label="Nama barang">' +
            '<input name="items[' + n + '][qty]" type="number" step="any" min="0" value="1" aria-label="Qty">' +
            '<input name="items[' + n + '][unit]" value="pcs" aria-label="Satuan">' +
            '<input name="items[' + n + '][price]" type="text" inputmode="numeric" class="money" value="0" aria-label="Harga satuan" placeholder="0">' +
            '<button type="button" class="btn remove-item" aria-label="Hapus baris">&times;</button>';
        document.getElementById('items').appendChild(row);
        attachMoney(row.querySelector('.money'));
        n++;
        window.__lastN = n;
        renumberItems();
        recalc();
    }

    /* ---- Vendor tersimpan: isi otomatis alamat dari PO sebelumnya ---- */
    var savedVendors = <?= json_encode(array_map(function ($v) { return ['n' => $v['vendor'], 'a' => (string) $v['vendor_address']]; }, $vendors), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    (function () {
        var vi = document.getElementById('vendor'), ai = document.getElementById('vendor_address'), note = document.getElementById('vendor-note');
        if (!vi || !ai) { return; }
        var map = {};
        savedVendors.forEach(function (v) { map[v.n.trim().toLowerCase()] = v; });
        var auto = false;
        function sync(canon) {
            var m = map[vi.value.trim().toLowerCase()];
            if (m) {
                if (canon) { vi.value = m.n; }
                if (m.a && (ai.value.trim() === '' || auto)) { ai.value = m.a; auto = true; note.hidden = false; }
            } else if (auto) {
                ai.value = ''; auto = false; note.hidden = true;
            }
        }
        vi.addEventListener('input', function () { sync(false); });
        vi.addEventListener('change', function () { sync(true); });
        ai.addEventListener('input', function () { auto = false; note.hidden = true; });
    })();

    function toggleType() {
        var el = document.getElementById('type');
        var t = el ? el.value : <?= json_encode($type) ?>;
        var th = document.getElementById('type-hint');
        if (th) { th.textContent = t === 'PO' ? 'PO (Purchase Order): pesanan pembelian ke vendor, lengkap dengan daftar barang dan harga.' : 'Proposal: pengajuan atau permintaan sebelum membeli. Bisa dijadikan rujukan saat membuat PO.'; }
        document.querySelectorAll('.po-only').forEach(function (e) { e.style.display = t === 'PO' ? '' : 'none'; });
        document.querySelectorAll('.prp-only').forEach(function (e) { e.style.display = t === 'PRP' ? '' : 'none'; });
        if (t === 'PRP') { ensureEditor(); }
    }

    /* ---- Editor WYSIWYG (TinyMCE lokal, tanpa internet) ---- */
    var editorStarted = false;
    function editorMissing() {
        var ta = document.getElementById('body');
        if (!ta || document.getElementById('editor-warn')) { return; }
        var m = document.createElement('div');
        m.id = 'editor-warn'; m.className = 'flash err'; m.setAttribute('role', 'alert');
        m.textContent = 'Editor WYSIWYG gagal dimuat: file ' + <?= json_encode(asset('vendor/tinymce/tinymce.min.js')) ?> + ' tidak ditemukan. Salin folder public/vendor/tinymce dari paket ke server, lalu muat ulang (Ctrl+F5).';
        ta.parentNode.insertBefore(m, ta);
    }
    // Kecilkan gambar besar supaya dokumen tidak berat; hasilnya data URI (ikut tersimpan di dokumen dan PDF).
    function imageToDataUrl(blob) {
        return new Promise(function (resolve, reject) {
            var fr = new FileReader();
            fr.onerror = function () { reject('Gambar tidak bisa dibaca.'); };
            fr.onload = function () {
                if (blob.size < 300 * 1024 || blob.type === 'image/gif') { resolve(fr.result); return; }
                var img = new Image();
                img.onerror = function () { resolve(fr.result); };
                img.onload = function () {
                    var max = 1400, w = img.width, h = img.height;
                    if (w > max) { h = Math.round(h * max / w); w = max; }
                    var c = document.createElement('canvas');
                    c.width = w; c.height = h;
                    var ctx = c.getContext('2d');
                    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    resolve(c.toDataURL('image/jpeg', 0.85));
                };
                img.src = fr.result;
            };
            fr.readAsDataURL(blob);
        });
    }
    function ensureEditor() {
        if (editorStarted || typeof tinymce === 'undefined') { return; }
        editorStarted = true;
        tinymce.init({
            selector: '#body',
            base_url: <?= json_encode(asset('vendor/tinymce')) ?>,
            suffix: '.min',
            language: 'id',
            license_key: 'gpl',
            height: 520,
            menubar: 'edit insert format table',
            plugins: 'advlist lists table image link code fullscreen',
            toolbar_mode: 'wrap',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol | tablemergecells tablesplitcells | image imgs imgm imgl imgf | link | removeformat | fullscreen code',
            table_toolbar: 'tableprops tabledelete | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol | tablemergecells tablesplitcells',
            branding: false,
            promotion: false,
            statusbar: true,
            resize: true,
            object_resizing: true,
            resize_img_proportional: true,
            image_dimensions: true,
            // Tombol ukuran gambar & handler drop/paste
            setup: function (ed) {
                [['imgs', 'Gambar kecil', 'S', 160], ['imgm', 'Gambar sedang', 'M', 320], ['imgl', 'Gambar besar', 'L', 480], ['imgf', 'Gambar lebar penuh', 'Penuh', 560]].forEach(function (b) {
                    ed.ui.registry.addButton(b[0], {
                        text: b[2], tooltip: b[1] + ' (klik gambarnya dulu)',
                        onAction: function () {
                            var n = ed.selection.getNode();
                            if (!n || n.nodeName !== 'IMG') {
                                ed.notificationManager.open({ text: 'Klik gambarnya dulu, baru pilih ukuran.', type: 'info', timeout: 2500 });
                                return;
                            }
                            ed.undoManager.transact(function () {
                                ed.dom.setAttrib(n, 'width', null);
                                ed.dom.setAttrib(n, 'height', null);
                                ed.dom.setStyles(n, { width: b[3] + 'px', height: 'auto' });
                            });
                            ed.nodeChanged();
                        }
                    });
                });
                ed.on('drop', function(e) {
                    var dataTransfer = e.dataTransfer;
                    if (dataTransfer && dataTransfer.files && dataTransfer.files.length > 0) {
                        e.preventDefault();
                        Array.from(dataTransfer.files).forEach(function(file) {
                            if (file.type.indexOf('image/') !== -1) {
                                imageToDataUrl(file).then(function(dataUrl) {
                                    ed.insertContent(ed.dom.createHTML('img', {
                                        src: dataUrl,
                                        alt: file.name || '',
                                        style: 'max-width:100%;height:auto;'
                                    }));
                                });
                            }
                        });
                    }
                });
            },
            browser_spellcheck: true,
            convert_urls: false,
            relative_urls: false,
            paste_data_images: true,
            automatic_uploads: true,
            images_file_types: 'jpg,jpeg,png,gif,webp',
            images_upload_handler: function (blobInfo) { return imageToDataUrl(blobInfo.blob()); },
            file_picker_types: 'image',
            file_picker_callback: function (cb) {
                var inp = document.createElement('input');
                inp.type = 'file'; inp.accept = 'image/png,image/jpeg,image/gif,image/webp';
                inp.onchange = function () {
                    if (!inp.files[0]) { return; }
                    imageToDataUrl(inp.files[0]).then(function (u) { cb(u, { alt: inp.files[0].name }); });
                };
                inp.click();
            },
            table_default_attributes: { border: '1' },
            table_default_styles: { 'border-collapse': 'collapse', width: '100%' },
            content_style: 'body{font-family:Arial,sans-serif;font-size:14px} img{max-width:100%;height:auto} td,th{padding:4px 6px}'
        });
    }
    document.getElementById('items').addEventListener('click', function (e) {
        var btn = e.target.closest('.remove-item');
        if (!btn) { return; }
        var row = btn.closest('.it');
        if (!row) { return; }
        var nameInput = row.querySelector('[name$="[name]"]');
        var priceInput = row.querySelector('[name$="[price]"]');
        var itemName = nameInput ? nameInput.value.trim() : '';
        var itemPrice = priceInput ? (parseFloat(priceInput.value) || 0) : 0;
        if (!itemName && itemPrice === 0) {
            row.remove();
            renumberItems();
            recalc();
            return;
        }
        window.appConfirm({
            title: 'Hapus baris barang?',
            message: itemName ? 'Baris "' + itemName + '" akan dihapus dari daftar barang.' : 'Baris barang ini akan dihapus dari daftar.',
            okText: 'Ya, hapus',
            tone: 'danger'
        }).then(function (ok) {
            if (ok) {
                row.remove();
                renumberItems();
                recalc();
            }
        });
    });
    document.getElementById('items').addEventListener('input', recalc);
    document.getElementById('discount').addEventListener('input', function () {
        var dt = document.getElementById('discount_type');
        if (dt && dt.value === 'amount') { this.value = fmtMoney(this.value); }
        recalc();
    });
    document.getElementById('discount_type').addEventListener('change', function () {
        syncDiscountFormat();
        recalc();
    });
    document.getElementById('ppn_percent').addEventListener('input', recalc);
    // Kirim angka mentah (tanpa titik ribuan) supaya server menerima nilai numerik.
    document.getElementById('doc-form').addEventListener('submit', function () {
        if (window.tinymce) { window.tinymce.triggerSave(); }
        document.querySelectorAll('.money').forEach(function (el) { el.value = onlyDigits(el.value); });
        var dt = document.getElementById('discount_type');
        var dc = document.getElementById('discount');
        if (dc) {
            dc.value = (dt && dt.value === 'percent') ? String(dc.value).replace(',', '.') : onlyDigits(dc.value);
        }
    });
    toggleType();
    recalc();
</script>
<dialog id="xlsx-preview-dialog" class="modal modal-xl" aria-labelledby="xlsx-preview-title" closedby="any">
    <div class="modal-h">
        <h1 id="xlsx-preview-title">Pratinjau impor barang dari Excel</h1>
        <button type="button" class="modal-x" command="close" commandfor="xlsx-preview-dialog" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-b stack">
        <p class="mut small" id="xlsx-preview-summary" style="margin:0"></p>
        <div id="xlsx-preview-errors" class="flash err" hidden role="alert" style="margin:0"></div>
        <div id="xlsx-preview-table-wrap" class="table-scroll" tabindex="0" role="region" aria-label="Pratinjau tabel barang"></div>
    </div>
    <div class="modal-f">
        <button type="button" class="btn" command="close" commandfor="xlsx-preview-dialog">Batal</button>
        <button type="button" class="btn p" id="xlsx-preview-insert">Sisipkan ke editor</button>
    </div>
</dialog>

<dialog id="po-map-dialog" class="modal modal-xl" aria-labelledby="po-map-title" closedby="any">
    <div class="modal-h">
        <h1 id="po-map-title">Petakan kolom tabel proposal</h1>
        <button type="button" class="modal-x" command="close" commandfor="po-map-dialog" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-b stack">
        <div id="po-map-table-wrap" hidden>
            <label for="po-map-table">Pilih tabel dari proposal</label>
            <select id="po-map-table"></select>
        </div>
        <p class="mut small" id="po-map-info" style="margin:0"></p>
        <div id="po-map-warn" class="flash err" hidden role="alert" style="margin:0"></div>
        <div id="po-map-preview-wrap" class="table-scroll" tabindex="0" role="region" aria-label="Pratinjau dan pemetaan kolom proposal"></div>
    </div>
    <div class="modal-f">
        <div id="po-map-mode-wrap" class="po-map-mode" hidden>
            <label><input type="radio" name="po_apply_mode" value="replace" checked> Ganti daftar barang</label>
            <label><input type="radio" name="po_apply_mode" value="append"> Tambahkan ke bawah</label>
        </div>
        <button type="button" class="btn" command="close" commandfor="po-map-dialog">Batal</button>
        <button type="button" class="btn p" id="po-map-apply">Terapkan</button>
    </div>
</dialog>

<dialog id="po-mode-dialog" class="modal" aria-labelledby="po-mode-title" closedby="any">
    <div class="modal-h">
        <h1 id="po-mode-title">Isi barang dari proposal</h1>
        <button type="button" class="modal-x" command="close" commandfor="po-mode-dialog" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-b">
        <p class="modal-msg" id="po-mode-msg"></p>
    </div>
    <div class="modal-f">
        <button type="button" class="btn" command="close" commandfor="po-mode-dialog" autofocus>Batal</button>
        <button type="button" class="btn" id="po-mode-append">Tambahkan ke bawah</button>
        <button type="button" class="btn p" id="po-mode-replace">Ganti semua</button>
    </div>
</dialog>

<script src="<?= e(asset('vendor/tinymce/tinymce.min.js')) ?>" onerror="editorMissing()"></script>
<script src="<?= e(asset_v('js/proposal-xlsx.js')) ?>"></script>
<script src="<?= e(asset_v('js/po-proposal-pull.js')) ?>"></script>
<script>toggleType();</script>