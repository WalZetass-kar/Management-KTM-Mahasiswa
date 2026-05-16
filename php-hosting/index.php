<?php

require_once __DIR__ . '/includes/bootstrap.php';

$student = null;
$searched = false;
$nim = trim((string) ($_GET['nim'] ?? ''));

if ($nim !== '') {
    $searched = true;
    $statuses = active_statuses();
    $student = db_fetch(
        'SELECT * FROM mahasiswa WHERE nim = ? AND status IN (' . placeholders($statuses) . ') LIMIT 1',
        array_merge([$nim], $statuses)
    );

    if ($student) {
        $student['foto_url'] = ensure_local_upload($student['foto_url'] ?? null);
    }
}

$validUntil = $student ? ktm_valid_until($student['angkatan'] ?? null) : '-';
$validStartShort = $student ? ktm_valid_start_short($student['angkatan'] ?? null) : '-';
$validEndShort = $student ? ktm_valid_until_short($student['angkatan'] ?? null) : '-';
$ktmSettings = ktm_settings();
$ktmSettings['back_background_url'] = ensure_local_upload($ktmSettings['back_background_url'] ?? null);
$backStyle = !empty($ktmSettings['back_background_url']) ? "--ktm-back-bg: url('" . e(url($ktmSettings['back_background_url'])) . "');" : '';
$studentPhotoUrl = $student ? ensure_local_upload($student['foto_url'] ?? null) : null;
$hasStudentPhoto = local_upload_exists($studentPhotoUrl);
$printFileName = $student ? 'E-KTM-' . preg_replace('/[^A-Za-z0-9.-]+/', '-', (string) $student['nim']) : 'E-KTM-LP3I';

render_header('Generate E-KTM LP3I', 'home', true);
?>

<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Generate & Cetak E-KTM LP3I</span>
        <h1><span>Generate</span><span>E-KTM LP3I</span></h1>
        <p class="public-lead">Masukkan NIM mahasiswa aktif untuk menampilkan kartu, memvalidasi data, lalu cetak atau simpan sebagai PDF.</p>
        <form method="get" class="grid public-check-form" style="margin-top: 18px;">
            <div class="field">
                <label for="nim">NIM Mahasiswa</label>
                <input id="nim" name="nim" value="<?= e($nim) ?>" placeholder="Contoh: 202522008" required>
            </div>
            <div>
                <button class="btn" type="submit">Generate E-KTM</button>
            </div>
        </form>
    </div>

    <div class="ktm-stage">
        <?php if ($student): ?>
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
                            <dl>
                                <div>
                                    <dt>NIM</dt>
                                    <dd><?= e($student['nim']) ?></dd>
                                </div>
                                <div>
                                    <dt>Jurusan</dt>
                                    <dd><?= e($student['jurusan'] ?? '-') ?></dd>
                                </div>
                                <div>
                                    <dt>Angkatan</dt>
                                    <dd><?= e($student['angkatan'] ?? '-') ?></dd>
                                </div>
                                <div>
                                    <dt>Berlaku</dt>
                                    <dd><?= e($validUntil) ?></dd>
                                </div>
                                <div>
                                    <dt>No HP</dt>
                                    <dd><?= e($student['no_hp'] ?? '-') ?></dd>
                                </div>
                            </dl>
                            <p class="<?= e(ktm_name_class($student['nama'])) ?>" title="<?= e($student['nama']) ?>"><?= e($student['nama']) ?></p>
                            <p class="ktm-major-line"><?= e($student['jurusan'] ?? '-') ?></p>
                        </div>
                    </div>

                    <footer class="ktm-footer">
                        <div class="ktm-valid-item">
                            <span>Berlaku<br>Sejak</span>
                            <strong><?= e($validStartShort) ?></strong>
                        </div>
                        <div class="ktm-valid-item">
                            <span>Sampai<br>Dengan</span>
                            <strong><?= e($validEndShort) ?></strong>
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
            <div class="ktm-actions">
                <?php if ($hasStudentPhoto): ?>
                    <button class="btn primary-action" type="button" data-ktm-print data-print-name="<?= e($printFileName) ?>">Cetak / Download PDF</button>
                    <a class="btn secondary" href="<?= e(url('index.php')) ?>">Generate NIM Lain</a>
                <?php else: ?>
                    <span class="print-warning">Pas foto belum tersedia. Cetak KTM dinonaktifkan sampai foto diunggah admin.</span>
                <?php endif; ?>
            </div>
        <?php elseif ($searched): ?>
            <div class="ktm-empty">
                <span class="ktm-empty-code">NIM: <?= e($nim) ?></span>
                <h2>NIM belum ditemukan</h2>
                <p class="muted">Pastikan NIM yang dimasukkan sudah benar. Jika data sudah sesuai, hubungi admin kampus agar status mahasiswa atau pas foto KTM dapat diperiksa.</p>
                <a class="btn" href="<?= e(url('index.php')) ?>">Coba NIM Lain</a>
            </div>
        <?php else: ?>
            <div class="ktm-print-area" style="--ktm-primary: <?= e($ktmSettings['primary_color']) ?>; --ktm-accent: <?= e($ktmSettings['accent_color']) ?>;">
                <article class="ktm-card ktm-card-placeholder">
                    <div class="ktm-watermark">LP3I</div>
                    <div class="ktm-topline"></div>
                    <header class="ktm-header">
                        <img class="ktm-logo" src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                        <div>
                            <p class="ktm-campus"><?= e($ktmSettings['campus_name']) ?></p>
                            <h2><?= e($ktmSettings['card_title']) ?></h2>
                            <span class="ktm-subtitle">Masukkan NIM untuk pratinjau</span>
                        </div>
                    </header>
                    <div class="ktm-body">
                        <div class="ktm-photo-wrap">
                            <div class="ktm-photo ktm-photo-empty">Foto</div>
                        </div>
                        <div class="ktm-info">
                            <img class="ktm-lockup" src="<?= e(url('assets/ktm-logo-wide.png')) ?>" alt="Politeknik LP3I Kampus Pekanbaru">
                            <dl>
                                <div><dt>NIM</dt><dd>2025XXXX</dd></div>
                                <div><dt>Jurusan</dt><dd>Program Studi</dd></div>
                                <div><dt>Angkatan</dt><dd>2025</dd></div>
                                <div><dt>Berlaku</dt><dd>31 Desember 2028</dd></div>
                            </dl>
                            <p class="ktm-name">Nama Mahasiswa</p>
                            <p class="ktm-major-line">Program Studi</p>
                        </div>
                    </div>
                    <footer class="ktm-footer">
                        <div class="ktm-valid-item">
                            <span>Berlaku<br>Sejak</span>
                            <strong>06/25</strong>
                        </div>
                        <div class="ktm-valid-item">
                            <span>Sampai<br>Dengan</span>
                            <strong>12/28</strong>
                        </div>
                    </footer>
                </article>
                <article class="ktm-card ktm-card-back ktm-card-placeholder" style="<?= $backStyle ?>">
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
        <?php endif; ?>
    </div>
</section>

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
