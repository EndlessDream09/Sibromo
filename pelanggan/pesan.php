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

$id_pelanggan = $customer_profile['id_pelanggan'];

// Ambil daftar pesan / interaksi CRM untuk pelanggan ini menggunakan waktu_interaksi
$stmt = $koneksi->prepare("SELECT * FROM crm_interaksi WHERE id_pelanggan = ? ORDER BY waktu_interaksi DESC");
$stmt->bind_param('s', $id_pelanggan);
$stmt->execute();
$pesan_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$settings = $koneksi->query("SELECT nama_website FROM pengaturan_web WHERE id_pengaturan = 'SET01' LIMIT 1")->fetch_assoc() ?: ['nama_website' => 'Kopi Bromo'];
$site_name = $settings['nama_website'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#fffaf1">
    <title><?= htmlspecialchars($site_name) ?> | Kotak Masuk Pesan</title>
    <link rel="stylesheet" href="../assets/style.css?v=20260929">
</head>
<body class="storefront-body">
<?php $customer_nav_active = 'pesan'; require __DIR__ . '/navbar.php'; ?>
<div class="storefront">
    <header class="storefront-header">
        <a class="storefront-brand" href="beranda.php">
            <span class="storefront-logo"><img src="../assets/logo.php?v=20260925" alt="Logo"></span>
            <span><strong>Kotak Masuk</strong><small>Pesan & Informasi Admin</small></span>
        </a>
        <?= pelanggan_avatar($customer_profile) ?>
    </header>
    <main>
        <section class="welcome-banner">
            <span class="storefront-eyebrow">Pusat Informasi</span>
            <h1>Pesan & Interaksi</h1>
            <p>Dapatkan informasi terbaru, promo, atau balasan langsung dari kedai.</p>
        </section>

        <section class="menu-section">
            <div class="store-product-grid" style="grid-template-columns: 1fr;">
                <?php if (empty($pesan_list)): ?>
                    <div class="empty-menu">
                        <strong>Belum ada pesan.</strong>
                        <span>Pesan dari admin atau informasi khusus akan muncul di sini.</span>
                    </div>
                <?php else: ?>
                    <div style="display: grid; gap: 12px;">
                        <?php foreach ($pesan_list as $pesan): ?>
                            <div style="background: #fff; border: 1px solid #f0e6dc; border-radius: 12px; padding: 16px; box-shadow: 0 4px 12px rgba(118,84,60,0.05);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong style="color: #3e2b23; font-size: 13px; text-transform: capitalize;">
                                        <?= htmlspecialchars($pesan['jenis_interaksi'] ?? 'Pesan Admin') ?>
                                    </strong>
                                    <small style="color: #88756a; font-size: 10px;">
                                        <?= htmlspecialchars($pesan['waktu_interaksi'] ?? '') ?>
                                    </small>
                                </div>
                                <p style="margin: 0; color: #57463d; font-size: 12px; line-height: 1.5;">
                                    <?= nl2br(htmlspecialchars($pesan['catatan'] ?? '')) ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
```