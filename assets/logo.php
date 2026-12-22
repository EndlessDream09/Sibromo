<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$fallback = static function (): void {
	header('Content-Type: image/svg+xml; charset=UTF-8');
	echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="24" fill="#3b2117"/><text x="50" y="67" fill="#fff" font-family="Georgia,serif" font-size="56" text-anchor="middle">N</text></svg>';
};

$database = @new mysqli('localhost', 'root', '', 'db_sibromo');
if ($database->connect_errno) {
	$fallback();
	exit;
}
$database->set_charset('utf8mb4');
$result = $database->query("SELECT logo_url FROM pengaturan_web WHERE id_pengaturan = 'SET01' LIMIT 1");
$logo_url = $result ? (string) ($result->fetch_assoc()['logo_url'] ?? '') : '';
$database->close();

$logo_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($logo_url, '/\\'));
if ($logo_url === '' || !is_file($logo_path)) {
	$fallback();
	exit;
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($logo_path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
	$fallback();
	exit;
}
header('Content-Type: ' . $mime);
readfile($logo_path);