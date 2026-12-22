<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['kasir_id'])) {
	header('Location: login.php');
	exit;
}

function transaksi_h(?string $value): string
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function transaksi_money(float $amount): string
{
	return 'Rp' . number_format($amount, 0, ',', '.');
}

$search = trim($_GET['q'] ?? '');
$orders = $koneksi->query("SELECT p.id_pesanan, p.id_pelanggan, p.grand_total, p.status_pesanan, p.waktu_pesanan, c.nama_lengkap, c.no_whatsapp, m.nama_metode, COUNT(d.id_detail) AS jenis_item, COALESCE(SUM(d.qty), 0) AS jumlah_item, GROUP_CONCAT(CONCAT(d.nama_produk_snapshot, ' x ', d.qty) ORDER BY d.nama_produk_snapshot SEPARATOR ', ') AS ringkasan_item FROM pesanan p LEFT JOIN pelanggan c ON c.id_pelanggan = p.id_pelanggan LEFT JOIN metode_pembayaran m ON m.id_pembayaran = p.id_pembayaran LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan WHERE p.snapshot_alamat LIKE 'Transaksi POS Kasir | %' GROUP BY p.id_pesanan, p.id_pelanggan, p.grand_total, p.status_pesanan, p.waktu_pesanan, c.nama_lengkap, c.no_whatsapp, m.nama_metode ORDER BY p.waktu_pesanan DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
$order_details = $koneksi->query("SELECT d.id_pesanan, d.nama_produk_snapshot, d.qty, d.harga_snapshot, d.catatan_item FROM detail_pesanan d INNER JOIN (SELECT id_pesanan, waktu_pesanan FROM pesanan WHERE snapshot_alamat LIKE 'Transaksi POS Kasir | %' ORDER BY waktu_pesanan DESC LIMIT 100) recent ON recent.id_pesanan = d.id_pesanan ORDER BY recent.waktu_pesanan DESC, d.id_detail")->fetch_all(MYSQLI_ASSOC);
$details_by_order = [];
foreach ($order_details as $detail) {
	$details_by_order[$detail['id_pesanan']][] = $detail;
}
$daily = $koneksi->query("SELECT COUNT(*) AS orders_today, COALESCE(SUM(grand_total), 0) AS sales_today FROM pesanan WHERE snapshot_alamat LIKE 'Transaksi POS Kasir | %' AND DATE(waktu_pesanan) = CURDATE() AND status_pesanan <> 'dibatalkan'")->fetch_assoc();
$cashier_name = (string) ($_SESSION['kasir_nama'] ?? 'Kasir');
$status_labels = [
	'pending' => 'Menunggu',
	'menunggu_verifikasi' => 'Verifikasi',
	'dibayar' => 'Dibayar',
	'diproses' => 'Diproses',
	'dikirim' => 'Dikirim',
	'selesai' => 'Selesai',
	'dibatalkan' => 'Dibatalkan'
];
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#f4f1eb">
	<title>Transaksi Kasir | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260925">
	<style>
		:root { --history-ink: #202b26; --history-muted: #738078; --history-line: #e0e5df; --history-paper: #fffefa; --history-bg: #f2f4ef; --history-green: #245c49; }
		html { min-height: 100%; background: var(--history-bg); }
		body.history-body { min-height: 100vh; background: var(--history-bg); color: var(--history-ink); font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
		.history-shell { width: min(1280px, 100%); margin: 0 auto; padding: 0 28px 40px; }
		.history-header { display: flex; align-items: center; justify-content: space-between; gap: 18px; min-height: 76px; border-bottom: 1px solid var(--history-line); }
		.history-brand { display: flex; align-items: center; gap: 11px; color: var(--history-ink); font-size: 14px; font-weight: 800; }
		.history-brand-mark { display: grid; width: 37px; height: 37px; place-items: center; border-radius: 11px; background: var(--history-green); color: #fff; font-size: 15px; }
		.history-brand small { display: block; margin-top: 3px; color: var(--history-muted); font-size: 11px; font-weight: 500; }
		.history-header-right { display: flex; align-items: center; gap: 17px; }
		.history-nav { display: flex; gap: 5px; }
		.history-nav a { border-radius: 7px; padding: 9px 12px; color: var(--history-muted); font-size: 12px; font-weight: 700; }
		.history-nav a.active, .history-nav a:hover { background: #e5eee8; color: #184334; }
		.history-user { display: flex; align-items: center; gap: 9px; border-left: 1px solid var(--history-line); padding-left: 17px; }
		.history-avatar { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 50%; background: #e7c5a9; color: #65422d; font-size: 11px; font-weight: 800; }
		.history-user strong, .history-user small { display: block; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
		.history-user strong { font-size: 11px; }
		.history-user small { margin-top: 3px; color: var(--history-muted); font-size: 10px; }
		.history-logout { display: grid; width: 34px; height: 34px; place-items: center; border: 1px solid var(--history-line); border-radius: 8px; color: var(--history-muted); font-size: 15px; }
		.history-heading { display: flex; align-items: end; justify-content: space-between; gap: 20px; padding: 28px 0 19px; }
		.history-kicker { margin: 0 0 6px; color: var(--history-green); font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
		.history-heading h1 { margin: 0; color: var(--history-ink); font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 27px; font-weight: 800; letter-spacing: 0; line-height: 1.2; }
		.history-heading p { margin: 6px 0 0; color: var(--history-muted); font-size: 12px; }
		.history-new-order { display: inline-flex; min-height: 42px; flex: 0 0 auto; align-items: center; justify-content: center; gap: 9px; border: 1px solid #3b2117; border-radius: 7px; padding: 0 15px; background: #3b2117; color: #fff; box-shadow: 0 5px 12px rgba(59, 33, 23, .12); font-size: 12px; font-weight: 800; transition: background .18s ease, box-shadow .18s ease, transform .18s ease; }
		.history-new-order:hover { background: #572d1d; box-shadow: 0 7px 15px rgba(59, 33, 23, .18); color: #fff; transform: translateY(-1px); }
		.history-new-order-mark { display: grid; width: 22px; height: 22px; place-items: center; border-radius: 5px; background: rgba(255, 255, 255, .14); font-size: 16px; line-height: 1; }
		.history-summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px; margin-bottom: 16px; }
		.history-metric { display: flex; align-items: center; justify-content: space-between; gap: 12px; border: 1px solid var(--history-line); border-radius: 9px; padding: 15px 17px; background: var(--history-paper); }
		.history-metric span { color: var(--history-muted); font-size: 11px; }
		.history-metric strong { color: var(--history-ink); font-size: 17px; }
		.history-panel { border: 1px solid var(--history-line); border-radius: 10px; background: var(--history-paper); }
		.history-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 15px 17px; border-bottom: 1px solid var(--history-line); }
		.history-toolbar h2 { margin: 0; font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 14px; font-weight: 800; letter-spacing: 0; }
		.history-toolbar span { color: var(--history-muted); font-size: 10px; }
		.history-search { width: min(290px, 100%); min-height: 40px; border: 1px solid var(--history-line); border-radius: 7px; outline: none; padding: 0 11px; background: #fff; color: var(--history-ink); font-size: 11px; }
		.history-search:focus { border-color: var(--history-green); box-shadow: 0 0 0 3px rgba(36, 92, 73, .11); }
		.history-list { display: grid; }
		.history-row { display: grid; grid-template-columns: minmax(150px, 1.15fr) minmax(150px, 1fr) minmax(130px, .9fr) minmax(125px, .8fr) auto; align-items: center; gap: 12px; padding: 15px 17px; border-bottom: 1px solid #edf0ec; }
		.history-row:last-child { border-bottom: 0; }
		.history-primary strong, .history-primary small, .history-customer strong, .history-customer small, .history-payment strong, .history-total strong { display: block; }
		.history-primary strong { color: #315b49; font-size: 11px; }
		.history-primary small, .history-customer small, .history-payment small { margin-top: 4px; color: #8a958e; font-size: 10px; }
		.history-customer strong, .history-payment strong { overflow: hidden; color: var(--history-ink); font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
		.history-items { grid-column: 1 / 4; min-width: 0; }
		.history-detail { overflow: hidden; border: 1px solid #eaded4; border-radius: 6px; background: #fffdfb; }
		.history-detail summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 36px; padding: 7px 10px; color: #6a3c2a; cursor: pointer; font-size: 11px; font-weight: 800; list-style: none; }
		.history-detail summary::-webkit-details-marker { display: none; }
		.history-detail summary::after { content: '+'; display: grid; width: 19px; height: 19px; flex: 0 0 19px; place-items: center; border-radius: 5px; background: #f3e0d3; color: #3b2117; font-size: 14px; }
		.history-detail[open] summary::after { content: '\2212'; }
		.history-detail-list { border-top: 1px solid #efe6df; padding: 0 10px; }
		.history-detail-item { padding: 9px 0; border-bottom: 1px solid #f0e9e3; }
		.history-detail-item:last-child { border-bottom: 0; }
		.history-detail-line { display: flex; justify-content: space-between; gap: 12px; color: var(--history-ink); font-size: 11px; }
		.history-detail-line strong:first-child { min-width: 0; overflow-wrap: anywhere; }
		.history-detail-line strong:last-child { flex: 0 0 auto; white-space: nowrap; }
		.history-detail-meta { margin-top: 3px; color: var(--history-muted); font-size: 10px; }
		.history-detail-note { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 7px; margin-top: 6px; border-left: 2px solid #c77858; padding: 6px 8px; background: #fcf5ef; color: #604637; font-size: 10px; line-height: 1.5; }
		.history-detail-note strong { color: #7a442d; font-size: 10px; }
		.history-detail-note span { overflow-wrap: anywhere; white-space: pre-wrap; }
		.history-detail-note.is-empty { display: block; border-left-color: #d9d0c9; background: #faf8f6; color: #988a81; }
		.history-detail-empty { margin: 0; padding: 10px 0; color: var(--history-muted); font-size: 10px; }
		.history-total { grid-column: 5; grid-row: 1 / 3; text-align: right; }
		.history-total strong { color: var(--history-ink); font-size: 12px; }
		.history-total span { display: inline-block; margin-top: 5px; border-radius: 5px; padding: 4px 7px; background: #e8f2e8; color: #42714f; font-size: 9px; font-weight: 800; }
		.history-total span.cancelled { background: #f8e9e5; color: #9a5849; }
		.history-empty { padding: 55px 18px; color: var(--history-muted); text-align: center; }
		.history-empty strong { display: block; margin-bottom: 6px; color: var(--history-ink); font-size: 13px; }
		.history-empty p { margin: 0; font-size: 11px; }
		.history-footnote { padding: 14px 0 0; color: #89958d; font-size: 10px; text-align: center; }
		:focus-visible { outline: 3px solid #d28a58; outline-offset: 2px; }
		@media (max-width: 850px) {
			.history-shell { padding-right: 18px; padding-left: 18px; }
			.history-row { grid-template-columns: minmax(125px, 1fr) minmax(125px, 1fr) minmax(120px, .9fr) auto; }
			.history-payment { display: none; }
			.history-items { grid-column: 1 / 4; }
			.history-total { grid-column: 4; }
		}
		@media (max-width: 600px) {
			.history-shell { padding: 0 12px 25px; }
			.history-header { min-height: 64px; }
			.history-brand { font-size: 12px; }
			.history-brand-mark { width: 33px; height: 33px; }
			.history-header-right { gap: 6px; }
			.history-nav a { padding: 8px 9px; font-size: 11px; }
			.history-user { border: 0; padding: 0; }
			.history-user > div:last-child { display: none; }
			.history-logout { width: 32px; height: 32px; }
			.history-heading { align-items: flex-start; padding: 20px 0 15px; }
			.history-heading h1 { font-size: 23px; }
			.history-heading p { max-width: 220px; font-size: 11px; }
			.history-new-order { min-height: 42px; gap: 7px; padding: 0 11px; font-size: 11px; }
			.history-summary { gap: 7px; }
			.history-metric { display: block; padding: 12px; }
			.history-metric span, .history-metric strong { display: block; }
			.history-metric span { min-height: 26px; font-size: 10px; }
			.history-metric strong { margin-top: 5px; font-size: 14px; }
			.history-toolbar { align-items: stretch; flex-direction: column; gap: 10px; padding: 13px; }
			.history-toolbar > div { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
			.history-toolbar h2 { font-size: 13px; }
			.history-search { width: 100%; }
			.history-row { grid-template-columns: minmax(0, 1fr) auto; gap: 9px; padding: 14px 13px; }
			.history-primary { grid-column: 1; grid-row: 1; }
			.history-customer { grid-column: 1; grid-row: 2; }
			.history-payment { display: block; grid-column: 1; grid-row: 3; }
			.history-items { grid-column: 1 / -1; grid-row: 4; white-space: normal; }
			.history-total { grid-column: 2; grid-row: 1 / 4; align-self: center; }
		}
		@media (max-width: 360px) {
			.history-shell { padding-right: 9px; padding-left: 9px; }
			.history-nav a { padding: 7px; }
			.history-new-order { padding: 0 8px; }
		}
	</style>
</head>
<body class="history-body">
<div class="history-shell">
	<header class="history-header">
		<a class="history-brand" href="pos.php" aria-label="SIBROMO kasir">
			<span class="history-brand-mark" aria-hidden="true">B</span>
			<span>SIBROMO<small>Point of sale</small></span>
		</a>
		<div class="history-header-right">
			<nav class="history-nav" aria-label="Navigasi kasir">
				<a href="pos.php">Kasir</a>
				<a class="active" href="transaksi.php" aria-current="page">Transaksi</a>
			</nav>
			<div class="history-user">
				<span class="history-avatar" aria-hidden="true"><?= transaksi_h(strtoupper(substr($cashier_name, 0, 1))) ?></span>
				<div><strong><?= transaksi_h($cashier_name) ?></strong><small>Petugas kasir</small></div>
			</div>
			<a class="history-logout" href="logout.php" aria-label="Keluar" title="Keluar">↗</a>
		</div>
	</header>

	<main>
		<section class="history-heading">
			<div>
				<p class="history-kicker">Laporan penjualan</p>
				<h1>Transaksi</h1>
				<p>Riwayat penjualan kasir yang tercatat di sistem pesanan.</p>
			</div>
			<a class="history-new-order" href="pos.php"><span class="history-new-order-mark" aria-hidden="true">+</span><span>Transaksi baru</span></a>
		</section>

		<section class="history-summary" aria-label="Ringkasan hari ini">
			<div class="history-metric"><span>Transaksi hari ini</span><strong><?= number_format((int) $daily['orders_today'], 0, ',', '.') ?></strong></div>
			<div class="history-metric"><span>Penjualan hari ini</span><strong><?= transaksi_money((float) $daily['sales_today']) ?></strong></div>
		</section>

		<section class="history-panel" aria-label="Daftar transaksi kasir">
			<div class="history-toolbar">
				<div><h2>Transaksi terbaru</h2><span><?= count($orders) ?> terakhir</span></div>
				<input class="history-search" id="history-search" type="search" placeholder="Cari nomor pesanan atau pelanggan..." aria-label="Cari transaksi">
			</div>
			<div class="history-list" id="history-list">
				<?php if (!$orders): ?>
					<div class="history-empty"><strong>Belum ada transaksi POS</strong><p>Pesanan yang dibuat melalui halaman kasir akan muncul di sini.</p></div>
				<?php endif; ?>
				<?php foreach ($orders as $order): ?>
					<?php
					$status = (string) $order['status_pesanan'];
					$order_detail_rows = $details_by_order[$order['id_pesanan']] ?? [];
					$search_parts = [
						$order['id_pesanan'],
						$order['nama_lengkap'] ?? '',
						$order['no_whatsapp'] ?? '',
						$order['nama_metode'] ?? '',
						$order['ringkasan_item'] ?? ''
					];
					foreach ($order_detail_rows as $detail) {
						$search_parts[] = $detail['nama_produk_snapshot'];
						$search_parts[] = $detail['catatan_item'] ?? '';
					}
					$search_index = strtolower(implode(' ', $search_parts));
					?>
					<article class="history-row" data-transaction data-search="<?= transaksi_h($search_index) ?>">
						<div class="history-primary">
							<strong><?= transaksi_h($order['id_pesanan']) ?></strong>
							<small><?= date('d M Y · H:i', strtotime($order['waktu_pesanan'])) ?></small>
						</div>
						<div class="history-customer">
							<strong><?= transaksi_h($order['nama_lengkap'] ?? 'Pelanggan') ?></strong>
							<small><?= transaksi_h($order['no_whatsapp'] ?? '') ?></small>
						</div>
						<div class="history-payment">
							<strong><?= transaksi_h($order['nama_metode'] ?? 'Pembayaran') ?></strong>
							<small><?= number_format((int) $order['jumlah_item'], 0, ',', '.') ?> item · <?= number_format((int) $order['jenis_item'], 0, ',', '.') ?> menu</small>
						</div>
						<div class="history-items">
							<details class="history-detail">
								<summary>
									<span>Rincian menu</span>
									<span><?= number_format((int) $order['jumlah_item'], 0, ',', '.') ?> item · <?= number_format((int) $order['jenis_item'], 0, ',', '.') ?> menu</span>
								</summary>
								<div class="history-detail-list">
									<?php foreach ($order_detail_rows as $detail): ?>
										<?php $item_note = trim((string) ($detail['catatan_item'] ?? '')); ?>
										<div class="history-detail-item">
											<div class="history-detail-line">
												<strong><?= transaksi_h($detail['nama_produk_snapshot']) ?></strong>
												<strong><?= transaksi_money((int) $detail['qty'] * (float) $detail['harga_snapshot']) ?></strong>
											</div>
											<div class="history-detail-meta">
												<?= number_format((int) $detail['qty'], 0, ',', '.') ?> × <?= transaksi_money((float) $detail['harga_snapshot']) ?>
											</div>
											<?php if ($item_note !== ''): ?>
												<div class="history-detail-note"><strong>Catatan request</strong><span><?= nl2br(transaksi_h($item_note), false) ?></span></div>
											<?php else: ?>
												<div class="history-detail-note is-empty">Tanpa catatan</div>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
									<?php if (!$order_detail_rows): ?>
										<p class="history-detail-empty">Detail menu tidak tersedia.</p>
									<?php endif; ?>
								</div>
							</details>
						</div>
						<div class="history-total">
							<strong><?= transaksi_money((float) $order['grand_total']) ?></strong>
							<span class="<?= $status === 'dibatalkan' ? 'cancelled' : '' ?>"><?= transaksi_h($status_labels[$status] ?? ucfirst($status)) ?></span>
						</div>
					</article>
				<?php endforeach; ?>
				<div class="history-empty" id="history-no-match" hidden><strong>Transaksi tidak ditemukan</strong><p>Coba kata kunci lain.</p></div>
			</div>
		</section>
	</main>
	<footer class="history-footnote">Data produk dan total diambil dari snapshot detail pesanan.</footer>
</div>
<script>
(function () {
	'use strict';
	var search = document.getElementById('history-search');
	var rows = document.querySelectorAll('[data-transaction]');
	var noMatch = document.getElementById('history-no-match');
	search.addEventListener('input', function () {
		var term = search.value.toLocaleLowerCase('id-ID');
		var visible = 0;
		Array.prototype.forEach.call(rows, function (row) {
			var matches = row.getAttribute('data-search').indexOf(term) !== -1;
			row.hidden = !matches;
			if (matches) visible += 1;
		});
		noMatch.hidden = visible !== 0 || rows.length === 0;
	});
})();
</script>
</body>
</html>
