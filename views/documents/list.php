<?php
$hasFilter = !empty($filters);
?>
<div class="page-h">
    <div><h1>Dokumen</h1><p class="sub"><?= $isDev ? 'Proposal dan PO per departemen.' : 'Proposal dan PO departemen Anda.' ?></p></div>
    <div class="acts">
        <?php if ($canCreate): ?><a class="btn p" href="<?= e(url('documents/create')) ?>"><?= icon('plus') ?> Dokumen baru</a><?php endif; ?>
    </div>
</div>

<section class="card flush">
    <form method="GET" action="<?= e(base_path() . '/index.php') ?>" class="filters" role="search">
        <input type="hidden" name="r" value="documents">
        <input name="q" value="<?= e(isset($filters['q']) ? $filters['q'] : '') ?>" placeholder="Cari nomor, vendor, subjek" aria-label="Cari">
        <select name="type" aria-label="Jenis">
            <option value="">Semua jenis</option>
            <option value="PRP"<?= sel(isset($filters['type']) && $filters['type'] === 'PRP') ?>>Proposal</option>
            <option value="PO"<?= sel(isset($filters['type']) && $filters['type'] === 'PO') ?>>PO</option>
        </select>
        <select name="status" aria-label="Status">
            <option value="">Semua status</option>
            <?php foreach (Document::STATUSES as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= sel(isset($filters['status']) && $filters['status'] === $k) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($years)): ?>
            <select name="year" aria-label="Tahun">
                <option value="">Semua tahun</option>
                <?php foreach ($years as $y): ?>
                    <option value="<?= (int) $y['year'] ?>"<?= sel(isset($filters['year']) && (int) $filters['year'] === (int) $y['year']) ?>><?= (int) $y['year'] ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <input type="month" name="month" value="<?= e(isset($filters['month']) ? $filters['month'] : '') ?>" aria-label="Bulan">
        <?php if ($isDev): ?>
            <select name="dept" aria-label="Departemen">
                <option value="">Semua dept</option>
                <?php foreach ($departments as $dp): ?>
                    <option value="<?= (int) $dp['id'] ?>"<?= sel(isset($filters['dept']) && (int) $filters['dept'] === (int) $dp['id']) ?>><?= e($dp['code']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <select name="bukti" aria-label="Bukti tanda tangan">
            <option value="">Semua bukti</option>
            <option value="belum"<?= sel(isset($filters['bukti']) && $filters['bukti'] === 'belum') ?>>Terbit tanpa bukti</option>
        </select>
        <button class="btn" type="submit">Terapkan</button>
        <?php if ($hasFilter): ?><a class="btn" href="<?= e(url('documents')) ?>">Reset</a><?php endif; ?>
    </form>
<?php if (!$isDev): ?>
    <div class="card-b"><?php partial('documents/_table', ['docs' => $docs]); ?></div>
<?php endif; ?>
</section>
<?php if ($isDev) { partial('documents/_devcards', ['cards' => $cards, 'filters' => $filters]); } ?>
<?= $pager ?>