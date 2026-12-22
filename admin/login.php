<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['admin_id'])) {
	header('Location: dashboard.php');
	exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email = strtolower(trim($_POST['email'] ?? ''));
	$password = $_POST['password'] ?? '';

	if ($email === '' || $password === '') {
		$error = 'Email dan kata sandi wajib diisi.';
	} else {
		$query = $koneksi->prepare('SELECT id_admin, nama_lengkap, password_hash, id_role FROM admin WHERE email = ? AND is_active = 1 LIMIT 1');
		$query->bind_param('s', $email);
		$query->execute();
		$admin = $query->get_result()->fetch_assoc();
		$query->close();

		if (!$admin || !password_verify($password, $admin['password_hash'])) {
			$error = 'Email atau kata sandi admin salah.';
		} else {
			session_regenerate_id(true);
			$_SESSION['admin_id'] = $admin['id_admin'];
			$_SESSION['admin_nama'] = $admin['nama_lengkap'];
			$_SESSION['admin_role'] = $admin['id_role'];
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
	<title>Login Admin | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260925">
</head>
<body class="admin-auth-body">
<main class="admin-auth-page">
	<section class="admin-auth-card">
		<div class="admin-auth-visual">
			<a class="brand brand-light" href="../index.php"><span>SIBROMO<small>Admin workspace</small></span></a>
			<div><span class="eyebrow">Ruang kerja admin</span><h1>Kelola setiap pesanan dengan tenang.</h1><p>Pantau penjualan, pelanggan, dan stok dari satu dashboard yang rapi.</p></div>
			<span class="admin-auth-note">Jatirangga, Bekasi · Operasional harian</span>
		</div>
		<div class="admin-auth-form">
			<a class="back-link" href="../index.php">← Kembali ke website</a>
			<span class="eyebrow">Selamat datang kembali</span>
			<h2>Masuk ke dashboard</h2>
			<p class="auth-subtitle">Gunakan akun admin yang terdaftar untuk melanjutkan.</p>
			<?php if ($error !== ''): ?><div class="notice"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
			<form method="post" action="login.php">
				<div class="form-group"><label for="admin-email">Email admin</label><input class="admin-input" id="admin-email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="admin@kopibromo.com" autocomplete="username" required></div>
				<div class="form-group"><label for="admin-password">Kata sandi</label><input class="admin-input" id="admin-password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required></div>
				<div class="form-options"><label><input type="checkbox" name="remember"> Ingat saya</label><span>Admin only</span></div>
				<button class="btn btn-primary form-button" type="submit">Masuk ke dashboard <span>→</span></button>
			</form>
			<p class="auth-switch">Belum punya akun admin? <a href="register.php">Daftar sementara</a></p>
		</div>
	</section>
</main>
</body>
</html>
