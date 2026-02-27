<?php
require_once 'includes/header.php';

// Get product ID
$productId = $_GET['id'] ?? 0;

if (!$productId) {
    redirect(SITE_URL . '/products.php');
}

// Get product details
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name as seller_name, u.id as seller_id, c.name as category_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.status = 'approved' AND p.is_active = 1
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'ไม่พบสินค้านี้');
    redirect(SITE_URL . '/products.php');
}

// Update view count
$pdo->prepare("UPDATE products SET view_count = view_count + 1 WHERE id = ?")->execute([$productId]);

// Get rating
$rating = getProductRating($pdo, $productId);

// Get reviews
$reviews = $pdo->prepare("
    SELECT r.*, u.full_name, u.username 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? 
    ORDER BY r.created_at DESC
");
$reviews->execute([$productId]);
$reviews = $reviews->fetchAll();

// Check if user can review (must have purchased)
$canReview = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM order_items oi 
        JOIN orders o ON oi.order_id = o.id 
        WHERE oi.product_id = ? AND o.buyer_id = ? AND o.order_status = 'delivered'
    ");
    $stmt->execute([$productId, $_SESSION['user_id']]);
    $canReview = $stmt->fetchColumn() > 0;
    
    // Check if already reviewed
    $stmt = $pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND user_id = ?");
    $stmt->execute([$productId, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        $canReview = false;
    }
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && $canReview) {
    $ratingValue = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');
    
    if ($ratingValue >= 1 && $ratingValue <= 5 && !empty($comment)) {
        $stmt = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $_SESSION['user_id'], $ratingValue, $comment]);
        
        setFlash('success', 'ส่งรีวิวเรียบร้อยแล้ว');
        redirect(SITE_URL . '/product.php?id=' . $productId);
    }
}

