<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/pelanggan.php';

function contact_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$settings = $koneksi->query("SELECT nama_website, informasi_kontak FROM pengaturan_web WHERE id_pengaturan = 'SET01' LIMIT 1")->fetch_assoc() ?: ['nama_website' => 'Kopi Bromo', 'informasi_kontak' => '{}'];
$contact = json_decode($settings['informasi_kontak'] ?: '{}', true) ?: [];
$site_name = $settings['nama_website'] ?: 'Kopi Bromo';
$phone = trim($contact['telepon'] ?? '') ?: '+62 895-3144-0967';
$email = trim($contact['email'] ?? '') ?: 'salam@kopibromo.com';
$address = trim($contact['alamat'] ?? '') ?: 'Jl. Raya Jatiwarna, Pondok Melati, Jatiwarna, Kota Bekasi, Jawa Barat 17415';
$tel = preg_replace('/[^0-9+]/', '', $phone);
$whatsapp = preg_replace('/\D+/', '', $phone);
if (str_starts_with($whatsapp, '0')) {
	$whatsapp = '62' . substr($whatsapp, 1);
}
$account_url = empty($_SESSION['pelanggan_id']) ? 'pelanggan/login.php' : 'pelanggan/akun.php';
?>
<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#fffaf1">
	<meta name="description" content="Hubungi Kopi Bromo untuk pertanyaan, reservasi, atau kunjungan ke kedai Jatirangga.">
	<title>Kontak | <?= contact_e($site_name) ?></title>
	<link rel="stylesheet" href="assets/style.css?v=20260928">
