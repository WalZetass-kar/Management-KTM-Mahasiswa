<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$search = trim((string) ($_GET['search'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$jurusanFilter = trim((string) ($_GET['jurusan'] ?? ''));
$angkatanFilter = trim((string) ($_GET['angkatan'] ?? ''));
$photoFilter = trim((string) ($_GET['photo'] ?? ''));

$where = ['1=1'];
$params = [];

if ($search !== '') {
    $where[] = '(nama LIKE ? OR nim LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($status !== '') {
    $where[] = 'status = ?';
    $params[] = $status;
}

if ($jurusanFilter !== '') {
    $where[] = 'jurusan = ?';
    $params[] = $jurusanFilter;
}

if ($angkatanFilter !== '') {
    $where[] = 'angkatan = ?';
    $params[] = $angkatanFilter;
}

if ($photoFilter === 'missing') {
    $where[] = "(foto_url IS NULL OR foto_url = '')";
} elseif ($photoFilter === 'ready') {
    $where[] = "(foto_url IS NOT NULL AND foto_url <> '')";
}

$students = db_fetch_all(
    'SELECT * FROM mahasiswa WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC',
    $params
);
$jurusanList = db_fetch_all('SELECT nama, id_jurusan, kode_jurusan, kode FROM jurusan ORDER BY CAST(NULLIF(id_jurusan, "") AS UNSIGNED), nama ASC');
$angkatanList = db_fetch_all('SELECT tahun FROM angkatan ORDER BY tahun DESC');

render_header('Data Mahasiswa', 'mahasiswa');
?>

<section class="page-title toolbar">
    <div>
        <h1>Data Mahasiswa</h1>
        <p>Kelola data mahasiswa untuk penerbitan KTM.</p>
    </div>
    <a class="btn" href="<?= e(url('mahasiswa-form.php')) ?>">Tambah Mahasiswa</a>
</section>

<section class="panel filter-panel">
    <form method="get" class="filter-grid">
        <div class="field">
            <label for="search">Cari nama atau NIM</label>
            <input id="search" name="search" value="<?= e($search) ?>" placeholder="Nama atau NIM">
        </div>
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <?php foreach (all_mahasiswa_statuses() as $item): ?>
                    <option value="<?= e($item) ?>"<?= selected($status, $item) ?>><?= e($item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="jurusan">Jurusan</label>
            <select id="jurusan" name="jurusan">
                <option value="">Semua Jurusan</option>
                <?php foreach ($jurusanList as $item): ?>
                    <?php $jurusanLabel = implode(' - ', array_filter([(string) ($item['id_jurusan'] ?? ''), (string) ($item['kode_jurusan'] ?: $item['kode'] ?: ''), (string) $item['nama']])); ?>
                    <option value="<?= e($item['nama']) ?>"<?= selected($jurusanFilter, $item['nama']) ?>><?= e($jurusanLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="angkatan">Angkatan</label>
            <select id="angkatan" name="angkatan">
                <option value="">Semua Angkatan</option>
                <?php foreach ($angkatanList as $item): ?>
                    <option value="<?= e($item['tahun']) ?>"<?= selected($angkatanFilter, $item['tahun']) ?>><?= e($item['tahun']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="photo">Foto KTM</label>
            <select id="photo" name="photo">
                <option value="">Semua Foto</option>
                <option value="ready"<?= selected($photoFilter, 'ready') ?>>Sudah Ada</option>
                <option value="missing"<?= selected($photoFilter, 'missing') ?>>Belum Ada</option>
            </select>
        </div>
        <div class="filter-actions">
            <button class="btn small" type="submit">Filter</button>
            <a class="btn small secondary" href="<?= e(url('mahasiswa.php')) ?>">Reset</a>
            <a class="btn small secondary" href="<?= e(url('export-mahasiswa.php')) ?>">Export Excel</a>
        </div>
    </form>
</section>

<section class="table-wrap" style="margin-top: 18px;">
    <table>
        <thead>
            <tr>
                <th>NIM</th>
                <th>Foto</th>
                <th>Nama</th>
                <th>Jurusan</th>
                <th>Angkatan</th>
                <th>Status</th>
                <th>No HP</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $student): ?>
                <?php
                    $photoUrl = ensure_local_upload($student['foto_url'] ?? null);
                    $photoExists = local_upload_exists($photoUrl);
                ?>
                <tr>
                    <td><?= e($student['nim']) ?></td>
                    <td>
                        <?php if ($photoExists): ?>
                            <img class="student-photo-thumb" src="<?= e(url((string) $photoUrl)) ?>" alt="Foto <?= e($student['nama']) ?>">
                        <?php elseif ($photoUrl): ?>
                            <span class="badge warning">File hilang</span>
                        <?php else: ?>
                            <span class="badge warning">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($student['nama']) ?></td>
                    <td><?= e($student['jurusan'] ?? '-') ?></td>
                    <td><?= e($student['angkatan'] ?? '-') ?></td>
                    <td><span class="badge <?= e($student['status']) ?>"><?= e($student['status']) ?></span></td>
                    <td><?= e($student['no_hp']) ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn small secondary" href="<?= e(url('ktm-detail.php?nim=' . urlencode($student['nim']))) ?>">KTM</a>
                            <a class="btn small secondary" href="<?= e(url('mahasiswa-form.php?id=' . $student['id'])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('mahasiswa-delete.php')) ?>" data-confirm-title="Hapus Mahasiswa" data-confirm-message="Data mahasiswa <?= e($student['nama']) ?> akan dihapus permanen. Lanjutkan?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e((string) $student['id']) ?>">
                                <button class="btn small danger" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$students): ?>
                <tr><td colspan="8" class="empty">Tidak ada data mahasiswa.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<?php render_footer(); ?>
