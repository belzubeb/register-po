<?php
// Panduan bergaya buku: satu langkah satu kartu, mockup layar dengan angka penunjuk.
// Mockup digambar dengan HTML/CSS, jadi tidak perlu gambar dan selalu bisa disesuaikan.
$chip = function ($s, $label = null) {
    if ($label === null) { $label = $s === 'terbit' ? 'Terbit' : Document::statusLabel($s); }
    return '<span class="t t-' . e($s) . '">' . e($label) . '</span>';
};
// Beri sorotan + angka pada satu elemen mockup.
$hl = function ($n, $html, $inline = false) {
    return '<' . ($inline ? 'span' : 'div') . ' class="gb-hl' . ($inline ? ' inl' : '') . '">' . $html . '<i class="gb-m">' . (int) $n . '</i></' . ($inline ? 'span' : 'div') . '>';
};
$m = function ($n) { return '<i class="gb-m s">' . (int) $n . '</i>'; };
$steps = [
    1 => ['Login', 'Masuk dengan akun dari Super Admin'],
    2 => ['Buat dokumen baru', 'Menu di kiri, lalu pilih jenisnya'],
    3 => ['Isi dokumen', 'Lengkapi, lalu simpan sebagai draft'],
    4 => ['Terbitkan nomor', 'Draft belum bernomor. Terbitkan untuk dapat nomor'],
    5 => ['Cetak dan tanda tangan', 'Setelah Terbit, PDF sudah bisa dipakai'],
    6 => ['Unggah lampiran/bukti, lalu tutup', 'Dokumen selesai setelah ada bukti TTD (lampiran opsional)'],
];
?>
<div class="page-h noprint">
    <div>
        <h1>Panduan</h1>
        <p class="sub">Pengajuan dan Arsip dokumen PT WOOIN</p>
    </div>
    <div class="acts">
        <a class="btn p" href="<?= e(asset('files/Panduan_Register_PO.pdf')) ?>" download="Panduan_Register_PO.pdf"><?= icon('down') ?> Download PDF</a>
        <button type="button" class="btn" onclick="window.print()"><?= icon('print') ?> Cetak</button>
    </div>
</div>

<section class="gb-cover">
    <span class="gb-eyebrow">PANDUAN SINGKAT</span>
    <h2>Register<br>Proposal dan PO</h2>
    <p>Enam langkah dari login sampai dokumen selesai.</p>
    <div class="gb-pills">
        <?php foreach ($steps as $i => $s): ?><a href="#langkah-<?= $i ?>"><?= e($s[0]) ?></a><?php endforeach; ?>
    </div>
</section>

<!-- ALUR -->
<section class="gb-page">
    <div class="gb-head"><span class="gb-badge o"><?= icon('next') ?></span><div><h2>Alur dari awal sampai selesai</h2><p>6 langkah. Satu dokumen, satu jalur.</p></div></div>
    <div class="gb-flow">
        <div class="gb-fs"><b>Login</b><span>Akun admin dept</span></div>
        <div class="gb-fs b"><b>Buat draft</b><span>PO atau Proposal</span></div>
        <div class="gb-fs b"><b>Terbitkan</b><span>Nomor otomatis</span></div>
        <div class="gb-fs b"><b>Cetak dan TTD</b><span>Unduh PDF dulu</span></div>
        <div class="gb-fs b"><b>Lampiran / Bukti</b><span>Lampiran sejak Draft; bukti min. 1 untuk Selesai</span></div>
        <div class="gb-fs g"><b>Tutup</b><span>Status Selesai</span></div>
    </div>
    <div class="gb-two">
        <div class="gb-box"><span class="t t-closed">Admin departemen</span>
            <ul><li>Buat, ubah, terbitkan</li><li>Unggah lampiran/bukti, tutup</li><li>Revisi dan batalkan</li><li class="mut">Hanya dokumen departemen sendiri</li></ul></div>
        <div class="gb-box"><span class="t t-draft">Super Admin</span>
            <ul><li>Pantau semua departemen</li><li>Buka dan unduh PDF</li><li>Kelola akun, log aktivitas</li><li class="mut">Tidak bisa buat atau ubah dokumen</li></ul></div>
    </div>
    <div class="gb-note"><b>Penting</b><span>Tidak ada approval di dalam sistem. Tanda tangan dilakukan di luar, lalu buktinya diunggah. Lampiran pendukung (mis. Excel ATK) bisa diunggah sejak Draft.</span></div>
