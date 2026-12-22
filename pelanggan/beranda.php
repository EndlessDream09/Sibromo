<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';

if (empty($_SESSION['pelanggan_id'])) {
	header('Location: login.php');
	exit;
}

$customer_profile = pelanggan_profil($koneksi);
if (!$customer_profile) {
	unset($_SESSION['pelanggan_id'], $_SESSION['pelanggan_nama']);
	session_regenerate_id(true);
	header('Location: login.php');
	exit;
}
$cart_storage_key = 'sibromo_cart_' . $customer_profile['id_pelanggan'];

function storefront_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function storefront_rupiah(float $value): string {
	return 'Rp ' . number_format($value, 0, ',', '.');
}

function storefront_image_url(?string $url): string {
	if ($url !== null && strpos($url, 'assets/') === 0) {
		return '../' . $url;
	}
	return $url ?? '';
}

$settings = $koneksi->query("SELECT nama_website, logo_url, informasi_kontak FROM pengaturan_web WHERE id_pengaturan = 'SET01' LIMIT 1")->fetch_assoc() ?: ['nama_website' => 'Kopi Bromo', 'logo_url' => '', 'informasi_kontak' => '{}'];
$contact = json_decode($settings['informasi_kontak'] ?: '{}', true) ?: [];
$site_name = $settings['nama_website'] ?: 'Kopi Bromo';
$category_id = trim($_GET['kategori'] ?? '');
$categories = $koneksi->query('SELECT id_kategori, nama_kategori FROM kategori_produk ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);
$product_sql = 'SELECT p.id_produk, p.nama_produk, p.deskripsi, p.harga_aktif, p.stok_terkini, p.id_kategori, c.nama_kategori, (SELECT g.url_gambar FROM gambar_produk g WHERE g.id_produk = p.id_produk ORDER BY g.is_utama DESC LIMIT 1) AS gambar FROM produk p INNER JOIN kategori_produk c ON c.id_kategori = p.id_kategori WHERE p.is_deleted = 0 AND p.stok_terkini > 0';
if ($category_id !== '') {
	$product_query = $koneksi->prepare($product_sql . ' AND p.id_kategori = ? ORDER BY p.nama_produk');
	$product_query->bind_param('s', $category_id);
} else {
	$product_query = $koneksi->prepare($product_sql . ' ORDER BY p.nama_produk');
}
$product_query->execute();
$products = $product_query->get_result()->fetch_all(MYSQLI_ASSOC);
$product_query->close();
$customer_name = $customer_profile['nama_lengkap'];
$contact_phone = $contact['telepon'] ?? '';
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#fffaf1">
	<title><?= storefront_e($site_name) ?> | Menu</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
</head>
<body class="storefront-body" data-cart-storage-key="<?= storefront_e($cart_storage_key) ?>">
<?php $customer_nav_active = 'home'; require __DIR__ . '/navbar.php'; ?>
<div class="storefront">
	<header class="storefront-header">
		<a class="storefront-brand" href="beranda.php"><span class="storefront-logo"><img src="../assets/logo.php?v=20260925" alt=""></span><span><strong><?= storefront_e($site_name) ?></strong><small>Jatirangga, Bekasi</small></span></a>
		<?= pelanggan_avatar($customer_profile) ?>
	</header>
	<main>
		<section class="welcome-banner"><span class="storefront-eyebrow">Kedai spesialis kopi · Jatirangga</span><h1>Halo, <?= storefront_e($customer_name) ?>! <span>👋</span></h1><p>Mau ngopi apa di Jatirangga hari ini?</p></section>
		<section class="menu-section" id="menu"><div class="section-title-row"><div><span class="storefront-eyebrow">Pilihan menu</span><h2>Temukan favoritmu <span><?= count($products) ?> Menu</span></h2></div><span class="authentic-label">Rasa autentik</span></div><div class="category-tabs"><a class="category-tab<?= $category_id === '' ? ' is-active' : '' ?>" href="beranda.php#menu">Semua</a><?php foreach ($categories as $category): ?><a class="category-tab<?= $category_id === $category['id_kategori'] ? ' is-active' : '' ?>" href="beranda.php?kategori=<?= storefront_e($category['id_kategori']) ?>#menu"><?= storefront_e($category['nama_kategori']) ?></a><?php endforeach; ?></div><div class="store-product-grid"><?php if (!$products): ?><div class="empty-menu"><strong>Menu sedang disiapkan.</strong><span>Produk aktif akan tampil di sini.</span></div><?php else: foreach ($products as $product): ?><a class="store-product-card" href="product-detail.php?id=<?= storefront_e($product['id_produk']) ?>" data-product-id="<?= storefront_e($product['id_produk']) ?>" data-product-name="<?= storefront_e($product['nama_produk']) ?>" data-product-price="<?= (float) $product['harga_aktif'] ?>"><div class="store-product-image"><?php if ($product['gambar']): ?><img src="<?= storefront_e(storefront_image_url($product['gambar'])) ?>" alt="<?= storefront_e($product['nama_produk']) ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="store-image-fallback" aria-hidden="true" hidden><?= sibromo_icon('coffee') ?></span><?php else: ?><span class="store-image-fallback" aria-hidden="true"><?= sibromo_icon('coffee') ?></span><?php endif; ?><span class="product-tag"><?= storefront_e($product['nama_kategori']) ?></span></div><div class="store-product-content"><h3><?= storefront_e($product['nama_produk']) ?></h3><p><?= storefront_e($product['deskripsi'] ?: 'Racikan hangat dengan bahan pilihan.') ?></p><div class="product-buy-row"><strong><?= storefront_rupiah((float) $product['harga_aktif']) ?></strong><button class="add-product" type="button" aria-label="Tambah <?= storefront_e($product['nama_produk']) ?>" data-add-product>+</button></div></div></a><?php endforeach; endif; ?></div></section>
		<section class="store-info"><div class="store-info-icon">▣</div><div><strong><?= storefront_e($site_name) ?></strong><span>Jatirangga, Bekasi <i></i></span><small>◷ Buka 08:00 – 23:00 WIB</small></div><a href="<?= $contact_phone !== '' ? 'tel:' . storefront_e($contact_phone) : '#menu' ?>" aria-label="Hubungi kedai">⌁</a></section>
	</main>
	<div class="cart-bar" id="cart-bar" hidden><div><span id="cart-count">0 item</span><strong id="cart-total">Rp 0</strong></div><a href="cart.php">pesan </a></div>

</div>
<script>
(function () {
	var cartStorageKey = document.body.dataset.cartStorageKey;
	var cart = {};
	function readCart() {
		try { return JSON.parse(localStorage.getItem(cartStorageKey) || '{}'); } catch (error) { return {}; }
	}
	function saveCart() {
		try { localStorage.setItem(cartStorageKey, JSON.stringify(cart)); } catch (error) { return false; }
		return true;
	}
	cart = readCart();
	var bar = document.getElementById('cart-bar');
	var count = document.getElementById('cart-count');
	var total = document.getElementById('cart-total');
	function formatRupiah(value) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(value); }
	function renderCart() { var entries = Object.keys(cart).map(function (key) { return cart[key]; }); var itemCount = entries.reduce(function (sum, item) { return sum + item.qty; }, 0); var cartTotal = entries.reduce(function (sum, item) { return sum + (item.price * item.qty); }, 0); bar.hidden = itemCount === 0; count.textContent = itemCount + (itemCount === 1 ? ' item' : ' item'); total.textContent = formatRupiah(cartTotal); }
	Array.prototype.forEach.call(document.querySelectorAll('[data-add-product]'), function (button) { button.addEventListener('click', function (event) { event.preventDefault(); event.stopPropagation(); var card = button.parentNode.parentNode.parentNode; var id = card.getAttribute('data-product-id'); if (!cart[id]) { cart[id] = { name: card.getAttribute('data-product-name'), price: Number(card.getAttribute('data-product-price')), qty: 0 }; } cart[id].qty += 1; saveCart(); renderCart(); button.classList.add('is-added'); button.textContent = '✓'; setTimeout(function () { button.classList.remove('is-added'); button.textContent = '+'; }, 700); }); });
	renderCart();

	// Make product cards clickable to go to detail page
	Array.prototype.forEach.call(document.querySelectorAll('.store-product-card'), function(card) {
		card.style.cursor = 'pointer';
		card.addEventListener('click', function() {
			var id = card.getAttribute('data-product-id');
			if (id) {
				console.log('Navigating to product detail, id:', id);
				window.location.href = 'product-detail.php?id=' + encodeURIComponent(id);
			}
		});
	});

	// Prevent add-to-cart button from triggering card navigation
	Array.prototype.forEach.call(document.querySelectorAll('.add-product'), function(btn) {
		btn.addEventListener('click', function(e) {
			e.stopPropagation();
		});
	});
}());
</script>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
