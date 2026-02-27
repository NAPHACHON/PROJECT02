<?php
$pageTitle = 'Admin Dashboard';
require_once '../includes/header.php';

// Require admin
if (!isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

// Get statistics
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$totalSellers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'seller'")->fetchColumn();
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$pendingProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'pending'")->fetchColumn();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingPayments = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$totalSales = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = 'confirmed'")->fetchColumn();

// Get recent orders
$recentOrders = $pdo->query("
    SELECT o.*, u.full_name as buyer_name 
    FROM orders o 
    JOIN users u ON o.buyer_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
")->fetchAll();

// Get pending products
$pendingProductsList = $pdo->query("
    SELECT p.*, u.full_name as seller_name, c.name as category_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'pending' 
    ORDER BY p.created_at DESC 
    LIMIT 5
")->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900">🛠️ Admin Dashboard</h1>
        <p class="text-gray-500 mt-1">ยินดีต้อนรับ, <?= sanitize($currentUser['full_name']) ?></p>
    </div>
    
    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">ผู้ใช้ทั้งหมด</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalUsers ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">👥</span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">สินค้ารออนุมัติ</p>
                    <p class="text-3xl font-bold text-yellow-500 mt-1"><?= $pendingProducts ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">⏳</span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">ยอดชำระรอตรวจ</p>
                    <p class="text-3xl font-bold text-orange-500 mt-1"><?= $pendingPayments ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">💳</span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">ยอดขายรวม</p>
                    <p class="text-2xl font-bold text-green-600 mt-1"><?= formatPrice($totalSales) ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">💰</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Pending Products -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-900">⏳ สินค้ารออนุมัติ</h2>
                <a href="products.php" class="text-primary-600 text-sm hover:underline">ดูทั้งหมด →</a>
            </div>
            
            <?php if (count($pendingProductsList) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($pendingProductsList as $product): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gray-200 rounded-lg overflow-hidden flex-shrink-0">
                            <?php if ($product['image']): ?>
                            <img src="<?= SITE_URL ?>/uploads/products/<?= $product['image'] ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-xl text-gray-400">📦</div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900"><?= sanitize($product['name']) ?></p>
                            <p class="text-sm text-gray-500"><?= sanitize($product['seller_name']) ?></p>
                        </div>
                    </div>
                    <a href="products.php?action=review&id=<?= $product['id'] ?>" 
                       class="px-3 py-1 bg-primary-100 text-primary-600 rounded-lg text-sm font-medium hover:bg-primary-200">
                        ตรวจสอบ
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8 text-gray-500">
                <p>ไม่มีสินค้ารออนุมัติ</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Orders -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-900">📋 คำสั่งซื้อล่าสุด</h2>
                <a href="orders.php" class="text-primary-600 text-sm hover:underline">ดูทั้งหมด →</a>
            </div>
            
            <?php if (count($recentOrders) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($recentOrders as $order): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                    <div>
                        <p class="font-medium text-gray-900"><?= $order['order_number'] ?></p>
                        <p class="text-sm text-gray-500"><?= sanitize($order['buyer_name']) ?></p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-primary-600"><?= formatPrice($order['total']) ?></p>
                        <p class="text-xs text-gray-400"><?= timeAgo($order['created_at']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8 text-gray-500">
                <p>ยังไม่มีคำสั่งซื้อ</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Links -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
        <a href="products.php" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">📦</span>
            <p class="font-medium text-gray-900">จัดการสินค้า</p>
            <p class="text-sm text-gray-500"><?= $totalProducts ?> สินค้า</p>
        </a>
        <a href="users.php" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">👥</span>
            <p class="font-medium text-gray-900">จัดการผู้ใช้</p>
            <p class="text-sm text-gray-500"><?= $totalUsers ?> คน</p>
        </a>
        <a href="orders.php" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">📋</span>
            <p class="font-medium text-gray-900">คำสั่งซื้อ</p>
            <p class="text-sm text-gray-500"><?= $totalOrders ?> รายการ</p>
        </a>
        <a href="<?= SITE_URL ?>/" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">🏠</span>
            <p class="font-medium text-gray-900">กลับหน้าแรก</p>
        </a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
