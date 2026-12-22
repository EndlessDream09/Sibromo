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
	unset($_SESSION['pelanggan_id'], $_SESSION['pelanggan_nama']);
	session_regenerate_id(true);
	header('Location: login.php');
	exit;
}

function akun_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function akun_rupiah(float $value): string {
	return 'Rp' . number_format($value, 0, ',', '.');
}

function akun_id_alamat(): string {
	return 'ADR' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
}

if (empty($_SESSION['akun_csrf'])) {
	$_SESSION['akun_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success = $_SESSION['akun_notice'] ?? '';
unset($_SESSION['akun_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	try {
		if (!hash_equals($_SESSION['akun_csrf'], $_POST['csrf_token'] ?? '')) {
			throw new RuntimeException('Sesi formulir berakhir. Muat ulang halaman lalu coba lagi.');
		}
		$customer_id = (string) $_SESSION['pelanggan_id'];
		$action = $_POST['action'] ?? '';
		if ($action === 'add_address') {
			$label = trim($_POST['label_alamat'] ?? '');
			$address = trim($_POST['alamat_lengkap'] ?? '');
			if ($label === '' || mb_strlen($label, 'UTF-8') > 50 || $address === '' || mb_strlen($address, 'UTF-8') > 2000) {
				throw new RuntimeException('Label wajib diisi maksimal 50 karakter dan alamat maksimal 2.000 karakter.');
			}
			$address_id = akun_id_alamat();
			$save = $koneksi->prepare('INSERT INTO alamat_pelanggan (id_alamat, id_pelanggan, label_alamat, alamat_lengkap) VALUES (?, ?, ?, ?)');
			$save->bind_param('ssss', $address_id, $customer_id, $label, $address);
			$save->execute();
			$save->close();
			$_SESSION['akun_notice'] = 'Alamat pengiriman berhasil ditambahkan.';
			header('Location: akun.php#addresses');
			exit;
		}
		if ($action === 'delete_address') {
			$address_id = trim($_POST['id_alamat'] ?? '');
			$delete = $koneksi->prepare('DELETE FROM alamat_pelanggan WHERE id_alamat = ? AND id_pelanggan = ?');
			$delete->bind_param('ss', $address_id, $customer_id);
			$delete->execute();
			$deleted = $delete->affected_rows === 1;
			$delete->close();
			if (!$deleted) {
				throw new RuntimeException('Alamat tidak ditemukan pada akun ini.');
			}
			$_SESSION['akun_notice'] = 'Alamat pengiriman berhasil dihapus.';
			header('Location: akun.php#addresses');
			exit;
		}
		throw new RuntimeException('Aksi akun tidak dikenal.');
	} catch (Throwable $exception) {
		$error = $exception->getMessage();
	}
}

$customer_id = (string) $_SESSION['pelanggan_id'];
$address_query = $koneksi->prepare('SELECT id_alamat, label_alamat, alamat_lengkap FROM alamat_pelanggan WHERE id_pelanggan = ? ORDER BY label_alamat, id_alamat');
$address_query->bind_param('s', $customer_id);
$address_query->execute();
$addresses = $address_query->get_result()->fetch_all(MYSQLI_ASSOC);
$address_query->close();

$voucher_column = $koneksi->query("SHOW COLUMNS FROM voucher LIKE 'terpakai'");
if ($voucher_column->num_rows === 0) {
	$koneksi->query('ALTER TABLE voucher ADD COLUMN terpakai INT NOT NULL DEFAULT 0 AFTER kuota');
}
$voucher_column->close();
$vouchers = $koneksi->query('SELECT kode_voucher, nama_voucher, jenis_diskon, nilai_diskon, minimal_belanja, maksimal_diskon, kuota, terpakai, tanggal_selesai FROM voucher WHERE status_aktif = 1 AND tanggal_mulai <= NOW() AND tanggal_selesai >= NOW() AND (kuota IS NULL OR terpakai < kuota) ORDER BY tanggal_selesai, nama_voucher')->fetch_all(MYSQLI_ASSOC);

$tier_labels = ['lead' => 'Pelanggan baru', 'reguler' => 'Pelanggan reguler', 'vip' => 'Pelanggan VIP'];
$tier = $tier_labels[$customer['tipe_pelanggan']] ?? 'Pelanggan SIBROMO';
$profile_photo = $customer['foto_profil'] ?? '';
if ($profile_photo !== '' && strpos($profile_photo, 'assets/') === 0) {
	$profile_photo = '../' . $profile_photo;
}
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#f6f4f0">
	<title>Akun Saya | SIBROMO</title>
	<link rel="stylesheet" href="../assets/style.css?v=20260929">
	<style>
		.account-page { min-height: 100vh; background: #f6f4f0; color: #2d2925; }
		.account-shell { width: min(640px, calc(100% - 32px)); margin: 0 auto; padding: 0 0 24px; }
		.account-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 19px 0 14px; }
		.account-brand { color: #3b2519; font: 700 17px Georgia, serif; text-decoration: none; }
		.account-brand small { display: block; margin-top: 3px; color: #917a68; font: 500 9px 'DM Sans', sans-serif; }
		.account-header-link { color: #7b5b43; font-size: 10px; font-weight: 700; text-decoration: none; }
		.account-profile { position: relative; display: grid; grid-template-columns: 56px minmax(0, 1fr) auto; align-items: center; gap: 11px; border: 1px solid #ebe7e1; border-radius: 11px; padding: 15px; background: #fff; box-shadow: 0 2px 8px #32261b08; }
		.account-avatar { display: grid; width: 56px; height: 56px; overflow: hidden; place-items: center; border: 2px solid #fff; border-radius: 50%; background: #ead9ca; color: #754829; font: 700 22px Georgia, serif; box-shadow: 0 0 0 1px #eaded2; }
		.account-avatar img { width: 100%; height: 100%; object-fit: cover; }
		.account-profile-name { overflow: hidden; color: #332920; font-size: 14px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
		.account-profile-email { overflow: hidden; margin-top: 4px; color: #96887c; font-size: 10px; text-overflow: ellipsis; white-space: nowrap; }
		.account-edit { align-self: start; border: 1px solid #e9dfd4; border-radius: 6px; padding: 7px 9px; color: #74543c; font-size: 9px; font-weight: 700; text-decoration: none; white-space: nowrap; }
		.account-metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-top: 9px; }
		.account-metric { display: flex; align-items: center; justify-content: space-between; gap: 8px; border: 1px solid #ebe7e1; border-radius: 8px; padding: 11px 13px; background: #fff; }
		.account-metric span { color: #938376; font-size: 9px; }
		.account-metric strong { color: #513d2c; font-size: 11px; }
		.account-metric.points strong { color: #bd842d; font-size: 15px; }
		.account-flash { margin-top: 12px; border-radius: 7px; padding: 10px 12px; background: #fff0e9; color: #8f3d2e; font-size: 10px; }
		.account-flash.success { background: #edf4e8; color: #496d40; }
		.account-section { margin-top: 20px; }
		.account-section-title { margin: 0 0 9px; color: #51463d; font-size: 12px; font-weight: 800; }
		.account-menu { overflow: hidden; border: 1px solid #ebe7e1; border-radius: 10px; background: #fff; box-shadow: 0 2px 8px #32261b08; }
		.account-menu-link, .account-menu details > summary { display: flex; width: 100%; min-height: 49px; align-items: center; gap: 11px; border: 0; border-bottom: 1px solid #f1eeea; padding: 10px 13px; background: transparent; color: #504942; font: 500 11px 'DM Sans', sans-serif; text-align: left; text-decoration: none; cursor: pointer; list-style: none; }
		.account-menu-link:last-child, .account-menu details:last-child > summary { border-bottom: 0; }
		.account-menu details[open] > summary { border-bottom: 1px solid #f1eeea; }
		.account-menu details > summary::-webkit-details-marker { display: none; }
		.account-menu-icon { display: grid; flex: 0 0 23px; width: 23px; height: 23px; place-items: center; color: #5b5047; font-size: 16px; }
		.account-menu-label { min-width: 0; flex: 1; }
		.account-menu-arrow { color: #ae9a86; font-size: 16px; }
		.account-menu details[open] .account-menu-arrow { transform: rotate(90deg); }
		.account-menu-content { padding: 13px; background: #fffdf9; }
		.account-empty { border-radius: 7px; padding: 13px; background: #f8f5f0; color: #887a6d; font-size: 10px; line-height: 1.55; }
		.account-empty strong { display: block; margin-bottom: 3px; color: #514438; font-size: 11px; }
		.account-empty a { color: #97582d; font-weight: 700; }
		.account-address-form { display: grid; gap: 9px; }
		.account-address-form label { display: block; margin-bottom: 5px; color: #6b5b4d; font-size: 9px; font-weight: 700; }
		.account-address-form input, .account-address-form textarea { width: 100%; border: 1px solid #e8dfd5; border-radius: 6px; padding: 9px 10px; outline: none; background: #fff; color: #3a3027; font: 10px 'DM Sans', sans-serif; }
		.account-address-form textarea { min-height: 69px; resize: vertical; }
		.account-address-form input:focus, .account-address-form textarea:focus { border-color: #a85b25; box-shadow: 0 0 0 3px #a85b2515; }
		.account-primary-button { justify-self: start; min-height: 34px; border: 0; border-radius: 6px; padding: 0 12px; background: #3b2519; color: #fff; font: 700 9px 'DM Sans', sans-serif; cursor: pointer; }
		.account-address-list { display: grid; gap: 8px; margin-bottom: 12px; }
		.account-address { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; border: 1px solid #eee7df; border-radius: 7px; padding: 10px; background: #fff; }
		.account-address strong { display: block; color: #4c3a2b; font-size: 10px; }
		.account-address p { margin: 4px 0 0; color: #867669; font-size: 9px; line-height: 1.5; white-space: pre-line; }
		.account-delete { border: 0; background: transparent; color: #a64e3d; font: 700 9px 'DM Sans', sans-serif; cursor: pointer; }
		.account-vouchers { display: grid; gap: 8px; }
		.account-voucher { border: 1px dashed #ddc7ad; border-radius: 7px; padding: 10px; background: #fffaf3; }
		.account-voucher-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
		.account-voucher-top strong { color: #784520; font-size: 11px; }
		.account-voucher-top code { border-radius: 4px; padding: 4px 6px; background: #f1e4d4; color: #603619; font: 700 9px 'DM Sans', sans-serif; }
		.account-voucher p { margin: 5px 0 0; color: #897768; font-size: 9px; line-height: 1.5; }
		.account-policy { color: #75675b; font-size: 10px; line-height: 1.7; }
		.account-policy h3 { margin: 0 0 5px; color: #514438; font-size: 11px; }
		.account-policy p { margin: 0 0 10px; }
		.account-logout { display: flex; align-items: center; gap: 11px; margin-top: 20px; border: 1px solid #f0d8d2; border-radius: 9px; padding: 13px; background: #fff; color: #a04438; font-size: 11px; font-weight: 700; text-decoration: none; }
		.account-logout .account-menu-icon { color: #a04438; }
		.account-version { margin: 16px 0 0; color: #a5998d; font-size: 9px; text-align: center; }
		@media (min-width: 761px) { .account-shell { padding-top: 10px; } }
		@media (max-width: 430px) {
			.account-shell { width: calc(100% - 24px); }
			.account-header { padding-top: 14px; }
			.account-profile { grid-template-columns: 49px minmax(0, 1fr) auto; gap: 9px; padding: 12px; }
			.account-avatar { width: 49px; height: 49px; }
			.account-profile-name { font-size: 12px; }
			.account-edit { padding: 7px; font-size: 8px; }
		}
	</style>
</head>
<body class="account-page">
	<?php $customer_nav_active = 'account'; require __DIR__ . '/navbar.php'; ?>
	<div class="account-shell">
		<header class="account-header"><a class="account-brand" href="beranda.php">Kopi Bromo<small>Jatirangga, Bekasi</small></a><a class="account-header-link" href="beranda.php">Kembali ke menu</a></header>
		<main>
			<section class="account-profile" aria-label="Profil pelanggan">
				<div class="account-avatar"><?php if ($profile_photo !== ''): ?><img src="<?= akun_e($profile_photo) ?>" alt="Foto profil <?= akun_e($customer['nama_lengkap']) ?>"><?php else: ?><?= akun_e(strtoupper(substr($customer['nama_lengkap'], 0, 1))) ?><?php endif; ?></div>
				<div><div class="account-profile-name"><?= akun_e($customer['nama_lengkap']) ?></div><div class="account-profile-email"><?= akun_e($customer['email']) ?></div></div>
				<a class="account-edit" href="profil.php">Edit profil </a>
			</section>
			<div class="account-metrics"><div class="account-metric"><span>Keanggotaan</span><strong><?= akun_e($tier) ?></strong></div><div class="account-metric points"><span>Bromo Point</span><strong><?= number_format((int) $customer['bromo_point'], 0, ',', '.') ?> pts</strong></div></div>
			<?php if ($error !== ''): ?><div class="account-flash" role="alert"><?= akun_e($error) ?></div><?php elseif ($success !== ''): ?><div class="account-flash success" role="status"><?= akun_e($success) ?></div><?php endif; ?>

			<section class="account-section"><h2 class="account-section-title">Akun</h2><div class="account-menu">
				<a class="account-menu-link" href="pesan.php"><span class="account-menu-icon" aria-hidden="true">▱</span><span class="account-menu-label">Kotak Masuk</span><span class="account-menu-arrow" aria-hidden="true">›</span></a>
				<details id="addresses"><summary><span class="account-menu-icon" aria-hidden="true">⌖</span><span class="account-menu-label">Alamat Pengiriman <small>(<?= count($addresses) ?>)</small></span><span class="account-menu-arrow" aria-hidden="true">›</span></summary><div class="account-menu-content">
					<?php if ($addresses): ?><div class="account-address-list"><?php foreach ($addresses as $address): ?><article class="account-address"><div><strong><?= akun_e($address['label_alamat']) ?></strong><p><?= akun_e($address['alamat_lengkap']) ?></p></div><form method="post" onsubmit="return confirm('Hapus alamat ini?')"><input type="hidden" name="csrf_token" value="<?= akun_e($_SESSION['akun_csrf']) ?>"><input type="hidden" name="action" value="delete_address"><input type="hidden" name="id_alamat" value="<?= akun_e($address['id_alamat']) ?>"><button class="account-delete" type="submit">Hapus</button></form></article><?php endforeach; ?></div><?php else: ?><div class="account-empty" style="margin-bottom:12px">Belum ada alamat tersimpan.</div><?php endif; ?>
					<form class="account-address-form" method="post"><input type="hidden" name="csrf_token" value="<?= akun_e($_SESSION['akun_csrf']) ?>"><input type="hidden" name="action" value="add_address"><div><label for="address-label">Label alamat</label><input id="address-label" name="label_alamat" maxlength="50" placeholder="Rumah, kantor, dan lainnya" required></div><div><label for="address-full">Alamat lengkap</label><textarea id="address-full" name="alamat_lengkap" maxlength="2000" placeholder="Nama jalan, nomor, RT/RW, kelurahan, dan patokan" required></textarea></div><button class="account-primary-button" type="submit">Simpan alamat</button></form>
				</div></details>
			</div></section>

			
            <section class="account-section"><h2 class="account-section-title">Pesanan</h2><div class="account-menu">
                <a class="account-menu-link" href="lacak.php"><span class="account-menu-icon" aria-hidden="true">▤</span><span class="account-menu-label">Riwayat Pesanan</span><span class="account-menu-arrow" aria-hidden="true">›</span></a>
                <a class="account-menu-link" href="review.php"><span class="account-menu-icon" aria-hidden="true">★</span><span class="account-menu-label">Ulasan &amp; Penilaian</span><span class="account-menu-arrow" aria-hidden="true">›</span></a>
                <details id="vouchers"><summary><span class="account-menu-icon" aria-hidden="true">◇</span><span class="account-menu-label">Voucher <small>(<?= count($vouchers) ?> aktif)</small></span><span class="account-menu-arrow" aria-hidden="true">›</span></summary><div class="account-menu-content"><?php if ($vouchers): ?><div class="account-vouchers"><?php foreach ($vouchers as $voucher): ?><article class="account-voucher"><div class="account-voucher-top"><strong><?= akun_e($voucher['nama_voucher']) ?></strong><code><?= akun_e($voucher['kode_voucher']) ?></code></div><p><?= $voucher['jenis_diskon'] === 'persentase' ? rtrim(rtrim(number_format((float) $voucher['nilai_diskon'], 2, ',', '.'), '0'), ',') . '% off' : akun_rupiah((float) $voucher['nilai_diskon']) . ' off' ?> · Min. belanja <?= akun_rupiah((float) $voucher['minimal_belanja']) ?><?php if ($voucher['maksimal_diskon'] !== null): ?> · Maks. diskon <?= akun_rupiah((float) $voucher['maksimal_diskon']) ?><?php endif; ?></p><p>Berlaku sampai <?= date('d M Y', strtotime($voucher['tanggal_selesai'])) ?>. Masukkan kode saat checkout.</p></article><?php endforeach; ?></div><?php else: ?><div class="account-empty">Belum ada voucher aktif saat ini. Promo baru akan tampil di sini.</div><?php endif; ?></div></details>
            </div></section>

			<section class="account-section"><h2 class="account-section-title">Informasi &amp; bantuan</h2><div class="account-menu">
				<details id="privacy"><summary><span class="account-menu-icon" aria-hidden="true">◈</span><span class="account-menu-label">Kebijakan Privasi</span><span class="account-menu-arrow" aria-hidden="true">›</span></summary><div class="account-menu-content account-policy"><h3>Perlindungan data pelanggan</h3><p>Kopi Bromo menggunakan nama, email, nomor WhatsApp, alamat, dan riwayat transaksi untuk mengelola akun, memproses pesanan, dan memberi layanan pelanggan.</p><p>Data akun tidak ditampilkan pada halaman publik. Informasi hanya diakses oleh petugas yang memerlukan untuk menjalankan layanan. Kami tidak menjual data pribadi pelanggan.</p><p>Untuk memperbarui data atau mengajukan pertanyaan privasi, hubungi kami melalui halaman kontak.</p></div></details>
				<details id="terms"><summary><span class="account-menu-icon" aria-hidden="true">▧</span><span class="account-menu-label">Ketentuan Layanan</span><span class="account-menu-arrow" aria-hidden="true">›</span></summary><div class="account-menu-content account-policy"><h3>Ketentuan penggunaan layanan</h3><p>Pelanggan bertanggung jawab menjaga kerahasiaan akun dan memastikan informasi kontak serta alamat pengiriman tetap benar.</p><p>Pesanan diproses setelah dikirim dan ketersediaan stok dikonfirmasi. Harga, biaya pengiriman, dan diskon yang ditampilkan saat checkout menjadi rincian transaksi yang berlaku.</p><p>Voucher mengikuti masa berlaku, kuota, dan minimum belanja yang tertera. Untuk pembatalan, kendala pembayaran, atau pengembalian, silakan hubungi Kopi Bromo.</p></div></details>
				<a class="account-menu-link" href="../kontak.php#contact-form"><span class="account-menu-icon" aria-hidden="true">ⓘ</span><span class="account-menu-label">Lapor Masalah</span><span class="account-menu-arrow" aria-hidden="true">›</span></a>
				<a class="account-menu-link" href="../tentang.php"><span class="account-menu-icon" aria-hidden="true">☕</span><span class="account-menu-label">Tentang Kopi Bromo</span><span class="account-menu-arrow" aria-hidden="true">›</span></a>
			</div></section>
			<a class="account-logout" href="logout.php"><span class="account-menu-icon" aria-hidden="true">↪</span>Keluar dari akun</a>
			<p class="account-version">SIBROMO · Jatirangga, Bekasi</p>
		</main>
	</div>
	<?php require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
