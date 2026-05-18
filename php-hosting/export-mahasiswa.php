<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$rows = db_fetch_all(
    'SELECT m.id, m.nim, m.nama, m.jurusan, m.angkatan, m.angkatan_id, m.alamat,
            COALESCE(NULLIF(j_id.nama, ""), NULLIF(j_name.nama, ""), m.jurusan) AS prodi,
            COALESCE(NULLIF(j_id.id_jurusan, ""), NULLIF(j_name.id_jurusan, ""), "") AS id_prodi,
            COALESCE(NULLIF(j_id.kode_jurusan, ""), NULLIF(j_id.kode, ""), NULLIF(j_name.kode_jurusan, ""), NULLIF(j_name.kode, ""), "") AS kode_prodi
     FROM mahasiswa m
     LEFT JOIN jurusan j_id ON j_id.id = m.jurusan_id
     LEFT JOIN jurusan j_name ON j_name.nama = m.jurusan
     ORDER BY m.created_at DESC'
);

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="mahasiswa-' . date('Y-m-d') . '.xls"');
header('Cache-Control: max-age=0');

echo "\xEF\xBB\xBF";
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #9ca3af; padding: 8px; vertical-align: top; mso-number-format: "\@"; }
        th { background: #00476f; color: #ffffff; font-weight: 700; text-align: left; }
        td.number { text-align: center; }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Prodi</th>
                <th>ID Prodi</th>
                <th>Kode Prodi</th>
                <th>Tahun Angkatan</th>
                <th>Berlaku Sampai</th>
                <th>Alamat</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $index => $row): ?>
                <tr>
                    <td class="number"><?= e((string) ($index + 1)) ?></td>
                    <td><?= e($row['nim']) ?></td>
                    <td><?= e($row['nama']) ?></td>
                    <td><?= e($row['prodi'] ?: '-') ?></td>
                    <td><?= e($row['id_prodi'] ?: '-') ?></td>
                    <td><?= e($row['kode_prodi'] ?: '-') ?></td>
                    <td><?= e($row['angkatan'] ?: '-') ?></td>
                    <td><?= e(ktm_valid_until($row['angkatan'] ?? null, $row['angkatan_id'] ?? null)) ?></td>
                    <td><?= e($row['alamat'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr>
                    <td colspan="9">Belum ada data mahasiswa.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
