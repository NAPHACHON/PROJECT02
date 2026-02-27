<?php
$pageTitle = 'ตะกร้าสินค้า';
require_once 'includes/header.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);
    
    switch ($action) {
        case 'add':
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            // Get product info
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'approved' AND is_active = 1");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if ($product && $product['stock'] >= $quantity) {
                // Check if already in cart
                $found = false;
                foreach ($_SESSION['cart'] as &$item) {
                    if ($item['product_id'] == $productId) {
                        $newQty = min($item['quantity'] + $quantity, $product['stock']);
                        $item['quantity'] = $newQty;
                        $found = true;
                        break;
                    }
                }
                
                if (!$found) {
                    $_SESSION['cart'][] = [
                        'product_id' => $productId,
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'image' => $product['image'],
                        'quantity' => $quantity,
                        'seller_id' => $product['seller_id'],
                        'stock' => $product['stock']
                    ];
                }
                
                setFlash('success', 'เพิ่มสินค้าลงตะกร้าแล้ว');
                
                // If buy now, redirect to checkout
                if (isset($_POST['buy_now'])) {
                    redirect(SITE_URL . '/checkout.php');
                }
            } else {
                setFlash('error', 'ไม่สามารถเพิ่มสินค้าได้');
            }
            break;
            
        case 'update':
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['product_id'] == $productId) {
                    $item['quantity'] = min($quantity, $item['stock']);
                    break;
                }
            }
            break;
            
        case 'remove':
            $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($productId) {
                return $item['product_id'] != $productId;
            });
            $_SESSION['cart'] = array_values($_SESSION['cart']);
            setFlash('success', 'ลบสินค้าออกจากตะกร้าแล้ว');
            break;
            
        case 'clear':
            $_SESSION['cart'] = [];
            setFlash('success', 'ล้างตะกร้าเรียบร้อยแล้ว');
            break;
    }
    
    redirect(SITE_URL . '/cart.php');
}

$cart = $_SESSION['cart'];
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">🛒 ตะกร้าสินค้า</h1>
    
    <?php if (count($cart) > 0): ?>
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Cart Items -->
        <div class="flex-1">
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <!-- Header -->
                <div class="hidden md:grid grid-cols-12 gap-4 px-6 py-4 bg-gray-50 font-medium text-gray-600 text-sm">
                    <div class="col-span-5">สินค้า</div>
                    <div class="col-span-2 text-center">ราคา</div>
                    <div class="col-span-2 text-center">จำนวน</div>
                    <div class="col-span-2 text-center">รวม</div>
                    <div class="col-span-1"></div>
                </div>
                
                <!-- Items -->
                <?php foreach ($cart as $index => $item): ?>
                <div class="grid grid-cols-12 gap-4 px-6 py-4 border-t items-center">
                    <!-- Product -->
                    <div class="col-span-12 md:col-span-5 flex items-center space-x-4">
                        <div class="w-20 h-20 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                            <?php if ($item['image']): ?>
                            <img src="uploads/products/<?= $item['image'] ?>" alt="" class="w-full h-full object-cover">
                            <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-2xl text-gray-300">📦</div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <a href="product.php?id=<?= $item['product_id'] ?>" class="font-medium text-gray-900 hover:text-primary-600">
                                <?= sanitize($item['name']) ?>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Price -->
                    <div class="col-span-4 md:col-span-2 text-center">
                        <span class="md:hidden text-gray-500 text-sm">ราคา: </span>
                        <span class="font-medium"><?= formatPrice($item['price']) ?></span>
                    </div>
                    
                    <!-- Quantity -->
                    <div class="col-span-4 md:col-span-2">
                        <form method="POST" class="flex items-center justify-center">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <div class="flex items-center border rounded-lg">
                                <button type="button" onclick="this.nextElementSibling.stepDown(); this.form.submit()" class="quantity-btn rounded-l-lg">−</button>
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>" 
                                       onchange="this.form.submit()"
                                       class="w-12 text-center border-x py-1 text-sm">
                                <button type="button" onclick="this.previousElementSibling.stepUp(); this.form.submit()" class="quantity-btn rounded-r-lg">+</button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Total -->
                    <div class="col-span-3 md:col-span-2 text-center">
                        <span class="md:hidden text-gray-500 text-sm">รวม: </span>
                        <span class="font-bold text-primary-600"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                    </div>
                    
                    <!-- Remove -->
                    <div class="col-span-1 text-center">
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                            <button type="submit" onclick="return confirm('ต้องการลบสินค้านี้?')" class="text-red-500 hover:text-red-700">
                                🗑️
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Actions -->
            <div class="flex justify-between items-center mt-4">
                <a href="products.php" class="text-primary-600 hover:text-primary-700">
                    ← เลือกสินค้าต่อ
                </a>
                <form method="POST">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" onclick="return confirm('ต้องการล้างตะกร้าทั้งหมด?')" class="text-red-500 hover:text-red-700">
                        ล้างตะกร้า
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div class="lg:w-80">
            <div class="bg-white rounded-2xl shadow-sm p-6 sticky top-24">
                <h2 class="text-lg font-bold text-gray-900 mb-4">สรุปคำสั่งซื้อ</h2>
                
                <div class="space-y-3 mb-6">
                    <div class="flex justify-between text-gray-600">
                        <span>ยอดรวมสินค้า (<?= getCartCount() ?> ชิ้น)</span>
                        <span><?= formatPrice($subtotal) ?></span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>ค่าจัดส่ง</span>
                        <span class="text-gray-400">คำนวณตอน Checkout</span>
                    </div>
                </div>
                
                <div class="border-t pt-4 mb-6">
                    <div class="flex justify-between font-bold text-lg">
                        <span>ยอดรวมทั้งหมด</span>
                        <span class="text-primary-600"><?= formatPrice($subtotal) ?></span>
                    </div>
                </div>
                
                <?php if (isLoggedIn()): ?>
                <a href="checkout.php" class="block w-full btn-primary py-3 text-white text-center rounded-xl font-semibold">
                    ดำเนินการสั่งซื้อ
                </a>
                <?php else: ?>
                <a href="auth/login.php" class="block w-full btn-primary py-3 text-white text-center rounded-xl font-semibold">
                    เข้าสู่ระบบเพื่อสั่งซื้อ
                </a>
                <p class="text-center text-sm text-gray-500 mt-3">
                    ยังไม่มีบัญชี? <a href="auth/register.php" class="text-primary-600">สมัครสมาชิก</a>
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Empty Cart -->
    <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
        <span class="text-8xl block mb-4">🛒</span>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ตะกร้าว่างเปล่า</h2>
        <p class="text-gray-500 mb-6">ยังไม่มีสินค้าในตะกร้า มาเลือกซื้อสินค้ากันเถอะ!</p>
        <a href="products.php" class="inline-block btn-primary px-8 py-3 text-white rounded-xl font-semibold">
            เลือกซื้อสินค้า
        </a>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
