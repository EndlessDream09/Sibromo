<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/pelanggan.php';

if (empty($_SESSION['pelanggan_id'])) {
	header('Location: login.php');
	exit;
}

$customer = pelanggan_profil($koneksi);
if (!$customer) {
	session_destroy();
	header('Location: login.php');
	exit;
}

function lacak_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function lacak_rupiah(float $value): string {
	return 'Rp' . number_format($value, 0, ',', '.');
}

function lacak_status(string $status): string {
	$labels = [
		'pending' => 'Menunggu konfirmasi',
		'menunggu_verifikasi' => 'Menunggu verifikasi',
		'dibayar' => 'Pembayaran diterima',
		'diproses' => 'Sedang diproses',
		'dikirim' => 'Dalam pengiriman',
		'selesai' => 'Selesai',
		'dibatalkan' => 'Dibatalkan',
	];
	return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

$customer_id = (string) $_SESSION['pelanggan_id'];
$orders_query = $koneksi->prepare('SELECT p.id_pesanan, p.id_pengiriman, p.snapshot_alamat, p.total_produk, p.biaya_ongkir, p.biaya_admin, p.diskon_voucher, p.grand_total, p.status_pesanan, p.waktu_pesanan, mg.nama_metode AS metode_pengiriman FROM pesanan p LEFT JOIN metode_pengiriman mg ON mg.id_pengiriman = p.id_pengiriman WHERE p.id_pelanggan = ? ORDER BY p.waktu_pesanan DESC');
$orders_query->bind_param('s', $customer_id);
$orders_query->execute();
$orders = $orders_query->get_result()->fetch_all(MYSQLI_ASSOC);
$orders_query->close();

$items_by_order = [];
$tracking_by_order = [];
if ($orders) {
	$items_query = $koneksi->prepare('SELECT d.id_pesanan, d.nama_produk_snapshot, d.qty, d.harga_snapshot FROM detail_pesanan d INNER JOIN pesanan p ON p.id_pesanan = d.id_pesanan WHERE p.id_pelanggan = ? ORDER BY d.nama_produk_snapshot');
	$items_query->bind_param('s', $customer_id);
	$items_query->execute();
	foreach ($items_query->get_result()->fetch_all(MYSQLI_ASSOC) as $item) {
		$items_by_order[$item['id_pesanan']][] = $item;
	}
	$items_query->close();

	$tracking_query = $koneksi->prepare('SELECT r.id_pesanan, r.status_update, r.waktu_update FROM riwayat_lacak_pesanan r INNER JOIN pesanan p ON p.id_pesanan = r.id_pesanan WHERE p.id_pelanggan = ? ORDER BY r.waktu_update DESC');
	$tracking_query->bind_param('s', $customer_id);
	$tracking_query->execute();
	foreach ($tracking_query->get_result()->fetch_all(MYSQLI_ASSOC) as $event) {
		$tracking_by_order[$event['id_pesanan']][] = $event;
	}
	$tracking_query->close();
}
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#fffaf1">
	<title>Riwayat Pesanan | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
	<style>
		.history-page { min-height: 100vh; background: #faf6f0; color: #33251d; }
		.history-shell { width: min(920px, calc(100% - 36px)); margin: 0 auto; padding-bottom: 50px; }
		.history-header { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 20px 0; border-bottom: 1px solid #e9dfd4; }
		.history-brand { color: #39251b; font: 700 18px Georgia, serif; text-decoration: none; }
		.history-brand small { display: block; margin-top: 4px; color: #907866; font: 500 10px 'DM Sans', sans-serif; }
		.history-header-actions { display: flex; align-items: center; gap: 15px; }
		.history-account { display: grid; flex: 0 0 38px; width: 38px; height: 38px; overflow: hidden; place-items: center; border-radius: 50%; background: #39251b; color: #fff; }
		.history-account img { display: block; width: 100%; height: 100%; object-fit: cover; }
		.history-menu-link { color: #80563c; font-size: 12px; font-weight: 700; text-decoration: none; }
		.history-intro { padding: 32px 0 22px; }
		.history-eyebrow { color: #aa5b2a; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
		.history-intro h1 { margin: 7px 0 5px; color: #39251b; font: 700 32px 'Playfair Display', Georgia, serif; }
		.history-intro p { margin: 0; color: #887565; font-size: 13px; }
		.history-count { margin-left: 8px; color: #987b64; font: 500 12px 'DM Sans', sans-serif; }
		.history-list { display: grid; gap: 14px; }
		.history-order { overflow: hidden; border: 1px solid #e9dfd4; border-radius: 12px; background: #fff; box-shadow: 0 5px 18px #49331f08; }
		.history-order-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; border-bottom: 1px solid #f0e9e1; padding: 15px 18px; }
		.history-order-meta { min-width: 0; }
		.history-order-meta small { display: block; color: #9a8879; font-size: 10px; }
		.history-order-meta strong { display: block; overflow-wrap: anywhere; margin-top: 4px; color: #412d21; font-size: 13px; }
		.history-status { flex: 0 0 auto; border-radius: 999px; padding: 6px 10px; background: #f4eadf; color: #82502d; font-size: 10px; font-weight: 700; }
		.history-status.status-selesai, .history-status.status-dibayar { background: #e8f2e7; color: #477448; }
		.history-status.status-dibatalkan { background: #f9e9e5; color: #a14637; }
		.history-order-content { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(190px, .8fr); gap: 22px; padding: 17px 18px; }
		.history-items { display: grid; align-content: start; gap: 10px; }
		.history-item { display: flex; justify-content: space-between; gap: 12px; color: #655345; font-size: 12px; }
		.history-item-name { min-width: 0; }
		.history-item-name small { display: block; margin-top: 3px; color: #9b8877; font-size: 10px; }
		.history-item strong { color: #49372b; font-size: 11px; text-align: right; white-space: nowrap; }
		.history-empty-items { color: #9b8877; font-size: 11px; }
		.history-totals { display: grid; align-content: start; gap: 8px; border-left: 1px solid #f0e9e1; padding-left: 18px; }
		.history-total-line { display: flex; justify-content: space-between; gap: 10px; color: #887565; font-size: 10px; }
		.history-total-line strong { color: #554233; font-weight: 600; }
		.history-total-line.final { margin-top: 3px; border-top: 1px solid #f0e9e1; padding-top: 10px; color: #49372b; font-size: 12px; font-weight: 700; }
		.history-total-line.final strong { color: #9a4d20; font-size: 14px; }
		.history-shipping { margin-top: 4px; color: #887565; font-size: 10px; line-height: 1.5; }
		.history-shipping strong { display: block; margin-bottom: 2px; color: #584335; }
		.history-timeline { margin: 0 18px; border-top: 1px solid #f0e9e1; padding: 13px 0 16px; }
		.history-timeline summary { color: #8a6248; cursor: pointer; font-size: 11px; font-weight: 700; }
		.history-events { display: grid; gap: 12px; margin: 14px 0 0 3px; padding-left: 14px; border-left: 1px solid #e8d8c9; }
		.history-event { position: relative; color: #665345; font-size: 11px; line-height: 1.5; }
		.history-event::before { position: absolute; top: 4px; left: -19px; width: 8px; height: 8px; border: 2px solid #fff; border-radius: 50%; background: #b96736; box-shadow: 0 0 0 1px #b96736; content: ''; }
		.history-event time { display: block; margin-top: 3px; color: #9b8877; font-size: 9px; }
		.history-no-events { margin-top: 12px; color: #9b8877; font-size: 10px; }
		.history-empty { border: 1px dashed #ddcbbb; border-radius: 12px; padding: 34px 20px; background: #fffdf9; text-align: center; }
		.history-empty strong { display: block; color: #49372b; font: 700 19px 'Playfair Display', Georgia, serif; }
		.history-empty p { margin: 8px 0 17px; color: #887565; font-size: 12px; }
		.history-empty a { display: inline-flex; border-radius: 7px; padding: 10px 15px; background: #39251b; color: #fffaf4; font-size: 11px; font-weight: 700; text-decoration: none; }
		@media (max-width: 600px) {
			.history-shell { width: min(100% - 24px, 520px); }
			.history-header { padding: 14px 0; }
			.history-intro { padding: 24px 0 17px; }
			.history-intro h1 { font-size: 27px; }
			.history-order-content { grid-template-columns: 1fr; gap: 15px; padding: 14px; }
			.history-order-head { padding: 13px 14px; }
			.history-totals { border-top: 1px solid #f0e9e1; border-left: 0; padding: 13px 0 0; }
			.history-timeline { margin: 0 14px; }
			.history-menu-link { font-size: 11px; }
		}
	</style>
</head>
<body class="history-page">
	<?php $customer_nav_active = 'orders'; require __DIR__ . '/navbar.php'; ?>
	<div class="history-shell">
		<header class="history-header">
			<a class="history-brand" href="beranda.php">Kopi Bromo<small>Jatirangga, Bekasi</small></a>
			<div class="history-header-actions"><a class="history-menu-link" href="review.php">Beri ulasan</a><a class="history-menu-link" href="beranda.php">Kembali ke menu</a><?= pelanggan_avatar($customer, 'history-account') ?></div>
		</header>
		<main>
			<div class="history-intro"><span class="history-eyebrow">Akun pelanggan</span><h1>Riwayat pesanan<span class="history-count"><?= count($orders) ?> pesanan</span></h1><p>Pantau rincian dan perkembangan pesananmu di sini.</p></div>
			<?php if (!$orders): ?>
				<section class="history-empty"><strong>Belum ada pesanan</strong><p>Pesanan yang kamu buat akan muncul di halaman ini.</p><a href="beranda.php">Lihat menu</a></section>
			<?php else: ?>
				<div class="history-list">
					<?php foreach ($orders as $order): ?>
						<?php $order_items = $items_by_order[$order['id_pesanan']] ?? []; $order_events = $tracking_by_order[$order['id_pesanan']] ?? []; ?>
						<article class="history-order">
							<header class="history-order-head"><div class="history-order-meta"><small><?= date('d M Y · H:i', strtotime($order['waktu_pesanan'])) ?></small><strong><?= lacak_e($order['id_pesanan']) ?></strong></div><span class="history-status status-<?= lacak_e($order['status_pesanan']) ?>"><?= lacak_e(lacak_status($order['status_pesanan'])) ?></span></header>
							<div class="history-order-content">
								<div class="history-items">
									<?php if ($order_items): foreach ($order_items as $item): ?>
										<div class="history-item"><span class="history-item-name"><?= lacak_e($item['nama_produk_snapshot']) ?><small><?= (int) $item['qty'] ?> × <?= lacak_rupiah((float) $item['harga_snapshot']) ?></small></span><strong><?= lacak_rupiah((float) $item['qty'] * (float) $item['harga_snapshot']) ?></strong></div>
									<?php endforeach; else: ?><span class="history-empty-items">Rincian produk tidak tersedia.</span><?php endif; ?>
									<div class="history-shipping"><strong><?= lacak_e($order['metode_pengiriman'] ?? 'Metode pengiriman') ?></strong><?= lacak_e($order['snapshot_alamat']) ?></div>
								</div>
								<div class="history-totals">
									<div class="history-total-line"><span>Subtotal</span><strong><?= lacak_rupiah((float) $order['total_produk']) ?></strong></div>
									<?php if ((float) $order['diskon_voucher'] > 0): ?><div class="history-total-line"><span>Diskon voucher</span><strong>-<?= lacak_rupiah((float) $order['diskon_voucher']) ?></strong></div><?php endif; ?>
									<div class="history-total-line"><span>Ongkir</span><strong><?= lacak_rupiah((float) $order['biaya_ongkir']) ?></strong></div>
									<?php if ((float) $order['biaya_admin'] > 0): ?><div class="history-total-line"><span>Biaya pembayaran</span><strong><?= lacak_rupiah((float) $order['biaya_admin']) ?></strong></div><?php endif; ?>
									<div class="history-total-line final"><span>Total</span><strong><?= lacak_rupiah((float) $order['grand_total']) ?></strong></div>
								</div>
							</div>
							<details class="history-timeline"><summary>Riwayat status (<?= count($order_events) ?>)</summary>
								<?php if ($order_events): ?><div class="history-events"><?php foreach ($order_events as $event): ?><div class="history-event"><?= lacak_e($event['status_update']) ?><time><?= date('d M Y · H:i', strtotime($event['waktu_update'])) ?></time></div><?php endforeach; ?></div><?php else: ?><p class="history-no-events">Belum ada pembaruan status.</p><?php endif; ?>
							</details>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</main>
	</div>
<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
