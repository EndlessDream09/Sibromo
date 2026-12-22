<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/assets/icons.php';

$featured_query = $koneksi->prepare('SELECT p.id_produk, p.nama_produk, p.harga_aktif, c.nama_kategori, (SELECT g.url_gambar FROM gambar_produk g WHERE g.id_produk = p.id_produk ORDER BY g.is_utama DESC LIMIT 1) AS gambar FROM produk p INNER JOIN kategori_produk c ON c.id_kategori = p.id_kategori WHERE p.is_deleted = 0 AND p.stok_terkini > 0 ORDER BY p.nama_produk LIMIT 4');
$featured_query->execute();
$featured_products = $featured_query->get_result()->fetch_all(MYSQLI_ASSOC);
$featured_query->close();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIBROMO | Rasa Hangat dari Sudut Jawa</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="home-page">
<div class="page-shell">
    <header class="container topbar">
        <a class="brand" href="index.php"><span>SIBROMO<small>Jatirangga, Bekasi</small></span></a>
        <?php $root_nav_active = 'home'; require __DIR__ . '/navbar.php'; ?>
    </header>

    <main>
        <section class="hero" id="cerita">
            <div class="container hero-grid">
                <div>
                    <span class="eyebrow">Kopi, makanan, dan cerita</span>
                    <h1>Kopi Bromo <em>Teman di setiap cerita</em></h1>
                    <p class="hero-copy">Temukan menu rumahan yang diracik dengan bahan pilihan. Sederhana, dekat, dan selalu punya cerita untuk dibawa pulang.</p>
                    <div class="hero-actions"><a class="btn btn-primary" href="#menu">Jelajahi menu <span>→</span></a><a class="btn btn-secondary" href="pelanggan/register.php">Gabung SIBROMO</a></div>
                    <div class="hero-note"><div class="avatar-stack"><span>☕</span><span>🍜</span><span>✦</span></div><span><strong>4.9/5</strong> dari 1.200+ cerita pelanggan</span></div>
                </div>
                <div class="hero-art">
                    <img class="cafe-photo" src="assets/image/cafe-interior.jpg" alt="Interior kafe dengan meja kayu dan suasana hangat" fetchpriority="high">
                </div>
            </div>
        </section>

        <section class="section" id="menu">
            <div class="container">
                <div class="section-head"><div><span class="eyebrow">Menu favorit pilihan</span><h2>Diracik setiap saat.</h2></div><a class="text-link" href="pelanggan/beranda.php#menu">Lihat semua menu →</a></div>
                <div class="product-grid">
                    <?php if (!$featured_products): ?><p class="muted">Belum ada menu tersedia.</p><?php else: foreach ($featured_products as $index => $product): ?>
                        <a class="product" href="pelanggan/product-detail.php?id=<?= rawurlencode($product['id_produk']) ?>&amp;source=landing" data-product-card>
                            <div class="product-image">
                                <?php if ($product['gambar']): ?><img src="<?= htmlspecialchars($product['gambar'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['nama_produk'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="product-image-fallback" aria-hidden="true" hidden><?= sibromo_icon('coffee') ?></span><?php else: ?><span class="product-image-fallback" aria-hidden="true"><?= sibromo_icon('coffee') ?></span><?php endif; ?>
                                <span class="product-category"><?= htmlspecialchars($product['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="product-index">0<?= $index + 1 ?></span>
                            </div>
                            <div class="product-content">
                                <h3><?= htmlspecialchars($product['nama_produk'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <div class="product-meta"><p>Rp<?= number_format((float) $product['harga_aktif'], 0, ',', '.') ?></p><span class="product-open" aria-hidden="true"></span></div>
                            </div>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
                <div class="features"><div class="feature"><div class="icon-box">✦</div><strong>100% bahan pilihan</strong><p>Dipilih dari mitra lokal agar rasa tetap jujur.</p></div><div class="feature"><div class="icon-box">⌁</div><strong>Tempat nyaman</strong><p>Jeda yang tenang untuk cerita dan pertemuan.</p></div><div class="feature"><div class="icon-box">◌</div><strong>Pesan tanpa ribet</strong><p>Pesan online, ambil sendiri atau kami antar.</p></div></div>
            </div>
        </section>
    </main>
    <footer class="footer"><div class="container footer-row"><span>© 2025 SIBROMO. Rasa hangat dari sudut Jawa.</span><span>Jatirangga, Bekasi · Buka setiap hari 08:00–22:00</span><span><a href="role.php">Portal karyawan</a></span></div></footer>
</div>
<?php $root_nav_active = 'home'; require __DIR__ . '/bottom-navbar.php'; ?>
<script>
(function () {
    var motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

    document.querySelectorAll('[data-product-card]').forEach(function (card) {
        if (motionQuery.matches) return;

        card.addEventListener('pointermove', function (event) {
            if (event.pointerType !== 'mouse' && event.pointerType !== 'pen') return;
            var bounds = card.getBoundingClientRect();
            var x = (event.clientX - bounds.left) / bounds.width;
            var y = (event.clientY - bounds.top) / bounds.height;
            card.style.setProperty('--spot-x', (x * 100) + '%');
            card.style.setProperty('--spot-y', (y * 100) + '%');
            card.style.setProperty('--tilt-x', ((0.5 - y) * 5) + 'deg');
            card.style.setProperty('--tilt-y', ((x - 0.5) * 5) + 'deg');
        });
        card.addEventListener('pointerenter', function (event) {
            if (event.pointerType === 'mouse' || event.pointerType === 'pen') {
                card.classList.add('is-pointed');
            }
        });
        card.addEventListener('pointerleave', function () {
            card.classList.remove('is-pointed');
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
            card.style.setProperty('--spot-x', '50%');
            card.style.setProperty('--spot-y', '35%');
        });
    });

}());
</script>
</body>
</html>
                                    