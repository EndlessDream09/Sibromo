<?php
require_once __DIR__ . '/../assets/icons.php';

function pelanggan_esc(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function pelanggan_profil(mysqli $koneksi): ?array {
	if (empty($_SESSION['pelanggan_id'])) {
		return null;
	}

	$column = $koneksi->query("SHOW COLUMNS FROM pelanggan LIKE 'foto_profil'");
	if ($column->num_rows === 0) {
		$koneksi->query('ALTER TABLE pelanggan ADD COLUMN foto_profil VARCHAR(255) NULL AFTER no_whatsapp');
	}
	$column->close();

	$query = $koneksi->prepare('SELECT id_pelanggan, nama_lengkap, email, no_whatsapp, foto_profil, bromo_point, tipe_pelanggan, tanggal_daftar FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
	$query->bind_param('s', $_SESSION['pelanggan_id']);
	$query->execute();
	$customer = $query->get_result()->fetch_assoc();
	$query->close();

	return $customer ?: null;
}

function pelanggan_avatar(?array $customer, string $class = 'account-button'): string {
	$href = $customer ? 'akun.php' : 'login.php';
	$label = $customer ? 'Profil ' . $customer['nama_lengkap'] : 'Masuk ke akun';
	if ($customer && !empty($customer['foto_profil'])) {
		$photo = $customer['foto_profil'];
		if (strpos($photo, 'assets/') === 0) {
			$photo = '../' . $photo;
		}
		$initial = pelanggan_esc(strtoupper(substr($customer['nama_lengkap'], 0, 1)));
		$content = '<img src="' . pelanggan_esc($photo) . '" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="customer-avatar-fallback" aria-hidden="true" hidden>' . $initial . '</span>';
	} else {
		$initial = $customer ? pelanggan_esc(strtoupper(substr($customer['nama_lengkap'], 0, 1))) : sibromo_icon('user');
		$content = '<span class="customer-avatar-fallback">' . $initial . '</span>';
	}

	return '<a class="' . pelanggan_esc($class) . ' customer-avatar-link" href="' . $href . '" aria-label="' . pelanggan_esc($label) . '" title="' . pelanggan_esc($label) . '">' . $content . '</a>';
}