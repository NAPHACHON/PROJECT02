<?php
$pageTitle = 'คำสั่งซื้อ';
require_once '../includes/header.php';

// Require seller
if (!isSeller() && !isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

$sellerId = $_SESSION['user_id'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int)$_POST['order_id'];
    $trackingNumber = trim($_POST['tracking_number'] ?? '');
    
    if (!empty($trackingNumber)) {
        $stmt = $pdo->prepare("UPDATE orders SET tracking_number = ?, order_status = 'shipped' WHERE id = ?");
        $stmt->execute([$trackingNumber, $orderId]);
        setFlash('success', 'อัปเดตเลขติดตามเรียบร้อยแล้ว');
    }
    
    redirect(SITE_URL . '/seller/orders.php');
}

// Get orders
$orders = $pdo->prepare("
    SELECT DISTINCT o.*, 
           u.full_name as buyer_name, u.phone as buyer_phone,
           s.name as shipping_name,
           (SELECT SUM(total) FROM order_items WHERE order_id = o.id AND seller_id = ?) as seller_total,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id AND seller_id = ?) as item_count
    FROM orders o 
    JOIN order_items oi ON o.id = oi.order_id
    JOIN users u ON o.buyer_id = u.id
    JOIN shipping_methods s ON o.shipping_method_id = s.id
    WHERE oi.seller_id = ?
    ORDER BY o.created_at DESC
");
$orders->execute([$sellerId, $sellerId, $sellerId]);
$orders = $orders->fetchAll();

$paymentLabels = [
    'pending' => ['รอชำระเงิน', 'badge-pending'],
    'paid' => ['ชำระแล้ว', 'badge-paid'],
    'confirmed' => ['ยืนยันแล้ว', 'badge-approved'],
    'failed' => ['ไม่สำเร็จ', 'badge-rejected']
];

$orderLabels = [
    'pending' => ['รอดำเนินการ', 'badge-pending'],
    'processing' => ['กำลังจัดเตรียม', 'badge-paid'],
    'shipped' => ['จัดส่งแล้ว', 'badge-shipped'],
    'delivered' => ['ส่งถึงแล้ว', 'badge-delivered'],
    'cancelled' => ['ยกเลิก', 'badge-rejected']
];
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">📋 คำสั่งซื้อ</h1>
            <p class="text-gray-500 mt-1">
                <a href="dashboard.php" class="hover:text-primary-600">Dashboard</a> › คำสั่งซื้อ
            </p>
        </div>
    </div>
    
    <?php if (count($orders) > 0): ?>
    <div class="space-y-4">
        <?php foreach ($orders as $order): ?>
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 bg-gray-50 border-b">
                <div class="flex items-center space-x-4">
                    <span class="font-mono font-bold text-primary-600"><?= $order['order_number'] ?></span>
                    <span class="text-sm text-gray-500"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="badge <?= $paymentLabels[$order['payment_status']][1] ?>">
                        <?= $paymentLabels[$order['payment_status']][0] ?>
                    </span>
                    <span class="badge <?= $orderLabels[$order['order_status']][1] ?>">
                        <?= $orderLabels[$order['order_status']][0] ?>
                    </span>
                </div>
            </div>
            
            <!-- Content -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Customer Info -->
                    <div>
                        <h3 class="font-medium text-gray-900 mb-2">👤 ข้อมูลลูกค้า</h3>
                        <p class="text-sm text-gray-600"><?= sanitize($order['buyer_name']) ?></p>
                        <p class="text-sm text-gray-500"><?= sanitize($order['buyer_phone']) ?></p>
                    </div>
                    
                    <!-- Shipping Info -->
                    <div>
                        <h3 class="font-medium text-gray-900 mb-2">🚚 การจัดส่ง</h3>
                        <p class="text-sm text-gray-600"><?= sanitize($order['shipping_name']) ?></p>
                        <p class="text-sm text-gray-500"><?= sanitize($order['shipping_phone']) ?></p>
                    </div>
                    
                    <!-- Order Total -->
                    <div class="text-right">
                        <h3 class="font-medium text-gray-900 mb-2">💰 ยอดรวม (ของคุณ)</h3>
                        <p class="text-2xl font-bold text-primary-600"><?= formatPrice($order['seller_total']) ?></p>
                        <p class="text-sm text-gray-500"><?= $order['item_count'] ?> รายการ</p>
                    </div>
                </div>
                
                <!-- Shipping Address -->
                <div class="mt-4 p-4 bg-gray-50 rounded-xl">
                    <p class="text-sm text-gray-500 mb-1">ที่อยู่จัดส่ง</p>
                    <p class="text-sm text-gray-700"><?= nl2br(sanitize($order['shipping_address'])) ?></p>
                </div>
                
                <!-- Tracking Number -->
                <?php if ($order['payment_status'] === 'confirmed' && $order['order_status'] !== 'shipped' && $order['order_status'] !== 'delivered'): ?>
                <form method="POST" class="mt-4 flex items-center space-x-4">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <input type="text" name="tracking_number" placeholder="เลขติดตามพัสดุ" required
                           class="flex-1 px-4 py-2 border rounded-xl focus:ring-2 focus:ring-primary-500"
                           value="<?= sanitize($order['tracking_number'] ?? '') ?>">
                    <button type="submit" name="update_status" class="btn-primary px-4 py-2 text-white rounded-xl">
                        อัปเดตเลขติดตาม
                    </button>
                </form>
                <?php elseif ($order['tracking_number']): ?>
                <div class="mt-4 flex items-center space-x-2">
                    <span class="text-sm text-gray-500">เลขติดตาม:</span>
                    <span class="font-mono font-medium"><?= sanitize($order['tracking_number']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
        <span class="text-6xl block mb-4">📦</span>
        <h2 class="text-xl font-bold text-gray-900 mb-2">ยังไม่มีคำสั่งซื้อ</h2>
        <p class="text-gray-500">เมื่อมีลูกค้าสั่งซื้อสินค้าของคุณ คำสั่งซื้อจะแสดงที่นี่</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
