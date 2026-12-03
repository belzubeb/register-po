<?php
$roleOptions = ['admin' => 'Admin dept', 'dev' => 'Developer (pantau)'];
?>
<div class="page-h"><div><h1>Pengguna</h1><p class="sub">Kelola akun admin departemen dan developer pemantau.</p></div></div>

<div class="cols wide">
    <section class="card flush">
        <div class="card-h"><h2>Daftar pengguna</h2><span class="mut small"><?= (int) $totalUsers ?> akun</span></div>
        <div class="card-b"><div class="tw"><table>
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Dept</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($users as $x): $uid = (int) $x['id']; ?>
                <tr>
                    <td><?= e($x['name']) ?></td>
                    <td><?= e($x['email']) ?></td>
                    <td><?= e(Auth::roleLabel($x)) ?></td>
                    <td><?= e($x['dept_code'] ?: '-') ?></td>
                    <td>
                        <details class="sub-form" style="border:0;margin:0;padding:0">
                            <summary>Kelola</summary>
                            <form method="POST" action="<?= e(url('users/update')) ?>" class="stack" style="margin:.6rem 0">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>">
                                <div><label>Nama</label><input name="name" value="<?= e($x['name']) ?>" required></div>
                                <div><label>Email</label><input type="email" name="email" value="<?= e($x['email']) ?>" required></div>
                                <div><label>Peran</label>
                                    <select name="role">
                                        <?php foreach ($roleOptions as $k => $lab): ?>
                                            <option value="<?= e($k) ?>"<?= sel($x['role'] === $k) ?>><?= e($lab) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div><label>Dept (kosongkan untuk Developer)</label>
                                    <select name="department_id">
                                        <option value="">-</option>
                                        <?php foreach ($departments as $dp): ?>
                                            <option value="<?= (int) $dp['id'] ?>"<?= sel((int) $x['department_id'] === (int) $dp['id']) ?>><?= e($dp['code']) ?> - <?= e($dp['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn">Simpan perubahan</button>
                            </form>
                            <form method="POST" action="<?= e(url('users/password')) ?>" class="stack" onsubmit="return confirm('Reset password akun ini?')">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $uid ?>">
                                <div><label>Password baru (min. 8 karakter)</label><input type="password" name="password" required autocomplete="new-password"></div>
                                <button type="submit" class="btn d">Reset password</button>
                            </form>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div></div>
        <?= $pager ?>
    </section>

    <form method="POST" action="<?= e(url('users/store')) ?>" class="card">
        <?= csrf_field() ?>
        <div class="card-h"><h2>Tambah pengguna</h2></div>
        <div class="card-b stack">
            <div><label for="name">Nama</label><input id="name" name="name" value="<?= e(old('name')) ?>" required></div>
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e(old('email')) ?>" required></div>
            <div><label for="password">Password (min. 8 karakter)</label><input id="password" type="password" name="password" required autocomplete="new-password"></div>
            <div><label for="role">Peran</label>
                <select id="role" name="role">
                    <option value="admin">Admin dept</option><option value="dev">Developer (pantau)</option>
                </select></div>
            <div><label for="department_id">Dept (kosongkan untuk Developer)</label>
                <select id="department_id" name="department_id"><option value="">-</option>
                    <?php foreach ($departments as $dp): ?><option value="<?= (int) $dp['id'] ?>"><?= e($dp['code']) ?> - <?= e($dp['name']) ?></option><?php endforeach; ?>
                </select></div>
            <button type="submit" class="btn p">Simpan pengguna</button>
        </div>
    </form>
</div>
