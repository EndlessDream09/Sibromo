<?php
require_once __DIR__ . '/assets/icons.php';

$root_nav_active = $root_nav_active ?? '';
$root_bottom_items = [
	['key' => 'home', 'label' => 'Beranda', 'icon' => 'home', 'url' => 'index.php'],
	['key' => 'story', 'label' => 'Tentang', 'icon' => 'book', 'url' => 'tentang.php'],
	['key' => 'contact', 'label' => 'Kontak', 'icon' => 'mail', 'url' => 'kontak.php'],
	['key' => 'account', 'label' => 'Masuk', 'icon' => 'user', 'url' => 'pelanggan/akun.php'],
];
?>
<div class="root-mobile-nav-spacer" aria-hidden="true"></div>
<nav class="store-bottom-nav root-bottom-navbar" aria-label="Navigasi utama mobile">
	<?php foreach ($root_bottom_items as $item): ?>
		<a class="<?= $root_nav_active === $item['key'] ? 'is-active' : '' ?>" href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $root_nav_active === $item['key'] ? ' aria-current="page"' : '' ?>>
			<span aria-hidden="true"><?= sibromo_icon($item['icon']) ?></span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
		</a>
	<?php endforeach; ?>
</nav>
