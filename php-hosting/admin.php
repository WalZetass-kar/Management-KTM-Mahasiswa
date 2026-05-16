<?php

require_once __DIR__ . '/includes/bootstrap.php';

$currentAdmin = require_super_admin();

$roles = valid_admin_roles();
$editId = isset($_GET['id']) ? (string) $_GET['id'] : '';
$edit = $editId !== '' ? db_fetch('SELECT id, username, email, role FROM user_profiles WHERE id = ? LIMIT 1', [$editId]) : null;

if ($editId !== '' && !$edit) {
    set_flash('error', 'Akun admin tidak ditemukan.');
    redirect('admin.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? 'save');
    $id = trim((string) ($_POST['id'] ?? ''));

    try {
        if ($action === 'delete') {
            $target = db_fetch('SELECT id, role FROM user_profiles WHERE id = ? LIMIT 1', [$id]);
            if (!$target) {
                throw new RuntimeException('Akun admin tidak ditemukan.');
            }

            if ($id === (string) $currentAdmin['id']) {
                throw new RuntimeException('Akun yang sedang digunakan tidak bisa dihapus.');
            }

            if ($target['role'] === 'super_admin') {
                $superTotal = db_fetch("SELECT COUNT(*) AS total FROM user_profiles WHERE role = 'super_admin'")['total'] ?? 0;
                if ((int) $superTotal <= 1) {
                    throw new RuntimeException('Super Admin terakhir tidak bisa dihapus.');
                }
            }

            db_execute('DELETE FROM user_profiles WHERE id = ?', [$id]);
            set_flash('success', 'Akun admin berhasil dihapus.');
            redirect('admin.php');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $role = (string) ($_POST['role'] ?? 'admin');
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $isEdit = $id !== '';

        if (strlen($username) < 3 || strlen($username) > 50) {
            throw new RuntimeException('Username harus 3-50 karakter.');
        }

        if (!preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
            throw new RuntimeException('Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email admin tidak valid.');
        }

        if (!in_array($role, $roles, true)) {
            throw new RuntimeException('Role admin tidak valid.');
        }

        if (!$isEdit || $password !== '') {
            if (strlen($password) < 8) {
                throw new RuntimeException('Password minimal 8 karakter.');
            }

            if ($password !== $passwordConfirm) {
                throw new RuntimeException('Konfirmasi password tidak sama.');
            }
        }

        $existing = db_fetch(
            'SELECT id FROM user_profiles WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1',
            [$username, $email, $isEdit ? $id : '']
        );

        if ($existing) {
            throw new RuntimeException('Username atau email sudah digunakan.');
        }

        if ($isEdit) {
            $target = db_fetch('SELECT id, role FROM user_profiles WHERE id = ? LIMIT 1', [$id]);
            if (!$target) {
                throw new RuntimeException('Akun admin tidak ditemukan.');
            }

            if ($target['role'] === 'super_admin' && $role !== 'super_admin') {
                $superTotal = db_fetch("SELECT COUNT(*) AS total FROM user_profiles WHERE role = 'super_admin'")['total'] ?? 0;
                if ((int) $superTotal <= 1) {
                    throw new RuntimeException('Super Admin terakhir tidak bisa diubah menjadi Admin.');
                }
            }

            if ($password !== '') {
                db_execute(
                    'UPDATE user_profiles SET username = ?, email = ?, role = ?, password_hash = ?, updated_at = NOW() WHERE id = ?',
                    [$username, $email, $role, password_hash($password, PASSWORD_DEFAULT), $id]
                );
            } else {
                db_execute(
                    'UPDATE user_profiles SET username = ?, email = ?, role = ?, updated_at = NOW() WHERE id = ?',
                    [$username, $email, $role, $id]
                );
            }

            set_flash('success', 'Akun admin berhasil diperbarui.');
            redirect('admin.php');
        }

        db_insert(
            'INSERT INTO user_profiles (id, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)',
            [uuid_v4(), $username, $email, password_hash($password, PASSWORD_DEFAULT), $role]
        );

        set_flash('success', 'Akun admin berhasil ditambahkan.');
        redirect('admin.php');
    } catch (Throwable $error) {
        set_flash('error', $error->getMessage());
        redirect($id !== '' && $action !== 'delete' ? 'admin.php?id=' . urlencode($id) : 'admin.php');
    }
}

$admins = db_fetch_all(
    'SELECT id, username, email, role, last_sign_in_at, created_at
     FROM user_profiles
     ORDER BY created_at DESC'
);

render_header('Kelola Admin', 'admin');
?>

<section class="page-title toolbar">
    <div>
        <h1>Kelola Admin</h1>
        <p>Akun yang memiliki akses ke sistem manajemen KTM.</p>
    </div>
    <div class="actions">
        <label class="btn small" for="admin-form-toggle" role="button"><?= $edit ? 'Edit Admin' : 'Tambah Admin' ?></label>
        <?php if ($edit): ?>
            <a class="btn small secondary" href="<?= e(url('admin.php')) ?>">Batal Edit</a>
        <?php endif; ?>
    </div>
</section>

<input class="modal-toggle" id="admin-form-toggle" type="checkbox"<?= $edit ? ' checked' : '' ?> aria-hidden="true">
<div class="modal-layer">
    <label class="modal-backdrop" for="admin-form-toggle" aria-hidden="true"></label>
    <section class="modal-box modal-box-wide" aria-label="<?= $edit ? 'Edit akun admin' : 'Tambah akun admin' ?>">
        <div class="modal-head">
            <div>
                <h2><?= $edit ? 'Edit Akun Admin' : 'Tambah Akun Admin' ?></h2>
                <p class="muted"><?= $edit ? 'Perbarui data akun pengelola.' : 'Buat akun baru dengan role Admin atau Super Admin.' ?></p>
            </div>
            <label class="modal-close" for="admin-form-toggle" aria-label="Tutup">x</label>
        </div>
        <form method="post" class="form-grid" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= e((string) ($edit['id'] ?? '')) ?>">
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" value="<?= e($edit['username'] ?? '') ?>" minlength="3" maxlength="50" autocomplete="off" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e($edit['email'] ?? '') ?>" autocomplete="off" required>
            </div>
            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <?php foreach ($roles as $item): ?>
                        <option value="<?= e($item) ?>"<?= selected((string) ($edit['role'] ?? 'admin'), $item) ?>><?= e(format_admin_role($item)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="password">Password <?= $edit ? 'Baru' : '' ?></label>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password"<?= $edit ? '' : ' required' ?>>
            </div>
            <div class="field">
                <label for="password_confirm">Konfirmasi Password</label>
                <input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password"<?= $edit ? '' : ' required' ?>>
            </div>
            <div class="field full actions">
                <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Admin' ?></button>
                <?php if ($edit): ?>
                    <a class="btn secondary" href="<?= e(url('admin.php')) ?>">Batal</a>
                <?php else: ?>
                    <label class="btn secondary" for="admin-form-toggle" role="button">Batal</label>
                <?php endif; ?>
            </div>
        </form>
    </section>
</div>

<section class="panel list-panel flush-list">
    <div class="toolbar">
        <div>
            <h2>Daftar Admin</h2>
            <p class="muted">Akun yang memiliki akses ke sistem manajemen KTM.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Login Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $row): ?>
                    <tr>
                        <td><?= e($row['username']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><span class="badge <?= e($row['role'] === 'super_admin' ? 'success' : '') ?>"><?= e(format_admin_role($row['role'])) ?></span></td>
                        <td><?= e(format_date($row['last_sign_in_at'] ?? null)) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn small secondary" href="<?= e(url('admin.php?id=' . urlencode((string) $row['id']))) ?>">Edit</a>
                                <form method="post" data-confirm-title="Hapus Admin" data-confirm-message="Akun admin <?= e($row['username']) ?> akan dihapus permanen. Lanjutkan?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                    <button class="btn small danger" type="submit"<?= $row['id'] === $currentAdmin['id'] ? ' disabled' : '' ?>>Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$admins): ?>
                    <tr><td colspan="5" class="empty">Belum ada akun admin.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>
