<?php $u = Auth::user(); ?>
<div class="page-h">
    <div><h1>Akun saya</h1><p class="sub">Ganti password untuk akun yang sedang dipakai.</p></div>
</div>

<div class="cols">
    <section class="card">
        <div class="card-h"><h2>Identitas</h2></div>
        <div class="card-b">
            <dl class="meta">
                <div><dt>Nama</dt><dd><?= e($u['name']) ?></dd></div>
                <div><dt>Email</dt><dd><?= e($u['email']) ?></dd></div>
                <div><dt>Peran</dt><dd><?= e(Auth::roleLabel($u)) ?></dd></div>
                <div><dt>Departemen</dt><dd><?= e($u['dept_code'] ? $u['dept_code'] . ' - ' . $u['dept_name'] : '-') ?></dd></div>
            </dl>
        </div>
    </section>

    <form method="POST" action="<?= e(url('akun/password')) ?>" class="card">
        <?= csrf_field() ?>
        <div class="card-h"><h2>Ganti password</h2></div>
        <div class="card-b stack">
            <div><label for="password_lama">Password lama</label><input id="password_lama" type="password" name="password_lama" required autocomplete="current-password"></div>
            <div><label for="password_baru">Password baru (min. 8 karakter)</label><input id="password_baru" type="password" name="password_baru" required autocomplete="new-password"></div>
            <div><label for="password_ulang">Ulangi password baru</label><input id="password_ulang" type="password" name="password_ulang" required autocomplete="new-password"></div>
            <button type="submit" class="btn p">Simpan password</button>
        </div>
    </form>
</div>
