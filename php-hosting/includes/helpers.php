<?php

declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    global $config;

    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $baseUrl = rtrim((string) config('base_url', ''), '/');
    $path = ltrim($path, '/');

    if ($path !== '') {
        $fragment = '';
        $fragmentPosition = strpos($path, '#');
        if ($fragmentPosition !== false) {
            $fragment = substr($path, $fragmentPosition);
            $path = substr($path, 0, $fragmentPosition);
        }

        $query = '';
        $queryPosition = strpos($path, '?');
        if ($queryPosition !== false) {
            $query = substr($path, $queryPosition);
            $path = substr($path, 0, $queryPosition);
        }

        if (str_ends_with($path, '.php')) {
            $path = substr($path, 0, -4);
        }

        $path .= $query . $fragment;
    }

    return $baseUrl . ($path ? '/' . $path : '');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi form tidak valid. Silakan kembali dan coba lagi.');
    }
}

function flash(string $key): ?string
{
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);

    return is_string($value) ? $value : null;
}

function set_flash(string $key, string $value): void
{
    $_SESSION['flash'][$key] = $value;
}

function active_statuses(): array
{
    return ['Aktif'];
}

function all_mahasiswa_statuses(): array
{
    return ['Menunggu', 'Aktif', 'Tidak Aktif', 'Cuti', 'Alumni'];
}

function selected(string $current, string $expected): string
{
    return $current === $expected ? ' selected' : '';
}

function valid_admin_roles(): array
{
    return ['admin', 'super_admin'];
}

function format_admin_role(string $role): string
{
    return ucwords(str_replace('_', ' ', $role));
}

function uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function format_date(?string $date): string
{
    if (!$date) {
        return '-';
    }

    return date('d M Y', strtotime($date));
}

function ktm_angkatan_row(?string $angkatan, int|string|null $angkatanId = null): ?array
{
    static $cacheById = [];
    static $cacheByYear = [];

    try {
        $id = (int) ($angkatanId ?? 0);
        if ($id > 0) {
            if (!array_key_exists($id, $cacheById)) {
                $cacheById[$id] = db_fetch('SELECT tahun, berlaku_sampai FROM angkatan WHERE id = ? LIMIT 1', [$id]);
            }

            if ($cacheById[$id]) {
                return $cacheById[$id];
            }
        }

        $year = trim((string) $angkatan);
        if ($year === '') {
            return null;
        }

        if (!array_key_exists($year, $cacheByYear)) {
            $cacheByYear[$year] = db_fetch('SELECT tahun, berlaku_sampai FROM angkatan WHERE tahun = ? LIMIT 1', [$year]);
        }

        return $cacheByYear[$year] ?: null;
    } catch (Throwable) {
        return null;
    }
}

function ktm_extract_year(?string $value): ?string
{
    if (!$value || !preg_match('/\b(19|20)\d{2}\b/', $value, $matches)) {
        return null;
    }

    return $matches[0];
}

function ktm_valid_until_year(?string $angkatan, int|string|null $angkatanId = null): ?string
{
    $row = ktm_angkatan_row($angkatan, $angkatanId);
    $storedYear = ktm_extract_year($row['berlaku_sampai'] ?? null);
    if ($storedYear) {
        return $storedYear;
    }

    $year = ktm_extract_year($row['tahun'] ?? $angkatan);
    if (!$year) {
        return null;
    }

    return (string) ((int) $year + 3);
}

function ktm_valid_start_year(?string $angkatan, int|string|null $angkatanId = null): ?string
{
    $row = ktm_angkatan_row($angkatan, $angkatanId);

    return ktm_extract_year($row['tahun'] ?? $angkatan);
}

function ktm_valid_until(?string $angkatan, int|string|null $angkatanId = null): string
{
    $year = ktm_valid_until_year($angkatan, $angkatanId);
    if (!$year) {
        return '-';
    }

    return '31 Desember ' . $year;
}

function ktm_valid_start_short(?string $angkatan, int|string|null $angkatanId = null): string
{
    $year = ktm_valid_start_year($angkatan, $angkatanId);
    if (!$year) {
        return '-';
    }

    return '06/' . substr($year, -2);
}

function ktm_valid_until_short(?string $angkatan, int|string|null $angkatanId = null): string
{
    $year = ktm_valid_until_year($angkatan, $angkatanId);
    if (!$year) {
        return '-';
    }

    return '12/' . substr($year, -2);
}