// Get related products
$relatedProducts = $pdo->prepare("
    SELECT p.*, u.full_name as seller_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    WHERE p.category_id = ? AND p.id != ? AND p.status = 'approved' AND p.is_active = 1 
    ORDER BY RAND() 
    LIMIT 4
");
$relatedProducts->execute([$product['category_id'], $productId]);
$relatedProducts = $relatedProducts->fetchAll();

$pageTitle = $product['name'];
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Breadcrumb -->
    <nav class="text-sm mb-6">
        <ol class="flex items-center space-x-2 text-gray-500">
            <li><a href="<?= SITE_URL ?>/" class="hover:text-primary-600">หน้าแรก</a></li>
            <li>›</li>
            <li><a href="<?= SITE_URL ?>/products.php?category=<?= $product['category_id'] ?>" class="hover:text-primary-600"><?= sanitize($product['category_name']) ?></a></li>
            <li>›</li>
            <li class="text-gray-900 truncate max-w-xs"><?= sanitize($product['name']) ?></li>
        </ol>
    </nav>
    
    <!-- Product Details -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden mb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-6">
            <!-- Product Image -->
            <div class="aspect-square bg-gray-100 rounded-xl overflow-hidden">
                <?php if ($product['image']): ?>
                <img src="uploads/products/<?= $product['image'] ?>" alt="<?= sanitize($product['name']) ?>" class="w-full h-full object-cover">
                <?php else: ?>
                <div class="w-full h-full flex items-center justify-center text-9xl text-gray-300">📦</div>
                <?php endif; ?>
            </div>
            
            <!-- Product Info -->
            <div class="flex flex-col">
                <div class="flex-1">
                    <span class="inline-block px-3 py-1 bg-primary-100 text-primary-600 rounded-full text-sm font-medium mb-3">
                        <?= sanitize($product['category_name']) ?>
                    </span>
                    
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-4"><?= sanitize($product['name']) ?></h1>
                    
                    <!-- Rating -->
                    <div class="flex items-center space-x-2 mb-4">
                        <div class="star-rating text-lg">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span><?= $i <= round($rating['avg_rating'] ?? 0) ? '★' : '☆' ?></span>
                            <?php endfor; ?>
                        </div>
                        <span class="text-gray-500">(<?= $rating['count'] ?? 0 ?> รีวิว)</span>
                    </div>
                    
                    <!-- Price -->
                    <div class="text-3xl font-bold text-primary-600 mb-6">
                        <?= formatPrice($product['price']) ?>
                    </div>
                    
                    <!-- Description -->
                    <div class="prose prose-sm text-gray-600 mb-6">
                        <?= nl2br(sanitize($product['description'])) ?>
                    </div>
                    
                    <!-- Stock -->
                    <div class="flex items-center space-x-4 mb-6">
                        <span class="text-gray-500">สต็อก:</span>
                        <?php if ($product['stock'] > 0): ?>
                        <span class="text-green-600 font-medium"><?= $product['stock'] ?> ชิ้น</span>
                        <?php else: ?>
                        <span class="text-red-600 font-medium">สินค้าหมด</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Seller -->
                    <div class="flex items-center space-x-3 p-4 bg-gray-50 rounded-xl mb-6">
                        <div class="w-12 h-12 bg-primary-100 rounded-full flex items-center justify-center">
                            <span class="text-primary-600 font-bold text-lg"><?= strtoupper(substr($product['seller_name'], 0, 1)) ?></span>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900"><?= sanitize($product['seller_name']) ?></p>
                            <p class="text-sm text-gray-500">ผู้ขาย</p>
                        </div>
                    </div>
                </div>
                
                <!-- Add to Cart -->
                <?php if ($product['stock'] > 0): ?>
                <form action="cart.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-700">จำนวน:</span>
                        <div class="flex items-center border rounded-lg">
                            <button type="button" onclick="decreaseQuantity('qty', 1)" class="quantity-btn rounded-l-lg">−</button>
                            <input type="number" id="qty" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" 
                                   class="w-16 text-center border-x py-2">
                            <button type="button" onclick="increaseQuantity('qty', <?= $product['stock'] ?>)" class="quantity-btn rounded-r-lg">+</button>
                        </div>
                    </div>
                    
                    <div class="flex space-x-4">
                        <button type="submit" class="flex-1 btn-primary py-3 text-white rounded-xl font-semibold">
                            🛒 เพิ่มลงตะกร้า
                        </button>
                        <button type="submit" name="buy_now" value="1" class="flex-1 py-3 border-2 border-primary-600 text-primary-600 rounded-xl font-semibold hover:bg-primary-50 transition">
                            ซื้อเลย
                        </button>
                    </div>
                </form>
                <?php else: ?>
                <button disabled class="w-full py-3 bg-gray-300 text-gray-500 rounded-xl font-semibold cursor-not-allowed">
                    สินค้าหมด
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Reviews Section -->
    <div class="bg-white rounded-2xl shadow-sm p-6 mb-8">
        <h2 class="text-xl font-bold text-gray-900 mb-6">รีวิวจากลูกค้า</h2>
        
        <?php if ($canReview): ?>
        <!-- Review Form -->
        <form method="POST" class="border-b pb-6 mb-6">
            <h3 class="font-medium text-gray-900 mb-4">เขียนรีวิว</h3>
            
            <div class="mb-4">
                <p class="text-sm text-gray-600 mb-2">ให้คะแนน</p>
                <div id="rating-container" class="flex space-x-1 text-3xl cursor-pointer">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star text-gray-300 hover:text-yellow-400" onclick="setRating(<?= $i ?>)">☆</span>
                    <?php endfor; ?>
                </div>
                <input type="hidden" id="rating-input" name="rating" value="5" required>
            </div>
            
            <div class="mb-4">
                <textarea name="comment" rows="3" required
                          class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                          placeholder="เขียนความคิดเห็นของคุณ..."></textarea>
            </div>
            
            <button type="submit" name="submit_review" class="btn-primary px-6 py-2 text-white rounded-lg">
                ส่งรีวิว
            </button>
        </form>
        <?php endif; ?>
        
        <!-- Reviews List -->
        <?php if (count($reviews) > 0): ?>
        <div class="space-y-6">
            <?php foreach ($reviews as $review): ?>
            <div class="border-b last:border-0 pb-6 last:pb-0">
                <div class="flex items-start space-x-4">
                    <div class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <span class="text-primary-600 font-semibold"><?= strtoupper(substr($review['username'], 0, 1)) ?></span>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center space-x-2 mb-1">
                            <span class="font-medium text-gray-900"><?= sanitize($review['full_name']) ?></span>
                            <span class="text-gray-400 text-sm"><?= timeAgo($review['created_at']) ?></span>
                        </div>
                        <div class="star-rating text-sm mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span><?= $i <= $review['rating'] ? '★' : '☆' ?></span>
                            <?php endfor; ?>
                        </div>
                        <p class="text-gray-600"><?= nl2br(sanitize($review['comment'])) ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-8 text-gray-500">
            <span class="text-4xl block mb-2">💬</span>
            <p>ยังไม่มีรีวิวสำหรับสินค้านี้</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Related Products -->
    <?php if (count($relatedProducts) > 0): ?>
    <div>
        <h2 class="text-xl font-bold text-gray-900 mb-6">สินค้าที่เกี่ยวข้อง</h2>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <?php foreach ($relatedProducts as $related): ?>
            <a href="product.php?id=<?= $related['id'] ?>" class="product-card bg-white rounded-2xl overflow-hidden border">
                <div class="aspect-square bg-gray-100 overflow-hidden">
                    <?php if ($related['image']): ?>
                    <img src="uploads/products/<?= $related['image'] ?>" alt="<?= sanitize($related['name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-4xl text-gray-300">📦</div>
                    <?php endif; ?>
                </div>
                <div class="p-4">
                    <h3 class="font-medium text-gray-900 mb-2 line-clamp-2 text-sm"><?= sanitize($related['name']) ?></h3>
                    <span class="text-primary-600 font-bold"><?= formatPrice($related['price']) ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
