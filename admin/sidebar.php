<?php
require_once __DIR__ . '/../assets/icons.php';

$active_page = $active_page ?? 'dashboard';
$admin_name = $_SESSION['admin_nama'] ?? 'Admin SIBROMO';
$admin_initial = strtoupper(substr($admin_name, 0, 1));
$menu_items = [
	
	['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'url' => 'dashboard.php'],
    ['key' => 'produk', 'label' => 'Produk', 'icon' => 'box', 'url' => 'produk.php'],
	['key' => 'berita', 'label' => 'Blog & Berita', 'icon' => 'file', 'url' => 'berita.php'],
    ['key' => 'crm', 'label' => 'Kirim Notifikasi', 'icon' => 'chat', 'url' => 'crm.php'],

	['key' => 'analitik', 'label' => 'Laporan & Analitik', 'icon' => 'chart', 'url' => 'analitik.php'],
	['key' => 'pelanggan', 'label' => 'Pelanggan', 'icon' => 'user', 'url' => 'pelanggan.php'],
	
	['key' => 'pengembalian', 'label' => 'Pengembalian', 'icon' => 'return', 'url' => 'pengembalian.php'],
	['key' => 'pengguna', 'label' => 'Pengguna', 'icon' => 'users', 'url' => 'pengguna.php'],
	
	['key' => 'pesanan', 'label' => 'Pesanan', 'icon' => 'receipt', 'url' => 'pesanan.php'],
    ['key' => 'pengaturan', 'label' => 'Pengaturan', 'icon' => 'settings', 'url' => 'pengaturan.php'],
    ['key' => 'logout', 'label' => 'Logout', 'icon' => 'logout', 'url' => 'logout.php'],
];
?>
<link rel="stylesheet" href="../assets/style.css?v=20260925">
<aside class="admin-sidebar" id="admin-sidebar">
	<div class="admin-brand"><a class="brand" href="dashboard.php"><span class="brand-mark" aria-hidden="true"></span><span>SIBROMO<small>Admin workspace</small></span></a><button class="sidebar-close" type="button" data-sidebar-close aria-label="Tutup menu"><?= sibromo_icon('close') ?></button></div>
	<nav class="admin-nav" aria-label="Menu admin">
		<span class="admin-nav-label">Menu utama</span>
		<?php foreach ($menu_items as $item): ?><a class="admin-nav-link<?= $active_page === $item['key'] ? ' is-active' : '' ?>" href="<?= $item['url'] ?>"><span class="nav-icon"><?= sibromo_icon($item['icon']) ?></span><span><?= $item['label'] ?></span></a><?php endforeach; ?>
	</nav>
	
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
