<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $currentSettings = ktm_settings();
        $settingsInput = $_POST;
        $settingsInput['back_background_url'] = upload_ktm_background($_FILES['back_background'] ?? [], $currentSettings['back_background_url'] ?? null) ?? '';
        save_ktm_settings($settingsInput);
        set_flash('success', 'Desain KTM berhasil disimpan.');
        redirect('ktm-settings.php');
    } catch (Throwable $error) {
        set_flash('error', $error->getMessage());
        redirect('ktm-settings.php');
    }
}

$settings = ktm_settings();
$settings['back_background_url'] = ensure_local_upload($settings['back_background_url'] ?? null);
$previewStudents = db_fetch_all(
    "SELECT id, nim, nama, jurusan, angkatan, no_hp, status, foto_url
     FROM mahasiswa
     ORDER BY CASE WHEN status = 'Aktif' THEN 0 ELSE 1 END, updated_at DESC, created_at DESC
     LIMIT 80"
);
$previewId = isset($_GET['preview_id']) ? (int) $_GET['preview_id'] : 0;
$selectedPreviewStudent = null;

foreach ($previewStudents as $item) {
    if ((int) $item['id'] === $previewId) {
        $selectedPreviewStudent = $item;
        break;
    }
}

if (!$selectedPreviewStudent && $previewStudents) {
    $selectedPreviewStudent = $previewStudents[0];
    $previewId = (int) $selectedPreviewStudent['id'];
}

$previewStudent = $selectedPreviewStudent ?: [
    'id' => 0,
    'nama' => 'Nama Mahasiswa',
    'nim' => '2025XXXX',
    'jurusan' => 'Program Studi',
    'angkatan' => '2025',
    'no_hp' => '08xxxxxxxxxx',
    'status' => 'Aktif',
    'foto_url' => null,
];
$previewPhotoUrl = ensure_local_upload($previewStudent['foto_url'] ?? null);
$hasPreviewPhoto = local_upload_exists($previewPhotoUrl);
$validUntil = ktm_valid_until($previewStudent['angkatan']);
$validStartShort = ktm_valid_start_short($previewStudent['angkatan']);
$validEndShort = ktm_valid_until_short($previewStudent['angkatan']);
$backStyle = !empty($settings['back_background_url']) ? "--ktm-back-bg: url('" . e(url($settings['back_background_url'])) . "');" : '';

render_header('Desain Kartu E-KTM', 'ktm-settings');
?>

<section class="page-title toolbar">
    <div>
        <h1>Desain Kartu E-KTM</h1>
        <p>Atur teks, warna, kontak, dan tampilan depan-belakang kartu.</p>
    </div>
    <div class="actions">
        <label class="btn small" for="ktm-design-toggle" role="button">Ubah Desain Kartu</label>
        <a class="btn small secondary" href="<?= e(url('index.php')) ?>">Lihat KTM</a>
    </div>
</section>

