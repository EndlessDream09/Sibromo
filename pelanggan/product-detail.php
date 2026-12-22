<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';
$customer_profile = pelanggan_profil($koneksi);
$landing_preview = ($_GET['source'] ?? '') === 'landing';
$order_entry_url = $customer_profile ? 'beranda.php#menu' : 'login.php';
$cart_storage_key = $customer_profile
    ? 'sibromo_cart_' . $customer_profile['id_pelanggan']
    : 'sibromo_cart_guest_' . session_id();

$product_id = trim($_GET['id'] ?? '');

if ($product_id === '') {
    header('Location: beranda.php');
    exit;
}

$stmt = $koneksi->prepare("
    SELECT 
        p.id_produk,
        p.nama_produk,
        p.deskripsi,
        p.harga_aktif,
        p.stok_terkini,
        p.id_kategori,
        c.nama_kategori,
        (
            SELECT g.url_gambar
            FROM gambar_produk g
            WHERE g.id_produk = p.id_produk
            ORDER BY g.is_utama DESC
            LIMIT 1
        ) AS gambar
    FROM produk p
    INNER JOIN kategori_produk c
        ON c.id_kategori = p.id_kategori
    WHERE p.id_produk = ?
    AND p.is_deleted = 0
    LIMIT 1
");

$stmt->bind_param('s', $product_id);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$product) {
    header('Location: beranda.php');
    exit;
}

$nama_produk = htmlspecialchars(
    $product['nama_produk'],
    ENT_QUOTES,
    'UTF-8'
);

$deskripsi = htmlspecialchars(
    $product['deskripsi'] ?: 'Racikan pilihan SIBROMO dengan bahan berkualitas.',
    ENT_QUOTES,
    'UTF-8'
);

$kategori = htmlspecialchars(
    $product['nama_kategori'],
    ENT_QUOTES,
    'UTF-8'
);

$gambar_url = $product['gambar'] ?? '';
if (strpos($gambar_url, 'assets/') === 0) {
    $gambar_url = '../' . $gambar_url;
}
$gambar = htmlspecialchars(
    $gambar_url,
    ENT_QUOTES,
    'UTF-8'
);

$harga = (float) $product['harga_aktif'];
$stok = (int) $product['stok_terkini'];

