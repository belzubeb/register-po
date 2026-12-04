<div class="tw"><table>
    <thead><tr><th width="6%">No</th><th>Nomor</th><th>Jenis</th><th>Subjek / vendor</th><th>Dept</th><th>Bukti</th><th>Status</th></tr></thead>
    <tbody>
    <?php $idx = 1; foreach ($docs as $d): ?>
        <?php $n = isset($d['attach_count']) ? (int) $d['attach_count'] : 0;
              $showUrl = e(url('documents/show', ['id' => $d['id']])); ?>
        <tr style="cursor:pointer" onclick="window.location.href='<?= $showUrl ?>'">
            <td class="c"><?= $idx++ ?></td>
            <td class="num"><a href="<?= $showUrl ?>"><?= e(Document::displayNumber($d)) ?></a></td>
            <td><?= e(Document::typeLabel($d)) ?></td>
            <td><?= e($d['vendor'] ?: $d['subject']) ?></td>
            <td><?= e($d['dept_code']) ?><?= $d['rel_code'] ? ' - ' . e($d['rel_code']) : '' ?></td>
            <td class="num"><?= in_array($d['status'], ['draft', 'batal'], true) ? '&mdash;' : ($n > 0 ? $n . ' berkas' : '<span class="mut">Belum</span>') ?></td>
            <td><span class="t t-<?= e($d['status']) ?>"><?= e(Document::statusLabel($d['status'])) ?></span></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$docs): ?><tr><td colspan="7" class="empty"><?= icon('file') ?>Belum ada dokumen di sini.
        <?php if (Policy::create(Auth::user())): ?><div class="empty-cta"><a class="btn p" href="<?= e(url('documents/create')) ?>"><?= icon('plus') ?> Buat dokumen pertama</a> <a class="btn" href="<?= e(url('panduan')) ?>"><?= icon('book') ?> Baca panduan</a></div><?php endif; ?>
    </td></tr><?php endif; ?>
    </tbody>
</table></div>