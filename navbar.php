<?php
$root_nav_active = $root_nav_active ?? '';
$root_nav_items = [
	['key' => 'home', 'label' => 'Beranda', 'url' => 'index.php'],
	['key' => 'menu', 'label' => 'Menu', 'url' => 'index.php#menu'],
	['key' => 'story', 'label' => 'Tentang kami', 'url' => 'tentang.php'],
	['key' => 'contact', 'label' => 'Kontak', 'url' => 'kontak.php'],
	['key' => 'account', 'label' => 'Masuk', 'url' => 'pelanggan/akun.php'],
];
?>
<nav class="nav root-desktop-navbar" aria-label="Navigasi utama">
	<?php foreach ($root_nav_items as $item): ?>
		<a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $root_nav_active === $item['key'] ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
	<?php endforeach; ?>
</nav>
