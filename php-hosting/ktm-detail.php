<?php

require_once __DIR__ . '/includes/bootstrap.php';

$nim = trim((string) ($_GET['nim'] ?? ''));
if ($nim === '') {
    redirect('index.php');
}

$statuses = active_statuses();
$student = null;
$lookupError = null;

try {
    $student = db_fetch(
        'SELECT m.*,
                COALESCE(NULLIF(j_id.id_jurusan, ""), NULLIF(j_name.id_jurusan, ""), "") AS id_jurusan,
                COALESCE(NULLIF(j_id.kode_jurusan, ""), NULLIF(j_id.kode, ""), NULLIF(j_name.kode_jurusan, ""), NULLIF(j_name.kode, ""), "") AS kode_jurusan,
                COALESCE(NULLIF(a_id.berlaku_sampai, ""), NULLIF(a_year.berlaku_sampai, ""), "") AS berlaku_sampai
         FROM mahasiswa m
         LEFT JOIN jurusan j_id ON j_id.id = m.jurusan_id
         LEFT JOIN jurusan j_name ON j_name.nama = m.jurusan
         LEFT JOIN angkatan a_id ON a_id.id = m.angkatan_id
         LEFT JOIN angkatan a_year ON a_year.tahun = m.angkatan
         WHERE m.nim = ? AND m.status IN (' . placeholders($statuses) . ')
         LIMIT 1',
        array_merge([$nim], $statuses)
    );
} catch (Throwable) {
    $lookupError = 'Data KTM belum bisa diakses karena koneksi database tidak tersedia.';
}

if ($student) {
    $student['foto_url'] = ensure_local_upload($student['foto_url'] ?? null);
}

$ktmSettings = ktm_settings();
$ktmSettings['back_background_url'] = ensure_local_upload($ktmSettings['back_background_url'] ?? null);
$backStyle = !empty($ktmSettings['back_background_url']) ? "--ktm-back-bg: url('" . e(url($ktmSettings['back_background_url'])) . "');" : '';
$studentPhotoUrl = $student ? ensure_local_upload($student['foto_url'] ?? null) : null;
$hasStudentPhoto = local_upload_exists($studentPhotoUrl);
$validUntil = $student ? ktm_valid_until($student['angkatan'] ?? null, $student['angkatan_id'] ?? null) : '-';
$validUntilYear = $student ? (ktm_valid_until_year($student['angkatan'] ?? null, $student['angkatan_id'] ?? null) ?? '-') : '-';
$printFileName = $student ? 'E-KTM-' . preg_replace('/[^A-Za-z0-9.-]+/', '-', (string) $student['nim']) : 'E-KTM-LP3I';

render_header('Detail E-KTM Mahasiswa', 'home', true);
?>

<?php if (!$student): ?>
    <section class="public-detail-empty">
        <a class="public-back-link" href="<?= e(url('index.php')) ?>">Kembali ke pencarian</a>
    </section>
    <div class="public-alert-modal is-open" role="dialog" aria-modal="true" aria-labelledby="ktm-alert-title">
        <div class="public-alert-backdrop"></div>
        <section class="public-alert-box">
            <span class="public-alert-icon" aria-hidden="true">!</span>
            <h2 id="ktm-alert-title"><?= $lookupError ? 'Data belum bisa ditampilkan' : 'NIM tidak ditemukan' ?></h2>
            <p>
                <?php if ($lookupError): ?>
                    <?= e($lookupError) ?>
                <?php else: ?>
                    NIM <strong><?= e($nim) ?></strong> belum terdaftar sebagai mahasiswa aktif. Periksa kembali NIM atau hubungi admin kampus.
                <?php endif; ?>
            </p>
            <a class="btn primary-action" href="<?= e(url('index.php')) ?>">Coba Lagi</a>
        </section>
    </div>
