<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'db_sibromo';

try {
	$koneksi = new mysqli($host, $username, $password, $database);
	$koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $error) {
	http_response_code(500);
	exit('Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database db_sibromo sudah dibuat.');
}
