<?php
$roleOptions = ['admin' => 'Admin dept', 'dev' => 'Super Admin'];
$o = isset($GLOBALS['__old']) && is_array($GLOBALS['__old']) ? $GLOBALS['__old'] : [];
$reopenCreate = empty($o['id']) && (isset($o['name']) || isset($o['email']));
$reopenManage = !empty($o['id']) ? [
    'id' => (string) $o['id'],
    'name' => isset($o['name']) ? (string) $o['name'] : '',
    'email' => isset($o['email']) ? (string) $o['email'] : '',
    'role' => isset($o['role']) ? (string) $o['role'] : 'admin',
    'dept' => isset($o['department_id']) ? (string) $o['department_id'] : '',
] : null;
?>
<div class="page-h">
    <div><h1>Pengguna</h1><p class="sub">Kelola akun admin departemen dan Super Admin.</p></div>
    <div class="acts">
        <button type="button" class="btn p" command="show-modal" commandfor="modal-user-create"><?= icon('plus') ?> Tambah pengguna</button>
    </div>
</div>

<section class="card flush">
    <div class="card-h"><h2>Daftar pengguna</h2><span class="mut small"><?= (int) $totalUsers ?> akun</span></div>
    <div class="card-b"><div class="tw"><table>
        <thead><tr><th style="width:3rem">No</th><th>Nama</th><th>Username / Email</th><th>Peran</th><th>Dept</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php $no = 1; foreach ($users as $x): $uid = (int) $x['id']; ?>
            <tr>
                <td class="num"><?= $no++ ?></td>
                <td><?= e($x['name']) ?></td>
                <td><?= e($x['email']) ?></td>
                <td><?= e(Auth::roleLabel($x)) ?></td>
                <td><?= e($x['dept_code'] ?: '-') ?></td>
                <td>
                    <button type="button" class="btn sm js-user-manage"
                            data-id="<?= $uid ?>"
                            data-name="<?= e($x['name']) ?>"
                            data-email="<?= e($x['email']) ?>"
                            data-role="<?= e($x['role']) ?>"
                            data-dept="<?= e((string) ($x['department_id'] ?: '')) ?>">
                        <?= icon('edit') ?> Kelola
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
    <?= $pager ?>
</section>

<dialog id="modal-user-create" class="modal" aria-labelledby="modal-user-create-title" closedby="any">
    <div class="modal-h">
        <h1 id="modal-user-create-title">Tambah pengguna</h1>
        <button type="button" class="modal-x" command="close" commandfor="modal-user-create" aria-label="Tutup">&times;</button>
    </div>
    <form method="POST" action="<?= e(url('users/store')) ?>">
        <div class="modal-b stack">
            <?= csrf_field() ?>
            <div><label for="create-name">Nama</label><input id="create-name" name="name" maxlength="100" value="<?= e(old('name')) ?>" required autofocus></div>
            <div><label for="create-email">Username / Email</label><input id="create-email" type="text" name="email" maxlength="190" value="<?= e(old('email')) ?>" required autocomplete="off"></div>
            <div><label for="create-password">Password (min. 8 karakter)</label><input id="create-password" type="password" name="password" required autocomplete="new-password"></div>
            <div><label for="create-role">Peran</label>
                <select id="create-role" name="role">
                    <option value="admin"<?= sel(old('role', 'admin') === 'admin') ?>>Admin dept</option>
                    <option value="dev"<?= sel(old('role') === 'dev') ?>>Super Admin</option>
                </select></div>
            <div><label for="create-dept">Dept (kosongkan untuk Super Admin)</label>
                <select id="create-dept" name="department_id"><option value="">-</option>
                    <?php foreach ($departments as $dp): ?><option value="<?= (int) $dp['id'] ?>"<?= sel((string) old('department_id') === (string) $dp['id']) ?>><?= e($dp['code']) ?> - <?= e($dp['name']) ?></option><?php endforeach; ?>
                </select></div>
        </div>
        <div class="modal-f">
            <button type="button" class="btn" command="close" commandfor="modal-user-create">Batal</button>
            <button type="submit" class="btn p">Simpan pengguna</button>
        </div>
    </form>