<?php else: ?>
    <section class="public-detail-shell">
        <div class="public-detail-copy">
            <a class="public-back-link" href="<?= e(url('index.php')) ?>">Cari NIM lain</a>
            <span class="public-kicker">Detail KTM Mahasiswa</span>
            <h1><?= e($student['nama']) ?></h1>
            <p>Data berikut digunakan untuk preview dan download KTM digital mahasiswa aktif Politeknik LP3I Pekanbaru.</p>

            <div class="student-summary">
                <div>
                    <span>NIM</span>
                    <strong><?= e($student['nim']) ?></strong>
                </div>
                <div>
                    <span>Prodi</span>
                    <strong><?= e($student['jurusan'] ?? '-') ?></strong>
                </div>
                <div>
                    <span>ID Prodi</span>
                    <strong><?= e($student['id_jurusan'] ?: '-') ?></strong>
                </div>
                <div>
                    <span>Kode Prodi</span>
                    <strong><?= e($student['kode_jurusan'] ?: '-') ?></strong>
                </div>
                <div>
                    <span>Tahun Angkatan</span>
                    <strong><?= e($student['angkatan'] ?? '-') ?></strong>
                </div>
                <div>
                    <span>Berlaku Sampai</span>
                    <strong><?= e($validUntil) ?></strong>
                </div>
                <div class="student-summary-wide">
                    <span>Alamat</span>
                    <strong><?= e($student['alamat'] ?: '-') ?></strong>
                </div>
            </div>

            <div class="ktm-actions public-detail-actions">
                <?php if ($hasStudentPhoto): ?>
                    <button class="btn primary-action" type="button" data-ktm-print data-print-name="<?= e($printFileName) ?>">Download KTM</button>
                <?php else: ?>
                    <span class="print-warning">Pas foto belum tersedia. Download KTM dinonaktifkan sampai foto diunggah admin.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="ktm-stage">
            <div class="ktm-print-area" style="--ktm-primary: <?= e($ktmSettings['primary_color']) ?>; --ktm-accent: <?= e($ktmSettings['accent_color']) ?>;">
                <article class="ktm-card">
                    <div class="ktm-watermark">LP3I</div>
                    <div class="ktm-topline"></div>
                    <header class="ktm-header">
                        <img class="ktm-logo" src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                        <div>
                            <p class="ktm-campus"><?= e($ktmSettings['campus_name']) ?></p>
                            <h2><?= e($ktmSettings['card_title']) ?></h2>
                            <span class="ktm-subtitle"><?= e($ktmSettings['card_subtitle']) ?></span>
                        </div>
                    </header>

                    <div class="ktm-body">
                        <div class="ktm-photo-wrap">
                            <?php if ($hasStudentPhoto): ?>
                                <img class="ktm-photo" src="<?= e(url((string) $studentPhotoUrl)) ?>" alt="Foto mahasiswa">
                            <?php else: ?>
                                <div class="ktm-photo ktm-photo-empty">Belum Foto</div>
                            <?php endif; ?>
                            <span class="ktm-status <?= e($student['status']) ?>"><?= e($student['status']) ?></span>
                        </div>

                        <div class="ktm-info">
                            <img class="ktm-lockup" src="<?= e(url('assets/ktm-logo-wide.png')) ?>" alt="Politeknik LP3I Kampus Pekanbaru">
                            <p class="<?= e(ktm_name_class($student['nama'])) ?>" title="<?= e($student['nama']) ?>"><?= e($student['nama']) ?></p>
                            <p class="ktm-major-line"><span>Prodi</span><?= e($student['jurusan'] ?? '-') ?></p>
                            <dl class="ktm-data-list">
                                <div>
                                    <dt>NIM</dt>
                                    <dd><?= e($student['nim']) ?></dd>
                                </div>
                                <div class="ktm-data-address">
                                    <dt>Alamat</dt>
                                    <dd><?= e($student['alamat'] ?: '-') ?></dd>
                                </div>
                                <div>
                                    <dt>Angkatan</dt>
                                    <dd><?= e($student['angkatan'] ?? '-') ?></dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <footer class="ktm-footer ktm-footer-valid-until">
                        <div class="ktm-valid-item">
                            <span>Berlaku<br>Sampai</span>
                            <strong><?= e($validUntilYear) ?></strong>
                        </div>
                    </footer>
                </article>

                <article class="ktm-card ktm-card-back" style="<?= $backStyle ?>">
                    <div class="ktm-topline"></div>
                    <div class="ktm-back-content">
                        <img class="ktm-back-logo" src="<?= e(url('assets/ktm-logo-wide.png')) ?>" alt="Politeknik LP3I Kampus Pekanbaru">
                        <h2><?= e($ktmSettings['back_title']) ?></h2>
                        <ol class="ktm-back-rules">
                            <li><?= e($ktmSettings['back_instruction_1']) ?></li>
                            <li><?= e($ktmSettings['back_instruction_2']) ?></li>
                            <li><?= e($ktmSettings['back_instruction_3']) ?></li>
                        </ol>
                        <?php render_ktm_feature_badges(); ?>
                        <div class="ktm-back-campus">
                            <strong><?= e($ktmSettings['contact_line']) ?></strong>
                            <span><?= e($ktmSettings['address_line']) ?></span>
                        </div>
                        <?php render_ktm_social_icons($ktmSettings); ?>
                    </div>
                </article>
            </div>
        </div>
    </section>
<?php endif; ?>

<script>
function downloadKtmPdf(fileName) {
  const previousTitle = document.title;
  document.title = fileName || 'E-KTM-LP3I';
  window.print();
  window.setTimeout(() => {
    document.title = previousTitle;
  }, 800);
}

document.querySelector('[data-ktm-print]')?.addEventListener('click', (event) => {
  downloadKtmPdf(event.currentTarget.dataset.printName);
});
</script>

<?php render_footer(true); ?>
