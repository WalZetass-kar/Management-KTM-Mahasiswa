<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$rows = db_fetch_all('SELECT nim, nama, jurusan, angkatan, alamat, no_hp, email, status, created_at FROM mahasiswa ORDER BY created_at DESC');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="mahasiswa-' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['nim', 'nama', 'jurusan', 'angkatan', 'alamat', 'no_hp', 'email', 'status', 'created_at']);

foreach ($rows as $row) {
    fputcsv($output, $row);
}

fclose($output);
