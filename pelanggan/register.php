<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$nama_lengkap = '';
$email = '';
$no_whatsapp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $no_whatsapp = trim($_POST['no_whatsapp'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirmation = $_POST['password_confirmation'] ?? '';

    if ($nama_lengkap === '' || $email === '' || $no_whatsapp === '' || $password === '') {
        $error = 'Semua data wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email belum benar.';
    } elseif (!preg_match('/^[0-9+()\-\s]{8,20}$/', $no_whatsapp)) {
        $error = 'Format nomor WhatsApp belum benar.';
    } elseif (strlen($password) < 8) {
        $error = 'Kata sandi minimal 8 karakter.';
    } elseif ($password !== $password_confirmation) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } else {
        $cek = $koneksi->prepare('SELECT email, no_whatsapp FROM pelanggan WHERE email = ? OR no_whatsapp = ? LIMIT 1');
        $cek->bind_param('ss', $email, $no_whatsapp);
        $cek->execute();
        $existing = $cek->get_result()->fetch_assoc();
        $cek->close();

        if ($existing) {
            $error = $existing['email'] === $email ? 'Email sudah terdaftar.' : 'Nomor WhatsApp sudah terdaftar.';
        } else {
            $id_pelanggan = 'PLG' . date('ymdHis') . random_int(10, 99);
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $simpan = $koneksi->prepare('INSERT INTO pelanggan (id_pelanggan, nama_lengkap, email, no_whatsapp, password_hash) VALUES (?, ?, ?, ?, ?)');
            $simpan->bind_param('sssss', $id_pelanggan, $nama_lengkap, $email, $no_whatsapp, $password_hash);
            $simpan->execute();
            $simpan->close();

            $_SESSION['pelanggan_id'] = $id_pelanggan;
            $_SESSION['pelanggan_nama'] = $nama_lengkap;
            header('Location: beranda.php');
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
    <title>Daftar | SIBROMO</title>
    <link rel="stylesheet" href="../assets/style.css?v=20260929">
</head>
<body>

<main class="auth-page"><div class="auth-layout">
    <aside class="auth-showcase"><a class="brand" href="../index.php"><span>SIBROMO<small>Jatirangga, Bekasi</small></span></a><div class="showcase-copy"><span class="eyebrow">Temukan rasa favoritmu</span><h1>Mulai cerita baru hari ini.</h1><p>Dapatkan promo khusus, simpan alamat, dan nikmati Bromo Point dari setiap pesanan.</p></div><p class="showcase-quote">Gabung dengan keluarga kecil yang percaya bahwa makanan terasa lebih nikmat saat dibagikan.</p></aside>
    <section class="auth-panel"><a class="back-link" href="../index.php">← Kembali ke beranda</a><h2>Buat akun baru</h2><p class="auth-subtitle">Satu langkah kecil menuju rasa favoritmu.</p>
        <?php if ($error !== ''): ?><div class="notice"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form action="register.php" method="post"><div class="form-group"><label for="name">Nama Lengkap</label><div class="input-wrap"><input id="name" name="nama_lengkap" type="text" value="<?= htmlspecialchars($nama_lengkap, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nama lengkap kamu" required></div></div><div class="form-group"><label for="email">Email</label><div class="input-wrap"><input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="nama@email.com" required></div></div><div class="form-group"><label for="whatsapp">No. WhatsApp</label><div class="input-wrap"><input id="whatsapp" name="no_whatsapp" type="tel" value="<?= htmlspecialchars($no_whatsapp, ENT_QUOTES, 'UTF-8') ?>" placeholder="0812..." required></div></div><div class="form-group"><label for="password">Kata Sandi</label><div class="input-wrap"><input id="password" name="password" type="password" placeholder="Min. 8 karakter" minlength="8" required></div></div><div class="form-group"><label for="password-confirm">Konfirmasi Kata Sandi</label><div class="input-wrap"><input id="password-confirm" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" minlength="8" required></div></div><div class="form-options"><label><input type="checkbox" required> Saya setuju dengan <a href="#">Syarat &amp; Kebijakan Privasi</a></label></div><button class="btn btn-primary form-button" type="submit">Daftar Sekarang </button></form>
        <div class="divider">ATAU DAFTAR DENGAN</div><div class="socials"><button class="social" type="button">🌈 &nbsp; Google</button><button class="social" type="button">● &nbsp; Apple</button></div><p class="auth-switch">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </section>
</div></main>

</body>
</html>