<?php
$pageTitle = 'ชำระเงิน';
require_once 'includes/header.php';

// Require login
if (!isLoggedIn()) {
    setFlash('error', 'กรุณาเข้าสู่ระบบก่อนสั่งซื้อ');
    redirect(SITE_URL . '/auth/login.php');
}

// Check cart
if (empty($_SESSION['cart'])) {
    setFlash('error', 'ตะกร้าว่างเปล่า');
    redirect(SITE_URL . '/cart.php');
}

// Get shipping methods
$shippingMethods = $pdo->query("SELECT * FROM shipping_methods WHERE is_active = 1")->fetchAll();

// Get user info
$user = getCurrentUser($pdo);

// Calculate totals
$cart = $_SESSION['cart'];
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$error = '';

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingMethodId = (int)$_POST['shipping_method'];
    $shippingAddress = trim($_POST['shipping_address'] ?? '');
    $shippingPhone = trim($_POST['shipping_phone'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($shippingMethodId) || empty($shippingAddress) || empty($shippingPhone)) {
        $error = 'กรุณากรอกข้อมูลให้ครบ';
    } else {
        // Get shipping cost
        $stmt = $pdo->prepare("SELECT * FROM shipping_methods WHERE id = ?");
        $stmt->execute([$shippingMethodId]);
        $shipping = $stmt->fetch();
        
        if (!$shipping) {
            $error = 'วิธีจัดส่งไม่ถูกต้อง';
        } else {
            $shippingCost = $shipping['price'];
            $total = $subtotal + $shippingCost;
            
            // Create order
            $orderNumber = generateOrderNumber();
            
            $stmt = $pdo->prepare("
                INSERT INTO orders (order_number, buyer_id, shipping_method_id, shipping_address, shipping_phone, subtotal, shipping_cost, total, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $orderNumber,
                $_SESSION['user_id'],
                $shippingMethodId,
                $shippingAddress,
                $shippingPhone,
                $subtotal,
                $shippingCost,
                $total,
                $notes
            ]);
            
            $orderId = $pdo->lastInsertId();
            
            // Create order items and update stock
            foreach ($cart as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, seller_id, quantity, price, total) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['seller_id'],
                    $item['quantity'],
                    $item['price'],
                    $item['price'] * $item['quantity']
                ]);
                
                // Update stock
                $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            // Clear cart
            $_SESSION['cart'] = [];
            
            // Redirect to payment page
            redirect(SITE_URL . '/payment.php?order=' . $orderId);
        }
    }
}
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">💳 ชำระเงิน</h1>
    
    <?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
        <?= sanitize($error) ?>
    </div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Checkout Form -->
            <div class="flex-1 space-y-6">
                <!-- Shipping Address -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">📍 ที่อยู่จัดส่ง</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">ที่อยู่เต็ม *</label>
                            <textarea name="shipping_address" rows="3" required
                                      class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                                      placeholder="บ้านเลขที่ ซอย ถนน แขวง/ตำบล เขต/อำเภอ จังหวัด รหัสไปรษณีย์"
                            ><?= sanitize($user['address'] ?? '') ?></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">เบอร์โทรศัพท์ *</label>
                            <input type="tel" name="shipping_phone" required
                                   class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                                   placeholder="0812345678"
                                   value="<?= sanitize($user['phone'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Shipping Method -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">🚚 วิธีจัดส่ง</h2>
                    
                    <div class="space-y-3">
                        <?php foreach ($shippingMethods as $method): ?>
                        <label class="flex items-center p-4 border rounded-xl cursor-pointer hover:border-primary-300 transition shipping-option">
                            <input type="radio" name="shipping_method" value="<?= $method['id'] ?>" 
                                   data-price="<?= $method['price'] ?>"
                                   class="w-5 h-5 text-primary-600"
                                   <?= $method['id'] === 1 ? 'checked' : '' ?>
                                   required>
                            <div class="ml-4 flex-1">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-900"><?= sanitize($method['name']) ?></span>
                                    <span class="font-bold text-primary-600">
                                        <?= $method['price'] > 0 ? formatPrice($method['price']) : 'ฟรี' ?>
                                    </span>
                                </div>
                                <p class="text-sm text-gray-500 mt-1">
                                    <?= sanitize($method['description']) ?> 
                                    <span class="text-primary-600">(<?= sanitize($method['estimated_days']) ?>)</span>
                                </p>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Notes -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">📝 หมายเหตุ</h2>
                    <textarea name="notes" rows="2"
                              class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                              placeholder="ข้อความถึงร้านค้า (ถ้ามี)"></textarea>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="lg:w-96">
                <div class="bg-white rounded-2xl shadow-sm p-6 sticky top-24">
                    <h2 class="text-lg font-bold text-gray-900 mb-4">📋 สรุปคำสั่งซื้อ</h2>
                    
                    <!-- Products -->
                    <div class="space-y-3 mb-4">
                        <?php foreach ($cart as $item): ?>
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                <?php if ($item['image']): ?>
                                <img src="uploads/products/<?= $item['image'] ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-xl text-gray-300">📦</div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate"><?= sanitize($item['name']) ?></p>
                                <p class="text-xs text-gray-500">x<?= $item['quantity'] ?></p>
                            </div>
                            <span class="text-sm font-medium"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <hr class="my-4">
                    
                    <!-- Totals -->
                    <div class="space-y-2 mb-4">
                        <div class="flex justify-between text-gray-600">
                            <span>ยอดรวมสินค้า</span>
                            <span><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>ค่าจัดส่ง</span>
                            <span id="shipping-cost"><?= formatPrice($shippingMethods[0]['price'] ?? 0) ?></span>
                        </div>
                    </div>
                    
                    <div class="border-t pt-4 mb-6">
                        <div class="flex justify-between font-bold text-lg">
                            <span>ยอดรวมทั้งหมด</span>
                            <span class="text-primary-600" id="total-price"><?= formatPrice($subtotal + ($shippingMethods[0]['price'] ?? 0)) ?></span>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full btn-primary py-3 text-white rounded-xl font-semibold">
                        ยืนยันคำสั่งซื้อ
                    </button>
                    
                    <p class="text-center text-sm text-gray-500 mt-4">
                        🔒 ข้อมูลของคุณปลอดภัย
                    </p>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Update shipping cost and total
const subtotal = <?= $subtotal ?>;
document.querySelectorAll('input[name="shipping_method"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const shippingCost = parseFloat(this.dataset.price);
        const total = subtotal + shippingCost;
        
        document.getElementById('shipping-cost').textContent = 
            shippingCost > 0 ? new Intl.NumberFormat('th-TH', { minimumFractionDigits: 2 }).format(shippingCost) + ' ฿' : 'ฟรี';
        document.getElementById('total-price').textContent = 
            new Intl.NumberFormat('th-TH', { minimumFractionDigits: 2 }).format(total) + ' ฿';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