</section>

<!-- 1 LOGIN -->
<section class="gb-page" id="langkah-1">
    <div class="gb-head"><span class="gb-badge">1</span><div><h2><?= e($steps[1][0]) ?></h2><p><?= e($steps[1][1]) ?></p></div></div>
    <div class="gb-shot"><div class="gb-win">
        <div class="gb-bar"><i></i><i></i><i></i><span>register-po/login</span></div>
        <div class="gb-body gb-center">
            <div class="gb-login">
                <b class="gb-title">Register Proposal dan PO</b>
                <small>Masuk dengan akun Anda.</small>
                <label>Username / Email</label>
                <?= $hl(1, '<div class="gb-input">nama.anda</div>') ?>
                <label>Password</label>
                <?= $hl(2, '<div class="gb-input">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;<span>Lihat</span></div>') ?>
                <?= $hl(3, '<div class="gb-btn p block">Masuk</div>') ?>
            </div>
        </div>
    </div></div>
    <ol class="gb-caps">
        <li><?= $m(1) ?>Isi <b>username</b> atau email</li>
        <li><?= $m(2) ?>Isi <b>password</b></li>
        <li><?= $m(3) ?>Klik <b>Masuk</b></li>
    </ol>
    <div class="gb-note"><b>Lupa password?</b><span>Hubungi Super Admin. Ganti password sendiri lewat menu Akun saya.</span></div>
</section>

<!-- 2 BUAT DOKUMEN -->
<section class="gb-page" id="langkah-2">
    <div class="gb-head"><span class="gb-badge">2</span><div><h2><?= e($steps[2][0]) ?></h2><p><?= e($steps[2][1]) ?></p></div></div>
    <div class="gb-shot"><div class="gb-win">
        <div class="gb-bar"><i></i><i></i><i></i><span>register-po/documents</span></div>
        <div class="gb-body gb-split">
            <div class="gb-side">
                <span>Dashboard</span><span>Dokumen</span>
                <?= $hl(1, '<span class="on">+ Dokumen baru</span>') ?>
                <span>Panduan</span><span>Akun saya</span>
            </div>
            <div class="gb-main">
                <b class="gb-title">Dokumen baru</b>
                <div class="gb-row">
                    <div><label>Jenis</label><?= $hl(2, '<div class="gb-input">PO <span>&#9662;</span></div>') ?></div>
                    <div><label>Departemen terkait</label><div class="gb-input">Tidak ada <span>&#9662;</span></div></div>
                    <div><label>Prioritas</label><div class="gb-input">Sedang <span>&#9662;</span></div></div>
                </div>
            </div>
        </div>
    </div></div>
    <ol class="gb-caps">
        <li><?= $m(1) ?>Klik <b>Dokumen baru</b></li>
        <li><?= $m(2) ?>Pilih jenis: <b>PO</b> atau <b>Proposal</b></li>
    </ol>
</section>

<!-- 3 ISI DOKUMEN -->
<section class="gb-page" id="langkah-3">
    <div class="gb-head"><span class="gb-badge">3</span><div><h2><?= e($steps[3][0]) ?></h2><p><?= e($steps[3][1]) ?></p></div></div>
    <div class="gb-shot"><div class="gb-win">
        <div class="gb-bar"><i></i><i></i><i></i><span>register-po/documents/create</span></div>
        <div class="gb-body">
            <div class="gb-row">
                <div><label>Vendor</label><?= $hl(1, '<div class="gb-input">PT Sumber Makmur</div>') ?></div>
                <div><label>Cara pembayaran</label><?= $hl(2, '<div class="gb-input">Tempo <span>&#9662;</span></div>') ?></div>
            </div>
            <label>Subjek</label>
            <?= $hl(3, '<div class="gb-input">Pembelian APD Q4</div>') ?>
            <?= $hl(4, '<table class="gb-tbl"><tr><th>Barang</th><th>Qty</th><th>Harga</th></tr><tr><td>Sarung tangan</td><td>20</td><td>1.500.000</td></tr><tr><td>Helm safety</td><td>10</td><td>2.250.000</td></tr></table>') ?>
            <div class="gb-row">
                <div><label>Diskon</label><?= $hl(5, '<div class="gb-input">Rp 0</div>') ?></div>
                <div><label>PPN (%)</label><div class="gb-input">11</div></div>
                <div><label>Faktur pajak</label><div class="gb-input mut">opsional</div></div>
            </div>
            <div class="gb-acts"><?= $hl(6, '<span class="gb-btn p">Simpan draft</span>', true) ?><span class="gb-btn">Batal</span></div>
        </div>
    </div></div>
    <ol class="gb-caps two">
        <li><?= $m(1) ?>Vendor dan alamatnya</li>
        <li><?= $m(2) ?>Cash atau Tempo</li>
        <li><?= $m(3) ?>Subjek dokumen</li>
        <li><?= $m(4) ?>Barang: nama, jumlah, harga</li>
        <li><?= $m(5) ?>Diskon dan PPN (opsional)</li>
        <li><?= $m(6) ?>Klik <b>Simpan draft</b></li>
    </ol>
    <div class="gb-note"><b>Total</b><span>Subtotal dikurangi diskon, ditambah PPN. Dihitung otomatis. Untuk Proposal, tulis isi di kolom editor dan lengkapi 5W1H.</span></div>
