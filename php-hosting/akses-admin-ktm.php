<?php

require_once __DIR__ . '/includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow', true);

if (current_admin()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $honeypot = trim((string) ($_POST['website'] ?? ''));
    $windowSeconds = 15 * 60;
    $maxAttempts = 5;
    $loginGuard = $_SESSION['login_guard'] ?? ['count' => 0, 'first_attempt' => time()];

    if (!is_array($loginGuard) || time() - (int) ($loginGuard['first_attempt'] ?? 0) > $windowSeconds) {
        $loginGuard = ['count' => 0, 'first_attempt' => time()];
    }

    if ((int) ($loginGuard['count'] ?? 0) >= $maxAttempts) {
        set_flash('error', 'Akses sementara dibatasi. Coba lagi beberapa menit lagi.');
        redirect(admin_login_path());
    }

    if ($honeypot !== '') {
        $loginGuard['count'] = $maxAttempts;
        $_SESSION['login_guard'] = $loginGuard;
        set_flash('error', 'Permintaan tidak dapat diproses.');
        redirect(admin_login_path());
    }

    if (attempt_login($email, $password)) {
        unset($_SESSION['login_guard']);
        set_flash('success', 'Login berhasil.');
        redirect('dashboard.php');
    }

    $loginGuard['count'] = (int) ($loginGuard['count'] ?? 0) + 1;
    $_SESSION['login_guard'] = $loginGuard;
    usleep(450000);
    set_flash('error', 'Akses admin tidak valid.');
    redirect(admin_login_path());
}

render_header('Akses Admin', 'login', true);
?>

<section class="panel login-panel">
    <div class="page-title">
        <h1>Akses Admin</h1>
        <p>Masuk dengan akun pengelola yang sudah terdaftar.</p>
    </div>
    <form method="post" class="grid" style="margin-top: 20px;" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field trap-field" aria-hidden="true">
            <label for="website">Website</label>
            <input id="website" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="username" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn" type="submit">Masuk</button>
    </form>
</section>

<?php render_footer(true); ?>
