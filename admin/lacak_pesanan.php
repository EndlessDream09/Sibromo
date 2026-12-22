<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
$error = '';
$order = null;
$items = [];
$tracking = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$order_id = trim($_POST['id_pesanan'] ?? '');
	$identity = trim($_POST['identity'] ?? '');
	if ($order_id === '' || $identity === '') {
		$error = 'ID pesanan dan email atau nomor WhatsApp wajib diisi.';
	} else {
		$query = $koneksi->prepare('SELECT p.*, pl.nama_lengkap, pl.email, pl.no_whatsapp, mg.nama_metode AS metode_pengiriman FROM pesanan p INNER JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan INNER JOIN metode_pengiriman mg ON mg.id_pengiriman = p.id_pengiriman WHERE p.id_pesanan = ? AND (pl.email = ? OR pl.no_whatsapp = ?) LIMIT 1');
		$query->bind_param('sss', $order_id, $identity, $identity);
		$query->execute();
		$order = $query->get_result()->fetch_assoc();
		$query->close();
		if (!$order) {
			$error = 'Pesanan tidak ditemukan. Periksa kembali ID dan identitas pemesan.';
		} else {
			$item_query = $koneksi->prepare('SELECT nama_produk_snapshot, qty, harga_snapshot FROM detail_pesanan WHERE id_pesanan = ? ORDER BY nama_produk_snapshot');
			$item_query->bind_param('s', $order_id); $item_query->execute(); $items = $item_query->get_result()->fetch_all(MYSQLI_ASSOC); $item_query->close();
			$track_query = $koneksi->prepare('SELECT status_update, waktu_update FROM riwayat_lacak_pesanan WHERE id_pesanan = ? ORDER BY waktu_update DESC');
			$track_query->bind_param('s', $order_id); $track_query->execute(); $tracking = $track_query->get_result()->fetch_all(MYSQLI_ASSOC); $track_query->close();
		}
	}
}
function track_e(?string $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function track_rupiah(float $value): string { return 'Rp' . number_format($value, 0, ',', '.'); }
function track_label(string $status): string { return ucfirst(str_replace('_', ' ', $status)); }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Lacak Pesanan | SIBROMO</title><link rel="stylesheet" href="../assets/style.css?v=20260925"></head>
<body class="tracking-page"><header class="tracking-header"><a class="brand" href="../index.php"><span>SIBROMO<small>Jatirangga, Bekasi</small></span></a><a class="back-link" href="../index.php">← Kembali ke website</a></header><main class="tracking-main"><div class="tracking-intro"><span class="eyebrow">Perjalanan pesanan</span><h1>Lacak pesananmu.</h1><p>Masukkan ID pesanan dan email atau nomor WhatsApp yang digunakan saat memesan.</p></div><section class="tracking-card"><form method="post" class="tracking-form"><div class="form-group"><label for="track-order">ID pesanan</label><input class="admin-input" id="track-order" name="id_pesanan" value="<?= track_e($_POST['id_pesanan'] ?? '') ?>" placeholder="Contoh: ORD250925001" required></div><div class="form-group"><label for="track-identity">Email atau nomor WhatsApp</label><input class="admin-input" id="track-identity" name="identity" value="<?= track_e($_POST['identity'] ?? '') ?>" placeholder="Email atau 08xx..." required></div><button class="btn btn-primary" type="submit">Lacak pesanan <span>→</span></button></form><?php if ($error !== ''): ?><div class="notice tracking-notice"><?= track_e($error) ?></div><?php endif; ?></section><?php if ($order): ?><section class="tracking-result"><div class="tracking-result-head"><div><span class="eyebrow">Pesanan ditemukan</span><h2><?= track_e($order['id_pesanan']) ?></h2><p><?= track_e($order['nama_lengkap']) ?> · <?= date('d M Y, H:i', strtotime($order['waktu_pesanan'])) ?></p></div><span class="order-status status-<?= track_e($order['status_pesanan']) ?>"><?= track_e(track_label($order['status_pesanan'])) ?></span></div><div class="tracking-layout"><div class="tracking-summary"><div><small>Total pesanan</small><strong><?= track_rupiah((float) $order['grand_total']) ?></strong></div><div><small>Pengiriman</small><strong><?= track_e($order['metode_pengiriman']) ?></strong></div><div><small>Alamat</small><strong><?= track_e($order['snapshot_alamat']) ?></strong></div></div><div class="tracking-timeline"><h3>Status pesanan</h3><?php if (!$tracking): ?><div class="tracking-step is-current"><i></i><span>Pesanan <?= track_e(track_label($order['status_pesanan'])) ?><small>Informasi status terbaru</small></span></div><?php else: foreach ($tracking as $track): ?><div class="tracking-step is-current"><i></i><span><?= track_e($track['status_update']) ?><small><?= date('d M Y, H:i', strtotime($track['waktu_update'])) ?></small></span></div><?php endforeach; endif; ?></div></div><?php if ($items): ?><div class="tracking-items"><h3>Detail pesanan</h3><?php foreach ($items as $item): ?><div><span><?= track_e($item['nama_produk_snapshot']) ?> × <?= (int) $item['qty'] ?></span><strong><?= track_rupiah((float) $item['harga_snapshot'] * (int) $item['qty']) ?></strong></div><?php endforeach; ?></div><?php endif; ?></section><?php endif; ?></main></body></html>
