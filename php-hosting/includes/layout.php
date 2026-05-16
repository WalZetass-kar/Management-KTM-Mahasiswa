<?php

declare(strict_types=1);

function render_header(string $title, string $active = '', bool $publicLayout = false): void
{
    $admin = current_admin();
    $appName = (string) config('app_name', 'Management KTM Mahasiswa');
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'description' => 'Ringkasan data kampus', 'href' => 'dashboard.php', 'icon' => 'DB', 'auth' => true],
        ['key' => 'ktm-settings', 'label' => 'Desain KTM', 'description' => 'Atur tampilan kartu', 'href' => 'ktm-settings.php', 'icon' => 'KTM', 'auth' => true],
        ['key' => 'mahasiswa', 'label' => 'Mahasiswa', 'description' => 'Kelola data dan status', 'href' => 'mahasiswa.php', 'icon' => 'MHS', 'auth' => true],
        ['key' => 'jurusan', 'label' => 'Jurusan', 'description' => 'Program studi tersedia', 'href' => 'jurusan.php', 'icon' => 'JUR', 'auth' => true],
        ['key' => 'angkatan', 'label' => 'Angkatan', 'description' => 'Tahun masuk mahasiswa', 'href' => 'angkatan.php', 'icon' => 'ANG', 'auth' => true],
        ['key' => 'admin', 'label' => 'Admin', 'description' => 'Tambah akun pengelola', 'href' => 'admin.php', 'icon' => 'ADM', 'auth' => true, 'super_admin' => true],
    ];
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - <?= e($appName) ?></title>
        <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
    </head>
    <body>
        <?php if ($publicLayout): ?>
        <header class="public-topbar">
            <a class="public-brand" href="<?= e(url('index.php')) ?>">
                <img src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                <span><?= e($appName) ?></span>
            </a>
        </header>
        <main class="public-container">
            <?php foreach (['success', 'error'] as $type): ?>
                <?php if ($message = flash($type)): ?>
                    <div class="alert <?= e($type) ?>"><?= e($message) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="app-shell">
            <input class="sidebar-toggle" id="sidebar-toggle" type="checkbox" aria-hidden="true">
            <aside class="sidebar">
                <a class="brand" href="<?= e(url('index.php')) ?>">
                    <img src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                    <span class="brand-copy">
                        <strong><?= e($appName) ?></strong>
                        <small>LP3I Pekanbaru</small>
                    </span>
                </a>
                <nav class="sidebar-nav">
                    <?php foreach ($navItems as $item): ?>
                        <?php if (($item['auth'] ?? false) && !$admin) continue; ?>
                        <?php if (($item['super_admin'] ?? false) && !is_super_admin($admin)) continue; ?>
                        <a class="<?= $active === $item['key'] ? 'active' : '' ?>" href="<?= e(url($item['href'])) ?>"<?= $active === $item['key'] ? ' aria-current="page"' : '' ?>>
                            <span class="nav-icon"><?= e($item['icon']) ?></span>
                            <span class="nav-copy">
                                <strong><?= e($item['label']) ?></strong>
                                <small><?= e($item['description']) ?></small>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="sidebar-footer">
                    <?php if ($admin): ?>
                        <div class="admin-mini">
                            <span class="admin-avatar"><?= e(strtoupper(substr((string) $admin['username'], 0, 1))) ?></span>
                            <span class="admin-copy">
                                <strong><?= e($admin['username']) ?></strong>
                                <small><?= e(format_admin_role((string) $admin['role'])) ?></small>
                            </span>
                        </div>
                        <a class="logout-link" href="<?= e(url('logout.php')) ?>">Logout</a>
                    <?php else: ?>
                        <a class="btn sidebar-login <?= $active === 'login' ? 'active' : '' ?>" href="<?= e(url(admin_login_path())) ?>">Login Admin</a>
                    <?php endif; ?>
                </div>
            </aside>
            <label class="sidebar-backdrop" for="sidebar-toggle" aria-hidden="true"></label>
            <div class="main-shell">
                <header class="topbar">
                    <label class="mobile-menu-btn" for="sidebar-toggle" aria-label="Buka menu">
                        <span></span>
                        <span></span>
                        <span></span>
                    </label>
                    <div class="topbar-copy">
                        <span class="topbar-kicker">Politeknik LP3I Pekanbaru</span>
                        <h1><?= e($title) ?></h1>
                    </div>
                </header>
                <main class="container">
            <?php foreach (['success', 'error'] as $type): ?>
                <?php if ($message = flash($type)): ?>
                    <div class="alert <?= e($type) ?>"><?= e($message) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php
}

