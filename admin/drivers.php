<?php 

require '../config.php';
require '../includes/functions.php';
require_admin();
verify_csrf();

$upload_dir = __DIR__ . '/../uploads/';
$max_size   = 5 * 1024 * 1024; 
$allowed    = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

function upload_foto_driver(array $file, string $dir, array $allowed, int $max): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload foto gagal. Coba pilih file lagi.');
    }
    if ($file['size'] > $max) {
        throw new RuntimeException('Ukuran foto maksimal 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    }
    if (!is_dir($dir) && !mkdir($dir, 0777, true)) {
        throw new RuntimeException('Folder upload tidak bisa dibuat.');
    }
    $name = 'driver_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        throw new RuntimeException('Foto gagal disimpan ke folder upload.');
    }
    return $name;
}

$edit  = null;
$error = '';

if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM driver WHERE id_driver=?");
    $s->execute([$_GET['edit']]);
    $edit = $s->fetch();
}

if (isset($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM driver WHERE id_driver=?")->execute([$_GET['delete']]);
        flash('Driver dihapus.');
    } catch (PDOException $e) {
        flash('Driver tidak dapat dihapus: ' . $e->getMessage(), 'danger');
    }
    redirect('drivers.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d        = $_POST;
    $isEdit   = ($d['mode'] ?? '') === 'edit';
    $oldPhoto = $d['photo_lama'] ?? '';
    $photo    = $oldPhoto;
    $newPhoto = null;

    try {
        if (!empty($_FILES['photo']['name'])) {
            $newPhoto = upload_foto_driver($_FILES['photo'], $upload_dir, $allowed, $max_size);
            $photo    = $newPhoto;
        } elseif (!$isEdit) {
            throw new RuntimeException('Foto driver wajib diunggah.');
        }

        if ($isEdit) {
            $s = $pdo->prepare("UPDATE driver SET nama_driver=?,no_hp_driver=?,photo=?,daily_fee=?,status=? WHERE id_driver=?");
            $s->execute([$d['nama_driver'], $d['no_hp_driver'], $photo, (int)$d['daily_fee'], $d['status'], $d['id_driver']]);

            if ($newPhoto && $oldPhoto && is_file($upload_dir . basename($oldPhoto))) {
                @unlink($upload_dir . basename($oldPhoto));
            }
            flash('Driver diperbarui.');
        } else {
            $s = $pdo->prepare("INSERT INTO driver VALUES(?,?,?,?,?,?)");
            $s->execute([$d['id_driver'], $d['nama_driver'], $d['no_hp_driver'], $photo, (int)$d['daily_fee'], $d['status']]);
            flash('Driver ditambahkan.');
        }
        redirect('drivers.php');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        $edit  = $d;
        $edit['photo'] = $oldPhoto;
    } catch (PDOException $e) {
        if ($newPhoto && is_file($upload_dir . $newPhoto)) {
            @unlink($upload_dir . $newPhoto);
        }
        $error = 'Gagal menyimpan driver. Periksa ID dan data.';
        $edit  = $d;
        $edit['photo'] = $oldPhoto;
    }
}

$rows = $pdo->query("SELECT * FROM driver ORDER BY id_driver")->fetchAll();
$page_title = 'CRUD Driver';
require '../includes/header.php'; ?>

<h1 class="admin-title">Manajemen Driver</h1>
<?php require '_nav.php'; ?>

<div class="card mb-4">
    <div class="card-header p-3 fw-bold"><?= $edit ? 'Edit driver' : 'Tambah driver' ?></div>
    <div class="card-body p-4">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="row g-3">
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="<?= $edit ? 'edit' : 'create' ?>">
            <input type="hidden" name="photo_lama" value="<?= e($edit['photo'] ?? '') ?>">

            <?php foreach (['id_driver' => 'ID Driver', 'nama_driver' => 'Nama Driver', 'no_hp_driver' => 'Nomor HP', 'daily_fee' => 'Tarif per Hari'] as $n => $label): ?>
                <div class="col-md-4">
                    <label class="form-label"><?= e($label) ?></label>
                    <input class="form-control" name="<?= e($n) ?>" value="<?= e($edit[$n] ?? '') ?>"
                        <?= $n === 'id_driver' && $edit ? 'readonly' : '' ?> required>
                </div>
            <?php endforeach; ?>

            <div class="col-md-4">
                <label class="form-label">Foto Driver</label>
                <input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                    <?= $edit ? '' : 'required' ?>>
                <div class="form-text muted">
                    Format JPG, PNG, WEBP. Maksimal 5 MB.
                    <?php if (!empty($edit['photo'])): ?>
                        Foto saat ini: <?= e($edit['photo']) ?>. Kosongkan jika tidak ingin mengganti.
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="available" <?= ($edit['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>available</option>
                    <option value="unavailable" <?= ($edit['status'] ?? '') === 'unavailable' ? 'selected' : '' ?>>unavailable</option>
                </select>
            </div>

            <div class="col-12">
                <button class="btn btn-gold"><?= $edit ? 'Simpan perubahan' : 'Tambah driver' ?></button>
                <?php if ($edit): ?><a href="drivers.php" class="btn btn-outline-gold">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>HP</th>
                <th>Tarif</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['id_driver']) ?></td>
                    <td><?= e($r['nama_driver']) ?></td>
                    <td><?= e($r['no_hp_driver']) ?></td>
                    <td><?= rupiah($r['daily_fee']) ?></td>
                    <td><?= e($r['status']) ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-gold" href="?edit=<?= e($r['id_driver']) ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus driver?')" href="?delete=<?= e($r['id_driver']) ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require '../includes/footer.php'; ?>