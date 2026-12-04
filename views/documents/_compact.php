<ul class="list">
    <?php $idx = 1; foreach ($docs as $d): ?>
        <?php $showUrl = e(url('documents/show', ['id' => $d['id']])); ?>
        <li style="cursor:pointer" onclick="window.location.href='<?= $showUrl ?>'">
            <span class="mut" style="font-weight:bold;min-width:24px;text-align:right;margin-right:8px"><?= $idx++ ?>.</span>
            <div class="grow">
                <a href="<?= $showUrl ?>" class="num"><?= e($d['number'] ?: 'Draft #' . $d['id']) ?></a>
                <span><?= e(Document::typeLabel($d)) ?> &middot; <?= e($d['vendor'] ?: $d['subject']) ?> &middot; <?= e($d['dept_code']) ?></span>
            </div>
            <span class="t t-<?= e($d['status']) ?>"><?= e(Document::statusLabel($d['status'])) ?></span>
        </li>
    <?php endforeach; ?>
    <?php if (!$docs): ?><li class="mut" style="justify-content:center;padding:2rem">Belum ada dokumen.</li><?php endif; ?>
</ul>
