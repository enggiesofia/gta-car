<?php 

require '../config.php';
require '../includes/functions.php';
require_admin();
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed = ['pending', 'settlement', 'capture', 'deny', 'cancel', 'expire', 'refund'];
    if (in_array($_POST['status_transaksi'] ?? '', $allowed, true)) {
        $st = $pdo->prepare("UPDATE payment SET status_transaksi=?, perlu_refund=CASE WHEN ?='refund' THEN 0 ELSE perlu_refund END WHERE id_payment=?");
        $st->execute([$_POST['status_transaksi'], $_POST['status_transaksi'], $_POST['id_payment'] ?? '']);
        flash('Status pembayaran diperbarui.');
    }
    redirect('payments.php');
}
$rows = $pdo->query("SELECT p.*,b.id_user,u.nama_user FROM payment p JOIN booking b ON b.id_booking=p.id_booking JOIN users u ON u.id_user=b.id_user ORDER BY p.tgl_payment DESC")->fetchAll();
$page_title = 'Pembayaran';
require '../includes/header.php'; ?><h1 class="admin-title">Manajemen Pembayaran</h1><?php require '_nav.php'; ?><div class="table-wrap">
    <table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Booking</th>
            <th>Pelanggan</th>
            <th>Metode</th>
            <th>Waktu</th>
            <th>Jumlah</th>
            <th>Status</th>
            <th>Ubah status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td title="<?= e($r['id_payment']) ?>"><?= e(substr($r['id_payment'], 0, 6)) ?></td>
                <td title="<?= e($r['id_booking']) ?>"><?= e(substr($r['id_booking'], 0, 6)) ?></td>
                <td><?= e($r['nama_user']) ?></td>
                <td><?= e($r['method'] ?? '-') ?></td>
                <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($r['tgl_payment']))) ?></td>
                <td class="text-nowrap"><?= rupiah($r['gross_amount']) ?></td>
                <td><?= e($r['status_transaksi']) ?><?= !empty($r['perlu_refund']) ? ' <span class="badge text-bg-danger">perlu refund</span>' : '' ?></td>
                <td class="text-nowrap">
                    <form method="post" class="d-flex gap-2 align-items-stretch">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_payment" value="<?= e($r['id_payment']) ?>">
                        <select class="form-select form-select-sm w-auto" name="status_transaksi">
                            <?php foreach (['pending', 'settlement', 'capture', 'deny', 'cancel', 'expire', 'refund'] as $s): ?>
                                <option <?= $r['status_transaksi'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-gold flex-shrink-0 text-nowrap">Simpan</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>