function render_footer(bool $publicLayout = false): void
{
    if ($publicLayout) {
        $settings = ktm_settings();
        $contactLine = (string) ($settings['contact_line'] ?? 'Politeknik LP3I Pekanbaru');
        $addressLine = (string) ($settings['address_line'] ?? 'Jl. Taman Sari No.11 Kel. Tangkerang Selatan, Kec. Bukit Raya, Pekanbaru');
        $instagramUrl = trim((string) ($settings['instagram_url'] ?? 'https://instagram.com/lp3ipekanbaru'));
        $websiteUrl = 'https://www.lp3ipekanbaru.ac.id';
        ?>
        </main>
        <footer class="public-footer">
            <div class="public-footer-inner">
                <div class="public-footer-brand">
                    <img src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                    <div>
                        <strong><?= e((string) config('app_name', 'Management KTM Mahasiswa')) ?></strong>
                        <span>Politeknik LP3I Pekanbaru</span>
                    </div>
                </div>
                <div class="public-footer-info">
                    <strong>Generate & Cetak E-KTM</strong>
                    <span>Generate kartu, validasi data, lalu cetak atau simpan PDF.</span>
                </div>
                <div class="public-footer-contact">
                    <strong>Kontak Kampus</strong>
                    <span><?= e($contactLine) ?></span>
                    <span><?= e($addressLine) ?></span>
                    <div class="public-footer-links">
                        <?php if ($instagramUrl !== ''): ?>
                            <a href="<?= e($instagramUrl) ?>" target="_blank" rel="noopener">Instagram @lp3ipekanbaru</a>
                        <?php endif; ?>
                        <a href="<?= e($websiteUrl) ?>" target="_blank" rel="noopener">Website LP3I Pekanbaru</a>
                    </div>
                </div>
                <div class="public-footer-meta">
                    <span>KTM berlaku sesuai periode akademik kampus.</span>
                    <span>Data dikelola oleh bagian administrasi kampus.</span>
                </div>
            </div>
        </footer>
    </body>
    </html>
        <?php
        return;
    }

    ?>
                </main>
            </div>
        </div>
        <div class="confirm-modal" id="confirm-delete-modal" aria-hidden="true">
            <div class="confirm-backdrop" data-confirm-cancel></div>
            <section class="confirm-box" role="dialog" aria-modal="true" aria-labelledby="confirm-delete-title" aria-describedby="confirm-delete-message">
                <div class="confirm-icon" aria-hidden="true">!</div>
                <div>
                    <h2 id="confirm-delete-title">Hapus Data</h2>
                    <p id="confirm-delete-message">Data akan dihapus permanen. Lanjutkan?</p>
                </div>
                <div class="confirm-actions">
                    <button class="btn secondary" type="button" data-confirm-cancel>Batal</button>
                    <button class="btn danger" type="button" id="confirm-delete-submit">Hapus</button>
                </div>
            </section>
        </div>
        <script>
        (() => {
          const modal = document.getElementById('confirm-delete-modal');
          const title = document.getElementById('confirm-delete-title');
          const message = document.getElementById('confirm-delete-message');
          const submitButton = document.getElementById('confirm-delete-submit');
          let pendingForm = null;

          if (!modal || !title || !message || !submitButton) {
            return;
          }

          const closeModal = () => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            pendingForm = null;
          };

          document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage || form.dataset.confirmed === 'true') {
              return;
            }

            event.preventDefault();
            pendingForm = form;
            title.textContent = form.dataset.confirmTitle || 'Hapus Data';
            message.textContent = form.dataset.confirmMessage;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            submitButton.focus();
          });

          submitButton.addEventListener('click', () => {
            if (!pendingForm) {
              closeModal();
              return;
            }

            pendingForm.dataset.confirmed = 'true';
            pendingForm.requestSubmit();
          });

          modal.querySelectorAll('[data-confirm-cancel]').forEach((item) => {
            item.addEventListener('click', closeModal);
          });

          document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
              closeModal();
            }
          });
        })();
        </script>
    </body>
    </html>
    <?php
}

function render_stat_card(string $label, string|int $value, string $hint = ''): void
{
    ?>
    <div class="stat-card">
        <span><?= e($label) ?></span>
        <strong><?= e((string) $value) ?></strong>
        <?php if ($hint): ?><small><?= e($hint) ?></small><?php endif; ?>
    </div>
    <?php
}
