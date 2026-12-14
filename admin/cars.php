<?php
require '../config.php';
require '../includes/functions.php';

require_admin();

$edit = null;
$error = '';

$uploadDir = __DIR__ . '/../uploads/mobil';
$relativeDir = 'uploads/mobil/';

function fotoMobilUrl($image, $idMobil)
{
    $folder = dirname(__DIR__) . '/uploads/mobil/';

    $image = trim((string) $image);
    $namaFile = $image !== ''
        ? basename(str_replace('\\', '/', $image))
        : '';

    $kandidat = [];

    if ($namaFile !== '') {
        $kandidat[] = $namaFile;
    }

    $idMobil = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $idMobil);

    if ($idMobil !== '') {
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            $kandidat[] = $idMobil . '.' . $ext;
        }
    }

    foreach (array_unique($kandidat) as $file) {
        $path = $folder . $file;

        if (is_file($path)) {
            return '../uploads/mobil/' . rawurlencode($file);
        }
    }

    return '';
}

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$hapusFoto = function ($path) use ($uploadDir) {

    if (!$path) {
        return;
    }

    $filename = basename(str_replace('\\', '/', $path));

    if (!$filename) {
        return;
    }

    $file = $uploadDir . '/' . $filename;

    if (is_file($file)) {
        unlink($file);
    }
};

