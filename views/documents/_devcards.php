<?php /* Kartu dokumen per departemen (Developer). $cards, $filters */ ?>
<?php foreach ($cards as $c): $dp = $c['dept']; ?>
    <section class="card dcard">
        <div class="card-h">
            <div class="dtitle"><span class="dcode"><?= e($dp['code']) ?></span><h2><?= e($dp['name']) ?></h2></div>
            <span class="mut small"><?= (int) $c['total'] ?> dokumen</span>
        </div>
        <div class="card-b"><?php partial('documents/_table', ['docs' => $c['docs']]); ?></div>
        <?php if (empty($c['single']) && $c['total'] > count($c['docs'])): ?>
            <div class="dfoot"><a class="btn sm" href="<?= e(url('documents', array_merge($filters, ['dept' => $dp['id']]))) ?>"><?= icon('file') ?> Lihat semua <?= (int) $c['total'] ?> dokumen <?= e($dp['code']) ?> <?= icon('next') ?></a></div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php if (!$cards): ?>
    <section class="card"><div class="card-b"><p class="empty" style="margin:0"><?= icon('file') ?>Tidak ada dokumen yang sesuai.</p></div></section>
<?php endif; ?>
