<?php 

require '../config.php';
require '../includes/functions.php';
require_admin();
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowed = ['menunggu', 'dikonfirmasi', 'berlangsung', 'selesai', 'batal'];
    if (in_array($_POST['status'] ?? '', $allowed, true)) {
        $st = $pdo->prepare("UPDATE booking SET status=? WHERE id_booking=?");
        $st->execute([$_POST['status'], $_POST['id_booking']]);
        flash('Status booking diperbarui.');
    }
    redirect('bookings.php');
}
$rows = $pdo->query("SELECT b.*,u.nama_user,m.nama_mobil FROM booking b JOIN users u ON u.id_user=b.id_user JOIN mobil m ON m.id_mobil=b.id_mobil ORDER BY b.tgl_pinjam DESC")->fetchAll();
$page_title = 'Kelola Booking';
require '../includes/header.php'; ?><h1 class="admin-title">Manajemen Booking</h1><?php require '_nav.php'; ?><div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Mobil</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Status</th>
                <th>Ubah</th>
            </tr>
        </thead>
        <tbody><?php foreach ($rows as $r): ?><tr>
                    <td><?= e($r['id_booking']) ?></td>
                    <td><?= e($r['nama_user']) ?></td>
                    <td><?= e($r['nama_mobil']) ?></td>
                    <td><?= e($r['tgl_pinjam']) ?> – <?= e($r['tgl_kembali']) ?></td>
                    <td><?= rupiah($r['total_harga']) ?></td>
                    <td><?= e($r['status']) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-2 align-items-stretch">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_booking" value="<?= e($r['id_booking']) ?>">
                            <select class="form-select form-select-sm w-auto" name="status">
                                <?php foreach (['menunggu', 'dikonfirmasi', 'berlangsung', 'selesai', 'batal'] as $s): ?>
                                    <option <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-gold flex-shrink-0 text-nowrap">Simpan</button>
                        </form>
                    </td>
                </tr><?php endforeach; ?></tbody>
    </table>
</div><?php require '../includes/footer.php'; ?>