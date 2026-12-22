<?php
require_once __DIR__ . '/_module_helpers.php';
require_once __DIR__ . '/../config/cerita.php';

cerita_bootstrap($koneksi);
$active_page = 'berita';
$error = '';
$success = $_GET['success'] ?? '';
if (empty($_SESSION['berita_csrf'])) {
	$_SESSION['berita_csrf'] = bin2hex(random_bytes(32));
}

try {
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (!hash_equals($_SESSION['berita_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.');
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
				throw new RuntimeException('Isi berita wajib diisi dan maksimal 2.000 karakter. Judul maksimal 120 karakter.');
			}
			$photo = cerita_foto_upload('foto');
			$id = cerita_id();
			$save = $koneksi->prepare("INSERT INTO cerita_post (id_post, id_admin, judul, kategori, isi, foto) VALUES (?, ?, ?, ?, ?, ?)");
			$save->bind_param('ssssss', $id, $_SESSION['admin_id'], $title, $category, $content, $photo);
			$save->execute();
			$save->close();
			admin_redirect('berita.php', 'Berita berhasil diterbitkan.');
		}

		if ($action === 'toggle_status') {
			if ($post_id === '') {
				throw new RuntimeException('Postingan tidak ditemukan.');
			}
			$toggle = $koneksi->prepare("UPDATE cerita_post SET status = IF(status = 'tayang', 'disembunyikan', 'tayang') WHERE id_post = ?");
			$toggle->bind_param('s', $post_id);
			$toggle->execute();
			$updated = $toggle->affected_rows === 1;
			$toggle->close();
			if (!$updated) {
				throw new RuntimeException('Status postingan tidak berubah.');
			}
			admin_redirect('berita.php', 'Status postingan berhasil diperbarui.');
		}

		if ($action === 'delete_post') {
			$find = $koneksi->prepare('SELECT foto FROM cerita_post WHERE id_post = ? LIMIT 1');
			$find->bind_param('s', $post_id);
			$find->execute();
			$post = $find->get_result()->fetch_assoc();
			$find->close();
			if (!$post) {
				throw new RuntimeException('Postingan tidak ditemukan.');
			}
			$delete = $koneksi->prepare('DELETE FROM cerita_post WHERE id_post = ?');
			$delete->bind_param('s', $post_id);
			$delete->execute();
			$delete->close();
			cerita_hapus_foto($post['foto']);
			admin_redirect('berita.php', 'Postingan beserta interaksinya berhasil dihapus.');
		}

		if ($action === 'delete_comment') {
			$comment_id = trim($_POST['id_komentar'] ?? '');
			$delete = $koneksi->prepare('DELETE FROM cerita_komentar WHERE id_komentar = ?');
			$delete->bind_param('s', $comment_id);
			$delete->execute();
			$deleted = $delete->affected_rows === 1;
			$delete->close();
			if (!$deleted) {
				throw new RuntimeException('Komentar tidak ditemukan.');
			}
			admin_redirect('berita.php', 'Komentar berhasil dihapus.');
		}
		throw new RuntimeException('Aksi pengelolaan berita tidak dikenal.');
	}
} catch (Throwable $exception) {
	$error = $exception->getMessage();
}

