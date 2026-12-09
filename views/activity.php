<?php
$ago = function ($ts) { return $ts ? fmt_dt($ts) : 'Belum ada aktivitas'; };
?>
<?php if ($mode === 'detail'): ?>
    <a class="back btn sm" href="<?= e(url('activity')) ?>"><?= icon('back') ?> Semua departemen</a>
    <div class="page-h">
        <div>
            <h1>Log <?= e($dept['code']) ?></h1>
            <p class="sub"><?= e($dept['name']) ?> &middot; <?= (int) $total ?> aktivitas tercatat, terbaru di atas.</p>
        </div>
        <div class="acts">
            <a class="btn sm" href="<?= e(url('documents', ['dept' => $dept['id']])) ?>"<?= (int) $dept['id'] === 0 ? ' hidden' : '' ?>><?= icon('file') ?> Lihat dokumen <?= e($dept['code']) ?></a>
        </div>
    </div>
    <section class="card flush"><div class="card-b"><?php partial('_logs', ['logs' => $logs]); ?></div></section>
    <?= $pager ?>
<?php else: ?>
    <div class="page-h"><div><h1>Log aktivitas</h1><p class="sub">Catatan tindakan tiap departemen. Hanya Super Admin yang dapat melihat halaman ini.</p></div></div>

    <div class="dgrid">
        <?php foreach ($cards as $c): $dp = $c['dept']; ?>
            <section class="card dcard">
                <div class="card-h">
                    <div class="dtitle"><span class="dcode"><?= e($dp['code']) ?></span><h2><?= e($dp['name']) ?></h2></div>
                    <span class="mut small"><?= (int) $c['total'] ?> aktivitas</span>
                </div>
                <div class="card-b">
                    <p class="mut small" style="margin:0 0 .75rem">Terakhir: <?= e($ago($c['last_at'])) ?></p>
                    <?php if ($c['logs']): ?>
                        <ol class="tl">
                            <?php foreach ($c['logs'] as $l): ?>
                                <li>
                                    <b><?= e($l['action']) ?></b>
                                    <?php if (!empty($l['doc_id'])): ?> &middot; <a class="num" href="<?= e(url('documents/show', ['id' => $l['doc_id']])) ?>"><?= e($l['doc_number'] ?: 'Draft #' . $l['doc_id']) ?></a><?php endif; ?>
                                    <?php if ($l['note']): ?><div class="mut"><?= e($l['note']) ?></div><?php endif; ?>
                                    <div class="mut small"><?= e($l['user_name'] ?: '-') ?> &middot; <?= e(fmt_dt($l['created_at'])) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <p class="mut" style="margin:0">Belum ada aktivitas.</p>
                    <?php endif; ?>
                </div>
                <div class="dfoot"><a class="btn sm" href="<?= e(url('activity', ['dept' => $dp['id']])) ?>"><?= icon('activity') ?> Lihat semua aktivitas <?= icon('next') ?></a></div>
            </section>
        <?php endforeach; ?>
    </div>
    <?= $pager ?>
<?php endif; ?>