</section>

<!-- 4 TERBITKAN -->
<section class="gb-page" id="langkah-4">
    <div class="gb-head"><span class="gb-badge">4</span><div><h2><?= e($steps[4][0]) ?></h2><p><?= e($steps[4][1]) ?></p></div></div>
    <div class="gb-shot"><div class="gb-win"><div class="gb-bar"><i></i><i></i><i></i><span>register-po/documents/show</span></div>
        <div class="gb-body">
            <div class="gb-doc"><div><b class="gb-title">Pembelian APD Q4</b> <?= $chip('draft') ?><div class="gb-sub">Nomor: belum ada</div></div>
                <div class="gb-acts"><?= $hl(1, '<span class="gb-btn p">Terbitkan</span>', true) ?><span class="gb-btn">Ubah</span><span class="gb-btn d">Hapus draft</span></div></div>
            <div class="gb-arrow">&darr;</div>
            <div class="gb-doc"><div><b class="gb-title">Pembelian APD Q4</b> <?= $chip('terbit') ?><div class="gb-sub">Nomor: <?= $hl(2, '<b>001/XII/HR/2026</b>', true) ?></div></div></div>
        </div>
    </div></div>
    <ol class="gb-caps">
        <li><?= $m(1) ?>Klik <b>Terbitkan</b></li>
        <li><?= $m(2) ?>Nomor dibuat otomatis. Status jadi <b>Terbit</b></li>
    </ol>
    <div class="gb-note"><b>Syarat</b><span>PO minimal 1 barang. Proposal harus ada isi. Draft yang belum bernomor boleh dihapus.</span></div>
</section>

<!-- 5 CETAK DAN TTD -->
<section class="gb-page" id="langkah-5">
    <div class="gb-head"><span class="gb-badge">5</span><div><h2><?= e($steps[5][0]) ?></h2><p><?= e($steps[5][1]) ?></p></div></div>
    <div class="gb-shot"><div class="gb-win"><div class="gb-bar"><i></i><i></i><i></i><span>register-po/documents/show</span></div>
        <div class="gb-body">
            <div class="gb-doc"><div><b class="gb-title">001/XII/HR/2026</b> <?= $chip('terbit') ?></div>
                <div class="gb-acts"><?= $hl(1, '<span class="gb-btn">Preview dan Cetak</span>', true) ?><?= $hl(2, '<span class="gb-btn">Download PDF</span>', true) ?></div></div>
            <div class="gb-arrow">&darr;</div>
            <div class="gb-sign"><?= $hl(3, '<span>Tanda tangan basah di kertas, lalu scan atau foto hasilnya</span>') ?></div>
        </div>
    </div></div>
    <ol class="gb-caps">
        <li><?= $m(1) ?><b>Preview dan Cetak</b>: buka tampilan A4, lalu Print</li>
        <li><?= $m(2) ?><b>Download PDF</b>: simpan sebagai berkas</li>
        <li><?= $m(3) ?>Tanda tangan di kertas, lalu scan atau foto</li>
    </ol>
</section>

