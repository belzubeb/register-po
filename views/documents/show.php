<?php
$id = (int) $d['id'];
$hasNumber = !empty($d['number']);
$buktiCount = count($attachments);
$lampiranCount = count($lampiran);
$isBatal = $d['status'] === 'batal';
$canDeleteBukti = $can['hapusBukti'] && !($d['status'] === 'closed' && $buktiCount <= 1);
$canDeleteLampiran = !empty($can['hapusLampiran']);
$accept = '.' . implode(',.', Attachment::allowedExt());
?>
<a class="back btn sm" href="<?= e(url('documents')) ?>"><?= icon('back') ?> Kembali ke daftar</a>

<div class="page-h">
    <div>
        <h1><?= e(Document::displayNumber($d)) ?></h1>
        <p class="sub"><?= e(Document::typeLabel($d)) ?> &middot; <?= e($d['dept_name']) ?><?= $d['rel_code'] ? ' (terkait ' . e($d['rel_code']) . ')' : '' ?> &middot; prioritas <?= e($d['priority']) ?></p>
    </div>
    <div class="acts"><span class="t t-<?= e($d['status']) ?>"><?= e(Document::statusLabel($d['status'])) ?></span></div>
</div>

<?php if ($isBatal): ?>
    <div class="flash err" role="alert"><?= icon('alert') ?><div><b>Dokumen dibatalkan:</b> <?= e($d['cancel_reason'] ?: '-') ?></div></div>
<?php endif; ?>