$harga_format = 'Rp ' . number_format(
    $harga,
    0,
    ',',
    '.'
);
?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, viewport-fit=cover">

    <meta
        name="theme-color"
        content="#3b2015">

    <title><?= $nama_produk ?> | SIBROMO</title>
    <link rel="stylesheet" href="../assets/style.css?v=20260929">

    <style>

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            color: #3b2015;
            background:
                radial-gradient(
                    circle at 5% 5%,
                    rgba(131, 82, 51, .09),
                    transparent 27%
                ),
                radial-gradient(
                    circle at 95% 95%,
                    rgba(190, 143, 101, .12),
                    transparent 30%
                ),
                #f7f1e8;
        }

        a {
            text-decoration: none;
        }

        button {
            font-family: inherit;
            cursor: pointer;
        }

        .product-page {
            min-height: 100vh;
            padding: 35px 25px 50px;
        }

        .product-wrapper {
            width: min(980px, 100%);
            margin: 0 auto;
        }

        .top-navigation {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #80695a;
            font-size: 13px;
            font-weight: 700;
            transition: .2s ease;
        }

        .back-link:hover {
            color: #3b2015;
            transform: translateX(-3px);
        }

        .mini-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #4a291a;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: .12em;
        }

        .mini-brand-icon {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #4a2819;
            color: #f7dfc7;
            font-size: 14px;
        }

        .product-nav-right { display: flex; align-items: center; gap: 12px; }
        .product-account { display: grid; width: 34px; height: 34px; place-items: center; overflow: hidden; border-radius: 50%; background: #4a2819; color: #fff; }

        .product-card {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(74, 40, 25, .08);
            border-radius: 30px;
            background: #fffdf9;
            box-shadow:
                0 25px 70px rgba(59, 32, 21, .12);
        }

        .product-card::before {
            content: "";
            position: absolute;
            width: 380px;
            height: 380px;
            top: -240px;
            right: -150px;
            border-radius: 50%;
            background: rgba(210, 164, 127, .10);
            pointer-events: none;
        }

        .product-card::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            bottom: -200px;
            left: -150px;
            border-radius: 50%;
            background: rgba(91, 50, 31, .05);
            pointer-events: none;
        }

        .product-main {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: 48% 52%;
            gap: 42px;
            padding: 35px;
        }

        .product-visual {
            min-width: 0;
        }

        .image-container {
            position: relative;
            width: 100%;
            height: 520px;
            overflow: hidden;
            border-radius: 25px;
            background:
                radial-gradient(
                    circle at 50% 38%,
                    #efd2b4 0%,
                    #dfb38f 48%,
                    #ca946d 100%
                );
            box-shadow:
                inset 0 0 0 1px rgba(75, 43, 27, .05);
        }

        .image-container::before {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            top: -125px;
            right: -100px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .15);
        }

        .image-container::after {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            bottom: -150px;
            left: -100px;
            border-radius: 50%;
            background: rgba(91, 50, 31, .08);
        }

        .product-image {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 100%;
            display: block;
            object-fit: contain;
            padding: 35px;
            transition:
                transform .6s cubic-bezier(.2, .7, .2, 1);
        }

        @media (hover: hover) and (pointer: fine) {
            .image-container:hover .product-image {
                transform: scale(1.07) translateY(-6px);
            }
        }

        .image-placeholder {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 100%;
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 80px;
        }

        .image-placeholder .sibromo-icon {
            width: 64px;
            height: 64px;
        }

        .image-badge {
            position: absolute;
            z-index: 5;
            top: 18px;
            left: 18px;
            padding: 9px 13px;
            border-radius: 20px;
            background: rgba(255, 253, 249, .92);
            color: #71452e;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .06em;
            box-shadow: 0 5px 15px rgba(50, 25, 15, .08);
            -webkit-backdrop-filter: blur(8px);
            backdrop-filter: blur(8px);
        }

        .stock-badge {
            position: absolute;
            z-index: 5;
            top: 18px;
            right: 18px;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 9px 13px;
            border-radius: 20px;
            background: rgba(255, 253, 249, .92);
            color: #557451;
            font-size: 10px;
            font-weight: 800;
            box-shadow: 0 5px 15px rgba(50, 25, 15, .08);
            -webkit-backdrop-filter: blur(8px);
            backdrop-filter: blur(8px);
        }

        .stock-badge.empty {
            color: #9c5e5e;
        }

        .stock-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #67915e;
        }

        .stock-badge.empty .stock-dot {
            background: #a96666;
        }

        .image-caption {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 11px;
            color: #a18979;
            font-size: 10px;
        }

        .image-caption span {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: #c8aa93;
        }

        .product-information {
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
            padding: 15px 5px;
        }

        .product-meta {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 13px;
        }

        .product-meta span {
            color: #9b7d68;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .09em;
            text-transform: uppercase;
        }

        .product-meta i {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: #c6a58d;
        }

        .product-title {
            margin: 0;
            color: #3c2115;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(40px, 5vw, 58px);
            line-height: .98;
            letter-spacing: -.05em;
        }

        .product-description {
            margin: 20px 0 0;
            color: #897364;
            font-size: 14px;
            line-height: 1.85;
        }

        .price-section {
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #eee1d6;
        }

        .price-label {
            display: block;
            margin-bottom: 7px;
            color: #a08775;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .1em;
        }

        .price {
            color: #422417;
            font-size: 30px;
            font-weight: 900;
            letter-spacing: -.04em;
        }

        .stock-text {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            color: #6e8067;
            font-size: 11px;
        }

        .stock-text.empty {
            color: #9d6262;
        }

        .stock-text::before {
            content: "";
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #71936a;
        }

        .stock-text.empty::before {
            background: #a96a6a;
        }

        .purchase-box {
            margin-top: 25px;
            padding: 18px;
            border: 1px solid #eadcd0;
            border-radius: 20px;
            background: #faf5ef;
        }

        .purchase-title {
            margin-bottom: 11px;
            color: #6f5747;
            font-size: 11px;
            font-weight: 800;
        }

        .order-note {
            margin-bottom: 12px;
        }

        .order-note-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 8px;
            color: #6f5747;
            font-size: 11px;
            font-weight: 800;
        }

        .order-note-label span {
            color: #a18979;
            font-size: 9px;
            font-weight: 600;
        }

        .order-note-input {
            width: 100%;
            min-height: 82px;
            resize: vertical;
            padding: 12px 13px;
            border: 1px solid #eadcd0;
            border-radius: 14px;
            outline: none;
            background: #fff;
            color: #4a2819;
            font: inherit;
            font-size: 11px;
            line-height: 1.6;
            transition: .2s ease;
        }

        .order-note-input::placeholder {
            color: #b5a396;
        }

        .order-note-input:focus {
            border-color: #b99172;
            box-shadow: 0 0 0 3px rgba(185, 145, 114, .12);
        }

        .quantity-control {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
            padding: 6px;
            border: 1px solid #eadcd0;
            border-radius: 15px;
            background: #fff;
        }

        .quantity-label {
            padding-left: 7px;
            color: #6f5747;
            font-size: 11px;
            font-weight: 800;
        }

        .quantity-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .quantity-button {
            width: 38px;
            height: 38px;
            border: 0;
            border-radius: 11px;
            background: #f1e6dc;
            color: #4a2819;
            font-size: 20px;
            font-weight: 800;
            line-height: 1;
            transition:
                .2s ease;
        }

        .quantity-button:hover:not(:disabled) {
            background: #e4d2c2;
            transform: translateY(-1px);
        }

        .quantity-button:active:not(:disabled) {
            transform: translateY(0);
        }

        .quantity-button:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .quantity-value {
            min-width: 34px;
            text-align: center;
            color: #422417;
            font-size: 15px;
            font-weight: 900;
        }

        .add-button {
            width: 100%;
            min-height: 54px;
            border: 0;
            border-radius: 15px;
            background: #4a2819;
            color: #fff;
            font-size: 13px;
            font-weight: 800;
            box-shadow:
                0 10px 25px rgba(74, 40, 25, .18);
            transition:
                transform .2s ease,
                background .2s ease,
                box-shadow .2s ease;
        }

        .add-button:hover:not(:disabled) {
            background: #2f180f;
            transform: translateY(-2px);
            box-shadow:
                0 14px 30px rgba(74, 40, 25, .24);
        }

        .add-button:active:not(:disabled) {
            transform: translateY(0);
        }

        .add-button.success {
            background: #557650;
        }

        .add-button:disabled {
            background: #d4c8be;
            color: #94877d;
            cursor: not-allowed;
            box-shadow: none;
        }

        .product-features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 11px;
        }

        .feature {
            padding: 13px 10px;
            border: 1px solid #eee2d7;
            border-radius: 14px;
            background: #fff;
            text-align: center;
        }

        .feature-icon {
            display: block;
            margin-bottom: 5px;
            color: #73452e;
            font-size: 16px;
        }

        .feature strong {
            display: block;
            color: #5b3827;
            font-size: 10px;
        }

        .feature span {
            display: block;
            margin-top: 3px;
            color: #9a8474;
            font-size: 8px;
            line-height: 1.4;
        }

        .product-footer {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 18px 35px;
            border-top: 1px solid #eee2d7;
            background: #fcf8f2;
        }

        .footer-note {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #8e7767;
            font-size: 10px;
        }

        .footer-note strong {
            color: #5b3827;
        }

        .footer-link {
            color: #70442e;
            font-size: 10px;
            font-weight: 800;
        }

        .cart-toast {
            position: fixed;
            right: 25px;
            bottom: 25px;
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 11px;
            max-width: calc(100% - 50px);
            padding: 13px 17px;
            border-radius: 15px;
            background: #3b2015;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 15px 35px rgba(0, 0, 0, .18);
            opacity: 0;
            pointer-events: none;
            transform: translateY(15px);
            transition: .25s ease;
        }

        .cart-toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .toast-check {
            width: 25px;
            height: 25px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            background: #5d7c56;
        }

        @media (max-width: 850px) {

            .product-page {
                padding: 25px 18px 40px;
            }

            .product-main {
                grid-template-columns: 1fr;
                gap: 25px;
                padding: 25px;
            }

            .image-container {
                height: 450px;
            }

            .product-information {
                padding: 5px;
            }

            .product-title {
                font-size: 46px;
            }

        }

        @media (max-width: 600px) {

            .product-page {
                padding: 0 0 30px;
            }

            .top-navigation {
                padding: 18px;
                margin-bottom: 0;
            }

            .mini-brand {
                font-size: 10px;
            }

            .mini-brand-icon {
                width: 29px;
                height: 29px;
            }

            .product-card {
                border-radius: 0 0 28px 28px;
                border-left: 0;
                border-right: 0;
                box-shadow: 0 15px 45px rgba(59, 32, 21, .09);
            }

            .product-main {
                display: block;
                padding: 15px 17px 25px;
            }

            .image-container {
                height: 340px;
                border-radius: 22px;
            }

            .product-image {
                padding: 25px;
            }

            .product-information {
                padding: 25px 3px 5px;
            }

            .product-title {
                font-size: 38px;
            }

            .product-description {
                margin-top: 15px;
                font-size: 12px;
                line-height: 1.75;
            }

            .price-section {
                margin-top: 24px;
                padding-top: 21px;
            }

            .price {
                font-size: 27px;
            }

            .purchase-box {
                margin-top: 20px;
                padding: 15px;
            }

            .quantity-control {
                padding: 5px;
            }

            .quantity-button {
                width: 36px;
                height: 36px;
            }

            .product-features {
                grid-template-columns: 1fr;
            }

            .feature {
                display: grid;
                grid-template-columns: 34px 1fr;
                grid-template-rows: auto auto;
                column-gap: 7px;
                text-align: left;
                align-items: center;
            }

            .feature-icon {
                grid-row: span 2;
                margin: 0;
                text-align: center;
            }

            .product-footer {
                display: block;
                padding: 17px 20px;
            }

            .footer-note {
                margin-bottom: 8px;
            }

            .cart-toast {
                right: 15px;
                bottom: 15px;
                max-width: calc(100% - 30px);
            }

        }

    </style>

