<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identity === '' || $password === '') {
        $error = 'Email/nomor WhatsApp dan kata sandi wajib diisi.';
    } else {
        $cari = $koneksi->prepare('SELECT id_pelanggan, nama_lengkap, password_hash FROM pelanggan WHERE email = ? OR no_whatsapp = ? LIMIT 1');
        $cari->bind_param('ss', $identity, $identity);
        $cari->execute();
        $pelanggan = $cari->get_result()->fetch_assoc();
        $cari->close();

        if (!$pelanggan || !password_verify($password, $pelanggan['password_hash'])) {
            $error = 'Email/nomor WhatsApp atau kata sandi salah.';
        } else {
            session_regenerate_id(true);
            $_SESSION['pelanggan_id'] = $pelanggan['id_pelanggan'];
            $_SESSION['pelanggan_nama'] = $pelanggan['nama_lengkap'];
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
    <title>Masuk | SIBROMO</title>
    <link rel="stylesheet" href="../assets/style.css?v=20260929">
</head>
<body>

<main class="auth-page"><div class="auth-layout">
    <aside class="auth-showcase"><a class="brand" href="../index.php"><span>SIBROMO<small>Jatirangga, Bekasi</small></span></a><div class="showcase-copy"><span class="eyebrow">Selamat datang kembali</span><h1>Ruang kecil untuk rasa besar.</h1><p>Masuk untuk melihat pesanan, menyimpan menu favorit, dan mengumpulkan Bromo Point.</p></div><p class="showcase-quote">“Kopi yang baik selalu punya waktu yang tepat.”<br><strong>Tim SIBROMO</strong></p></aside>
    <section class="auth-panel"><a class="back-link" href="../index.php">← Kembali ke beranda</a><h2>Masuk ke SIBROMO</h2><p class="auth-subtitle">Nikmati kembali pengalaman hangatmu.</p>
        <?php if ($error !== ''): ?><div class="notice"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form action="login.php" method="post"><div class="form-group"><label for="login-identity">Email atau No. WhatsApp</label><div class="input-wrap"><input id="login-identity" name="identity" type="text" value="<?= htmlspecialchars($identity, ENT_QUOTES, 'UTF-8') ?>" placeholder="nama@email.com atau 0812..." required></div></div><div class="form-group"><label for="login-password">Kata Sandi</label><div class="input-wrap"><input id="login-password" name="password" type="password" placeholder="Masukkan kata sandi akun" required></div></div><div class="form-options"><label><input type="checkbox" name="remember"> Ingat saya di perangkat ini</label><a href="#">Lupa sandi?</a></div><button class="btn btn-primary form-button" type="submit">Masuk →</button></form>
        <div class="divider">ATAU MASUK DENGAN</div><div class="socials"><button class="social" type="button">🌈 &nbsp; Google</button><button class="social" type="button">♙ &nbsp; Akun Tamu</button></div><p class="auth-switch">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
    </section>
</div></main>
</body>
</html>