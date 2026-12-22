<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';

if (empty($_SESSION['pelanggan_id'])) {
	header('Location: login.php');
	exit;
}

$customer = pelanggan_profil($koneksi);
if (!$customer) {
	header('Location: logout.php');
	exit;
}

$koneksi->query("CREATE TABLE IF NOT EXISTS ulasan_produk (
	id_ulasan VARCHAR(30) NOT NULL,
	id_pelanggan VARCHAR(20) NOT NULL,
	id_pesanan VARCHAR(30) NOT NULL,
	id_produk VARCHAR(20) NOT NULL,
	rating TINYINT UNSIGNED NOT NULL,
	komentar VARCHAR(1000) NOT NULL,
	waktu_ulasan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (id_ulasan),
	UNIQUE KEY uq_ulasan_pesanan_produk (id_pelanggan, id_pesanan, id_produk),
	INDEX idx_ulasan_produk_waktu (id_produk, waktu_ulasan),
	CONSTRAINT fk_ulasan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan) ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT fk_ulasan_produk FOREIGN KEY (id_produk) REFERENCES produk (id_produk) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

function review_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function review_rupiah(float $value): string {
	return 'Rp' . number_format($value, 0, ',', '.');
}

function review_image_url(?string $path): string {
	if ($path !== null && strpos($path, 'assets/') === 0) {
		return '../' . $path;
	}
	return $path ?? '';
}

function review_stars(int $rating): string {
	return str_repeat('★', max(0, min(5, $rating))) . str_repeat('☆', max(0, 5 - $rating));
}

