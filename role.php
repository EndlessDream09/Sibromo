<?php
// role.php - SIBROMO Role Selection Page
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Peran Masuk - SIBROMO</title>
    <!-- Tailwind CSS for modern aesthetic styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="relative min-h-screen flex items-center justify-center p-4 text-stone-100 font-sans">

    <!-- Background Image with Overlay -->
    <div class="absolute inset-0 z-0">
        <img src="https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?auto=format&fit=crop&w=1920&q=80" alt="Coffee Shop Background" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-stone-950/75 backdrop-blur-[2px]"></div>
    </div>

    <!-- Main Card Container -->
    <div class="relative z-10 max-w-md w-full bg-stone-900/80 backdrop-blur-xl border border-stone-800/80 rounded-3xl shadow-2xl p-8 space-y-8">
        
        <!-- Header -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-amber-600/20 text-amber-500 border border-amber-500/30 mb-2 shadow-inner">
                <i class="fa-solid fa-mug-hot text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-stone-100">SIBROMO Portal</h1>
            <p class="text-xs text-stone-400">Pilih akses peran Anda untuk masuk ke dalam sistem.</p>
        </div>

        <!-- Role Selection Cards -->
        <div class="grid grid-cols-1 gap-4">
            
            <!-- Admin Login -->
            <a href="admin/login.php" class="group relative flex items-center p-4 rounded-2xl bg-stone-800/60 border border-stone-700/60 hover:border-amber-600/60 hover:bg-stone-800 transition-all duration-300 shadow-lg hover:shadow-amber-900/20">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-user-shield text-xl"></i>
                </div>
                <div class="flex-1">
                    <h3 class="font-semibold text-stone-200 group-hover:text-amber-400 transition-colors">Administrator</h3>
                    <p class="text-xs text-stone-400">Kelola toko, produk, pesanan, dan analitik</p>
                </div>
                <div class="text-stone-500 group-hover:text-amber-400 group-hover:translate-x-1 transition-all">
                    <i class="fa-solid fa-chevron-right text-sm"></i>
                </div>
            </a>

            <!-- Kasir Login -->
            <a href="kasir/login.php" class="group relative flex items-center p-4 rounded-2xl bg-stone-800/60 border border-stone-700/60 hover:border-amber-600/60 hover:bg-stone-800 transition-all duration-300 shadow-lg hover:shadow-amber-900/20">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-cash-register text-xl"></i>
                </div>
                <div class="flex-1">
                    <h3 class="font-semibold text-stone-200 group-hover:text-amber-400 transition-colors">Kasir</h3>
                    <p class="text-xs text-stone-400">Akses Point of Sale (POS) & transaksi kasir</p>
                </div>
                <div class="text-stone-500 group-hover:text-amber-400 group-hover:translate-x-1 transition-all">
                    <i class="fa-solid fa-chevron-right text-sm"></i>
                </div>
            </a>

        </div>

        <!-- Back to Home -->
        <div class="text-center pt-2">
            <a href="index.php" class="text-xs text-stone-400 hover:text-stone-200 transition-colors inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda Utama
            </a>
        </div>

    </div>

</body>
</html>