<div class="cols wide">
    <div>
        <section class="card">
            <div class="card-h"><h2>Ringkasan</h2></div>
            <div class="card-b">
                <dl class="meta">
                    <?php if ($d['type'] === 'PO'): ?>
                        <div><dt>Vendor</dt><dd><?= e($d['vendor']) ?></dd></div>
                        <div><dt>Alamat vendor</dt><dd><?= !empty($d['vendor_address']) ? nl2br(e($d['vendor_address'])) : '-' ?></dd></div>
                        <div><dt>Tipe bayar</dt><dd><?= e($d['pay_type'] ?: '-') ?></dd></div>
                        <div><dt>PPN</dt><dd><?= Document::ppnPercent($d) > 0 ? e(num(Document::ppnPercent($d))) . '%' : '-' ?></dd></div>
                        <div><dt>Faktur pajak</dt><dd><?= !empty($d['tax_invoice_no']) ? e($d['tax_invoice_no']) : '-' ?></dd></div>
                        <div><dt>Rujukan proposal</dt><dd><?php if ($d['ref_document_id']): ?><a href="<?= e(url('documents/show', ['id' => $d['ref_document_id']])) ?>"><?= e($d['ref_number']) ?></a><?php else: ?>Tanpa proposal<?php endif; ?></dd></div>
                    <?php else: ?>
                        <div><dt>Subjek</dt><dd><?= e($d['subject']) ?></dd></div>
                        <div><dt>PO terkait</dt><dd><?php
                            $links = [];
                            foreach ($derived as $x) { $links[] = '<a href="' . e(url('documents/show', ['id' => $x['id']])) . '">' . e($x['number'] ?: 'Draft') . '</a>'; }
                            echo $links ? implode(', ', $links) : 'belum ada';
                        ?></dd></div>
                        <div><dt>PPN</dt><dd><?= Document::ppnPercent($d) > 0 ? e(num(Document::ppnPercent($d))) . '%' : '-' ?></dd></div>
                        <div><dt>Faktur pajak</dt><dd><?= !empty($d['tax_invoice_no']) ? e($d['tax_invoice_no']) : '-' ?></dd></div>
                    <?php endif; ?>
                    <div><dt>Dibuat oleh</dt><dd><?= e($d['creator_name']) ?> &middot; <?= e(fmt_dt($d['created_at'])) ?></dd></div>
                    <div><dt>Lampiran</dt><dd><?= $lampiranCount > 0 ? $lampiranCount . ' berkas' : 'belum ada' ?></dd></div>
                    <div><dt>Bukti tanda tangan</dt><dd><?= $buktiCount > 0 ? $buktiCount . ' berkas' : 'belum ada' ?></dd></div>
                </dl>
            </div>
        </section>

        <?php if ($d['type'] === 'PRP'): ?>
        <section class="card">
            <div class="card-h"><h2>Barang proposal</h2></div>
            <div class="card-b">
                <?php if ($can['prices']): ?>
                    <div class="wys"><?= $bodyHtml ?></div>
                <?php else: ?>
                    <p class="mut small" style="margin:0">Isi barang proposal hanya terlihat oleh departemen pemilik dokumen.</p>
                <?php endif; ?>
            </div>
        </section>
        <?php else: ?>
        <section class="card flush">
            <div class="card-h"><h2>Barang</h2></div>
            <div class="card-b"><div class="tw"><table>
                <thead><tr><th style="width:3rem">No</th><th>Barang</th><th class="r">Qty</th><?php if ($can['prices']): ?><th class="r">Harga</th><th class="r">Jumlah</th><?php endif; ?></tr></thead>
                <tbody>
                <?php foreach ($items as $k => $i): ?>
                    <tr><td class="num"><?= $k + 1 ?></td><td><?= e($i['name']) ?></td><td class="r num"><?= e(num($i['qty'])) ?> <?= e($i['unit']) ?></td>
                        <?php if ($can['prices']): ?><td class="r num"><?= e(rp($i['price'])) ?></td><td class="r num"><?= e(rp($i['qty'] * $i['price'])) ?></td><?php endif; ?></tr>
                <?php endforeach; ?>
                <?php if ($can['prices']): ?>
                    <?php $sub = Document::total($items); $discAmt = Document::discountOf($d, $sub); $ppnAmt = Document::ppnAmount($d, $items); ?>
                    <?php if ($discAmt > 0 || $ppnAmt > 0): ?>
                        <tr><td colspan="4" class="r">Subtotal</td><td class="r num"><?= e(rp($sub)) ?></td></tr>
                        <?php if ($discAmt > 0): ?>
                            <tr><td colspan="4" class="r">Diskon<?= Document::discountType($d) === 'percent' ? ' (' . e(num(Document::discountValue($d))) . '%)' : '' ?></td><td class="r num">- <?= e(rp($discAmt)) ?></td></tr>
                        <?php endif; ?>
                        <?php if ($ppnAmt > 0): ?>
                            <tr><td colspan="4" class="r">PPN <?= e(num(Document::ppnPercent($d))) ?>%</td><td class="r num"><?= e(rp($ppnAmt)) ?></td></tr>
                        <?php endif; ?>
                    <?php endif; ?>
                    <tr><th colspan="4" class="r">Total</th><th class="r num"><?= e(rp(Document::grandTotal($d, $items))) ?></th></tr>
                <?php endif; ?>
                </tbody>
            </table></div></div>
        </section>
        <?php endif; ?>

        <?php if ($d['type'] === 'PRP' && array_filter($w5)): ?>
            <section class="card">
                <div class="card-h"><h2>5W1H</h2></div>
                <div class="card-b"><dl class="meta">
                    <?php foreach ($w5 as $k => $v): if ($v !== ''): ?>
                        <div><dt><?= e(strtoupper($k)) ?></dt><dd><?= e($v) ?></dd></div>
                    <?php endif; endforeach; ?>
                </dl></div>
            </section>
        <?php endif; ?>

        <section class="card">
            <div class="card-h"><h2>Lampiran (mis. Excel ATK)</h2><span class="mut small"><?= $lampiranCount ?> berkas</span></div>
            <div class="card-b">
                <?php if (!empty($can['uploadLampiran'])): ?>
                    <form method="POST" action="<?= e(url('documents/lampiran/upload')) ?>" enctype="multipart/form-data" class="stack" style="margin-bottom:1.25rem"
                          data-confirm-title="Unggah lampiran?"
                          data-confirm-message="Pastikan berkas lampiran yang dipilih sudah sesuai."
                          data-confirm-ok="Ya, unggah"
                          data-confirm-tone="primary">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <div>
                            <label for="lampiran">Unggah lampiran</label>
                            <input id="lampiran" type="file" name="lampiran[]" accept="<?= e($accept) ?>" multiple required>
                            <div class="hint">
                                Contoh: Excel PO ATK bulanan. Boleh lebih dari satu berkas. Maksimal <?= e(Attachment::human(Attachment::maxBytes())) ?> per berkas
                                dan <?= (int) Attachment::maxCount() ?> berkas per jenis.
                                Jenis: <?= e(strtoupper(implode(', ', Attachment::allowedExt()))) ?>.
                            </div>
                        </div>
                        <div><button type="submit" class="btn p"><?= icon('plus') ?> Unggah lampiran</button></div>
                    </form>
                <?php endif; ?>

                <?php if ($lampiran): ?>
                    <ul class="bk-list">
                    <?php foreach ($lampiran as $a):
                        $kindFile = Attachment::kindFile($a);
                        $prevUrl = e(url('documents/bukti/preview', ['id' => $a['id']]));
                        $dlUrl = e(url('documents/bukti/download', ['id' => $a['id']]));
                        $canPrev = !empty($can['downloadBukti']) && $kindFile !== 'file';
                        $ext = strtoupper(pathinfo((string) $a['original_name'], PATHINFO_EXTENSION));
                    ?>
                        <li class="bk">
                            <?php if ($canPrev): ?>
                                <button type="button" class="bk-thumb <?= e($kindFile) ?>" data-bk-open data-kind="<?= e($kindFile) ?>" data-src="<?= $prevUrl ?>" data-dl="<?= $dlUrl ?>" data-name="<?= e($a['original_name']) ?>" aria-label="Pratinjau <?= e($a['original_name']) ?>">
                                    <?php if ($kindFile === 'image'): ?><img src="<?= $prevUrl ?>" alt="" loading="lazy"><?php else: ?><?= icon('file') ?><span><?= e($ext) ?></span><?php endif; ?>
                                </button>
                            <?php else: ?>
                                <span class="bk-thumb file"><?= icon('file') ?><span><?= e($ext ?: 'FILE') ?></span></span>
                            <?php endif; ?>
                            <div class="bk-info">
                                <b title="<?= e($a['original_name']) ?>"><?= e($a['original_name']) ?></b>
                                <span class="mut small"><?= e(Attachment::human($a['size'])) ?> &middot; <?= e($a['user_name'] ?: '-') ?> &middot; <?= e(fmt_dt($a['uploaded_at'])) ?></span>
                            </div>
                            <div class="bk-acts">
                                <?php if ($canPrev): ?>
                                    <button type="button" class="btn sm" data-bk-open data-kind="<?= e($kindFile) ?>" data-src="<?= $prevUrl ?>" data-dl="<?= $dlUrl ?>" data-name="<?= e($a['original_name']) ?>"><?= icon('file') ?> Pratinjau</button>
                                <?php endif; ?>
                                <?php if (!empty($can['downloadBukti'])): ?>
                                    <a class="btn sm" href="<?= $dlUrl ?>"><?= icon('down') ?> Unduh</a>
                                <?php endif; ?>
                                <?php if ($canDeleteLampiran): ?>
                                    <form method="POST" action="<?= e(url('documents/bukti/delete')) ?>" style="display:inline"
                                          data-confirm-title="Hapus lampiran?"
                                          data-confirm-message="Berkas lampiran yang dihapus tidak dapat dikembalikan."
                                          data-confirm-ok="Ya, hapus"
                                          data-confirm-tone="danger">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button type="submit" class="btn sm d">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mut small" style="margin:0">Belum ada lampiran yang diunggah.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-h"><h2>Bukti tanda tangan</h2><span class="mut small"><?= $buktiCount ?> berkas</span></div>
            <div class="card-b">
                <?php if ($can['upload']): ?>
                    <form method="POST" action="<?= e(url('documents/bukti/upload')) ?>" enctype="multipart/form-data" class="stack" style="margin-bottom:1.25rem"
                          data-confirm-title="Unggah bukti tanda tangan?"
                          data-confirm-message="Pastikan berkas bukti tanda tangan yang dipilih sudah sesuai."
                          data-confirm-ok="Ya, unggah"
                          data-confirm-tone="primary">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <div>
                            <label for="bukti">Unggah bukti tanda tangan</label>
                            <input id="bukti" type="file" name="bukti[]" accept="<?= e($accept) ?>" multiple required>
                            <div class="hint">
                                Boleh lebih dari satu berkas. Maksimal <?= e(Attachment::human(Attachment::maxBytes())) ?> per berkas
                                dan <?= (int) Attachment::maxCount() ?> berkas per jenis.
                                Jenis: <?= e(strtoupper(implode(', ', Attachment::allowedExt()))) ?>.
                            </div>
                        </div>
                        <div><button type="submit" class="btn p"><?= icon('plus') ?> Unggah bukti</button></div>
                    </form>
                <?php endif; ?>

                <?php if ($attachments): ?>
                    <ul class="bk-list">
                    <?php foreach ($attachments as $a):
                        $kindFile = Attachment::kindFile($a);
                        $prevUrl = e(url('documents/bukti/preview', ['id' => $a['id']]));
                        $dlUrl = e(url('documents/bukti/download', ['id' => $a['id']]));
                        $canPrev = !empty($can['downloadBukti']) && $kindFile !== 'file';
                        $ext = strtoupper(pathinfo((string) $a['original_name'], PATHINFO_EXTENSION));
                    ?>
                        <li class="bk">
                            <?php if ($canPrev): ?>
                                <button type="button" class="bk-thumb <?= e($kindFile) ?>" data-bk-open data-kind="<?= e($kindFile) ?>" data-src="<?= $prevUrl ?>" data-dl="<?= $dlUrl ?>" data-name="<?= e($a['original_name']) ?>" aria-label="Pratinjau <?= e($a['original_name']) ?>">
                                    <?php if ($kindFile === 'image'): ?><img src="<?= $prevUrl ?>" alt="" loading="lazy"><?php else: ?><?= icon('file') ?><span><?= e($ext) ?></span><?php endif; ?>
                                </button>
                            <?php else: ?>
                                <span class="bk-thumb file"><?= icon('file') ?><span><?= e($ext ?: 'FILE') ?></span></span>
                            <?php endif; ?>
                            <div class="bk-info">
                                <b title="<?= e($a['original_name']) ?>"><?= e($a['original_name']) ?></b>
                                <span class="mut small"><?= e(Attachment::human($a['size'])) ?> &middot; <?= e($a['user_name'] ?: '-') ?> &middot; <?= e(fmt_dt($a['uploaded_at'])) ?></span>
                            </div>
                            <div class="bk-acts">
                                <?php if ($canPrev): ?>
                                    <button type="button" class="btn sm" data-bk-open data-kind="<?= e($kindFile) ?>" data-src="<?= $prevUrl ?>" data-dl="<?= $dlUrl ?>" data-name="<?= e($a['original_name']) ?>"><?= icon('file') ?> Pratinjau</button>
                                <?php endif; ?>
                                <?php if (!empty($can['downloadBukti'])): ?>
                                    <a class="btn sm" href="<?= $dlUrl ?>"><?= icon('down') ?> Unduh</a>
                                <?php endif; ?>
                                <?php if ($canDeleteBukti): ?>
                                    <form method="POST" action="<?= e(url('documents/bukti/delete')) ?>" style="display:inline"
                                          data-confirm-title="Hapus bukti tanda tangan?"
                                          data-confirm-message="Berkas bukti yang dihapus tidak dapat dikembalikan."
                                          data-confirm-ok="Ya, hapus"
                                          data-confirm-tone="danger">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                        <button type="submit" class="btn sm d">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="mut small" style="margin:0">Belum ada bukti tanda tangan yang diunggah.</p>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($revisions): ?>
            <section class="card flush">
                <div class="card-h"><h2>Riwayat revisi</h2></div>
                <div class="card-b"><div class="tw"><table>
                    <thead><tr><th>Rev.</th><th>Alasan</th><th>Oleh</th><th>Waktu</th></tr></thead>
                    <tbody><?php foreach ($revisions as $r): ?>
                        <tr><td class="num"><?= (int) $r['revision'] ?></td><td><?= e($r['reason']) ?></td><td><?= e($r['user_name'] ?: '-') ?></td><td class="num"><?= e(fmt_dt($r['created_at'])) ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div></div>
            </section>
        <?php endif; ?>
    </div>

    <aside>
        <section class="card">
            <div class="card-h"><h2>Alur dokumen</h2></div>
            <div class="card-b">
                <ol class="steps">
                    <li class="done"><span class="dot">1</span><div><b>Dibuat</b><div class="mut small"><?= e(fmt_dt($d['created_at'])) ?> &middot; <?= e($d['creator_name']) ?></div></div></li>
                    <li class="<?= $hasNumber ? 'done' : '' ?>"><span class="dot">2</span><div><b>Terbit</b>
                        <div class="mut small"><?= $hasNumber ? e($d['number']) . ' (Rev. ' . (int) $d['revision'] . ')' : 'Belum bernomor' ?></div></div></li>
                    <li class="<?= $buktiCount > 0 ? 'done' : '' ?>"><span class="dot">3</span><div><b>Bukti tanda tangan</b>
                        <div class="mut small"><?= $buktiCount > 0 ? $buktiCount . ' berkas diunggah' : 'Belum ada bukti' ?></div></div></li>
                    <li class="<?= $d['status'] === 'closed' ? 'done' : '' ?>"><span class="dot">4</span><div><b>Selesai</b>
                        <div class="mut small"><?= $d['status'] === 'closed' ? 'Arsip lengkap' : 'Belum ditutup' ?></div></div></li>
                    <?php if ($isBatal): ?>
                        <li class="bad"><span class="dot">&times;</span><div><b>Dibatalkan</b><div class="mut small"><?= e($d['cancel_reason'] ?: '-') ?></div></div></li>
                    <?php endif; ?>
                </ol>
            </div>
        </section>

        <section class="card">
            <div class="card-h"><h2>Tindakan</h2></div>
            <div class="card-b stack">
                <?php if ($can['download']): ?>
                    <a class="btn p block" href="<?= e(url('documents/preview', ['id' => $id])) ?>" target="_blank" rel="noopener"><?= icon('print') ?> Preview &amp; Cetak</a>
                    <a class="btn block" href="<?= e(url('documents/download', ['id' => $id])) ?>"><?= icon('down') ?> Download PDF</a>
                    <p class="mut small" style="margin:0">Bisa cetak langsung dari pratinjau tanpa mengunduh.</p>
                <?php elseif ($isBatal): ?>
                    <p class="mut small" style="margin:0">Dokumen dibatalkan. PDF tidak dapat diunduh.</p>
                <?php elseif ($d['status'] === 'draft'): ?>
                    <p class="mut small" style="margin:0">PDF aktif setelah dokumen diterbitkan.</p>
                <?php endif; ?>

                <?php if ($can['terbitkan']): ?>
                    <form method="POST" action="<?= e(url('documents/terbitkan')) ?>"
                          data-confirm-title="Terbitkan dokumen?"
                          data-confirm-message="Nomor dokumen akan dibuat otomatis dan dokumen tidak dapat dihapus setelah terbit."
                          data-confirm-ok="Ya, terbitkan"
                          data-confirm-tone="primary">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                        <button type="submit" class="btn p block"><?= icon('check') ?> Terbitkan</button>
                    </form>
                <?php endif; ?>

                <?php if ($can['update']): ?>
                    <a class="btn block" href="<?= e(url('documents/edit', ['id' => $id])) ?>"><?= icon('edit') ?> Ubah</a>
                <?php endif; ?>

                <?php if ($can['tutup']): ?>
                    <form method="POST" action="<?= e(url('documents/tutup')) ?>"
                          data-confirm-title="Tutup dokumen?"
                          data-confirm-message="Pastikan seluruh bukti tanda tangan sudah lengkap. Status dokumen akan menjadi Selesai."
                          data-confirm-ok="Ya, tutup dokumen"
                          data-confirm-tone="primary">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                        <button type="submit" class="btn p block"><?= icon('check') ?> Tutup dokumen</button>
                    </form>
                <?php endif; ?>

                <?php if ($can['revisi']): ?>
                    <button type="button" class="btn block" command="show-modal" commandfor="modal-revise"><?= icon('edit') ?> Mulai revisi</button>
                <?php endif; ?>

                <?php if ($can['reopen']): ?>
                    <button type="button" class="btn block" command="show-modal" commandfor="modal-reopen"><?= icon('edit') ?> Buka kembali</button>
                <?php endif; ?>

                <?php if ($can['batalkan']): ?>
                    <button type="button" class="btn d block" command="show-modal" commandfor="modal-cancel"><?= icon('alert') ?> Batalkan dokumen</button>
                <?php endif; ?>

                <?php if ($can['delete']): ?>
                    <form method="POST" action="<?= e(url('documents/delete')) ?>"
                          data-confirm-title="Hapus draft dokumen?"
                          data-confirm-message="Draft yang dihapus beserta isinya tidak dapat dikembalikan."
                          data-confirm-ok="Ya, hapus draft"
                          data-confirm-tone="danger">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                        <button type="submit" class="btn d block">Hapus draft</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!empty($showLog)): ?>
        <section class="card">
            <div class="card-h"><h2>Log aktivitas</h2></div>
            <div class="card-b"><?php partial('_timeline', ['logs' => $logs]); ?></div>
        </section>
        <?php endif; ?>
    </aside>
