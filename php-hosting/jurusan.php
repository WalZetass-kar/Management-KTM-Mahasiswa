<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$edit = $editId ? db_fetch('SELECT * FROM jurusan WHERE id = ?', [$editId]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = (string) ($_POST['action'] ?? 'save');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'delete') {
            $row = db_fetch('SELECT nama FROM jurusan WHERE id = ?', [$id]);
            if (!$row) {
                throw new RuntimeException('Jurusan tidak ditemukan.');
            }

            $used = db_fetch('SELECT COUNT(*) AS total FROM mahasiswa WHERE jurusan_id = ? OR jurusan = ?', [$id, $row['nama']]);
            if (($used['total'] ?? 0) > 0) {
                throw new RuntimeException('Jurusan masih digunakan mahasiswa.');
            }

            db_execute('DELETE FROM jurusan WHERE id = ?', [$id]);
            set_flash('success', 'Jurusan berhasil dihapus.');
            redirect('jurusan.php');
        }

        $kode = normalize_jurusan_code((string) ($_POST['kode_jurusan'] ?? ''), (string) ($_POST['nama'] ?? ''));
        $idJurusan = trim((string) ($_POST['id_jurusan'] ?? ''));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        if (strlen($nama) < 3) {
            throw new RuntimeException('Nama jurusan minimal 3 karakter.');
        }

        if ($kode === '') {
            throw new RuntimeException('Kode jurusan wajib diisi.');
        }

        if ($idJurusan === '') {
            $idJurusan = official_jurusan_id($kode) ?? '';
        }

        if ($idJurusan === '' || !preg_match('/^[A-Za-z0-9.-]{1,20}$/', $idJurusan)) {
            throw new RuntimeException('ID jurusan wajib diisi maksimal 20 karakter tanpa spasi.');
        }

        $duplicateCode = db_fetch(
            'SELECT id FROM jurusan WHERE (kode_jurusan = ? OR kode = ?) AND id <> ? LIMIT 1',
            [$kode, $kode, $id]
        );
        if ($duplicateCode) {
            throw new RuntimeException('Kode jurusan sudah digunakan.');
        }

        $duplicateIdJurusan = db_fetch(
            'SELECT id FROM jurusan WHERE id_jurusan = ? AND id <> ? LIMIT 1',
            [$idJurusan, $id]
        );
        if ($duplicateIdJurusan) {
            throw new RuntimeException('ID jurusan sudah digunakan.');
        }

        if ($id) {
            $old = db_fetch('SELECT nama FROM jurusan WHERE id = ?', [$id]);
            db_execute('UPDATE jurusan SET id_jurusan = ?, kode_jurusan = ?, kode = ?, nama = ? WHERE id = ?', [$idJurusan, $kode, $kode, $nama, $id]);
            if ($old) {
                db_execute('UPDATE mahasiswa SET jurusan = ? WHERE jurusan_id = ? OR jurusan = ?', [$nama, $id, $old['nama']]);
            }
            set_flash('success', 'Jurusan berhasil diperbarui.');
        } else {
            db_insert('INSERT INTO jurusan (id_jurusan, kode_jurusan, kode, nama) VALUES (?, ?, ?, ?)', [$idJurusan, $kode, $kode, $nama]);
            set_flash('success', 'Jurusan berhasil ditambahkan.');
        }

        redirect('jurusan.php');
    } catch (Throwable $error) {
        set_flash('error', $error->getMessage());
        redirect($id ? 'jurusan.php?id=' . $id : 'jurusan.php');
    }
}

$rows = db_fetch_all(
    'SELECT j.*, COUNT(m.id) AS jumlah_mahasiswa
     FROM jurusan j
     LEFT JOIN mahasiswa m ON m.jurusan_id = j.id OR m.jurusan = j.nama
     GROUP BY j.id
     ORDER BY CAST(NULLIF(j.id_jurusan, "") AS UNSIGNED), j.nama ASC'
);

render_header('Jurusan', 'jurusan');
?>

<section class="page-title toolbar">
    <div>
        <h1>Jurusan</h1>
        <p>Kelola program studi yang dapat dipilih pada data mahasiswa.</p>
    </div>
    <div class="actions">
        <label class="btn small" for="jurusan-form-toggle" role="button"><?= $edit ? 'Edit Jurusan' : 'Tambah Jurusan' ?></label>
        <?php if ($edit): ?>
            <a class="btn small secondary" href="<?= e(url('jurusan.php')) ?>">Batal Edit</a>
        <?php endif; ?>
    </div>
</section>

<input class="modal-toggle" id="jurusan-form-toggle" type="checkbox"<?= $edit ? ' checked' : '' ?> aria-hidden="true">
<div class="modal-layer">
    <label class="modal-backdrop" for="jurusan-form-toggle" aria-hidden="true"></label>
    <section class="modal-box" aria-label="<?= $edit ? 'Edit jurusan' : 'Tambah jurusan' ?>">
        <div class="modal-head">
            <div>
                <h2><?= $edit ? 'Edit Jurusan' : 'Tambah Jurusan' ?></h2>
                <p class="muted">Data jurusan dipakai di form mahasiswa dan KTM.</p>
            </div>
            <label class="modal-close" for="jurusan-form-toggle" aria-label="Tutup">x</label>
        </div>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) ($edit['id'] ?? 0)) ?>">
            <div class="field">
                <label for="id_jurusan">ID Jurusan</label>
                <input id="id_jurusan" name="id_jurusan" value="<?= e($edit['id_jurusan'] ?? '') ?>" maxlength="20" placeholder="Contoh: 22" required>
            </div>
            <div class="field">
                <label for="kode_jurusan">Kode Jurusan / Prodi</label>
                <input id="kode_jurusan" name="kode_jurusan" value="<?= e($edit['kode_jurusan'] ?? $edit['kode'] ?? '') ?>" maxlength="20" placeholder="MI" required>
            </div>
            <div class="field full">
                <label for="nama">Nama Jurusan</label>
                <input id="nama" name="nama" value="<?= e($edit['nama'] ?? '') ?>" placeholder="Contoh: Manajemen Informatika" required>
            </div>
            <div class="field full actions">
                <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Jurusan' ?></button>
                <?php if ($edit): ?>
                    <a class="btn secondary" href="<?= e(url('jurusan.php')) ?>">Batal</a>
                <?php else: ?>
                    <label class="btn secondary" for="jurusan-form-toggle" role="button">Batal</label>
                <?php endif; ?>
            </div>
        </form>
    </section>
</div>

<section class="panel list-panel flush-list">
    <div class="toolbar">
        <div>
            <h2>Daftar Jurusan</h2>
            <p class="muted">Program studi yang sudah tersedia.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Mahasiswa</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['id_jurusan'] ?: (string) $row['id']) ?></td>
                        <td><span class="badge"><?= e($row['kode_jurusan'] ?: $row['kode']) ?></span></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e((string) $row['jumlah_mahasiswa']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn small secondary" href="<?= e(url('jurusan.php?id=' . $row['id'])) ?>">Edit</a>
                                <form method="post" data-confirm-title="Hapus Jurusan" data-confirm-message="Jurusan <?= e($row['nama']) ?> akan dihapus jika belum dipakai mahasiswa. Lanjutkan?">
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
                    <tr><td colspan="5" class="empty">Belum ada data jurusan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>
