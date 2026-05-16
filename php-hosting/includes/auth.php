<?php

declare(strict_types=1);

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    return db_fetch(
        'SELECT id, username, email, role, photo_url, last_sign_in_at, created_at
         FROM user_profiles
         WHERE id = ?',
        [$_SESSION['admin_id']]
    );
}

function require_admin(): array
{
    $admin = current_admin();

    if (!$admin) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        redirect(admin_login_path());
    }

    return $admin;
}

function require_super_admin(): array
{
    $admin = require_admin();

    if (!is_super_admin($admin)) {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini hanya untuk Super Admin.');
    }

    return $admin;
}

function attempt_login(string $email, string $password): bool
{
    $admin = db_fetch('SELECT * FROM user_profiles WHERE email = ? LIMIT 1', [$email]);

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    db_execute('UPDATE user_profiles SET last_sign_in_at = NOW() WHERE id = ?', [$admin['id']]);

    return true;
}

function logout_admin(): void
{
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}

function is_super_admin(?array $admin = null): bool
{
    $admin = $admin ?: current_admin();

    return ($admin['role'] ?? '') === 'super_admin';
}
