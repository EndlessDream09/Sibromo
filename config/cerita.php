<?php
function cerita_bootstrap(mysqli $koneksi): void {
	$koneksi->query("CREATE TABLE IF NOT EXISTS cerita_post (
		id_post VARCHAR(30) NOT NULL,
		id_pelanggan VARCHAR(20) NULL,
		id_admin VARCHAR(15) NULL,
		judul VARCHAR(120) NULL,
		kategori VARCHAR(40) NOT NULL DEFAULT 'Cerita Pelanggan',
		isi TEXT NOT NULL,
		foto VARCHAR(255) NULL,
		status ENUM('tayang', 'disembunyikan') NOT NULL DEFAULT 'tayang',
		waktu_post TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id_post),
		INDEX idx_cerita_status_waktu (status, waktu_post),
		INDEX idx_cerita_pelanggan (id_pelanggan),
		INDEX idx_cerita_admin (id_admin),
		CONSTRAINT fk_cerita_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan) ON DELETE SET NULL ON UPDATE CASCADE,
		CONSTRAINT fk_cerita_admin FOREIGN KEY (id_admin) REFERENCES admin (id_admin) ON DELETE SET NULL ON UPDATE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

	$koneksi->query("CREATE TABLE IF NOT EXISTS cerita_like (
		id_post VARCHAR(30) NOT NULL,
		id_pelanggan VARCHAR(20) NOT NULL,
		waktu_like TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id_post, id_pelanggan),
		INDEX idx_cerita_like_pelanggan (id_pelanggan),
		CONSTRAINT fk_cerita_like_post FOREIGN KEY (id_post) REFERENCES cerita_post (id_post) ON DELETE CASCADE ON UPDATE CASCADE,
		CONSTRAINT fk_cerita_like_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan) ON DELETE CASCADE ON UPDATE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

	$koneksi->query("CREATE TABLE IF NOT EXISTS cerita_komentar (
		id_komentar VARCHAR(30) NOT NULL,
		id_post VARCHAR(30) NOT NULL,
		id_pelanggan VARCHAR(20) NOT NULL,
		isi VARCHAR(1000) NOT NULL,
		waktu_komentar TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id_komentar),
		INDEX idx_cerita_komentar_post (id_post, waktu_komentar),
		INDEX idx_cerita_komentar_pelanggan (id_pelanggan),
		CONSTRAINT fk_cerita_komentar_post FOREIGN KEY (id_post) REFERENCES cerita_post (id_post) ON DELETE CASCADE ON UPDATE CASCADE,
		CONSTRAINT fk_cerita_komentar_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan) ON DELETE CASCADE ON UPDATE CASCADE
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function cerita_e(?string $value): string {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function cerita_dimensi_foto(?string $path): array {
	$default = [800, 600];
	if ($path === null || strpos($path, 'assets/image/cerita/') !== 0) {
		return $default;
	}

	$directory = realpath(__DIR__ . '/../assets/image/cerita');
	$file = realpath(__DIR__ . '/../' . $path);
	if ($directory === false || $file === false || strpos($file, $directory . DIRECTORY_SEPARATOR) !== 0) {
		return $default;
	}

	$size = @getimagesize($file);
	return $size && !empty($size[0]) && !empty($size[1])
		? [(int) $size[0], (int) $size[1]]
		: $default;
}

function cerita_id(): string {
	return 'POST' . date('ymdHis') . strtoupper(bin2hex(random_bytes(3)));
}

function cerita_foto_upload(string $field): ?string {
	if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
		return null;
	}

	$file = $_FILES[$field];
	$types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
	$mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : false;
	if ($file['error'] !== UPLOAD_ERR_OK || !isset($types[$mime]) || $file['size'] > 5 * 1024 * 1024) {
		throw new RuntimeException('Foto harus JPG, PNG, atau WEBP dengan ukuran maksimal 5 MB.');
	}

	$directory = __DIR__ . '/../assets/image/cerita';
	if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
		throw new RuntimeException('Folder foto cerita tidak dapat dibuat.');
	}
	$file_name = 'cerita-' . bin2hex(random_bytes(12)) . '.' . $types[$mime];
	if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $file_name)) {
		throw new RuntimeException('Foto gagal disimpan. Silakan coba lagi.');
	}

	return 'assets/image/cerita/' . $file_name;
}

function cerita_hapus_foto(?string $path): void {
	if ($path !== null && strpos($path, 'assets/image/cerita/') === 0) {
		$file = __DIR__ . '/../' . $path;
		if (is_file($file)) {
			unlink($file);
		}
	}
}

function cerita_kategori_valid(string $category): bool {
	return in_array($category, ['Seputar Kopi', 'Kabar Kedai', 'Tips Barista', 'Cerita Pelanggan'], true);
}