<input class="modal-toggle" id="ktm-design-toggle" type="checkbox" aria-hidden="true">
<div class="modal-layer">
    <label class="modal-backdrop" for="ktm-design-toggle" aria-hidden="true"></label>
    <section class="modal-box modal-box-wide" aria-label="Form desain KTM">
        <div class="modal-head">
            <div>
                <h2>Atur Desain KTM</h2>
                <p class="muted">Ubah teks, warna, dan informasi kartu.</p>
            </div>
            <label class="modal-close" for="ktm-design-toggle" aria-label="Tutup">x</label>
        </div>
        <form method="post" enctype="multipart/form-data" class="form-grid">
            <?= csrf_field() ?>
            <div class="form-section-title full">
                <h3>Identitas Depan Kartu</h3>
                <p>Nama kampus dan judul yang tampil di bagian depan E-KTM.</p>
            </div>
            <div class="field">
                <label for="campus_name">Nama Kampus</label>
                <input id="campus_name" name="campus_name" value="<?= e($settings['campus_name']) ?>" required>
            </div>
            <div class="field">
                <label for="card_title">Judul Kartu</label>
                <input id="card_title" name="card_title" value="<?= e($settings['card_title']) ?>" required>
            </div>
            <div class="field">
                <label for="card_subtitle">Subjudul Kartu</label>
                <input id="card_subtitle" name="card_subtitle" value="<?= e($settings['card_subtitle']) ?>" required>
            </div>
            <div class="field">
                <label for="footer_label">Label Masa Berlaku</label>
                <input id="footer_label" name="footer_label" value="<?= e($settings['footer_label']) ?>" required>
            </div>
            <div class="form-section-title full">
                <h3>Tanda Tangan & Warna</h3>
                <p>Data tanda tangan disiapkan untuk kebutuhan cetak, warna mengatur aksen kartu.</p>
            </div>
            <div class="field">
                <label for="signature_city">Kota Tanda Tangan</label>
                <input id="signature_city" name="signature_city" value="<?= e($settings['signature_city']) ?>" required>
            </div>
            <div class="field">
                <label for="signature_role">Jabatan Tanda Tangan</label>
                <input id="signature_role" name="signature_role" value="<?= e($settings['signature_role']) ?>" required>
            </div>
            <div class="field color-field">
                <label for="primary_color">Warna Utama</label>
                <input id="primary_color" name="primary_color" type="color" value="<?= e($settings['primary_color']) ?>" required>
            </div>
            <div class="field color-field">
                <label for="accent_color">Warna Aksen</label>
                <input id="accent_color" name="accent_color" type="color" value="<?= e($settings['accent_color']) ?>" required>
            </div>
            <div class="form-section-title full">
                <h3>Belakang Kartu</h3>
                <p>Instruksi dan background yang tampil di sisi belakang E-KTM.</p>
            </div>
            <div class="field full">
                <label for="back_title">Judul Belakang Kartu</label>
                <input id="back_title" name="back_title" value="<?= e($settings['back_title']) ?>" required>
            </div>
            <div class="field">
                <label for="back_instruction_1">Penjelasan 1</label>
                <textarea id="back_instruction_1" name="back_instruction_1" rows="3" required><?= e($settings['back_instruction_1']) ?></textarea>
            </div>
            <div class="field">
                <label for="back_instruction_2">Penjelasan 2</label>
                <textarea id="back_instruction_2" name="back_instruction_2" rows="3" required><?= e($settings['back_instruction_2']) ?></textarea>
            </div>
            <div class="field full">
                <label for="back_instruction_3">Penjelasan 3</label>
                <textarea id="back_instruction_3" name="back_instruction_3" rows="3" required><?= e($settings['back_instruction_3']) ?></textarea>
            </div>
            <div class="form-section-title full">
                <h3>Kontak & Sosial</h3>
                <p>Informasi resmi yang tampil di kartu belakang dan footer halaman publik.</p>
            </div>
            <div class="field">
                <label for="contact_line">Kontak / Unit Kampus</label>
                <input id="contact_line" name="contact_line" value="<?= e($settings['contact_line']) ?>" required>
            </div>
            <div class="field">
                <label for="address_line">Alamat Singkat</label>
                <textarea id="address_line" name="address_line" rows="3" required><?= e($settings['address_line']) ?></textarea>
            </div>
            <div class="field full">
                <label for="back_background">Background Belakang KTM</label>
                <input id="back_background" name="back_background" type="file" accept="image/jpeg,image/png,image/webp">
                <?php if (!empty($settings['back_background_url'])): ?>
                    <small class="field-note">Background aktif: <?= e(basename((string) $settings['back_background_url'])) ?></small>
                <?php endif; ?>
            </div>
            <div class="field">
                <label for="instagram_url">Instagram LP3I</label>
                <input id="instagram_url" name="instagram_url" type="url" value="<?= e($settings['instagram_url']) ?>" placeholder="https://...">
            </div>
            <div class="field">
                <label for="facebook_url">Facebook LP3I</label>
                <input id="facebook_url" name="facebook_url" type="url" value="<?= e($settings['facebook_url']) ?>" placeholder="https://...">
            </div>
            <div class="field">
                <label for="youtube_url">YouTube LP3I</label>
                <input id="youtube_url" name="youtube_url" type="url" value="<?= e($settings['youtube_url']) ?>" placeholder="https://...">
            </div>
            <div class="field">
                <label for="tiktok_url">TikTok LP3I</label>
                <input id="tiktok_url" name="tiktok_url" type="url" value="<?= e($settings['tiktok_url']) ?>" placeholder="https://...">
            </div>
            <div class="field full actions">
                <button class="btn" type="submit">Simpan Desain</button>
                <label class="btn secondary" for="ktm-design-toggle" role="button">Batal</label>
            </div>
        </form>
    </section>
