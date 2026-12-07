<?php
$u = Auth::user();
$c = function ($k) use ($counts) { return isset($counts[$k]) ? $counts[$k] : 0; };
$names = ['admin' => 'Dashboard Admin', 'dev' => 'Dashboard Super Admin'];
$heading = isset($names[$mode]) ? $names[$mode] : 'Dashboard';
$without = isset($tanpaBukti) ? (int) $tanpaBukti : 0;
$bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$monthLabel = $bulan[$monthNum - 1] . ' ' . $monthYear;
$statusUrl = function ($status) { return e(url('documents', ['status' => $status])); };
$cards = [
    'PO'  => ['label' => 'Purchase Order', 'short' => 'PO'],
    'PRP' => ['label' => 'Proposal', 'short' => 'Proposal'],
];
$chipLabels = ['draft' => 'Draft', 'terbit' => 'Terbit', 'closed' => 'Selesai', 'batal' => 'Batal'];
?>
<div class="page-h">
    <div>
        <h1><?= e($heading) ?></h1>
        <p class="sub"><?= $mode === 'dev' ? 'Semua departemen' : e($u['dept_name']) ?></p>
    </div>
    <div class="acts">
        <a class="btn" href="<?= e(url('panduan')) ?>"><?= icon('book') ?> Panduan</a>
        <?php if (Policy::create($u)): ?><a class="btn p" href="<?= e(url('documents/create')) ?>"><?= icon('plus') ?> Dokumen baru</a><?php endif; ?>
    </div>
</div>

<?php if ($without > 0): ?>
    <a class="dash-alert" href="<?= e(url('documents', ['status' => 'terbit', 'bukti' => 'belum'])) ?>">
        <?= icon('alert') ?>
        <span><b><?= $without ?> dokumen terbit</b> belum ada bukti tanda tangan</span>
        <span class="go">Lihat <?= icon('next') ?></span>
    </a>
<?php endif; ?>

<h2 class="dash-h">Bulan ini <span class="mut"><?= e($monthLabel) ?></span></h2>
<div class="sums">
    <?php foreach ($cards as $type => $cd):
        $m = $month[$type];
        $mainUrl = e(url('documents', ['type' => $type, 'month' => $monthKey]));
    ?>
        <div class="sum">
            <a class="sum-main" href="<?= $mainUrl ?>">
                <span class="sum-label"><?= e($cd['label']) ?></span>
                <b class="sum-num"><?= (int) $m['total'] ?></b>
                <span class="sum-sub">
                    <?php if ($m['prev'] > 0 || $m['total'] > 0): ?>Bulan lalu: <?= (int) $m['prev'] ?><?php else: ?>Belum ada bulan ini<?php endif; ?>
                </span>
                <span class="sum-go">Lihat dokumen <?= icon('next') ?></span>
            </a>
            <?php if ($m['status']): ?>
                <div class="sum-chips">
                    <?php foreach ($chipLabels as $st => $lbl): if (empty($m['status'][$st])) { continue; } ?>
                        <a class="t t-<?= e($st) ?>" href="<?= e(url('documents', ['type' => $type, 'month' => $monthKey, 'status' => $st])) ?>"><?= (int) $m['status'][$st] ?> <?= e($lbl) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="dash-h">Status dokumen <span class="mut">Semua waktu</span></h2>
<div class="kpis">
    <a class="kpi" href="<?= $statusUrl('draft') ?>"><span class="ico"><?= icon('edit') ?></span><div><b><?= $c('draft') ?></b><span>Draft</span></div></a>
    <a class="kpi <?= $c('terbit') ? 'warn' : '' ?>" href="<?= $statusUrl('terbit') ?>"><span class="ico"><?= icon('clock') ?></span><div><b><?= $c('terbit') ?></b><span>Menunggu bukti</span></div></a>
    <a class="kpi ok" href="<?= $statusUrl('closed') ?>"><span class="ico"><?= icon('check') ?></span><div><b><?= $c('closed') ?></b><span>Selesai</span></div></a>
    <a class="kpi <?= $c('batal') ? 'bad' : '' ?>" href="<?= $statusUrl('batal') ?>"><span class="ico"><?= icon('alert') ?></span><div><b><?= $c('batal') ?></b><span>Batal</span></div></a>
</div>

<?php if ($mode === 'dev' && $depts): ?>
    <h2 class="dash-h">Per departemen <span class="mut"><?= e($monthLabel) ?></span></h2>
    <div class="dgrid">
        <?php foreach ($depts as $dp): ?>
            <a class="dtile" href="<?= e(url('documents', ['dept' => $dp['id'], 'month' => $monthKey])) ?>">
                <span class="dtile-h"><span class="dcode"><?= e($dp['code']) ?></span><span class="dtile-name"><?= e($dp['name']) ?></span></span>
                <span class="dtile-nums">
                    <span><b><?= (int) $dp['po'] ?></b> PO</span>
                    <span><b><?= (int) $dp['prp'] ?></b> Proposal</span>
                </span>
                <?php if ((int) $dp['tanpa_bukti'] > 0): ?><span class="dtile-warn"><?= (int) $dp['tanpa_bukti'] ?> belum ada bukti</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>