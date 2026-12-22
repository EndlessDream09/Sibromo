<?php
date_default_timezone_set('Asia/Jakarta');
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['kasir_id'])) {
	header('Location: login.php');
	exit;
}

function pos_h(?string $value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function pos_id(string $prefix): string
{
	return $prefix . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
}

function pos_money(float $amount): string
{
	return 'Rp' . number_format($amount, 0, ',', '.');
}

if (empty($_SESSION['pos_csrf'])) {
	$_SESSION['pos_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$restore_cart = [];
$success_order_id = trim($_GET['order'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$transaction_started = false;
	$cart_payload = (string) ($_POST['cart_json'] ?? '');
	$decoded_cart = json_decode($cart_payload, true);
	if (is_array($decoded_cart)) {
		$restore_cart = $decoded_cart;
	}

	try {
		if (!hash_equals($_SESSION['pos_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi kasir kedaluwarsa. Muat ulang halaman lalu coba kembali.');
		}
		if (!is_array($decoded_cart) || !$decoded_cart || count($decoded_cart) > 40) {
			throw new RuntimeException('Keranjang kosong atau jumlah item tidak valid.');
		}

		$quantities = [];
		$item_notes = [];
		foreach ($decoded_cart as $line) {
			if (!is_array($line)) {
				throw new RuntimeException('Data keranjang tidak valid.');
			}
			$product_id = trim((string) ($line['id'] ?? ''));
			$quantity = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT);
			if ($product_id === '' || strlen($product_id) > 20 || $quantity === false || $quantity < 1 || $quantity > 99) {
				throw new RuntimeException('Jumlah atau produk pada keranjang tidak valid.');
			}
			$note_values = $line['notes'] ?? ($line['note'] ?? []);
			if (is_string($note_values)) {
				$note_values = preg_split('/\r\n|\r|\n/', $note_values);
			}
			if (!is_array($note_values)) {
				throw new RuntimeException('Format catatan menu tidak valid.');
			}
			$note_lines = [];
			foreach ($note_values as $note_value) {
				if (!is_scalar($note_value)) {
					throw new RuntimeException('Format catatan menu tidak valid.');
				}
				$note_value = trim((string) $note_value);
				if ($note_value !== '') {
					$note_lines[] = $note_value;
				}
			}
			$item_note = implode("\n", $note_lines);
			if (mb_strlen($item_note, 'UTF-8') > 500) {
				throw new RuntimeException('Catatan setiap menu maksimal 500 karakter.');
			}
			$quantities[$product_id] = ($quantities[$product_id] ?? 0) + $quantity;
			if ($quantities[$product_id] > 99) {
				throw new RuntimeException('Maksimal pembelian setiap produk adalah 99 item.');
			}
			if ($item_note !== '') {
				$combined_note = trim(($item_notes[$product_id] ?? '') . "\n" . $item_note);
				if (mb_strlen($combined_note, 'UTF-8') > 500) {
					throw new RuntimeException('Gabungan catatan setiap menu maksimal 500 karakter.');
				}
				$item_notes[$product_id] = $combined_note;
			}
		}

		$payment_id = trim($_POST['id_pembayaran'] ?? '');
		$koneksi->begin_transaction();
		$transaction_started = true;

		$payment_query = $koneksi->prepare('SELECT id_pembayaran, nama_metode, biaya_admin FROM metode_pembayaran WHERE id_pembayaran = ? AND status_aktif = 1 LIMIT 1');
		$payment_query->bind_param('s', $payment_id);
		$payment_query->execute();
		$payment = $payment_query->get_result()->fetch_assoc();
		$payment_query->close();
		if (!$payment) {
			throw new RuntimeException('Pilih metode pembayaran yang masih aktif.');
		}

		$shipping_result = $koneksi->query("SELECT id_pengiriman FROM metode_pengiriman WHERE jenis_layanan = 'ambil_sendiri' AND status_aktif = 1 ORDER BY id_pengiriman LIMIT 1");
		$shipping = $shipping_result->fetch_assoc();
		if (!$shipping) {
			throw new RuntimeException('Metode ambil di kedai belum tersedia di database.');
		}
		$shipping_id = $shipping['id_pengiriman'];

		$verified_items = [];
		$total_products = 0.0;
		foreach ($quantities as $product_id => $quantity) {
			$product_query = $koneksi->prepare('SELECT id_produk, nama_produk, harga_aktif, stok_terkini FROM produk WHERE id_produk = ? AND is_deleted = 0 FOR UPDATE');
			$product_query->bind_param('s', $product_id);
			$product_query->execute();
			$product = $product_query->get_result()->fetch_assoc();
			$product_query->close();
			if (!$product) {
				throw new RuntimeException('Salah satu produk sudah tidak tersedia. Perbarui pilihan produk.');
			}
			if ($quantity > (int) $product['stok_terkini']) {
				throw new RuntimeException('Stok ' . $product['nama_produk'] . ' tidak mencukupi. Sisa stok: ' . (int) $product['stok_terkini'] . '.');
			}
			$unit_price = (float) $product['harga_aktif'];
			$total_products += $unit_price * $quantity;
			$verified_items[] = [
				'id' => $product['id_produk'],
				'name' => $product['nama_produk'],
				'qty' => $quantity,
				'price' => $unit_price,
				'note' => $item_notes[$product_id] ?? ''
			];
		}

		$customer_id = trim($_POST['id_pelanggan'] ?? '');
		if ($customer_id === '') {
			$customer_name = trim($_POST['nama_walkin'] ?? '');
			$customer_phone = preg_replace('/[^0-9+]/', '', trim($_POST['telepon_walkin'] ?? ''));
			if ($customer_name === '' || strlen($customer_name) > 100 || strlen($customer_phone) < 8 || strlen($customer_phone) > 20) {
				throw new RuntimeException('Nama dan nomor WhatsApp pelanggan umum wajib diisi dengan benar.');
			}

			$customer_lookup = $koneksi->prepare('SELECT id_pelanggan FROM pelanggan WHERE no_whatsapp = ? LIMIT 1 FOR UPDATE');
			$customer_lookup->bind_param('s', $customer_phone);
			$customer_lookup->execute();
			$existing_customer = $customer_lookup->get_result()->fetch_assoc();
			$customer_lookup->close();

			if ($existing_customer) {
				$customer_id = $existing_customer['id_pelanggan'];
			} else {
				$customer_id = 'PLG' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
				$customer_email = 'kasir+' . strtolower(substr($customer_id, 3)) . '@walkin.sibromo.local';
				$customer_password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
				$points = 0;
				$customer_type = 'reguler';
				$customer_insert = $koneksi->prepare('INSERT INTO pelanggan (id_pelanggan, nama_lengkap, email, no_whatsapp, password_hash, bromo_point, tipe_pelanggan) VALUES (?, ?, ?, ?, ?, ?, ?)');
				$customer_insert->bind_param('sssssis', $customer_id, $customer_name, $customer_email, $customer_phone, $customer_password, $points, $customer_type);
				$customer_insert->execute();
				$customer_insert->close();
			}
		} else {
			$customer_lookup = $koneksi->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ? LIMIT 1 FOR UPDATE');
			$customer_lookup->bind_param('s', $customer_id);
			$customer_lookup->execute();
			$existing_customer = $customer_lookup->get_result()->fetch_assoc();
			$customer_lookup->close();
			if (!$existing_customer) {
				throw new RuntimeException('Pelanggan tidak ditemukan. Muat ulang daftar pelanggan.');
			}
			$customer_id = $existing_customer['id_pelanggan'];
		}

		$order_id = pos_id('ORD');
		$cashier_name = trim((string) ($_SESSION['kasir_nama'] ?? 'Kasir'));
		$snapshot_address = 'Transaksi POS Kasir | ' . $cashier_name . ' #' . (string) $_SESSION['kasir_id'];
		$shipping_cost = 0.0;
		$distance = 0.0;
		$admin_fee = (float) $payment['biaya_admin'];
		$discount = 0.0;
		$grand_total = $total_products + $admin_fee;
		$status = 'selesai';
		$voucher_id = null;

		$order_insert = $koneksi->prepare('INSERT INTO pesanan (id_pesanan, id_pelanggan, id_pengiriman, id_pembayaran, id_voucher, snapshot_alamat, jarak_pengiriman_km, total_produk, biaya_ongkir, biaya_admin, diskon_voucher, grand_total, status_pesanan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
		$order_insert->bind_param('ssssssdddddds', $order_id, $customer_id, $shipping_id, $payment_id, $voucher_id, $snapshot_address, $distance, $total_products, $shipping_cost, $admin_fee, $discount, $grand_total, $status);
		$order_insert->execute();
		$order_insert->close();

		foreach ($verified_items as $item) {
			$detail_id = pos_id('DTL');
			$item_note = $item['note'];
			$detail_insert = $koneksi->prepare('INSERT INTO detail_pesanan (id_detail, id_pesanan, id_produk, nama_produk_snapshot, qty, harga_snapshot, catatan_item) VALUES (?, ?, ?, ?, ?, ?, ?)');
			$detail_insert->bind_param('ssssids', $detail_id, $order_id, $item['id'], $item['name'], $item['qty'], $item['price'], $item_note);
			$detail_insert->execute();
			$detail_insert->close();

			$stock_update = $koneksi->prepare('UPDATE produk SET stok_terkini = stok_terkini - ? WHERE id_produk = ? AND stok_terkini >= ?');
			$stock_update->bind_param('isi', $item['qty'], $item['id'], $item['qty']);
			$stock_update->execute();
			if ($stock_update->affected_rows !== 1) {
				$stock_update->close();
				throw new RuntimeException('Stok berubah saat transaksi disimpan. Periksa kembali keranjang.');
			}
			$stock_update->close();

			$mutation_id = pos_id('MUT');
			$mutation_note = 'Stok keluar untuk transaksi POS ' . $order_id;
			$mutation_insert = $koneksi->prepare("INSERT INTO mutasi_stok (id_mutasi, id_produk, tipe_mutasi, qty, id_referensi, keterangan) VALUES (?, ?, 'keluar', ?, ?, ?)");
			$mutation_insert->bind_param('ssiss', $mutation_id, $item['id'], $item['qty'], $order_id, $mutation_note);
			$mutation_insert->execute();
			$mutation_insert->close();
		}

		$tracking_id = pos_id('TRK');
		$tracking_note = 'Transaksi kasir selesai dan pembayaran dicatat melalui ' . $payment['nama_metode'] . '.';
		$tracking_insert = $koneksi->prepare('INSERT INTO riwayat_lacak_pesanan (id_lacak, id_pesanan, status_update) VALUES (?, ?, ?)');
		$tracking_insert->bind_param('sss', $tracking_id, $order_id, $tracking_note);
		$tracking_insert->execute();
		$tracking_insert->close();

		$koneksi->commit();
		$transaction_started = false;
		unset($_SESSION['pos_csrf']);
		header('Location: pos.php?order=' . rawurlencode($order_id) . '&print=1');
		exit;
	} catch (Throwable $exception) {
		if ($transaction_started) {
			$koneksi->rollback();
		}
		if ($exception instanceof RuntimeException) {
			$error = $exception->getMessage();
		} else {
			error_log('POS transaction failed: ' . $exception->getMessage());
			$error = 'Transaksi gagal disimpan. Periksa koneksi database lalu coba kembali.';
		}
	}
}

$receipt = null;
$receipt_items = [];
if ($success_order_id !== '') {
	$receipt_query = $koneksi->prepare("SELECT p.id_pesanan, p.waktu_pesanan, p.snapshot_alamat, p.total_produk, p.biaya_admin, p.grand_total, p.status_pesanan, c.nama_lengkap, c.no_whatsapp, m.nama_metode FROM pesanan p LEFT JOIN pelanggan c ON c.id_pelanggan = p.id_pelanggan LEFT JOIN metode_pembayaran m ON m.id_pembayaran = p.id_pembayaran WHERE p.id_pesanan = ? AND p.snapshot_alamat LIKE 'Transaksi POS Kasir | %' LIMIT 1");
	$receipt_query->bind_param('s', $success_order_id);
	$receipt_query->execute();
	$receipt = $receipt_query->get_result()->fetch_assoc();
	$receipt_query->close();

	if ($receipt) {
		$receipt_items_query = $koneksi->prepare('SELECT nama_produk_snapshot, qty, harga_snapshot, catatan_item FROM detail_pesanan WHERE id_pesanan = ? ORDER BY id_detail');
		$receipt_items_query->bind_param('s', $success_order_id);
		$receipt_items_query->execute();
		$receipt_items = $receipt_items_query->get_result()->fetch_all(MYSQLI_ASSOC);
		$receipt_items_query->close();
	}
}

$products = $koneksi->query("SELECT p.id_produk, p.nama_produk, p.harga_aktif, p.stok_terkini, p.id_kategori, k.nama_kategori FROM produk p LEFT JOIN kategori_produk k ON k.id_kategori = p.id_kategori WHERE p.is_deleted = 0 ORDER BY k.nama_kategori, p.nama_produk")->fetch_all(MYSQLI_ASSOC);
$categories = $koneksi->query("SELECT DISTINCT k.id_kategori, k.nama_kategori FROM kategori_produk k INNER JOIN produk p ON p.id_kategori = k.id_kategori WHERE p.is_deleted = 0 ORDER BY k.nama_kategori")->fetch_all(MYSQLI_ASSOC);
$customers = $koneksi->query('SELECT id_pelanggan, nama_lengkap, no_whatsapp FROM pelanggan ORDER BY nama_lengkap')->fetch_all(MYSQLI_ASSOC);
$payments = $koneksi->query('SELECT id_pembayaran, nama_metode, kategori, biaya_admin FROM metode_pembayaran WHERE status_aktif = 1 ORDER BY kategori, nama_metode')->fetch_all(MYSQLI_ASSOC);
$daily = $koneksi->query("SELECT COUNT(*) AS orders_today, COALESCE(SUM(grand_total), 0) AS sales_today FROM pesanan WHERE snapshot_alamat LIKE 'Transaksi POS Kasir | %' AND DATE(waktu_pesanan) = CURDATE() AND status_pesanan <> 'dibatalkan'")->fetch_assoc();
$default_payment_id = '';
foreach ($payments as $method) {
	if ($method['kategori'] === 'tunai') {
		$default_payment_id = $method['id_pembayaran'];
		break;
	}
}
if ($default_payment_id === '' && $payments) {
	$default_payment_id = $payments[0]['id_pembayaran'];
}
$cashier_name = (string) ($_SESSION['kasir_nama'] ?? 'Kasir');
$initial_cart_json = json_encode($restore_cart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#f4f1eb">
	<title>Kasir POS | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260925">
	<style>
		:root { --pos-ink: #332821; --pos-muted: #8a796f; --pos-line: #eaded4; --pos-paper: #fffaf6; --pos-bg: #f8f3ee; --pos-green: #925735; --pos-green-dark: #3b2117; --pos-orange: #c77858; }
		html { min-height: 100%; background: var(--pos-bg); }
		body.pos-body { min-height: 100vh; background: var(--pos-bg); color: var(--pos-ink); font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
		.pos-shell { width: min(1500px, 100%); margin: 0 auto; padding: 0 28px 35px; }
		.pos-header { display: flex; align-items: center; justify-content: space-between; gap: 18px; min-height: 76px; border-bottom: 1px solid var(--pos-line); }
		.pos-brand { display: flex; align-items: center; gap: 11px; color: var(--pos-ink); font-size: 14px; font-weight: 800; }
		.pos-brand-mark { display: grid; width: 37px; height: 37px; place-items: center; border-radius: 11px; background: var(--pos-green-dark); color: #fff; font-size: 15px; }
		.pos-brand small { display: block; margin-top: 3px; color: var(--pos-muted); font-size: 10px; font-weight: 500; }
		.pos-header-right { display: flex; align-items: center; gap: 17px; }
		.pos-nav { display: flex; gap: 5px; }
		.pos-nav a { border-radius: 7px; padding: 9px 12px; color: var(--pos-muted); font-size: 11px; font-weight: 700; }
		.pos-nav a.active, .pos-nav a:hover { background: #f3e0d3; color: var(--pos-green-dark); }
		.pos-user { display: flex; align-items: center; gap: 9px; border-left: 1px solid var(--pos-line); padding-left: 17px; }
		.pos-user-avatar { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 50%; background: #d89b7d; color: #fff; font-size: 11px; font-weight: 800; }
		.pos-user strong, .pos-user small { display: block; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.pos-user strong { font-size: 10px; }
		.pos-user small { margin-top: 3px; color: var(--pos-muted); font-size: 9px; }
		.pos-logout { display: grid; width: 34px; height: 34px; place-items: center; border: 1px solid var(--pos-line); border-radius: 8px; color: var(--pos-muted); font-size: 15px; }
		.pos-heading { display: flex; align-items: end; justify-content: space-between; gap: 20px; padding: 25px 0 20px; }
		.pos-kicker { margin: 0 0 6px; color: var(--pos-green); font-size: 9px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
		.pos-heading h1 { margin: 0; color: var(--pos-ink); font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 27px; font-weight: 800; letter-spacing: 0; line-height: 1.2; }
		.pos-heading p { margin: 6px 0 0; color: var(--pos-muted); font-size: 11px; }
		.pos-stats { display: flex; align-items: center; gap: 21px; }
		.pos-stat { min-width: 104px; border-left: 1px solid var(--pos-line); padding-left: 15px; }
		.pos-stat span, .pos-stat strong { display: block; }
		.pos-stat span { color: var(--pos-muted); font-size: 9px; }
		.pos-stat strong { margin-top: 4px; font-size: 14px; }
		.pos-alert { margin-bottom: 15px; border: 1px solid #edc5b6; border-radius: 8px; padding: 11px 14px; background: #fff4ed; color: #8d442d; font-size: 11px; line-height: 1.5; }
		.pos-alert.success { border-color: #c9dfd0; background: #edf6ef; color: #2b6448; }
		.pos-success-content { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
		.pos-success-actions { display: flex; flex: 0 0 auto; align-items: center; gap: 7px; }
		.pos-success-actions button, .pos-success-actions a { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; border: 1px solid #c9dfd0; border-radius: 6px; padding: 0 11px; background: #fff; color: #315d43; font: inherit; font-size: 10px; font-weight: 800; cursor: pointer; }
		.pos-success-actions a.primary { border-color: #3b2117; background: #3b2117; color: #fff; }
		.pos-success-actions button:hover, .pos-success-actions a:hover { filter: brightness(.96); }
		.pos-receipt { display: none; }
		.pos-layout { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(330px, .8fr); align-items: start; gap: 18px; }
		.pos-catalog, .pos-cart { min-width: 0; border: 1px solid var(--pos-line); border-radius: 10px; background: var(--pos-paper); }
		.pos-catalog { padding: 18px; }
		.pos-toolbar { display: flex; align-items: center; gap: 9px; margin-bottom: 16px; }
		.pos-search-wrap { position: relative; flex: 1; min-width: 100px; }
		.pos-search-icon { position: absolute; top: 50%; left: 12px; color: #89958d; font-size: 15px; transform: translateY(-50%); pointer-events: none; }
		.pos-search, .pos-category, .pos-field { width: 100%; min-height: 42px; border: 1px solid var(--pos-line); border-radius: 7px; outline: none; background: #fff; color: var(--pos-ink); font-size: 11px; }
		.pos-search { padding: 0 12px 0 36px; }
		.pos-category { width: 168px; padding: 0 10px; }
		.pos-search:focus, .pos-category:focus, .pos-field:focus { border-color: var(--pos-green); box-shadow: 0 0 0 3px rgba(36, 92, 73, .11); }
		.pos-product-count { flex: 0 0 auto; color: var(--pos-muted); font-size: 9px; }
		.pos-product-grid { display: grid; grid-template-columns: minmax(0, 1fr); }
		.pos-product { display: grid; min-width: 0; grid-template-columns: minmax(0, 1fr) auto; align-items: center; border-bottom: 1px solid #efe6df; padding: 12px 3px; background: transparent; }
		.pos-product:last-child { border-bottom: 0; }
		.pos-product:hover { background: #fcf5ef; }
		.pos-product-info { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 15px; }
		.pos-product-copy { min-width: 0; }
		.pos-product-actions { display: flex; flex: 0 0 auto; align-items: center; gap: 12px; }
		.pos-product-category { display: block; overflow: hidden; margin-bottom: 5px; color: var(--pos-muted); font-size: 8px; text-overflow: ellipsis; white-space: nowrap; }
		.pos-product-name { margin: 0; overflow: hidden; color: var(--pos-ink); font-size: 12px; font-weight: 700; line-height: 1.35; text-overflow: ellipsis; }
		.pos-product-price { color: var(--pos-green-dark); font-size: 11px; font-weight: 800; white-space: nowrap; }
		.pos-stock { margin-top: 5px; color: #a28f84; font-size: 8px; }
		.pos-add { display: grid; width: 31px; height: 31px; flex: 0 0 31px; place-items: center; border: 0; border-radius: 7px; background: var(--pos-green-dark); color: #fff; font-size: 18px; line-height: 1; cursor: pointer; }
		.pos-add:hover { background: var(--pos-green-dark); }
		.pos-add:disabled { background: #eaded4; color: #a28f84; cursor: not-allowed; }
		.pos-empty { grid-column: 1 / -1; padding: 40px 15px; color: var(--pos-muted); font-size: 11px; text-align: center; }
		.pos-cart { position: sticky; top: 15px; overflow: hidden; }
		.pos-cart-heading { display: flex; align-items: center; justify-content: space-between; padding: 16px 17px; border-bottom: 1px solid var(--pos-line); }
		.pos-cart-heading h2 { margin: 0; font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 14px; font-weight: 800; letter-spacing: 0; }
		.pos-cart-badge { display: grid; min-width: 24px; height: 24px; place-items: center; border-radius: 6px; padding: 0 6px; background: #f3e0d3; color: var(--pos-green-dark); font-size: 10px; font-weight: 800; }
		.pos-cart-lines { display: grid; max-height: 290px; overflow-y: auto; padding: 0 16px; -webkit-overflow-scrolling: touch; }
		.pos-cart-line { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 7px 10px; padding: 13px 0; border-bottom: 1px solid #edf0ec; }
		.pos-cart-line-name { overflow: hidden; color: var(--pos-ink); font-size: 10px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
		.pos-cart-line-total { color: var(--pos-ink); font-size: 10px; font-weight: 800; white-space: nowrap; }
		.pos-cart-line-unit { margin-top: 4px; color: var(--pos-muted); font-size: 9px; }
		.pos-qty { display: inline-flex; align-items: center; gap: 9px; }
		.pos-qty button { display: grid; width: 25px; height: 25px; place-items: center; border: 1px solid var(--pos-line); border-radius: 6px; background: #fff; color: var(--pos-ink); font-size: 14px; cursor: pointer; }
		.pos-qty button:hover { border-color: var(--pos-green); color: var(--pos-green); }
		.pos-qty output { min-width: 12px; color: var(--pos-ink); font-size: 10px; font-weight: 700; text-align: center; }
		.pos-qty { grid-column: 1 / -1; }
		.pos-item-note-wrap { grid-column: 1 / -1; }
		.pos-item-note-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 4px 8px; margin-bottom: 8px; }
		.pos-item-note-label { display: block; margin-bottom: 5px; color: #8a796f; font-size: 8px; font-weight: 700; }
		.pos-item-note { display: block; width: 100%; min-height: 46px; resize: vertical; border: 1px solid var(--pos-line); border-radius: 6px; padding: 8px 9px; outline: none; background: #fffdfa; color: var(--pos-ink); font: 10px/1.45 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
		.pos-item-note:focus { border-color: var(--pos-green); box-shadow: 0 0 0 3px rgba(146, 87, 53, .11); }
		.pos-item-note::placeholder { color: #b6a89e; }
		.pos-item-note-label { grid-column: 1 / -1; }
		.pos-note-remove { min-height: 38px; border: 1px solid var(--pos-line); border-radius: 6px; padding: 0 9px; background: #fffaf6; color: #8a796f; cursor: pointer; }
		.pos-note-remove:hover { border-color: #d89b7d; color: #6a3c2a; }
		.pos-note-add { min-height: 34px; border: 1px solid #e8d4c5; border-radius: 6px; padding: 0 10px; background: #fcf5ef; color: #6a3c2a; font-weight: 700; cursor: pointer; }
		.pos-note-add:hover { background: #f3e0d3; }
		.pos-cart-empty { padding: 25px 5px; color: #929c95; font-size: 10px; text-align: center; }
		.pos-cart-empty span { display: block; margin-bottom: 7px; color: #d8c8bb; font-size: 24px; }
		.pos-cart-fields { display: grid; gap: 12px; padding: 15px 17px 0; }
		.pos-label { display: block; margin-bottom: 6px; color: #59675e; font-size: 9px; font-weight: 800; }
		.pos-field { min-height: 38px; padding: 0 10px; font-size: 10px; }
		.pos-field::placeholder { color: #a3aca5; }
		.pos-guest-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
		.pos-guest-fields[hidden] { display: none; }
		.pos-summary { display: grid; gap: 8px; margin: 15px 17px 0; padding: 13px 0; border-top: 1px solid var(--pos-line); }
		.pos-summary-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--pos-muted); font-size: 10px; }
		.pos-summary-row strong { color: var(--pos-ink); font-weight: 700; }
		.pos-summary-total { padding-top: 7px; color: var(--pos-ink); font-size: 11px; font-weight: 800; }
		.pos-summary-total strong { color: var(--pos-green-dark); font-size: 18px; }
		.pos-submit { width: calc(100% - 34px); min-height: 45px; margin: 0 17px 17px; border: 0; border-radius: 7px; background: var(--pos-green); color: #fff; font-size: 11px; font-weight: 800; cursor: pointer; }
		.pos-submit:hover { background: var(--pos-green-dark); }
		.pos-submit:disabled { background: #bdc9c0; cursor: not-allowed; }
		.pos-mobile-bar { display: none; }
		.pos-footer { padding: 18px 0 0; color: #89958d; font-size: 9px; text-align: center; }
		:focus-visible { outline: 3px solid #d28a58; outline-offset: 2px; }
		.pos-receipt { color: #171717; font: 11px/1.4 Arial, Helvetica, sans-serif; }
		.pos-receipt-header { margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px dashed #777; text-align: center; }
		.pos-receipt-header h1 { margin: 0; font: 700 20px/1.2 Arial, Helvetica, sans-serif; letter-spacing: 1px; }
		.pos-receipt-header p { margin: 4px 0 0; font-size: 10px; }
		.pos-receipt-meta { display: grid; gap: 3px; margin-bottom: 11px; }
		.pos-receipt-meta div, .pos-receipt-total div { display: flex; justify-content: space-between; gap: 10px; }
		.pos-receipt-meta span:first-child, .pos-receipt-total span:first-child { color: #555; }
		.pos-receipt-items { width: 100%; min-width: 0; table-layout: fixed; border-collapse: collapse; }
		.pos-receipt-items td { padding: 5px 0; vertical-align: top; font: 11px/1.4 Arial, Helvetica, sans-serif; }
		.pos-receipt-items tr:first-child td { border-top: 1px dashed #777; }
		.pos-receipt-items tr:last-child td { border-bottom: 1px dashed #777; }
		.pos-receipt-item-name { font-weight: 700; }
		.pos-receipt-item-meta { color: #444; font-size: 10px; }
		.pos-receipt-item-price { text-align: right; white-space: nowrap; }
		.pos-receipt-note { margin-top: 3px; color: #444; font-size: 10px; white-space: pre-line; }
		.pos-receipt-total { display: grid; width: 72%; gap: 4px; margin: 9px 0 0 auto; }
		.pos-receipt-total .grand { margin-top: 4px; padding-top: 7px; border-top: 1px solid #222; font-size: 15px; font-weight: 700; }
		.pos-receipt-footer { margin-top: 14px; padding-top: 9px; border-top: 1px dashed #777; text-align: center; font-size: 10px; }
		@media print {
			@page { margin: 5mm; }
			html, body { min-height: 0 !important; background: #fff !important; }
			body * { visibility: hidden !important; }
			.pos-shell { display: block !important; width: 72mm; min-height: 0; margin: 0; padding: 0; overflow: visible !important; }
			.pos-shell > :not(.pos-receipt), .pos-mobile-bar { display: none !important; }
			.pos-receipt, .pos-receipt * { visibility: visible !important; }
			.pos-receipt { position: static; display: block !important; width: 72mm; max-width: 100%; margin: 0; padding: 0; border: 0; background: #fff; color: #111; font: 11px/1.4 Arial, Helvetica, sans-serif; }
		}
		@media (max-width: 1080px) {
			.pos-layout { grid-template-columns: minmax(0, 1.35fr) minmax(300px, .8fr); gap: 12px; }
			.pos-product-grid { grid-template-columns: minmax(0, 1fr); }
			.pos-shell { padding-right: 20px; padding-left: 20px; }
		}
		@media (max-width: 760px) {
			.pos-shell { padding: 0 14px 96px; }
			.pos-header { min-height: 64px; }
			.pos-brand { font-size: 12px; }
			.pos-brand-mark { width: 33px; height: 33px; }
			.pos-header-right { gap: 6px; }
			.pos-nav a { padding: 8px 9px; font-size: 10px; }
			.pos-user { gap: 0; border: 0; padding: 0; }
			.pos-user > div:last-child { display: none; }
			.pos-logout { width: 32px; height: 32px; }
			.pos-heading { align-items: flex-start; padding: 19px 0 15px; }
			.pos-heading h1 { font-size: 23px; }
			.pos-heading p { max-width: 210px; font-size: 10px; }
			.pos-stats { gap: 0; }
			.pos-stat { min-width: 0; border: 0; padding: 0; text-align: right; }
			.pos-stat:first-child { display: none; }
			.pos-stat strong { font-size: 12px; }
			.pos-layout { display: flex; flex-direction: column; gap: 12px; }
			.pos-catalog { order: 1; width: 100%; padding: 12px; }
			.pos-cart { position: static; order: 2; width: 100%; }
			.pos-toolbar { flex-wrap: wrap; margin-bottom: 12px; }
			.pos-search-wrap { flex-basis: 100%; }
			.pos-category { width: auto; flex: 1; }
			.pos-product-count { text-align: right; }
			.pos-product-grid { grid-template-columns: minmax(0, 1fr); }
			.pos-product-info { gap: 8px; }
			.pos-product-actions { gap: 8px; }
			.pos-product-name { font-size: 11px; }
			.pos-cart { top: auto; }
			.pos-cart-lines { max-height: 230px; }
			.pos-submit { display: none; }
			.pos-mobile-bar { position: fixed; right: 0; bottom: 0; left: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 11px 15px calc(11px + env(safe-area-inset-bottom, 0px)); border-top: 1px solid var(--pos-line); background: rgba(255, 250, 246, .98); }
			.pos-mobile-total span, .pos-mobile-total strong { display: block; }
			.pos-mobile-total span { color: var(--pos-muted); font-size: 9px; }
			.pos-mobile-total strong { margin-top: 3px; color: var(--pos-green-dark); font-size: 15px; }
			.pos-mobile-submit { min-height: 42px; flex: 0 0 auto; border: 0; border-radius: 7px; padding: 0 18px; background: var(--pos-green); color: #fff; font-size: 10px; font-weight: 800; cursor: pointer; }
			.pos-mobile-submit:disabled { background: #bdafa4; }
			.pos-footer { display: none; }
		}
		@media (max-width: 390px) {
			.pos-shell { padding-right: 10px; padding-left: 10px; }
			.pos-brand small { font-size: 9px; }
			.pos-nav a { padding: 7px; }
			.pos-guest-fields { grid-template-columns: 1fr; }
			.pos-stats { display: none; }
		}
		@media (prefers-reduced-motion: reduce) {
			*, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
		}
		.pos-brand { font-size: 15px; }
		.pos-brand small { font-size: 11px; }
		.pos-nav a { font-size: 12px; }
		.pos-user strong { font-size: 11px; }
		.pos-user small { font-size: 10px; }
		.pos-kicker, .pos-stat span, .pos-product-count, .pos-product-category, .pos-stock, .pos-item-note-label { font-size: 10px; }
		.pos-heading h1 { font-size: 29px; }
		.pos-heading p { font-size: 12px; }
		.pos-stat strong { font-size: 15px; }
		.pos-search, .pos-category, .pos-field { font-size: 12px; }
		.pos-product-name { font-size: 14px; }
		.pos-product-price { font-size: 13px; }
		.pos-cart-heading h2 { font-size: 16px; }
		.pos-cart-badge, .pos-cart-line-total, .pos-cart-line-name { font-size: 12px; }
		.pos-cart-line-unit, .pos-qty output, .pos-label, .pos-summary-row, .pos-submit { font-size: 11px; }
		.pos-item-note { font-size: 12px; }
		.pos-field { font-size: 12px; }
		.pos-note-add, .pos-note-remove { font-size: 11px; }
		.pos-summary-total { font-size: 12px; }
		@media (max-width: 760px) {
			.pos-brand { font-size: 13px; }
			.pos-nav a { font-size: 11px; }
			.pos-heading h1 { font-size: 25px; }
			.pos-heading p { font-size: 11px; }
			.pos-mobile-total span, .pos-mobile-submit { font-size: 11px; }
		}
	</style>
</head>
<body class="pos-body">
<div class="pos-shell">
	<header class="pos-header">
		<a class="pos-brand" href="pos.php" aria-label="SIBROMO kasir">
			<span class="pos-brand-mark" aria-hidden="true">B</span>
			<span>SIBROMO<small>Point of sale</small></span>
		</a>
		<div class="pos-header-right">
			<nav class="pos-nav" aria-label="Navigasi kasir">
				<a class="active" href="pos.php" aria-current="page">Kasir</a>
				<a href="transaksi.php">Transaksi</a>
			</nav>
			<div class="pos-user">
				<span class="pos-user-avatar" aria-hidden="true"><?= pos_h(strtoupper(substr($cashier_name, 0, 1))) ?></span>
				<div><strong><?= pos_h($cashier_name) ?></strong><small>Petugas kasir</small></div>
			</div>
			<a class="pos-logout" href="logout.php" aria-label="Keluar" title="Keluar">↗</a>
		</div>
	</header>

	<main>
		<section class="pos-heading">
			<div>
				<p class="pos-kicker">Operasional kedai</p>
				<h1>Kasir</h1>
				<p>Pilih produk, susun pesanan, lalu selesaikan pembayaran.</p>
			</div>
			<div class="pos-stats" aria-label="Ringkasan hari ini">
				<div class="pos-stat"><span>Transaksi hari ini</span><strong><?= number_format((int) $daily['orders_today'], 0, ',', '.') ?></strong></div>
				<div class="pos-stat"><span>Penjualan hari ini</span><strong><?= pos_money((float) $daily['sales_today']) ?></strong></div>
			</div>
		</section>

		<?php if ($error !== ''): ?>
			<div class="pos-alert" role="alert"><?= pos_h($error) ?></div>
		<?php endif; ?>
		<?php if ($success_order_id !== ''): ?>
			<div class="pos-alert success" role="status">
				<div class="pos-success-content">
					<div>Transaksi <strong><?= pos_h($success_order_id) ?></strong> berhasil disimpan dan stok telah diperbarui.</div>
					<div class="pos-success-actions">
						<?php if ($receipt): ?>
							<button type="button" onclick="window.print()">Cetak struk</button>
						<?php endif; ?>
						<a class="primary" href="pos.php">Transaksi baru</a>
						<a href="transaksi.php">Riwayat</a>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<div class="pos-layout">
			<section class="pos-catalog" aria-label="Katalog produk">
				<div class="pos-toolbar">
					<div class="pos-search-wrap">
						<span class="pos-search-icon" aria-hidden="true">⌕</span>
						<input class="pos-search" id="pos-search" type="search" placeholder="Cari menu atau produk..." autocomplete="off" aria-label="Cari produk">
					</div>
					<select class="pos-category" id="pos-category" aria-label="Filter kategori">
						<option value="">Semua kategori</option>
						<?php foreach ($categories as $category): ?>
							<option value="<?= pos_h($category['id_kategori']) ?>"><?= pos_h($category['nama_kategori']) ?></option>
						<?php endforeach; ?>
					</select>
					<span class="pos-product-count" id="pos-product-count"><?= count($products) ?> menu</span>
				</div>

				<div class="pos-product-grid" id="pos-product-grid">
					<?php if (!$products): ?>
						<div class="pos-empty">Belum ada produk aktif. Tambahkan produk terlebih dahulu.</div>
					<?php endif; ?>
					<?php foreach ($products as $product): ?>
						<article class="pos-product" data-product data-name="<?= pos_h(mb_strtolower($product['nama_produk'], 'UTF-8')) ?>" data-category="<?= pos_h($product['id_kategori']) ?>">
							<div class="pos-product-info">
								<div class="pos-product-copy">
									<span class="pos-product-category"><?= pos_h($product['nama_kategori'] ?: 'Menu') ?></span>
									<h2 class="pos-product-name"><?= pos_h($product['nama_produk']) ?></h2>
									<div class="pos-stock" data-stock-label><?= (int) $product['stok_terkini'] > 0 ? 'Stok ' . number_format((int) $product['stok_terkini'], 0, ',', '.') : 'Stok habis' ?></div>
								</div>
								<div class="pos-product-actions">
									<span class="pos-product-price"><?= pos_money((float) $product['harga_aktif']) ?></span>
									<button class="pos-add" type="button" data-add-product="<?= pos_h($product['id_produk']) ?>" aria-label="Tambah <?= pos_h($product['nama_produk']) ?>" <?= (int) $product['stok_terkini'] < 1 ? 'disabled' : '' ?>>+</button>
								</div>
								<span hidden data-product-id><?= pos_h($product['id_produk']) ?></span>
								<span hidden data-product-price><?= (float) $product['harga_aktif'] ?></span>
								<span hidden data-product-stock><?= (int) $product['stok_terkini'] ?></span>
								<span hidden data-product-name><?= pos_h($product['nama_produk']) ?></span>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>

			<form class="pos-cart" id="pos-form" method="post" action="pos.php" novalidate>
				<input type="hidden" name="csrf_token" value="<?= pos_h($_SESSION['pos_csrf']) ?>">
				<input type="hidden" name="cart_json" id="cart-json" value="">
				<div class="pos-cart-heading">
					<h2>Pesanan baru</h2>
					<span class="pos-cart-badge" id="cart-count">0</span>
				</div>
				<div class="pos-cart-lines" id="cart-lines" aria-live="polite">
					<div class="pos-cart-empty"><span aria-hidden="true">＋</span>Belum ada produk dipilih</div>
				</div>

				<div class="pos-cart-fields">
					<div>
						<label class="pos-label" for="customer-select">Pelanggan</label>
						<select class="pos-field" id="customer-select" name="id_pelanggan">
							<option value="">Pelanggan umum / walk-in</option>
							<?php foreach ($customers as $customer): ?>
								<option value="<?= pos_h($customer['id_pelanggan']) ?>"><?= pos_h($customer['nama_lengkap']) ?> · <?= pos_h($customer['no_whatsapp']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="pos-guest-fields" id="guest-fields">
						<div>
							<label class="pos-label" for="guest-name">Nama pelanggan</label>
							<input class="pos-field" id="guest-name" name="nama_walkin" type="text" maxlength="100" placeholder="Nama pelanggan" autocomplete="name">
						</div>
						<div>
							<label class="pos-label" for="guest-phone">Nomor WhatsApp</label>
							<input class="pos-field" id="guest-phone" name="telepon_walkin" type="tel" maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="tel">
						</div>
					</div>
					<div>
						<label class="pos-label" for="payment-select">Pembayaran</label>
						<select class="pos-field" id="payment-select" name="id_pembayaran" required>
							<?php foreach ($payments as $payment): ?>
								<option value="<?= pos_h($payment['id_pembayaran']) ?>" data-fee="<?= (float) $payment['biaya_admin'] ?>" <?= $payment['id_pembayaran'] === $default_payment_id ? 'selected' : '' ?>><?= pos_h($payment['nama_metode']) ?><?= (float) $payment['biaya_admin'] > 0 ? ' · biaya ' . pos_money((float) $payment['biaya_admin']) : '' ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="pos-summary">
					<div class="pos-summary-row"><span>Subtotal</span><strong id="cart-subtotal">Rp0</strong></div>
					<div class="pos-summary-row"><span>Biaya pembayaran</span><strong id="cart-fee">Rp0</strong></div>
					<div class="pos-summary-row pos-summary-total"><span>Total</span><strong id="cart-total">Rp0</strong></div>
				</div>
				<button class="pos-submit" id="submit-order" type="submit" disabled>Selesaikan transaksi</button>
			</form>
		</div>
	</main>
	<?php if ($receipt): ?>
		<?php $receipt_cashier = substr($receipt['snapshot_alamat'], strlen('Transaksi POS Kasir | ')); ?>
		<section class="pos-receipt" aria-label="Struk transaksi <?= pos_h($receipt['id_pesanan']) ?>">
			<header class="pos-receipt-header">
				<h1>SIBROMO</h1>
				<p>Kopi Bromo · Jatirangga, Bekasi</p>
				<p>Struk pembayaran</p>
			</header>
			<div class="pos-receipt-meta">
				<div><span>No. transaksi</span><strong><?= pos_h($receipt['id_pesanan']) ?></strong></div>
				<div><span>Waktu</span><strong><?= date('d/m/Y H:i', strtotime($receipt['waktu_pesanan'])) ?></strong></div>
				<div><span>Kasir</span><strong><?= pos_h($receipt_cashier) ?></strong></div>
				<div><span>Pelanggan</span><strong><?= pos_h($receipt['nama_lengkap'] ?? 'Pelanggan') ?></strong></div>
				<?php if (!empty($receipt['no_whatsapp'])): ?>
					<div><span>WhatsApp</span><strong><?= pos_h($receipt['no_whatsapp']) ?></strong></div>
				<?php endif; ?>
				<div><span>Pembayaran</span><strong><?= pos_h($receipt['nama_metode'] ?? 'Pembayaran') ?></strong></div>
			</div>
			<table class="pos-receipt-items">
				<tbody>
					<?php foreach ($receipt_items as $receipt_item): ?>
						<tr>
							<td>
								<div class="pos-receipt-item-name"><?= pos_h($receipt_item['nama_produk_snapshot']) ?></div>
								<div class="pos-receipt-item-meta"><?= (int) $receipt_item['qty'] ?> × <?= pos_money((float) $receipt_item['harga_snapshot']) ?></div>
								<?php if (trim((string) $receipt_item['catatan_item']) !== ''): ?>
									<div class="pos-receipt-note">Catatan: <?= nl2br(pos_h($receipt_item['catatan_item']), false) ?></div>
								<?php endif; ?>
							</td>
							<td class="pos-receipt-item-price"><?= pos_money((float) $receipt_item['qty'] * (float) $receipt_item['harga_snapshot']) ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="pos-receipt-total">
				<div><span>Subtotal</span><strong><?= pos_money((float) $receipt['total_produk']) ?></strong></div>
				<?php if ((float) $receipt['biaya_admin'] > 0): ?>
					<div><span>Biaya pembayaran</span><strong><?= pos_money((float) $receipt['biaya_admin']) ?></strong></div>
				<?php endif; ?>
				<div class="grand"><span>Total</span><strong><?= pos_money((float) $receipt['grand_total']) ?></strong></div>
			</div>
			<footer class="pos-receipt-footer">Terima kasih telah berkunjung.<br>Sampai jumpa kembali!</footer>
		</section>
	<?php endif; ?>
	<footer class="pos-footer">SIBROMO POS · Data transaksi tersimpan pada pesanan dan detail pesanan</footer>
</div>
<div class="pos-mobile-bar">
	<div class="pos-mobile-total"><span id="mobile-count">0 item</span><strong id="mobile-total">Rp0</strong></div>
	<button class="pos-mobile-submit" id="mobile-submit" type="submit" form="pos-form" disabled>Bayar</button>
</div>
<script>
window.POS_INITIAL_CART = <?= $initial_cart_json ?: '[]' ?>;
(function () {
	'use strict';
	var cart = Object.create(null);
	var products = Object.create(null);
	var productCards = document.querySelectorAll('[data-product]');
	var cartLines = document.getElementById('cart-lines');
	var customerSelect = document.getElementById('customer-select');
	var guestFields = document.getElementById('guest-fields');
	var guestName = document.getElementById('guest-name');
	var guestPhone = document.getElementById('guest-phone');
	var paymentSelect = document.getElementById('payment-select');
	var currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

	function money(value) { return currency.format(value).replace(/\s/g, ''); }

	Array.prototype.forEach.call(productCards, function (card) {
		var id = card.querySelector('[data-product-id]').textContent;
		products[id] = {
			id: id,
			name: card.querySelector('[data-product-name]').textContent,
			price: Number(card.querySelector('[data-product-price]').textContent),
			stock: Number(card.querySelector('[data-product-stock]').textContent),
			card: card
		};
	});

	(window.POS_INITIAL_CART || []).forEach(function (line) {
		if (!line || !products[line.id]) return;
		var quantity = parseInt(line.qty, 10);
		if (quantity > 0 && quantity <= products[line.id].stock) {
			var restoredNotes = Array.isArray(line.notes) ? line.notes : String(line.note || '').split(/\r\n|\r|\n/);
			cart[line.id] = { id: line.id, qty: quantity, notes: restoredNotes.map(function (note) { return String(note || '').slice(0, 500); }) };
		}
	});

	function syncGuestFields() {
		var isWalkIn = customerSelect.value === '';
		guestFields.hidden = !isWalkIn;
		guestName.required = isWalkIn;
		guestPhone.required = isWalkIn;
	}

	function renderCart() {
		var ids = Object.keys(cart);
		var count = 0;
		var subtotal = 0;
		cartLines.innerHTML = '';
		if (!ids.length) {
			var empty = document.createElement('div');
			empty.className = 'pos-cart-empty';
			empty.innerHTML = '<span aria-hidden="true">＋</span>Belum ada produk dipilih';
			cartLines.appendChild(empty);
		}
		ids.forEach(function (id) {
			var item = cart[id];
			var product = products[id];
			if (!product) return;
			count += item.qty;
			subtotal += product.price * item.qty;

			var line = document.createElement('div');
			line.className = 'pos-cart-line';
			var details = document.createElement('div');
			var name = document.createElement('div');
			name.className = 'pos-cart-line-name';
			name.textContent = product.name;
			var unit = document.createElement('div');
			unit.className = 'pos-cart-line-unit';
			unit.textContent = money(product.price) + ' / item';
			details.appendChild(name);
			details.appendChild(unit);
			var total = document.createElement('div');
			total.className = 'pos-cart-line-total';
			total.textContent = money(product.price * item.qty);
			var controls = document.createElement('div');
			controls.className = 'pos-qty';
			controls.setAttribute('aria-label', 'Jumlah ' + product.name);
			var minus = document.createElement('button');
			minus.type = 'button';
			minus.setAttribute('data-cart-action', 'minus');
			minus.setAttribute('data-id', id);
			minus.setAttribute('aria-label', 'Kurangi ' + product.name);
			minus.textContent = '−';
			var quantity = document.createElement('output');
			quantity.textContent = item.qty;
			var plus = document.createElement('button');
			plus.type = 'button';
			plus.setAttribute('data-cart-action', 'plus');
			plus.setAttribute('data-id', id);
			plus.setAttribute('aria-label', 'Tambah ' + product.name);
			plus.textContent = '+';
			plus.disabled = item.qty >= product.stock || item.qty >= 99;
			controls.appendChild(minus);
			controls.appendChild(quantity);
			controls.appendChild(plus);
			var noteWrap = document.createElement('div');
			noteWrap.className = 'pos-item-note-wrap';
			if (!Array.isArray(item.notes) || !item.notes.length) item.notes = [''];
			item.notes.forEach(function (noteValue, noteIndex) {
				var noteRow = document.createElement('div');
				noteRow.className = 'pos-item-note-row';
				var noteLabel = document.createElement('label');
				noteLabel.className = 'pos-item-note-label';
				noteLabel.textContent = 'Catatan ' + (noteIndex + 1);
				var note = document.createElement('textarea');
				note.className = 'pos-item-note';
				note.setAttribute('data-item-note', id);
				note.setAttribute('data-note-index', noteIndex);
				note.setAttribute('aria-label', 'Catatan ' + (noteIndex + 1) + ' untuk ' + product.name);
				note.setAttribute('maxlength', '500');
				note.setAttribute('rows', '2');
				note.setAttribute('placeholder', noteIndex === 0 ? 'Contoh: tanpa gula' : 'Request tambahan');
				note.value = noteValue || '';
				note.id = 'item-note-' + id + '-' + noteIndex;
				noteLabel.htmlFor = note.id;
				noteRow.appendChild(noteLabel);
				noteRow.appendChild(note);
				if (item.notes.length > 1) {
					var removeNote = document.createElement('button');
					removeNote.type = 'button';
					removeNote.className = 'pos-note-remove';
					removeNote.setAttribute('data-note-action', 'remove');
					removeNote.setAttribute('data-id', id);
					removeNote.setAttribute('data-note-index', noteIndex);
					removeNote.setAttribute('aria-label', 'Hapus catatan ' + (noteIndex + 1));
					removeNote.textContent = 'Hapus';
					noteRow.appendChild(removeNote);
				}
				noteWrap.appendChild(noteRow);
			});
			var addNote = document.createElement('button');
			addNote.type = 'button';
			addNote.className = 'pos-note-add';
			addNote.setAttribute('data-note-action', 'add');
			addNote.setAttribute('data-id', id);
			addNote.textContent = '+ Tambah catatan';
			noteWrap.appendChild(addNote);
			line.appendChild(details);
			line.appendChild(total);
			line.appendChild(controls);
			line.appendChild(noteWrap);
			cartLines.appendChild(line);
		});

		var selectedPayment = paymentSelect.options[paymentSelect.selectedIndex];
		var fee = selectedPayment ? Number(selectedPayment.getAttribute('data-fee') || 0) : 0;
		document.getElementById('cart-count').textContent = count;
		document.getElementById('cart-subtotal').textContent = money(subtotal);
		document.getElementById('cart-fee').textContent = money(fee);
		document.getElementById('cart-total').textContent = money(subtotal + fee);
		document.getElementById('mobile-count').textContent = count + (count === 1 ? ' item' : ' item');
		document.getElementById('mobile-total').textContent = money(subtotal + fee);
		document.getElementById('submit-order').disabled = count === 0 || !paymentSelect.options.length;
		document.getElementById('mobile-submit').disabled = count === 0 || !paymentSelect.options.length;
		document.getElementById('cart-json').value = JSON.stringify(ids.map(function (id) {
			return { id: id, qty: cart[id].qty, notes: cart[id].notes.map(function (note) { return String(note || '').trim().slice(0, 500); }) };
		}));
	}

	document.getElementById('pos-product-grid').addEventListener('click', function (event) {
		var button = event.target.closest('[data-add-product]');
		if (!button || button.disabled) return;
		var id = button.getAttribute('data-add-product');
		var product = products[id];
		if (!product) return;
		if (!cart[id]) cart[id] = { id: id, qty: 0, notes: [''] };
		if (cart[id].qty < product.stock && cart[id].qty < 99) cart[id].qty += 1;
		renderCart();
	});

	cartLines.addEventListener('input', function (event) {
		var noteField = event.target.closest('[data-item-note]');
		if (!noteField) return;
		var id = noteField.getAttribute('data-item-note');
		var noteIndex = parseInt(noteField.getAttribute('data-note-index'), 10);
		if (cart[id] && Number.isInteger(noteIndex)) {
			var otherNotesLength = cart[id].notes.reduce(function (length, note, index) {
				return length + (index === noteIndex ? 0 : String(note || '').length);
			}, 0);
			var availableLength = Math.max(0, 500 - otherNotesLength);
			noteField.value = noteField.value.slice(0, availableLength);
			cart[id].notes[noteIndex] = noteField.value;
			document.getElementById('cart-json').value = JSON.stringify(Object.keys(cart).map(function (cartId) {
				return { id: cartId, qty: cart[cartId].qty, notes: cart[cartId].notes.map(function (note) { return String(note || '').trim().slice(0, 500); }) };
			}));
		}
	});

	cartLines.addEventListener('click', function (event) {
		var noteButton = event.target.closest('[data-note-action]');
		if (noteButton) {
			var noteProductId = noteButton.getAttribute('data-id');
			var noteItem = cart[noteProductId];
			if (!noteItem) return;
			if (noteButton.getAttribute('data-note-action') === 'add') {
				noteItem.notes.push('');
			} else {
				var removeIndex = parseInt(noteButton.getAttribute('data-note-index'), 10);
				noteItem.notes.splice(removeIndex, 1);
				if (!noteItem.notes.length) noteItem.notes.push('');
			}
			renderCart();
			if (noteButton.getAttribute('data-note-action') === 'add') {
				var noteFields = cartLines.querySelectorAll('[data-item-note="' + noteProductId + '"]');
				noteFields[noteFields.length - 1].focus();
			}
			return;
		}
		var button = event.target.closest('[data-cart-action]');
		if (!button) return;
		var id = button.getAttribute('data-id');
		if (!cart[id]) return;
		if (button.getAttribute('data-cart-action') === 'plus' && cart[id].qty < products[id].stock && cart[id].qty < 99) {
			cart[id].qty += 1;
		} else if (button.getAttribute('data-cart-action') === 'minus') {
			cart[id].qty -= 1;
			if (cart[id].qty < 1) delete cart[id];
		}
		renderCart();
	});

	function filterProducts() {
		var term = document.getElementById('pos-search').value.toLocaleLowerCase('id-ID');
		var category = document.getElementById('pos-category').value;
		var visible = 0;
		Array.prototype.forEach.call(productCards, function (card) {
			var matchesTerm = card.getAttribute('data-name').indexOf(term) !== -1;
			var matchesCategory = category === '' || card.getAttribute('data-category') === category;
			card.hidden = !(matchesTerm && matchesCategory);
			if (!card.hidden) visible += 1;
		});
		document.getElementById('pos-product-count').textContent = visible + ' menu';
	}

	document.getElementById('pos-search').addEventListener('input', filterProducts);
	document.getElementById('pos-category').addEventListener('change', filterProducts);
	customerSelect.addEventListener('change', syncGuestFields);
	paymentSelect.addEventListener('change', renderCart);
	document.getElementById('pos-form').addEventListener('submit', function (event) {
		var count = Object.keys(cart).length;
		if (!count) {
			event.preventDefault();
			document.getElementById('pos-search').focus();
			return;
		}
		document.getElementById('cart-json').value = JSON.stringify(Object.keys(cart).map(function (id) {
			return { id: id, qty: cart[id].qty, notes: cart[id].notes.map(function (note) { return String(note || '').trim().slice(0, 500); }) };
		}));
	});

	syncGuestFields();
	renderCart();
})();
</script>
<?php if ($receipt && ($_GET['print'] ?? '') === '1'): ?>
<script>
window.addEventListener('load', function () {
	if (window.history && window.history.replaceState) {
		window.history.replaceState(null, '', window.location.pathname + '?order=<?= rawurlencode($success_order_id) ?>');
	}
	window.setTimeout(function () { window.print(); }, 350);
});
</script>
<?php endif; ?>
</body>
</html>