<!-- 6 UNGGAH BUKTI -->
<section class="gb-page" id="langkah-6">
    <div class="gb-head"><span class="gb-badge">6</span><div><h2><?= e($steps[6][0]) ?></h2><p><?= e($steps[6][1]) ?></p></div></div>
    <div class="gb-shot"><div class="gb-win"><div class="gb-bar"><i></i><i></i><i></i><span>register-po/documents/show</span></div>
        <div class="gb-body">
            <div class="gb-split2">
                <div>
                    <b class="gb-label">Bukti tanda tangan</b>
                    <div class="gb-file"><span class="gb-th pdf">PDF</span><div><b>scan_po.pdf</b><small>1,2 MB</small></div><?= $hl(2, '<span class="gb-btn sm">Pratinjau</span>', true) ?></div>
                    <div class="gb-file"><span class="gb-th img">JPG</span><div><b>foto_ttd.jpg</b><small>840 KB</small></div><span class="gb-btn sm">Pratinjau</span></div>
                    <div class="gb-acts"><?= $hl(1, '<span class="gb-btn p">Unggah bukti</span>', true) ?></div>
                </div>
                <div><?= $hl(3, '<div class="gb-btn p block">Tutup dokumen</div>') ?></div>
            </div>
            <div class="gb-arrow">&darr;</div>
            <div class="gb-doc"><b class="gb-title">Pembelian APD Q4</b> <?= $hl(4, $chip('closed'), true) ?></div>
        </div>
    </div></div>
    <ol class="gb-caps">
        <li><?= $m(1) ?>Pilih berkas, lalu <b>Unggah bukti</b></li>
        <li><?= $m(2) ?>Klik <b>Pratinjau</b> untuk cek berkasnya</li>
        <li><?= $m(3) ?>Klik <b>Tutup dokumen</b></li>
        <li><?= $m(4) ?>Status jadi <b>Selesai</b></li>
    </ol>

    <div class="gb-shot sm"><div class="gb-win">
        <div class="gb-bar"><i></i><i></i><i></i><span>Pratinjau bukti</span></div>
        <div class="gb-prev"><div class="gb-prev-stage">scan_po.pdf</div>
            <div class="gb-prev-foot"><span>1 dari 2</span><span class="gb-btn sm">&larr; Sebelumnya</span><span class="gb-btn sm">Berikutnya &rarr;</span><span class="gb-btn sm">Tab baru</span><span class="gb-btn sm p">Unduh</span></div></div>
    </div></div>
    <p class="gb-cap">Di jendela pratinjau, geser antar berkas dengan tombol atau panah keyboard. Pratinjau hanya untuk <b>PDF dan gambar</b>; Word, Excel, dan ZIP cukup diunduh.</p>

    <div class="gb-stats">
        <div class="gb-stat"><b>10 MB</b><span>maks. per berkas</span></div>
        <div class="gb-stat"><b>10 berkas</b><span>maks. per dokumen</span></div>
        <div class="gb-stat"><b>Jenis berkas</b><span>PDF, JPG, PNG, WEBP, DOC, DOCX, XLS, XLSX, ZIP</span></div>
    </div>
</section>

<!-- DASHBOARD -->
<section class="gb-page" id="dashboard">
    <div class="gb-head"><span class="gb-badge o"><?= icon('home') ?></span><div><h2>Membaca dashboard</h2><p>Ringkasan angka. Klik kartu untuk membuka daftarnya</p></div></div>
    <div class="gb-shot"><div class="gb-win"><div class="gb-bar"><i></i><i></i><i></i><span>register-po/dashboard</span></div>
        <div class="gb-body">
            <b class="gb-label">Bulan ini <span class="mut">Desember 2026</span></b>
            <div class="gb-row">
                <?= $hl(1, '<div class="gb-sum"><small>Purchase Order</small><b>4</b><small>Bulan lalu: 6</small></div>') ?>
                <div class="gb-sum"><small>Proposal</small><b>2</b><small>Bulan lalu: 1</small></div>
            </div>
            <div class="gb-chips"><?= $hl(2, $chip('draft', '1 Draft') . ' ' . $chip('terbit', '2 Terbit') . ' ' . $chip('closed', '1 Selesai'), true) ?></div>
            <b class="gb-label">Status dokumen</b>
            <?= $hl(3, '<div class="gb-row k"><div class="gb-sum s"><b>3</b><small>Draft</small></div><div class="gb-sum s"><b>5</b><small>Menunggu bukti</small></div><div class="gb-sum s"><b>12</b><small>Selesai</small></div><div class="gb-sum s"><b>0</b><small>Batal</small></div></div>') ?>
        </div>
    </div></div>
    <ol class="gb-caps">
        <li><?= $m(1) ?>Klik kartu <b>PO</b> atau <b>Proposal</b>: daftar terbuka, sudah difilter jenis dan bulan ini</li>
        <li><?= $m(2) ?>Klik <b>chip status</b>: filter ditambah status itu</li>
        <li><?= $m(3) ?>Klik kartu status: semua dokumen dengan status itu</li>
    </ol>
    <div class="gb-note"><b>Tips</b><span>Banner kuning di dashboard muncul kalau ada dokumen Terbit yang belum ada bukti. Klik untuk langsung melihatnya.</span></div>
