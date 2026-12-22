<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['kasir_id'])) {
    header('Location: pos.php');
    exit;
}

$error = '';
$success = '';
$nama_lengkap = '';
$email = '';
$no_telepon = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $no_telepon = trim($_POST['no_telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirmation = $_POST['password_confirmation'] ?? '';

    if ($nama_lengkap === '' || $email === '' || $password === '') {
        $error = 'Nama lengkap, email, dan kata sandi wajib diisi.';
    } elseif (strlen($nama_lengkap) > 100 || strlen($email) > 255 || strlen($no_telepon) > 20) {
        $error = 'Nama, email, atau nomor telepon melebihi batas karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Kata sandi minimal 8 karakter.';
    } elseif ($password !== $password_confirmation) {
        $error = 'Konfirmasi kata sandi tidak sesuai.';
    } else {
        try {
            $roleCheck = $koneksi->query("SELECT id_role FROM role_admin WHERE id_role = 'ROL03' LIMIT 1");
            if ($roleCheck->num_rows === 0) {
                $error = 'Role kasir (ROL03) belum tersedia pada tabel role_admin.';
            } else {
            $cek = $koneksi->prepare('SELECT id_kasir FROM kasir WHERE email = ? LIMIT 1');
            $cek->bind_param('s', $email);
            $cek->execute();
            $existing = $cek->get_result()->fetch_assoc();
            $cek->close();

            if ($existing) {
                $error = 'Email kasir sudah terdaftar.';
            } else {
                $idResult = $koneksi->query('SELECT COALESCE(MAX(id_kasir), 0) + 1 AS next_id FROM kasir');
                $id_kasir = (int) $idResult->fetch_assoc()['next_id'];
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                $simpan = $koneksi->prepare('INSERT INTO kasir (id_kasir, id_role, nama_lengkap, email, password_hash, no_telepon, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
                $id_role = 'ROL03';
                $simpan->bind_param('isssss', $id_kasir, $id_role, $nama_lengkap, $email, $password_hash, $no_telepon);
                $simpan->execute();
                $simpan->close();

                $success = 'Akun kasir berhasil dibuat. Silakan masuk.';
                $nama_lengkap = '';
                $email = '';
                $no_telepon = '';
            }
            }
        } catch (mysqli_sql_exception $exception) {
            $error = 'Registrasi belum dapat diproses. Periksa struktur tabel kasir dan role_admin pada database.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register Kasir | SIBROMO</title>
    <link rel="stylesheet" href="../assets/style.css?v=20260925">
    <style>
        .kasir-auth-body {
            background: linear-gradient(135deg, #f3e2d6 0%, #e9d5c1 35%, #f7f1eb 100%);
        }

        .kasir-auth-card {
            border-color: #e4c8b3;
            box-shadow: 0 28px 80px rgba(80, 46, 31, 0.16);
        }

        .kasir-auth-visual {
            background: linear-gradient(160deg, #431f16 0%, #2d150f 55%, #1a100d 100%);
        }

        .kasir-auth-visual .brand-mark {
            background-color: #d79a6b;
        }

        .kasir-feature-list {
            display: grid;
            gap: 12px;
            margin-top: 22px;
        }

        .kasir-feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: #f5d7c4;
        }

        .kasir-feature-item span {
            display: grid;
            place-items: center;
            width: 26px;
            height: 26px;
            border-radius: 8px;
            background: rgba(255,255,255,0.08);
            color: #f6d9b9;
            font-size: 13px;
        }

        .kasir-auth-form {
            background: #fffaf6;
        }

        .kasir-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 999px;
            padding: 7px 12px;
            background: #f5e2d4;
            color: #7a442d;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .kasir-auth-form h2 {
            margin-top: 16px;
            font-size: clamp(28px, 3vw, 37px);
        }

        .kasir-auth-form .auth-subtitle {
            color: #7d665d;
            font-size: 12px;
            line-height: 1.6;
        }

        .kasir-input {
            width: 100%;
            border: 1px solid #ead8ca;
            border-radius: 10px;
            background: #fff;
            color: #3a251b;
            padding: 14px 14px;
            font-size: 12px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .kasir-input:focus {
            border-color: #a6653d;
            box-shadow: 0 0 0 3px rgba(166, 101, 61, 0.12);
        }

        .kasir-button {
            width: 100%;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #6a3c2a 0%, #44261a 100%);
            color: #fff9f5;
            padding: 14px 18px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 14px 28px rgba(74, 48, 37, 0.18);
        }

        .kasir-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 8px 0 18px;
            color: #7b645c;
            font-size: 10px;
        }

        .kasir-options label {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .kasir-options input {
            accent-color: #6a3c2a;
        }

        .kasir-divider {
            margin: 24px 0 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #a58b7d;
            font-size: 10px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .kasir-divider::before,
        .kasir-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #ead8ca;
        }

        .kasir-meta {
            color: #8f766a;
            font-size: 11px;
        }

        .notice {
            margin-bottom: 12px;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 11px;
        }

        .notice.error {
            background: #fff0ec;
            color: #7a3b2d;
        }

        .notice.success {
            background: #edf9ee;
            color: #2c6b3d;
        }

        @media (max-width: 760px) {
            .kasir-auth-card {
                grid-template-columns: 1fr;
            }

            .kasir-auth-visual {
                min-height: 260px;
            }
        }
    </style>
</head>
<body class="admin-auth-body kasir-auth-body">
<main class="admin-auth-page kasir-auth-page">
    <section class="admin-auth-card kasir-auth-card">
        <div class="admin-auth-visual kasir-auth-visual">
            <a class="brand brand-light" href="../index.php">
                
                <span>SIBROMO<small>Cashier POS</small></span>
            </a>

            <div>
                <span class="eyebrow">Point of Sale</span>
                <h1>Buat akun kasir baru.</h1>
                <p>Daftarkan petugas kasir agar dapat masuk ke sistem POS SIBROMO.</p>

                <div class="kasir-feature-list">
                    <div class="kasir-feature-item"><span>✓</span> Akses POS cepat</div>
                    <div class="kasir-feature-item"><span>◌</span> Kelola transaksi harian</div>
                    <div class="kasir-feature-item"><span>▣</span> Data pelanggan & pembayaran rapi</div>
                </div>
            </div>

            <span class="admin-auth-note">Jatirangga, Bekasi · Registrasi kasir</span>
        </div>

        <div class="admin-auth-form kasir-auth-form">
            <a class="back-link" href="login.php">← Kembali ke login</a>
            <div class="kasir-badge">Cashier register</div>
            <h2>Daftar akun kasir</h2>
            <p class="auth-subtitle">Buat akun petugas kasir untuk membuka akses POS SIBROMO.</p>

            <?php if ($error !== ''): ?>
                <div class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="notice success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <div class="form-group">
                    <label for="kasir-nama">Nama lengkap</label>
                    <input class="kasir-input" id="kasir-nama" name="nama_lengkap" type="text" value="<?= htmlspecialchars($nama_lengkap, ENT_QUOTES, 'UTF-8') ?>" placeholder="Masukkan nama lengkap" required>
                </div>

                <div class="form-group">
                    <label for="kasir-email">Email</label>
                    <input class="kasir-input" id="kasir-email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="kasir@sibromo.com" required>
                </div>

                <div class="form-group">
                    <label for="kasir-telepon">Nomor telepon <span>(opsional)</span></label>
                    <input class="kasir-input" id="kasir-telepon" name="no_telepon" type="tel" value="<?= htmlspecialchars($no_telepon, ENT_QUOTES, 'UTF-8') ?>" maxlength="20" placeholder="08xxxxxxxxxx">
                </div>

                <div class="form-group">
                    <label for="kasir-password">Kata sandi</label>
                    <input class="kasir-input" id="kasir-password" name="password" type="password" placeholder="Minimal 8 karakter" minlength="8" required>
                </div>

                <div class="form-group">
                    <label for="kasir-password-confirm">Konfirmasi kata sandi</label>
                    <input class="kasir-input" id="kasir-password-confirm" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" minlength="8" required>
                </div>

                <div class="kasir-options">
                    <label><input type="checkbox" required> Saya menyetujui akses kasir</label>
                    <span>POS only</span>
                </div>

                <button class="kasir-button" type="submit">Daftar akun kasir <span>→</span></button>
            </form>

            <div class="kasir-divider">Sudah punya akun?</div>
            <p class="kasir-meta">Silakan masuk ke sistem kasir melalui <a href="login.php" style="color:#8d563c; font-weight:700;">halaman login</a>.</p>
        </div>
    </section>
</main>
</body>
</html>
