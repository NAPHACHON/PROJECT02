<?php
$pageTitle = 'จัดการคำสั่งซื้อ';
require_once '../includes/header.php';

// Require admin
if (!isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)$_POST['order_id'];
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'confirm_payment':
            $pdo->prepare("UPDATE orders SET payment_status = 'confirmed' WHERE id = ?")->execute([$orderId]);
            setFlash('success', 'ยืนยันการชำระเงินเรียบร้อยแล้ว');
            break;
        case 'reject_payment':
            $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")->execute([$orderId]);
            setFlash('success', 'ปฏิเสธการชำระเงินเรียบร้อยแล้ว');
            break;
        case 'update_status':
            $newStatus = $_POST['order_status'] ?? '';
            if (in_array($newStatus, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
                $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?")->execute([$newStatus, $orderId]);
                setFlash('success', 'อัปเดตสถานะเรียบร้อยแล้ว');
            }
            break;
    }
    
    redirect(SITE_URL . '/admin/orders.php');
}

// Filter
$status = $_GET['status'] ?? 'all';
$paymentStatus = $_GET['payment'] ?? 'all';

$where = "WHERE 1=1";
if ($status !== 'all') {
    $where .= " AND o.order_status = " . $pdo->quote($status);
}
if ($paymentStatus !== 'all') {
    $where .= " AND o.payment_status = " . $pdo->quote($paymentStatus);
}

// Get orders
$orders = $pdo->query("
    SELECT o.*, u.full_name as buyer_name, u.phone as buyer_phone, s.name as shipping_name,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    JOIN users u ON o.buyer_id = u.id 
    JOIN shipping_methods s ON o.shipping_method_id = s.id
    $where
    ORDER BY o.created_at DESC
")->fetchAll();

$paymentLabels = [
    'pending' => ['รอชำระเงิน', 'badge-pending'],
    'paid' => ['รอตรวจสอบ', 'badge-pending'],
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
            <h1 class="text-2xl font-bold text-gray-900">📋 จัดการคำสั่งซื้อ</h1>
            <p class="text-gray-500 mt-1">
                <a href="./" class="hover:text-primary-600">Dashboard</a> › คำสั่งซื้อ
            </p>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="flex flex-wrap items-center gap-4 mb-6">
        <div>
            <span class="text-sm text-gray-500 mr-2">สถานะชำระ:</span>
            <a href="?payment=all" class="px-3 py-1 rounded <?= $paymentStatus === 'all' ? 'bg-gray-800 text-white' : 'bg-gray-100' ?>">ทั้งหมด</a>
            <a href="?payment=paid" class="px-3 py-1 rounded <?= $paymentStatus === 'paid' ? 'bg-yellow-500 text-white' : 'bg-gray-100' ?>">รอตรวจสอบ</a>
            <a href="?payment=confirmed" class="px-3 py-1 rounded <?= $paymentStatus === 'confirmed' ? 'bg-green-500 text-white' : 'bg-gray-100' ?>">ยืนยันแล้ว</a>
        </div>
    </div>
    
    <?php if (count($orders) > 0): ?>
    <div class="space-y-4">
        <?php foreach ($orders as $order): ?>
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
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
            
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div>
                        <h3 class="font-medium text-gray-900 mb-2">👤 ลูกค้า</h3>
                        <p class="text-sm text-gray-600"><?= sanitize($order['buyer_name']) ?></p>
                        <p class="text-sm text-gray-500"><?= sanitize($order['buyer_phone']) ?></p>
                    </div>
                    
                    <div>
                        <h3 class="font-medium text-gray-900 mb-2">🚚 จัดส่ง</h3>
                        <p class="text-sm text-gray-600"><?= sanitize($order['shipping_name']) ?></p>
                        <?php if ($order['tracking_number']): ?>
                        <p class="text-sm text-gray-500">เลข: <?= sanitize($order['tracking_number']) ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <h3 class="font-medium text-gray-900 mb-2">📦 รายการ</h3>
                        <p class="text-sm text-gray-600"><?= $order['item_count'] ?> รายการ</p>
                    </div>
                    
                    <div class="text-right">
                        <h3 class="font-medium text-gray-900 mb-2">💰 ยอดรวม</h3>
                        <p class="text-2xl font-bold text-primary-600"><?= formatPrice($order['total']) ?></p>
                    </div>
                </div>
                
                <!-- Payment Slip -->
                <?php if ($order['payment_slip']): ?>
                <div class="mt-4 p-4 bg-gray-50 rounded-xl">
                    <p class="text-sm text-gray-500 mb-2">หลักฐานการโอน:</p>
                    <a href="<?= SITE_URL ?>/uploads/payments/<?= $order['payment_slip'] ?>" target="_blank">
                        <img src="<?= SITE_URL ?>/uploads/payments/<?= $order['payment_slip'] ?>" 
                             class="max-w-xs rounded-lg border hover:opacity-75 transition">
                    </a>
                </div>
                <?php endif; ?>
                
                <!-- Actions -->
                <div class="flex flex-wrap gap-3 mt-4 pt-4 border-t">
                    <?php if ($order['payment_status'] === 'paid'): ?>
                    <form method="POST" class="inline">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <button type="submit" name="action" value="confirm_payment" 
                                class="px-4 py-2 bg-green-500 text-white rounded-lg text-sm font-medium hover:bg-green-600">
                            ✅ ยืนยันการชำระ
                        </button>
                    </form>
                    <form method="POST" class="inline">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <button type="submit" name="action" value="reject_payment" 
                                class="px-4 py-2 bg-red-500 text-white rounded-lg text-sm font-medium hover:bg-red-600">
                            ❌ ปฏิเสธ
                        </button>
                    </form>
                    <?php endif; ?>
                    
                    <form method="POST" class="inline flex items-center space-x-2">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <input type="hidden" name="action" value="update_status">
                        <select name="order_status" class="px-3 py-2 border rounded-lg text-sm">
                            <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : '' ?>>รอดำเนินการ</option>
                            <option value="processing" <?= $order['order_status'] === 'processing' ? 'selected' : '' ?>>กำลังจัดเตรียม</option>
                            <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>จัดส่งแล้ว</option>
                            <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>ส่งถึงแล้ว</option>
                            <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>ยกเลิก</option>
                        </select>
                        <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg text-sm font-medium hover:bg-primary-700">
                            อัปเดต
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
        <span class="text-6xl block mb-4">📋</span>
        <h2 class="text-xl font-bold text-gray-900 mb-2">ไม่พบคำสั่งซื้อ</h2>
        <p class="text-gray-500">ไม่มีคำสั่งซื้อที่ตรงตามเงื่อนไขที่เลือก</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
