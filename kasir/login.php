<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['kasir_id'])) {
    header('Location: pos.php');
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
        try {
            $query = $koneksi->prepare("SELECT id_kasir, nama_lengkap, password_hash FROM kasir WHERE email = ? AND id_role = 'ROL03' AND is_active = 1 LIMIT 1");
            $query->bind_param('s', $email);
            $query->execute();
            $kasir = $query->get_result()->fetch_assoc();
            $query->close();

            if (!$kasir || !password_verify($password, $kasir['password_hash'])) {
                $error = 'Email atau kata sandi kasir salah.';
            } else {
                session_regenerate_id(true);
                $_SESSION['kasir_id'] = $kasir['id_kasir'];
                $_SESSION['kasir_nama'] = $kasir['nama_lengkap'];
                header('Location: pos.php');
                exit;
            }
        } catch (mysqli_sql_exception $exception) {
            $error = 'Login kasir belum dapat diproses. Periksa struktur tabel kasir pada database.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Kasir | SIBROMO</title>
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

        .kasir-button:hover {
            filter: brightness(1.02);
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
                <h1>Kasir cepat, aman, dan rapi.</h1>
                <p>Kelola transaksi, pelanggan, dan pembayaran hanya dalam satu layar.</p>

                <div class="kasir-feature-list">
                    <div class="kasir-feature-item"><span>✓</span> Transaksi cepat</div>
                    <div class="kasir-feature-item"><span>◌</span> Data pelanggan terpantau</div>
                    <div class="kasir-feature-item"><span>▣</span> Struk dan pembayaran rapi</div>
                </div>
            </div>

            <span class="admin-auth-note">Jatirangga, Bekasi · Operasional kasir harian</span>
        </div>

        <div class="admin-auth-form kasir-auth-form">
            <a class="back-link" href="../index.php">← Kembali ke website</a>
            <div class="kasir-badge">Cashier access</div>
            <h2>Masuk ke kasir</h2>
            <p class="auth-subtitle">Gunakan akun kasir yang terdaftar untuk membuka sistem POS SIBROMO.</p>

            <?php if ($error !== ''): ?>
                <div class="notice"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <div class="form-group">
                    <label for="kasir-email">Email kasir</label>
                    <input class="kasir-input" id="kasir-email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="kasir@sibromo.com" autocomplete="username" required>
                </div>

                <div class="form-group">
                    <label for="kasir-password">Kata sandi</label>
                    <input class="kasir-input" id="kasir-password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                </div>

                <div class="kasir-options">
                    <label><input type="checkbox" name="remember"> Ingat saya</label>
                    <span>Mode POS</span>
                </div>

                <button class="kasir-button" type="submit">Masuk ke kasir <span>→</span></button>
            </form>

            <div class="kasir-divider">Info</div>
            <p class="kasir-meta">Akun kasir tidak sama dengan akun admin pelanggan. Gunakan kredensial kasir yang sudah dibuat di database.</p>
        </div>
    </section>
</main>
</body>
</html>
