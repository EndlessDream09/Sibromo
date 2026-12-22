<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['admin_id'])) {
	header('Location: dashboard.php');
	exit;
}

$error = '';
$nama_lengkap = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
	$email = strtolower(trim($_POST['email'] ?? ''));
	$password = $_POST['password'] ?? '';
	$password_confirmation = $_POST['password_confirmation'] ?? '';

	if ($nama_lengkap === '' || $email === '' || $password === '') {
		$error = 'Nama, email, dan kata sandi wajib diisi.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = 'Format email belum benar.';
	} elseif (strlen($password) < 8) {
		$error = 'Kata sandi minimal 8 karakter.';
	} elseif ($password !== $password_confirmation) {
		$error = 'Konfirmasi kata sandi tidak sama.';
	} else {
		$check = $koneksi->prepare('SELECT id_admin FROM admin WHERE email = ? LIMIT 1');
		$check->bind_param('s', $email);
		$check->execute();
		$existing = $check->get_result()->fetch_assoc();
		$check->close();

		if ($existing) {
			$error = 'Email admin sudah terdaftar.';
		} else {
			$id_admin = 'ADM' . date('ymdHis') . random_int(10, 99);
			$password_hash = password_hash($password, PASSWORD_DEFAULT);
			$save = $koneksi->prepare('INSERT INTO admin (id_admin, id_role, nama_lengkap, email, password_hash, is_active) VALUES (?, ?, ?, ?, ?, 1)');
			$role = 'ROL02';
			$save->bind_param('sssss', $id_admin, $role, $nama_lengkap, $email, $password_hash);
			$save->execute();
			$save->close();

			$_SESSION['admin_id'] = $id_admin;
			$_SESSION['admin_nama'] = $nama_lengkap;
			$_SESSION['admin_role'] = $role;
			header('Location: dashboard.php');
			exit;
		}
	}
}
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Daftar Admin | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260925">
</head>
<body class="admin-auth-body">
<main class="admin-auth-page">
	<section class="admin-auth-card">
		<div class="admin-auth-visual">
			<a class="brand brand-light" href="../index.php"><span>SIBROMO<small>Admin workspace</small></span></a>
			<div><span class="eyebrow">Akses sementara</span><h1>Buat akun untuk mulai bekerja.</h1><p>Akun baru akan dibuat sebagai Admin dan dapat digunakan untuk masuk ke dashboard.</p></div>
			<span class="admin-auth-note">Registrasi sementara · SIBROMO</span>
		</div>
		<div class="admin-auth-form">
			<a class="back-link" href="login.php">← Kembali ke login</a>
			<span class="eyebrow">Registrasi admin</span>
			<h2>Buat akun admin</h2>
			<p class="auth-subtitle">Isi data berikut untuk membuat akun baru.</p>
			<?php if ($error !== ''): ?><div class="notice"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
			<form method="post" action="register.php">
				<div class="form-group"><label for="admin-name">Nama lengkap</label><input class="admin-input" id="admin-name" name="nama_lengkap" type="text" value="<?= htmlspecialchars($nama_lengkap, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama lengkap admin" autocomplete="name" required></div>
				<div class="form-group"><label for="admin-email">Email admin</label><input class="admin-input" id="admin-email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="admin@kopibromo.com" autocomplete="username" required></div>
				<div class="form-group"><label for="admin-password">Kata sandi</label><input class="admin-input" id="admin-password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required></div>
				<div class="form-group"><label for="admin-password-confirmation">Konfirmasi kata sandi</label><input class="admin-input" id="admin-password-confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" autocomplete="new-password" minlength="8" required></div>
				<button class="btn btn-primary form-button" type="submit">Buat akun admin <span>→</span></button>
			</form>
			<p class="auth-switch">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
		</div>
	</section>
</main>
</body>
</html>
