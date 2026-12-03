<?php
$u = Auth::user();
$c = function ($k) use ($counts) { return isset($counts[$k]) ? $counts[$k] : 0; };
$names = ['admin' => 'Dashboard Admin', 'dev' => 'Dashboard Developer'];
$heading = isset($names[$mode]) ? $names[$mode] : 'Dashboard';
$without = isset($tanpaBukti) ? (int) $tanpaBukti : 0;
?>
<div class="page-h">
    <div>
        <h1><?= e($heading) ?></h1>
        <p class="sub"><?= $mode === 'dev' ? 'Semua departemen' : e($u['dept_name']) ?></p>
    </div>
    <div class="acts">
        <?php if (Policy::create($u)): ?><a class="btn p" href="<?= e(url('documents/create')) ?>"><?= icon('plus') ?> Dokumen baru</a><?php endif; ?>
    </div>
</div>

<p class="flow-hint">Alur: <b>Draft</b> &rarr; <b>Terbit</b> (nomor dibuat, PDF dicetak &amp; ditandatangani) &rarr; unggah bukti tanda tangan &rarr; <b>Selesai</b>. <a href="<?= e(url('panduan')) ?>">Baca panduan lengkap</a></p>

<div class="kpis">
    <div class="kpi"><span class="ico"><?= icon('edit') ?></span><div><b><?= $c('draft') ?></b><span>Draft</span></div></div>
    <div class="kpi <?= $c('terbit') ? 'warn' : '' ?>"><span class="ico"><?= icon('clock') ?></span><div><b><?= $c('terbit') ?></b><span>Terbit, menunggu bukti</span></div></div>
    <div class="kpi ok"><span class="ico"><?= icon('check') ?></span><div><b><?= $c('closed') ?></b><span>Selesai</span></div></div>
    <div class="kpi <?= $c('batal') ? 'bad' : '' ?>"><span class="ico"><?= icon('alert') ?></span><div><b><?= $c('batal') ?></b><span>Batal</span></div></div>
</div>

<?php if ($without > 0): ?>
    <div class="flash err" role="status">
        <?= icon('alert') ?>
        <div><b><?= $without ?> dokumen terbit belum ada bukti tanda tangan.</b>
            <a href="<?= e(url('documents', ['status' => 'terbit', 'bukti' => 'belum'])) ?>">Lihat daftar</a>
        </div>
    </div>
<?php endif; ?>

<?php if ($mode === 'admin'): ?>
    <div class="cols">
        <section class="card flush">
            <div class="card-h"><h2>Perlu ditindak</h2><span class="mut small"><?= (int) $todoTotal ?> dokumen</span></div>
            <div class="card-b"><?php partial('documents/_table', ['docs' => $todo]); ?></div>
            <?= $todoPager ?>
        </section>
        <section class="card flush">
            <div class="card-h"><h2>Dokumen terbaru</h2><a class="small" href="<?= e(url('documents')) ?>">Lihat semua</a></div>
            <div class="card-b"><?php partial('documents/_compact', ['docs' => $recent]); ?></div>
        </section>
    </div>
<?php else: ?>
    <div class="cols">
        <section class="card flush">
            <div class="card-h"><h2>Dokumen terbaru</h2><a class="small" href="<?= e(url('documents')) ?>">Lihat semua</a></div>
            <div class="card-b"><?php partial('documents/_table', ['docs' => $recentDocs]); ?></div>
        </section>
        <section class="card flush">
            <div class="card-h"><h2>Aktivitas terbaru</h2><a class="small" href="<?= e(url('activity')) ?>">Buka log</a></div>
            <div class="card-b"><?php partial('_logs', ['logs' => $recent]); ?></div>
        </section>
    </div>
<?php endif; ?>