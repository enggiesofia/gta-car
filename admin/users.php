<?php
require '../config.php';
require '../includes/functions.php';

require_admin();

$error = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'edit') {
        $id = trim($_POST['id_user'] ?? '');
        $name = trim($_POST['nama_user'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['no_hp_user'] ?? '');

        if (!$id || !$name || !$phone ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Periksa kembali data yang dimasukkan.';
        } else {
            try {

                $check = $pdo->prepare(
                    "SELECT role FROM users WHERE id_user = ?"
                );
                $check->execute([$id]);
                $account = $check->fetch();

                if (!$account || $account['role'] !== 'pelanggan') {
                    $error = 'Akun admin tidak dapat diedit melalui halaman ini.';
                } else {
                    $st = $pdo->prepare(
                        "UPDATE users
                         SET nama_user=?, email=?, no_hp_user=?
                         WHERE id_user=? AND role='pelanggan'"
                    );

                    $st->execute([$name, $email, $phone, $id]);

                    flash('Data pelanggan berhasil diperbarui.');
                    redirect('users.php');
                }
            } catch (PDOException $e) {
                $error = 'Gagal menyimpan. Email mungkin sudah digunakan.';
            }
        }
    }

    if ($action === 'delete') {
        $id = $_POST['id_user'] ?? '';

        try {
            $st = $pdo->prepare(
                "DELETE FROM users
                 WHERE id_user=? AND role='pelanggan'"
            );
            $st->execute([$id]);

            if ($st->rowCount() > 0) {
                flash('Akun pelanggan berhasil dihapus.');
            } else {
                flash('Akun tidak ditemukan atau tidak dapat dihapus.', 'danger');
            }

        } catch (PDOException $e) {
            flash(
                'Akun tidak dapat dihapus karena masih memiliki booking atau review.',
                'danger'
            );
        }

        redirect('users.php');
    }
}

if (isset($_GET['edit'])) {
    $st = $pdo->prepare(
        "SELECT id_user,nama_user,email,no_hp_user,role
         FROM users
         WHERE id_user=? AND role='pelanggan'"
    );

    $st->execute([$_GET['edit']]);
    $edit = $st->fetch();

    if (!$edit) {
        flash('Akun tidak ditemukan atau bukan akun pelanggan.', 'danger');
        redirect('users.php');
    }
}

$rows = $pdo->query(
    "SELECT id_user,nama_user,email,no_hp_user,role
     FROM users
     ORDER BY role ASC, nama_user ASC"
)->fetchAll();

$page_title = 'Manajemen Pengguna';

require '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-end flex-wrap">
    <div>
        <div class="eyebrow small fw-bold">MASTER DATA</div>
        <h1 class="admin-title">Manajemen Pengguna</h1>
        <p class="muted">Kelola data akun pelanggan yang terdaftar.</p>
    </div>

    <span class="muted small">
        <?= count($rows) ?> akun terdaftar
    </span>
</div>

<?php require '_nav.php'; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<?php if ($edit): ?>
<div class="card mb-4">
    <div class="card-header p-3 fw-bold">
        Edit Data Pelanggan
    </div>

    <div class="card-body p-4">
        <form method="POST" class="row g-3">

            <?= csrf_field() ?>

            <input type="hidden" name="action" value="edit">

            <input type="hidden"
                   name="id_user"
                   value="<?= e($edit['id_user']) ?>">

            <div class="col-md-3">
                <label class="form-label">ID User</label>
                <input class="form-control"
                       value="<?= e($edit['id_user']) ?>"
                       readonly>
            </div>

            <div class="col-md-3">
                <label class="form-label">Nama</label>
                <input class="form-control"
                       name="nama_user"
                       value="<?= e($edit['nama_user']) ?>"
                       required>
            </div>

            <div class="col-md-3">
                <label class="form-label">Email</label>
                <input class="form-control"
                       type="email"
                       name="email"
                       value="<?= e($edit['email']) ?>"
                       required>
            </div>

            <div class="col-md-3">
                <label class="form-label">Nomor HP</label>
                <input class="form-control"
                       name="no_hp_user"
                       value="<?= e($edit['no_hp_user']) ?>"
                       required>
            </div>

            <div class="col-12">
                <button class="btn btn-gold" type="submit">
                    Simpan Perubahan
                </button>

                <a href="users.php" class="btn btn-outline-gold">
                    Batal
                </a>
            </div>

        </form>
    </div>
</div>
<?php endif; ?>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>No. HP</th>
                <th>Role</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['id_user']) ?></td>
                <td><?= e($r['nama_user']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td><?= e($r['no_hp_user']) ?></td>

                <td>
                    <?php if ($r['role'] === 'admin'): ?>
                        <span class="badge text-bg-danger">
                            Admin
                        </span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary">
                            Pelanggan
                        </span>
                    <?php endif; ?>
                </td>

                <td class="text-nowrap">
                    <?php if ($r['role'] === 'pelanggan'): ?>

                        <a class="btn btn-sm btn-outline-gold"
                           href="?edit=<?= e($r['id_user']) ?>">
                            Edit
                        </a>

                        <form method="POST"
                              class="d-inline"
                              onsubmit="return confirm('Yakin ingin menghapus akun pelanggan ini?')">

                            <?= csrf_field() ?>

                            <input type="hidden"
                                   name="action"
                                   value="delete">

                            <input type="hidden"
                                   name="id_user"
                                   value="<?= e($r['id_user']) ?>">

                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger">
                                Hapus
                            </button>
                        </form>

                    <?php else: ?>

                        <span class="muted small">
                            Akun dilindungi
                        </span>

                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require '../includes/footer.php'; ?>
