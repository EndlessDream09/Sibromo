<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin_id'])) {
	header('Location: login.php');
	exit;
}

$active_page = 'produk';
$error = '';
$success = $_GET['success'] ?? '';
$edit_product = null;
$edit_images = [];
$edit_voucher = null;
$search = trim($_GET['q'] ?? '');
$category_filter = trim($_GET['kategori'] ?? '');

$koneksi->query("CREATE TABLE IF NOT EXISTS voucher (
	id_voucher VARCHAR(30) NOT NULL,
	kode_voucher VARCHAR(30) NOT NULL,
	nama_voucher VARCHAR(100) NOT NULL,
	jenis_diskon ENUM('persentase', 'nominal') NOT NULL,
	nilai_diskon DECIMAL(12,2) NOT NULL,
	minimal_belanja DECIMAL(12,2) NOT NULL DEFAULT 0.00,
	maksimal_diskon DECIMAL(12,2) NULL,
	kuota INT NULL,
	tanggal_mulai DATETIME NOT NULL,
	tanggal_selesai DATETIME NOT NULL,
	status_aktif TINYINT(1) NOT NULL DEFAULT 1,
	PRIMARY KEY (id_voucher),
	UNIQUE KEY uq_voucher_kode (kode_voucher),
	INDEX idx_voucher_status_period (status_aktif, tanggal_mulai, tanggal_selesai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

function e(string $value): string {
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function product_id(mysqli $koneksi): string {
	do {
		$id = 'PRD' . date('ymdHis') . random_int(10, 99);
		$check = $koneksi->prepare('SELECT id_produk FROM produk WHERE id_produk = ?');
		$check->bind_param('s', $id);
		$check->execute();
		$exists = $check->get_result()->num_rows > 0;
		$check->close();
	} while ($exists);
	return $id;
}

function image_id(): string {
	return 'IMG' . date('ymdHis') . random_int(10, 99);
}

function redirect_product(string $message): never {
	header('Location: produk.php?success=' . urlencode($message));
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';

	try {
		if ($action === 'save_voucher') {
			$voucher_id = trim($_POST['id_voucher'] ?? '');
			$is_new_voucher = $voucher_id === '';
			$code = strtoupper(trim($_POST['kode_voucher'] ?? ''));
			$name = trim($_POST['nama_voucher'] ?? '');
			$type = $_POST['jenis_diskon'] ?? '';
			$value = (float) ($_POST['nilai_diskon'] ?? 0);
			$minimum = (float) ($_POST['minimal_belanja'] ?? 0);
			$maximum_input = trim($_POST['maksimal_diskon'] ?? '');
			$maximum = $maximum_input === '' ? null : (float) $maximum_input;
			$quota_input = trim($_POST['kuota'] ?? '');
			$quota = $quota_input === '' ? null : (int) $quota_input;
			$start_time = strtotime($_POST['tanggal_mulai'] ?? '');
			$end_time = strtotime($_POST['tanggal_selesai'] ?? '');
			$status = (int) ($_POST['status_aktif'] ?? 0);

			if ($code === '' || strlen($code) > 30 || $name === '' || !in_array($type, ['persentase', 'nominal'], true) || $value <= 0 || $minimum < 0 || ($maximum !== null && $maximum <= 0) || ($quota !== null && $quota < 0) || $start_time === false || $end_time === false || $end_time <= $start_time || !in_array($status, [0, 1], true)) {
				throw new RuntimeException('Periksa kembali kode, diskon, kuota, dan periode voucher.');
			}
			if ($type === 'persentase' && round($value, 2) > 100) {
				throw new RuntimeException('Diskon persentase maksimal 100%. Nilai yang diterima: ' . rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%. Jika memasukkan potongan rupiah, pilih jenis diskon nominal.');
			}
			if ($type === 'nominal' && $maximum !== null) {
				throw new RuntimeException('Batas maksimal diskon hanya digunakan untuk voucher persentase.');
			}

			$start_at = date('Y-m-d H:i:s', $start_time);
			$end_at = date('Y-m-d H:i:s', $end_time);
			if ($is_new_voucher) {
				$voucher_id = 'VCH' . date('ymdHis') . random_int(10, 99);
				$save_voucher = $koneksi->prepare('INSERT INTO voucher (id_voucher, kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, tanggal_mulai, tanggal_selesai, status_aktif) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
				$save_voucher->bind_param('ssssdddissi', $voucher_id, $code, $name, $type, $value, $minimum, $maximum, $quota, $start_at, $end_at, $status);
			} else {
				$save_voucher = $koneksi->prepare('UPDATE voucher SET kode_voucher = ?, nama_voucher = ?, jenis_diskon = ?, nilai_diskon = ?, minimal_belanja = ?, maksimal_diskon = ?, kuota = ?, tanggal_mulai = ?, tanggal_selesai = ?, status_aktif = ? WHERE id_voucher = ?');
				$save_voucher->bind_param('sssdddissis', $code, $name, $type, $value, $minimum, $maximum, $quota, $start_at, $end_at, $status, $voucher_id);
			}
			$save_voucher->execute();
			$save_voucher->close();
			redirect_product($is_new_voucher ? 'Voucher berhasil ditambahkan.' : 'Voucher berhasil disimpan.');
		}

		if ($action === 'delete_voucher') {
			$voucher_id = trim($_POST['id_voucher'] ?? '');
			$delete_voucher = $koneksi->prepare('DELETE FROM voucher WHERE id_voucher = ?');
			$delete_voucher->bind_param('s', $voucher_id);
			$delete_voucher->execute();
			$delete_voucher->close();
			redirect_product('Voucher berhasil dihapus.');
		}

		if ($action === 'save_category') {
			$category_name = trim($_POST['nama_kategori'] ?? '');
			if ($category_name === '') {
				throw new RuntimeException('Nama kategori wajib diisi.');
			}
			$category_id = 'CAT' . date('ymdHis') . random_int(10, 99);
			$save_category = $koneksi->prepare('INSERT INTO kategori_produk (id_kategori, nama_kategori) VALUES (?, ?)');
			$save_category->bind_param('ss', $category_id, $category_name);
			$save_category->execute();
			$save_category->close();
			redirect_product('Kategori berhasil ditambahkan.');
		}

		if ($action === 'delete_category') {
			$category_id = $_POST['id_kategori'] ?? '';
			$used = $koneksi->prepare('SELECT COUNT(*) AS total FROM produk WHERE id_kategori = ? AND is_deleted = 0');
			$used->bind_param('s', $category_id);
			$used->execute();
			$is_used = (int) $used->get_result()->fetch_assoc()['total'] > 0;
			$used->close();
			if ($is_used) {
				throw new RuntimeException('Kategori masih dipakai produk aktif dan tidak dapat dihapus.');
			}
			$delete_category = $koneksi->prepare('DELETE FROM kategori_produk WHERE id_kategori = ?');
			$delete_category->bind_param('s', $category_id);
			$delete_category->execute();
			$delete_category->close();
			redirect_product('Kategori berhasil dihapus.');
		}

		if ($action === 'delete_product') {
			$product_id = $_POST['id_produk'] ?? '';
			$delete_product = $koneksi->prepare('UPDATE produk SET is_deleted = 1 WHERE id_produk = ?');
			$delete_product->bind_param('s', $product_id);
			$delete_product->execute();
			$delete_product->close();
			redirect_product('Produk berhasil dihapus dari daftar.');
		}

		if ($action === 'save_product') {
			$product_id = trim($_POST['id_produk'] ?? '');
			$is_new_product = $product_id === '';
			$category_id = trim($_POST['id_kategori'] ?? '');
			$name = trim($_POST['nama_produk'] ?? '');
			$description = trim($_POST['deskripsi'] ?? '');
			$price = (float) ($_POST['harga_aktif'] ?? 0);
			$stock = (int) ($_POST['stok_terkini'] ?? 0);
			$stock_limit = (int) ($_POST['batas_stok'] ?? 5);

			if ($name === '' || $category_id === '' || $price <= 0 || $stock < 0 || $stock_limit < 0) {
				throw new RuntimeException('Nama, kategori, harga, dan stok harus diisi dengan benar.');
			}

			$koneksi->begin_transaction();
			if ($product_id === '') {
				$product_id = product_id($koneksi);
				$save_product = $koneksi->prepare('INSERT INTO produk (id_produk, id_kategori, nama_produk, deskripsi, harga_aktif, stok_terkini, batas_stok) VALUES (?, ?, ?, ?, ?, ?, ?)');
				$save_product->bind_param('ssssdii', $product_id, $category_id, $name, $description, $price, $stock, $stock_limit);
			} else {
				$save_product = $koneksi->prepare('UPDATE produk SET id_kategori = ?, nama_produk = ?, deskripsi = ?, harga_aktif = ?, stok_terkini = ?, batas_stok = ? WHERE id_produk = ? AND is_deleted = 0');
				$save_product->bind_param('sssdiis', $category_id, $name, $description, $price, $stock, $stock_limit, $product_id);
			}
			$save_product->execute();
			$save_product->close();

			if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
				$file = $_FILES['gambar'];
				$allowed_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
				$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
				if ($file['error'] !== UPLOAD_ERR_OK || !isset($allowed_types[$mime]) || $file['size'] > 2 * 1024 * 1024) {
					throw new RuntimeException('Gambar harus JPG, PNG, atau WebP dan maksimal 2 MB.');
				}
				$image_name = strtolower($product_id . '-' . bin2hex(random_bytes(5)) . '.' . $allowed_types[$mime]);
				$image_dir = __DIR__ . '/../assets/image/';
				if (!is_dir($image_dir) || !move_uploaded_file($file['tmp_name'], $image_dir . $image_name)) {
					throw new RuntimeException('Gambar gagal disimpan. Pastikan folder assets/image dapat ditulis.');
				}
				$image_url = 'assets/image/' . $image_name;
				$save_image = $koneksi->prepare('INSERT INTO gambar_produk (id_gambar, id_produk, url_gambar, is_utama) VALUES (?, ?, ?, 1)');
				$image_key = image_id();
				$save_image->bind_param('sss', $image_key, $product_id, $image_url);
				$save_image->execute();
				$save_image->close();
			}
			$koneksi->commit();
			redirect_product($is_new_product ? 'Produk berhasil ditambahkan.' : 'Produk berhasil disimpan.');
		}
	} catch (Throwable $exception) {
		if ($koneksi->errno || $koneksi->thread_id) {
			@$koneksi->rollback();
		}
		$error = $exception->getMessage();
	}
}

if (isset($_GET['edit_voucher']) && $_GET['edit_voucher'] !== '') {
	$get_voucher = $koneksi->prepare('SELECT id_voucher, kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, tanggal_mulai, tanggal_selesai, status_aktif FROM voucher WHERE id_voucher = ? LIMIT 1');
	$get_voucher->bind_param('s', $_GET['edit_voucher']);
	$get_voucher->execute();
	$edit_voucher = $get_voucher->get_result()->fetch_assoc();
	$get_voucher->close();
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
	$edit_id = $_GET['edit'];
	$get_edit = $koneksi->prepare('SELECT id_produk, id_kategori, nama_produk, deskripsi, harga_aktif, stok_terkini, batas_stok FROM produk WHERE id_produk = ? AND is_deleted = 0 LIMIT 1');
	$get_edit->bind_param('s', $edit_id);
	$get_edit->execute();
	$edit_product = $get_edit->get_result()->fetch_assoc();
	$get_edit->close();
	if ($edit_product) {
		$get_images = $koneksi->prepare('SELECT url_gambar FROM gambar_produk WHERE id_produk = ? ORDER BY is_utama DESC');
		$get_images->bind_param('s', $edit_id);
		$get_images->execute();
		$edit_images = $get_images->get_result()->fetch_all(MYSQLI_ASSOC);
		$get_images->close();
	}
}

$categories = $koneksi->query('SELECT id_kategori, nama_kategori FROM kategori_produk ORDER BY nama_kategori ASC')->fetch_all(MYSQLI_ASSOC);
$category_map = [];
foreach ($categories as $category) {
	$category_map[$category['id_kategori']] = $category['nama_kategori'];
}

$product_sql = 'SELECT p.id_produk, p.id_kategori, p.nama_produk, p.harga_aktif, p.stok_terkini, p.batas_stok, c.nama_kategori, (SELECT g.url_gambar FROM gambar_produk g WHERE g.id_produk = p.id_produk ORDER BY g.is_utama DESC LIMIT 1) AS gambar FROM produk p INNER JOIN kategori_produk c ON c.id_kategori = p.id_kategori WHERE p.is_deleted = 0';
$params = [];
$types = '';
if ($search !== '') {
	$product_sql .= ' AND (p.nama_produk LIKE ? OR p.id_produk LIKE ?)';
	$search_value = '%' . $search . '%';
	$params[] = $search_value;
	$params[] = $search_value;
	$types .= 'ss';
}
if ($category_filter !== '') {
	$product_sql .= ' AND p.id_kategori = ?';
	$params[] = $category_filter;
	$types .= 's';
}
$product_sql .= ' ORDER BY p.nama_produk ASC';
$product_query = $koneksi->prepare($product_sql);
if ($params) {
	$product_query->bind_param($types, ...$params);
}
$product_query->execute();
$products = $product_query->get_result()->fetch_all(MYSQLI_ASSOC);
$product_query->close();
$total_products = count($products);
$low_stock = count(array_filter($products, static fn (array $product): bool => (int) $product['stok_terkini'] <= (int) $product['batas_stok']));
$vouchers = $koneksi->query('SELECT id_voucher, kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, tanggal_mulai, tanggal_selesai, status_aktif FROM voucher ORDER BY tanggal_mulai DESC')->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Produk | Dashboard Admin SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260925">
</head>
<body class="admin-body">
<div class="admin-layout">
	<?php require __DIR__ . '/sidebar.php'; ?>
	<main class="admin-main product-main">
		<header class="admin-topbar"><button class="menu-toggle" type="button" data-sidebar-open aria-label="Buka menu">☰</button><div><span class="eyebrow">Katalog toko</span><h1>Manajemen produk</h1><p>Kelola menu, harga, stok, dan gambar produk SIBROMO.</p></div><div class="topbar-actions"><span class="topbar-date">Jumat, 25 Sep 2026</span></div></header>
		<?php if ($error !== ''): ?><div class="notice product-notice"><?= e($error) ?></div><?php elseif ($success !== ''): ?><div class="success-notice"><?= e($success) ?></div><?php endif; ?>
		<section class="product-summary"><div><span class="eyebrow">Ringkasan katalog</span><h2>Daftar produk</h2></div><div class="product-stats"><span><strong><?= $total_products ?></strong> produk aktif</span><span class="stock-warning"><strong><?= $low_stock ?></strong> stok menipis</span></div></section>
		<section class="product-workspace">
			<div class="product-list-panel panel">
				<div class="product-toolbar"><form method="get" class="product-search"><input name="q" type="search" value="<?= e($search) ?>" placeholder="Cari nama atau ID produk..." aria-label="Cari produk"><button type="submit" aria-label="Cari produk">⌕</button></form><form method="get" class="category-filter"><input type="hidden" name="q" value="<?= e($search) ?>"><select name="kategori" onchange="this.form.submit()" aria-label="Filter kategori"><option value="">Semua kategori</option><?php foreach ($categories as $category): ?><option value="<?= e($category['id_kategori']) ?>"<?= $category_filter === $category['id_kategori'] ? ' selected' : '' ?>><?= e($category['nama_kategori']) ?></option><?php endforeach; ?></select></form><a class="btn btn-primary product-add-button" href="produk.php#product-form">+ Tambah produk</a></div>
				<div class="table-wrap product-table-wrap"><table class="product-table"><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php if (!$products): ?><tr><td colspan="6" class="empty-state">Belum ada produk aktif.</td></tr><?php else: foreach ($products as $product): ?><tr><td><div class="product-cell"><div class="product-thumb"><?php if ($product['gambar']): ?><img src="../<?= e($product['gambar']) ?>" alt="<?= e($product['nama_produk']) ?>"><?php else: ?><span>☕</span><?php endif; ?></div><div><strong><?= e($product['nama_produk']) ?></strong><small><?= e($product['id_produk']) ?></small></div></div></td><td><?= e($product['nama_kategori']) ?></td><td><strong>Rp<?= number_format((float) $product['harga_aktif'], 0, ',', '.') ?></strong></td><td><?= number_format((int) $product['stok_terkini'], 0, ',', '.') ?> pcs</td><td><?php $is_low = (int) $product['stok_terkini'] <= (int) $product['batas_stok']; ?><span class="product-status <?= $is_low ? 'is-low' : 'is-ready' ?>"><?= $is_low ? 'Stok menipis' : 'Tersedia' ?></span></td><td><div class="product-actions"><a href="produk.php?edit=<?= e($product['id_produk']) ?>#product-form" aria-label="Edit <?= e($product['nama_produk']) ?>">✎</a><form method="post" onsubmit="return confirm('Hapus produk ini dari daftar?')"><input type="hidden" name="action" value="delete_product"><input type="hidden" name="id_produk" value="<?= e($product['id_produk']) ?>"><button type="submit" aria-label="Hapus <?= e($product['nama_produk']) ?>">⌫</button></form></div></td></tr><?php endforeach; endif; ?></tbody></table></div>
			</div>
			<aside class="category-panel panel"><div class="panel-heading"><div><span class="eyebrow">Pengelompokan</span><h3>Kategori produk</h3></div></div><form method="post" class="category-form"><input type="hidden" name="action" value="save_category"><input name="nama_kategori" type="text" placeholder="Nama kategori baru" required><button class="btn btn-secondary" type="submit">Tambah</button></form><div class="category-list"><?php if (!$categories): ?><p class="muted">Belum ada kategori.</p><?php else: foreach ($categories as $category): ?><div><span><?= e($category['nama_kategori']) ?></span><form method="post" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="action" value="delete_category"><input type="hidden" name="id_kategori" value="<?= e($category['id_kategori']) ?>"><button type="submit" aria-label="Hapus <?= e($category['nama_kategori']) ?>">×</button></form></div><?php endforeach; endif; ?></div></aside>
		</section>
		<section class="product-form-panel panel" id="product-form"><div class="panel-heading"><div><span class="eyebrow"><?= $edit_product ? 'Perbarui katalog' : 'Katalog baru' ?></span><h3><?= $edit_product ? 'Edit produk' : 'Tambah produk' ?></h3></div><?php if ($edit_product): ?><a class="text-link" href="produk.php">Batal edit</a><?php endif; ?></div><form method="post" enctype="multipart/form-data" class="product-form"><input type="hidden" name="action" value="save_product"><input type="hidden" name="id_produk" value="<?= e($edit_product['id_produk'] ?? '') ?>"><div class="product-form-grid"><div class="form-group"><label for="product-name">Nama produk</label><input class="admin-input" id="product-name" name="nama_produk" type="text" value="<?= e($edit_product['nama_produk'] ?? '') ?>" placeholder="Contoh: Kopi Tubruk Bromo" required></div><div class="form-group"><label for="product-category">Kategori</label><select class="admin-input" id="product-category" name="id_kategori" required><option value="">Pilih kategori</option><?php foreach ($categories as $category): ?><option value="<?= e($category['id_kategori']) ?>"<?= ($edit_product['id_kategori'] ?? '') === $category['id_kategori'] ? ' selected' : '' ?>><?= e($category['nama_kategori']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="product-price">Harga aktif</label><input class="admin-input" id="product-price" name="harga_aktif" type="number" min="1" step="1" value="<?= e((string) ($edit_product['harga_aktif'] ?? '')) ?>" placeholder="22000" required></div><div class="form-group"><label for="product-stock">Stok terkini</label><input class="admin-input" id="product-stock" name="stok_terkini" type="number" min="0" step="1" value="<?= e((string) ($edit_product['stok_terkini'] ?? '0')) ?>" required></div><div class="form-group"><label for="product-limit">Batas stok minimum</label><input class="admin-input" id="product-limit" name="batas_stok" type="number" min="0" step="1" value="<?= e((string) ($edit_product['batas_stok'] ?? '5')) ?>" required></div><div class="form-group"><label for="product-image">Gambar produk</label><input class="admin-input file-input" id="product-image" name="gambar" type="file" accept="image/jpeg,image/png,image/webp"><small class="field-help">JPG, PNG, WebP · maksimal 2 MB</small></div><div class="form-group product-description"><label for="product-description">Deskripsi</label><textarea class="admin-input" id="product-description" name="deskripsi" rows="4" placeholder="Deskripsi singkat produk"><?= e($edit_product['deskripsi'] ?? '') ?></textarea></div></div><?php if ($edit_images): ?><div class="current-images"><span>Gambar tersimpan</span><?php foreach ($edit_images as $image): ?><img src="../<?= e($image['url_gambar']) ?>" alt="Gambar produk"><?php endforeach; ?></div><?php endif; ?><div class="form-submit-row"><span class="muted">Produk baru akan tampil di daftar katalog.</span><button class="btn btn-primary" type="submit"><?= $edit_product ? 'Simpan perubahan' : 'Simpan produk' ?> <span>→</span></button></div></form></section>
		<section class="panel module-table-panel voucher-management" id="voucher-management">
			<div class="module-heading"><div><span class="eyebrow">Promosi toko</span><h2>Kelola voucher</h2></div><a class="btn btn-primary" href="produk.php#voucher-form">+ Tambah voucher</a></div>
			<div class="table-wrap"><table class="module-table"><thead><tr><th>Voucher</th><th>Diskon</th><th>Minimum belanja</th><th>Kuota</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
			<?php if (!$vouchers): ?><tr><td colspan="7" class="empty-state">Belum ada voucher.</td></tr><?php else: foreach ($vouchers as $voucher): ?><tr><td><strong><?= e($voucher['kode_voucher']) ?></strong><small><?= e($voucher['nama_voucher']) ?></small></td><td><?= $voucher['jenis_diskon'] === 'persentase' ? number_format((float) $voucher['nilai_diskon'], 0) . '%' : 'Rp' . number_format((float) $voucher['nilai_diskon'], 0, ',', '.') ?><?php if ($voucher['maksimal_diskon'] !== null): ?><small>Maks. Rp<?= number_format((float) $voucher['maksimal_diskon'], 0, ',', '.') ?></small><?php endif; ?></td><td>Rp<?= number_format((float) $voucher['minimal_belanja'], 0, ',', '.') ?></td><td><?= $voucher['kuota'] === null ? 'Tanpa batas' : number_format((int) $voucher['kuota'], 0, ',', '.') ?></td><td><?= e(date('d/m/Y H:i', strtotime($voucher['tanggal_mulai']))) ?><small>s/d <?= e(date('d/m/Y H:i', strtotime($voucher['tanggal_selesai']))) ?></small></td><td><span class="product-status <?= $voucher['status_aktif'] ? 'is-ready' : 'is-low' ?>"><?= $voucher['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td><td><div class="row-actions"><a href="produk.php?edit_voucher=<?= e($voucher['id_voucher']) ?>#voucher-form" title="Edit voucher">✎</a><form method="post" onsubmit="return confirm('Hapus voucher ini?')"><input type="hidden" name="action" value="delete_voucher"><input type="hidden" name="id_voucher" value="<?= e($voucher['id_voucher']) ?>"><button type="submit" title="Hapus voucher">⌫</button></form></div></td></tr><?php endforeach; endif; ?>
			</tbody></table></div>
		</section>
		<section class="panel module-form-panel voucher-form-panel" id="voucher-form">
			<div class="module-heading"><div><span class="eyebrow"><?= $edit_voucher ? 'Perbarui promosi' : 'Promosi baru' ?></span><h2><?= $edit_voucher ? 'Edit voucher' : 'Tambah voucher' ?></h2></div><?php if ($edit_voucher): ?><a class="text-link" href="produk.php#voucher-management">Batal edit</a><?php endif; ?></div>
			<form method="post" class="voucher-form"><input type="hidden" name="action" value="save_voucher"><input type="hidden" name="id_voucher" value="<?= e($edit_voucher['id_voucher'] ?? '') ?>">
				<div class="voucher-form-grid">
					<div class="form-group"><label for="voucher-code">Kode voucher</label><input class="admin-input" id="voucher-code" name="kode_voucher" maxlength="30" value="<?= e($edit_voucher['kode_voucher'] ?? '') ?>" placeholder="NGOPIHEMAT" required></div>
					<div class="form-group"><label for="voucher-name">Nama voucher</label><input class="admin-input" id="voucher-name" name="nama_voucher" maxlength="100" value="<?= e($edit_voucher['nama_voucher'] ?? '') ?>" placeholder="Promo pelanggan baru" required></div>
					<div class="form-group"><label for="voucher-type">Jenis diskon</label><select class="admin-input" id="voucher-type" name="jenis_diskon"><option value="persentase"<?= ($edit_voucher['jenis_diskon'] ?? 'persentase') === 'persentase' ? ' selected' : '' ?>>Persentase</option><option value="nominal"<?= ($edit_voucher['jenis_diskon'] ?? '') === 'nominal' ? ' selected' : '' ?>>Nominal rupiah</option></select></div>
					<div class="form-group"><label for="voucher-value">Nilai diskon <span id="voucher-value-unit">(%)</span></label><input class="admin-input" id="voucher-value" name="nilai_diskon" type="number" min="0.01" max="100" step="0.01" value="<?= e((string) ($edit_voucher['nilai_diskon'] ?? '')) ?>" required><small class="field-help" id="voucher-value-help">Masukkan persentase 0,01 sampai 100.</small></div>
					<div class="form-group"><label for="voucher-minimum">Minimum belanja</label><input class="admin-input" id="voucher-minimum" name="minimal_belanja" type="number" min="0" step="1" value="<?= e((string) ($edit_voucher['minimal_belanja'] ?? '0')) ?>" required></div>
					<div class="form-group"><label for="voucher-maximum">Maksimal diskon (opsional)</label><input class="admin-input" id="voucher-maximum" name="maksimal_diskon" type="number" min="1" step="1" value="<?= e((string) ($edit_voucher['maksimal_diskon'] ?? '')) ?>" placeholder="Khusus diskon persentase"></div>
					<div class="form-group"><label for="voucher-quota">Kuota (kosongkan tanpa batas)</label><input class="admin-input" id="voucher-quota" name="kuota" type="number" min="0" step="1" value="<?= e((string) ($edit_voucher['kuota'] ?? '')) ?>"></div>
					<div class="form-group"><label for="voucher-start">Mulai berlaku</label><input class="admin-input" id="voucher-start" name="tanggal_mulai" type="datetime-local" value="<?= e(isset($edit_voucher['tanggal_mulai']) ? date('Y-m-d\TH:i', strtotime($edit_voucher['tanggal_mulai'])) : '') ?>" required></div>
					<div class="form-group"><label for="voucher-end">Berakhir</label><input class="admin-input" id="voucher-end" name="tanggal_selesai" type="datetime-local" value="<?= e(isset($edit_voucher['tanggal_selesai']) ? date('Y-m-d\TH:i', strtotime($edit_voucher['tanggal_selesai'])) : '') ?>" required></div>
					<div class="form-group"><label for="voucher-status">Status</label><select class="admin-input" id="voucher-status" name="status_aktif"><option value="1"<?= ($edit_voucher['status_aktif'] ?? 1) ? ' selected' : '' ?>>Aktif</option><option value="0"<?= isset($edit_voucher['status_aktif']) && !$edit_voucher['status_aktif'] ? ' selected' : '' ?>>Nonaktif</option></select></div>
				</div><button class="btn btn-primary module-submit" type="submit"><?= $edit_voucher ? 'Simpan perubahan' : 'Simpan voucher' ?></button>
			</form>
		</section>
		<script>
			(function () {
				var type = document.getElementById('voucher-type');
				var value = document.getElementById('voucher-value');
				var unit = document.getElementById('voucher-value-unit');
				var help = document.getElementById('voucher-value-help');
				function syncVoucherValueLimit() {
					var percentage = type.value === 'persentase';
					value.max = percentage ? '100' : '';
					value.min = percentage ? '0.01' : '1';
					value.step = percentage ? '0.01' : '1';
					unit.textContent = percentage ? '(%)' : '(Rp)';
					help.textContent = percentage ? 'Masukkan persentase 0,01 sampai 100.' : 'Masukkan nominal potongan dalam rupiah.';
				}
				type.addEventListener('change', syncVoucherValueLimit);
				syncVoucherValueLimit();
			}());
		</script>
	</main>
</div>
<script>document.querySelectorAll('[data-sidebar-open]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.add('sidebar-open'); }); }); document.querySelectorAll('[data-sidebar-close]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); }); });</script>
</body>
</html>
