<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = $editId ? db_fetch('SELECT * FROM angkatan WHERE id = ?', [$editId]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? 'save');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            $row = db_fetch('SELECT tahun FROM angkatan WHERE id = ?', [$id]);
            if (!$row) {
                throw new RuntimeException('Angkatan tidak ditemukan.');
            }

            $used = db_fetch('SELECT COUNT(*) AS total FROM mahasiswa WHERE angkatan_id = ? OR angkatan = ?', [$id, $row['tahun']]);
            if (($used['total'] ?? 0) > 0) {
                throw new RuntimeException('Angkatan masih digunakan mahasiswa.');
            }

            db_execute('DELETE FROM angkatan WHERE id = ?', [$id]);
            set_flash('success', 'Angkatan berhasil dihapus.');
            redirect('angkatan.php');
        }

        $tahun = trim((string) ($_POST['tahun'] ?? ''));
        $berlakuSampai = trim((string) ($_POST['berlaku_sampai'] ?? ''));
        $nama = trim((string) ($_POST['nama_angkatan'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'Aktif');
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if (!preg_match('/^\d{4}$/', $tahun)) {
            throw new RuntimeException('Tahun harus 4 digit.');
        }

        if ($berlakuSampai === '') {
            $berlakuSampai = (string) ((int) $tahun + 3);
        }

        if (!preg_match('/^\d{4}$/', $berlakuSampai)) {
            throw new RuntimeException('Berlaku sampai harus 4 digit tahun.');
        }

        if ((int) $berlakuSampai < (int) $tahun) {
            throw new RuntimeException('Berlaku sampai tidak boleh lebih kecil dari tahun angkatan.');
        }

        if ($nama === '') {
            $nama = 'Angkatan ' . $tahun;
        }

        if (!in_array($status, ['Aktif', 'Tidak Aktif'], true)) {
            $status = 'Aktif';
        }

        if ($id) {
            $old = db_fetch('SELECT tahun FROM angkatan WHERE id = ?', [$id]);
            db_execute(
                'UPDATE angkatan SET tahun = ?, berlaku_sampai = ?, nama_angkatan = ?, status = ?, keterangan = ? WHERE id = ?',
                [$tahun, $berlakuSampai, $nama, $status, $keterangan ?: null, $id]
            );
            if ($old) {
                db_execute('UPDATE mahasiswa SET angkatan = ? WHERE angkatan_id = ? OR angkatan = ?', [$tahun, $id, $old['tahun']]);
            }
            set_flash('success', 'Angkatan berhasil diperbarui.');
        } else {
            db_insert(
                'INSERT INTO angkatan (tahun, berlaku_sampai, nama_angkatan, status, keterangan) VALUES (?, ?, ?, ?, ?)',
                [$tahun, $berlakuSampai, $nama, $status, $keterangan ?: null]
            );
            set_flash('success', 'Angkatan berhasil ditambahkan.');
        }

        redirect('angkatan.php');
    } catch (Throwable $error) {
        set_flash('error', $error->getMessage());
        redirect($id ? 'angkatan.php?id=' . $id : 'angkatan.php');
    }
}

$rows = db_fetch_all(
    'SELECT a.*, COUNT(m.id) AS jumlah_mahasiswa
     FROM angkatan a
     LEFT JOIN mahasiswa m ON m.angkatan_id = a.id OR m.angkatan = a.tahun
     GROUP BY a.id
     ORDER BY a.tahun DESC'
);

render_header('Angkatan', 'angkatan');
?>

<section class="page-title toolbar">
    <div>
        <h1>Angkatan</h1>
        <p>Kelola tahun masuk mahasiswa dan status angkatan.</p>
    </div>
    <div class="actions">
        <label class="btn small" for="angkatan-form-toggle" role="button"><?= $edit ? 'Edit Angkatan' : 'Tambah Angkatan' ?></label>
        <?php if ($edit): ?>
            <a class="btn small secondary" href="<?= e(url('angkatan.php')) ?>">Batal Edit</a>
        <?php endif; ?>
    </div>
