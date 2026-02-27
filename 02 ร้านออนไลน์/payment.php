<?php
$pageTitle = 'ชำระเงิน';
require_once 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    redirect(SITE_URL . '/auth/login.php');
}

// Get order
$orderId = (int)($_GET['order'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, s.name as shipping_name 
    FROM orders o 
    JOIN shipping_methods s ON o.shipping_method_id = s.id 
    WHERE o.id = ? AND o.buyer_id = ?
");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('error', 'ไม่พบคำสั่งซื้อ');
    redirect(SITE_URL . '/orders.php');
}

// Handle payment slip upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['payment_slip']) && $_FILES['payment_slip']['error'] === UPLOAD_ERR_OK) {
        $result = uploadFile($_FILES['payment_slip'], 'payments');
        
        if ($result['success']) {
            $stmt = $pdo->prepare("UPDATE orders SET payment_slip = ?, payment_status = 'paid' WHERE id = ?");
            $stmt->execute([$result['filename'], $orderId]);
            
            setFlash('success', 'อัปโหลดหลักฐานการชำระเงินเรียบร้อยแล้ว');
            redirect(SITE_URL . '/orders.php');
        } else {
            setFlash('error', 'ไม่สามารถอัปโหลดไฟล์ได้');
        }
    }
}

// Get order items
$items = $pdo->prepare("
    SELECT oi.*, p.name, p.image 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$items->execute([$orderId]);
$items = $items->fetchAll();
?>

<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="text-center mb-8">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <span class="text-4xl">✅</span>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 mb-2">สร้างคำสั่งซื้อเรียบร้อย!</h1>
        <p class="text-gray-500">หมายเลขคำสั่งซื้อ: <span class="font-mono font-bold text-primary-600"><?= $order['order_number'] ?></span></p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <!-- QR Payment -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4 text-center">💳 ชำระเงินผ่าน QR Code</h2>
            
            <div class="text-center mb-6">
                <div class="inline-block p-4 bg-white border-2 border-primary-200 rounded-2xl">
                    <!-- QR Code Placeholder - PromptPay -->
                    <div class="w-48 h-48 bg-gray-100 rounded-xl flex items-center justify-center mx-auto">
                        <div class="text-center">
                            <span class="text-4xl block mb-2">📱</span>
                            <p class="text-sm text-gray-500">PromptPay QR</p>
                            <p class="text-xs text-gray-400">xxx-xxx-xxxx</p>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <p class="text-gray-600">ยอดที่ต้องชำระ</p>
                    <p class="text-3xl font-bold text-primary-600"><?= formatPrice($order['total']) ?></p>
                </div>
            </div>
            
            <!-- Upload Slip -->
            <?php if ($order['payment_status'] === 'pending'): ?>
            <form method="POST" enctype="multipart/form-data" class="mt-6">
                <label class="block text-center cursor-pointer">
                    <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 hover:border-primary-400 transition">
                        <span class="text-3xl block mb-2">📤</span>
                        <p class="text-gray-600 font-medium">แนบหลักฐานการโอนเงิน</p>
                        <p class="text-sm text-gray-400 mt-1">คลิกเพื่อเลือกไฟล์ (JPG, PNG)</p>
                    </div>
                    <input type="file" name="payment_slip" accept="image/*" class="hidden" 
                           onchange="previewSlip(this); this.form.submit()">
                </label>
                
                <div id="slip-preview" class="hidden mt-4 text-center">
                    <img id="slip-image" src="" class="max-w-full h-auto rounded-lg mx-auto">
                </div>
            </form>
            <?php else: ?>
            <div class="text-center py-4">
                <span class="inline-flex items-center px-4 py-2 bg-green-100 text-green-700 rounded-full">
                    ✅ อัปโหลดหลักฐานแล้ว - รอตรวจสอบ
                </span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Order Summary -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">📋 รายละเอียดคำสั่งซื้อ</h2>
            
            <!-- Items -->
            <div class="space-y-3 mb-4">
                <?php foreach ($items as $item): ?>
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                        <?php if ($item['image']): ?>
                        <img src="uploads/products/<?= $item['image'] ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-xl text-gray-300">📦</div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-900"><?= sanitize($item['name']) ?></p>
                        <p class="text-xs text-gray-500">x<?= $item['quantity'] ?></p>
                    </div>
                    <span class="text-sm font-medium"><?= formatPrice($item['total']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <hr class="my-4">
            
            <!-- Shipping Info -->
            <div class="space-y-2 text-sm mb-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">วิธีจัดส่ง</span>
                    <span><?= sanitize($order['shipping_name']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">เบอร์ติดต่อ</span>
                    <span><?= sanitize($order['shipping_phone']) ?></span>
                </div>
            </div>
            
            <div class="bg-gray-50 rounded-xl p-3 mb-4">
                <p class="text-xs text-gray-500 mb-1">ที่อยู่จัดส่ง</p>
                <p class="text-sm text-gray-700"><?= nl2br(sanitize($order['shipping_address'])) ?></p>
            </div>
            
            <hr class="my-4">
            
            <!-- Totals -->
            <div class="space-y-2">
                <div class="flex justify-between text-gray-600">
                    <span>ยอดรวมสินค้า</span>
                    <span><?= formatPrice($order['subtotal']) ?></span>
                </div>
                <div class="flex justify-between text-gray-600">
                    <span>ค่าจัดส่ง</span>
                    <span><?= formatPrice($order['shipping_cost']) ?></span>
                </div>
                <div class="flex justify-between font-bold text-lg pt-2 border-t">
                    <span>ยอดรวมทั้งหมด</span>
                    <span class="text-primary-600"><?= formatPrice($order['total']) ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="text-center mt-8">
        <a href="orders.php" class="inline-block btn-primary px-8 py-3 text-white rounded-xl font-semibold">
            ดูคำสั่งซื้อของฉัน
        </a>
    </div>
</div>

<script>
function previewSlip(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('slip-image').src = e.target.result;
            document.getElementById('slip-preview').classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