if (empty($_SESSION['review_csrf'])) {
	$_SESSION['review_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success = $_SESSION['review_success'] ?? '';
unset($_SESSION['review_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	try {
		if (!hash_equals($_SESSION['review_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.');
		}

		$order_id = trim($_POST['id_pesanan'] ?? '');
		$product_id = trim($_POST['id_produk'] ?? '');
		$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
		$comment = trim($_POST['komentar'] ?? '');
		if ($order_id === '' || $product_id === '' || $rating === false || $rating < 1 || $rating > 5) {
			throw new RuntimeException('Pilih penilaian dari 1 sampai 5 bintang.');
		}
		if ($comment === '' || mb_strlen($comment, 'UTF-8') > 1000) {
			throw new RuntimeException('Ulasan wajib diisi dan maksimal 1.000 karakter.');
		}

		$eligible_query = $koneksi->prepare("SELECT 1 FROM pesanan p INNER JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan WHERE p.id_pesanan = ? AND p.id_pelanggan = ? AND p.status_pesanan = 'selesai' AND d.id_produk = ? LIMIT 1");
		$customer_id = (string) $_SESSION['pelanggan_id'];
		$eligible_query->bind_param('sss', $order_id, $customer_id, $product_id);
		$eligible_query->execute();
		$is_eligible = (bool) $eligible_query->get_result()->fetch_row();
		$eligible_query->close();
		if (!$is_eligible) {
			throw new RuntimeException('Ulasan hanya dapat diberikan untuk produk dari pesanan selesai milik akunmu.');
		}

		$review_id = 'RVW' . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
		$save_query = $koneksi->prepare('INSERT INTO ulasan_produk (id_ulasan, id_pelanggan, id_pesanan, id_produk, rating, komentar) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), komentar = VALUES(komentar), waktu_ulasan = CURRENT_TIMESTAMP');
		$save_query->bind_param('ssssis', $review_id, $customer_id, $order_id, $product_id, $rating, $comment);
		$save_query->execute();
		$save_query->close();

		$_SESSION['review_success'] = 'Ulasan berhasil disimpan. Terima kasih sudah berbagi pengalaman!';
		header('Location: review.php');
		exit;
	} catch (RuntimeException $exception) {
		$error = $exception->getMessage();
	} catch (mysqli_sql_exception $exception) {
		$error = 'Ulasan belum dapat disimpan. Silakan coba kembali.';
	}
}

$customer_id = (string) $_SESSION['pelanggan_id'];
$eligible_query = $koneksi->prepare("SELECT p.id_pesanan, p.waktu_pesanan, d.id_produk, d.nama_produk_snapshot, d.harga_snapshot, u.rating, u.komentar, (SELECT g.url_gambar FROM gambar_produk g WHERE g.id_produk = d.id_produk ORDER BY g.is_utama DESC LIMIT 1) AS gambar FROM pesanan p INNER JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan LEFT JOIN ulasan_produk u ON u.id_pelanggan = p.id_pelanggan AND u.id_pesanan = p.id_pesanan AND u.id_produk = d.id_produk WHERE p.id_pelanggan = ? AND p.status_pesanan = 'selesai' ORDER BY p.waktu_pesanan DESC, d.nama_produk_snapshot");
$eligible_query->bind_param('s', $customer_id);
$eligible_query->execute();
$eligible_items = $eligible_query->get_result()->fetch_all(MYSQLI_ASSOC);
$eligible_query->close();

$stats = $koneksi->query('SELECT COUNT(*) AS total_ulasan, COALESCE(AVG(rating), 0) AS rating_rata FROM ulasan_produk')->fetch_assoc();
$recent_reviews = $koneksi->query('SELECT u.rating, u.komentar, u.waktu_ulasan, pl.nama_lengkap, p.nama_produk FROM ulasan_produk u INNER JOIN pelanggan pl ON pl.id_pelanggan = u.id_pelanggan INNER JOIN produk p ON p.id_produk = u.id_produk ORDER BY u.waktu_ulasan DESC LIMIT 12')->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#fffaf1">
	<title>Ulasan Pelanggan | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
	<style>
		.review-page { min-height: 100vh; background: #faf6f0; color: #33251d; }
		.review-shell { width: min(1020px, calc(100% - 36px)); margin: 0 auto; padding-bottom: 56px; }
		.review-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; border-bottom: 1px solid #e9dfd4; padding: 18px 0; }
		.review-brand { color: #39251b; font: 700 18px Georgia, serif; text-decoration: none; }
		.review-brand small { display: block; margin-top: 4px; color: #907866; font: 500 10px 'DM Sans', sans-serif; }
		.review-header-actions { display: flex; align-items: center; gap: 16px; }
		.review-nav-link { color: #80563c; font-size: 11px; font-weight: 700; text-decoration: none; }
		.review-account { display: grid; flex: 0 0 38px; width: 38px; height: 38px; overflow: hidden; place-items: center; border-radius: 50%; background: #39251b; color: #fff; }
		.review-account img { display: block; width: 100%; height: 100%; object-fit: cover; }
		.review-hero { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 24px; padding: 34px 0 23px; }
		.review-eyebrow { color: #ad5d2e; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
		.review-hero h1 { margin: 8px 0 7px; color: #39251b; font: 700 34px 'Playfair Display', Georgia, serif; }
		.review-hero p { max-width: 570px; margin: 0; color: #887565; font-size: 12px; line-height: 1.6; }
		.review-score { min-width: 180px; border-left: 1px solid #e7d9ca; padding-left: 22px; }
		.review-score strong { display: block; color: #39251b; font: 700 28px Georgia, serif; }
		.review-score span { display: block; margin-top: 4px; color: #bd762d; font-size: 14px; letter-spacing: 2px; }
		.review-score small { display: block; margin-top: 4px; color: #958273; font-size: 10px; }
		.review-alert { margin-bottom: 16px; border: 1px solid #efc7ba; border-radius: 8px; padding: 11px 13px; background: #fff0e9; color: #8f3d2e; font-size: 11px; }
		.review-alert.success { border-color: #d4e4ce; background: #eff7eb; color: #496d40; }
		.review-columns { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(280px, .9fr); gap: 32px; align-items: start; }
		.review-section-title { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin: 0 0 12px; color: #39251b; font: 700 20px 'Playfair Display', Georgia, serif; }
		.review-section-title small { color: #988575; font: 500 10px 'DM Sans', sans-serif; }
		.review-writing-list { display: grid; gap: 11px; }
		.review-form-card { display: grid; grid-template-columns: 76px minmax(0, 1fr); gap: 14px; border: 1px solid #e9dfd4; border-radius: 10px; padding: 13px; background: #fff; }
		.review-product-image { width: 76px; height: 76px; overflow: hidden; border-radius: 7px; background: #f2e6d9; }
		.review-product-image img { width: 100%; height: 100%; object-fit: cover; }
		.review-product-image span { display: grid; width: 100%; height: 100%; place-items: center; color: #a3633b; font-size: 25px; }
		.review-form-body { min-width: 0; }
		.review-product-name { margin: 1px 0 3px; color: #463125; font-size: 13px; font-weight: 700; }
		.review-order-ref { color: #9a8878; font-size: 9px; }
		.review-rating-label { display: block; margin: 11px 0 4px; color: #705b4d; font-size: 10px; font-weight: 700; }
		.review-stars { display: flex; flex-direction: row-reverse; justify-content: flex-end; width: max-content; }
		.review-stars input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
		.review-stars label { padding: 0 2px; color: #ded4c9; cursor: pointer; font-size: 22px; line-height: 1.2; }
		.review-stars input:checked ~ label, .review-stars label:hover, .review-stars label:hover ~ label { color: #d4913e; }
		.review-stars input:focus-visible + label { outline: 2px solid #a85b25; outline-offset: 2px; }
		.review-textarea { display: block; width: 100%; min-height: 72px; margin-top: 8px; border: 1px solid #e9dfd4; border-radius: 7px; padding: 9px 10px; outline: none; background: #fffdf9; color: #39251b; font: 11px 'DM Sans', sans-serif; resize: vertical; }
		.review-textarea:focus { border-color: #a85b25; box-shadow: 0 0 0 3px #a85b2515; }
		.review-form-footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 8px; }
		.review-form-footer small { color: #9a8878; font-size: 9px; }
		.review-submit { min-height: 34px; border: 0; border-radius: 6px; padding: 0 12px; background: #39251b; color: #fffaf4; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; }
		.review-submit:hover { background: #8b4a27; }
		.review-empty { border: 1px dashed #ddcbbb; border-radius: 9px; padding: 20px; background: #fffdf9; color: #887565; font-size: 11px; line-height: 1.6; }
		.review-empty strong { display: block; margin-bottom: 4px; color: #49372b; font-size: 13px; }
		.review-feed { display: grid; gap: 0; }
		.review-entry { border-top: 1px solid #e9dfd4; padding: 14px 0; }
		.review-entry:first-child { border-top: 0; padding-top: 0; }
		.review-entry-head { display: flex; justify-content: space-between; gap: 12px; }
		.review-entry-head strong { color: #49372b; font-size: 11px; }
		.review-entry-head small { color: #9a8878; font-size: 9px; text-align: right; }
		.review-entry-product { margin-top: 3px; color: #9a6540; font-size: 10px; }
		.review-entry-stars { margin-top: 6px; color: #c68031; font-size: 12px; letter-spacing: 1px; }
		.review-entry p { margin: 6px 0 0; color: #705b4d; font-size: 11px; line-height: 1.65; overflow-wrap: anywhere; }
		@media (max-width: 760px) {
			.review-shell { width: min(100% - 24px, 580px); }
			.review-hero { grid-template-columns: 1fr; gap: 17px; padding: 25px 0 18px; }
			.review-hero h1 { font-size: 29px; }
			.review-score { display: flex; align-items: center; gap: 10px; min-width: 0; border-left: 0; border-top: 1px solid #e7d9ca; padding: 12px 0 0; }
			.review-score strong { font-size: 23px; }
			.review-score span, .review-score small { margin: 0; }
			.review-columns { grid-template-columns: 1fr; gap: 28px; }
		}
		@media (max-width: 430px) {
			.review-header { padding: 13px 0; }
			.review-header-actions { gap: 10px; }
			.review-nav-link { font-size: 10px; }
			.review-form-card { grid-template-columns: 58px minmax(0, 1fr); gap: 10px; padding: 10px; }
			.review-product-image { width: 58px; height: 58px; }
		}
	</style>
</head>
<body class="review-page">
	<?php $customer_nav_active = 'account'; require __DIR__ . '/navbar.php'; ?>
	<div class="review-shell">
		<header class="review-header">
			<a class="review-brand" href="beranda.php">Kopi Bromo<small>Jatirangga, Bekasi</small></a>
			<div class="review-header-actions"><a class="review-nav-link" href="lacak.php">Riwayat pesanan</a><a class="review-nav-link" href="beranda.php">Kembali ke menu</a><?= pelanggan_avatar($customer, 'review-account') ?></div>
		</header>
		<main>
			<section class="review-hero"><div><span class="review-eyebrow">Cerita dari pelanggan</span><h1>Bagikan pengalamanmu.</h1><p>Ulas menu yang sudah kamu nikmati dan bantu kami menyajikan pengalaman ngopi yang lebih baik.</p></div><div class="review-score"><strong><?= number_format((float) $stats['rating_rata'], 1) ?></strong><span><?= review_stars((int) round((float) $stats['rating_rata'])) ?></span><small><?= (int) $stats['total_ulasan'] ?> ulasan pelanggan</small></div></section>
			<?php if ($error !== ''): ?><div class="review-alert" role="alert"><?= review_e($error) ?></div><?php endif; ?>
			<?php if ($success !== ''): ?><div class="review-alert success" role="status"><?= review_e($success) ?></div><?php endif; ?>
			<div class="review-columns">
				<section>
					<h2 class="review-section-title">Ulasanmu <small>Pesanan selesai</small></h2>
					<?php if (!$eligible_items): ?>
						<div class="review-empty"><strong>Belum ada menu untuk diulas.</strong>Ulasan dapat diberikan setelah pesanan berstatus selesai.</div>
					<?php else: ?>
						<div class="review-writing-list">
							<?php foreach ($eligible_items as $item): ?>
								<form class="review-form-card" method="post">
									<input type="hidden" name="csrf_token" value="<?= review_e($_SESSION['review_csrf']) ?>">
									<input type="hidden" name="id_pesanan" value="<?= review_e($item['id_pesanan']) ?>">
									<input type="hidden" name="id_produk" value="<?= review_e($item['id_produk']) ?>">
									<div class="review-product-image"><?php if ($item['gambar']): ?><img src="<?= review_e(review_image_url($item['gambar'])) ?>" alt="<?= review_e($item['nama_produk_snapshot']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true">☕</span><?php endif; ?></div>
									<div class="review-form-body">
										<h3 class="review-product-name"><?= review_e($item['nama_produk_snapshot']) ?></h3><div class="review-order-ref">Pesanan <?= review_e($item['id_pesanan']) ?> · <?= date('d M Y', strtotime($item['waktu_pesanan'])) ?></div>
										<label class="review-rating-label">Penilaian</label><div class="review-stars" role="radiogroup" aria-label="Penilaian untuk <?= review_e($item['nama_produk_snapshot']) ?>">
											<?php for ($star = 5; $star >= 1; $star--): ?><input id="rating-<?= review_e($item['id_pesanan']) ?>-<?= review_e($item['id_produk']) ?>-<?= $star ?>" type="radio" name="rating" value="<?= $star ?>" <?= (int) ($item['rating'] ?? 0) === $star ? 'checked' : '' ?> required><label for="rating-<?= review_e($item['id_pesanan']) ?>-<?= review_e($item['id_produk']) ?>-<?= $star ?>" aria-label="<?= $star ?> dari 5 bintang">★</label><?php endfor; ?>
										</div>
										<textarea class="review-textarea" name="komentar" maxlength="1000" placeholder="Apa yang paling kamu suka?" required><?= review_e($item['komentar'] ?? '') ?></textarea>
										<div class="review-form-footer"><small><?= $item['rating'] !== null ? 'Ulasanmu bisa diperbarui.' : 'Ulasanmu akan tampil di halaman ini.' ?></small><button class="review-submit" type="submit"><?= $item['rating'] !== null ? 'Perbarui ulasan' : 'Kirim ulasan' ?></button></div>
									</div>
								</form>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
				<section>
					<h2 class="review-section-title">Ulasan terbaru <small>Maks. 12 ulasan</small></h2>
					<?php if (!$recent_reviews): ?><div class="review-empty"><strong>Jadilah yang pertama.</strong>Belum ada ulasan pelanggan. Ceritakan pengalamanmu setelah pesanan selesai.</div>
					<?php else: ?><div class="review-feed"><?php foreach ($recent_reviews as $review): ?><article class="review-entry"><div class="review-entry-head"><strong><?= review_e($review['nama_lengkap']) ?></strong><small><?= date('d M Y', strtotime($review['waktu_ulasan'])) ?></small></div><div class="review-entry-product"><?= review_e($review['nama_produk']) ?></div><div class="review-entry-stars" aria-label="Rating <?= (int) $review['rating'] ?> dari 5"><?= review_stars((int) $review['rating']) ?></div><p><?= nl2br(review_e($review['komentar'])) ?></p></article><?php endforeach; ?></div><?php endif; ?>
				</section>
			</div>
		</main>
	</div>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
