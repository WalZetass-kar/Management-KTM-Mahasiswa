<?php

require_once __DIR__ . '/includes/bootstrap.php';

$admin = require_admin();

$recent = db_fetch_all('SELECT * FROM mahasiswa ORDER BY updated_at DESC, created_at DESC LIMIT 8');
$activeStatuses = active_statuses();
$photoSummary = db_fetch(
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN foto_url IS NULL OR foto_url = "" THEN 1 ELSE 0 END) AS missing
     FROM mahasiswa
     WHERE status IN (' . placeholders($activeStatuses) . ')',
    $activeStatuses
) ?: ['total' => 0, 'missing' => 0];
$photoTotal = (int) ($photoSummary['total'] ?? 0);
$photoMissing = (int) ($photoSummary['missing'] ?? 0);
$photoReady = max(0, $photoTotal - $photoMissing);
$photoPercent = $photoTotal > 0 ? (int) round(($photoReady / $photoTotal) * 100) : 0;
$missingPhotoRows = db_fetch_all(
    'SELECT id, nim, nama, jurusan
     FROM mahasiswa
     WHERE status IN (' . placeholders($activeStatuses) . ')
       AND (foto_url IS NULL OR foto_url = "")
     ORDER BY updated_at DESC, created_at DESC
     LIMIT 5',
    $activeStatuses
);
$byYear = db_fetch_all(
    "SELECT COALESCE(NULLIF(angkatan, ''), 'Tidak Ada') AS label, COUNT(*) AS total
     FROM mahasiswa
     GROUP BY label
     ORDER BY label ASC"
);
$byMajor = db_fetch_all(
    "SELECT COALESCE(NULLIF(jurusan, ''), 'Tidak Ada') AS label, COUNT(*) AS total
     FROM mahasiswa
     GROUP BY label
     ORDER BY label ASC"
);
$majorCounts = [];
foreach ($byMajor as $row) {
    $majorCounts[strtolower(trim((string) $row['label']))] = (int) $row['total'];
}
$majorSpecs = [
    [
        'label' => 'Management Informatika',
        'aliases' => ['manajemen informatika', 'management informatika'],
        'color' => '#16a34a',
    ],
    [
        'label' => 'Administrasi Bisnis',
        'aliases' => ['administrasi bisnis'],
        'color' => '#2563eb',
    ],
    [
        'label' => 'Komputerisasi Akuntansi',
        'aliases' => ['komputerisasi akuntansi'],
        'color' => '#f5b323',
    ],
    [
        'label' => 'Hubungan Masyarakat',
        'aliases' => ['hubungan masyarakat', 'hubungan masyarakan'],
        'color' => '#dc2626',
    ],
];
$majorBars = array_map(static function (array $spec) use ($majorCounts): array {
    $total = 0;
    foreach ($spec['aliases'] as $alias) {
        $total += $majorCounts[$alias] ?? 0;
    }

    return [
        'label' => $spec['label'],
        'total' => $total,
        'color' => $spec['color'],
    ];
}, $majorSpecs);
$majorMax = max(array_map(static fn (array $row): int => (int) $row['total'], $majorBars) ?: [0]);
$majorMax = max(1, $majorMax);
$majorGrandTotal = array_sum(array_map(static fn (array $row): int => (int) $row['total'], $majorBars));
$makeLineChart = static function (array $rows): array {
    $width = 620;
    $height = 270;
    $padLeft = 48;
    $padRight = 24;
    $padTop = 28;
    $padBottom = 42;
    $rawMax = max(array_map(static fn (array $row): int => (int) $row['total'], $rows) ?: [0]);
    $max = max(4, $rawMax);
    $max = (int) (ceil($max / 4) * 4);
    $plotWidth = $width - $padLeft - $padRight;
    $plotHeight = $height - $padTop - $padBottom;
    $count = count($rows);
    $points = [];
    $ticks = [];

    for ($i = 0; $i <= 4; $i++) {
        $value = (int) round(($max / 4) * $i);
        $y = ($height - $padBottom) - (($value / $max) * $plotHeight);
        $ticks[] = [
            'value' => $value,
            'y' => round($y, 2),
        ];
    }

    foreach ($rows as $index => $row) {
        $x = $count > 1 ? $padLeft + ($plotWidth / ($count - 1)) * $index : $padLeft + ($plotWidth / 2);
        $y = ($height - $padBottom) - (((int) $row['total'] / $max) * $plotHeight);
        $points[] = [
            'x' => round($x, 2),
            'y' => round($y, 2),
            'labelY' => round(max(16, $y - 12), 2),
            'label' => (string) $row['label'],
            'total' => (int) $row['total'],
        ];
    }

    $line = implode(' ', array_map(static fn (array $point): string => $point['x'] . ',' . $point['y'], $points));
    $area = $points
        ? $points[0]['x'] . ',' . ($height - $padBottom) . ' ' . $line . ' ' . $points[array_key_last($points)]['x'] . ',' . ($height - $padBottom)
        : '';

    return [
        'width' => $width,
        'height' => $height,
        'padLeft' => $padLeft,
        'padRight' => $padRight,
        'padTop' => $padTop,
        'padBottom' => $padBottom,
        'baseline' => $height - $padBottom,
        'plotRight' => $width - $padRight,
        'points' => $points,
        'ticks' => $ticks,
        'line' => $line,
        'area' => $area,
    ];
};
$yearChart = $makeLineChart($byYear);
$quickActions = [
    ['label' => 'Mahasiswa', 'description' => 'Tambah data mahasiswa baru', 'href' => 'mahasiswa-form.php', 'icon' => 'MHS'],
    ['label' => 'Jurusan', 'description' => 'Tambah program studi', 'href' => 'jurusan.php', 'icon' => 'JUR'],
    ['label' => 'Angkatan', 'description' => 'Tambah tahun angkatan', 'href' => 'angkatan.php', 'icon' => 'ANG'],
];