</div>

<section class="panel design-preview-panel">
    <div class="toolbar">
        <div>
            <h2>Preview Desain Kartu</h2>
            <p class="muted">Preview bisa memakai data mahasiswa asli agar desain lebih mudah dicek.</p>
        </div>
        <form class="design-preview-picker" method="get">
            <label for="preview_id">Data Preview</label>
            <select id="preview_id" name="preview_id">
                <?php if (!$previewStudents): ?>
                    <option value="">Data contoh</option>
                <?php else: ?>
                    <?php foreach ($previewStudents as $item): ?>
                        <option value="<?= e((string) $item['id']) ?>"<?= selected((string) $previewId, (string) $item['id']) ?>>
                            <?= e($item['nim'] . ' - ' . $item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <button class="btn small" type="submit">Preview</button>
        </form>
    </div>
    <div class="design-preview-meta" aria-label="Informasi desain kartu">
        <span><?= $selectedPreviewStudent ? 'Data mahasiswa asli' : 'Data contoh' ?></span>
        <span>Depan & Belakang</span>
        <span>85.6 x 54 mm</span>
    </div>
    <div class="ktm-stage">
        <div class="ktm-print-area" style="--ktm-primary: <?= e($settings['primary_color']) ?>; --ktm-accent: <?= e($settings['accent_color']) ?>;">
            <article class="ktm-card">
                <div class="ktm-watermark">LP3I</div>
                <div class="ktm-topline"></div>
                <header class="ktm-header">
                    <img class="ktm-logo" src="<?= e(url('assets/logo-lp3i.png')) ?>" alt="LP3I">
                    <div>
                        <p class="ktm-campus"><?= e($settings['campus_name']) ?></p>
                        <h2><?= e($settings['card_title']) ?></h2>
                        <span class="ktm-subtitle"><?= e($settings['card_subtitle']) ?></span>
                    </div>
                </header>
                <div class="ktm-body">
                    <div class="ktm-photo-wrap">
                        <?php if ($hasPreviewPhoto): ?>
                            <img class="ktm-photo" src="<?= e(url((string) $previewPhotoUrl)) ?>" alt="Foto mahasiswa">
                        <?php else: ?>
                            <div class="ktm-photo ktm-photo-empty">Foto</div>
                        <?php endif; ?>
                        <span class="ktm-status <?= e($previewStudent['status']) ?>"><?= e($previewStudent['status']) ?></span>
                    </div>
                    <div class="ktm-info">
                        <img class="ktm-lockup" src="<?= e(url('assets/ktm-logo-wide.png')) ?>" alt="Politeknik LP3I Kampus Pekanbaru">
                        <dl>
                            <div><dt>NIM</dt><dd><?= e($previewStudent['nim']) ?></dd></div>
                            <div><dt>Jurusan</dt><dd><?= e($previewStudent['jurusan']) ?></dd></div>
                            <div><dt>Angkatan</dt><dd><?= e($previewStudent['angkatan']) ?></dd></div>
                            <div><dt>Berlaku</dt><dd><?= e($validUntil) ?></dd></div>
                        </dl>
                        <p class="<?= e(ktm_name_class($previewStudent['nama'])) ?>" title="<?= e($previewStudent['nama']) ?>"><?= e($previewStudent['nama']) ?></p>
                        <p class="ktm-major-line"><?= e($previewStudent['jurusan']) ?></p>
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
                    <h2><?= e($settings['back_title']) ?></h2>
                    <ol class="ktm-back-rules">
                        <li><?= e($settings['back_instruction_1']) ?></li>
                        <li><?= e($settings['back_instruction_2']) ?></li>
                        <li><?= e($settings['back_instruction_3']) ?></li>
                    </ol>
                    <?php render_ktm_feature_badges(); ?>
                    <div class="ktm-back-campus">
                        <strong><?= e($settings['contact_line']) ?></strong>
                        <span><?= e($settings['address_line']) ?></span>
                    </div>
                    <?php render_ktm_social_icons($settings); ?>
                </div>
            </article>
        </div>
    </div>
</section>

<?php render_footer(); ?>