</head>

<body data-cart-storage-key="<?= htmlspecialchars($cart_storage_key, ENT_QUOTES, 'UTF-8') ?>">
<?php $customer_nav_active = ''; require __DIR__ . '/navbar.php'; ?>

<main class="product-page">

    <div class="product-wrapper">

        <div class="top-navigation">

            <a
                class="back-link"
                href="beranda.php">
                ← Kembali ke menu
            </a>

            <div class="product-nav-right">
                <a
                    class="mini-brand"
                    href="beranda.php">

                <span class="mini-brand-icon">
                    ☕
                </span>

                SIBROMO

                </a>
                <?= pelanggan_avatar($customer_profile, 'product-account') ?>
            </div>

        </div>

        <section class="product-card">

            <div class="product-main">

                <div class="product-visual">

                    <div class="image-container">

                        <span class="image-badge">
                            <?= $kategori ?>
                        </span>

                        <span
                            class="stock-badge <?= $stok <= 0 ? 'empty' : '' ?>">

                            <i class="stock-dot"></i>

                            <?= $stok > 0 ? 'Tersedia' : 'Habis' ?>

                        </span>

                        <?php if ($gambar): ?>

                            <img
                                class="product-image"
                                src="<?= $gambar ?>"
                                alt="<?= $nama_produk ?>"
                                onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                            <div class="image-placeholder" aria-hidden="true" hidden>
                                <?= sibromo_icon('coffee') ?>
                            </div>

                        <?php else: ?>

                            <div class="image-placeholder">
                                <?= sibromo_icon('coffee') ?>
                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="image-caption">

                        <span></span>

                        Racikan khas SIBROMO

                        <span></span>

                    </div>

                </div>

                <div class="product-information">

                    <div class="product-meta">

                        <span>
                            <?= $kategori ?>
                        </span>

                        <i></i>

                        <span>
                            SIBROMO
                        </span>

                    </div>

                    <h1 class="product-title">
                        <?= $nama_produk ?>
                    </h1>

                    <p class="product-description">
                        <?= $deskripsi ?>
                    </p>

                    <div class="price-section">

                        <span class="price-label">
                            Harga Produk
                        </span>

                        <div class="price">
                            <?= $harga_format ?>
                        </div>

                        <span
                            class="stock-text <?= $stok <= 0 ? 'empty' : '' ?>">

                            <?php if ($stok > 0): ?>

                                Tersedia <?= $stok ?> pcs

                            <?php else: ?>

                                Produk sedang habis

                            <?php endif; ?>

                        </span>

                    </div>

                    <div class="purchase-box">

                        <?php if ($landing_preview): ?>
                            <div class="purchase-title">Detail menu</div>
                            <p class="purchase-readonly-note">Halaman landing hanya untuk melihat menu dan detail produk.</p>
                            <a class="add-button" href="<?= htmlspecialchars($order_entry_url, ENT_QUOTES, 'UTF-8') ?>">
                                <?= $customer_profile ? 'Buka menu pelanggan' : 'Masuk untuk memesan' ?>
                            </a>
                        <?php else: ?>
                            <div class="purchase-title">
                                Siap menikmati menu ini?
                            </div>

                            <?php if ($stok > 0): ?>

                            <div class="order-note">

                                <label
                                    class="order-note-label"
                                    for="order-note-input">
                                    Catatan Pesanan
                                    <span><span id="order-note-count">0</span>/250</span>
                                </label>

                                <textarea
                                    class="order-note-input"
                                    id="order-note-input"
                                    maxlength="250"
                                    placeholder="Contoh: tidak terlalu manis, tanpa es, pisahkan saus, dll."></textarea>

                            </div>

                            <div class="quantity-control">

                                <span class="quantity-label">
                                    Jumlah Pesanan
                                </span>

                                <div class="quantity-actions">

                                    <button
                                        class="quantity-button"
                                        id="quantity-minus"
                                        type="button">
                                        −
                                    </button>

                                    <span
                                        class="quantity-value"
                                        id="quantity-value">
                                        1
                                    </span>

                                    <button
                                        class="quantity-button"
                                        id="quantity-plus"
                                        type="button">
                                        +
                                    </button>

                                </div>

                            </div>

                            <?php endif; ?>

                            <button
                                class="add-button"
                                id="add-to-cart"
                                type="button"
                                <?= $stok <= 0 ? 'disabled' : '' ?>>

                            <?= $stok > 0
                                ? '＋ Tambah ke Keranjang'
                                : 'Stok Produk Habis'
                            ?>

                            </button>
                        <?php endif; ?>

                    </div>

                    <div class="product-features">

                        <div class="feature">

                            <span class="feature-icon">
                                ☕
                            </span>

                            <strong>
                                Fresh
                            </strong>

                            <span>
                                Bahan pilihan
                            </span>

                        </div>

                        <div class="feature">

                            <span class="feature-icon">
                                ✓
                            </span>

                            <strong>
                                Berkualitas
                            </strong>

                            <span>
                                Racikan khas
                            </span>

                        </div>

                        <div class="feature">

                            <span class="feature-icon">
                                ♡
                            </span>

                            <strong>
                                Favorit
                            </strong>

                            <span>
                                Untuk harimu
                            </span>

                        </div>

                    </div>

                </div>

            </div>

            <div class="product-footer">

                <div class="footer-note">

                    <strong>SIBROMO</strong>

                    <span>·</span>

                    Kedai spesialis kopi Jatirangga

                </div>

                <a
                    class="footer-link"
                    href="beranda.php#menu">
                    Lihat menu lainnya →
                </a>

            </div>

        </section>

    </div>

