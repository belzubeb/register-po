<?php
// Template PDF untuk PO dan Proposal. Selalu A4 potrait.
// PO memakai kop surat (public/img/kop.png). Proposal mengikuti template Excel (tetap pakai kop, 1 lembar; otomatis lanjut ke lembar 2 kalau barang banyak).
// Kolom nama di tanda tangan sengaja dikosongkan: nama dan tanda tangan diisi manual di kertas.

// ---- Data tetap (ubah di sini kalau ada perubahan) ----
$company = [
    'name'  => 'PT WOO IN',
    'lines' => ['Kawasan Industri MM2100', 'Jl. Irian Jaya Plot MM 3-1 Cikarang Barat-Bekasi', 'Telp. 021-89982683-84, Fax. 021 - 89982685'],
];

// ---- Turunan ----
$kopFile = ROOT . '/public/img/kop.png';
$kop = is_file($kopFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopFile)) : '';
$isPrint = !empty($print);   // true = cadangan cetak lewat browser (tanpa Dompdf)
$isPreview = !empty($preview); // true = pratinjau di browser + tombol cetak
$isPO = $d['type'] === 'PO';
$subtotal = Document::total($items);
$discount = Document::discountOf($d, $subtotal);
$discountType = Document::discountType($d);
$discountValue = Document::discountValue($d);
$ppnPercent = Document::ppnPercent($d);
$ppnAmount = Document::ppnAmount($d, $items);
$taxInvoice = Document::taxInvoiceNo($d);
$total = Document::grandTotal($d, $items);
$numberText = $d['number'] . ((int) $d['revision'] > 0 ? ' (Rev. ' . (int) $d['revision'] . ')' : '');
// Tanggal PO diambil dari nomor terbit (urut/tgl/bln/DEPT/tahun) supaya stabil
// walau dokumen direvisi. Fallback ke tanggal dibuat kalau belum bernomor.
$docDate = $d['created_at'];
if (!empty($d['number']) && preg_match('#^\d+/(\d{2})/(\d{2})/[A-Z0-9\-]+/(\d{4})$#', $d['number'], $dm)) {
    $ts = strtotime($dm[3] . '-' . $dm[2] . '-' . $dm[1]);
    if ($ts) { $docDate = date('Y-m-d', $ts); }
}
$blank = max(0, 14 - count($items));
$payType = isset($d['pay_type']) ? $d['pay_type'] : '';
$term = $payType === 'tempo' ? 'Term Payment : 45 Days' : ($payType === 'cash' ? 'Term Payment : Cash' : '');
$priorityLabel = ['tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah'];
$prio = isset($priorityLabel[$d['priority']]) ? $priorityLabel[$d['priority']] : $d['priority'];

// ---- Proposal: kop surat Starion PT WOOIN (public/img/kop.png) tetap dipakai. Ubah ke false kalau mau tanpa kop ----
$showKopProposal = true;
$useKop = $isPO || $showKopProposal;
$pageMargin = $useKop ? ($isPrint ? '26px 34px' : ($isPO ? '155px 34px 46px 34px' : '155px 34px 30px 34px')) : '24px 24px';

