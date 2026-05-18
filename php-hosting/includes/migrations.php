<?php

declare(strict_types=1);

function schema_table_exists(string $table): bool
{
    try {
        $row = db_fetch(
            'SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        );

        return (int) ($row['total'] ?? 0) > 0;
    } catch (Throwable) {
        return false;
    }
}

function schema_column_exists(string $table, string $column): bool
{
    try {
        $row = db_fetch(
            'SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return (int) ($row['total'] ?? 0) > 0;
    } catch (Throwable) {
        return false;
    }
}

function schema_add_column_if_missing(string $table, string $column, string $definition): void
{
    if (!schema_table_exists($table) || schema_column_exists($table, $column)) {
        return;
    }

    db_execute("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}

function schema_normalize_jurusan_code(string $value, string $fallbackName, int $id): string
{
    $code = strtoupper((string) preg_replace('/[^A-Za-z0-9-]/', '', $value));
    if ($code === '') {
        $code = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $fallbackName));
    }

    $code = substr($code, 0, 20);
    if ($code === '') {
        $code = 'JUR' . $id;
    }

    return $code;
}

function run_schema_migrations(): void
{
    if (schema_table_exists('angkatan')) {
        schema_add_column_if_missing('angkatan', 'berlaku_sampai', 'VARCHAR(10) NULL AFTER `tahun`');
        db_execute(
            "UPDATE angkatan
             SET berlaku_sampai = CAST(CAST(tahun AS UNSIGNED) + 3 AS CHAR)
             WHERE (berlaku_sampai IS NULL OR berlaku_sampai = '')
               AND tahun REGEXP '^(19|20)[0-9]{2}$'"
        );
    }

    if (schema_table_exists('jurusan')) {
        schema_add_column_if_missing('jurusan', 'id_jurusan', 'VARCHAR(20) NULL AFTER `id`');
        schema_add_column_if_missing('jurusan', 'kode_jurusan', 'VARCHAR(20) NULL AFTER `id`');
        schema_add_column_if_missing('jurusan', 'kode', 'VARCHAR(50) NULL AFTER `kode_jurusan`');

        $rows = db_fetch_all('SELECT id, nama, kode, kode_jurusan, id_jurusan FROM jurusan ORDER BY id ASC');
        $usedCodes = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $code = schema_normalize_jurusan_code(
                (string) ($row['kode_jurusan'] ?: $row['kode'] ?: ''),
                (string) $row['nama'],
                $id
            );

            $baseCode = $code;
            $counter = 2;
            while (isset($usedCodes[$code])) {
                $suffix = (string) $counter;
                $code = substr($baseCode, 0, max(1, 20 - strlen($suffix))) . $suffix;
                $counter++;
            }

            $usedCodes[$code] = true;
            $displayId = trim((string) ($row['id_jurusan'] ?? ''));
            $officialId = official_jurusan_id($code);
            if ($officialId !== null) {
                $displayId = $officialId;
            } elseif ($displayId === '') {
                $displayId = (string) $id;
            }

            db_execute(
                'UPDATE jurusan SET id_jurusan = ?, kode_jurusan = ?, kode = COALESCE(NULLIF(kode, ""), ?) WHERE id = ?',
                [$displayId, $code, $code, $id]
            );
        }
    }

    if (schema_table_exists('mahasiswa')) {
        schema_add_column_if_missing('mahasiswa', 'alamat', 'TEXT NULL AFTER `agama`');
    }
}