</main>

<div
    class="cart-toast"
    id="cart-toast">

    <span class="toast-check">
        ✓
    </span>

    <span id="toast-message">
        Produk ditambahkan ke keranjang
    </span>

</div>

<script>

(function () {

    const button = document.getElementById('add-to-cart');
    const toast = document.getElementById('cart-toast');
    const toastMessage = document.getElementById('toast-message');
    const minusButton = document.getElementById('quantity-minus');
    const plusButton = document.getElementById('quantity-plus');
    const quantityValue = document.getElementById('quantity-value');
    const noteInput = document.getElementById('order-note-input');
    const noteCount = document.getElementById('order-note-count');
    const cartStorageKey = document.body.dataset.cartStorageKey;

    if (!button || button.disabled) {
        return;
    }

    const product = {
        id: <?= json_encode($product['id_produk']) ?>,
        name: <?= json_encode($product['nama_produk']) ?>,
        price: <?= json_encode($harga) ?>,
        stock: <?= json_encode($stok) ?>
    };

    let quantity = 1;

    function normalizeCart(rawCart) {
        if (Array.isArray(rawCart)) {
            return rawCart.map(function (item) {
                return {
                    id: String(item.id || ''),
                    name: String(item.name || ''),
                    price: Number(item.price || 0),
                    qty: Number(item.qty || 0),
                    note: String(item.note || '').trim()
                };
            }).filter(function (item) {
                return item.id && item.qty > 0;
            });
        }

        if (rawCart && typeof rawCart === 'object') {
            return Object.keys(rawCart).map(function (key) {
                const item = rawCart[key] || {};
                return {
                    id: String(item.id || key),
                    name: String(item.name || ''),
                    price: Number(item.price || 0),
                    qty: Number(item.qty || 0),
                    note: String(item.note || '').trim()
                };
            }).filter(function (item) {
                return item.id && item.qty > 0;
            });
        }

        return [];
    }

    function getCart() {
        try {
            const stored = localStorage.getItem(cartStorageKey);
            return normalizeCart(stored ? JSON.parse(stored) : []);
        } catch (error) {
            return [];
        }
    }

    function saveCart(cart) {
        try { localStorage.setItem(cartStorageKey, JSON.stringify(cart)); } catch (error) { return false; }
        return true;
    }

    function getProductQuantityInCart(cart) {
        return cart.reduce(function (total, item) {
            return item.id === product.id
                ? total + Number(item.qty || 0)
                : total;
        }, 0);
    }

    function getNote() {
        return noteInput
            ? noteInput.value.trim().replace(/\s+/g, ' ')
            : '';
    }

    function updateNoteCounter() {
        if (!noteInput || !noteCount) {
            return;
        }

        noteCount.textContent = noteInput.value.length;
    }

    function updateQuantityDisplay() {
        if (!quantityValue) {
            return;
        }

        quantityValue.textContent = quantity;

        if (minusButton) {
            minusButton.disabled = quantity <= 1;
        }

        if (plusButton) {
            const cart = getCart();
            const currentCartQty = getProductQuantityInCart(cart);
            plusButton.disabled = quantity >= product.stock - currentCartQty;
        }
    }

    function showToast(message) {
        if (!toast || !toastMessage) {
            return;
        }

        toastMessage.textContent = message;
        toast.classList.add('show');

        setTimeout(function () {
            toast.classList.remove('show');
        }, 2400);
    }

    updateNoteCounter();
    updateQuantityDisplay();

    if (noteInput) {
        noteInput.addEventListener('input', updateNoteCounter);
    }

    if (minusButton) {
        minusButton.addEventListener('click', function () {
            if (quantity > 1) {
                quantity--;
                updateQuantityDisplay();
            }
        });
    }

    if (plusButton) {
        plusButton.addEventListener('click', function () {
            const cart = getCart();
            const currentCartQty = getProductQuantityInCart(cart);
            const maximumCanAdd = product.stock - currentCartQty;

            if (maximumCanAdd <= 0) {
                showToast('Stok produk sudah ada di keranjang');
                return;
            }

            if (quantity >= maximumCanAdd) {
                showToast('Jumlah maksimal yang dapat ditambahkan adalah ' + maximumCanAdd);
                return;
            }

            quantity++;
            updateQuantityDisplay();
        });
    }

    button.addEventListener('click', function () {
        const cart = getCart();
        const note = getNote();
        const currentCartQty = getProductQuantityInCart(cart);
        const newTotalProductQty = currentCartQty + quantity;

        if (newTotalProductQty > product.stock) {
            showToast('Jumlah pesanan melebihi stok tersedia');
            return;
        }

        const existingIndex = cart.findIndex(function (item) {
            return item.id === product.id &&
                String(item.note || '').trim() === note;
        });

        if (existingIndex >= 0) {
            cart[existingIndex].qty = Number(cart[existingIndex].qty || 0) + quantity;
            cart[existingIndex].price = Number(product.price);
            cart[existingIndex].name = product.name;
        } else {
            cart.push({
                id: product.id,
                name: product.name,
                price: Number(product.price),
                qty: quantity,
                note: note
            });
        }

        saveCart(cart);

        button.classList.add('success');
        button.textContent = '✓ Berhasil Ditambahkan';

        if (note) {
            showToast(quantity + ' × ' + product.name + ' dengan catatan ditambahkan');
        } else {
            showToast(quantity + ' × ' + product.name + ' ditambahkan ke keranjang');
        }

        quantity = 1;

        if (noteInput) {
            noteInput.value = '';
        }

        updateNoteCounter();
        updateQuantityDisplay();

        setTimeout(function () {
            button.classList.remove('success');
            button.textContent = '＋ Tambah ke Keranjang';
        }, 1500);
    });

})();

</script>

<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>

</html>