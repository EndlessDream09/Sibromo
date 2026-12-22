<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';

function profil_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function profil_image_url(?string $path): string {
	if ($path !== null && strpos($path, 'assets/') === 0) {
		return '../' . $path;
	}
	return $path ?? '';
}

if (empty($_SESSION['pelanggan_id'])) {
	header('Location: login.php');
	exit;
}

$customer_id = (string) $_SESSION['pelanggan_id'];
$error = '';
$success = '';
$customer = pelanggan_profil($koneksi);

if (!$customer) {
	$_SESSION = [];
	session_destroy();
	header('Location: login.php');
	exit;
}

if (empty($_SESSION['profil_csrf'])) {
	$_SESSION['profil_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf = $_POST['csrf_token'] ?? '';
	$action = $_POST['action'] ?? '';

	try {
		if (!hash_equals($_SESSION['profil_csrf'], $csrf)) {
			throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.');
		}
		if ($action === 'update_password') {
			$current_password = $_POST['current_password'] ?? '';
			$new_password = $_POST['new_password'] ?? '';
			$password_confirmation = $_POST['password_confirmation'] ?? '';
			if ($current_password === '' || $new_password === '' || $password_confirmation === '') {
				throw new RuntimeException('Semua kolom password wajib diisi.');
			}
			if (strlen($new_password) < 8) {
				throw new RuntimeException('Password baru minimal 8 karakter.');
			}
			if ($new_password !== $password_confirmation) {
				throw new RuntimeException('Konfirmasi password baru tidak sama.');
			}
			$password_query = $koneksi->prepare('SELECT password_hash FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
			$password_query->bind_param('s', $customer_id);
			$password_query->execute();
			$password_hash = $password_query->get_result()->fetch_assoc()['password_hash'] ?? '';
			$password_query->close();
			if (!password_verify($current_password, $password_hash)) {
				throw new RuntimeException('Password saat ini tidak benar.');
			}
			$new_hash = password_hash($new_password, PASSWORD_DEFAULT);
			$save_password = $koneksi->prepare('UPDATE pelanggan SET password_hash = ? WHERE id_pelanggan = ?');
			$save_password->bind_param('ss', $new_hash, $customer_id);
			$save_password->execute();
			$save_password->close();
			session_regenerate_id(true);
			$success = 'Password berhasil diubah.';
		} elseif ($action === 'save_profile') {
			$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
			$email = strtolower(trim($_POST['email'] ?? ''));
			$no_whatsapp = trim($_POST['no_whatsapp'] ?? '');
			if ($nama_lengkap === '' || strlen($nama_lengkap) > 100) {
				throw new RuntimeException('Nama wajib diisi dan maksimal 100 karakter.');
			}
			if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
				throw new RuntimeException('Masukkan alamat email yang valid.');
			}
			if (!preg_match('/^[0-9+()\-\s]{8,20}$/', $no_whatsapp)) {
				throw new RuntimeException('Nomor WhatsApp harus terdiri dari 8 sampai 20 karakter angka atau tanda +.');
			}

			$duplicate_query = $koneksi->prepare('SELECT id_pelanggan FROM pelanggan WHERE (email = ? OR no_whatsapp = ?) AND id_pelanggan <> ? LIMIT 1');
			$duplicate_query->bind_param('sss', $email, $no_whatsapp, $customer_id);
			$duplicate_query->execute();
			$duplicate = $duplicate_query->get_result()->fetch_assoc();
			$duplicate_query->close();
			if ($duplicate) {
				throw new RuntimeException('Email atau nomor WhatsApp sudah digunakan akun lain.');
			}

			$new_photo = null;
			if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
				$file = $_FILES['foto_profil'];
				$mime_types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
				$mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : false;
				if ($file['error'] !== UPLOAD_ERR_OK || !isset($mime_types[$mime]) || $file['size'] > 2 * 1024 * 1024) {
					throw new RuntimeException('Foto harus JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.');
				}

				$upload_dir = __DIR__ . '/../assets/image/profil';
				if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true) && !is_dir($upload_dir)) {
					throw new RuntimeException('Folder foto profil tidak dapat dibuat.');
				}
				$file_name = 'pelanggan-' . bin2hex(random_bytes(12)) . '.' . $mime_types[$mime];
				if (!move_uploaded_file($file['tmp_name'], $upload_dir . '/' . $file_name)) {
					throw new RuntimeException('Foto gagal disimpan. Silakan coba lagi.');
				}
				$new_photo = 'assets/image/profil/' . $file_name;
			}

			$photo_path = $new_photo ?? $customer['foto_profil'];
			$save_query = $koneksi->prepare('UPDATE pelanggan SET nama_lengkap = ?, email = ?, no_whatsapp = ?, foto_profil = ? WHERE id_pelanggan = ?');
			$save_query->bind_param('sssss', $nama_lengkap, $email, $no_whatsapp, $photo_path, $customer_id);
			$save_query->execute();
			$save_query->close();

			if ($new_photo !== null && !empty($customer['foto_profil']) && strpos($customer['foto_profil'], 'assets/image/profil/') === 0) {
				$old_photo = __DIR__ . '/../' . $customer['foto_profil'];
				if (is_file($old_photo)) {
					unlink($old_photo);
				}
			}
			$_SESSION['pelanggan_nama'] = $nama_lengkap;
			$success = 'Profil berhasil diperbarui.';
			$customer['nama_lengkap'] = $nama_lengkap;
			$customer['email'] = $email;
			$customer['no_whatsapp'] = $no_whatsapp;
			$customer['foto_profil'] = $photo_path;
		} else {
			throw new RuntimeException('Aksi profil tidak dikenal.');
		}
	} catch (RuntimeException $exception) {
		$error = $exception->getMessage();
	} catch (mysqli_sql_exception $exception) {
		$error = 'Profil gagal disimpan. Periksa kembali email dan nomor WhatsApp.';
	}
}

