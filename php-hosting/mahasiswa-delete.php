<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    set_flash('error', 'ID mahasiswa tidak valid.');
    redirect('mahasiswa.php');
}

$student = db_fetch('SELECT foto_url FROM mahasiswa WHERE id = ?', [$id]);
if (!$student) {
    set_flash('error', 'Mahasiswa tidak ditemukan.');
    redirect('mahasiswa.php');
}

db_execute('DELETE FROM mahasiswa WHERE id = ?', [$id]);

if (!empty($student['foto_url']) && str_starts_with($student['foto_url'], 'uploads/mahasiswa/')) {
    $file = APP_ROOT . '/' . $student['foto_url'];
    if (is_file($file)) {
        @unlink($file);
    }
}

set_flash('success', 'Mahasiswa berhasil dihapus.');
redirect('mahasiswa.php');
