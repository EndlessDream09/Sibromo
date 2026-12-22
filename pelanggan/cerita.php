<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';
require_once __DIR__ . '/../config/cerita.php';

cerita_bootstrap($koneksi);
$customer = empty($_SESSION['pelanggan_id']) ? null : pelanggan_profil($koneksi);
$customer_id = (string) ($customer['id_pelanggan'] ?? '');
$categories = ['Semua', 'Seputar Kopi', 'Kabar Kedai', 'Tips Barista', 'Cerita Pelanggan'];
$active_category = $_GET['kategori'] ?? 'Semua';
if (!in_array($active_category, $categories, true)) {
	$active_category = 'Semua';
}

if (empty($_SESSION['cerita_csrf'])) {
	$_SESSION['cerita_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	try {
		if (!$customer) {
			throw new RuntimeException('Masuk ke akun pelanggan untuk berinteraksi dengan cerita.');
		}
		if (!hash_equals($_SESSION['cerita_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi berakhir. Muat ulang halaman lalu coba lagi.');
		}
		$action = $_POST['action'] ?? '';
		$post_id = trim($_POST['id_post'] ?? '');

		if ($action === 'create_post') {
			$title = trim($_POST['judul'] ?? '');
			$category = $_POST['kategori'] ?? '';
			$content = trim($_POST['isi'] ?? '');
			if (!cerita_kategori_valid($category)) {
				throw new RuntimeException('Pilih kategori cerita yang tersedia.');
			}
			if ($content === '' || mb_strlen($content, 'UTF-8') > 2000 || mb_strlen($title, 'UTF-8') > 120) {
				throw new RuntimeException('Isi cerita wajib diisi dan maksimal 2.000 karakter. Judul maksimal 120 karakter.');
			}
			$photo = cerita_foto_upload('foto');
			$id = cerita_id();
			$save = $koneksi->prepare("INSERT INTO cerita_post (id_post, id_pelanggan, judul, kategori, isi, foto) VALUES (?, ?, ?, ?, ?, ?)");
			$save->bind_param('ssssss', $id, $customer_id, $title, $category, $content, $photo);
			$save->execute();
			$save->close();
			$_SESSION['cerita_notice'] = 'Ceritamu sudah tayang. Terima kasih sudah berbagi!';
			header('Location: cerita.php');
			exit;
		}

		if ($post_id === '') {
			throw new RuntimeException('Postingan tidak ditemukan.');
		}
		if ($action === 'toggle_like') {
			$exists = $koneksi->prepare("SELECT id_post FROM cerita_post WHERE id_post = ? AND status = 'tayang' LIMIT 1");
			$exists->bind_param('s', $post_id);
			$exists->execute();
			$post_exists = (bool) $exists->get_result()->fetch_row();
			$exists->close();
			if (!$post_exists) {
				throw new RuntimeException('Postingan sudah tidak tersedia.');
			}
			$liked = $koneksi->prepare('SELECT id_post FROM cerita_like WHERE id_post = ? AND id_pelanggan = ? LIMIT 1');
			$liked->bind_param('ss', $post_id, $customer_id);
			$liked->execute();
			$already_liked = (bool) $liked->get_result()->fetch_row();
			$liked->close();
			if ($already_liked) {
				$change = $koneksi->prepare('DELETE FROM cerita_like WHERE id_post = ? AND id_pelanggan = ?');
				$change->bind_param('ss', $post_id, $customer_id);
			} else {
				$change = $koneksi->prepare('INSERT IGNORE INTO cerita_like (id_post, id_pelanggan) VALUES (?, ?)');
				$change->bind_param('ss', $post_id, $customer_id);
			}
			$change->execute();
			$change->close();
			header('Location: cerita.php' . ($active_category !== 'Semua' ? '?kategori=' . rawurlencode($active_category) : '') . '#post-' . rawurlencode($post_id));
			exit;
		}

		if ($action === 'add_comment') {
			$comment = trim($_POST['komentar'] ?? '');
			if ($comment === '' || mb_strlen($comment, 'UTF-8') > 1000) {
				throw new RuntimeException('Komentar wajib diisi dan maksimal 1.000 karakter.');
			}
			$add = $koneksi->prepare("INSERT INTO cerita_komentar (id_komentar, id_post, id_pelanggan, isi) SELECT ?, id_post, ?, ? FROM cerita_post WHERE id_post = ? AND status = 'tayang'");
			$comment_id = 'CMT' . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
			$add->bind_param('ssss', $comment_id, $customer_id, $comment, $post_id);
			$add->execute();
			$comment_added = $add->affected_rows === 1;
			$add->close();
			if (!$comment_added) {
				throw new RuntimeException('Postingan sudah tidak tersedia.');
			}
			header('Location: cerita.php' . ($active_category !== 'Semua' ? '?kategori=' . rawurlencode($active_category) : '') . '#post-' . rawurlencode($post_id));
			exit;
		}

		if ($action === 'delete_post') {
			$find_photo = $koneksi->prepare('SELECT foto FROM cerita_post WHERE id_post = ? AND id_pelanggan = ? LIMIT 1');
			$find_photo->bind_param('ss', $post_id, $customer_id);
			$find_photo->execute();
			$post = $find_photo->get_result()->fetch_assoc();
			$find_photo->close();
			if (!$post) {
				throw new RuntimeException('Kamu hanya dapat menghapus ceritamu sendiri.');
			}
			$delete = $koneksi->prepare('DELETE FROM cerita_post WHERE id_post = ? AND id_pelanggan = ?');
			$delete->bind_param('ss', $post_id, $customer_id);
			$delete->execute();
			$delete->close();
			cerita_hapus_foto($post['foto']);
			$_SESSION['cerita_notice'] = 'Ceritamu sudah dihapus.';
			header('Location: cerita.php');
			exit;
		}

		if ($action === 'delete_comment') {
			$comment_id = trim($_POST['id_komentar'] ?? '');
			$delete = $koneksi->prepare('DELETE FROM cerita_komentar WHERE id_komentar = ? AND id_pelanggan = ? AND id_post = ?');
			$delete->bind_param('sss', $comment_id, $customer_id, $post_id);
			$delete->execute();
			$deleted = $delete->affected_rows === 1;
			$delete->close();
			if (!$deleted) {
				throw new RuntimeException('Komentar tidak ditemukan atau bukan milikmu.');
			}
			header('Location: cerita.php' . ($active_category !== 'Semua' ? '?kategori=' . rawurlencode($active_category) : '') . '#post-' . rawurlencode($post_id));
			exit;
		}
		throw new RuntimeException('Aksi cerita tidak dikenal.');
	} catch (Throwable $exception) {
		$error = $exception->getMessage();
	}
}

$notice = $_SESSION['cerita_notice'] ?? '';
unset($_SESSION['cerita_notice']);
$feed_sql = "SELECT p.id_post, p.id_pelanggan, p.judul, p.kategori, p.isi, p.foto, p.waktu_post, pl.nama_lengkap AS nama_pelanggan, pl.foto_profil, a.nama_lengkap AS nama_admin, (SELECT COUNT(*) FROM cerita_like l WHERE l.id_post = p.id_post) AS jumlah_like, (SELECT COUNT(*) FROM cerita_komentar c WHERE c.id_post = p.id_post) AS jumlah_komentar FROM cerita_post p LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan LEFT JOIN admin a ON a.id_admin = p.id_admin WHERE p.status = 'tayang'";
if ($active_category !== 'Semua') {
	$feed_query = $koneksi->prepare($feed_sql . ' AND p.kategori = ? ORDER BY p.waktu_post DESC LIMIT 60');
	$feed_query->bind_param('s', $active_category);
} else {
	$feed_query = $koneksi->prepare($feed_sql . ' ORDER BY p.waktu_post DESC LIMIT 60');
}
$feed_query->execute();
$posts = $feed_query->get_result()->fetch_all(MYSQLI_ASSOC);
$feed_query->close();

$liked_posts = [];
$comments_by_post = [];
if ($customer) {
	$likes_query = $koneksi->prepare('SELECT id_post FROM cerita_like WHERE id_pelanggan = ?');
	$likes_query->bind_param('s', $customer_id);
	$likes_query->execute();
	foreach ($likes_query->get_result()->fetch_all(MYSQLI_ASSOC) as $like) {
		$liked_posts[$like['id_post']] = true;
	}
	$likes_query->close();
}
if ($posts) {
	$comments_query = $koneksi->query("SELECT c.id_komentar, c.id_post, c.id_pelanggan, c.isi, c.waktu_komentar, p.nama_lengkap FROM cerita_komentar c INNER JOIN pelanggan p ON p.id_pelanggan = c.id_pelanggan INNER JOIN cerita_post s ON s.id_post = c.id_post WHERE s.status = 'tayang' ORDER BY c.waktu_komentar DESC LIMIT 300");
	while ($comment = $comments_query->fetch_assoc()) {
		if (count($comments_by_post[$comment['id_post']] ?? []) < 3) {
			$comments_by_post[$comment['id_post']][] = $comment;
		}
	}
}

?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#fff8ed">
	<title>Blog &amp; Berita Bromo | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
	<style>
		.story-page { min-height: 100vh; background: #fff8ed; color: #251910; }
		.story-shell { width: min(1040px, calc(100% - 42px)); margin: 0 auto; padding-bottom: 50px; }
		.story-header { display: flex; align-items: center; justify-content: space-between; gap: 15px; border-bottom: 1px solid #efe5d8; padding: 15px 0; }
		.story-brand { display: flex; align-items: center; gap: 10px; color: #27180f; text-decoration: none; }
		.story-brand-mark { display: grid; width: 37px; height: 37px; overflow: hidden; place-items: center; border: 1px solid #eadcca; border-radius: 7px; background: #fff; }
		.story-brand-mark img { width: 100%; height: 100%; object-fit: contain; }
		.story-brand-copy strong { font: 700 17px Georgia, serif; }
		.story-brand-copy small { display: block; margin-top: 3px; color: #a46438; font-size: 10px; }
		.story-hero { padding: 27px 0 20px; }
		.story-kicker { display: inline-flex; align-items: center; gap: 7px; border-radius: 999px; padding: 6px 11px; background: #ffddc8; color: #934a1c; font-size: 9px; font-weight: 800; letter-spacing: .8px; text-transform: uppercase; }
		.story-hero h1 { margin: 11px 0 5px; color: #20140d; font: 700 clamp(30px, 5vw, 42px) 'Playfair Display', Georgia, serif; }
		.story-hero p { max-width: 660px; margin: 0; color: #716158; font-size: 14px; line-height: 1.65; }
		.story-categories { display: flex; gap: 8px; overflow-x: auto; margin: 18px 0 21px; padding: 0 0 4px; scrollbar-width: thin; }
		.story-category { flex: 0 0 auto; border: 1px solid transparent; border-radius: 999px; padding: 9px 15px; background: #f4eee5; color: #5d5147; font-size: 10px; font-weight: 700; text-decoration: none; white-space: nowrap; }
		.story-category.is-active { background: #2b190f; color: #fffaf2; }
		.story-flash { margin-bottom: 14px; border-radius: 8px; padding: 11px 13px; background: #eaf3e4; color: #41633a; font-size: 11px; }
		.story-flash.error { background: #fff0e9; color: #8f3d2e; }
		.story-layout { display: grid; grid-template-columns: minmax(0, 1fr) 290px; gap: 25px; align-items: start; }
		.story-feed { min-width: 0; }
		.story-compose { margin-bottom: 17px; border: 1px solid #efe5d8; border-radius: 11px; padding: 15px; background: #fffdf8; }
		.story-compose-head { display: flex; align-items: center; gap: 10px; margin-bottom: 11px; }
		.story-compose-avatar { display: grid; width: 33px; height: 33px; overflow: hidden; place-items: center; border-radius: 50%; background: #f6d9c4; color: #603516; font-size: 13px; font-weight: 800; }
		.story-compose-avatar img { width: 100%; height: 100%; object-fit: cover; }
		.story-compose-head strong { display: block; color: #47372b; font-size: 11px; }
		.story-compose-head small { display: block; margin-top: 3px; color: #998a7d; font-size: 9px; }
		.story-compose-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }
		.story-compose input[type=text], .story-compose select, .story-compose textarea { width: 100%; min-width: 0; border: 1px solid #e9dfd4; border-radius: 7px; padding: 10px; outline: 0; background: #fff; color: #3b2a1f; font: 11px 'DM Sans', sans-serif; }
		.story-compose input:focus, .story-compose select:focus, .story-compose textarea:focus { border-color: #b96837; box-shadow: 0 0 0 3px #b9683715; }
		.story-compose textarea { min-height: 86px; grid-column: 1 / -1; resize: vertical; }
		.story-compose-bottom { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 10px; }
		.story-upload { display: inline-flex; align-items: center; gap: 7px; color: #715b49; font-size: 10px; font-weight: 700; cursor: pointer; }
		.story-upload input { width: min(150px, 45vw); color: #79685b; font: 10px 'DM Sans', sans-serif; }
		.story-submit { min-height: 38px; border: 0; border-radius: 7px; padding: 0 15px; background: #321c12; color: #fffaf3; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; }
		.story-submit:hover { background: #a65224; }
		.story-signin { margin-bottom: 17px; border: 1px solid #eedcc9; border-radius: 10px; padding: 14px; background: #fffdf8; color: #715b49; font-size: 11px; }
		.story-signin a { color: #994d21; font-weight: 700; }
		.story-post { overflow: hidden; margin-bottom: 15px; border: 1px solid #eee4d7; border-radius: 11px; background: #fff; box-shadow: 0 5px 16px #3a28150a; scroll-margin-top: 18px; }
		.story-post-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 15px 10px; }
		.story-author { display: flex; min-width: 0; align-items: center; gap: 9px; }
		.story-author-avatar { display: grid; flex: 0 0 34px; width: 34px; height: 34px; overflow: hidden; place-items: center; border-radius: 50%; background: #f6dac7; color: #663619; font-size: 12px; font-weight: 800; }
		.story-author-avatar img { width: 100%; height: 100%; object-fit: cover; }
		.story-author-name { overflow: hidden; color: #49372a; font-size: 11px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
		.story-author-name small { margin-left: 5px; border-radius: 4px; padding: 3px 5px; background: #fce7d8; color: #a55a2c; font-size: 8px; }
		.story-post-date { margin-top: 3px; color: #9b8979; font-size: 9px; }
		.story-post-category { flex: 0 0 auto; color: #a55a2c; font-size: 9px; font-weight: 700; }
		.story-post-copy { padding: 0 15px 13px; }
		.story-post-copy h2 { margin: 0 0 6px; color: #26180f; font: 700 20px 'Playfair Display', Georgia, serif; line-height: 1.25; }
		.story-post-copy p { margin: 0; color: #65564b; font-size: 12px; line-height: 1.7; overflow-wrap: anywhere; }
		.story-post-photo { display: block; width: 100%; height: auto; max-height: 460px; background: #f1e5d8; object-fit: cover; }
		.story-post-actions { display: flex; align-items: center; gap: 11px; border-bottom: 1px solid #f1e9df; padding: 10px 14px; }
		.story-action-form { margin: 0; }
		.story-action { display: inline-flex; align-items: center; gap: 6px; border: 0; padding: 4px 3px; background: transparent; color: #756357; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; }
		.story-action.is-liked { color: #bd4d3e; }
		.story-action:disabled { cursor: default; }
		.story-delete-form { margin-left: auto; }
		.story-comments { padding: 11px 14px 13px; }
		.story-comment { position: relative; margin: 0 0 9px; padding-right: 24px; color: #69584c; font-size: 10px; line-height: 1.55; overflow-wrap: anywhere; }
		.story-comment strong { margin-right: 5px; color: #423126; }
		.story-comment time { display: block; margin-top: 2px; color: #a19081; font-size: 8px; }
		.story-comment-delete { position: absolute; top: 0; right: 0; border: 0; background: transparent; color: #a1806c; cursor: pointer; }
		.story-comment-form { display: flex; gap: 7px; margin-top: 10px; }
		.story-comment-form input { flex: 1; min-width: 0; border: 1px solid #eee4d8; border-radius: 999px; padding: 9px 12px; outline: 0; color: #3b2a1f; font: 10px 'DM Sans', sans-serif; }
		.story-comment-form button { border: 0; background: transparent; color: #9e5125; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; }
		.story-login-note { margin: 9px 0 0; color: #928173; font-size: 9px; }
		.story-sidebar { position: sticky; top: 16px; }
		.story-side-card { margin-bottom: 13px; border-radius: 10px; padding: 17px; background: #f1e7dc; }
		.story-side-card h2 { margin: 0 0 8px; color: #352319; font: 700 17px 'Playfair Display', Georgia, serif; }
		.story-side-card p { margin: 0; color: #716054; font-size: 10px; line-height: 1.65; }
		.story-side-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 14px; border-top: 1px solid #dfd0c1; padding-top: 13px; }
		.story-side-stats strong { display: block; color: #8e4c26; font: 700 17px Georgia, serif; }
		.story-side-stats small { color: #837164; font-size: 9px; }
		.story-side-links { display: grid; gap: 9px; padding: 4px 2px; }
		.story-side-links a { color: #705844; font-size: 10px; font-weight: 700; text-decoration: none; }
		.story-empty { border: 1px dashed #d9c7b5; border-radius: 10px; padding: 25px; background: #fffdf8; color: #8a7767; font-size: 11px; text-align: center; }
		.story-empty strong { display: block; margin-bottom: 5px; color: #49372a; font: 700 18px 'Playfair Display', Georgia, serif; }
		@media (max-width: 760px) {
			.story-shell { width: min(100% - 24px, 560px); padding-bottom: 20px; }
			.story-header { padding: 12px 0; }
			.story-hero { padding-top: 23px; }
			.story-layout { grid-template-columns: 1fr; }
			.story-sidebar { position: static; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
			.story-side-card { margin: 0; }
			.story-side-links { align-content: center; }
		}
		@media (max-width: 440px) {
			.story-shell { width: calc(100% - 20px); }
			.story-brand-copy strong { font-size: 15px; }
			.story-brand-copy small { font-size: 9px; }
			.story-hero h1 { font-size: 31px; }
			.story-hero p { font-size: 12px; }
			.story-categories { margin-top: 14px; }
			.story-compose { padding: 11px; }
			.story-compose-grid { grid-template-columns: 1fr; }
			.story-compose textarea { grid-column: auto; }
			.story-sidebar { grid-template-columns: 1fr; }
		}
		@media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; } }
	</style>
</head>
<body class="story-page">
	<?php $customer_nav_active = 'story'; require __DIR__ . '/navbar.php'; ?>
	<div class="story-shell">
		<header class="story-header">
			<a class="story-brand" href="beranda.php"><span class="story-brand-copy"><strong>Kopi Bromo <span style="color:#bd762d">•</span> Cerita</strong><small>⌁ Jatirangga, Bekasi</small></span></a>
		</header>
		<main>
			<section class="story-hero"><span class="story-kicker">▣ Jurnal &amp; Cerita Kedai</span><h1>Cerita hari-harimu disini</h1><p>Kumpulan artikel edukasi kopi nusantara, tips seduh, kabar terbaru dari kedai, dan cerita komunitas pelanggan.</p></section>
			<nav class="story-categories" aria-label="Filter kategori cerita"><?php foreach ($categories as $category): ?><a class="story-category<?= $active_category === $category ? ' is-active' : '' ?>" href="cerita.php<?= $category === 'Semua' ? '' : '?kategori=' . rawurlencode($category) ?>"><?= cerita_e($category) ?></a><?php endforeach; ?></nav>
			<?php if ($notice !== ''): ?><div class="story-flash" role="status"><?= cerita_e($notice) ?></div><?php endif; ?>
			<?php if ($error !== ''): ?><div class="story-flash error" role="alert"><?= cerita_e($error) ?></div><?php endif; ?>
			<div class="story-layout">
				<section class="story-feed" aria-label="Linimasa cerita">
					<?php if ($customer): ?>
						<form class="story-compose" method="post" enctype="multipart/form-data">
							<input type="hidden" name="csrf_token" value="<?= cerita_e($_SESSION['cerita_csrf']) ?>"><input type="hidden" name="action" value="create_post">
							<div class="story-compose-head"><span class="story-compose-avatar"><?php if (!empty($customer['foto_profil'])): ?><img src="<?= cerita_e(strpos($customer['foto_profil'], 'assets/') === 0 ? '../' . $customer['foto_profil'] : $customer['foto_profil']) ?>" alt=""><?php else: ?><?= cerita_e(strtoupper(substr($customer['nama_lengkap'], 0, 1))) ?><?php endif; ?></span><span><strong><?= cerita_e($customer['nama_lengkap']) ?></strong><small>Bagikan cerita dengan komunitas</small></span></div>
							<div class="story-compose-grid"><input type="text" name="judul" maxlength="120" placeholder="Judul cerita (opsional)"><select name="kategori" aria-label="Kategori cerita" required><?php foreach (array_slice($categories, 1) as $category): ?><option value="<?= cerita_e($category) ?>"<?= $category === 'Cerita Pelanggan' ? ' selected' : '' ?>><?= cerita_e($category) ?></option><?php endforeach; ?></select><textarea name="isi" maxlength="2000" placeholder="Apa yang ingin kamu ceritakan?" required></textarea></div>
							<div class="story-compose-bottom"><label class="story-upload"><span aria-hidden="true">▧</span>Tambah foto <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label><button class="story-submit" type="submit">Terbitkan cerita</button></div>
						</form>
					<?php else: ?><div class="story-signin">Ingin berbagi cerita atau ikut berdiskusi? <a href="login.php">Masuk ke akun pelanggan</a> atau <a href="register.php">buat akun</a>.</div><?php endif; ?>
					<?php if (!$posts): ?><div class="story-empty"><strong>Belum ada cerita di sini.</strong>Jadilah yang pertama berbagi kabar dengan komunitas.</div>
					<?php else: foreach ($posts as $post_index => $post): $author = $post['nama_pelanggan'] ?: ($post['nama_admin'] ?: 'Tim Kopi Bromo'); $author_is_admin = !empty($post['id_admin']); $comments = $comments_by_post[$post['id_post']] ?? []; $photo_size = cerita_dimensi_foto($post['foto']); $photo_loading = $post_index < 2 ? 'eager' : 'lazy'; ?>
						<article class="story-post" id="post-<?= cerita_e($post['id_post']) ?>">
							<header class="story-post-head"><div class="story-author"><span class="story-author-avatar"><?php if (!$author_is_admin && !empty($post['foto_profil'])): ?><img src="<?= cerita_e(strpos($post['foto_profil'], 'assets/') === 0 ? '../' . $post['foto_profil'] : $post['foto_profil']) ?>" alt=""><?php else: ?><?= cerita_e(strtoupper(substr($author, 0, 1))) ?><?php endif; ?></span><span><span class="story-author-name"><?= cerita_e($author) ?><?= $author_is_admin ? '<small>ADMIN</small>' : '' ?></span><span class="story-post-date"><?= date('d M Y · H:i', strtotime($post['waktu_post'])) ?></span></span></div><span class="story-post-category"><?= cerita_e($post['kategori']) ?></span></header>
							<?php if ($post['judul'] !== null && $post['judul'] !== ''): ?><div class="story-post-copy"><h2><?= cerita_e($post['judul']) ?></h2><p><?= nl2br(cerita_e($post['isi'])) ?></p></div><?php else: ?><div class="story-post-copy"><p><?= nl2br(cerita_e($post['isi'])) ?></p></div><?php endif; ?>
							<?php if ($post['foto']): ?><img class="story-post-photo" src="<?= cerita_e(strpos($post['foto'], 'assets/') === 0 ? '../' . $post['foto'] : $post['foto']) ?>" alt="Foto cerita dari <?= cerita_e($author) ?>" width="<?= $photo_size[0] ?>" height="<?= $photo_size[1] ?>" loading="<?= $photo_loading ?>"><?php endif; ?>
							<div class="story-post-actions">
								<?php if ($customer): ?><form class="story-action-form" method="post"><input type="hidden" name="csrf_token" value="<?= cerita_e($_SESSION['cerita_csrf']) ?>"><input type="hidden" name="action" value="toggle_like"><input type="hidden" name="id_post" value="<?= cerita_e($post['id_post']) ?>"><button class="story-action<?= isset($liked_posts[$post['id_post']]) ? ' is-liked' : '' ?>" type="submit" aria-pressed="<?= isset($liked_posts[$post['id_post']]) ? 'true' : 'false' ?>"><span aria-hidden="true"><?= isset($liked_posts[$post['id_post']]) ? '♥' : '♡' ?></span>Suka · <?= (int) $post['jumlah_like'] ?></button></form><?php else: ?><span class="story-action"><span aria-hidden="true">♡</span><?= (int) $post['jumlah_like'] ?> suka</span><?php endif; ?>
								<span class="story-action"><span aria-hidden="true">▱</span><?= (int) $post['jumlah_komentar'] ?> komentar</span>
								<?php if ($customer && $post['id_pelanggan'] === $customer_id): ?><form class="story-action-form story-delete-form" method="post" onsubmit="return confirm('Hapus cerita ini?')"><input type="hidden" name="csrf_token" value="<?= cerita_e($_SESSION['cerita_csrf']) ?>"><input type="hidden" name="action" value="delete_post"><input type="hidden" name="id_post" value="<?= cerita_e($post['id_post']) ?>"><button class="story-action" type="submit">Hapus</button></form><?php endif; ?>
							</div>
							<div class="story-comments">
								<?php foreach ($comments as $comment): ?><div class="story-comment"><strong><?= cerita_e($comment['nama_lengkap']) ?></strong><?= nl2br(cerita_e($comment['isi'])) ?><time><?= date('d M Y · H:i', strtotime($comment['waktu_komentar'])) ?></time><?php if ($customer && $comment['id_pelanggan'] === $customer_id): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= cerita_e($_SESSION['cerita_csrf']) ?>"><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="id_post" value="<?= cerita_e($post['id_post']) ?>"><input type="hidden" name="id_komentar" value="<?= cerita_e($comment['id_komentar']) ?>"><button class="story-comment-delete" type="submit" aria-label="Hapus komentar">×</button></form><?php endif; ?></div><?php endforeach; ?>
								<?php if ($customer): ?><form class="story-comment-form" method="post"><input type="hidden" name="csrf_token" value="<?= cerita_e($_SESSION['cerita_csrf']) ?>"><input type="hidden" name="action" value="add_comment"><input type="hidden" name="id_post" value="<?= cerita_e($post['id_post']) ?>"><input type="text" name="komentar" maxlength="1000" placeholder="Tulis komentar..." aria-label="Tulis komentar" required><button type="submit">Kirim</button></form><?php else: ?><p class="story-login-note"><a href="login.php">Masuk</a> untuk menyukai dan berkomentar.</p><?php endif; ?>
							</div>
						</article>
					<?php endforeach; endif; ?>
				</section>
				<aside class="story-sidebar"><section class="story-side-card"><h2>Tempat berbagi cerita.</h2><p>Catatan racikan, kabar kedai, rekomendasi seduh, dan momen kecil dari komunitas Kopi Bromo.</p><div class="story-side-stats"><div><strong><?= count($posts) ?></strong><small>cerita ditampilkan</small></div><div><strong><?= $customer ? 'Aktif' : 'Terbuka' ?></strong><small><?= $customer ? 'sebagai anggota' : 'untuk dibaca' ?></small></div></div></section><nav class="story-side-links" aria-label="Tautan komunitas"><a href="../tentang.php">Kenali Kopi Bromo →</a><a href="../kontak.php">Hubungi kedai →</a><?php if (!empty($_SESSION['admin_id'])): ?><?php endif; ?></nav></aside>
			</div>
		</main>
	</div>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