// ---- Proposal: nilai untuk template (mengikuti contoh_format_proposal.xlsx) ----
if (!$isPO) {
    $pNumLen = strlen($numberText);
    $pNumCls = $pNumLen <= 17 ? 'f1' : ($pNumLen <= 24 ? 'f2' : 'f3');   // nomor panjang: font dikecilkan supaya muat di kotak
    $pWDate = date('d-M-y', strtotime($d['created_at']));
    $pPlan = !empty($w5['when']) ? $w5['when'] : '-';
    $pRel = !empty($d['rel_name']) ? $d['rel_name'] : '-';
    $pComment = ''; // hasil approval Korea tidak dipakai lagi; kotak dibiarkan kosong
    $pSubjCls = strlen((string) $d['subject']) > 70 ? 's2' : '';
    $pOk = '&nbsp;&nbsp;'; // kolom keputusan dibiarkan kosong (diisi manual)
    $pNo = '&nbsp;&nbsp;';

    // Gambar di isi proposal: Dompdf tidak patuh max-width, jadi ukurannya dikunci di sini (maks 540 x 340 px, proporsi tetap).
    $pClampImg = function ($html) {
        if (stripos($html, '<img') === false) { return $html; }
        $maxW = 540; $maxH = 340;
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('__r');
        if (!$root) { return $html; }
        foreach (iterator_to_array($root->getElementsByTagName('img')) as $img) {
            $st = (string) $img->getAttribute('style');
            $w = 0; $h = 0;
            if (preg_match('/(?<![-\w])width\s*:\s*([\d.]+)px/i', $st, $m)) { $w = (float) $m[1]; }
            if (preg_match('/(?<![-\w])height\s*:\s*([\d.]+)px/i', $st, $m)) { $h = (float) $m[1]; }
            if (!$w && preg_match('/^\d+(\.\d+)?$/', trim($img->getAttribute('width')))) { $w = (float) $img->getAttribute('width'); }
            if (!$h && preg_match('/^\d+(\.\d+)?$/', trim($img->getAttribute('height')))) { $h = (float) $img->getAttribute('height'); }
            if (!$w || !$h) {
                $src = (string) $img->getAttribute('src');
                $commaPos = strpos($src, ',');
                if ($commaPos !== false) {
                    $payload = substr($src, $commaPos + 1);
                    $info = @getimagesizefromstring((string) base64_decode($payload));
                    if ($info && $info[0] > 0 && $info[1] > 0) {
                        if (!$w && !$h) { $w = $info[0]; $h = $info[1]; }
                        elseif (!$w) { $w = $h * $info[0] / $info[1]; }
                        else { $h = $w * $info[1] / $info[0]; }
                    }
                }
            }
            if (!$w || !$h) { continue; }
            $k = min(1, $maxW / $w, $maxH / $h);
            $w = max(1, (int) round($w * $k)); $h = max(1, (int) round($h * $k));
            $rest = trim((string) preg_replace('/(?<![-\w])(max-|min-)?(width|height)\s*:[^;]*;?/i', '', $st));
            $img->setAttribute('style', trim($rest . ' width: ' . $w . 'px; height: ' . $h . 'px;'));
            $img->removeAttribute('width');
            $img->removeAttribute('height');
        }
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $c) { $out .= $doc->saveHTML($c); }
        return $out;
    };
    $bodyHtml = $pClampImg((string) $bodyHtml);

    // What / Why / Who / When / (Where kalau diisi) / How, tiap baris diawali "- " seperti di template
    $wLabels = ['what' => 'What', 'why' => 'Why', 'who' => 'Who', 'when' => 'When'];
    if (!empty($w5['where'])) { $wLabels['where'] = 'Where'; }
    $wLabels['how'] = 'How';
    $wRows = [];
    foreach ($wLabels as $wk => $wLab) {
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', isset($w5[$wk]) ? (string) $w5[$wk] : '') as $ln) {
            $ln = trim($ln);
            if ($ln === '') { continue; }
            $ln2 = preg_replace('/^[-*•]\s+/u', '', $ln);
            if ($ln2 !== null) { $ln = $ln2; }
            $lines[] = '- ' . e($ln);
        }
        $wRows[] = ['label' => $wLab, 'html' => $lines ? implode('<br>', $lines) : '&nbsp;'];
    }
    // Disusun ke kanan: 3 kolom per baris (What | Why | Who, lalu When | Where | How)
    $wGrid = array_chunk($wRows, 3);
    $wCols = 3;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= e($d['number']) ?></title>