</section>

<input class="modal-toggle" id="angkatan-form-toggle" type="checkbox"<?= $edit ? ' checked' : '' ?> aria-hidden="true">
<div class="modal-layer">
    <label class="modal-backdrop" for="angkatan-form-toggle" aria-hidden="true"></label>
    <section class="modal-box" aria-label="<?= $edit ? 'Edit angkatan' : 'Tambah angkatan' ?>">
        <div class="modal-head">
            <div>
                <h2><?= $edit ? 'Edit Angkatan' : 'Tambah Angkatan' ?></h2>
                <p class="muted">Tahun masuk dan masa berlaku dipakai otomatis di KTM.</p>
            </div>
            <label class="modal-close" for="angkatan-form-toggle" aria-label="Tutup">x</label>
        </div>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) ($edit['id'] ?? 0)) ?>">
            <div class="field">
                <label for="tahun">Tahun</label>
                <input id="tahun" name="tahun" value="<?= e($edit['tahun'] ?? '') ?>" maxlength="4" placeholder="2026" required>
            </div>
            <div class="field">
                <label for="berlaku_sampai">Berlaku Sampai</label>
                <input id="berlaku_sampai" name="berlaku_sampai" value="<?= e($edit['berlaku_sampai'] ?? '') ?>" maxlength="4" placeholder="2029" required>
            </div>
            <div class="field">
                <label for="nama_angkatan">Nama Angkatan</label>
                <input id="nama_angkatan" name="nama_angkatan" value="<?= e($edit['nama_angkatan'] ?? '') ?>" placeholder="Angkatan 2026">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="Aktif"<?= selected((string) ($edit['status'] ?? 'Aktif'), 'Aktif') ?>>Aktif</option>
                    <option value="Tidak Aktif"<?= selected((string) ($edit['status'] ?? ''), 'Tidak Aktif') ?>>Tidak Aktif</option>
                </select>
            </div>
            <div class="field">
                <label for="keterangan">Keterangan</label>
                <input id="keterangan" name="keterangan" value="<?= e($edit['keterangan'] ?? '') ?>" placeholder="Opsional">
            </div>
            <div class="field full actions">
                <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Angkatan' ?></button>
                <?php if ($edit): ?>
                    <a class="btn secondary" href="<?= e(url('angkatan.php')) ?>">Batal</a>
                <?php else: ?>
                    <label class="btn secondary" for="angkatan-form-toggle" role="button">Batal</label>
                <?php endif; ?>
            </div>
        </form>
    </section>
</div>

<section class="panel list-panel flush-list">
    <div class="toolbar">
        <div>
            <h2>Daftar Angkatan</h2>
            <p class="muted">Tahun masuk mahasiswa yang sudah tersedia.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tahun</th>
                    <th>Berlaku Sampai</th>
                    <th>Nama</th>
                    <th>Status</th>
                    <th>Mahasiswa</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['tahun']) ?></td>
                        <td><?= e($row['berlaku_sampai'] ?: ((string) ((int) $row['tahun'] + 3))) ?></td>
                        <td><?= e($row['nama_angkatan']) ?></td>
                        <td><span class="badge <?= e($row['status'] === 'Aktif' ? 'success' : '') ?>"><?= e($row['status']) ?></span></td>
                        <td><?= e((string) $row['jumlah_mahasiswa']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn small secondary" href="<?= e(url('angkatan.php?id=' . $row['id'])) ?>">Edit</a>
                                <form method="post" data-confirm-title="Hapus Angkatan" data-confirm-message="Angkatan <?= e($row['tahun']) ?> akan dihapus jika belum dipakai mahasiswa. Lanjutkan?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                    <button class="btn small danger" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="empty">Belum ada data angkatan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>
