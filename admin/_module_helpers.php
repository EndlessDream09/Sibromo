<?php
date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['admin_id'])) {
	header('Location: login.php');
	exit;
}

function admin_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function admin_rupiah(float $value): string {
	return 'Rp' . number_format($value, 0, ',', '.');
}

function admin_id(string $prefix, int $length = 2): string {
	return $prefix . date('ymdHis') . random_int(10 ** ($length - 1), (10 ** $length) - 1);
}

function admin_redirect(string $path, string $message): never {
	header('Location: ' . $path . '?success=' . urlencode($message));
	exit;
}

function admin_status_label(string $status): string {
	return ucfirst(str_replace('_', ' ', $status));
}