</div>

<?php if ($can['revisi']): ?>
<dialog id="modal-revise" class="modal" aria-labelledby="modal-revise-title" closedby="any">
    <div class="modal-h">
        <h1 id="modal-revise-title">Mulai revisi dokumen</h1>
        <button type="button" class="modal-x" command="close" commandfor="modal-revise" aria-label="Tutup">&times;</button>
    </div>
    <form method="POST" action="<?= e(url('documents/revise')) ?>">
        <div class="modal-b stack">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <p class="hint" style="margin:0">Nomor tetap, revisi naik satu. Isi sebelumnya disimpan.</p>
            <div>
                <label for="rv">Alasan revisi (wajib)</label>
                <textarea id="rv" name="reason" required autofocus></textarea>
            </div>
        </div>
        <div class="modal-f">
            <button type="button" class="btn" command="close" commandfor="modal-revise">Batal</button>
            <button type="submit" class="btn p">Mulai revisi</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php if ($can['reopen']): ?>
<dialog id="modal-reopen" class="modal" aria-labelledby="modal-reopen-title" closedby="any">
    <div class="modal-h">
        <h1 id="modal-reopen-title">Buka kembali dokumen</h1>
        <button type="button" class="modal-x" command="close" commandfor="modal-reopen" aria-label="Tutup">&times;</button>
    </div>
    <form method="POST" action="<?= e(url('documents/bukakembali')) ?>">
        <div class="modal-b stack">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <p class="hint" style="margin:0">Dokumen kembali ke draft. Revisi naik satu, bukti lama tetap tersimpan.</p>
            <div>
                <label for="bk">Alasan dibuka kembali (wajib)</label>
                <textarea id="bk" name="reason" required autofocus></textarea>
            </div>
        </div>
        <div class="modal-f">
            <button type="button" class="btn" command="close" commandfor="modal-reopen">Batal</button>
            <button type="submit" class="btn p">Buka kembali</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php if ($can['batalkan']): ?>