</section>

<!-- PERUBAHAN -->
<section class="gb-page" id="perubahan">
    <div class="gb-head"><span class="gb-badge o">!</span><div><h2>Kalau ada perubahan</h2><p>Semua wajib menyertakan alasan</p></div></div>
    <div class="gb-three">
        <div class="gb-box"><b>Revisi</b><p>Dari status Terbit. Nomor tetap, Rev. naik (Rev. 1, 2, ...). Kembali ke Draft.</p><div class="gb-mini"><?= $chip('terbit') ?> &rarr; <?= $chip('draft') ?></div></div>
        <div class="gb-box"><b>Buka kembali</b><p>Dari status Selesai. Bukti lama tetap tersimpan. Kembali ke Draft.</p><div class="gb-mini"><?= $chip('closed') ?> &rarr; <?= $chip('draft') ?></div></div>
        <div class="gb-box"><b>Batalkan</b><p>Hanya dokumen bernomor. Nomor tetap tercatat dan tidak dipakai lagi.</p><div class="gb-mini"><?= $chip('terbit') ?> &rarr; <?= $chip('batal') ?></div></div>
    </div>
    <div class="gb-note"><b>Ingat</b><span>Draft yang belum bernomor tidak dibatalkan, cukup dihapus.</span></div>
</section>

<!-- PETA STATUS -->
<section class="gb-page" id="peta">
    <div class="gb-head"><span class="gb-badge o">&bull;</span><div><h2>Peta status dokumen</h2><p>Satu halaman untuk dipegang</p></div></div>
    <div class="gb-map">
        <div class="gb-map-r"><?= $chip('draft') ?><span class="gb-lbl">Terbitkan</span><?= $chip('terbit') ?><span class="gb-lbl">Tutup</span><?= $chip('closed') ?></div>
        <div class="gb-map-r sub"><span class="gb-lbl">Revisi + alasan: Terbit &rarr; Draft</span><span class="gb-lbl">Buka kembali + alasan: Selesai &rarr; Draft</span><span class="gb-lbl">Batalkan + alasan: <?= $chip('batal') ?></span></div>
    </div>
    <div class="gb-three">
        <div class="gb-box"><?= $chip('draft') ?><p>Bisa diubah. Draft baru belum bernomor.</p></div>
        <div class="gb-box"><?= $chip('terbit') ?><p>PDF siap, menunggu bukti.</p></div>
        <div class="gb-box"><?= $chip('closed') ?><p>Bukti lengkap, arsip selesai.</p></div>
    </div>
    <div class="gb-note"><b>Format nomor</b><span><code>URUT / BULAN (romawi) / DEPT / TAHUN</code>, contoh <b>001/XII/HR/2026</b>. Urutan per departemen, per jenis, reset tiap tahun.</span></div>
</section>

<section class="card gb-faq">
    <div class="card-h"><h2>Tanya jawab</h2></div>
    <div class="card-b faq">
        <details><summary>Kenapa tombol Download PDF belum aktif?</summary><p>PDF hanya bisa diunduh saat status Terbit atau Selesai. Draft belum punya nomor.</p></details>
        <details><summary>Bisakah nomor yang sudah terbit dihapus?</summary><p>Tidak. Nomor hanya bisa dibatalkan dengan alasan, dan tetap tercatat.</p></details>
        <details><summary>Apakah nomor berubah setelah revisi?</summary><p>Tidak. Nomor tetap, hanya nomor revisi (Rev.) yang naik.</p></details>
        <details><summary>Kenapa berkas bukti saya tidak bisa dipratinjau?</summary><p>Pratinjau hanya untuk PDF dan gambar (JPG, PNG, WEBP). Berkas Word, Excel, dan ZIP cukup diunduh.</p></details>
        <details><summary>Bagaimana cara mengganti kata sandi?</summary><p>Buka menu <b>Akun saya</b> di sidebar, lalu isi kata sandi lama dan baru.</p></details>
    </div>
</section>