<style>
    /* Dompdf: kop surat berulang di setiap halaman lewat elemen fixed yang ditaruh di margin atas. */
    @page { size: A4 portrait; margin: <?= $pageMargin ?>; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #000; height: 100%; margin: 0; }
    html { height: 100%; }
    #kop { <?= $isPrint ? 'margin: 0 0 8px;' : 'position: fixed; top: -135px; left: 0; right: 0;' ?> }
    #kop img { <?= $isPrint ? 'width: 100%;' : 'width: 725px;' ?> }
    table { border-collapse: collapse; width: 100%; }
    .nb td { border: 0; padding: 1px 0; vertical-align: top; }
    .grid th, .grid td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
    .grid th { background: #f0f0f0; text-align: center; }
    .r { text-align: right; }
    .c { text-align: center; }
    .title { font-size: 20px; font-weight: bold; margin: 0 0 2px; text-align: center; letter-spacing: 1px; }
    /* Tabel barang PO: garis tegak saja, area isi dibiarkan kosong sampai bawah (mengikuti template Excel) */
    .led { border: 2px solid #000; }
    .led th { border: 1px solid #000; padding: 5px 6px; text-align: center; font-weight: bold; }
    .led td { border-left: 1px solid #000; border-right: 1px solid #000; padding: 3px 6px; vertical-align: top; height: 15px; }
    .tot td { padding: 4px 6px; font-weight: bold; }
    .tot td.box { border: 2px solid #000; }
    .sig th, .sig td { border: 1px solid #000; text-align: center; padding: 4px 3px; font-size: 9.5px; }
    .sig th { background: #f0f0f0; }
    .sig td.sp { height: 58px; }
    .sig td.nm { height: 20px; }
    .small { font-size: 8.5px; color: #333; }
    .gap { height: 10px; }
    .sect { font-weight: bold; background: #f0f0f0; border: 1px solid #000; padding: 5px 6px; margin-bottom: 6px; }
    /* Isi WYSIWYG */
    .wys { font-size: 10.5px; line-height: 1.45; word-wrap: break-word; }
    .wys p { margin: 0 0 6px; }
    .wys img { max-width: 100%; height: auto; }
    .wys table { margin: 4px 0 8px; }
    .wys table[border] td, .wys table[border] th { border: 1px solid #000; }
    .wys table[border="0"] td, .wys table[border="0"] th { border: 0; }
    .wys td, .wys th { padding: 4px 6px; vertical-align: top; }
    .wys th { background: #f0f0f0; }
    .wys ul, .wys ol { margin: 0 0 6px; padding-left: 20px; }
    .wys blockquote { margin: 0 0 6px 12px; padding-left: 8px; border-left: 2px solid #999; }
    .bar { background: #eef; padding: 8px 12px; margin-bottom: 12px; font-family: Arial, sans-serif; }
    .preview-bar { display: none; }
    @media print { .bar, .preview-bar { display: none !important; } }
    <?php if ($isPreview): ?>
    /* Pratinjau layar: tampilkan seperti kertas A4 + toolbar cetak. Tidak memengaruhi hasil cetak. */
    @media screen {
        html { background: #e9edf3; }
        body {
            background: #fff; box-sizing: border-box; margin: 16px auto; max-width: 210mm; height: auto;
            min-height: calc(100vh - 32px); padding: 52px 34px 24px;
            box-shadow: 0 2px 14px rgba(0, 0, 0, .18);
        }
        .prp-wrap { width: 100%; }
        .preview-bar {
            display: flex; align-items: center; gap: 10px; position: fixed; top: 0; left: 0; right: 0;
            height: 52px; padding: 0 16px; background: #1f2937; color: #fff; z-index: 50;
            font-family: Arial, Helvetica, sans-serif; font-size: 13px;
            box-shadow: 0 1px 6px rgba(0, 0, 0, .25);
        }
        .preview-bar .pv-title { font-weight: bold; margin-right: auto; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .preview-bar a, .preview-bar button {
            font: inherit; padding: 7px 14px; border-radius: 6px; border: 1px solid #4b5563;
            background: #374151; color: #fff; cursor: pointer; text-decoration: none; white-space: nowrap;
        }
        .preview-bar button.pv-primary { background: #2563eb; border-color: #2563eb; }
        .preview-bar a:hover, .preview-bar button:hover { filter: brightness(1.15); }
    }
    <?php endif; ?>

    /* ===== PROPOSAL: mengikuti template Excel (grid 26 kolom B..AA, A4 portrait, 1 lembar) ===== */
    /* Pembungkus setinggi area isi A4 (297mm - margin @page) supaya frame proposal mulai SETELAH kop,
       tidak menimpa kop saat dirender browser (pratinjau / cetak fallback). */
    .prp-wrap { position: relative; height: 937px; width: 100%; }
    .prp { font-family: Arial, Helvetica, sans-serif; font-size: 11.5px; color: #000; position: absolute; top: 0; bottom: 0; left: 0; right: 0; }
    .prp .frame { border: 2px solid #000; width: 100%; height: 100%; box-sizing: border-box; }
    .prp table.g { width: 100%; border-collapse: collapse; table-layout: fixed; height: 100%; }
    .prp td { padding: 0 3px; vertical-align: middle; font-size: 11.5px; line-height: 1.25; text-align: left; }
    .prp tr.sz td { padding: 0; border: 0; height: 0; font-size: 0; line-height: 0; }
    .prp tr.rh td { height: 24px; }
    .prp td.bx { border: 1px solid #000; }
    .prp td.nl { border-left: 0; }
    .prp td.nr { border-right: 0; }
    .prp td.nt { border-top: 0; }
    .prp td.nbm { border-bottom: 0; }
    .prp td.nn { border: 0; }
    .prp td.ctr { text-align: center; }
    .prp td.sg { text-align: center; font-size: 10px; }
    .prp td.f2 { font-size: 10px; }
    .prp td.f3 { font-size: 8.5px; }
    .prp td.dec { padding-left: 26px; }
    .prp .ttl { padding-left: 52px; line-height: 1.45; }
    .prp .cmt { font-size: 10px; line-height: 1.2; text-align: left; }
    .prp .subj { font-size: 14px; font-weight: bold; line-height: 1.2; text-align: center; }
    .prp .subj.s2 { font-size: 11.5px; }
    .prp tr.gap td { height: 10px; font-size: 0; line-height: 0; }
    .prp tr.gap2 td { height: 8px; font-size: 0; line-height: 0; }
    .prp td.wl { padding: 5px 0 5px 3px; vertical-align: top; }
    .prp td.wv { padding: 5px 3px 5px 0; vertical-align: top; }
    /* W5: Adaptive layout */
    .prp .w5-container { width: 100%; text-align: center; }
    /* Vertical (stacked): 2 kolom, kolom label dikunci lebarnya supaya nilai menempel setelah label */
    .prp table.w5-vert { width: 62%; margin: 0 auto; border-collapse: collapse; text-align: left; table-layout: fixed; }
    .prp table.w5-vert td { padding: 3px 5px; vertical-align: top; font-size: 11.5px; line-height: 1.2; }
    .prp table.w5-vert td.w5l { width: 55px; white-space: nowrap; font-weight: bold; }
    .prp .w5l { font-weight: bold; }
    /* Horizontal (cols): 3 columns, full width */
    .prp table.w5-horz { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .prp table.w5-horz td { width: 33.33%; padding: 5px 10px 5px 3px; vertical-align: top; font-size: 11.5px; line-height: 1.3; }
    .prp td.cls { padding-top: 4px; padding-bottom: 2px; }
    /* Blok isi proposal (What/Why/... + isi WYSIWYG) dijadikan satu grup dan diletakkan di tengah
       area antara tabel atas dan footer. Kalau isinya panjang, sel memanjang dan footer ikut turun. */
    .prp tr.content-row td.content-cell { height: middle; vertical-align: middle; padding: 0; }
    .prp .content-inset { margin-top: 14px; padding-left: 10.39%; padding-right: 9.52%; }
    .prp tr.bottom-row td { vertical-align: bottom; padding-bottom: 12px; }
    /* Tabel barang (isi editor) dibuat mirip tabel di Excel: header abu-abu tebal, garis tipis, isi rata tengah */
    .prp .wys { font-size: 11px; line-height: 1.3; word-wrap: break-word; }
    .prp .wys p { margin: 0 0 4px; }
    .prp .wys img { max-width: 100%; height: auto; }
    .prp .wys table { border-collapse: collapse; width: 100%; margin: 0 0 4px; }
    .prp .wys th, .prp .wys td { border: 1px solid #000; padding: 2px 4px; font-size: 11px; vertical-align: middle; text-align: center; line-height: 1.25; }
    .prp .wys th { background: #d9d9d9; font-weight: bold; }
    .prp .wys table[border="0"] td, .prp .wys table[border="0"] th { border: 0; }
    .prp .wys ul, .prp .wys ol { margin: 0 0 4px; padding-left: 18px; }
    .prp .wys blockquote { margin: 0 0 4px 10px; padding-left: 6px; border-left: 2px solid #999; }
</style>
</head>
<body>
<?php if ($isPreview): ?>
    <div class="preview-bar">
        <span class="pv-title">Pratinjau &mdash; <?= e($numberText) ?></span>
        <a href="<?= e(url('documents/show', ['id' => $d['id']])) ?>">Kembali</a>
        <a href="<?= e(url('documents/download', ['id' => $d['id']])) ?>">Download PDF</a>
        <button type="button" class="pv-primary" onclick="window.print()">Cetak</button>
    </div>
<?php elseif ($isPrint): ?>
    <div class="bar">Halaman siap cetak. Pilih <b>Simpan sebagai PDF</b> di dialog cetak (ukuran A4, orientasi Portrait). <button onclick="window.print()">Cetak</button></div>
    <script>window.onload = function () { window.print(); };</script>
<?php endif; ?>

<?php if ($kop && $useKop): ?><div id="kop"><img src="<?= $kop ?>" alt="PT WOOIN"></div><?php endif; ?>

<?php if ($isPO): ?>
<!-- ======================= PURCHASE ORDER ======================= -->
<p class="title">Purchase Order</p>
<div class="c"><b>PO NO. : <?= e($numberText) ?></b><br><b><?= e(date('j-M-Y', strtotime($docDate))) ?></b></div>
<div class="gap"></div><div class="gap"></div>

<table class="nb">
    <tr>
        <td width="50%">
            <b><?= e($company['name']) ?></b><br>
            <?= implode('<br>', array_map('e', $company['lines'])) ?>
        </td>
        <td width="50%">
            <b>To: <?= e($d['vendor']) ?></b>
            <?php if (!empty($d['vendor_address'])): ?><br><?= nl2br(e($d['vendor_address'])) ?><?php endif; ?>
            <?php if (!empty($d['vendor_phone'])): ?><br>Telp. <?= e($d['vendor_phone']) ?><?php endif; ?>
            <?php if (!empty($d['ref_number'])): ?><br><span class="small">Ref. proposal: <?= e($d['ref_number']) ?></span><?php endif; ?>
        </td>
    </tr>
</table>
<div class="gap"></div><div class="gap"></div>

<table class="led">
    <tr>
        <th width="6%">No</th><th>Uraian</th><th width="11%">Qty</th><th width="15%">Part Number</th>
        <th width="16%">Unit Price</th><th width="17%">Total</th>
    </tr>
    <?php foreach ($items as $k => $i): ?>
        <tr>
            <td class="c"><b><?= $k + 1 ?></b></td>
            <td><?= e($i['name']) ?></td>
            <td class="c"><?= e(num($i['qty'])) ?> <?= e($i['unit']) ?></td>
            <td class="c"><?= e(!empty($i['part_number']) ? $i['part_number'] : '-') ?></td>
            <td class="r"><?= e(rp($i['price'])) ?></td>
            <td class="r"><?= e(rp($i['qty'] * $i['price'])) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php for ($b = 0; $b < $blank; $b++): ?>
        <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
    <?php endfor; ?>
</table>

<table class="nb" style="margin-top:6px">
    <tr>
        <td width="48%">
            <b>Note :</b><br>
            <?php if ($term): ?>&nbsp;&nbsp;&nbsp;&nbsp;<?= e($term) ?><?php endif; ?>
            <?php if ($ppnPercent > 0): ?><br>&nbsp;&nbsp;&nbsp;&nbsp;PPN : <?= e(num($ppnPercent)) ?>%<?php endif; ?>
            <?php if ($taxInvoice !== ''): ?><br>&nbsp;&nbsp;&nbsp;&nbsp;Faktur Pajak : <?= e($taxInvoice) ?><?php endif; ?>
        </td>
        <td width="52%">
            <table class="tot">
                <tr><td class="box c" width="38%">Sub Total</td><td class="box r"><?= e(rp($subtotal)) ?></td></tr>
                <tr><td class="c">Discount<?= $discount > 0 && $discountType === 'percent' ? ' (' . e(num($discountValue)) . '%)' : '' ?></td><td class="r"><?= $discount > 0 ? '- ' . e(rp($discount)) : e(rp(0)) ?></td></tr>
                <?php if ($ppnAmount > 0): ?>
                    <tr><td class="c">PPN <?= e(num($ppnPercent)) ?>%</td><td class="r"><?= e(rp($ppnAmount)) ?></td></tr>
                <?php endif; ?>
                <tr><td class="c">TOTAL</td><td class="r"><?= e(rp($total)) ?></td></tr>
            </table>
        </td>
    </tr>
</table>

<div class="gap"></div><div class="gap"></div><div class="gap"></div>
<table class="sig" style="width:75%">
    <tr><th width="25%">Charged</th><th width="25%">Checked</th><th width="25%">Approved</th><th width="25%">Pres. Dir</th></tr>
    <tr><td class="sp"></td><td class="sp"></td><td class="sp"></td><td class="sp"></td></tr>
    <tr><td class="nm"></td><td class="nm"></td><td class="nm"></td><td class="nm"></td></tr>
</table>

<?php else: ?>
<!-- ======================= PROPOSAL (format mengikuti contoh_format_proposal.xlsx) ======================= -->
<div class="prp-wrap">
<div class="prp">
<div class="frame">
<table class="g">
<colgroup><col style="width:5.196%"><col style="width:5.196%"><col style="width:5.196%"><col style="width:5.196%"><col style="width:5.196%"><col style="width:5.196%"><col style="width:4.907%"><col style="width:6.783%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"><col style="width:3.174%"></colgroup>
<tr class="sz"><td style="width:5.196%"></td><td style="width:5.196%"></td><td style="width:5.196%"></td><td style="width:5.196%"></td><td style="width:5.196%"></td><td style="width:5.196%"></td><td style="width:4.907%"></td><td style="width:6.783%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td><td style="width:3.174%"></td></tr>
<tr class="rh"><td colspan="3" class="bx nl nt">Dokumen No.</td><td colspan="4" class="bx nt <?= $pNumCls ?>"><?= e($numberText) ?></td><td colspan="7" rowspan="2" class="bx nt"><div class="ttl">REPORT<br>PROPOSAL</div></td><td colspan="12" class="bx nt nr">PRIORITY SCALE : <b><?= e($prio) ?></b></td></tr>
<tr class="rh"><td colspan="3" class="bx nl">Writing Date</td><td colspan="4" class="bx"><?= e($pWDate) ?></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx"></td><td class="bx nr"></td></tr>
<tr class="rh"><td colspan="3" class="bx nl">To.</td><td colspan="5" class="bx">Management</td><td colspan="3" class="bx"></td><td colspan="3" class="bx sg">Prepared</td><td colspan="3" class="bx sg">Checked</td><td colspan="3" class="bx sg">Manager</td><td colspan="3" class="bx sg">G.Manager</td><td colspan="3" class="bx sg nr">P. Direktur</td></tr>
<tr class="rh"><td colspan="3" class="bx nl">Cc.</td><td colspan="8" class="bx"></td><td colspan="3" rowspan="3" class="bx"></td><td colspan="3" rowspan="3" class="bx"></td><td colspan="3" rowspan="3" class="bx"></td><td colspan="3" rowspan="3" class="bx"></td><td colspan="3" rowspan="3" class="bx nr"></td></tr>
<tr class="rh"><td colspan="3" class="bx nl">From</td><td colspan="8" class="bx"><?= e($d['dept_name']) ?></td></tr>
<tr class="rh"><td colspan="3" class="bx nl">Planning Date</td><td colspan="8" class="bx"><?= e($pPlan) ?></td></tr>
<tr class="rh"><td colspan="3" class="bx ctr nl">Related With</td><td colspan="2" class="bx ctr">Sign</td><td colspan="2" class="bx ctr">Date</td><td colspan="7" class="bx ctr">COMMENT NOTE</td><td colspan="12" class="bx ctr nr">DECISION TERM</td></tr>
<tr class="rh"><td colspan="3" rowspan="2" class="bx ctr nl"><?= e($pRel) ?></td><td colspan="2" rowspan="2" class="bx"></td><td colspan="2" rowspan="2" class="bx"></td><td colspan="7" rowspan="2" class="bx"><div class="cmt"><?= e($pComment) ?></div></td><td colspan="12" class="bx nr"></td></tr>
<tr class="rh"><td colspan="12" class="bx nr nbm dec">[<?= $pOk ?>]&nbsp;&nbsp;OK</td></tr>
<tr class="rh"><td colspan="3" rowspan="2" class="bx ctr nl"><b>SUBJECT</b></td><td colspan="11" rowspan="2" class="bx ctr"><div class="subj <?= $pSubjCls ?>"><?= e($d['subject']) ?></div></td><td colspan="12" class="bx nr nt nbm dec">[<?= $pNo ?>]&nbsp;&nbsp;NO</td></tr>
<tr class="rh"><td colspan="12" class="bx nr nt dec">[&nbsp;&nbsp;]&nbsp;&nbsp;POSTPONE</td></tr>
<?php
    $bodyTrCount = preg_match_all('/<tr\b/i', $bodyHtml);
    $itemRows = max(0, $bodyTrCount - 1);
    $useHorz = ($itemRows >= 5); // Threshold: 5+ item rows = horizontal
?>
<tr class="content-row"><td colspan="26" class="nn content-cell">
    <div class="w5-container">
    <?php if ($useHorz): ?>
        <table class="w5-horz">
        <?php foreach ($wGrid as $gRow): ?>
            <tr>
            <?php foreach ($gRow as $wItem): ?>
                <td><span class="w5l"><?= e($wItem['label']) ?> :</span> <?= $wItem['html'] ?></td>
            <?php endforeach; ?>
            <?php for ($wc = count($gRow); $wc < $wCols; $wc++): ?><td></td><?php endfor; ?>
            </tr>
        <?php endforeach; ?>
        </table>
    <?php else: ?>
        <table class="w5-vert">
            <colgroup><col style="width:55px"><col></colgroup>
        <?php foreach ($wRows as $wItem): ?>
            <tr><td class="w5l"><?= e($wItem['label']) ?> :</td><td><?= $wItem['html'] ?></td></tr>
        <?php endforeach; ?>
        </table>
    <?php endif; ?>
    </div>
    <div class="content-inset"><div class="wys"><?= $bodyHtml ?></div></div>
</td></tr>
<tr class="gap2"><td colspan="26" class="nn"></td></tr>
<?php if ($ppnPercent > 0 || $taxInvoice !== ''): ?>
<tr><td colspan="2" class="nn"></td><td colspan="21" class="nn" style="padding:2px 3px 6px;font-size:10px">
    <?php if ($ppnPercent > 0): ?>PPN : <?= e(num($ppnPercent)) ?>%<?php endif; ?>
    <?php if ($ppnPercent > 0 && $taxInvoice !== ''): ?>&nbsp;&nbsp;|&nbsp;&nbsp;<?php endif; ?>
    <?php if ($taxInvoice !== ''): ?>Faktur Pajak : <?= e($taxInvoice) ?><?php endif; ?>
</td><td colspan="3" class="nn"></td></tr>
<?php else: ?>
<tr><td colspan="26" class="nn" style="height:20px;font-size:0;line-height:0"></td></tr>
<?php endif; ?>
<tr class="bottom-row"><td colspan="2" class="nn"></td><td colspan="21" class="nn cls" style="padding-bottom: 20px;">Demikian Proposal ini kami sampaikan , atas perhatian dan kerjasamanya kami ucapkan terima kasih</td><td colspan="3" class="nn"></td></tr>
<tr class="gap2"><td colspan="26" class="nn"></td></tr>
</table>
</div>
</div>
</div>
<?php endif; ?>

</body>
</html>