<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';

if (!isset($_SESSION['pelanggan_id'])) {
	header('Location: login.php');
	exit;
}
$cart_storage_key = 'sibromo_cart_' . (string) $_SESSION['pelanggan_id'];
$customer_profile = pelanggan_profil($koneksi);

function checkout_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function checkout_id(string $prefix): string {
	return $prefix . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
}

function checkout_rupiah(float $value): string {
	return 'Rp' . number_format($value, 0, ',', '.');
}

if (empty($_SESSION['checkout_csrf'])) {
	$_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success_order = $_SESSION['checkout_success'] ?? null;
unset($_SESSION['checkout_success']);
$shipping_methods = $koneksi->query("SELECT id_pengiriman, nama_metode, jenis_layanan, tarif_per_km FROM metode_pengiriman WHERE status_aktif = 1 ORDER BY jenis_layanan, nama_metode")->fetch_all(MYSQLI_ASSOC);
$payment_methods = $koneksi->query("SELECT id_pembayaran, nama_metode, kategori, biaya_admin, instruksi FROM metode_pembayaran WHERE status_aktif = 1 ORDER BY nama_metode")->fetch_all(MYSQLI_ASSOC);

$voucher_columns = $koneksi->query("SHOW COLUMNS FROM voucher LIKE 'terpakai'");
if ($voucher_columns->num_rows === 0) {
	$koneksi->query('ALTER TABLE voucher ADD COLUMN terpakai INT NOT NULL DEFAULT 0 AFTER kuota');
}
$order_voucher_column = $koneksi->query("SHOW COLUMNS FROM pesanan LIKE 'id_voucher'");
if ($order_voucher_column->num_rows === 0) {
	$koneksi->query('ALTER TABLE pesanan ADD COLUMN id_voucher VARCHAR(30) NULL AFTER id_pembayaran');
}
$order_discount_column = $koneksi->query("SHOW COLUMNS FROM pesanan LIKE 'diskon_voucher'");
if ($order_discount_column->num_rows === 0) {
	$koneksi->query('ALTER TABLE pesanan ADD COLUMN diskon_voucher DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER biaya_admin');
}
$detail_note_column = $koneksi->query("SHOW COLUMNS FROM detail_pesanan LIKE 'catatan_item'");
if ($detail_note_column->num_rows === 0) {
	$koneksi->query("ALTER TABLE detail_pesanan ADD COLUMN catatan_item TEXT NULL AFTER harga_snapshot");
}

$voucher_action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($voucher_action, ['apply_voucher', 'remove_voucher'], true)) {
	try {
		if (!hash_equals($_SESSION['checkout_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi checkout tidak valid. Muat ulang halaman dan coba kembali.');
		}
		if ($voucher_action === 'remove_voucher') {
			unset($_SESSION['checkout_voucher']);
			$_SESSION['checkout_notice'] = 'Voucher dilepas dari pesanan.';
		} else {
			$code = strtoupper(trim($_POST['kode_voucher'] ?? ''));
			$cart_for_voucher = json_decode($_POST['cart_json'] ?? '', true);
			if ($code === '' || !is_array($cart_for_voucher) || !$cart_for_voucher) {
				throw new RuntimeException('Pilih produk dan masukkan kode voucher terlebih dahulu.');
			}
			$subtotal_for_voucher = 0.0;
			foreach ($cart_for_voucher as $variant_key => $line) {
				if (!is_array($line)) {
					continue;
				}
				$product_id = trim((string) ($line['id'] ?? ''));
				if ($product_id === '') {
					$product_id = trim(explode('::', (string) $variant_key, 2)[0]);
				}
				$quantity = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT);
				if ($product_id === '' || $quantity === false || $quantity < 1 || $quantity > 99) {
					throw new RuntimeException('Jumlah produk pada keranjang tidak valid.');
				}
				$product_query = $koneksi->prepare('SELECT harga_aktif, stok_terkini FROM produk WHERE id_produk = ? AND is_deleted = 0 LIMIT 1');
				$product_query->bind_param('s', $product_id);
				$product_query->execute();
				$product_data = $product_query->get_result()->fetch_assoc();
				$product_query->close();
				if (!$product_data || $quantity > (int) $product_data['stok_terkini']) {
					throw new RuntimeException('Produk tidak tersedia atau stoknya berubah. Perbarui keranjang.');
				}
				$subtotal_for_voucher += (float) $product_data['harga_aktif'] * $quantity;
			}
			$voucher_query = $koneksi->prepare('SELECT id_voucher, kode_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, terpakai FROM voucher WHERE kode_voucher = ? AND status_aktif = 1 AND tanggal_mulai <= NOW() AND tanggal_selesai >= NOW() LIMIT 1');
			$voucher_query->bind_param('s', $code);
			$voucher_query->execute();
			$voucher_data = $voucher_query->get_result()->fetch_assoc();
			$voucher_query->close();
			if (!$voucher_data || ($voucher_data['kuota'] !== null && (int) $voucher_data['terpakai'] >= (int) $voucher_data['kuota'])) {
				throw new RuntimeException('Kode voucher tidak valid, sudah berakhir, atau kuotanya habis.');
			}
			if ($subtotal_for_voucher < (float) $voucher_data['minimal_belanja']) {
				throw new RuntimeException('Minimum belanja voucher adalah ' . checkout_rupiah((float) $voucher_data['minimal_belanja']) . '.');
			}
			$_SESSION['checkout_voucher'] = $voucher_data['kode_voucher'];
			$_SESSION['checkout_notice'] = 'Voucher ' . $voucher_data['kode_voucher'] . ' berhasil diterapkan.';
		}
		header('Location: checkout.php');
		exit;
	} catch (Throwable $exception) {
		$error = $exception->getMessage();
	}
}
$checkout_notice = $_SESSION['checkout_notice'] ?? '';
unset($_SESSION['checkout_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$success_order && $voucher_action !== 'apply_voucher' && $voucher_action !== 'remove_voucher') {
	$transaction_started = false;
	try {
		if (!hash_equals($_SESSION['checkout_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi checkout tidak valid. Muat ulang halaman dan coba kembali.');
		}

		$cart_items = json_decode($_POST['cart_json'] ?? '', true);
		if (!is_array($cart_items) || !$cart_items) {
			throw new RuntimeException('Keranjang kosong. Pilih produk terlebih dahulu.');
		}

		$shipping_id = trim($_POST['id_pengiriman'] ?? '');
		$payment_id = trim($_POST['id_pembayaran'] ?? '');
		$shipping = null;
		$payment = null;
		foreach ($shipping_methods as $method) {
			if ($method['id_pengiriman'] === $shipping_id) {
				$shipping = $method;
				break;
			}
		}
		foreach ($payment_methods as $method) {
			if ($method['id_pembayaran'] === $payment_id) {
				$payment = $method;
				break;
			}
		}
		if (!$shipping || !$payment) {
			throw new RuntimeException('Pilih metode pengiriman dan pembayaran yang tersedia.');
		}

		$address = trim($_POST['snapshot_alamat'] ?? '');
		$distance = 0.0;
		if ($shipping['jenis_layanan'] === 'diantar') {
			$address = trim($_POST['snapshot_alamat'] ?? '');
			$distance = (float) ($_POST['jarak_pengiriman_km'] ?? 0);
			if ($address === '' || strlen($address) > 500 || $distance <= 0 || $distance > 100) {
				throw new RuntimeException('Alamat lengkap dan estimasi jarak 0,1 sampai 100 km wajib diisi untuk layanan antar.');
			}
		} else {
			$address = 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.';
		}

		$koneksi->begin_transaction();
		$transaction_started = true;
		$verified_items = [];
		$total_products = 0.0;
		foreach ($cart_items as $variant_key => $cart_item) {
			if (!is_array($cart_item)) {
				throw new RuntimeException('Format data keranjang tidak valid.');
			}
			$product_id = trim((string) ($cart_item['id'] ?? ''));
			if ($product_id === '') {
				$product_id = trim(explode('::', (string) $variant_key, 2)[0]);
			}
			$quantity = filter_var($cart_item['qty'] ?? null, FILTER_VALIDATE_INT);
			if ($product_id === '' || $quantity === false || $quantity < 1 || $quantity > 99) {
				throw new RuntimeException('Jumlah produk pada keranjang tidak valid.');
			}

			$get_product = $koneksi->prepare('SELECT id_produk, nama_produk, harga_aktif, stok_terkini FROM produk WHERE id_produk = ? AND is_deleted = 0 FOR UPDATE');
			$get_product->bind_param('s', $product_id);
			$get_product->execute();
			$product = $get_product->get_result()->fetch_assoc();
			$get_product->close();
			if (!$product) {
				throw new RuntimeException('Salah satu produk sudah tidak tersedia. Kembali ke keranjang dan perbarui pilihan.');
			}
			if ($quantity > (int) $product['stok_terkini']) {
				throw new RuntimeException('Stok ' . $product['nama_produk'] . ' tidak mencukupi. Stok tersedia: ' . (int) $product['stok_terkini'] . '.');
			}

			$unit_price = (float) $product['harga_aktif'];
			$total_products += $unit_price * $quantity;
			$item_note = trim((string) ($cart_item['note'] ?? ''));
			if (strlen($item_note) > 500) {
				$item_note = substr($item_note, 0, 500);
			}
			$verified_items[] = [
				'key' => (string) $variant_key,
				'id' => $product_id,
				'name' => $product['nama_produk'],
				'qty' => $quantity,
				'price' => $unit_price,
				'note' => $item_note
			];
		}

		$shipping_cost = $shipping['jenis_layanan'] === 'diantar' ? (float) $shipping['tarif_per_km'] * $distance : 0.0;
		$admin_fee = (float) $payment['biaya_admin'];
		$voucher_id = null;
		$voucher_discount = 0.0;
		$voucher_code = $_SESSION['checkout_voucher'] ?? '';
		if ($voucher_code !== '') {
			$get_voucher = $koneksi->prepare('SELECT id_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, terpakai FROM voucher WHERE kode_voucher = ? AND status_aktif = 1 AND tanggal_mulai <= NOW() AND tanggal_selesai >= NOW() LIMIT 1 FOR UPDATE');
			$get_voucher->bind_param('s', $voucher_code);
			$get_voucher->execute();
			$voucher = $get_voucher->get_result()->fetch_assoc();
			$get_voucher->close();
			if (!$voucher || ($voucher['kuota'] !== null && (int) $voucher['terpakai'] >= (int) $voucher['kuota'])) {
				throw new RuntimeException('Voucher sudah tidak berlaku atau kuotanya habis. Hapus voucher atau pilih voucher lain.');
			}
			if ($total_products < (float) $voucher['minimal_belanja']) {
				throw new RuntimeException('Total produk belum memenuhi minimum belanja voucher.');
			}
			$voucher_id = $voucher['id_voucher'];
			$voucher_discount = $voucher['jenis_diskon'] === 'persentase'
				? $total_products * (float) $voucher['nilai_diskon'] / 100
				: (float) $voucher['nilai_diskon'];
			if ($voucher['maksimal_diskon'] !== null) {
				$voucher_discount = min($voucher_discount, (float) $voucher['maksimal_diskon']);
			}
			$voucher_discount = min($voucher_discount, $total_products);
		}
		$grand_total = max(0, $total_products - $voucher_discount) + $shipping_cost + $admin_fee;
		$order_id = checkout_id('ORD');
		$insert_order = $koneksi->prepare('INSERT INTO pesanan (id_pesanan, id_pelanggan, id_pengiriman, id_pembayaran, id_voucher, snapshot_alamat, jarak_pengiriman_km, total_produk, biaya_ongkir, biaya_admin, diskon_voucher, grand_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
		$customer_id = (string) $_SESSION['pelanggan_id'];
		$insert_order->bind_param('ssssssdddddd', $order_id, $customer_id, $shipping_id, $payment_id, $voucher_id, $address, $distance, $total_products, $shipping_cost, $admin_fee, $voucher_discount, $grand_total);
		$insert_order->execute();
		$insert_order->close();
		if ($voucher_id !== null) {
			$use_voucher = $koneksi->prepare('UPDATE voucher SET terpakai = terpakai + 1 WHERE id_voucher = ? AND (kuota IS NULL OR terpakai < kuota)');
			$use_voucher->bind_param('s', $voucher_id);
			$use_voucher->execute();
			if ($use_voucher->affected_rows !== 1) {
				$use_voucher->close();
				throw new RuntimeException('Kuota voucher habis saat checkout.');
			}
			$use_voucher->close();
		}

		foreach ($verified_items as $item) {
			$detail_id = checkout_id('DTL');
			$insert_detail = $koneksi->prepare('INSERT INTO detail_pesanan (id_detail, id_pesanan, id_produk, nama_produk_snapshot, qty, harga_snapshot, catatan_item) VALUES (?, ?, ?, ?, ?, ?, ?)');
			$insert_detail->bind_param('ssssids', $detail_id, $order_id, $item['id'], $item['name'], $item['qty'], $item['price'], $item['note']);
			$insert_detail->execute();
			$insert_detail->close();

			$update_stock = $koneksi->prepare('UPDATE produk SET stok_terkini = stok_terkini - ? WHERE id_produk = ? AND stok_terkini >= ?');
			$update_stock->bind_param('isi', $item['qty'], $item['id'], $item['qty']);
			$update_stock->execute();
			if ($update_stock->affected_rows !== 1) {
				$update_stock->close();
				throw new RuntimeException('Stok berubah saat checkout. Silakan coba lagi.');
			}
			$update_stock->close();

			$mutation_id = checkout_id('MUT');
			$mutation_note = 'Stok keluar untuk pesanan ' . $order_id;
			$insert_mutation = $koneksi->prepare("INSERT INTO mutasi_stok (id_mutasi, id_produk, tipe_mutasi, qty, id_referensi, keterangan) VALUES (?, ?, 'keluar', ?, ?, ?)");
			$insert_mutation->bind_param('ssiss', $mutation_id, $item['id'], $item['qty'], $order_id, $mutation_note);
			$insert_mutation->execute();
			$insert_mutation->close();
		}

		$tracking_id = checkout_id('TRK');
		$tracking_note = 'Pesanan dibuat, menunggu konfirmasi pembayaran.';
		$insert_tracking = $koneksi->prepare('INSERT INTO riwayat_lacak_pesanan (id_lacak, id_pesanan, status_update) VALUES (?, ?, ?)');
		$insert_tracking->bind_param('sss', $tracking_id, $order_id, $tracking_note);
		$insert_tracking->execute();
		$insert_tracking->close();

		$koneksi->commit();
		$transaction_started = false;
		$_SESSION['checkout_success'] = [
			'id' => $order_id,
			'total' => $grand_total,
			'items' => array_column($verified_items, 'key')
		];
		unset($_SESSION['checkout_csrf']);
		unset($_SESSION['checkout_voucher']);
		header('Location: checkout.php?success=1');
		exit;
	} catch (Throwable $exception) {
		if ($transaction_started) {
			$koneksi->rollback();
		}
		$error = $exception->getMessage();
	}
}

$default_shipping_id = '';
foreach ($shipping_methods as $method) {
	if ($method['jenis_layanan'] === 'ambil_sendiri') {
		$default_shipping_id = $method['id_pengiriman'];
		break;
	}
}
if ($default_shipping_id === '' && $shipping_methods) {
	$default_shipping_id = $shipping_methods[0]['id_pengiriman'];
}
$default_payment_id = $payment_methods[0]['id_pembayaran'] ?? '';
$customer_id = (string) $_SESSION['pelanggan_id'];
$address_query = $koneksi->prepare('SELECT id_alamat, label_alamat, alamat_lengkap FROM alamat_pelanggan WHERE id_pelanggan = ? ORDER BY label_alamat, id_alamat');
$address_query->bind_param('s', $customer_id);
$address_query->execute();
$saved_addresses = $address_query->get_result()->fetch_all(MYSQLI_ASSOC);
$address_query->close();
$catalog = $koneksi->query('SELECT p.id_produk, p.nama_produk, p.harga_aktif, p.deskripsi, (SELECT g.url_gambar FROM gambar_produk g WHERE g.id_produk = p.id_produk ORDER BY g.is_utama DESC LIMIT 1) AS gambar FROM produk p WHERE p.is_deleted = 0')->fetch_all(MYSQLI_ASSOC);
foreach ($catalog as &$catalog_product) {
	if (strpos($catalog_product['gambar'] ?? '', 'assets/') === 0) {
		$catalog_product['gambar'] = '../' . $catalog_product['gambar'];
	}
}
unset($catalog_product);
$catalog_json = json_encode($catalog, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$applied_voucher = null;
if (!empty($_SESSION['checkout_voucher'])) {
	$applied_query = $koneksi->prepare('SELECT kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, terpakai FROM voucher WHERE kode_voucher = ? AND status_aktif = 1 AND tanggal_mulai <= NOW() AND tanggal_selesai >= NOW() LIMIT 1');
	$applied_query->bind_param('s', $_SESSION['checkout_voucher']);
	$applied_query->execute();
	$applied_voucher = $applied_query->get_result()->fetch_assoc();
	$applied_query->close();
	if (!$applied_voucher || ($applied_voucher['kuota'] !== null && (int) $applied_voucher['terpakai'] >= (int) $applied_voucher['kuota'])) {
		unset($_SESSION['checkout_voucher']);
		$applied_voucher = null;
		$error = $error ?: 'Voucher yang digunakan sudah tidak berlaku.';
	}
}
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#321b12">
	<title>Checkout | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
	<style>
		.checkout-page { min-height: 100vh; padding: 30px 18px; background: radial-gradient(circle at 8% 10%, #f1dfcf 0, transparent 28%), #f8f1e8; color: #321b12; }
		.checkout-shell { width: min(1080px, 100%); margin: 0 auto; }
		.checkout-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; }
		.checkout-brand { color: #321b12; font: 700 17px Georgia, serif; text-decoration: none; }
		.checkout-brand span { display: block; margin-top: 4px; color: #98745c; font: 500 10px 'DM Sans', sans-serif; }
		.checkout-layout { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(280px, .75fr); gap: 18px; align-items: start; }
		.checkout-panel { border: 1px solid #eaded1; border-radius: 18px; padding: clamp(20px, 4vw, 34px); background: #fffdf9; box-shadow: 0 15px 40px #482d1d0e; }
		.checkout-panel h1, .checkout-panel h2 { margin: 0; color: #321b12; font-family: 'Playfair Display', Georgia, serif; }
		.checkout-panel h1 { font-size: 34px; }
		.checkout-panel h2 { font-size: 21px; }
		.checkout-intro { margin: 8px 0 25px; color: #816c5d; font-size: 12px; line-height: 1.6; }
		.checkout-section { margin-top: 23px; padding-top: 20px; border-top: 1px solid #efe6dd; }
		.checkout-section:first-of-type { margin-top: 0; padding-top: 0; border: 0; }
		.checkout-section h2 { margin-bottom: 13px; }
		.checkout-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 13px; }
		.checkout-field { min-width: 0; }
		.checkout-field.full { grid-column: 1 / -1; }
		.checkout-field label { display: block; margin-bottom: 6px; color: #594336; font-size: 11px; font-weight: 700; }
		.checkout-field input, .checkout-field select, .checkout-field textarea { width: 100%; border: 1px solid #e6d8ca; border-radius: 9px; padding: 11px 12px; outline: none; background: #fff; color: #321b12; font: 12px 'DM Sans', sans-serif; }
		.checkout-field textarea { min-height: 90px; resize: vertical; }
		.checkout-field input:focus, .checkout-field select:focus, .checkout-field textarea:focus { border-color: #a85b25; box-shadow: 0 0 0 3px #a85b2515; }
		.checkout-field small { display: block; margin-top: 5px; color: #947f70; font-size: 10px; line-height: 1.5; }
		.checkout-summary { position: sticky; top: 18px; }
		.checkout-lines { display: grid; gap: 11px; margin: 17px 0; }
		.checkout-line { display: flex; justify-content: space-between; gap: 12px; color: #705b4d; font-size: 11px; }
		.checkout-line strong { color: #392319; text-align: right; }
		.checkout-total { display: flex; justify-content: space-between; gap: 12px; margin-top: 16px; border-radius: 11px; padding: 14px; background: #f5eadc; color: #594033; font-size: 12px; font-weight: 700; }
		.checkout-total strong { color: #321b12; font-size: 17px; }
		.checkout-note { margin-top: 15px; color: #927c6d; font-size: 10px; line-height: 1.6; }
		.checkout-submit { width: 100%; min-height: 48px; margin-top: 17px; border: 0; border-radius: 11px; background: #321b12; color: #fffaf4; font: 700 12px 'DM Sans', sans-serif; cursor: pointer; }
		.checkout-submit:hover { background: #57301d; }
		.checkout-submit:disabled { opacity: .55; cursor: not-allowed; }
		.checkout-alert { margin-bottom: 18px; border: 1px solid #eccbc0; border-radius: 10px; padding: 12px 14px; background: #fff0e9; color: #8f3d2e; font-size: 12px; line-height: 1.5; }
		.checkout-alert.success { border-color: #d4e4ce; background: #eff7eb; color: #496d40; }
		.checkout-back { color: #805d47; font-size: 11px; font-weight: 700; text-decoration: none; }
		.checkout-account { display: grid; width: 35px; height: 35px; place-items: center; border-radius: 50%; background: #321b12; color: #fff; }
		.checkout-empty { padding: 20px; border: 1px dashed #dbc8b6; border-radius: 11px; color: #806b5d; font-size: 12px; line-height: 1.6; }
		.checkout-empty a { color: #8d4b26; font-weight: 700; }
		.checkout-progress { display: flex; align-items: center; margin: 0 0 18px; border-radius: 14px; padding: 13px 10px; background: #f7f0e7; }
		.progress-step { display: grid; flex: 1; justify-items: center; gap: 5px; color: #927d6d; font-size: 10px; font-weight: 700; }
		.progress-step span { display: grid; width: 25px; height: 25px; place-items: center; border-radius: 50%; background: #e9e0d7; color: #79695e; }
		.progress-step.is-active { color: #a65a25; }
		.progress-step.is-active span, .progress-step.is-done span { background: #3a2117; color: #fff; }
		.progress-line { flex: .55; height: 1px; margin: 0 4px 16px; background: #e5d9ce; }
		.checkout-cart-section { margin: 0 0 19px; }
		.checkout-cart-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 11px; }
		.checkout-cart-heading h2 { margin: 0; font: 700 19px 'DM Sans', sans-serif; }
		.select-all { display: flex; align-items: center; gap: 7px; color: #6c5749; font-size: 11px; white-space: nowrap; }
		.select-all input, .checkout-radio input { accent-color: #8f491f; }
		.checkout-cart-list { display: grid; gap: 9px; }
		.checkout-cart-item { display: grid; grid-template-columns: 18px 58px minmax(0, 1fr) auto; align-items: center; gap: 9px; border: 1px solid #efe5dc; border-radius: 13px; padding: 9px; background: #fff; }
		.checkout-cart-item > input { accent-color: #8f491f; }
		.checkout-product-image { width: 58px; height: 58px; overflow: hidden; border-radius: 10px; background: #f2e5d8; }
		.checkout-product-image img { width: 100%; height: 100%; object-fit: cover; }
		.checkout-product-image span { display: grid; width: 100%; height: 100%; place-items: center; color: #9d6746; font-size: 23px; }
		.checkout-product-info { min-width: 0; }
		.checkout-product-info strong { display: block; overflow: hidden; color: #39251b; font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
		.checkout-product-info small { display: block; overflow: hidden; margin-top: 3px; color: #a65b25; font-size: 10px; text-overflow: ellipsis; white-space: nowrap; }
		.checkout-product-info b { display: block; margin-top: 4px; color: #9b4d1c; font-size: 12px; }
		.checkout-item-note { margin-top: 8px; padding: 8px 10px; border-left: 3px solid #b9835c; border-radius: 0 8px 8px 0; background: #faf5ef; color: #765744; font-size: 10px; line-height: 1.5; word-break: break-word; }
		.checkout-item-note strong { display: block; margin-bottom: 2px; color: #5a3523; font-size: 9px; letter-spacing: .05em; text-transform: uppercase; }
		.checkout-item-note span { display: block; }
		.checkout-item-actions { display: grid; justify-items: end; gap: 8px; }
		.checkout-remove { border: 0; background: transparent; color: #8d7b70; cursor: pointer; font-size: 15px; }
		.checkout-qty { display: flex; align-items: center; gap: 8px; border-radius: 20px; padding: 3px 5px; background: #f4efe9; }
		.checkout-qty button { display: grid; width: 22px; height: 22px; place-items: center; border: 0; border-radius: 50%; background: #fff; color: #3a2117; cursor: pointer; font-weight: 700; }
		.checkout-qty button:last-child { background: #3a2117; color: #fff; }
		.checkout-qty span { min-width: 10px; text-align: center; font-size: 11px; }
		.voucher-panel { margin: 13px 0 19px; border-radius: 12px; padding: 13px; background: #fff0e3; }
		.voucher-applied { display: flex; align-items: center; justify-content: space-between; gap: 10px; color: #4a2d1e; font-size: 12px; }
		.voucher-applied small { display: block; margin-top: 3px; color: #9c6745; }
		.voucher-remove { border: 0; background: transparent; color: #79533b; cursor: pointer; font-size: 17px; }
		.voucher-entry { display: flex; gap: 7px; }
		.voucher-entry input { min-width: 0; flex: 1; border: 1px solid #ebd8c6; border-radius: 8px; padding: 9px 10px; background: #fffdf9; color: #3a2117; font: 11px 'DM Sans', sans-serif; text-transform: uppercase; }
		.voucher-entry button { border: 0; border-radius: 8px; padding: 0 12px; background: #8f491f; color: #fff; font-size: 10px; font-weight: 700; cursor: pointer; }
		.address-choice { margin-bottom: 11px; }
		.checkout-radio-list { display: grid; gap: 9px; }
		.checkout-radio { display: flex; align-items: flex-start; gap: 10px; border: 1px solid #eee3d9; border-radius: 12px; padding: 13px; background: #fff; cursor: pointer; }
		.checkout-radio:has(input:checked) { border-color: #a65a25; background: #fffaf5; box-shadow: 0 0 0 2px #a65a2510; }
		.checkout-radio input { margin-top: 2px; }
		.checkout-radio-body { min-width: 0; flex: 1; }
		.checkout-radio-body strong { display: block; color: #3c281d; font-size: 13px; }
		.checkout-radio-body small { display: block; margin-top: 4px; color: #917b6b; font-size: 10px; line-height: 1.4; }
		.checkout-radio-price { color: #974e22; font-size: 12px; font-weight: 700; white-space: nowrap; }
		.payment-detail { margin-top: 12px; border: 1px solid #eee3d9; border-radius: 12px; padding: 15px; background: #fff; }
		.payment-detail[hidden] { display: none; }
		.payment-detail h3 { margin: 0 0 10px; color: #3c281d; font-size: 13px; }
		.payment-qris-image { display: block; width: min(280px, 100%); height: auto; margin: 0 auto; border-radius: 8px; }
		.seabank-card-wrap { perspective: 900px; padding: 7px 4px 17px; }
		.seabank-card { position: relative; display: flex; flex-direction: column; justify-content: space-between; width: min(390px, 100%); aspect-ratio: 1.586; overflow: hidden; margin: 0 auto; border: 1px solid #ffbd89; border-radius: 18px; padding: clamp(18px, 5vw, 27px); transform: rotateX(5deg) rotateY(-8deg); transform-style: preserve-3d; transition: transform .35s ease, box-shadow .35s ease; background: linear-gradient(132deg, #f26322 0%, #f47c31 44%, #e74821 100%); box-shadow: 14px 20px 28px #7d341f40, inset 0 1px 0 #ffffff70; color: #fff; }
		@media (hover: hover) and (pointer: fine) { .seabank-card:hover { transform: rotateX(0) rotateY(0) translateY(-3px); box-shadow: 10px 17px 28px #7d341f50, inset 0 1px 0 #ffffff70; } }
		.seabank-card::before, .seabank-card::after { position: absolute; z-index: 0; border: 1px solid #ffffff24; border-radius: 50%; content: ''; pointer-events: none; }
		.seabank-card::before { width: 260px; height: 260px; top: -105px; right: -68px; box-shadow: 0 0 0 18px #ffffff0c, 0 0 0 38px #ffffff0a; }
		.seabank-card::after { width: 180px; height: 180px; right: -55px; bottom: -118px; background: #ffb04455; }
		.seabank-card-top, .seabank-card-bottom { position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
		.seabank-brand { font: 700 19px Georgia, serif; letter-spacing: 0; }
		.seabank-card-type { color: #fff9; font-size: 9px; font-weight: 700; letter-spacing: 1px; }
		.seabank-chip { position: relative; z-index: 1; width: 42px; height: 32px; margin-top: 12px; border: 1px solid #f6d99c; border-radius: 7px; background: linear-gradient(135deg, #f5dfaa, #c9944b); box-shadow: inset 0 0 0 1px #ffffff66; }
		.seabank-chip::before, .seabank-chip::after { position: absolute; top: 0; bottom: 0; width: 1px; background: #a8793d; content: ''; }
		.seabank-chip::before { left: 13px; }
		.seabank-chip::after { right: 13px; }
		.seabank-account-label { position: relative; z-index: 1; margin-top: auto; color: #fff9; font-size: 9px; }
		.seabank-card-number { position: relative; z-index: 1; margin-top: 5px; font: 500 clamp(17px, 5vw, 22px) 'DM Sans', sans-serif; letter-spacing: 1px; white-space: nowrap; }
		.seabank-card-bottom { margin-top: 12px; }
		.seabank-card-bottom small { color: #fff9; font-size: 9px; }
		.seabank-copy { display: inline-flex; align-items: center; gap: 7px; border: 1px solid #ffffff88; border-radius: 7px; padding: 7px 10px; background: #7b291d55; color: #fff; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; }
		.seabank-copy:hover { background: #7b291d88; }
		.seabank-copy-icon { position: relative; width: 12px; height: 12px; border: 1.5px solid currentColor; border-radius: 2px; }
		.seabank-copy-icon::before { position: absolute; top: 3px; left: -4px; width: 8px; height: 8px; border: 1.5px solid currentColor; border-radius: 2px; background: #ed5a29; content: ''; }
		.seabank-copy-status { min-height: 16px; margin: 0 auto; color: #705b4d; font-size: 11px; text-align: center; }
		.checkout-summary-title { margin-bottom: 15px !important; }
		.checkout-sticky { display: flex; align-items: center; justify-content: space-between; gap: 14px; width: min(1080px, calc(100% - 36px)); position: fixed; bottom: 14px; left: 50%; z-index: 20; transform: translateX(-50%); border: 1px solid #eee4da; border-radius: 18px; padding: 12px 14px 12px 18px; background: #fffdf9f2; box-shadow: 0 10px 35px #45291d26; -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }
		.sticky-total small { display: block; color: #8f7b6e; font-size: 9px; text-transform: uppercase; }
		.sticky-total strong { display: block; margin-top: 2px; color: #9b4d1c; font-family: Georgia, serif; font-size: 20px; }
		.checkout-sticky button { min-height: 46px; border: 0; border-radius: 999px; padding: 0 23px; background: #321b12; color: #fff; font: 700 12px 'DM Sans', sans-serif; cursor: pointer; }
		.checkout-sticky button:disabled { opacity: .5; cursor: not-allowed; }
		.checkout-page { padding-bottom: 100px; }
		@media (max-width: 760px) { .checkout-page { padding: 10px 0 100px; background: #fffaf1; } .checkout-shell { width: 100%; } .checkout-top { position: sticky; top: 0; z-index: 10; margin: 0; border-bottom: 1px solid #eee3d9; padding: 13px 16px; background: #fffaf1f2; -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); } .checkout-layout { grid-template-columns: 1fr; gap: 13px; padding: 0 12px; } .checkout-panel { border-radius: 15px; padding: 18px 15px; box-shadow: 0 5px 20px #45291d0b; } .checkout-summary { position: static; } .checkout-panel h1 { font-size: 29px; } .checkout-intro { margin-bottom: 18px; } .checkout-progress { margin: 10px 12px 12px; } .checkout-sticky { bottom: 0; width: 100%; border-radius: 15px 15px 0 0; padding: 11px 16px calc(11px + env(safe-area-inset-bottom)); } .checkout-sticky button { min-width: 54%; } .seabank-card { transform: none; } }
		@media (max-width: 480px) { .checkout-grid { grid-template-columns: 1fr; } .checkout-field.full { grid-column: auto; } }
	</style>
</head>
<body data-cart-storage-key="<?= checkout_e($cart_storage_key) ?>">
<?php $customer_nav_active = ''; require __DIR__ . '/navbar.php'; ?>
<main class="checkout-page">
	<div class="checkout-shell">
		<header class="checkout-top"><a class="checkout-brand" href="beranda.php">Kopi Bromo<span>Jatirangga, Bekasi</span></a><div style="display:flex;align-items:center;gap:14px"><a class="checkout-back" href="cart.php">← Kembali ke keranjang</a><?= pelanggan_avatar($customer_profile, 'checkout-account') ?></div></header>

		<?php if ($success_order): ?>
						<div class="checkout-layout"><section class="checkout-panel"><div class="checkout-alert success">Pesanan berhasil dibuat.</div><span class="eyebrow">Terima kasih, <?= checkout_e($customer_profile['nama_lengkap'] ?? 'Pelanggan') ?></span><h1>Pesanan diterima.</h1><p class="checkout-intro">Simpan nomor pesanan ini untuk melacak status dan konfirmasi pembayaran.</p><div class="checkout-total"><span>Nomor pesanan<br><strong><?= checkout_e($success_order['id']) ?></strong></span><span>Total pembayaran<br><strong><?= checkout_rupiah((float) $success_order['total']) ?></strong></span></div><a class="checkout-submit" style="display:grid;place-items:center;text-decoration:none" href="lacak.php">Lacak pesanan</a><script>(function () {
    var remainingCartKey = <?= json_encode($cart_storage_key) ?>;
    var remainingCart = JSON.parse(localStorage.getItem(remainingCartKey) || '{}');
    <?= json_encode($success_order['items']) ?>.forEach(function (variantKey) {
        delete remainingCart[variantKey];
    });
							try { localStorage.setItem(remainingCartKey, JSON.stringify(remainingCart)); } catch (error) {}
}());</script></section></div>
		<?php else: ?>
			<?php if ($error !== ''): ?><div class="checkout-alert"><?= checkout_e($error) ?></div><?php endif; ?>
			<?php if ($checkout_notice !== ''): ?><div class="checkout-alert success"><?= checkout_e($checkout_notice) ?></div><?php endif; ?>
			<div class="checkout-layout">
				<section class="checkout-panel">
					<span class="eyebrow">Langkah terakhir</span><h1>Checkout</h1><p class="checkout-intro">Pastikan layanan dan rincian pesananmu sudah benar sebelum dikirim.</p>
					<form method="post" id="checkout-form">
						<input type="hidden" name="csrf_token" value="<?= checkout_e($_SESSION['checkout_csrf']) ?>">
						<input type="hidden" name="cart_json" id="cart-json" value="">
						<section class="checkout-cart-section"><div class="checkout-cart-heading"><h2>Keranjang Pesanan</h2><label class="select-all"><input type="checkbox" id="select-all" checked> Pilih Semua</label></div><div class="checkout-cart-list" id="checkout-cart-list"><div class="checkout-empty">Memuat produk pilihan...</div></div></section>
						<div class="voucher-panel">
							<?php if ($applied_voucher): ?><div class="voucher-applied"><div><strong><?= checkout_e($applied_voucher['kode_voucher']) ?></strong><small><?= checkout_e($applied_voucher['nama_voucher']) ?> · Aktif</small></div><button class="voucher-remove" type="submit" name="action" value="remove_voucher" formnovalidate aria-label="Hapus voucher">×</button></div>
							<?php else: ?><div class="voucher-entry"><input id="voucher-code" type="text" name="kode_voucher" maxlength="30" placeholder="Kode voucher" aria-label="Kode voucher"><button type="submit" name="action" value="apply_voucher" formnovalidate>Gunakan</button></div><?php endif; ?>
						</div>
						<div class="checkout-section"><h2>Pengiriman</h2>
							<?php if (!$shipping_methods): ?><div class="checkout-empty">Belum ada metode pengiriman aktif. Silakan hubungi kedai untuk melanjutkan.</div><?php else: ?>
							<div class="checkout-radio-list" id="shipping-methods"><?php foreach ($shipping_methods as $method): ?><label class="checkout-radio"><input type="radio" name="id_pengiriman" value="<?= checkout_e($method['id_pengiriman']) ?>" data-type="<?= checkout_e($method['jenis_layanan']) ?>" data-rate="<?= (float) $method['tarif_per_km'] ?>"<?= $method['id_pengiriman'] === $default_shipping_id ? ' checked' : '' ?> required><span class="checkout-radio-body"><strong><?= checkout_e($method['nama_metode']) ?></strong><small><?= $method['jenis_layanan'] === 'diantar' ? 'Layanan antar dari kedai' : 'Pesanan disiapkan untuk diambil di kedai' ?></small></span><span class="checkout-radio-price"><?= $method['jenis_layanan'] === 'diantar' ? checkout_rupiah((float) $method['tarif_per_km']) . '/km' : 'Gratis' ?></span></label><?php endforeach; ?></div>
								<div class="checkout-field full" id="address-field"><label for="saved-address">Alamat pengiriman</label><?php if ($saved_addresses): ?><select class="address-choice" id="saved-address"><option value="new">Gunakan alamat baru</option><?php foreach ($saved_addresses as $saved_address): ?><option value="<?= checkout_e($saved_address['id_alamat']) ?>" data-address="<?= checkout_e($saved_address['alamat_lengkap']) ?>"><?= checkout_e($saved_address['label_alamat']) ?> · <?= checkout_e(mb_strimwidth($saved_address['alamat_lengkap'], 0, 46, '...')) ?></option><?php endforeach; ?></select><?php endif; ?><textarea id="order-address" name="snapshot_alamat" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, dan patokan"></textarea><small>Alamat pengantaran akan disimpan bersama pesanan.</small></div>
								<div class="checkout-field full" id="distance-field"><label for="delivery-distance">Estimasi jarak dari kedai (km)</label><input id="delivery-distance" name="jarak_pengiriman_km" type="number" min="0.1" max="100" step="0.1" value="1"><small>Biaya antar dihitung dari tarif per km × estimasi jarak dan akan diverifikasi kedai.</small></div>
							</div><?php endif; ?>
						</div>
						<div class="checkout-section"><h2>Pembayaran</h2><?php if (!$payment_methods): ?><div class="checkout-empty">Belum ada metode pembayaran aktif.</div><?php else: ?><div class="checkout-radio-list" id="payment-methods"><?php foreach ($payment_methods as $method): ?><label class="checkout-radio"><input type="radio" name="id_pembayaran" value="<?= checkout_e($method['id_pembayaran']) ?>" data-category="<?= checkout_e($method['kategori']) ?>" data-method="<?= checkout_e($method['nama_metode']) ?>" data-fee="<?= (float) $method['biaya_admin'] ?>" data-instruction="<?= checkout_e($method['instruksi'] ?? '') ?>"<?= $method['id_pembayaran'] === $default_payment_id ? ' checked' : '' ?> required><span class="checkout-radio-body"><strong><?= checkout_e($method['nama_metode']) ?></strong><small><?= checkout_e($method['instruksi'] ?? '') ?></small></span><span class="checkout-radio-price"><?= (float) $method['biaya_admin'] > 0 ? checkout_rupiah((float) $method['biaya_admin']) : 'Gratis' ?></span></label><?php endforeach; ?></div><div class="payment-detail" id="qris-payment" hidden><h3>Scan QRIS untuk membayar</h3><img class="payment-qris-image" src="../assets/image/qris.jpg" alt="Kode QRIS Kopi Bromo"></div><div class="payment-detail" id="seabank-payment" hidden><div class="seabank-card-wrap"><div class="seabank-card"><div class="seabank-card-top"><span class="seabank-brand">SeaBank</span><span class="seabank-card-type">REKENING</span></div><div class="seabank-chip" aria-hidden="true"></div><div class="seabank-account-label">NOMOR REKENING</div><div class="seabank-card-number">9017 6989 2055</div><div class="seabank-card-bottom"><small>Transfer antarbank</small><button type="button" class="seabank-copy" id="copy-seabank" data-account="901769892055" aria-label="Salin nomor rekening SeaBank"><span class="seabank-copy-icon" aria-hidden="true"></span>Salin</button></div></div></div><p class="seabank-copy-status" id="seabank-copy-status" aria-live="polite"></p></div><?php endif; ?></div>
						<p class="checkout-note" id="payment-instruction"></p>
					</form>
				</section>
				<aside class="checkout-panel checkout-summary"><span class="eyebrow">Rincian biaya</span><h2 class="checkout-summary-title">Ringkasan pembayaran</h2><div class="checkout-lines"><div class="checkout-line"><span>Subtotal produk</span><strong id="subtotal-value">Rp0</strong></div><div class="checkout-line"><span>Diskon voucher</span><strong id="discount-value">-Rp0</strong></div><div class="checkout-line"><span>Ongkos kirim</span><strong id="shipping-value">Rp0</strong></div><div class="checkout-line"><span>Biaya pembayaran</span><strong id="fee-value">Rp0</strong></div></div><div class="checkout-total"><span>Total pembayaran</span><strong id="grand-total">Rp0</strong></div><p class="checkout-note">Harga dan stok akan diperiksa kembali saat pesanan dibuat. Harga di server menjadi acuan akhir.</p></aside>
			</div>
			<div class="checkout-sticky"><div class="sticky-total"><small>Total pembayaran</small><strong id="sticky-total">Rp0</strong></div><button id="place-order" type="submit" form="checkout-form" name="action" value="place_order"<?= (!$shipping_methods || !$payment_methods) ? ' disabled' : '' ?>>Buat Pesanan →</button></div>
		<?php endif; ?>
	</div>
</main>
<?php if (!$success_order): ?>
<script>
(function () {
	var cart = {};
	var cartStorageKey = document.body.dataset.cartStorageKey;
	function saveCart() {
		try { localStorage.setItem(cartStorageKey, JSON.stringify(cart)); } catch (error) { return false; }
		return true;
	}
	function objectFromEntries(entries) {
		var result = {};
		entries.forEach(function (entry) { result[entry[0]] = entry[1]; });
		return result;
	}

	function getVariantKey(item) {
		var productId = String(item.id || '').trim();
		var note = String(item.note || '').trim().slice(0, 500);
		return productId + '::' + encodeURIComponent(note);
	}

	try {
		var storedCart = JSON.parse(localStorage.getItem(cartStorageKey) || '{}');
		var sourceItems = Array.isArray(storedCart)
			? storedCart
			: Object.keys(storedCart || {}).map(function (key) {
				var item = storedCart[key];
				if (!item || typeof item !== 'object') return null;
				return Object.assign({}, item, {
					id: item.id || String(key).split('::')[0]
				});
			}).filter(Boolean);

		sourceItems.forEach(function (item) {
			if (!item || !item.id) return;
			var normalized = {
				id: String(item.id),
				name: String(item.name || 'Produk'),
				price: Number(item.price || 0),
				qty: Math.max(1, Math.floor(Number(item.qty || 1))),
				note: String(item.note || '').trim().slice(0, 500)
			};
			cart[getVariantKey(normalized)] = normalized;
		});

			saveCart();
	} catch (error) {
		cart = {};
	}
	var catalog = <?= $catalog_json ?: '[]' ?>;
	var catalogById = {};
	catalog.forEach(function (product) { catalogById[product.id_produk] = product; });
	var appliedVoucher = <?= json_encode($applied_voucher, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?: 'null' ?>;
	var selectedIds = new Set(Object.keys(cart));
	var itemsElement = document.getElementById('checkout-cart-list');
	var selectAll = document.getElementById('select-all');
	var subtotalElement = document.getElementById('subtotal-value');
	var discountElement = document.getElementById('discount-value');
	var shippingElement = document.getElementById('shipping-value');
	var feeElement = document.getElementById('fee-value');
	var totalElement = document.getElementById('grand-total');
	var stickyTotal = document.getElementById('sticky-total');
	var form = document.getElementById('checkout-form');
	var lastAction = 'place_order';
	var shippingOptions = document.querySelectorAll('[name="id_pengiriman"]');
	var paymentOptions = document.querySelectorAll('[name="id_pembayaran"]');
	var addressField = document.getElementById('address-field');
	var addressInput = document.getElementById('order-address');
	var distanceField = document.getElementById('distance-field');
	var distanceInput = document.getElementById('delivery-distance');
	var savedAddress = document.getElementById('saved-address');
	var paymentInstruction = document.getElementById('payment-instruction');
	var qrisPayment = document.getElementById('qris-payment');
	var seabankPayment = document.getElementById('seabank-payment');
	var copySeabankButton = document.getElementById('copy-seabank');
	var seabankCopyStatus = document.getElementById('seabank-copy-status');
	var submitButton = document.getElementById('place-order');
	var formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
	function rupiah(value) { return 'Rp' + formatter.format(value); }
	function getSelectedEntries() { return Object.entries(cart).filter(function (entry) { return selectedIds.has(entry[0]) && entry[1] && Number(entry[1].qty) > 0; }); }
	function getSelectedSubtotal() { return getSelectedEntries().reduce(function (total, entry) { var product = catalogById[entry[0]]; return total + (Number(product ? product.harga_aktif : entry[1].price) * Number(entry[1].qty)); }, 0); }
	function getVoucherDiscount(subtotal) {
		if (!appliedVoucher || subtotal < Number(appliedVoucher.minimal_belanja)) return 0;
		var discount = appliedVoucher.jenis_diskon === 'persentase' ? subtotal * Number(appliedVoucher.nilai_diskon) / 100 : Number(appliedVoucher.nilai_diskon);
		if (appliedVoucher.maksimal_diskon !== null) discount = Math.min(discount, Number(appliedVoucher.maksimal_diskon));
		return Math.min(discount, subtotal);
	}
	function renderCartItems() {
		itemsElement.innerHTML = '';
		var entries = Object.entries(cart).filter(function (entry) { return entry[1] && Number(entry[1].qty) > 0; });
		if (!entries.length) {
			itemsElement.innerHTML = '<div class="checkout-empty">Keranjang kosong. <a href="beranda.php">Pilih produk dahulu.</a></div>';
			if (submitButton) submitButton.disabled = true;
			return;
		}
		entries.forEach(function (entry) {
			var id = entry[0];
			var item = entry[1];
			var product = catalogById[id] || {};
			var quantity = Math.floor(Number(item.qty));
			var price = Number(product.harga_aktif || item.price || 0);
			var row = document.createElement('article');
			row.className = 'checkout-cart-item';
			var checked = document.createElement('input');
			checked.type = 'checkbox'; checked.checked = selectedIds.has(id); checked.setAttribute('aria-label', 'Pilih ' + (product.nama_produk || item.name || id));
			checked.addEventListener('change', function () { checked.checked ? selectedIds.add(id) : selectedIds.delete(id); updateSummary(); });
			var image = document.createElement('div'); image.className = 'checkout-product-image';
			if (product.gambar) { var imageElement = document.createElement('img'); imageElement.src = product.gambar; imageElement.alt = product.nama_produk || item.name || ''; image.appendChild(imageElement); } else { var icon = document.createElement('span'); icon.textContent = '☕'; image.appendChild(icon); }
			var info = document.createElement('div'); info.className = 'checkout-product-info';
			var name = document.createElement('strong'); name.textContent = product.nama_produk || item.name || id;
			var description = document.createElement('small'); description.textContent = product.deskripsi || 'Menu pilihan SIBROMO';
			var itemPrice = document.createElement('b'); itemPrice.textContent = rupiah(price * quantity);
			info.appendChild(name); info.appendChild(description);
			var itemNote = String(item.note || '').trim();
			if (itemNote) {
				var noteBox = document.createElement('div'); noteBox.className = 'checkout-item-note';
				var noteTitle = document.createElement('strong'); noteTitle.textContent = 'Catatan Pesanan';
				var noteText = document.createElement('span'); noteText.textContent = itemNote;
				noteBox.appendChild(noteTitle); noteBox.appendChild(noteText); info.appendChild(noteBox);
			}
			info.appendChild(itemPrice);
			var actions = document.createElement('div'); actions.className = 'checkout-item-actions';
			var remove = document.createElement('button'); remove.type = 'button'; remove.className = 'checkout-remove'; remove.textContent = '♲'; remove.setAttribute('aria-label', 'Hapus ' + (product.nama_produk || item.name || id));
			remove.addEventListener('click', function () { delete cart[id]; selectedIds.delete(id); saveCart(); renderCartItems(); updateSummary(); });
			var quantityControl = document.createElement('div'); quantityControl.className = 'checkout-qty';
			var minus = document.createElement('button'); minus.type = 'button'; minus.textContent = '−'; minus.setAttribute('aria-label', 'Kurangi jumlah');
			var quantityText = document.createElement('span'); quantityText.textContent = quantity;
			var plus = document.createElement('button'); plus.type = 'button'; plus.textContent = '+'; plus.setAttribute('aria-label', 'Tambah jumlah');
			minus.addEventListener('click', function () { if (quantity <= 1) { delete cart[id]; selectedIds.delete(id); } else { cart[id].qty = quantity - 1; } saveCart(); renderCartItems(); updateSummary(); });
			plus.addEventListener('click', function () { cart[id].qty = Math.min(quantity + 1, 99); saveCart(); renderCartItems(); updateSummary(); });
			quantityControl.appendChild(minus); quantityControl.appendChild(quantityText); quantityControl.appendChild(plus); actions.appendChild(remove); actions.appendChild(quantityControl);
			row.appendChild(checked); row.appendChild(image); row.appendChild(info); row.appendChild(actions); itemsElement.appendChild(row);
		});
		if (submitButton) submitButton.disabled = getSelectedEntries().length === 0;
		selectAll.checked = entries.every(function (entry) { return selectedIds.has(entry[0]); });
	}
	function updateSummary() {
		var shippingOption = document.querySelector('[name="id_pengiriman"]:checked');
		var paymentOption = document.querySelector('[name="id_pembayaran"]:checked');
		var subtotal = getSelectedSubtotal();
		var discount = getVoucherDiscount(subtotal);
		var delivery = shippingOption && shippingOption.dataset.type === 'diantar';
		if (addressField) addressField.hidden = !delivery;
		if (distanceField) distanceField.hidden = !delivery;
		if (addressInput) addressInput.required = Boolean(delivery);
		if (distanceInput) distanceInput.required = Boolean(delivery);
		var shippingTotal = delivery ? Math.ceil(Number(shippingOption.dataset.rate || 0) * Number(distanceInput.value || 0)) : 0;
		var paymentFee = paymentOption ? Number(paymentOption.dataset.fee || 0) : 0;
		var grandTotal = Math.max(0, subtotal - discount) + shippingTotal + paymentFee;
		subtotalElement.textContent = rupiah(subtotal);
		discountElement.textContent = '-' + rupiah(discount);
		shippingElement.textContent = rupiah(shippingTotal);
		feeElement.textContent = rupiah(paymentFee);
		totalElement.textContent = rupiah(grandTotal);
		stickyTotal.textContent = rupiah(grandTotal);
		if (paymentInstruction) paymentInstruction.textContent = paymentOption ? paymentOption.dataset.instruction : '';
		var paymentCategory = paymentOption ? paymentOption.dataset.category : '';
		var paymentMethod = paymentOption ? paymentOption.dataset.method.toLowerCase() : '';
		if (qrisPayment) qrisPayment.hidden = paymentMethod.indexOf('qris') === -1;
		if (seabankPayment) seabankPayment.hidden = paymentCategory !== 'transfer_manual';
	}
	function copyTextFallback(value) {
		var temporaryInput = document.createElement('textarea');
		temporaryInput.value = value;
		temporaryInput.setAttribute('readonly', '');
		temporaryInput.style.position = 'fixed';
		temporaryInput.style.opacity = '0';
		document.body.appendChild(temporaryInput);
		temporaryInput.select();
		var copied = document.execCommand('copy');
		temporaryInput.remove();
		return copied;
	}
	if (copySeabankButton) copySeabankButton.addEventListener('click', function () {
		var accountNumber = copySeabankButton.dataset.account;
		var clipboardAvailable = navigator.clipboard && navigator.clipboard.writeText;
		if (!clipboardAvailable) {
			seabankCopyStatus.textContent = copyTextFallback(accountNumber)
				? 'Nomor rekening berhasil disalin.'
				: 'Nomor rekening tidak dapat disalin.';
			return;
		}
		navigator.clipboard.writeText(accountNumber).then(function () {
			seabankCopyStatus.textContent = 'Nomor rekening berhasil disalin.';
		}).catch(function () {
			seabankCopyStatus.textContent = copyTextFallback(accountNumber)
				? 'Nomor rekening berhasil disalin.'
				: 'Nomor rekening tidak dapat disalin.';
		});
	});
	selectAll.addEventListener('change', function () { Object.keys(cart).forEach(function (id) { selectAll.checked ? selectedIds.add(id) : selectedIds.delete(id); }); renderCartItems(); updateSummary(); });
	shippingOptions.forEach(function (option) { option.addEventListener('change', updateSummary); });
	paymentOptions.forEach(function (option) { option.addEventListener('change', updateSummary); });
	if (distanceInput) distanceInput.addEventListener('input', updateSummary);
	if (savedAddress) savedAddress.addEventListener('change', function () { var option = savedAddress.options[savedAddress.selectedIndex]; addressInput.value = option.value === 'new' ? '' : option.getAttribute('data-address') || ''; });
	Array.prototype.forEach.call(form.querySelectorAll('[name="action"]'), function (actionButton) { actionButton.addEventListener('click', function () { lastAction = actionButton.value; }); });
	renderCartItems();
	updateSummary();
	form.addEventListener('submit', function (event) {
		var selectedEntries = getSelectedEntries();
		var action = event.submitter ? event.submitter.value : lastAction;
		if (!selectedEntries.length && action !== 'remove_voucher') {
			event.preventDefault();
			return;
		}
		document.getElementById('cart-json').value = JSON.stringify(objectFromEntries(selectedEntries.map(function (entry) { return [entry[0], { qty: Math.floor(Number(entry[1].qty)), note: String(entry[1].note || '').trim().slice(0, 500) }]; })));
		if (action === 'place_order') {
			submitButton.disabled = true;
			submitButton.textContent = 'Memproses pesanan...';
		}
	});
}());
</script>
<?php endif; ?>
<?php if ($success_order): ?>
<script>
(function () {
	var cartStorageKey = document.body.dataset.cartStorageKey;
	var cart = {};
	try { cart = JSON.parse(localStorage.getItem(cartStorageKey) || '{}'); } catch (error) { cart = {}; }
	<?= json_encode($success_order['items']) ?>.forEach(function (id) { delete cart[id]; });
	try { localStorage.setItem(cartStorageKey, JSON.stringify(cart)); localStorage.removeItem('sibromo_cart'); } catch (error) {}
}());
</script>
<?php endif; ?>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
