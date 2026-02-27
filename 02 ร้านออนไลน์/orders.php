<?php
$pageTitle = 'คำสั่งซื้อของฉัน';
require_once 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    redirect(SITE_URL . '/auth/login.php');
}

// Get orders
$orders = $pdo->prepare("
    SELECT o.*, s.name as shipping_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    JOIN shipping_methods s ON o.shipping_method_id = s.id 
    WHERE o.buyer_id = ? 
    ORDER BY o.created_at DESC
");
$orders->execute([$_SESSION['user_id']]);
$orders = $orders->fetchAll();

// Status labels
$paymentLabels = [
    'pending' => ['รอชำระเงิน', 'badge-pending'],
    'paid' => ['ชำระเงินแล้ว', 'badge-paid'],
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

<div class="max-w-5xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">📦 คำสั่งซื้อของฉัน</h1>
    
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
                <div class="flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <p class="text-gray-600">
                            <span class="font-medium"><?= $order['item_count'] ?></span> รายการ • 
                            <?= sanitize($order['shipping_name']) ?>
                        </p>
                        <?php if ($order['tracking_number']): ?>
                        <p class="text-sm text-gray-500 mt-1">
                            เลขติดตาม: <span class="font-mono"><?= sanitize($order['tracking_number']) ?></span>
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="text-right">
                        <p class="text-2xl font-bold text-primary-600"><?= formatPrice($order['total']) ?></p>
                    </div>
                </div>
                
                <div class="flex flex-wrap gap-3 mt-4 pt-4 border-t">
                    <?php if ($order['payment_status'] === 'pending'): ?>
                    <a href="payment.php?order=<?= $order['id'] ?>" 
                       class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700 transition">
                        ชำระเงิน
                    </a>
                    <?php endif; ?>
                    
                    <a href="order-detail.php?id=<?= $order['id'] ?>" 
                       class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition">
                        ดูรายละเอียด
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
        <span class="text-6xl block mb-4">📦</span>
        <h2 class="text-xl font-bold text-gray-900 mb-2">ยังไม่มีคำสั่งซื้อ</h2>
        <p class="text-gray-500 mb-6">คุณยังไม่เคยสั่งซื้อสินค้า มาเริ่มช้อปปิ้งกันเถอะ!</p>
        <a href="products.php" class="inline-block btn-primary px-8 py-3 text-white rounded-xl font-semibold">
            เลือกซื้อสินค้า
        </a>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
