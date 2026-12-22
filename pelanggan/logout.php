<?php
session_start();

unset($_SESSION['pelanggan_id'], $_SESSION['pelanggan_nama'], $_SESSION['profil_csrf']);
session_regenerate_id(true);

header('Location: beranda.php');
exit;