function normalize_jurusan_code(string $value, string $fallbackName = ''): string
{
    $code = strtoupper((string) preg_replace('/[^A-Za-z0-9-]/', '', $value));
    if ($code === '') {
        $code = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $fallbackName));
    }

    return substr($code, 0, 20);
}

function official_jurusan_id(string $kode): ?string
{
    return match (strtoupper(trim($kode))) {
        'HM' => '21',
        'MI' => '22',
        'KA' => '23',
        'AB' => '24',
        default => null,
    };
}

function ktm_name_class(?string $name): string
{
    $normalized = trim((string) preg_replace('/\s+/', ' ', (string) $name));
    $length = function_exists('mb_strlen') ? mb_strlen($normalized, 'UTF-8') : strlen($normalized);

    if ($length >= 38) {
        return 'ktm-name ktm-name-tight';
    }

    if ($length >= 28) {
        return 'ktm-name ktm-name-compact';
    }

    return 'ktm-name';
}

function admin_login_path(): string
{
    return 'akses-admin-ktm.php';
}

function ktm_settings_defaults(): array
{
    return [
        'campus_name' => 'Politeknik LP3I Bandung Kampus Pekanbaru',
        'card_title' => 'Student ID Card',
        'card_subtitle' => 'Politeknik LP3I Bandung Kampus Pekanbaru',
        'footer_label' => 'Berlaku sampai',
        'signature_city' => 'Pekanbaru',
        'signature_role' => 'Direktur',
        'back_title' => 'Informasi Kartu',
        'back_instruction_1' => 'Kartu ini milik mahasiswa Politeknik LP3I Pekanbaru dan apabila ditemukan, harap dikembalikan kepada LP3I Pekanbaru.',
        'back_instruction_2' => 'Kartu ini tidak dapat dipindahtangankan.',
        'back_instruction_3' => 'Penggunaan kartu ini diatur dan tunduk pada ketentuan yang berlaku di LP3I Pekanbaru.',
        'contact_line' => 'Politeknik LP3I Pekanbaru',
        'address_line' => 'Jl. Taman Sari No.11 Kel. Tangkerang Selatan, Kec. Bukit Raya, Pekanbaru',
        'instagram_url' => 'https://instagram.com/lp3ipekanbaru',
        'facebook_url' => '',
        'youtube_url' => '',
        'tiktok_url' => '',
        'back_background_url' => '',
        'primary_color' => '#00476f',
        'accent_color' => '#f5b323',
    ];
}

function ktm_settings_path(): string
{
    return APP_ROOT . '/storage/ktm-settings.json';
}

function ktm_settings(): array
{
    $defaults = ktm_settings_defaults();
    $settings = $defaults;
    $path = ktm_settings_path();

    if (is_file($path)) {
        $stored = json_decode((string) file_get_contents($path), true);
        if (is_array($stored)) {
            $settings = array_merge($settings, array_intersect_key($stored, $defaults));
        }
    }

    try {
        $rows = db_fetch_all('SELECT setting_key, setting_value FROM ktm_settings');
        if ($rows) {
            $dbSettings = [];
            foreach ($rows as $row) {
                $dbSettings[(string) $row['setting_key']] = (string) $row['setting_value'];
            }
            $settings = array_merge($settings, array_intersect_key($dbSettings, $defaults));
        }
    } catch (Throwable) {
        return $settings;
    }

    return $settings;
}

function save_ktm_settings(array $input): void
{
    $defaults = ktm_settings_defaults();
    $settings = [];

    foreach ($defaults as $key => $default) {
        $value = trim((string) ($input[$key] ?? $default));

        if (str_ends_with($key, '_color')) {
            $settings[$key] = preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $default;
            continue;
        }

        if ($key === 'back_background_url') {
            $settings[$key] = preg_match('/^uploads\/ktm\/[A-Za-z0-9.-]+\.(jpg|png|webp)$/', $value) ? $value : $default;
            continue;
        }

        if (str_ends_with($key, '_url')) {
            $settings[$key] = $value === '' || filter_var($value, FILTER_VALIDATE_URL) ? $value : $default;
            continue;
        }

        $settings[$key] = substr($value !== '' ? $value : $default, 0, 260);
    }

    $dir = dirname(ktm_settings_path());
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Folder pengaturan KTM tidak bisa dibuat.');
    }

    if (file_put_contents(ktm_settings_path(), json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
        throw new RuntimeException('Pengaturan KTM tidak bisa disimpan.');
    }

    try {
        foreach ($settings as $key => $value) {
            db_execute(
                'INSERT INTO ktm_settings (setting_key, setting_value, setting_group)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)',
                [$key, $value, 'ktm']
            );
        }
    } catch (Throwable) {
        // File JSON tetap menjadi fallback jika tabel pengaturan belum tersedia.
    }
}

