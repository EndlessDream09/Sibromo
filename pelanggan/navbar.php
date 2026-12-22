<?php
$customer_nav_active = $customer_nav_active ?? '';
$customer_nav_account = empty($_SESSION['pelanggan_id']) ? 'login.php' : 'akun.php';
$customer_nav_items = [
	['key' => 'home', 'label' => 'Beranda', 'url' => 'beranda.php'],
	['key' => 'story', 'label' => 'Cerita', 'url' => 'cerita.php'],
	['key' => 'orders', 'label' => 'Pesanan', 'url' => 'lacak.php'],
	['key' => 'account', 'label' => empty($_SESSION['pelanggan_id']) ? 'Masuk / Daftar' : 'Akun', 'url' => $customer_nav_account],
];
?>
<nav class="customer-desktop-navbar" aria-label="Navigasi pelanggan">
	<?php foreach ($customer_nav_items as $item): ?>
		<a class="<?= $customer_nav_active === $item['key'] ? 'is-active' : '' ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $customer_nav_active === $item['key'] ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
	<?php endforeach; ?>
</nav>
