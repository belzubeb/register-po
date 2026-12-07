<?php $flash = flash_get(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Register PO</title>
    <link rel="stylesheet" href="<?= e(asset_v('css/app.css')) ?>">
    <link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="manifest" href="<?= e(asset('manifest.webmanifest')) ?>">
    <meta name="theme-color" content="#1F3864">
    <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Register PO">
</head>
<body class="login">
<form method="POST" action="<?= e(url('login')) ?>" class="login-card">
    <?= csrf_field() ?>
    <img class="login-logo" src="<?= e(asset_v('img/logo.png')) ?>" alt="Starion PT WOOIN">
    <h1>Register Proposal dan PO</h1>
    <p class="mut" style="margin:.4rem 0 0">Masuk dengan akun Anda.</p>
    <?php if (!empty($flash['errors'])): ?><div class="flash err" role="alert" style="margin-top:1rem"><?= e($flash['errors'][0]) ?></div><?php endif; ?>
    <div class="field">
        <label for="email">Username / Email</label>
        <input id="email" type="text" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username">
    </div>
    <div class="field">
        <label for="password">Password</label>
        <div class="pw-wrap">
            <input id="password" type="password" name="password" required autocomplete="current-password">
            <button type="button" class="pw-toggle" id="pw-toggle" aria-controls="password" aria-pressed="false">Lihat</button>
        </div>
    </div>
    <div class="field"><button type="submit" class="btn p block">Masuk</button></div>
    <p class="mut small" style="margin:1rem 0 0;text-align:center">Lupa password atau belum punya akun? Hubungi Super Admin.</p>
</form>
<script>
    (function () {
        var b = document.getElementById('pw-toggle'), i = document.getElementById('password');
        b.addEventListener('click', function () {
            var show = i.type === 'password';
            i.type = show ? 'text' : 'password';
            b.textContent = show ? 'Sembunyikan' : 'Lihat';
            b.setAttribute('aria-pressed', show);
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