function upload_ktm_background(array $file, ?string $oldPath = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $oldPath;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload background belakang KTM gagal.');
    }

    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new RuntimeException('Ukuran background maksimal 3MB.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Background harus berformat JPG, PNG, atau WEBP.');
    }

    $uploadDir = APP_ROOT . '/uploads/ktm';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Folder upload background tidak bisa dibuat.');
    }

    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $target = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Gagal menyimpan background belakang KTM.');
    }

    if ($oldPath && str_starts_with($oldPath, 'uploads/ktm/')) {
        $oldFile = APP_ROOT . '/' . $oldPath;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    $relativePath = 'uploads/ktm/' . $filename;

    return $relativePath;
}

function render_ktm_social_icons(array $settings): void
{
    $socialIcons = ['facebook', 'instagram', 'threads', 'youtube', 'tiktok'];
    ?>
    <div class="ktm-back-socials" aria-label="Media sosial kampus">
        <div class="social-row">
            <span class="social-icons" aria-hidden="true">
                <?php foreach ($socialIcons as $icon): ?>
                    <span class="social-icon <?= e($icon) ?>"><?= ktm_social_icon_svg($icon) ?></span>
                <?php endforeach; ?>
            </span>
            <span class="social-name">lp3ipekanbaru</span>
        </div>
        <div class="social-row social-website">
            <span class="social-icon globe" aria-hidden="true"><?= ktm_social_icon_svg('globe') ?></span>
            <span class="social-name">www.lp3ipekanbaru.ac.id</span>
        </div>
    </div>
    <?php
}

