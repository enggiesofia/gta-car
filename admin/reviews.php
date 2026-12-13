<?php
require '../config.php';
require '../includes/functions.php';
require_admin();
verify_csrf();

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM review WHERE id_review=?")->execute([$_GET['delete']]);
    flash('Review dihapus.');
    redirect('reviews.php');
}

$rows = $pdo->query("
    SELECT r.*, u.nama_user, m.nama_mobil
    FROM review r
    JOIN users u ON u.id_user = r.id_user
    JOIN mobil m ON m.id_mobil = r.id_mobil
    ORDER BY r.id_review DESC
")->fetchAll();

$page_title = 'Review';
require '../includes/header.php';
?>

<h1 class="admin-title">Manajemen Review</h1>
<?php require '_nav.php'; ?>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Pelanggan</th>
                <th>Mobil</th>
                <th>Rating</th>
                <th>Komentar</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['id_review']) ?></td>
                    <td><?= e($r['nama_user']) ?></td>
                    <td><?= e($r['nama_mobil']) ?></td>
                    <td class="text-gold"><?= e($r['rating']) ?></td>
                    <td><?= e($r['komen']) ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('Hapus review?')"
                            href="?delete=<?= e($r['id_review']) ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require '../includes/footer.php'; ?>