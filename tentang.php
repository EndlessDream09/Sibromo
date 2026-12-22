<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#f8f1e7">
	<meta name="description" content="Kenali cerita, visi, dan nilai Kopi Bromo di Jatirangga, Bekasi.">
	<title>Tentang Kami | Kopi Bromo</title>
	<link rel="stylesheet" href="assets/style.css">
</head>
<body class="about-page">
	<header class="container topbar">
        <a class="brand" href="index.php"><span>SIBROMO<small>Jatirangga, Bekasi</small></span></a>
	<?php $root_nav_active = ''; require __DIR__ . '/navbar.php'; ?>
    </header>

	<main class="about-main">
		<section class="about-intro" aria-labelledby="about-title">
			<div class="about-intro-copy">
				<p class="about-kicker"><span aria-hidden="true">☕</span> Kisah &amp; visi kami</p>
				<h1 id="about-title">Secangkir hangat,<br><em>sejuta cerita.</em></h1>
				<p class="about-lede">Kopi Bromo tumbuh dari hal sederhana: kopi yang baik, makanan yang akrab, dan ruang untuk merasa dekat.</p>
				<a class="about-inline-link" href="#story">Kenali cerita kami <span aria-hidden="true">↓</span></a>
			</div>
			<div class="about-hero-image">
				<img src="assets/image/cerita.jpg" alt="Suasana hangat di dalam kedai kopi" fetchpriority="high">
				<div class="about-image-note"><span class="about-note-icon" aria-hidden="true">✳</span><span><strong>Ruang untuk singgah</strong><small>Jatirangga, Bekasi</small></span></div>
				<span class="about-image-index">01 <i></i> CERITA KAMI</span>
			</div>
		</section>

		<section class="about-story" id="story" aria-labelledby="story-title">
			<div class="about-story-heading">
				<p class="about-kicker">Dari Bromo, dengan hangat</p>
				<h2 id="story-title">Bukan sekadar tempat untuk ngopi.</h2>
			</div>
			<div class="about-story-copy">
				<p>Terinspirasi dari kehangatan aroma kopi khas dataran tinggi Nusantara, Kopi Bromo hadir sebagai kedai lokal di Jatirangga, Bekasi.</p>
				<p>Kami percaya hal-hal kecil bisa membuat hari terasa lebih baik: seduhan yang pas, comfort food yang akrab, dan sambutan tulus yang membuat siapa pun nyaman untuk kembali.</p>
			</div>
		</section>

		<section class="about-purpose" id="mission" aria-labelledby="mission-title">
			<div class="about-vision">
				<p class="about-kicker">Arah langkah kami</p>
				<span class="about-vision-mark" aria-hidden="true">◉</span>
				<h2>Visi kami</h2>
				<p>Menjadi kedai kopi lokal pilihan utama di Jatirangga yang menghadirkan kehangatan seduhan biji kopi asli Nusantara dan sajian lezat dalam suasana bersahabat.</p>
				<span class="about-vision-foot">Dibuat dekat. Disajikan sepenuh hati.</span>
			</div>
			<div class="about-mission">
				<div class="about-section-heading">
					<p class="about-kicker">Hal yang kami jaga</p>
					<h2 id="mission-title">Misi perusahaan</h2>
				</div>
				<ol class="about-mission-list">
					<li><span>01</span><div><h3>Kualitas Nusantara</h3><p>Menyajikan seduhan berkualitas dari biji pilihan dengan harga yang tetap terjangkau.</p></div></li>
					<li><span>02</span><div><h3>Sajian comfort food</h3><p>Menghadirkan makanan yang lezat, higienis, dan selalu dibuat dengan perhatian.</p></div></li>
					<li><span>03</span><div><h3>Ruang yang nyaman</h3><p>Menciptakan tempat bersantai yang bersih, estetik, dan bersahabat bagi komunitas.</p></div></li>
					<li><span>04</span><div><h3>Pelayanan yang hangat</h3><p>Menyambut setiap pengunjung dengan ramah dan mengutamakan kepuasan bersama.</p></div></li>
				</ol>
			</div>
		</section>

		<section class="about-values" id="values" aria-labelledby="values-title">
			<div class="about-values-heading">
				<div><p class="about-kicker">Yang selalu kami bawa</p><h2 id="values-title">Nilai utama kami</h2></div>
				<p>Tiga hal sederhana yang terasa di setiap seduhan dan setiap pertemuan.</p>
			</div>
			<div class="about-value-grid">
				<article class="about-value"><span class="about-value-icon" aria-hidden="true">✿</span><span class="about-value-number">01</span><h3>Keaslian biji kopi</h3><p>Rasa Nusantara yang jujur, diracik dengan penuh perhatian.</p></article>
				<article class="about-value"><span class="about-value-icon" aria-hidden="true">♧</span><span class="about-value-number">02</span><h3>Kehangatan komunitas</h3><p>Tempat bertemu, berbagi cerita, dan merasa diterima.</p></article>
				<article class="about-value"><span class="about-value-icon" aria-hidden="true">⌂</span><span class="about-value-number">03</span><h3>Kenyamanan estetik</h3><p>Suasana teduh yang membuat waktu berjalan sedikit lebih pelan.</p></article>
			</div>
		</section>

		<section class="about-visit" id="visit" aria-labelledby="visit-title">
			<div><p class="about-kicker">Pintu kami selalu terbuka</p><h2 id="visit-title">Sapa kami hari ini.</h2><p>Singgah untuk secangkir kopi dan cerita baru di Jatirangga.</p></div>
			<a href="https://maps.google.com/?q=Kopi+Bromo+Jatirangga+Bekasi" target="_blank" rel="noopener noreferrer">Temukan lokasi <span aria-hidden="true"></span></a>
		</section>
	</main>

	<?php $root_nav_active = ''; require __DIR__ . '/bottom-navbar.php'; ?>
</body>
</html>
