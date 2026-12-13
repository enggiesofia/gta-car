<?php
require '../config.php';
require '../includes/functions.php';
require_admin();
verify_csrf();

const STATUSES = ['pending', 'settlement', 'capture', 'deny', 'cancel', 'expire', 'refund'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status_transaksi'] ?? '';

    if (in_array($status, STATUSES, true)) {
        $pdo->prepare("UPDATE payment SET status_transaksi=?, perlu_refund=CASE WHEN ?='refund' THEN 0 ELSE perlu_refund END WHERE id_payment=?")
            ->execute([$status, $status, $_POST['id_payment'] ?? '']);
        flash('Status pembayaran diperbarui.');
    }
    redirect('payments.php');
}

$rows = $pdo->query("
    SELECT p.*, b.id_user, u.nama_user
    FROM payment p
    JOIN booking b ON b.id_booking = p.id_booking
    JOIN users u ON u.id_user = b.id_user
    ORDER BY p.tgl_payment DESC
")->fetchAll();

$page_title = 'Pembayaran';
require '../includes/header.php';
?>

<h1 class="admin-title">Manajemen Pembayaran</h1>
<?php require '_nav.php'; ?>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>ID</th><th>Booking</th><th>Pelanggan</th><th>Metode</th><th>Waktu</th><th>Jumlah</th><th>Status</th><th>Ubah status</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['id_payment']) ?></td>
                    <td><?= e($r['id_booking']) ?></td>
                    <td><?= e($r['nama_user']) ?></td>
                    <td><?= e($r['method'] ?? '-') ?></td>
                    <td><?= e($r['tgl_payment']) ?></td>
                    <td><?= rupiah($r['gross_amount']) ?></td>
                    <td>
                        <?= e($r['status_transaksi']) ?>
                        <?php if (!empty($r['perlu_refund'])): ?><span class="badge text-bg-danger">perlu refund</span><?php endif; ?>
                    </td>
                    <td>
                        <form method="post" class="d-flex gap-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_payment" value="<?= e($r['id_payment']) ?>">
                            <select class="form-select form-select-sm" name="status_transaksi">
                                <?php foreach (STATUSES as $s): ?>
                                    <option <?= $r['status_transaksi'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-gold">Simpan</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require '../includes/footer.php'; ?>