<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';

if (!isset($_SESSION['pelanggan_id'])) {
    header('Location: login.php');
    exit;
}

$customer_profile = pelanggan_profil($koneksi);
if (!$customer_profile) {
    unset($_SESSION['pelanggan_id'], $_SESSION['pelanggan_nama']);
    session_regenerate_id(true);
    header('Location: login.php');
    exit;
}

$nama_pelanggan = $customer_profile['nama_lengkap'];
$cart_storage_key = 'sibromo_cart_' . $customer_profile['id_pelanggan'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3b2015">
    <title>Keranjang | SIBROMO</title>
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
                radial-gradient(circle at 10% 10%, rgba(111, 67, 43, .08), transparent 28%),
                radial-gradient(circle at 90% 90%, rgba(184, 137, 96, .12), transparent 30%),
                #f7f1e8;
        }

        button,
        a {
            font-family: inherit;
        }

        button {
            cursor: pointer;
        }

        .cart-page {
            min-height: 100vh;
            padding: 30px;
        }

        .cart-wrapper {
            width: min(1180px, 100%);
            min-height: 700px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 38% 62%;
            overflow: hidden;
            border: 1px solid rgba(76, 42, 25, .08);
            border-radius: 28px;
            background: #fffdf9;
            box-shadow: 0 25px 70px rgba(60, 34, 21, .13);
        }

        .cart-showcase {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 700px;
            padding: 42px;
            overflow: hidden;
            color: #fff;
            background:
                linear-gradient(145deg, rgba(54, 28, 17, .98), rgba(91, 49, 29, .96));
        }

        .cart-showcase::before {
            content: "";
            position: absolute;
            width: 330px;
            height: 330px;
            right: -150px;
            top: -130px;
            border-radius: 50%;
            background: rgba(246, 219, 194, .11);
        }

        .cart-showcase::after {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            left: -130px;
            bottom: -120px;
            border-radius: 50%;
            background: rgba(246, 219, 194, .08);
        }

        .brand {
            position: relative;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            width: fit-content;
            color: #fff;
            text-decoration: none;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            color: #422518;
            background: #f4dcc4;
            font-size: 19px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .12);
        }

        .brand-name {
            display: block;
            font-size: 19px;
            font-weight: 800;
            letter-spacing: .09em;
        }

        .brand-location {
            display: block;
            margin-top: 4px;
            color: #d8bca7;
            font-size: 10px;
            letter-spacing: .05em;
        }

        .showcase-content {
            position: relative;
            z-index: 2;
            max-width: 360px;
            margin: auto 0;
        }

        .showcase-eyebrow {
            display: inline-block;
            margin-bottom: 16px;
            color: #dca978;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .15em;
            text-transform: uppercase;
        }

        .showcase-content h1 {
            margin: 0 0 18px;
            color: #fffaf5;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(38px, 4vw, 56px);
            line-height: 1;
            letter-spacing: -.045em;
        }

        .showcase-content p {
            max-width: 320px;
            margin: 0;
            color: #d9c4b4;
            font-size: 14px;
            line-height: 1.8;
        }

        .showcase-highlight {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 14px;
            margin-top: 25px;
            padding: 15px;
            border: 1px solid rgba(255, 255, 255, .1);
            border-radius: 16px;
            background: rgba(255, 255, 255, .055);
            -webkit-backdrop-filter: blur(8px);
            backdrop-filter: blur(8px);
        }

        .highlight-icon {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 13px;
            background: #f1d4b6;
            color: #422518;
            font-size: 20px;
        }

        .showcase-highlight strong {
            display: block;
            margin-bottom: 4px;
            color: #fff;
            font-size: 12px;
        }

        .showcase-highlight span {
            color: #cbb3a1;
            font-size: 11px;
        }

        .showcase-footer {
            position: relative;
            z-index: 2;
            margin: 0;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, .13);
            color: #cdb5a4;
            font-size: 11px;
            line-height: 1.7;
        }

        .showcase-footer strong {
            display: block;
            margin-top: 5px;
            color: #efd8c2;
            font-size: 10px;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .cart-content {
            padding: 45px 50px;
            background: #fffdf9;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 30px;
            color: #80695a;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: .2s ease;
        }

        .back-link:hover {
            color: #3b2015;
            transform: translateX(-3px);
        }

        .cart-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 8px;
        }

        .cart-heading h2 {
            margin: 0;
            color: #3b2015;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(32px, 4vw, 44px);
            line-height: 1.05;
            letter-spacing: -.04em;
        }

        .cart-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 70px;
            height: 32px;
            padding: 0 12px;
            border-radius: 20px;
            color: #74472f;
            background: #f4e4d3;
            font-size: 11px;
            font-weight: 800;
        }

        .cart-subtitle {
            margin: 10px 0 28px;
            color: #927d6e;
            font-size: 13px;
            line-height: 1.6;
        }

        .cart-avatar {
            display: inline-grid;
            width: 34px;
            height: 34px;
            margin-left: 7px;
            vertical-align: middle;
            place-items: center;
            overflow: hidden;
            border-radius: 50%;
            background: #4a2819;
            color: #fff;
            font-size: 13px;
        }

        .cart-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .cart-item {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            grid-template-areas:
                "info controls"
                "price controls";
            align-items: center;
            gap: 7px 20px;
            padding: 19px 20px 19px 24px;
            border: 1px solid #eee0d4;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 5px 18px rgba(69, 40, 24, .045);
            transition: .2s ease;
        }

        .cart-item::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            border-radius: 18px 0 0 18px;
            background: #5b321f;
        }

        .cart-item:hover {
            transform: translateY(-2px);
            border-color: #dec4ae;
            box-shadow: 0 12px 30px rgba(69, 40, 24, .09);
        }

        .item-info {
            grid-area: info;
            min-width: 0;
        }

        .item-name {
            margin: 0;
            color: #402518;
            font-size: 15px;
            font-weight: 800;
            line-height: 1.4;
        }

        .item-label {
            display: inline-block;
            margin-top: 6px;
            color: #a08069;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .item-note {
            margin-top: 10px;
            padding: 10px 12px;
            border-left: 3px solid #b9835c;
            border-radius: 0 10px 10px 0;
            background: #faf5ef;
            color: #765744;
            font-size: 12px;
            line-height: 1.55;
            word-break: break-word;
        }

        .item-note-title {
            display: block;
            margin-bottom: 3px;
            color: #5a3523;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .item-price {
            grid-area: price;
            margin: 0;
            color: #8b7362;
            font-size: 13px;
        }

        .quantity-controls {
            grid-area: controls;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px;
            border: 1px solid #eadbce;
            border-radius: 14px;
            background: #faf5ef;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            padding: 0;
            border: 0;
            border-radius: 10px;
            background: #fff;
            color: #4a291a;
            font-size: 17px;
            font-weight: 700;
            box-shadow: 0 2px 5px rgba(60, 35, 20, .06);
            transition: .2s ease;
        }

        .qty-btn:hover {
            background: #4a291a;
            color: #fff;
        }

        .qty-value {
            min-width: 28px;
            text-align: center;
            color: #3f2417;
            font-size: 13px;
            font-weight: 800;
        }

        .cart-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-top: 18px;
            padding: 20px 22px;
            border-radius: 18px;
            background: #3b2015;
            color: #fff;
            box-shadow: 0 12px 30px rgba(59, 32, 21, .15);
        }

        .summary-label {
            color: #d6bba8;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .1em;
        }

        .summary-total {
            margin-top: 5px;
            color: #fff;
            font-size: 22px;
            font-weight: 800;
        }

        .summary-items {
            color: #d6bba8;
            font-size: 11px;
            text-align: right;
        }

        .empty-cart {
            padding: 45px 25px;
            border: 1px dashed #dfcbb9;
            border-radius: 20px;
            text-align: center;
            background: #faf5ef;
        }

        .empty-icon {
            width: 62px;
            height: 62px;
            display: grid;
            place-items: center;
            margin: 0 auto 16px;
            border-radius: 20px;
            background: #ead6c2;
            color: #583321;
            font-size: 25px;
        }

        .empty-cart h3 {
            margin: 0 0 7px;
            color: #4a2b1b;
            font-family: Georgia, serif;
            font-size: 23px;
        }

        .empty-cart p {
            margin: 0 0 20px;
            color: #907b6c;
            font-size: 13px;
            line-height: 1.6;
        }

        .empty-cart a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 20px;
            border-radius: 13px;
            color: #fff;
            background: #4a2819;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
        }

        .cart-actions {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 10px;
            margin-top: 20px;
        }

        .action-btn {
            min-height: 52px;
            border: 0;
            border-radius: 15px;
            font-size: 13px;
            font-weight: 800;
            transition: .2s ease;
        }

        .reset-btn {
            color: #6d4632;
            background: #f3e6da;
            border: 1px solid #e5d2c2;
        }

        .reset-btn:hover {
            background: #ead5c4;
            transform: translateY(-2px);
        }

        .checkout-btn {
            color: #fff;
            background: #4a2819;
            box-shadow: 0 10px 25px rgba(74, 40, 25, .18);
        }

        .checkout-btn:hover:not(:disabled) {
            background: #2f180f;
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(74, 40, 25, .23);
        }

        .checkout-btn:disabled,
        .reset-btn:disabled {
            opacity: .5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .reset-confirm {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(35, 20, 13, .55);
            -webkit-backdrop-filter: blur(6px);
            backdrop-filter: blur(6px);
        }

        .reset-confirm.show {
            display: flex;
        }

        .confirm-box {
            width: min(390px, 100%);
            padding: 28px;
            border-radius: 24px;
            background: #fffdf9;
            box-shadow: 0 25px 70px rgba(0, 0, 0, .2);
            text-align: center;
            animation: modalIn .2s ease;
        }

        @keyframes modalIn {
            from {
                opacity: 0;
                transform: translateY(12px) scale(.97);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .confirm-icon {
            width: 56px;
            height: 56px;
            display: grid;
            place-items: center;
            margin: 0 auto 15px;
            border-radius: 18px;
            background: #f1dfcf;
            color: #59301e;
            font-size: 22px;
        }

        .confirm-box h3 {
            margin: 0 0 8px;
            color: #402518;
            font-family: Georgia, serif;
            font-size: 24px;
        }

        .confirm-box p {
            margin: 0 0 22px;
            color: #8b7565;
            font-size: 13px;
            line-height: 1.6;
        }

        .confirm-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
        }

        .confirm-actions button {
            min-height: 44px;
            border: 0;
            border-radius: 13px;
            font-size: 12px;
            font-weight: 800;
        }

        .cancel-reset {
            background: #f2e7dd;
            color: #674633;
        }

        .confirm-reset {
            background: #4a2819;
            color: #fff;
        }

        .toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 200;
            max-width: calc(100% - 48px);
            padding: 13px 18px;
            border-radius: 14px;
            background: #3b2015;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 15px 35px rgba(0, 0, 0, .18);
            opacity: 0;
            pointer-events: none;
            transform: translateY(10px);
            transition: .25s ease;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 900px) {
            .cart-page {
                padding: 20px;
            }

            .cart-wrapper {
                grid-template-columns: 1fr;
                min-height: auto;
            }

            .cart-showcase {
                min-height: 390px;
                padding: 32px;
            }

            .showcase-content {
                margin: 55px 0 35px;
            }

            .cart-content {
                padding: 38px;
            }
        }

        @media (max-width: 600px) {
            .cart-page {
                padding: 0;
            }

            .cart-wrapper {
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .cart-showcase {
                min-height: 330px;
                padding: 24px;
                border-radius: 0 0 28px 28px;
            }

            .brand-mark {
                width: 39px;
                height: 39px;
            }

            .brand-name {
                font-size: 17px;
            }

            .showcase-content {
                margin: 35px 0 25px;
            }

            .showcase-content h1 {
                font-size: 36px;
            }

            .showcase-content p {
                font-size: 13px;
            }

            .cart-content {
                padding: 28px 18px 35px;
            }

            .cart-heading {
                align-items: flex-start;
            }

            .cart-heading h2 {
                font-size: 32px;
            }

            .cart-badge {
                min-width: 60px;
                font-size: 10px;
            }

            .cart-item {
                grid-template-columns: 1fr;
                grid-template-areas:
                    "info"
                    "price"
                    "controls";
                gap: 9px;
                padding: 18px;
            }

            .quantity-controls {
                justify-self: start;
            }

            .cart-summary {
                align-items: flex-start;
            }

            .summary-total {
                font-size: 19px;
            }

            .summary-items {
                padding-top: 3px;
            }

            .cart-actions {
                grid-template-columns: 1fr;
            }

            .action-btn {
                width: 100%;
            }

            .toast {
                right: 15px;
                bottom: 15px;
                max-width: calc(100% - 30px);
            }
        }
    </style>
</head>

<body data-cart-storage-key="<?= htmlspecialchars($cart_storage_key, ENT_QUOTES, 'UTF-8') ?>">
<?php $customer_nav_active = ''; require __DIR__ . '/navbar.php'; ?>

<main class="cart-page">

    <div class="cart-wrapper">

        <aside class="cart-showcase">

            <a class="brand" href="beranda.php">
                <span class="brand-mark">☕</span>
                <span>
                    <span class="brand-name">SIBROMO</span>
                    <span class="brand-location">Jatirangga, Bekasi</span>
                </span>
            </a>

            <div class="showcase-content">

                <span class="showcase-eyebrow">Keranjang Belanja</span>

                <h1>Nikmati pilihanmu.</h1>

                <p>
                    Semua menu favorit yang kamu pilih tersimpan di sini.
                    Atur jumlah pesanan sebelum melanjutkan ke checkout.
                </p>

                <div class="showcase-highlight">
                    <div class="highlight-icon">☕</div>
                    <div>
                        <strong>Racikan pilihan</strong>
                        <span>Segar, hangat, dan dibuat untukmu.</span>
                    </div>
                </div>

            </div>

            <p class="showcase-footer">
                “Setiap pesanan dimulai dari satu pilihan.”
                <strong>Tim SIBROMO</strong>
            </p>

        </aside>

        <section class="cart-content">

            <a class="back-link" href="beranda.php">
                ← Kembali ke beranda
            </a>

            <div class="cart-heading">
                <h2>Keranjang Anda</h2>
                <span class="cart-badge" id="item-badge">0 item</span>
            </div>

            <p class="cart-subtitle">
                Halo, <?= htmlspecialchars($nama_pelanggan, ENT_QUOTES, 'UTF-8') ?>.
                Berikut adalah produk yang Anda pilih.
            </p>

            <div class="cart-container" id="cart-container"></div>

            <div class="cart-actions" id="cart-actions">

                <button
                    class="action-btn reset-btn"
                    id="reset-cart"
                    type="button">
                    Reset Pesanan
                </button>

                <button
                    class="action-btn checkout-btn"
                    id="checkout-btn"
                    type="button">
                    Lanjut ke Checkout
                </button>

            </div>

        </section>

    </div>

</main>

<div class="reset-confirm" id="reset-confirm">

    <div class="confirm-box">

        <div class="confirm-icon">↺</div>

        <h3>Reset pesanan?</h3>

        <p>
            Semua produk yang ada di keranjang akan dihapus.
            Tindakan ini tidak dapat dibatalkan.
        </p>

        <div class="confirm-actions">

            <button
                class="cancel-reset"
                id="cancel-reset"
                type="button">
                Batal
            </button>

            <button
                class="confirm-reset"
                id="confirm-reset"
                type="button">
                Ya, Reset
            </button>

        </div>

    </div>

</div>

<div class="toast" id="toast"></div>

<script>
(function () {

    const cartStorageKey = document.body.dataset.cartStorageKey;
    let storedCart = null;
    try { storedCart = localStorage.getItem(cartStorageKey); } catch (error) { storedCart = null; }

    let cart = [];

    function normalizeCart(value) {

        if (Array.isArray(value)) {
            return value.map(function (item) {
                return {
                    id: item.id || '',
                    name: item.name || 'Produk',
                    price: Number(item.price || 0),
                    qty: Math.max(1, Number(item.qty || 1)),
                    note: String(item.note || '').trim()
                };
            }).filter(function (item) {
                return item.id !== '';
            });
        }

        if (value && typeof value === 'object') {
            return Object.keys(value).map(function (key) {

                const item = value[key];

                return {
                    id: item.id || String(key).split('::')[0],
                    name: item.name || 'Produk',
                    price: Number(item.price || 0),
                    qty: Math.max(1, Number(item.qty || 1)),
                    note: String(item.note || '').trim().slice(0, 500)
                };

            }).filter(function (item) {
                return item.id !== '';
            });
        }

        return [];
    }

    try {
        cart = normalizeCart(
            storedCart ? JSON.parse(storedCart) : []
        );
    } catch (error) {
        cart = [];
    }

    const container = document.getElementById('cart-container');
    const checkoutButton = document.getElementById('checkout-btn');
    const resetButton = document.getElementById('reset-cart');
    const badge = document.getElementById('item-badge');

    const modal = document.getElementById('reset-confirm');
    const cancelReset = document.getElementById('cancel-reset');
    const confirmReset = document.getElementById('confirm-reset');

    const toast = document.getElementById('toast');

    function formatRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
    }

    function getEntries() {
        return cart;
    }

    function getItemCount() {
        return getEntries().reduce(function (total, item) {
            return total + Number(item.qty || 0);
        }, 0);
    }

    function getCartTotal() {
        return getEntries().reduce(function (total, item) {
            return total +
                (Number(item.price || 0) * Number(item.qty || 0));
        }, 0);
    }

    function getVariantKey(item) {
        const productId = String(item.id || '').trim();
        const note = String(item.note || '').trim().slice(0, 500);
        return productId + '::' + encodeURIComponent(note);
    }

    function saveCart() {
        const normalized = {};
        cart.forEach(function (item) {
            if (!item || !item.id) return;

            const id = String(item.id).trim();
            const note = String(item.note || '').trim().slice(0, 500);
            const variantKey = getVariantKey({
                id: id,
                note: note
            });

            normalized[variantKey] = {
                id: id,
                name: String(item.name || 'Produk'),
                price: Number(item.price || 0),
                qty: Math.max(1, Math.floor(Number(item.qty || 1))),
                note: note
            };
        });
        try { localStorage.setItem(cartStorageKey, JSON.stringify(normalized)); } catch (error) { showToast('Penyimpanan browser tidak tersedia.'); }
    }

    function showToast(message) {
        toast.textContent = message;
        toast.classList.add('show');

        setTimeout(function () {
            toast.classList.remove('show');
        }, 2200);
    }

    function renderCart() {

        container.innerHTML = '';

        const entries = getEntries();
        const itemCount = getItemCount();
        const total = getCartTotal();

        badge.textContent = itemCount + ' item';

        if (entries.length === 0) {

            const empty = document.createElement('div');

            empty.className = 'empty-cart';

            empty.innerHTML = `
                <div class="empty-icon">☕</div>
                <h3>Keranjang masih kosong</h3>
                <p>
                    Belum ada menu yang dipilih.
                    Yuk, cari minuman atau makanan favoritmu.
                </p>
                <a href="beranda.php">Lihat Menu</a>
            `;

            container.appendChild(empty);

            checkoutButton.disabled = true;
            resetButton.disabled = true;

            return;
        }

        checkoutButton.disabled = false;
        resetButton.disabled = false;

        entries.forEach(function (item, index) {

            const div = document.createElement('article');

            div.className = 'cart-item';

            const info = document.createElement('div');

            info.className = 'item-info';

            const title = document.createElement('h3');

            title.className = 'item-name';
            title.textContent = item.name;

            const label = document.createElement('span');

            label.className = 'item-label';
            label.textContent = 'Menu SIBROMO';

            info.appendChild(title);
            info.appendChild(label);

            if (item.note) {

                const noteBox = document.createElement('div');

                noteBox.className = 'item-note';

                const noteTitle = document.createElement('span');

                noteTitle.className = 'item-note-title';
                noteTitle.textContent = 'Catatan Pesanan';

                const noteText = document.createElement('span');

                noteText.textContent = item.note;

                noteBox.appendChild(noteTitle);
                noteBox.appendChild(noteText);

                info.appendChild(noteBox);
            }

            const price = document.createElement('p');

            price.className = 'item-price';

            price.textContent =
                'Subtotal: ' +
                formatRupiah(
                    Number(item.price) * Number(item.qty)
                );

            const quantity = document.createElement('div');

            quantity.className = 'quantity-controls';

            const minus = document.createElement('button');

            minus.className = 'qty-btn';
            minus.type = 'button';
            minus.textContent = '−';

            const qty = document.createElement('span');

            qty.className = 'qty-value';
            qty.textContent = item.qty;

            const plus = document.createElement('button');

            plus.className = 'qty-btn';
            plus.type = 'button';
            plus.textContent = '+';

            minus.addEventListener('click', function () {

                if (item.qty > 1) {

                    item.qty--;

                    saveCart();
                    renderCart();

                } else {

                    cart.splice(index, 1);

                    saveCart();
                    renderCart();

                    showToast(
                        'Produk dihapus dari keranjang'
                    );
                }

            });

            plus.addEventListener('click', function () {

                item.qty++;

                saveCart();
                renderCart();

            });

            quantity.appendChild(minus);
            quantity.appendChild(qty);
            quantity.appendChild(plus);

            div.appendChild(info);
            div.appendChild(price);
            div.appendChild(quantity);

            container.appendChild(div);

        });

        const summary = document.createElement('div');

        summary.className = 'cart-summary';

        summary.innerHTML = `
            <div>
                <div class="summary-label">Total Pesanan</div>
                <div class="summary-total">
                    ${formatRupiah(total)}
                </div>
            </div>
            <div class="summary-items">
                ${itemCount} item dipilih
            </div>
        `;

        container.appendChild(summary);
    }

    resetButton.addEventListener('click', function () {

        if (getEntries().length === 0) {
            return;
        }

        modal.classList.add('show');

    });

    cancelReset.addEventListener('click', function () {

        modal.classList.remove('show');

    });

    confirmReset.addEventListener('click', function () {

        cart = [];

        localStorage.removeItem(cartStorageKey);

        modal.classList.remove('show');

        renderCart();

        showToast(
            'Semua pesanan berhasil direset'
        );

    });

    modal.addEventListener('click', function (event) {

        if (event.target === modal) {
            modal.classList.remove('show');
        }

    });

    checkoutButton.addEventListener('click', function () {

        if (getEntries().length === 0) {

            showToast(
                'Keranjang masih kosong'
            );

            return;
        }

        saveCart();

        window.location.href = 'checkout.php';

    });

    saveCart();
    renderCart();

})();
</script>

<?php require __DIR__ . '/bottom-navbar.php'; ?>

</body>
</html>