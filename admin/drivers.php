<?php
require '../config.php';
require '../includes/functions.php';
require_admin();
verify_csrf();

const UPLOAD_DIR   = __DIR__ . '/../uploads/';
const MAX_SIZE     = 5 * 1024 * 1024;
const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const STATUSES     = ['available', 'unavailable'];
const TEXT_FIELDS  = ['id_driver' => 'ID Driver', 'nama_driver' => 'Nama Driver', 'no_hp_driver' => 'Nomor HP', 'daily_fee' => 'Tarif per Hari'];

function upload_foto_driver(array $f): string
{
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload foto gagal. Coba pilih file lagi.');
    if ($f['size'] > MAX_SIZE) throw new RuntimeException('Ukuran foto maksimal 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(ALLOWED_MIME[$mime])) throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) throw new RuntimeException('Folder upload tidak bisa dibuat.');
    $name = 'driver_' . bin2hex(random_bytes(8)) . '.' . ALLOWED_MIME[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) throw new RuntimeException('Foto gagal disimpan ke folder upload.');
    return $name;
}

function hapus_foto(?string $name): void
{
    if ($name && is_file($p = UPLOAD_DIR . basename($name))) @unlink($p);
}

function find_driver(PDO $pdo, string $id): array|false
{
    $s = $pdo->prepare('SELECT * FROM driver WHERE id_driver=?');
    $s->execute([$id]);
    return $s->fetch();
}

function hapus_driver(PDO $pdo, string $id): void
{
    $driver = find_driver($pdo, $id);
    try {
        $pdo->prepare('DELETE FROM driver WHERE id_driver=?')->execute([$id]);
        if ($driver) hapus_foto($driver['photo']);
        flash('Driver dihapus.');
    } catch (PDOException $e) {
        flash('Driver tidak dapat dihapus: ' . $e->getMessage(), 'danger');
    }
}

function simpan_driver(PDO $pdo, array $d, bool $isEdit, string $photo): void
{
    $fee    = (int) $d['daily_fee'];
    $status = in_array($d['status'] ?? '', STATUSES, true) ? $d['status'] : 'available';
    if ($isEdit) {
        $pdo->prepare('UPDATE driver SET nama_driver=?, no_hp_driver=?, photo=?, daily_fee=?, status=? WHERE id_driver=?')
            ->execute([$d['nama_driver'], $d['no_hp_driver'], $photo, $fee, $status, $d['id_driver']]);
    } else {
        $pdo->prepare('INSERT INTO driver (id_driver, nama_driver, no_hp_driver, photo, daily_fee, status) VALUES (?,?,?,?,?,?)')
            ->execute([$d['id_driver'], $d['nama_driver'], $d['no_hp_driver'], $photo, $fee, $status]);
    }
}

$edit  = isset($_GET['edit']) ? find_driver($pdo, $_GET['edit']) : null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;

    if (($d['action'] ?? '') === 'delete') {
        hapus_driver($pdo, $d['id_driver'] ?? '');
        redirect('drivers.php');
    }

    $isEdit   = ($d['mode'] ?? '') === 'edit';
    $oldPhoto = $d['photo_lama'] ?? '';
    $photo    = $oldPhoto;
    $newPhoto = null;

    try {
        if (!empty($_FILES['photo']['name'])) {
            $photo = $newPhoto = upload_foto_driver($_FILES['photo']);
        } elseif (!$isEdit) {
            throw new RuntimeException('Foto driver wajib diunggah.');
        }
        simpan_driver($pdo, $d, $isEdit, $photo);
        if ($isEdit && $newPhoto) hapus_foto($oldPhoto);
        flash($isEdit ? 'Driver diperbarui.' : 'Driver ditambahkan.');
        redirect('drivers.php');
    } catch (RuntimeException | PDOException $e) {
        if ($e instanceof PDOException) hapus_foto($newPhoto);
        $error = $e instanceof PDOException ? 'Gagal menyimpan driver. Periksa ID dan data.' : $e->getMessage();
        $edit  = $d;
        $edit['photo'] = $oldPhoto;
    }
}

$rows       = $pdo->query('SELECT * FROM driver ORDER BY id_driver')->fetchAll();
$page_title = 'CRUD Driver';
require '../includes/header.php';
?>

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

            <?php foreach (TEXT_FIELDS as $name => $label): ?>
                <div class="col-md-4">
                    <label class="form-label"><?= e($label) ?></label>
                    <input class="form-control" name="<?= e($name) ?>" value="<?= e($edit[$name] ?? '') ?>" <?= ($name === 'id_driver' && $edit) ? 'readonly' : '' ?> required>
                </div>
            <?php endforeach; ?>

            <div class="col-md-4">
                <label class="form-label">Foto Driver</label>
                <input class="form-control" type="file" name="photo" accept="<?= e(implode(',', array_keys(ALLOWED_MIME))) ?>" <?= $edit ? '' : 'required' ?>>
                <div class="form-text muted">
                    Format JPG, PNG, WEBP. Maksimal 5 MB.
                    <?php if (!empty($edit['photo'])): ?>Foto saat ini: <?= e($edit['photo']) ?>. Kosongkan jika tidak ingin mengganti.<?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <?php foreach (STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= ($edit['status'] ?? 'available') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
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
            <tr><th>ID</th><th>Nama</th><th>HP</th><th>Tarif</th><th>Status</th><th>Aksi</th></tr>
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
                        <a class="btn btn-sm btn-outline-gold" href="?edit=<?= urlencode($r['id_driver']) ?>">Edit</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Hapus driver?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id_driver" value="<?= e($r['id_driver']) ?>">
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require '../includes/footer.php'; ?>