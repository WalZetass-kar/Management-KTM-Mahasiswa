<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_admin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$student = $id ? db_fetch('SELECT * FROM mahasiswa WHERE id = ?', [$id]) : null;

if ($id && !$student) {
    set_flash('error', 'Mahasiswa tidak ditemukan.');
    redirect('mahasiswa.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    $student = $id ? db_fetch('SELECT * FROM mahasiswa WHERE id = ?', [$id]) : null;
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $nim = trim((string) ($_POST['nim'] ?? ''));
    $jurusan = trim((string) ($_POST['jurusan'] ?? ''));
    $angkatan = trim((string) ($_POST['angkatan'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $noHp = trim((string) ($_POST['no_hp'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $status = trim((string) ($_POST['status'] ?? 'Menunggu'));

    try {
        if ($nama === '' || $nim === '' || $jurusan === '' || $angkatan === '' || $alamat === '' || $noHp === '') {
            throw new RuntimeException('Nama, NIM, jurusan, angkatan, alamat, dan nomor HP wajib diisi.');
        }

        if (!preg_match('/^[A-Za-z0-9.-]+$/', $nim)) {
            throw new RuntimeException('NIM hanya boleh berisi huruf, angka, titik, atau tanda hubung.');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email mahasiswa tidak valid.');
        }

        $existingNim = db_fetch('SELECT id FROM mahasiswa WHERE nim = ? AND id <> ? LIMIT 1', [$nim, $id]);
        if ($existingNim) {
            throw new RuntimeException('NIM sudah digunakan mahasiswa lain.');
        }

        $jurusanRow = db_fetch('SELECT id FROM jurusan WHERE nama = ? LIMIT 1', [$jurusan]);
        $angkatanRow = db_fetch('SELECT id FROM angkatan WHERE tahun = ? LIMIT 1', [$angkatan]);

        if (!$jurusanRow || !$angkatanRow) {
            throw new RuntimeException('Jurusan atau angkatan tidak valid.');
        }

        $croppedPhoto = trim((string) ($_POST['cropped_foto'] ?? ''));
        $photoUrl = $croppedPhoto !== ''
            ? save_mahasiswa_cropped_photo($croppedPhoto, $student['foto_url'] ?? null)
            : upload_mahasiswa_photo($_FILES['foto'] ?? [], $student['foto_url'] ?? null);
        if ($status === 'Aktif' && !$photoUrl) {
            throw new RuntimeException('Mahasiswa aktif wajib memiliki pas foto untuk KTM.');
        }

        if ($id) {
            db_execute(
                'UPDATE mahasiswa
                 SET nim = ?, nama = ?, jurusan = ?, angkatan = ?, jurusan_id = ?, angkatan_id = ?,
                     alamat = ?, no_hp = ?, email = ?, status = ?, foto_url = ?, updated_at = NOW()
                 WHERE id = ?',
                [
                    $nim,
                    $nama,
                    $jurusan,
                    $angkatan,
                    $jurusanRow['id'],
                    $angkatanRow['id'],
                    $alamat,
                    $noHp,
                    $email ?: null,
                    $status,
                    $photoUrl,
                    $id,
                ]
            );
            set_flash('success', 'Data mahasiswa berhasil diperbarui.');
        } else {
            db_insert(
                'INSERT INTO mahasiswa
                 (nim, nama, jurusan, angkatan, jurusan_id, angkatan_id, alamat, no_hp, email, status, foto_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $nim,
                    $nama,
                    $jurusan,
                    $angkatan,
                    $jurusanRow['id'],
                    $angkatanRow['id'],
                    $alamat,
                    $noHp,
                    $email ?: null,
                    $status,
                    $photoUrl,
                ]
            );
            set_flash('success', 'Data mahasiswa berhasil ditambahkan.');
        }

        redirect('mahasiswa.php');
    } catch (Throwable $error) {
        set_flash('error', $error->getMessage());
        redirect($id ? 'mahasiswa-form.php?id=' . $id : 'mahasiswa-form.php');
    }
}

$jurusanList = db_fetch_all('SELECT nama, id_jurusan, kode_jurusan, kode FROM jurusan ORDER BY CAST(NULLIF(id_jurusan, "") AS UNSIGNED), nama ASC');
$angkatanList = db_fetch_all('SELECT tahun, nama_angkatan FROM angkatan WHERE status = ? ORDER BY tahun DESC', ['Aktif']);
$isEdit = (bool) $student;
$photoPreviewUrl = ensure_local_upload($student['foto_url'] ?? null);

render_header($isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa', 'mahasiswa');
?>

<section class="panel">
    <div class="toolbar">
        <div class="page-title">
            <h1><?= $isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa' ?></h1>
            <p>Lengkapi data mahasiswa untuk sistem KTM.</p>
        </div>
        <a class="btn secondary" href="<?= e(url('mahasiswa.php')) ?>">Kembali</a>
    </div>

    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string) ($student['id'] ?? 0)) ?>">
        <input id="cropped_foto" type="hidden" name="cropped_foto" value="">

        <div class="field">
            <label for="nim">NIM</label>
            <input id="nim" name="nim" value="<?= e($student['nim'] ?? '') ?>" maxlength="50" autocomplete="off" required>
        </div>
        <div class="field">
            <label for="nama">Nama Lengkap</label>
            <input id="nama" name="nama" value="<?= e($student['nama'] ?? '') ?>" autocomplete="name" required>
        </div>
        <div class="field">
            <label for="jurusan">Jurusan</label>
            <select id="jurusan" name="jurusan" required>
                <option value="">Pilih Jurusan</option>
                <?php foreach ($jurusanList as $item): ?>
                    <?php $jurusanLabel = implode(' - ', array_filter([(string) ($item['id_jurusan'] ?? ''), (string) ($item['kode_jurusan'] ?: $item['kode'] ?: ''), (string) $item['nama']])); ?>
                    <option value="<?= e($item['nama']) ?>"<?= selected((string) ($student['jurusan'] ?? ''), $item['nama']) ?>><?= e($jurusanLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="angkatan">Angkatan</label>
            <select id="angkatan" name="angkatan" required>
                <option value="">Pilih Angkatan</option>
                <?php foreach ($angkatanList as $item): ?>
                    <option value="<?= e($item['tahun']) ?>"<?= selected((string) ($student['angkatan'] ?? ''), $item['tahun']) ?>><?= e($item['nama_angkatan']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="no_hp">Nomor HP</label>
            <input id="no_hp" name="no_hp" value="<?= e($student['no_hp'] ?? '') ?>" autocomplete="tel" required>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e($student['email'] ?? '') ?>" autocomplete="email">
        </div>
        <div class="field field-status">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (all_mahasiswa_statuses() as $item): ?>
                    <option value="<?= e($item) ?>"<?= selected((string) ($student['status'] ?? 'Menunggu'), $item) ?>><?= e($item) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="foto">Foto Mahasiswa</label>
            <div class="photo-upload-control">
                <input id="foto" class="file-input-native" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                <label class="file-picker-btn" for="foto">Pilih Foto</label>
                <span id="foto-file-name" class="file-name"><?= $photoPreviewUrl ? 'Foto tersimpan' : 'Belum ada file dipilih' ?></span>
            </div>
            <div class="photo-upload-preview<?= $photoPreviewUrl ? '' : ' is-empty' ?>">
                <div class="photo-preview-copy">
                    <strong id="foto-preview-label"><?= $photoPreviewUrl ? 'Foto saat ini' : 'Belum ada foto' ?></strong>
                    <span>Geser dan zoom agar foto masuk rapi ke frame KTM.</span>
                </div>
                <div class="photo-crop-tool<?= $photoPreviewUrl ? '' : ' is-hidden' ?>" id="foto-crop-tool">
                    <div class="photo-crop-frame" aria-label="Area crop foto KTM">
                        <img id="foto-preview" src="<?= $photoPreviewUrl ? e(url($photoPreviewUrl)) : '' ?>" alt="Preview foto mahasiswa"<?= $photoPreviewUrl ? '' : ' hidden' ?>>
                    </div>
                    <div class="photo-crop-controls">
                        <label for="foto-crop-x">Posisi X</label>
                        <input id="foto-crop-x" type="range" min="0" max="100" value="50">
                        <label for="foto-crop-y">Posisi Y</label>
                        <input id="foto-crop-y" type="range" min="0" max="100" value="18">
                        <label for="foto-crop-zoom">Zoom</label>
                        <input id="foto-crop-zoom" type="range" min="100" max="180" value="100">
                    </div>
                </div>
            </div>
            <small class="field-note">Foto akan disimpan otomatis dalam rasio portrait KTM saat form disubmit.</small>
        </div>
        <div class="field full">
            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" required><?= e($student['alamat'] ?? '') ?></textarea>
        </div>
        <div class="field full actions">
            <button class="btn" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Mahasiswa' ?></button>
            <a class="btn secondary" href="<?= e(url('mahasiswa.php')) ?>">Batal</a>
        </div>
    </form>
</section>

<script>
const photoInput = document.getElementById('foto');
const photoPreview = document.getElementById('foto-preview');
const photoPreviewLabel = document.getElementById('foto-preview-label');
const photoFileName = document.getElementById('foto-file-name');
const croppedPhotoInput = document.getElementById('cropped_foto');
const cropTool = document.getElementById('foto-crop-tool');
const cropX = document.getElementById('foto-crop-x');
const cropY = document.getElementById('foto-crop-y');
const cropZoom = document.getElementById('foto-crop-zoom');
const studentForm = photoInput?.closest('form');
let cropDirty = false;
let photoObjectUrl = null;

const applyPhotoCropPreview = () => {
  if (!photoPreview || !cropX || !cropY || !cropZoom) {
    return;
  }

  photoPreview.style.objectPosition = `${cropX.value}% ${cropY.value}%`;
  photoPreview.style.transform = `scale(${Number(cropZoom.value) / 100})`;
};

const markCropDirty = () => {
  cropDirty = true;
  applyPhotoCropPreview();
};

const buildCroppedPhoto = () => {
  if (!photoPreview || !croppedPhotoInput || !cropDirty || photoPreview.hidden || !photoPreview.naturalWidth) {
    return;
  }

  const outputWidth = 558;
  const outputHeight = 826;
  const canvas = document.createElement('canvas');
  canvas.width = outputWidth;
  canvas.height = outputHeight;

  const context = canvas.getContext('2d');
  const zoom = Number(cropZoom?.value || 100) / 100;
  const scale = Math.max(outputWidth / photoPreview.naturalWidth, outputHeight / photoPreview.naturalHeight) * zoom;
  const sourceWidth = outputWidth / scale;
  const sourceHeight = outputHeight / scale;
  const maxSourceX = Math.max(0, photoPreview.naturalWidth - sourceWidth);
  const maxSourceY = Math.max(0, photoPreview.naturalHeight - sourceHeight);
  const sourceX = maxSourceX * (Number(cropX?.value || 50) / 100);
  const sourceY = maxSourceY * (Number(cropY?.value || 18) / 100);

  context.fillStyle = '#0aa3a6';
  context.fillRect(0, 0, outputWidth, outputHeight);
  context.drawImage(photoPreview, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, outputWidth, outputHeight);
  croppedPhotoInput.value = canvas.toDataURL('image/jpeg', 0.88);
};

if (photoInput && photoPreview) {
  [cropX, cropY, cropZoom].forEach((control) => {
    control?.addEventListener('input', markCropDirty);
  });

  photoInput.addEventListener('change', () => {
    const file = photoInput.files && photoInput.files[0];
    if (!file) {
      return;
    }

    if (photoObjectUrl) {
      URL.revokeObjectURL(photoObjectUrl);
    }

    photoObjectUrl = URL.createObjectURL(file);
    photoPreview.src = photoObjectUrl;
    photoPreview.hidden = false;
    cropDirty = true;
    if (cropX) cropX.value = '50';
    if (cropY) cropY.value = '18';
    if (cropZoom) cropZoom.value = '100';
    cropTool?.classList.remove('is-hidden');
    photoPreview.closest('.photo-upload-preview')?.classList.remove('is-empty');
    applyPhotoCropPreview();

    if (photoPreviewLabel) {
      photoPreviewLabel.textContent = 'Preview foto baru';
    }

    if (photoFileName) {
      photoFileName.textContent = file.name;
    }
  });

  photoPreview.addEventListener('load', applyPhotoCropPreview);
  studentForm?.addEventListener('submit', buildCroppedPhoto);
  applyPhotoCropPreview();
}
</script>

<?php render_footer(); ?>
