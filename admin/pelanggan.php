<?php
require_once __DIR__ . '/_module_helpers.php';
$active_page = 'pelanggan';
$error = '';
$success = $_GET['success'] ?? '';
$search = trim($_GET['q'] ?? '');
$edit_customer = null;
$history_customer = null;
$history_orders = [];

try {
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$action = $_POST['action'] ?? '';
		if ($action === 'save_customer') {
			$id = trim($_POST['id_pelanggan'] ?? '');
			$name = trim($_POST['nama_lengkap'] ?? '');
			$email = strtolower(trim($_POST['email'] ?? ''));
			$whatsapp = trim($_POST['no_whatsapp'] ?? '');
			$type = $_POST['tipe_pelanggan'] ?? 'reguler';
			$password = $_POST['password'] ?? '';
			if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $whatsapp === '' || !in_array($type, ['lead', 'reguler', 'vip'], true)) {
				throw new RuntimeException('Nama, email, nomor WhatsApp, dan tipe pelanggan wajib valid.');
			}
			if ($id === '') {
				if (strlen($password) < 8) {
					throw new RuntimeException('Password pelanggan baru minimal 8 karakter.');
				}
				$id = admin_id('PLG', 2);
				$hash = password_hash($password, PASSWORD_DEFAULT);
				$save = $koneksi->prepare('INSERT INTO pelanggan (id_pelanggan, nama_lengkap, email, no_whatsapp, password_hash, tipe_pelanggan) VALUES (?, ?, ?, ?, ?, ?)');
				$save->bind_param('ssssss', $id, $name, $email, $whatsapp, $hash, $type);
			} else {
				if ($password !== '') {
					$hash = password_hash($password, PASSWORD_DEFAULT);
					$save = $koneksi->prepare('UPDATE pelanggan SET nama_lengkap = ?, email = ?, no_whatsapp = ?, password_hash = ?, tipe_pelanggan = ? WHERE id_pelanggan = ?');
					$save->bind_param('ssssss', $name, $email, $whatsapp, $hash, $type, $id);
				} else {
					$save = $koneksi->prepare('UPDATE pelanggan SET nama_lengkap = ?, email = ?, no_whatsapp = ?, tipe_pelanggan = ? WHERE id_pelanggan = ?');
					$save->bind_param('sssss', $name, $email, $whatsapp, $type, $id);
				}
			}
			$save->execute();
			$save->close();
			admin_redirect('pelanggan.php', $id === '' ? 'Pelanggan berhasil ditambahkan.' : 'Data pelanggan berhasil disimpan.');
		}
		if ($action === 'delete_customer') {
			$id = $_POST['id_pelanggan'] ?? '';
			$check = $koneksi->prepare('SELECT COUNT(*) AS total FROM pesanan WHERE id_pelanggan = ?');
			$check->bind_param('s', $id);
			$check->execute();
			$has_orders = (int) $check->get_result()->fetch_assoc()['total'] > 0;
			$check->close();
			if ($has_orders) {
				throw new RuntimeException('Pelanggan memiliki riwayat pesanan dan tidak dapat dihapus.');
			}
			$delete = $koneksi->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
			$delete->bind_param('s', $id);
			$delete->execute();
			$delete->close();
			admin_redirect('pelanggan.php', 'Pelanggan berhasil dihapus.');
		}
	}
} catch (Throwable $exception) {
	$error = $exception->getMessage();
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
	$get_edit = $koneksi->prepare('SELECT id_pelanggan, nama_lengkap, email, no_whatsapp, tipe_pelanggan FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
	$get_edit->bind_param('s', $_GET['edit']);
	$get_edit->execute();
	$edit_customer = $get_edit->get_result()->fetch_assoc();
	$get_edit->close();
}
if (isset($_GET['riwayat']) && $_GET['riwayat'] !== '') {
	$get_customer = $koneksi->prepare('SELECT id_pelanggan, nama_lengkap, email FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
	$get_customer->bind_param('s', $_GET['riwayat']);
	$get_customer->execute();
	$history_customer = $get_customer->get_result()->fetch_assoc();
	$get_customer->close();
	if ($history_customer) {
		$get_history = $koneksi->prepare('SELECT id_pesanan, grand_total, status_pesanan, waktu_pesanan FROM pesanan WHERE id_pelanggan = ? ORDER BY waktu_pesanan DESC');
		$get_history->bind_param('s', $_GET['riwayat']);
		$get_history->execute();
		$history_orders = $get_history->get_result()->fetch_all(MYSQLI_ASSOC);
		$get_history->close();
	}
}

$customer_sql = 'SELECT p.id_pelanggan, p.nama_lengkap, p.email, p.no_whatsapp, p.tipe_pelanggan, p.tanggal_daftar, COUNT(o.id_pesanan) AS total_pesanan FROM pelanggan p LEFT JOIN pesanan o ON o.id_pelanggan = p.id_pelanggan';
$params = [];
$types = '';
if ($search !== '') {
	$customer_sql .= ' WHERE p.nama_lengkap LIKE ? OR p.email LIKE ? OR p.no_whatsapp LIKE ?';
	$value = '%' . $search . '%';
	$params = [$value, $value, $value];
	$types = 'sss';
}
$customer_sql .= ' GROUP BY p.id_pelanggan ORDER BY p.tanggal_daftar DESC';
$customer_query = $koneksi->prepare($customer_sql);
if ($params) {
	$customer_query->bind_param($types, ...$params);
}
$customer_query->execute();
$customers = $customer_query->get_result()->fetch_all(MYSQLI_ASSOC);
$customer_query->close();
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pelanggan | Dashboard Admin SIBROMO</title><link rel="stylesheet" href="../assets/style.css"></head>
<body class="admin-body"><div class="admin-layout"><?php require __DIR__ . '/sidebar.php'; ?><main class="admin-main module-main">
	<header class="admin-topbar"><button class="menu-toggle" type="button" data-sidebar-open aria-label="Buka menu">☰</button><div><span class="eyebrow">Relasi pelanggan</span><h1>Manajemen pelanggan</h1><p>Kelola data pelanggan dan lihat perjalanan pesanan mereka.</p></div></header>
	<?php if ($error !== ''): ?><div class="notice module-notice"><?= admin_e($error) ?></div><?php elseif ($success !== ''): ?><div class="success-notice module-notice"><?= admin_e($success) ?></div><?php endif; ?>
	<section class="module-grid"><div class="panel module-table-panel"><div class="module-heading"><div><span class="eyebrow">Database pelanggan</span><h2>Daftar pelanggan</h2></div><a class="btn btn-primary" href="pelanggan.php#customer-form">+ Tambah pelanggan</a></div><form class="module-filter" method="get"><input type="search" name="q" value="<?= admin_e($search) ?>" placeholder="Cari nama, email, atau WhatsApp..."><button class="btn btn-secondary" type="submit">Cari</button></form><div class="table-wrap"><table class="module-table"><thead><tr><th>Pelanggan</th><th>Kontak</th><th>Tipe</th><th>Pesanan</th><th>Terdaftar</th><th>Aksi</th></tr></thead><tbody><?php if (!$customers): ?><tr><td colspan="6" class="empty-state">Belum ada pelanggan.</td></tr><?php else: foreach ($customers as $customer): ?><tr><td><strong><?= admin_e($customer['nama_lengkap']) ?></strong><small><?= admin_e($customer['id_pelanggan']) ?></small></td><td><?= admin_e($customer['email']) ?><small><?= admin_e($customer['no_whatsapp']) ?></small></td><td><span class="soft-badge badge-<?= admin_e($customer['tipe_pelanggan']) ?>"><?= admin_e(strtoupper($customer['tipe_pelanggan'])) ?></span></td><td><?= (int) $customer['total_pesanan'] ?></td><td><?= date('d M Y', strtotime($customer['tanggal_daftar'])) ?></td><td><div class="row-actions"><a href="pelanggan.php?riwayat=<?= admin_e($customer['id_pelanggan']) ?>#customer-history" title="Riwayat pesanan">▤</a><a href="pelanggan.php?edit=<?= admin_e($customer['id_pelanggan']) ?>#customer-form" title="Edit">✎</a><form method="post" onsubmit="return confirm('Hapus pelanggan ini?')"><input type="hidden" name="action" value="delete_customer"><input type="hidden" name="id_pelanggan" value="<?= admin_e($customer['id_pelanggan']) ?>"><button type="submit" title="Hapus">⌫</button></form></div></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
	<div class="panel module-form-panel" id="customer-form"><div class="module-heading"><div><span class="eyebrow"><?= $edit_customer ? 'Perbarui data' : 'Data baru' ?></span><h2><?= $edit_customer ? 'Edit pelanggan' : 'Tambah pelanggan' ?></h2></div><?php if ($edit_customer): ?><a class="text-link" href="pelanggan.php">Batal</a><?php endif; ?></div><form method="post"><input type="hidden" name="action" value="save_customer"><input type="hidden" name="id_pelanggan" value="<?= admin_e($edit_customer['id_pelanggan'] ?? '') ?>"><div class="form-group"><label for="customer-name">Nama lengkap</label><input class="admin-input" id="customer-name" name="nama_lengkap" value="<?= admin_e($edit_customer['nama_lengkap'] ?? '') ?>" required></div><div class="form-group"><label for="customer-email">Email</label><input class="admin-input" id="customer-email" type="email" name="email" value="<?= admin_e($edit_customer['email'] ?? '') ?>" required></div><div class="form-group"><label for="customer-wa">No. WhatsApp</label><input class="admin-input" id="customer-wa" name="no_whatsapp" value="<?= admin_e($edit_customer['no_whatsapp'] ?? '') ?>" required></div><div class="form-group"><label for="customer-type">Tipe pelanggan</label><select class="admin-input" id="customer-type" name="tipe_pelanggan"><option value="lead"<?= ($edit_customer['tipe_pelanggan'] ?? '') === 'lead' ? ' selected' : '' ?>>Lead</option><option value="reguler"<?= ($edit_customer['tipe_pelanggan'] ?? 'reguler') === 'reguler' ? ' selected' : '' ?>>Reguler</option><option value="vip"<?= ($edit_customer['tipe_pelanggan'] ?? '') === 'vip' ? ' selected' : '' ?>>VIP</option></select></div><div class="form-group"><label for="customer-password">Password <?= $edit_customer ? '(kosongkan jika tetap)' : '' ?></label><input class="admin-input" id="customer-password" type="password" name="password" minlength="8" <?= $edit_customer ? '' : 'required' ?>></div><button class="btn btn-primary module-submit" type="submit"><?= $edit_customer ? 'Simpan perubahan' : 'Simpan pelanggan' ?></button></form></div></section>
	<?php if ($history_customer): ?><section class="panel history-panel" id="customer-history"><div class="module-heading"><div><span class="eyebrow">Riwayat pelanggan</span><h2><?= admin_e($history_customer['nama_lengkap']) ?></h2><p class="muted"><?= admin_e($history_customer['email']) ?></p></div><a class="text-link" href="pelanggan.php">Tutup riwayat</a></div><div class="table-wrap"><table class="module-table"><thead><tr><th>ID Pesanan</th><th>Waktu</th><th>Total</th><th>Status</th><th>Detail</th></tr></thead><tbody><?php if (!$history_orders): ?><tr><td colspan="5" class="empty-state">Belum ada riwayat pesanan.</td></tr><?php else: foreach ($history_orders as $order): ?><tr><td><strong><?= admin_e($order['id_pesanan']) ?></strong></td><td><?= date('d M Y, H:i', strtotime($order['waktu_pesanan'])) ?></td><td><?= admin_rupiah((float) $order['grand_total']) ?></td><td><span class="order-status status-<?= admin_e($order['status_pesanan']) ?>"><?= admin_e(admin_status_label($order['status_pesanan'])) ?></span></td><td><a class="text-link" href="pesanan.php?detail=<?= admin_e($order['id_pesanan']) ?>">Lihat</a></td></tr><?php endforeach; endif; ?></tbody></table></div></section><?php endif; ?>
</main></div><script>document.querySelectorAll('[data-sidebar-open]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.add('sidebar-open'); }); }); document.querySelectorAll('[data-sidebar-close]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); }); });</script></body></html>
