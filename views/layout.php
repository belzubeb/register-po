<?php
$user = Auth::user();
$route = isset($_GET['r']) ? $_GET['r'] : 'dashboard';
$flash = flash_get();
$on = function ($routes) use ($route) { return in_array($route, $routes, true) ? ' class="on" aria-current="page"' : ''; };
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Register PO</title>
    <link rel="stylesheet" href="<?= e(asset_v('css/app.css')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="manifest" href="<?= e(asset('manifest.webmanifest')) ?>">
    <meta name="theme-color" content="#1F3864">
    <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Register PO">
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v9a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2z"/></symbol>
        <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></symbol>
        <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-activity" viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></symbol>
        <symbol id="i-users" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></symbol>
        <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></symbol>
        <symbol id="i-out" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4L12 14.01l-3-3"/></symbol>
        <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
        <symbol id="i-edit" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></symbol>
        <symbol id="i-down" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></symbol>
        <symbol id="i-print" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></symbol>
        <symbol id="i-book" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></symbol>
        <symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></symbol>
        <symbol id="i-back" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></symbol>
        <symbol id="i-next" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></symbol>
    </defs>
</svg>

<a class="skip" href="#main">Lewati ke konten</a>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e(url('dashboard')) ?>" aria-label="Register PO - ke dashboard">
            <span class="brand-logo"><img src="<?= e(asset_v('img/logo.png')) ?>" alt="Starion PT WOOIN"></span>
            <span class="brand-sub">Pengajuan dan Arsip</span>
        </a>
        <nav class="nav" aria-label="Menu utama">
            <a href="<?= e(url('dashboard')) ?>"<?= $on(['dashboard']) ?>><?= icon('home') ?> Dashboard</a>
            <a href="<?= e(url('documents')) ?>"<?= $on(['documents', 'documents/show', 'documents/edit']) ?>><?= icon('file') ?> Dokumen</a>
            <?php if (Policy::create($user)): ?>
                <a href="<?= e(url('documents/create')) ?>"<?= $on(['documents/create']) ?>><?= icon('plus') ?> Dokumen baru</a>
            <?php endif; ?>
            <a href="<?= e(url('panduan')) ?>"<?= $on(['panduan']) ?>><?= icon('book') ?> Panduan</a>
            <a href="<?= e(url('akun')) ?>"<?= $on(['akun']) ?>><?= icon('user') ?> Akun saya</a>
            <?php if (Policy::isDev($user)): ?>
                <div class="sep">Super Admin</div>
                <a href="<?= e(url('activity')) ?>"<?= $on(['activity']) ?>><?= icon('activity') ?> Log aktivitas</a>
                <a href="<?= e(url('users')) ?>"<?= $on(['users']) ?>><?= icon('users') ?> Pengguna</a>
            <?php endif; ?>
        </nav>
        <div class="userbox">
            <b><?= e($user['name']) ?></b>
            <span><?= e(Auth::roleLabel($user)) ?><?= $user['dept_code'] ? ' - ' . e($user['dept_code']) : '' ?></span>
            <form method="POST" action="<?= e(url('logout')) ?>"
                  data-confirm-title="Keluar dari aplikasi?"
                  data-confirm-message="Sesi Anda akan diakhiri dan Anda harus masuk kembali."
                  data-confirm-ok="Ya, keluar"
                  data-confirm-tone="danger"><?= csrf_field() ?>
                <button type="submit"><?= icon('out') ?> Keluar</button>
            </form>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <div class="content">
        <header class="topbar">
            <button type="button" class="menu-btn" id="menu-btn" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar"><?= icon('menu') ?></button>
            <img src="<?= e(asset_v('img/logo.png')) ?>" alt="Starion PT WOOIN">
        </header>
        <main id="main">
            <?php if (!empty($flash['ok'])): foreach ($flash['ok'] as $m): ?>
                <div class="flash ok" role="status"><?= icon('check') ?><div><?= e($m) ?></div></div>
            <?php endforeach; endif; ?>
            <?php if (!empty($flash['errors'])): ?>
                <div class="flash err" role="alert"><?= icon('alert') ?><ul><?php foreach ($flash['errors'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<dialog id="confirm-dialog" class="modal" aria-labelledby="confirm-dialog-title" closedby="any">
    <div class="modal-h">
        <h1 id="confirm-dialog-title">Konfirmasi</h1>
        <button type="button" class="modal-x" command="close" commandfor="confirm-dialog" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-b">
        <p class="modal-msg" id="confirm-dialog-msg"></p>
    </div>
    <form method="dialog" class="modal-f">
        <button type="submit" class="btn" value="cancel" id="confirm-dialog-cancel" autofocus>Batal</button>
        <button type="submit" class="btn p" value="confirm" id="confirm-dialog-ok">Lanjutkan</button>
    </form>
</dialog>
<script>
    (function () {
        var sb = document.getElementById('sidebar'), mb = document.getElementById('menu-btn'), sc = document.getElementById('scrim');
        function toggle() {
            var o = sb.classList.toggle('open');
            sc.classList.toggle('open', o);
            mb.setAttribute('aria-expanded', o);
            document.body.classList.toggle('no-scroll', o);
        }
        mb.addEventListener('click', toggle);
        sc.addEventListener('click', toggle);
    })();
</script>
<script>
    (function () {
        var invokersSupported = 'commandForElement' in HTMLButtonElement.prototype;
        if (!invokersSupported) {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('button[command][commandfor]');
                if (!btn) { return; }
                var dlg = document.getElementById(btn.getAttribute('commandfor'));
                if (!dlg || typeof dlg.showModal !== 'function') { return; }
                var cmd = btn.getAttribute('command');
                if (cmd === 'show-modal' && !dlg.open) { dlg.showModal(); }
                else if (cmd === 'close' && dlg.open) { dlg.close(''); }
            });
        }

        if (!('closedBy' in HTMLDialogElement.prototype)) {
            var isOutside = function (e, dialog) {
                var r = dialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            document.querySelectorAll('dialog[closedby="any"]').forEach(function (dialog) {
                var pressedOutside = false;
                dialog.addEventListener('pointerdown', function (e) { pressedOutside = isOutside(e, dialog); });
                dialog.addEventListener('pointerup', function (e) {
                    if (pressedOutside && isOutside(e, dialog) && dialog.open) { dialog.close(''); }
                    pressedOutside = false;
                });
            });
        }

        var dlg = document.getElementById('confirm-dialog');
        var titleEl = document.getElementById('confirm-dialog-title');
        var msgEl = document.getElementById('confirm-dialog-msg');
        var cancelBtn = document.getElementById('confirm-dialog-cancel');
        var okBtn = document.getElementById('confirm-dialog-ok');
        var resolver = null;

        dlg.addEventListener('close', function () {
            var confirmed = dlg.returnValue === 'confirm';
            dlg.returnValue = '';
            if (resolver) {
                var resolve = resolver;
                resolver = null;
                resolve(confirmed);
            }
        });

        window.appConfirm = function (opts) {
            opts = opts || {};
            titleEl.textContent = opts.title || 'Konfirmasi';
            msgEl.textContent = opts.message || 'Lanjutkan tindakan ini?';
            cancelBtn.textContent = opts.cancelText || 'Batal';
            okBtn.textContent = opts.okText || 'Lanjutkan';
            okBtn.className = opts.tone === 'danger' ? 'btn d' : 'btn p';
            return new Promise(function (resolve) {
                resolver = resolve;
                dlg.showModal();
                cancelBtn.focus();
            });
        };

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.matches || !form.matches('form[data-confirm-message]')) { return; }
            if (form.dataset.confirmed === '1') {
                delete form.dataset.confirmed;
                return;
            }
            e.preventDefault();
            var submitter = e.submitter || null;
            window.appConfirm({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                message: form.dataset.confirmMessage,
                okText: form.dataset.confirmOk || 'Lanjutkan',
                cancelText: form.dataset.confirmCancel || 'Batal',
                tone: form.dataset.confirmTone || 'primary'
            }).then(function (ok) {
                if (!ok) { return; }
                if (window.tinymce) { window.tinymce.triggerSave(); }
                form.dataset.confirmed = '1';
                if (typeof form.requestSubmit === 'function') {
                    if (submitter && form.contains(submitter) && !submitter.disabled) { form.requestSubmit(submitter); }
                    else { form.requestSubmit(); }
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });
        });
    })();
</script>
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () { navigator.serviceWorker.register(<?= json_encode(asset('sw.js')) ?>).catch(function () {}); });
    }
</script>
</body>
</html>