<dialog id="modal-cancel" class="modal" aria-labelledby="modal-cancel-title" closedby="any">
    <div class="modal-h">
        <h1 id="modal-cancel-title">Batalkan dokumen</h1>
        <button type="button" class="modal-x" command="close" commandfor="modal-cancel" aria-label="Tutup">&times;</button>
    </div>
    <form method="POST" action="<?= e(url('documents/batalkan')) ?>">
        <div class="modal-b stack">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <p class="hint" style="margin:0">Nomor tetap tercatat dan tidak dipakai lagi. PDF tidak bisa diunduh.</p>
            <div>
                <label for="bt">Alasan pembatalan (wajib)</label>
                <textarea id="bt" name="reason" required></textarea>
            </div>
        </div>
        <div class="modal-f">
            <button type="button" class="btn" command="close" commandfor="modal-cancel" autofocus>Tutup</button>
            <button type="submit" class="btn d">Batalkan dokumen</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php if (($attachments || $lampiran) && !empty($can['downloadBukti'])): ?>
<dialog id="bk-dialog" class="modal bk-modal" aria-labelledby="bk-title" closedby="any">
    <div class="modal-h">
        <h1 id="bk-title">Pratinjau bukti</h1>
        <button type="button" class="modal-x" id="bk-close" aria-label="Tutup">&times;</button>
    </div>
    <div class="bk-stage" id="bk-stage"></div>
    <div class="modal-f bk-foot">
        <span class="mut small" id="bk-count"></span>
        <span class="grow"></span>
        <button type="button" class="btn sm" id="bk-prev"><?= icon('back') ?> Sebelumnya</button>
        <button type="button" class="btn sm" id="bk-next">Berikutnya <?= icon('next') ?></button>
        <a class="btn sm" id="bk-tab" href="#" target="_blank" rel="noopener"><?= icon('next') ?> Tab baru</a>
        <a class="btn sm p" id="bk-dl" href="#"><?= icon('down') ?> Unduh</a>
    </div>