</head>
<body class="storefront-body contact-page">
<div class="contact-shell">
	<header class="container topbar">
        <a class="brand" href="index.php"><span>SIBROMO<small>Jatirangga, Bekasi</small></span></a>
	<?php $root_nav_active = 'contact'; require __DIR__ . '/navbar.php'; ?>
    </header>

	<main class="contact-main">
		<section class="contact-intro" aria-labelledby="contact-title">
			<span class="contact-pill"><span aria-hidden="true">▣</span> Warung kopi &amp; teman cerita</span>
			<h1 id="contact-title">Hubungi Kopi Bromo</h1>
			<p>Pintu kami selalu terbuka untuk sapaan, reservasi,<br class="desktop-break"> atau masukan dari Anda.</p>
		</section>

		<section class="contact-quick-links" aria-label="Kontak cepat">
			<a class="contact-quick-card" href="https://wa.me/<?= contact_e($whatsapp) ?>" target="_blank" rel="noopener noreferrer">
				<span class="contact-quick-icon whatsapp-icon" aria-hidden="true">▤</span><span><small>Respons cepat</small><strong>WhatsApp</strong></span><span class="contact-card-arrow" aria-hidden="true"></span>
			</a>
			<a class="contact-quick-card" href="https://maps.google.com/?q=<?= rawurlencode($address) ?>" target="_blank" rel="noopener noreferrer">
				<span class="contact-quick-icon map-icon" aria-hidden="true">⌖</span><span><small>Panduan jalan</small><strong>Google Maps</strong></span><span class="contact-card-arrow" aria-hidden="true"></span>
			</a>
		</section>

		<div class="contact-map" aria-label="Peta lokasi Kopi Bromo">
			<iframe title="Peta Jatirangga, Bekasi" src="https://maps.google.com/maps?q=<?= rawurlencode($address) ?>&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
			<a href="https://maps.google.com/?q=<?= rawurlencode($address) ?>" target="_blank" rel="noopener noreferrer">Buka peta <span aria-hidden="true"></span></a>
		</div>

		<section class="contact-details" aria-labelledby="contact-details-title">
			<h2 id="contact-details-title"><span aria-hidden="true"></span> Informasi gerai</h2>
			<div class="contact-detail-row"><span class="contact-detail-icon" aria-hidden="true">⌖</span><div><small>Alamat kedai</small><p><?= nl2br(contact_e($address)) ?></p></div></div>
			<div class="contact-detail-row"><span class="contact-detail-icon" aria-hidden="true">⌕</span><div><small>WhatsApp &amp; telepon</small><a href="tel:<?= contact_e($tel) ?>"><?= contact_e($phone) ?></a><a class="contact-detail-note" href="https://wa.me/<?= contact_e($whatsapp) ?>" target="_blank" rel="noopener noreferrer">Layanan tamu &amp; reservasi</a></div></div>
			<div class="contact-detail-row"><span class="contact-detail-icon" aria-hidden="true">✉</span><div><small>Email resmi</small><a href="mailto:<?= contact_e($email) ?>"><?= contact_e($email) ?></a></div></div>
			<div class="contact-detail-row"><span class="contact-detail-icon" aria-hidden="true">◷</span><div><small>Waktu menyeduh</small><p>Setiap hari, 08.00 – 23.00 WIB <span class="open-status">Buka</span></p></div></div>
		</section>

		<section class="contact-form-section" aria-labelledby="contact-form-title">
			<div class="contact-form-heading"><h2 id="contact-form-title"><span aria-hidden="true">☷</span> Kirim pesan</h2><small>Pasti dibalas</small></div>
			<form class="contact-form" id="contact-form" data-whatsapp="<?= contact_e($whatsapp) ?>" data-email="<?= contact_e($email) ?>">
				<label for="contact-name">Nama Anda</label>
				<div class="contact-input-wrap"><span aria-hidden="true">♙</span><input id="contact-name" name="nama" type="text" autocomplete="name" placeholder="Contoh: Rian Pratama" required></div>
				<label for="contact-reply">Email atau No. WhatsApp</label>
				<div class="contact-input-wrap"><span aria-hidden="true">@</span><input id="contact-reply" name="balasan" type="text" autocomplete="email" placeholder="rian@email.com atau 0812..." required></div>
				<label for="contact-subject">Subjek</label>
				<div class="contact-select-wrap"><span aria-hidden="true">☕</span><select id="contact-subject" name="subjek"><option>Pertanyaan Umum</option><option>Reservasi</option><option>Menu &amp; Pesanan</option><option>Kerja Sama</option><option>Saran &amp; Masukan</option></select></div>
				<label for="contact-message">Pesan</label>
				<textarea id="contact-message" name="pesan" rows="4" placeholder="Tuliskan sapaan, rencana kunjungan, atau pertanyaan Anda..." required></textarea>
				<button type="submit">Kirim pesan sekarang <span aria-hidden="true">➤</span></button>
				<p class="contact-form-hint" id="contact-form-hint" aria-live="polite"></p>
			</form>
		</section>

		<aside class="contact-coffee-note"><span aria-hidden="true">♧</span><p>Bij kopi dipetik dari lereng Bromo, disangrai dengan ketulusan untuk diseduh di Jatiwarna.</p></aside>
	</main>

	<?php $root_nav_active = 'contact'; require __DIR__ . '/bottom-navbar.php'; ?>
</div>
<script>
(function () {
	var form = document.getElementById('contact-form');
	var hint = document.getElementById('contact-form-hint');
	form.addEventListener('submit', function (event) {
		event.preventDefault();
		var data = new FormData(form);
		var message = [
			'Halo Kopi Bromo, saya ' + data.get('nama') + '.',
			'Kontak balasan: ' + data.get('balasan'),
			'Subjek: ' + data.get('subjek'),
			'Pesan: ' + data.get('pesan')
		].join('\n');
		var phone = form.dataset.whatsapp;
		if (phone) {
			window.open('https://wa.me/089531440967' + phone + '?text=' + encodeURIComponent(message), '_blank', 'noopener');
			hint.textContent = 'Pesan siap dikirim melalui WhatsApp.';
			return;
		}
		window.location.href = 'mailto:' + form.dataset.email + '?subject=' + encodeURIComponent(data.get('subjek')) + '&body=' + encodeURIComponent(message);
	});
}());
</script>
</body>
</html>