</dialog>

<dialog id="modal-user-manage" class="modal" aria-labelledby="modal-user-manage-title" closedby="any">
    <div class="modal-h">
        <h1 id="modal-user-manage-title">Kelola pengguna</h1>
        <button type="button" class="modal-x" command="close" commandfor="modal-user-manage" aria-label="Tutup">&times;</button>
    </div>
    <div class="modal-b stack">
        <form method="POST" action="<?= e(url('users/update')) ?>" class="stack">
            <?= csrf_field() ?><input type="hidden" name="id" id="manage-id-edit" value="">
            <div><label for="manage-name">Nama</label><input id="manage-name" name="name" maxlength="100" required></div>
            <div><label for="manage-email">Username / Email</label><input id="manage-email" type="text" name="email" maxlength="190" required autocomplete="off"></div>
            <div><label for="manage-role">Peran</label>
                <select id="manage-role" name="role">
                    <?php foreach ($roleOptions as $k => $lab): ?>
                        <option value="<?= e($k) ?>"><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label for="manage-dept">Dept (kosongkan untuk Super Admin)</label>
                <select id="manage-dept" name="department_id">
                    <option value="">-</option>
                    <?php foreach ($departments as $dp): ?>
                        <option value="<?= (int) $dp['id'] ?>"><?= e($dp['code']) ?> - <?= e($dp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><button type="submit" class="btn p block">Simpan perubahan</button></div>
        </form>

        <form method="POST" action="<?= e(url('users/password')) ?>" class="sub-form stack"
              data-confirm-title="Reset password akun?"
              data-confirm-message="Password baru akan langsung menggantikan password lama akun ini."
              data-confirm-ok="Ya, reset password"
              data-confirm-tone="danger">
            <?= csrf_field() ?><input type="hidden" name="id" id="manage-id-pass" value="">
            <div><label for="manage-password">Password baru (min. 8 karakter)</label><input id="manage-password" type="password" name="password" required autocomplete="new-password"></div>
            <div><button type="submit" class="btn d block">Reset password</button></div>
        </form>
    </div>
    <div class="modal-f">
        <button type="button" class="btn" command="close" commandfor="modal-user-manage">Tutup</button>
    </div>
</dialog>

<script>
    (function () {
        var manageDlg = document.getElementById('modal-user-manage');
        var manageTitle = document.getElementById('modal-user-manage-title');
        var idEdit = document.getElementById('manage-id-edit');
        var idPass = document.getElementById('manage-id-pass');
        var nameInp = document.getElementById('manage-name');
        var emailInp = document.getElementById('manage-email');
        var roleSel = document.getElementById('manage-role');
        var deptSel = document.getElementById('manage-dept');
        var passInp = document.getElementById('manage-password');
        var createRole = document.getElementById('create-role');
        var createDept = document.getElementById('create-dept');

        function syncDept(roleEl, deptEl) {
            var isDev = roleEl.value === 'dev';
            if (isDev) { deptEl.value = ''; }
            deptEl.disabled = isDev;
            deptEl.required = !isDev;
        }
        createRole.addEventListener('change', function () { syncDept(createRole, createDept); });
        roleSel.addEventListener('change', function () { syncDept(roleSel, deptSel); });
        syncDept(createRole, createDept);

        function openManageModal(d) {
            idEdit.value = d.id || '';
            idPass.value = d.id || '';
            nameInp.value = d.name || '';
            emailInp.value = d.email || '';
            roleSel.value = d.role || 'admin';
            deptSel.value = d.dept || '';
            syncDept(roleSel, deptSel);
            passInp.value = '';
            manageTitle.textContent = 'Kelola: ' + (d.name || 'Pengguna');
            manageDlg.showModal();
            nameInp.focus();
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.js-user-manage');
            if (!btn) { return; }
            openManageModal(btn.dataset);
        });

        <?php if ($reopenCreate): ?>
        document.getElementById('modal-user-create').showModal();
        <?php elseif ($reopenManage): ?>
        openManageModal(<?= json_encode($reopenManage) ?>);
        <?php endif; ?>
    })();
</script>