if (is_super_admin($admin)) {
    $quickActions[] = ['label' => 'Admin', 'description' => 'Tambah akun pengelola', 'href' => 'admin.php', 'icon' => 'ADM'];
}

render_header('Dashboard', 'dashboard');
?>

<section class="page-title toolbar">
    <div>
        <h1>Dashboard</h1>
        <p>Selamat datang, <?= e($admin['username']) ?>.</p>
    </div>
    <div class="actions">
        <a class="btn small secondary" href="<?= e(url('index.php')) ?>">Cek KTM Publik</a>
        <a class="btn small secondary" href="<?= e(url('ktm-settings.php')) ?>">Edit Desain KTM</a>
        <label class="btn small" for="quick-add-toggle" role="button">+ Tambah</label>
    </div>
</section>

<input class="modal-toggle" id="quick-add-toggle" type="checkbox" aria-hidden="true">
<div class="modal-layer">
    <label class="modal-backdrop" for="quick-add-toggle" aria-hidden="true"></label>
    <section class="modal-box" aria-label="Tambah data">
        <div class="modal-head">
            <div>
                <h2>Tambah Data</h2>
                <p class="muted">Pilih data yang ingin ditambahkan.</p>
            </div>
            <label class="modal-close" for="quick-add-toggle" aria-label="Tutup">x</label>
        </div>
        <div class="quick-add-grid">
            <?php foreach ($quickActions as $item): ?>
                <a class="quick-add-item" href="<?= e(url($item['href'])) ?>">
                    <span class="nav-icon"><?= e($item['icon']) ?></span>
                    <span>
                        <strong><?= e($item['label']) ?></strong>
                        <small><?= e($item['description']) ?></small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="panel health-panel">
    <div class="toolbar">
        <div>
            <h2>Kelengkapan Foto KTM</h2>
            <p class="muted"><?= e((string) $photoReady) ?> dari <?= e((string) $photoTotal) ?> mahasiswa aktif sudah memiliki foto.</p>
        </div>
        <a class="btn small secondary" href="<?= e(url('mahasiswa.php?photo=missing')) ?>">Lihat Belum Ada Foto</a>
    </div>
    <div class="health-meter" style="--progress: <?= e((string) $photoPercent) ?>%;">
        <span></span>
    </div>
    <?php if ($missingPhotoRows): ?>
        <div class="photo-missing-list">
            <?php foreach ($missingPhotoRows as $row): ?>
                <a href="<?= e(url('mahasiswa-form.php?id=' . $row['id'])) ?>">
                    <strong><?= e($row['nim']) ?></strong>
                    <span><?= e($row['nama']) ?><?= !empty($row['jurusan']) ? ' - ' . e($row['jurusan']) : '' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty">Semua mahasiswa aktif sudah memiliki foto KTM.</p>
    <?php endif; ?>
</section>