function render_ktm_feature_badges(): void
{
    $badges = [
        ['icon' => 'placement', 'label' => 'Fasilitas Penempatan Kerja'],
        ['icon' => 'partner', 'label' => 'Menjalin Lebih Dari 100 Perusahaan'],
        ['icon' => 'skill', 'label' => 'Pendidikan Berbasis Keahlian & Keterampilan'],
        ['icon' => 'practice', 'label' => 'Perkuliahan Praktek 70%'],
    ];
    ?>
    <div class="ktm-back-badges" aria-label="Keunggulan kampus">
        <?php foreach ($badges as $badge): ?>
            <div class="ktm-back-badge">
                <span class="ktm-back-badge-icon" aria-hidden="true"><?= ktm_feature_badge_svg($badge['icon']) ?></span>
                <span><?= e($badge['label']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function ktm_social_icon_svg(string $icon): string
{
    return match ($icon) {
        'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="5.2"></rect><circle cx="12" cy="12" r="4.1"></circle><circle cx="17.2" cy="6.8" r="1.2"></circle></svg>',
        'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14.2 8.4V6.9c0-.7.5-1.1 1.3-1.1h1.6V3.2c-.8-.1-1.7-.2-2.5-.2-2.6 0-4.3 1.6-4.3 4.5v.9H7.5v3h2.8V21h3.2v-9.6h2.7l.5-3h-3.2z"></path></svg>',
        'threads' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M16.8 10.7c-.4-3-2-4.6-4.8-4.6-3.1 0-5.1 2.2-5.1 5.9 0 3.8 2.1 6 5.4 6 2.4 0 4-1.1 4-2.9 0-1.6-1.2-2.5-3.1-2.5-1.7 0-2.8.8-2.8 2 0 1.1.9 1.8 2.2 1.8 1.9 0 3.5-1.5 3.5-3.7 0-3.7-2-6.1-5-6.1"></path></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="2.8" y="6.4" width="18.4" height="11.2" rx="3.2"></rect><path class="social-cut" d="M10 9.3v5.4l5.1-2.7z"></path></svg>',
        'tiktok' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.2 3c.3 2.3 1.7 3.7 4 4v3.1c-1.5 0-2.8-.5-4-1.3v5.9c0 3.6-2.3 6.2-5.7 6.2-3 0-5.3-2.1-5.3-5 0-3.2 2.5-5.2 5.9-5v3.2c-1.5-.2-2.6.5-2.6 1.8 0 1.1.9 1.9 2 1.9 1.4 0 2.3-.9 2.3-2.8V3z"></path></svg>',
        'globe' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.8"></circle><path d="M3.2 12h17.6M12 3.2c2.3 2.5 3.4 5.4 3.4 8.8s-1.1 6.3-3.4 8.8M12 3.2C9.7 5.7 8.6 8.6 8.6 12s1.1 6.3 3.4 8.8"></path></svg>',
        default => '',
    };
}

function ktm_feature_badge_svg(string $icon): string
{
    return match ($icon) {
        'placement' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect x="9" y="10" width="30" height="20" rx="2"></rect><path d="M15 35h18M20 30v5M28 30v5M17 16h14M17 22h10M30 24h7v11H23V24h7M29 24v-3h2v3"></path></svg>',
        'partner' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path d="M9 15h9l6 6 6-6h9v18H9z"></path><path d="M18 15l-5 7 9 8 4-4M30 15l5 7-9 8-4-4M17 35h14"></path></svg>',
        'skill' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path d="M6 18l18-8 18 8-18 8z"></path><path d="M14 23v9c5 4 15 4 20 0v-9M40 20v13"></path></svg>',
        'practice' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><circle cx="24" cy="13" r="5"></circle><path d="M15 34c1-7 17-7 18 0M11 22a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM3 35c1-6 12-6 14-1M37 22a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM31 34c2-5 13-5 14 1"></path></svg>',
        default => '',
    };
}

function upload_mahasiswa_photo(array $file, ?string $oldPath = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $oldPath;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload foto gagal.');
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 2MB.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Foto harus berformat JPG, PNG, atau WEBP.');
    }

    $uploadDir = APP_ROOT . '/uploads/mahasiswa';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Folder upload tidak bisa dibuat.');
    }

    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $target = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('Gagal menyimpan foto.');
    }

    if ($oldPath && str_starts_with($oldPath, 'uploads/mahasiswa/')) {
        $oldFile = APP_ROOT . '/' . $oldPath;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    $relativePath = 'uploads/mahasiswa/' . $filename;

    return $relativePath;
}

function save_mahasiswa_cropped_photo(string $dataUrl, ?string $oldPath = null): ?string
{
    if ($dataUrl === '') {
        return $oldPath;
    }

    if (!preg_match('/^data:image\/jpeg;base64,([A-Za-z0-9+\/=]+)$/', $dataUrl, $matches)) {
        throw new RuntimeException('Data crop foto tidak valid.');
    }

    $binary = base64_decode($matches[1], true);
    if ($binary === false) {
        throw new RuntimeException('Data crop foto tidak bisa dibaca.');
    }

    if (strlen($binary) > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto hasil crop maksimal 2MB.');
    }

    $uploadDir = APP_ROOT . '/uploads/mahasiswa';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Folder upload tidak bisa dibuat.');
    }

    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.jpg';
    $target = $uploadDir . '/' . $filename;

    if (file_put_contents($target, $binary) === false) {
        throw new RuntimeException('Gagal menyimpan foto hasil crop.');
    }

    if ($oldPath && str_starts_with($oldPath, 'uploads/mahasiswa/')) {
        $oldFile = APP_ROOT . '/' . $oldPath;
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    return 'uploads/mahasiswa/' . $filename;
}

function ensure_local_upload(?string $relativePath): ?string
{
    if (!$relativePath) {
        return $relativePath;
    }

    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (!str_starts_with($relativePath, 'uploads/')) {
        return $relativePath;
    }

    $localFile = APP_ROOT . '/' . $relativePath;
    if (is_file($localFile)) {
        return $relativePath;
    }

    return $relativePath;
}

function local_upload_exists(?string $relativePath): bool
{
    $relativePath = ensure_local_upload($relativePath);
    if (!$relativePath) {
        return false;
    }

    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (!str_starts_with($relativePath, 'uploads/')) {
        return false;
    }

    return is_file(APP_ROOT . '/' . $relativePath);
}
