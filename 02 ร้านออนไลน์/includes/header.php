<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$currentUser = getCurrentUser($pdo);
$cartCount = getCartCount();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'prompt': ['Prompt', 'sans-serif'],
                    },
                    colors: {
                        'primary': {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="font-prompt bg-gray-50 min-h-screen flex flex-col">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <a href="<?= SITE_URL ?>/" class="flex items-center space-x-2">
                    <div class="w-10 h-10 bg-gradient-to-br from-primary-500 to-primary-700 rounded-xl flex items-center justify-center">
                        <span class="text-white text-xl">🛒</span>
                    </div>
                    <span class="text-xl font-bold text-primary-600"><?= SITE_NAME ?></span>
                </a>
                
                <!-- Search Bar -->
                <div class="hidden md:flex flex-1 max-w-xl mx-8">
                    <form action="<?= SITE_URL ?>/products.php" method="GET" class="w-full">
                        <div class="relative">
                            <input type="text" name="search" placeholder="ค้นหาสินค้า..." 
                                   class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-full focus:ring-2 focus:ring-primary-500 focus:border-transparent transition">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">🔍</span>
                        </div>
                    </form>
                </div>
                
                <!-- Right Menu -->
                <div class="flex items-center space-x-4">
                    <!-- Cart -->
                    <a href="<?= SITE_URL ?>/cart.php" class="relative p-2 text-gray-600 hover:text-primary-600 transition">
                        <span class="text-2xl">🛒</span>
                        <?php if ($cartCount > 0): ?>
                        <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?= $cartCount ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (isLoggedIn()): ?>
                    <!-- User Menu -->
                    <div class="relative group">
                        <button class="flex items-center space-x-2 p-2 rounded-lg hover:bg-gray-100 transition">
                            <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                                <span class="text-primary-600 font-semibold"><?= strtoupper(substr($currentUser['username'], 0, 1)) ?></span>
                            </div>
                            <span class="hidden md:block text-gray-700"><?= sanitize($currentUser['username']) ?></span>
                            <span class="text-gray-400">▼</span>
                        </button>
                        
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-xl border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                            <div class="p-2">
                                <?php if (isAdmin()): ?>
                                <a href="<?= SITE_URL ?>/admin/" class="flex items-center space-x-2 px-4 py-2 rounded-lg hover:bg-primary-50 text-gray-700">
                                    <span>⚙️</span>
                                    <span>แอดมิน</span>
                                </a>
                                <?php endif; ?>
                                
                                <?php if (isSeller()): ?>
                                <a href="<?= SITE_URL ?>/seller/dashboard.php" class="flex items-center space-x-2 px-4 py-2 rounded-lg hover:bg-primary-50 text-gray-700">
                                    <span>📊</span>
                                    <span>Dashboard ร้านค้า</span>
                                </a>
                                <?php endif; ?>
                                
                                <a href="<?= SITE_URL ?>/orders.php" class="flex items-center space-x-2 px-4 py-2 rounded-lg hover:bg-primary-50 text-gray-700">
                                    <span>📦</span>
                                    <span>คำสั่งซื้อของฉัน</span>
                                </a>
                                
                                <hr class="my-2">
                                
                                <a href="<?= SITE_URL ?>/auth/logout.php" class="flex items-center space-x-2 px-4 py-2 rounded-lg hover:bg-red-50 text-red-600">
                                    <span>🚪</span>
                                    <span>ออกจากระบบ</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- Login/Register -->
                    <a href="<?= SITE_URL ?>/auth/login.php" class="px-4 py-2 text-primary-600 hover:text-primary-700 font-medium transition">
                        เข้าสู่ระบบ
                    </a>
                    <a href="<?= SITE_URL ?>/auth/register.php" class="px-4 py-2 bg-primary-600 text-white rounded-full hover:bg-primary-700 transition font-medium">
                        สมัครสมาชิก
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Mobile Search -->
        <div class="md:hidden px-4 pb-4">
            <form action="<?= SITE_URL ?>/products.php" method="GET">
                <input type="text" name="search" placeholder="ค้นหาสินค้า..." 
                       class="w-full px-4 py-2 border border-gray-300 rounded-full focus:ring-2 focus:ring-primary-500">
            </form>
        </div>
    </nav>
    
    <!-- Flash Message -->
    <?php if ($flash): ?>
    <div class="max-w-7xl mx-auto px-4 mt-4">
        <div class="<?= $flash['type'] === 'success' ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700' ?> border-l-4 p-4 rounded-lg">
            <?= sanitize($flash['message']) ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Main Content -->
    <main class="flex-1">