$initial = strtoupper(substr($customer['nama_lengkap'], 0, 1));
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#fffaf1">
	<title>Profil Saya | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
	<style>
		.profile-main { width: min(760px, 100%); margin: 24px auto 100px; }
		.profile-heading { margin-bottom: 22px; }
		.profile-heading h1 { margin: 8px 0; font-size: 35px; }
		.profile-heading p, .profile-muted { color: var(--ink-soft); font-size: 13px; }
		.profile-layout { display: grid; grid-template-columns: 210px 1fr; gap: 28px; border-top: 1px solid var(--line); padding-top: 24px; }
		.profile-photo-column { text-align: center; }
		.profile-photo { width: 132px; aspect-ratio: 1; margin: 0 auto 14px; overflow: hidden; display: grid; place-items: center; border: 1px solid var(--line); border-radius: 50%; background: var(--cream-deep); color: var(--coffee-800); font-family: 'Playfair Display', Georgia, serif; font-size: 48px; }
		.profile-photo img { width: 100%; height: 100%; object-fit: cover; }
		.profile-upload { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; border: 1px solid var(--line); border-radius: 7px; padding: 0 12px; background: var(--paper); color: var(--coffee-900); cursor: pointer; font-size: 11px; font-weight: 700; }
		.profile-upload input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; }
		.profile-upload:focus-within { outline: 2px solid var(--coffee-500); outline-offset: 2px; }
		.profile-points { margin-top: 19px; border-top: 1px solid var(--line); padding-top: 15px; }
		.profile-points strong { display: block; font-family: 'Playfair Display', Georgia, serif; font-size: 25px; }
		.profile-points span { color: var(--ink-soft); font-size: 10px; }
		.profile-form .form-group { margin-bottom: 15px; }
		.profile-form label { display: block; margin-bottom: 7px; font-size: 11px; font-weight: 700; }
		.profile-form input:not([type=file]) { width: 100%; min-height: 43px; border: 1px solid var(--line); border-radius: 7px; outline: none; padding: 0 12px; background: var(--paper); color: var(--coffee-950); font-size: 12px; }
		.profile-form input:focus { border-color: var(--coffee-500); box-shadow: 0 0 0 3px #a85b2515; }
		.profile-actions { display: flex; justify-content: flex-end; margin-top: 21px; }
		.profile-actions .btn { min-height: 42px; border-radius: 7px; }
		.profile-alert { margin-bottom: 18px; border-radius: 7px; padding: 11px 13px; font-size: 12px; }
		.profile-alert.error { background: #fff0df; color: var(--coffee-800); }
		.profile-alert.success { background: #e5f1df; color: #45643c; }
		.profile-logout { margin-top: 23px; border-top: 1px solid var(--line); padding-top: 17px; color: #9a493d; font-size: 12px; font-weight: 700; }
		.profile-security { max-width: 500px; margin-top: 34px; border-top: 1px solid var(--line); padding-top: 23px; }
		.profile-security h2 { margin: 0 0 6px; font-size: 22px; }
		.profile-security > p { margin-bottom: 18px; color: var(--ink-soft); font-size: 12px; }
		@media (max-width: 600px) { .profile-main { margin: 15px auto 95px; } .profile-heading h1 { font-size: 30px; } .profile-layout { grid-template-columns: 1fr; gap: 23px; } .profile-photo-column { display: grid; grid-template-columns: 86px 1fr; align-items: center; gap: 0 14px; text-align: left; } .profile-photo { width: 86px; grid-row: span 2; margin: 0; font-size: 32px; } .profile-points { grid-column: 1 / -1; margin-top: 14px; text-align: center; } }
	</style>
</head>
<body class="storefront-body">
<?php $customer_nav_active = 'account'; require __DIR__ . '/navbar.php'; ?>
<div class="storefront">
	<header class="storefront-header">
		<a class="storefront-brand" href="beranda.php"><span class="storefront-logo"><img src="../assets/logo.php?v=20260925" alt="Logo SIBROMO"></span><span><strong>SIBROMO</strong><small>Jatirangga, Bekasi</small></span></a>
		<a class="account-button" href="beranda.php" aria-label="Kembali ke beranda">⌂</a>
	</header>
	<main class="profile-main">
		<div class="profile-heading"><span class="storefront-eyebrow">Akun pelanggan</span><h1>Profil saya</h1><p>Perbarui informasi yang terhubung dengan akun SIBROMO-mu.</p></div>
		<?php if ($error !== ''): ?><div class="profile-alert error" role="alert"><?= profil_e($error) ?></div><?php elseif ($success !== ''): ?><div class="profile-alert success" role="status"><?= profil_e($success) ?></div><?php endif; ?>
		<div class="profile-layout">
			<aside class="profile-photo-column">
				<div class="profile-photo" id="profile-photo-preview"><?php if (!empty($customer['foto_profil'])): ?><img src="<?= profil_e(profil_image_url($customer['foto_profil'])) ?>" alt="Foto profil <?= profil_e($customer['nama_lengkap']) ?>"><?php else: ?><?= profil_e($initial) ?><?php endif; ?></div>
				<label class="profile-upload" for="profile-photo">Ganti foto</label>
				<p class="profile-muted">JPG, PNG, WEBP. Maks. 2 MB.</p>
				<div class="profile-points"><strong><?= number_format((int) $customer['bromo_point'], 0, ',', '.') ?></strong><span>Bromo Point</span></div>
			</aside>
			<form class="profile-form" method="post" enctype="multipart/form-data">
				<input type="hidden" name="csrf_token" value="<?= profil_e($_SESSION['profil_csrf']) ?>">
				<input type="hidden" name="action" value="save_profile">
				<div class="form-group"><label for="nama-lengkap">Nama lengkap</label><input id="nama-lengkap" name="nama_lengkap" type="text" maxlength="100" value="<?= profil_e($customer['nama_lengkap']) ?>" autocomplete="name" required></div>
				<div class="form-group"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="255" value="<?= profil_e($customer['email']) ?>" autocomplete="email" required></div>
				<div class="form-group"><label for="no-whatsapp">Nomor WhatsApp</label><input id="no-whatsapp" name="no_whatsapp" type="tel" maxlength="20" value="<?= profil_e($customer['no_whatsapp']) ?>" autocomplete="tel" required></div>
				<input id="profile-photo" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" hidden>
				<div class="profile-actions"><button class="btn btn-primary" type="submit">Simpan perubahan</button></div>
				<a class="profile-logout" href="logout.php">Keluar dari akun</a>
			</form>
		</div>
		<section class="profile-security">
			<h2>Keamanan akun</h2>
			<p>Gunakan password baru yang belum pernah dipakai dan minimal 8 karakter.</p>
			<form class="profile-form" method="post" autocomplete="off">
				<input type="hidden" name="csrf_token" value="<?= profil_e($_SESSION['profil_csrf']) ?>">
				<input type="hidden" name="action" value="update_password">
				<div class="form-group"><label for="current-password">Password saat ini</label><input id="current-password" name="current_password" type="password" autocomplete="current-password" required></div>
				<div class="form-group"><label for="new-password">Password baru</label><input id="new-password" name="new_password" type="password" minlength="8" autocomplete="new-password" required></div>
				<div class="form-group"><label for="password-confirmation">Konfirmasi password baru</label><input id="password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
				<div class="profile-actions"><button class="btn btn-primary" type="submit">Ubah password</button></div>
			</form>
		</section>
	</main>
</div>
<script>
document.getElementById('profile-photo').addEventListener('change', function (event) {
	var file = event.target.files[0];
	if (!file) return;
	var preview = document.getElementById('profile-photo-preview');
	var image = document.createElement('img');
	image.alt = 'Pratinjau foto profil';
	image.src = URL.createObjectURL(file);
	preview.replaceChildren(image);
});
</script>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