<section class="grid cols-2 dashboard-charts">
    <div class="panel">
        <div class="toolbar">
            <div>
                <h2>Mahasiswa Menurut Tahun</h2>
                <p class="muted">Distribusi data berdasarkan angkatan.</p>
            </div>
        </div>
        <div class="line-chart">
            <?php if ($yearChart['points']): ?>
                <svg class="line-svg" viewBox="0 0 <?= e((string) $yearChart['width']) ?> <?= e((string) $yearChart['height']) ?>" role="img" aria-label="Grafik mahasiswa menurut tahun">
                    <?php foreach ($yearChart['ticks'] as $tick): ?>
                        <line class="line-grid" x1="<?= e((string) $yearChart['padLeft']) ?>" y1="<?= e((string) $tick['y']) ?>" x2="<?= e((string) $yearChart['plotRight']) ?>" y2="<?= e((string) $tick['y']) ?>"></line>
                        <text class="line-y-label" x="14" y="<?= e((string) (((float) $tick['y']) + 4)) ?>"><?= e((string) $tick['value']) ?></text>
                    <?php endforeach; ?>
                    <?php foreach ($yearChart['points'] as $point): ?>
                        <line class="line-marker" x1="<?= e((string) $point['x']) ?>" y1="<?= e((string) $yearChart['padTop']) ?>" x2="<?= e((string) $point['x']) ?>" y2="<?= e((string) $yearChart['baseline']) ?>"></line>
                    <?php endforeach; ?>
                    <line class="line-axis" x1="<?= e((string) $yearChart['padLeft']) ?>" y1="<?= e((string) $yearChart['baseline']) ?>" x2="<?= e((string) $yearChart['plotRight']) ?>" y2="<?= e((string) $yearChart['baseline']) ?>"></line>
                    <polygon class="line-area" points="<?= e($yearChart['area']) ?>"></polygon>
                    <polyline class="line-stroke" points="<?= e($yearChart['line']) ?>"></polyline>
                    <?php foreach ($yearChart['points'] as $point): ?>
                        <text class="line-value" x="<?= e((string) $point['x']) ?>" y="<?= e((string) $point['labelY']) ?>"><?= e((string) $point['total']) ?></text>
                        <circle class="line-dot" cx="<?= e((string) $point['x']) ?>" cy="<?= e((string) $point['y']) ?>" r="5"></circle>
                    <?php endforeach; ?>
                </svg>
                <div class="line-labels">
                    <?php foreach ($yearChart['points'] as $point): ?>
                        <span><strong><?= e((string) $point['total']) ?></strong><?= e($point['label']) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!$byYear): ?>
                <p class="empty">Belum ada data mahasiswa.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="toolbar">
            <div>
                <h2>Mahasiswa Menurut Jurusan</h2>
                <p class="muted">Grafik jurusan utama dengan warna tetap.</p>
            </div>
        </div>
        <div class="major-chart" aria-label="Grafik mahasiswa menurut jurusan">
            <?php foreach ($majorBars as $bar): ?>
                <?php
                    $percent = $majorMax > 0 ? (int) round(((int) $bar['total'] / $majorMax) * 100) : 0;
                    $share = $majorGrandTotal > 0 ? (int) round(((int) $bar['total'] / $majorGrandTotal) * 100) : 0;
                ?>
                <div class="major-bar-row" style="--bar-color: <?= e($bar['color']) ?>; --bar-width: <?= e((string) $percent) ?>%;">
                    <div class="major-bar-meta">
                        <span class="major-color-dot"></span>
                        <strong><?= e($bar['label']) ?></strong>
                        <small><?= e((string) $share) ?>%</small>
                    </div>
                    <div class="major-bar-track"><span></span></div>
                    <strong class="major-bar-total"><?= e((string) $bar['total']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="panel" style="margin-top: 22px;">
    <div class="toolbar">
        <div>
            <h2>Data Terbaru</h2>
            <p class="muted">Mahasiswa yang terakhir ditambahkan atau diperbarui.</p>
        </div>
        <a class="btn secondary" href="<?= e(url('mahasiswa.php')) ?>">Lihat Semua</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th>Jurusan</th>
                    <th>Angkatan</th>
                    <th>Status</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><?= e($row['nim']) ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['jurusan'] ?? '-') ?></td>
                        <td><?= e($row['angkatan'] ?? '-') ?></td>
                        <td><span class="badge <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                        <td><?= e(format_date($row['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recent): ?>
                    <tr><td colspan="6" class="empty">Belum ada data mahasiswa.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>
