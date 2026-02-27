<?php
$pageTitle = 'Dashboard ร้านค้า';
require_once '../includes/header.php';

// Require seller
if (!isSeller() && !isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

$sellerId = $_SESSION['user_id'];

// Get statistics
$totalProducts = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ?");
$totalProducts->execute([$sellerId]);
$totalProducts = $totalProducts->fetchColumn();

$pendingProducts = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ? AND status = 'pending'");
$pendingProducts->execute([$sellerId]);
$pendingProducts = $pendingProducts->fetchColumn();

$totalOrders = $pdo->prepare("SELECT COUNT(DISTINCT order_id) FROM order_items WHERE seller_id = ?");
$totalOrders->execute([$sellerId]);
$totalOrders = $totalOrders->fetchColumn();

$totalSales = $pdo->prepare("
    SELECT COALESCE(SUM(oi.total), 0) 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE oi.seller_id = ? AND o.payment_status = 'confirmed'
");
$totalSales->execute([$sellerId]);
$totalSales = $totalSales->fetchColumn();

// Get recent orders
$recentOrders = $pdo->prepare("
    SELECT o.*, 
           (SELECT SUM(total) FROM order_items WHERE order_id = o.id AND seller_id = ?) as seller_total,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND seller_id = ?) as item_count,
           u.full_name as buyer_name
    FROM orders o 
    JOIN order_items oi ON o.id = oi.order_id
    JOIN users u ON o.buyer_id = u.id
    WHERE oi.seller_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders->execute([$sellerId, $sellerId, $sellerId]);
$recentOrders = $recentOrders->fetchAll();

// Get top products
$topProducts = $pdo->prepare("
    SELECT p.*, 
           COALESCE(SUM(oi.quantity), 0) as sold_count,
           COALESCE(SUM(oi.total), 0) as revenue
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    WHERE p.seller_id = ?
    GROUP BY p.id
    ORDER BY sold_count DESC
    LIMIT 5
");
$topProducts->execute([$sellerId]);
$topProducts = $topProducts->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">📊 Dashboard ร้านค้า</h1>
            <p class="text-gray-500 mt-1">ยินดีต้อนรับ, <?= sanitize($currentUser['full_name']) ?></p>
        </div>
        <a href="products.php?action=add" class="btn-primary px-6 py-3 text-white rounded-xl font-semibold">
            ➕ เพิ่มสินค้าใหม่
        </a>
    </div>
    
    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">สินค้าทั้งหมด</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalProducts ?></p>
                </div>
                <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">📦</span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">รอการอนุมัติ</p>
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
                    <p class="text-gray-500 text-sm">คำสั่งซื้อ</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalOrders ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">🛒</span>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">ยอดขายรวม</p>
                    <p class="text-2xl font-bold text-primary-600 mt-1"><?= formatPrice($totalSales) ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                    <span class="text-2xl">💰</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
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
                        <p class="text-sm text-gray-500"><?= sanitize($order['buyer_name']) ?> • <?= $order['item_count'] ?> รายการ</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-primary-600"><?= formatPrice($order['seller_total']) ?></p>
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
        
        <!-- Top Products -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-900">🏆 สินค้าขายดี</h2>
                <a href="products.php" class="text-primary-600 text-sm hover:underline">ดูทั้งหมด →</a>
            </div>
            
            <?php if (count($topProducts) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($topProducts as $product): ?>
                <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-xl">
                    <div class="w-12 h-12 bg-gray-200 rounded-lg overflow-hidden flex-shrink-0">
                        <?php if ($product['image']): ?>
                        <img src="<?= SITE_URL ?>/uploads/products/<?= $product['image'] ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-xl text-gray-400">📦</div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-gray-900 truncate"><?= sanitize($product['name']) ?></p>
                        <p class="text-sm text-gray-500">ขายแล้ว <?= $product['sold_count'] ?> ชิ้น</p>
                    </div>
                    <span class="badge <?= $product['status'] === 'approved' ? 'badge-approved' : ($product['status'] === 'pending' ? 'badge-pending' : 'badge-rejected') ?>">
                        <?= $product['status'] === 'approved' ? 'อนุมัติ' : ($product['status'] === 'pending' ? 'รออนุมัติ' : 'ไม่อนุมัติ') ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8 text-gray-500">
                <p>ยังไม่มีสินค้า</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Links -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
        <a href="products.php" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">📦</span>
            <p class="font-medium text-gray-900">จัดการสินค้า</p>
        </a>
        <a href="orders.php" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">📋</span>
            <p class="font-medium text-gray-900">คำสั่งซื้อ</p>
        </a>
        <a href="products.php?action=add" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">➕</span>
            <p class="font-medium text-gray-900">เพิ่มสินค้า</p>
        </a>
        <a href="<?= SITE_URL ?>/" class="bg-white rounded-2xl shadow-sm p-6 text-center hover:shadow-md transition">
            <span class="text-3xl block mb-2">🏠</span>
            <p class="font-medium text-gray-900">กลับหน้าแรก</p>
        </a>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