if (isset($_GET['edit'])) {

    $s = $pdo->prepare(
        "SELECT * FROM mobil WHERE id_mobil = ?"
    );

    $s->execute([$_GET['edit']]);
    $edit = $s->fetch();

    if (!$edit) {
        flash('Data mobil tidak ditemukan.', 'danger');
        redirect('cars.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $mode = $_POST['mode'] ?? '';

    if ($mode === 'delete') {

        $id = $_POST['id_mobil'] ?? '';

        try {

            $s = $pdo->prepare(
                "SELECT image FROM mobil WHERE id_mobil = ?"
            );

            $s->execute([$id]);
            $car = $s->fetch();

            $pdo->prepare(
                "DELETE FROM mobil WHERE id_mobil = ?"
            )->execute([$id]);

            if ($car) {
                $hapusFoto($car['image']);
            }

            flash('Mobil berhasil dihapus.');

        } catch (PDOException $e) {

            flash(
                'Mobil tidak dapat dihapus karena sudah dipakai pada booking/review. Ubah status menjadi unavailable.',
                'danger'
            );
        }

        redirect('cars.php');
    }

    $id = trim($_POST['id_mobil'] ?? '');
    $nama = trim($_POST['nama_mobil'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $fuel = trim($_POST['fuel'] ?? '');
    $kursi = (int)($_POST['kursi'] ?? 0);
    $transmisi = trim($_POST['transmisi'] ?? '');
    $harga = (int)($_POST['harga_perhari'] ?? 0);
    $tahun = (int)($_POST['tahun'] ?? 0);
    $kategori = trim($_POST['kategori'] ?? '');
    $status = $_POST['status'] ?? 'available';

    $isEdit = $mode === 'edit';

    $fotoLama = '';

    if ($isEdit) {

        $s = $pdo->prepare(
            "SELECT image FROM mobil WHERE id_mobil = ?"
        );

        $s->execute([$id]);
        $current = $s->fetch();

        if (!$current) {
            $error = 'Mobil yang akan diedit tidak ditemukan.';
        } else {
            $fotoLama = $current['image'] ?? '';
        }
    }

    if (!$error) {

        if (
            !$id || !$nama || !$brand || !$fuel ||
            !$transmisi || !$kategori ||
            $kursi < 1 || $harga < 1 ||
            $tahun < 1900 ||
            !in_array($status, ['available', 'unavailable'], true)
        ) {
            $error = 'Semua data mobil wajib diisi dengan benar.';
        }
    }

    $fotoBaru = null;

    if (
        !$error &&
        isset($_FILES['foto']) &&
        $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['foto'];

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $error = 'Upload foto gagal. Silakan coba kembali.';

        } elseif ($file['size'] > 5 * 1024 * 1024) {

            $error = 'Ukuran foto maksimal 5 MB.';

        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed[$mime])) {

                $error = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';

            } elseif (getimagesize($file['tmp_name']) === false) {

                $error = 'File yang dipilih bukan gambar valid.';

            } else {

                $filename = 'mobil_' .
                    bin2hex(random_bytes(12)) . '.' .
                    $allowed[$mime];

                $destination = $uploadDir . '/' . $filename;

                if (
                    move_uploaded_file(
                        $file['tmp_name'],
                        $destination
                    )
                ) {

                    $fotoBaru = $relativeDir . $filename;

                } else {

                    $error = 'Gagal menyimpan foto ke folder uploads.';
                }
            }
        }
    }

    if (!$error && !$isEdit && !$fotoBaru) {
        $error = 'Silakan pilih foto mobil terlebih dahulu.';
    }

    $image = $fotoBaru ?? $fotoLama;
    if (!$error) {

        try {

            if ($isEdit) {

                $st = $pdo->prepare(
                    "UPDATE mobil SET
                        nama_mobil = ?,
                        brand = ?,
                        fuel = ?,
                        kursi = ?,
                        transmisi = ?,
                        harga_perhari = ?,
                        image = ?,
                        status = ?,
                        tahun = ?,
                        kategori = ?
                    WHERE id_mobil = ?"
                );

                $st->execute([
                    $nama,
                    $brand,
                    $fuel,
                    $kursi,
                    $transmisi,
                    $harga,
                    $image,
                    $status,
                    $tahun,
                    $kategori,
                    $id
                ]);

                flash('Data mobil berhasil diperbarui.');

            } else {

                $st = $pdo->prepare(
                    "INSERT INTO mobil
                    (
                        id_mobil,
                        nama_mobil,
                        brand,
                        fuel,
                        kursi,
                        transmisi,
                        harga_perhari,
                        image,
                        status,
                        tahun,
                        kategori
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $st->execute([
                    $id,
                    $nama,
                    $brand,
                    $fuel,
                    $kursi,
                    $transmisi,
                    $harga,
                    $image,
                    $status,
                    $tahun,
                    $kategori
                ]);

                flash('Mobil berhasil ditambahkan.');
            }

            if ($fotoBaru && $fotoLama) {
                $hapusFoto($fotoLama);
            }

            redirect('cars.php');

        } catch (PDOException $e) {

            if ($fotoBaru) {
                $hapusFoto($fotoBaru);
            }

            $error = 'Gagal menyimpan. Periksa ID mobil dan data yang dimasukkan.';
        }
    }

    if ($error && $fotoBaru) {
        $hapusFoto($fotoBaru);
    }

    $edit = $_POST;
    $edit['image'] = $fotoLama;
}

$rows = $pdo->query(
    "SELECT * FROM mobil ORDER BY id_mobil"
)->fetchAll();

$page_title = 'CRUD Mobil';

require '../includes/header.php';
?>

<h1 class="admin-title">Manajemen Mobil</h1>

<?php require '_nav.php'; ?>

<div class="card mb-4">

    <div class="card-header p-3 fw-bold">
        <?= $edit ? 'Edit mobil' : 'Tambah mobil' ?>
    </div>

    <div class="card-body p-4">

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post"
              enctype="multipart/form-data"
              class="row g-3">

            <?= csrf_field() ?>

            <input type="hidden"
                   name="mode"
                   value="<?= $edit ? 'edit' : 'create' ?>">

            <?php

            $fields = [
                'id_mobil' => 'ID Mobil',
                'nama_mobil' => 'Nama Mobil',
                'brand' => 'Brand',
                'fuel' => 'Bahan Bakar',
                'kursi' => 'Jumlah Kursi',
                'transmisi' => 'Transmisi',
                'harga_perhari' => 'Harga per Hari',
                'tahun' => 'Tahun',
                'kategori' => 'Kategori'
            ];

            foreach ($fields as $n => $label):
            ?>

                <div class="col-md-4">

                    <label class="form-label">
                        <?= e($label) ?>
                    </label>

                    <input
                        class="form-control"
                        name="<?= e($n) ?>"
                        value="<?= e($edit[$n] ?? '') ?>"
                        <?= $n === 'id_mobil' && $edit ? 'readonly' : '' ?>
                        required
                    >

                </div>

            <?php endforeach; ?>

            <div class="col-md-6">

                <label class="form-label">
                    Foto Mobil
                </label>

                <input
                    type="file"
                    class="form-control"
                    name="foto"
                    id="foto"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    <?= $edit ? '' : 'required' ?>
                >

                <div class="form-text muted">
                    Format JPG, PNG, WEBP. Maksimal 5 MB.
                </div>

                <?php
                $previewUrl = $edit
                    ? fotoMobilUrl($edit['image'] ?? '', $edit['id_mobil'] ?? '')
                    : '';
                ?>

                <div class="mt-3">

                    <img
                        id="previewFoto"
                        src="<?= e($previewUrl) ?>"
                        alt="Preview foto mobil"
                        style="<?= $previewUrl ? 'display:block;' : 'display:none;' ?> width:100%; max-width:300px; height:180px; object-fit:cover; border-radius:12px;"
                    >

                </div>

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Status
                </label>

                <select class="form-select" name="status">

                    <option value="available"
                        <?= ($edit['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>
                        available
                    </option>

                    <option value="unavailable"
                        <?= ($edit['status'] ?? '') === 'unavailable' ? 'selected' : '' ?>>
                        unavailable
                    </option>

                </select>

            </div>

            <div class="col-12">

                <button type="submit" class="btn btn-gold">
                    <?= $edit ? 'Simpan perubahan' : 'Tambah mobil' ?>
                </button>

                <?php if ($edit): ?>

                    <a class="btn btn-outline-gold"
                       href="cars.php">
                        Batal
                    </a>

                <?php endif; ?>

            </div>
        </form>
    </div>
</div>


<div class="table-wrap">

    <table class="table">

        <thead>
            <tr>
                <th>Foto</th>
                <th>ID</th>
                <th>Mobil</th>
                <th>Brand</th>
                <th>Harga/Hari</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($rows as $r): ?>

                <?php
                $fotoUrl = fotoMobilUrl(
                    $r['image'] ?? '',
                    $r['id_mobil']
                );
                ?>
                
                <tr>
                    <td>
                        <?php if ($fotoUrl): ?>
                            <img
                                src="<?= e($fotoUrl) ?>"
                                alt="<?= e($r['nama_mobil']) ?>"
                                loading="lazy"
                                style="width:100px; height:65px; object-fit:cover; border-radius:8px;"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                            >

                            <span style="display:none; color:#999;">Foto tidak ditemukan</span>

                        <?php else: ?>
                            <span style="color:#999;">Foto tidak ditemuka</span>
                        <?php endif; ?>

                    </td>

                    <td>
                        <?= e($r['id_mobil']) ?>
                    </td>

                    <td>
                        <?= e($r['nama_mobil']) ?>
                    </td>

                    <td>
                        <?= e($r['brand']) ?>
                    </td>

                    <td>
                        <?= rupiah($r['harga_perhari']) ?>
                    </td>

                    <td>
                        <?= e($r['status']) ?>
                    </td>

                    <td class="text-nowrap">

                        <a class="btn btn-sm btn-outline-gold"
                           href="?edit=<?= e($r['id_mobil']) ?>">
                            Edit
                        </a>

                        <form method="post"
                              class="d-inline"
                              onsubmit="return confirm('Hapus mobil ini?')">

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="mode"
                                value="delete"
                            >

                            <input
                                type="hidden"
                                name="id_mobil"
                                value="<?= e($r['id_mobil']) ?>"
                            >

                            <button
                                type="submit"
                                class="btn btn-sm btn-outline-danger">
                                Hapus
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

    </table>

</div>

<!-- ==================================================
     PREVIEW FOTO SEBELUM UPLOAD
================================================== -->

<script>
document.getElementById('foto').addEventListener('change', function() {

    const file = this.files[0];
    const preview = document.getElementById('previewFoto');

    if (file) {

        const allowed = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !allowed.includes(file.type) ||
            file.size > 5 * 1024 * 1024
        ) {

            alert('Pilih foto JPG, PNG, atau WEBP maksimal 5 MB.');

            this.value = '';
            return;
        }

        preview.src = URL.createObjectURL(file);
        preview.style.display = 'block';
    }

});
</script>

<?php require '../includes/footer.php'; ?>