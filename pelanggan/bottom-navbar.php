<?php
require_once __DIR__ . '/../assets/icons.php';

$customer_nav_active = $customer_nav_active ?? '';
$customer_nav_account = empty($_SESSION['pelanggan_id']) ? 'login.php' : 'akun.php';
$customer_bottom_items = [
	['key' => 'home', 'label' => 'Menu', 'icon' => 'list', 'url' => 'beranda.php'],
	['key' => 'story', 'label' => 'Cerita', 'icon' => 'book', 'url' => 'cerita.php'],
	['key' => 'contact', 'label' => 'Pesanan', 'icon' => 'receipt', 'url' => 'lacak.php'],
	['key' => 'account', 'label' => 'Akun', 'icon' => 'user', 'url' => $customer_nav_account],
];
?>
<div class="customer-nav-spacer" aria-hidden="true"></div>
<nav class="customer-bottom-nav" aria-label="Navigasi pelanggan mobile">
	<?php foreach ($customer_bottom_items as $item): ?>
		<a class="customer-bottom-nav-link<?= $customer_nav_active === $item['key'] ? ' is-active' : '' ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $customer_nav_active === $item['key'] ? ' aria-current="page"' : '' ?>>
			<span class="customer-bottom-nav-icon" aria-hidden="true"><?= sibromo_icon($item['icon']) ?></span>
			<span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
		</a>
	<?php endforeach; ?>
</nav>