$posts = $koneksi->query("SELECT p.id_post, p.id_pelanggan, p.id_admin, p.judul, p.kategori, p.isi, p.foto, p.status, p.waktu_post, pl.nama_lengkap AS nama_pelanggan, a.nama_lengkap AS nama_admin, (SELECT COUNT(*) FROM cerita_like l WHERE l.id_post = p.id_post) AS jumlah_like, (SELECT COUNT(*) FROM cerita_komentar c WHERE c.id_post = p.id_post) AS jumlah_komentar FROM cerita_post p LEFT JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan LEFT JOIN admin a ON a.id_admin = p.id_admin ORDER BY p.waktu_post DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
$comments = $koneksi->query('SELECT c.id_komentar, c.id_post, c.isi, c.waktu_komentar, pl.nama_lengkap, p.judul FROM cerita_komentar c INNER JOIN pelanggan pl ON pl.id_pelanggan = c.id_pelanggan INNER JOIN cerita_post p ON p.id_post = c.id_post ORDER BY c.waktu_komentar DESC LIMIT 100')->fetch_all(MYSQLI_ASSOC);
$comments_by_post = [];
foreach ($comments as $comment) {
	$comments_by_post[$comment['id_post']][] = $comment;
}
$live_count = 0;
foreach ($posts as $post) {
	if ($post['status'] === 'tayang') {
		$live_count++;
	}
}
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Blog &amp; Berita | Dashboard Admin SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css">
	<style>
		.news-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
		.news-stat { border: 1px solid var(--line); border-radius: 9px; padding: 14px 16px; background: var(--paper); }
		.news-stat small { display: block; color: var(--ink-soft); font-size: 10px; }
		.news-stat strong { display: block; margin-top: 5px; color: var(--coffee-900); font: 700 22px Georgia, serif; }
		.news-grid { display: grid; grid-template-columns: minmax(280px, .75fr) minmax(0, 1.25fr); gap: 16px; align-items: start; }
		.news-form { display: grid; gap: 12px; }
		.news-form label { display: block; margin-bottom: 6px; color: var(--ink); font-size: 10px; font-weight: 700; }
		.news-form input:not([type=file]), .news-form select, .news-form textarea { width: 100%; border: 1px solid var(--line); border-radius: 7px; padding: 10px; background: var(--paper); color: var(--ink); font: 11px 'DM Sans', sans-serif; }
		.news-form textarea { min-height: 140px; resize: vertical; }
		.news-form input:focus, .news-form select:focus, .news-form textarea:focus { outline: 2px solid #a85b2525; border-color: var(--coffee-500); }
		.news-upload-hint { display: block; margin-top: 5px; color: var(--ink-soft); font-size: 9px; }
		.news-form .btn { justify-self: start; min-height: 39px; }
		.news-post-list { display: grid; gap: 11px; }
		.news-post { overflow: hidden; border: 1px solid var(--line); border-radius: 9px; background: var(--paper); }
		.news-post-main { display: grid; grid-template-columns: 92px minmax(0, 1fr); gap: 13px; padding: 13px; }
		.news-photo { width: 92px; height: 92px; overflow: hidden; border-radius: 7px; background: var(--cream-deep); }
		.news-photo img { width: 100%; height: 100%; object-fit: cover; }
		.news-post-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; color: var(--ink-soft); font-size: 9px; }
		.news-status { border-radius: 999px; padding: 4px 7px; background: #e5f1df; color: #45643c; font-size: 8px; font-weight: 700; }
		.news-status.is-hidden { background: #f3e9df; color: #835833; }
		.news-post h3 { margin: 7px 0 4px; color: var(--coffee-950); font: 700 16px 'Playfair Display', Georgia, serif; }
		.news-post p { display: -webkit-box; overflow: hidden; margin: 0; color: var(--ink-soft); font-size: 10px; line-height: 1.6; -webkit-box-orient: vertical; -webkit-line-clamp: 3; }
		.news-post-footer { display: flex; align-items: center; justify-content: space-between; gap: 8px; border-top: 1px solid var(--line); padding: 9px 13px; }
		.news-post-counts { color: var(--ink-soft); font-size: 9px; }
		.news-actions { display: flex; flex-wrap: wrap; gap: 6px; }
		.news-actions form { margin: 0; }
		.news-actions button { border: 1px solid var(--line); border-radius: 6px; padding: 6px 8px; background: transparent; color: var(--coffee-800); font: 700 9px 'DM Sans', sans-serif; cursor: pointer; }
		.news-actions button.is-danger { color: #a34436; }
		.news-comments { border-top: 1px solid var(--line); padding: 10px 13px; }
		.news-comments summary { color: var(--coffee-700); cursor: pointer; font-size: 9px; font-weight: 700; }
		.news-comment { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f2ece5; color: var(--ink-soft); font-size: 9px; line-height: 1.5; }
		.news-comment:last-child { border-bottom: 0; }
		.news-comment strong { color: var(--ink); }
		.news-comment small { display: block; margin-top: 3px; color: var(--ink-soft); font-size: 8px; }
		.news-comment button { flex: 0 0 auto; border: 0; background: transparent; color: #a34436; cursor: pointer; font-size: 10px; }
		.news-empty { border: 1px dashed var(--line); border-radius: 9px; padding: 25px; color: var(--ink-soft); font-size: 11px; text-align: center; }
		@media (max-width: 900px) { .news-grid { grid-template-columns: 1fr; } }
		@media (max-width: 520px) { .news-stats { gap: 7px; } .news-stat { padding: 11px; } .news-stat strong { font-size: 19px; } .news-post-main { grid-template-columns: 68px minmax(0, 1fr); gap: 9px; padding: 10px; } .news-photo { width: 68px; height: 68px; } .news-post h3 { font-size: 14px; } .news-post-footer { align-items: flex-start; flex-direction: column; } }
	</style>
</head>
<body class="admin-body">
<div class="admin-layout">
	<?php require __DIR__ . '/sidebar.php'; ?>
	<main class="admin-main module-main">
		<header class="admin-topbar"><button class="menu-toggle" type="button" data-sidebar-open aria-label="Buka menu">☰</button><div><span class="eyebrow">Ruang komunitas</span><h1>Blog &amp; berita</h1><p>Terbitkan kabar kedai dan moderasi cerita dari pelanggan.</p></div></header>
		<?php if ($error !== ''): ?><div class="notice module-notice"><?= admin_e($error) ?></div><?php elseif ($success !== ''): ?><div class="success-notice module-notice"><?= admin_e($success) ?></div><?php endif; ?>
		<section class="news-stats"><div class="news-stat"><small>Total postingan</small><strong><?= count($posts) ?></strong></div><div class="news-stat"><small>Sedang tayang</small><strong><?= $live_count ?></strong></div><div class="news-stat"><small>Komentar terbaru</small><strong><?= count($comments) ?></strong></div></section>
		<div class="news-grid">
			<section class="panel" style="padding:18px"><div class="module-heading"><div><span class="eyebrow">Suara resmi kedai</span><h2>Buat postingan</h2></div></div><form class="news-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['berita_csrf']) ?>"><input type="hidden" name="action" value="create_post"><div><label for="news-title">Judul</label><input id="news-title" name="judul" maxlength="120" placeholder="Kabar terbaru Kopi Bromo"></div><div><label for="news-category">Kategori</label><select id="news-category" name="kategori" required><?php foreach (['Seputar Kopi', 'Kabar Kedai', 'Tips Barista', 'Cerita Pelanggan'] as $category): ?><option value="<?= admin_e($category) ?>"><?= admin_e($category) ?></option><?php endforeach; ?></select></div><div><label for="news-content">Isi postingan</label><textarea id="news-content" name="isi" maxlength="2000" placeholder="Tulis cerita atau informasi untuk pelanggan..." required></textarea></div><div><label for="news-photo">Foto (opsional)</label><input id="news-photo" name="foto" type="file" accept="image/jpeg,image/png,image/webp"><small class="news-upload-hint">JPG, PNG, WEBP · maksimal 5 MB</small></div><button class="btn btn-primary" type="submit">Terbitkan berita</button></form></section>
			<section><div class="module-heading" style="margin:2px 0 12px"><div><span class="eyebrow">Linimasa</span><h2>Semua postingan</h2></div><a class="btn btn-secondary" href="../pelanggan/cerita.php" target="_blank" rel="noopener">Lihat feed</a></div>
				<?php if (!$posts): ?><div class="news-empty">Belum ada postingan. Terbitkan berita pertama dari form di samping.</div><?php else: ?><div class="news-post-list"><?php foreach ($posts as $post): $author = $post['nama_admin'] ?: ($post['nama_pelanggan'] ?: 'Akun dihapus'); ?>
					<article class="news-post"><div class="news-post-main"><?php if ($post['foto']): ?><div class="news-photo"><img src="<?= admin_e(strpos($post['foto'], 'assets/') === 0 ? '../' . $post['foto'] : $post['foto']) ?>" alt="" loading="lazy"></div><?php endif; ?><div><div class="news-post-meta"><span><?= admin_e($post['kategori']) ?></span><span>·</span><span><?= date('d M Y H:i', strtotime($post['waktu_post'])) ?></span><span class="news-status<?= $post['status'] === 'tayang' ? '' : ' is-hidden' ?>"><?= $post['status'] === 'tayang' ? 'Tayang' : 'Disembunyikan' ?></span></div><h3><?= admin_e($post['judul'] ?: 'Cerita dari ' . $author) ?></h3><p><?= admin_e($post['isi']) ?></p><div class="news-post-meta" style="margin-top:7px">Oleh <?= admin_e($author) ?></div></div></div><div class="news-post-footer"><span class="news-post-counts">♥ <?= (int) $post['jumlah_like'] ?> suka · <?= (int) $post['jumlah_komentar'] ?> komentar</span><div class="news-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['berita_csrf']) ?>"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id_post" value="<?= admin_e($post['id_post']) ?>"><button type="submit"><?= $post['status'] === 'tayang' ? 'Sembunyikan' : 'Tayangkan' ?></button></form><form method="post" onsubmit="return confirm('Hapus postingan dan seluruh interaksinya?')"><input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['berita_csrf']) ?>"><input type="hidden" name="action" value="delete_post"><input type="hidden" name="id_post" value="<?= admin_e($post['id_post']) ?>"><button class="is-danger" type="submit">Hapus</button></form></div></div><?php if (!empty($comments_by_post[$post['id_post']])): ?><details class="news-comments"><summary>Moderasi komentar (<?= count($comments_by_post[$post['id_post']]) ?> terbaru)</summary><?php foreach ($comments_by_post[$post['id_post']] as $comment): ?><div class="news-comment"><div><strong><?= admin_e($comment['nama_lengkap']) ?></strong> · <?= admin_e($comment['isi']) ?><small><?= date('d M Y H:i', strtotime($comment['waktu_komentar'])) ?></small></div><form method="post" onsubmit="return confirm('Hapus komentar ini?')"><input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['berita_csrf']) ?>"><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="id_komentar" value="<?= admin_e($comment['id_komentar']) ?>"><button type="submit" aria-label="Hapus komentar">Hapus</button></form></div><?php endforeach; ?></details><?php endif; ?></article>
				<?php endforeach; ?></div><?php endif; ?>
			</section>
		</div>
	</main>
</div>
<script>document.querySelectorAll('[data-sidebar-open]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.add('sidebar-open'); }); }); document.querySelectorAll('[data-sidebar-close]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); }); });</script>
</body>
</html>