</dialog>
<script>
(function () {
    var dlg = document.getElementById('bk-dialog');
    if (!dlg) { return; }
    var seen = {}, items = [];
    document.querySelectorAll('button.btn[data-bk-open]').forEach(function (b) {
        items.push({ src: b.dataset.src, dl: b.dataset.dl, name: b.dataset.name, kind: b.dataset.kind });
    });
    var stage = document.getElementById('bk-stage'), title = document.getElementById('bk-title'),
        count = document.getElementById('bk-count'), dl = document.getElementById('bk-dl'),
        tab = document.getElementById('bk-tab'), prev = document.getElementById('bk-prev'), next = document.getElementById('bk-next');
    var cur = 0;

    function show(i) {
        if (!items.length) { return; }
        cur = (i + items.length) % items.length;
        var it = items[cur];
        stage.textContent = '';
        var el;
        if (it.kind === 'image') { el = document.createElement('img'); el.alt = it.name; }
        else { el = document.createElement('iframe'); el.title = it.name; }
        el.src = it.src;
        stage.appendChild(el);
        title.textContent = it.name;
        count.textContent = (cur + 1) + ' dari ' + items.length;
        dl.href = it.dl; tab.href = it.src;
        prev.hidden = next.hidden = items.length < 2;
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-bk-open]');
        if (!b) { return; }
        var idx = 0;
        for (var k = 0; k < items.length; k++) { if (items[k].src === b.dataset.src) { idx = k; break; } }
        show(idx);
        dlg.showModal();
    });
    prev.addEventListener('click', function () { show(cur - 1); });
    next.addEventListener('click', function () { show(cur + 1); });
    document.getElementById('bk-close').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('close', function () { stage.textContent = ''; });
    dlg.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') { show(cur - 1); } else if (e.key === 'ArrowRight') { show(cur + 1); }
    });
    // Klik di luar kotak menutup dialog (fallback untuk browser tanpa closedby).
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
})();
</script>
<?php endif; ?>