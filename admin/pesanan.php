<?php
require_once __DIR__ . '/_module_helpers.php';
$active_page = 'pesanan'; $error = ''; $success = $_GET['success'] ?? ''; $detail = null; $detail_items = []; $tracking = [];
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (empty($_SESSION['admin_struk_csrf'])) { $_SESSION['admin_struk_csrf'] = bin2hex(random_bytes(32)); }
$status_options = ['pending', 'menunggu_verifikasi', 'dibayar', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];
try {

	if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
		$id = $_POST['id_pesanan'] ?? ''; $status = $_POST['status_pesanan'] ?? '';
		if (!in_array($status, $status_options, true)) { throw new RuntimeException('Status pesanan tidak valid.'); }
		$update = $koneksi->prepare('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?'); $update->bind_param('ss', $status, $id); $update->execute(); $update->close();
		$track = $koneksi->prepare('INSERT INTO riwayat_lacak_pesanan (id_lacak, id_pesanan, status_update) VALUES (?, ?, ?)'); $track_id = admin_id('TRK', 2); $track_label = 'Status diperbarui menjadi ' . admin_status_label($status); $track->bind_param('sss', $track_id, $id, $track_label); $track->execute(); $track->close();
		admin_redirect('pesanan.php', 'Status pesanan berhasil diperbarui.');
	}
} catch (Throwable $exception) { $error = $exception->getMessage(); }
if (!empty($_GET['detail'])) {
	$query = $koneksi->prepare('SELECT p.*, pl.nama_lengkap, pl.email, pl.no_whatsapp, mp.nama_metode AS metode_pembayaran, mg.nama_metode AS metode_pengiriman, v.kode_voucher FROM pesanan p INNER JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan INNER JOIN metode_pembayaran mp ON mp.id_pembayaran = p.id_pembayaran INNER JOIN metode_pengiriman mg ON mg.id_pengiriman = p.id_pengiriman LEFT JOIN voucher v ON v.id_voucher = p.id_voucher WHERE p.id_pesanan = ? LIMIT 1'); $query->bind_param('s', $_GET['detail']); $query->execute(); $detail = $query->get_result()->fetch_assoc(); $query->close();
	if ($detail) { $items = $koneksi->prepare('SELECT nama_produk_snapshot, qty, harga_snapshot, catatan_item FROM detail_pesanan WHERE id_pesanan = ? ORDER BY nama_produk_snapshot, id_detail'); $items->bind_param('s', $_GET['detail']); $items->execute(); $detail_items = $items->get_result()->fetch_all(MYSQLI_ASSOC); $items->close(); $tracks = $koneksi->prepare('SELECT status_update, waktu_update FROM riwayat_lacak_pesanan WHERE id_pesanan = ? ORDER BY waktu_update DESC'); $tracks->bind_param('s', $_GET['detail']); $tracks->execute(); $tracking = $tracks->get_result()->fetch_all(MYSQLI_ASSOC); $tracks->close(); }
}
$status_filter = $_GET['status'] ?? '';
$sql = 'SELECT p.id_pesanan, p.grand_total, p.status_pesanan, p.waktu_pesanan, pl.nama_lengkap, mp.nama_metode AS metode_pembayaran, mg.nama_metode AS metode_pengiriman FROM pesanan p INNER JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan INNER JOIN metode_pembayaran mp ON mp.id_pembayaran = p.id_pembayaran INNER JOIN metode_pengiriman mg ON mg.id_pengiriman = p.id_pengiriman';
if (in_array($status_filter, $status_options, true)) { $sql .= ' WHERE p.status_pesanan = ?'; $list = $koneksi->prepare($sql . ' ORDER BY p.waktu_pesanan DESC'); $list->bind_param('s', $status_filter); } else { $list = $koneksi->prepare($sql . ' ORDER BY p.waktu_pesanan DESC'); }
$list->execute(); $orders = $list->get_result()->fetch_all(MYSQLI_ASSOC); $list->close();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pesanan | Dashboard Admin SIBROMO</title><link rel="stylesheet" href="../assets/style.css"><style>
.print-receipt { display:none; }
.print-receipt-btn {
    border:0; padding:10px 15px; border-radius:10px; cursor:pointer;
    background:#3f2115; color:#fff; font-weight:700;
}
@media print {
    @page { size: A5 portrait; margin: 10mm; }
    body * { visibility:hidden !important; }
    #print-receipt, #print-receipt * { visibility:visible !important; }
    #print-receipt {
        display:block !important;
        position:absolute;
        left:0; top:0;
        width:100%;
        color:#222;
        background:#fff;
        font-family:Arial,sans-serif;
        font-size:11px;
    }
    .print-receipt-header { text-align:center; margin-bottom:18px; }
    .print-receipt-header h1 { margin:0; font-size:24px; }
    .print-receipt-header p { margin:3px 0; }
    .print-receipt-meta {
        display:grid; grid-template-columns:1fr 1fr;
        gap:7px 18px; margin-bottom:18px;
        border-top:1px dashed #777; border-bottom:1px dashed #777;
        padding:10px 0;
    }
    .print-receipt-meta div { display:flex; flex-direction:column; gap:2px; }
    .print-receipt-meta strong { font-size:9px; text-transform:uppercase; color:#666; }
    .print-receipt-items { width:100%; border-collapse:collapse; }
    .print-receipt-items th, .print-receipt-items td {
        padding:6px 4px; border-bottom:1px solid #ddd; text-align:left; vertical-align:top;
    }
    .print-receipt-items th { font-size:9px; text-transform:uppercase; }
    .print-receipt-items td:nth-child(2),
    .print-receipt-items th:nth-child(2) { text-align:center; width:35px; }
    .print-receipt-items td:nth-child(3),
    .print-receipt-items th:nth-child(3),
    .print-receipt-items td:nth-child(5),
    .print-receipt-items th:nth-child(5) { text-align:right; white-space:nowrap; }
    .print-receipt-totals { margin-top:14px; margin-left:auto; width:60%; }
    .print-receipt-totals p { display:flex; justify-content:space-between; margin:5px 0; }
    .print-receipt-totals .grand { border-top:1px solid #222; padding-top:8px; font-size:14px; }
    .print-receipt-footer { text-align:center; margin-top:24px; padding-top:10px; border-top:1px dashed #777; }
}
</style></head>
<body class="admin-body"><div class="admin-layout"><?php require __DIR__ . '/sidebar.php'; ?><main class="admin-main module-main"><header class="admin-topbar"><button class="menu-toggle" type="button" data-sidebar-open aria-label="Buka menu">☰</button><div><span class="eyebrow">Transaksi masuk</span><h1>Manajemen pesanan</h1><p>Pantau status dan detail pesanan pelanggan.</p></div></header>
<?php if ($error !== ''): ?><div class="notice module-notice"><?= admin_e($error) ?></div><?php elseif ($success !== ''): ?><div class="success-notice module-notice"><?= admin_e($success) ?></div><?php endif; ?>
<section class="panel module-table-panel"><div class="module-heading"><div><span class="eyebrow">Semua transaksi</span><h2>Daftar pesanan</h2></div><form class="inline-filter" method="get"><select name="status" onchange="this.form.submit()"><option value="">Semua status</option><?php foreach ($status_options as $status): ?><option value="<?= admin_e($status) ?>"<?= $status_filter === $status ? ' selected' : '' ?>><?= admin_e(admin_status_label($status)) ?></option><?php endforeach; ?></select></form></div><div class="table-wrap"><table class="module-table order-table"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Waktu</th><th>Pengiriman</th><th>Total</th><th>Status</th><th>Detail</th></tr></thead><tbody><?php if (!$orders): ?><tr><td colspan="7" class="empty-state">Belum ada pesanan.</td></tr><?php else: foreach ($orders as $order): ?><tr><td><strong><?= admin_e($order['id_pesanan']) ?></strong></td><td><?= admin_e($order['nama_lengkap']) ?></td><td><?= date('d M Y, H:i', strtotime($order['waktu_pesanan'])) ?></td><td><?= admin_e($order['metode_pengiriman']) ?></td><td><strong><?= admin_rupiah((float) $order['grand_total']) ?></strong><small><?= admin_e($order['metode_pembayaran']) ?></small></td><td><form class="status-form" method="post"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id_pesanan" value="<?= admin_e($order['id_pesanan']) ?>"><select name="status_pesanan" onchange="this.form.submit()" class="order-status-select status-<?= admin_e($order['status_pesanan']) ?>"><?php foreach ($status_options as $status): ?><option value="<?= admin_e($status) ?>"<?= $order['status_pesanan'] === $status ? ' selected' : '' ?>><?= admin_e(admin_status_label($status)) ?></option><?php endforeach; ?></select></form></td><td><a class="text-link" href="pesanan.php?detail=<?= admin_e($order['id_pesanan']) ?>#order-detail">Lihat</a></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
<?php if ($detail): ?><section class="order-detail-grid" id="order-detail"><div class="panel detail-card"><div class="module-heading"><div><span class="eyebrow">Informasi transaksi</span><h2><?= admin_e($detail['id_pesanan']) ?></h2></div><span class="order-status status-<?= admin_e($detail['status_pesanan']) ?>"><?= admin_e(admin_status_label($detail['status_pesanan'])) ?></span><button type="button" class="print-receipt-btn" onclick="printReceipt()">Print Struk</button></div><div class="detail-meta"><div><small>Pelanggan</small><strong><?= admin_e($detail['nama_lengkap']) ?></strong><span><?= admin_e($detail['email']) ?></span><span><?= admin_e($detail['no_whatsapp']) ?></span></div><div><small>Pengiriman</small><strong><?= admin_e($detail['metode_pengiriman']) ?></strong><span><?= admin_e($detail['snapshot_alamat']) ?></span></div><div><small>Pembayaran</small><strong><?= admin_e($detail['metode_pembayaran']) ?></strong><span><?= admin_e($detail['id_transaksi_gateway'] ?? 'Tidak ada transaksi gateway') ?></span></div></div><div class="table-wrap"><table class="module-table"><thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Catatan</th><th>Subtotal</th></tr></thead><tbody><?php if (!$detail_items): ?><tr><td colspan="5" class="empty-state">Detail produk belum tersedia.</td></tr><?php else: foreach ($detail_items as $item): ?><tr><td><?= admin_e($item['nama_produk_snapshot']) ?></td><td><?= (int) $item['qty'] ?></td><td><?= admin_rupiah((float) $item['harga_snapshot']) ?></td><td><?= trim((string) ($item['catatan_item'] ?? '')) !== '' ? nl2br(admin_e($item['catatan_item'])) : '<span class="muted">Tanpa catatan</span>' ?></td><td><?= admin_rupiah((float) $item['harga_snapshot'] * (int) $item['qty']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
<div id="print-receipt" class="print-receipt" aria-hidden="true">
<div class="print-receipt-header">
<h1>SIBROMO</h1>
<p>Kopi Bromo</p>
<p>Struk Pesanan</p>
</div>
<div class="print-receipt-meta">
<div><strong>No. Pesanan</strong><span><?= admin_e($detail['id_pesanan']) ?></span></div>
<div><strong>Tanggal</strong><span><?= date('d M Y, H:i', strtotime($detail['waktu_pesanan'])) ?></span></div>
<div><strong>Pelanggan</strong><span><?= admin_e($detail['nama_lengkap']) ?></span></div>
<div><strong>Pembayaran</strong><span><?= admin_e($detail['metode_pembayaran']) ?></span></div>
<div><strong>Pengiriman</strong><span><?= admin_e($detail['metode_pengiriman']) ?></span></div>
</div>
<table class="print-receipt-items">
<thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Catatan</th><th>Subtotal</th></tr></thead>
<tbody>
<?php foreach ($detail_items as $item): ?>
<tr>
<td><?= admin_e($item['nama_produk_snapshot']) ?></td>
<td><?= (int) $item['qty'] ?></td>
<td><?= admin_rupiah((float) $item['harga_snapshot']) ?></td>
<td><?= trim((string) ($item['catatan_item'] ?? '')) !== '' ? nl2br(admin_e($item['catatan_item'])) : 'Tanpa catatan' ?></td>
<td><?= admin_rupiah((float) $item['harga_snapshot'] * (int) $item['qty']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="print-receipt-totals">
<p>Total produk <strong><?= admin_rupiah((float) $detail['total_produk']) ?></strong></p>
<p>Ongkir <strong><?= admin_rupiah((float) $detail['biaya_ongkir']) ?></strong></p>
<p>Biaya admin <strong><?= admin_rupiah((float) $detail['biaya_admin']) ?></strong></p>
<p class="grand"><strong>Grand total</strong><strong><?= admin_rupiah((float) $detail['grand_total']) ?></strong></p>
</div>
<p class="print-receipt-footer">Terima kasih telah memesan di SIBROMO.</p>
</div>
<div class="order-totals"><span>Total produk <strong><?= admin_rupiah((float) $detail['total_produk']) ?></strong></span><span>Ongkir <strong><?= admin_rupiah((float) $detail['biaya_ongkir']) ?></strong></span><span>Biaya admin <strong><?= admin_rupiah((float) $detail['biaya_admin']) ?></strong></span><span class="grand-total">Grand total <strong><?= admin_rupiah((float) $detail['grand_total']) ?></strong></span></div></div><div class="panel detail-card"><div class="module-heading"><div><span class="eyebrow">Timeline</span><h2>Riwayat status</h2></div></div><div class="timeline"><?php if (!$tracking): ?><p class="muted">Belum ada riwayat status.</p><?php else: foreach ($tracking as $track): ?><div><i></i><span><?= admin_e($track['status_update']) ?><small><?= date('d M Y, H:i', strtotime($track['waktu_update'])) ?></small></span></div><?php endforeach; endif; ?></div></div></section><?php endif; ?>
</main></div><script>document.querySelectorAll('[data-sidebar-open]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.add('sidebar-open'); }); }); document.querySelectorAll('[data-sidebar-close]').forEach(function (button) { button.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); }); });function printReceipt() {
    var receipt = document.getElementById('print-receipt');
    if (!receipt) return;
    window.print();
}
</script></body></html>
