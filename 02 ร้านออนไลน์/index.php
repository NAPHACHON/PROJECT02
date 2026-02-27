<?php
$pageTitle = 'หน้าแรก';
require_once 'includes/header.php';

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get featured products (approved)
$featuredProducts = $pdo->query("
    SELECT p.*, u.full_name as seller_name, c.name as category_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'approved' AND p.is_active = 1 
    ORDER BY p.created_at DESC 
    LIMIT 8
")->fetchAll();

// Get new products
$newProducts = $pdo->query("
    SELECT p.*, u.full_name as seller_name, c.name as category_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.status = 'approved' AND p.is_active = 1 
    ORDER BY p.created_at DESC 
    LIMIT 4
")->fetchAll();
?>

<!-- Hero Section -->
<section class="hero-gradient py-16 md:py-24">
    <div class="max-w-7xl mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
            <div class="animate-fade-in">
                <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">
                    ช้อปปิ้งออนไลน์<br>
                    <span class="gradient-text">ที่ดีที่สุด</span>
                </h1>
                <p class="text-gray-600 text-lg mb-8">
                    แพลตฟอร์มซื้อขายสินค้าออนไลน์ที่ปลอดภัย สะดวก รวดเร็ว พร้อมระบบชำระเงินที่หลากหลาย
                </p>
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="products.php" class="btn-primary px-8 py-3 text-white rounded-full font-semibold text-center">
                        เริ่มช้อปปิ้ง
                    </a>
                    <a href="auth/register.php?role=seller" class="px-8 py-3 border-2 border-primary-600 text-primary-600 rounded-full font-semibold hover:bg-primary-50 transition text-center">
                        เปิดร้านค้า
                    </a>
                </div>
            </div>
            <div class="hidden md:block">
                <div class="relative">
                    <div class="w-full h-80 bg-gradient-to-br from-primary-400 to-primary-600 rounded-3xl flex items-center justify-center">
                        <span class="text-9xl">🛍️</span>
                    </div>
                    <div class="absolute -bottom-4 -left-4 w-24 h-24 bg-white rounded-2xl shadow-xl flex items-center justify-center animate-pulse-hover">
                        <span class="text-4xl">🚚</span>
                    </div>
                    <div class="absolute -top-4 -right-4 w-24 h-24 bg-white rounded-2xl shadow-xl flex items-center justify-center animate-pulse-hover">
                        <span class="text-4xl">💳</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features -->
<section class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div class="text-center p-6">
                <div class="w-16 h-16 bg-primary-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <span class="text-3xl">🚚</span>
                </div>
                <h3 class="font-semibold text-gray-900">จัดส่งรวดเร็ว</h3>
                <p class="text-sm text-gray-500 mt-1">ส่งทั่วประเทศ 1-3 วัน</p>
            </div>
            <div class="text-center p-6">
                <div class="w-16 h-16 bg-green-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <span class="text-3xl">✅</span>
                </div>
                <h3 class="font-semibold text-gray-900">สินค้าคุณภาพ</h3>
                <p class="text-sm text-gray-500 mt-1">ตรวจสอบก่อนจัดส่ง</p>
            </div>
            <div class="text-center p-6">
                <div class="w-16 h-16 bg-yellow-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <span class="text-3xl">💳</span>
                </div>
                <h3 class="font-semibold text-gray-900">ชำระเงินปลอดภัย</h3>
                <p class="text-sm text-gray-500 mt-1">รองรับ QR Payment</p>
            </div>
            <div class="text-center p-6">
                <div class="w-16 h-16 bg-purple-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <span class="text-3xl">🔄</span>
                </div>
                <h3 class="font-semibold text-gray-900">คืนสินค้าได้</h3>
                <p class="text-sm text-gray-500 mt-1">ภายใน 7 วัน</p>
            </div>
        </div>
    </div>
</section>

<!-- Categories -->
<section class="py-12">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-2xl font-bold text-gray-900">หมวดหมู่สินค้า</h2>
            <a href="products.php" class="text-primary-600 hover:text-primary-700 font-medium">
                ดูทั้งหมด →
            </a>
        </div>
        
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-4">
            <?php foreach ($categories as $category): ?>
            <a href="products.php?category=<?= $category['id'] ?>" class="category-card bg-white p-4 rounded-2xl text-center hover:shadow-lg">
                <div class="text-4xl mb-2"><?= $category['icon'] ?></div>
                <h3 class="font-medium text-gray-800 text-sm"><?= sanitize($category['name']) ?></h3>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="py-12 bg-white">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between mb-8">
            <h2 class="text-2xl font-bold text-gray-900">สินค้าแนะนำ</h2>
            <a href="products.php" class="text-primary-600 hover:text-primary-700 font-medium">
                ดูทั้งหมด →
            </a>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <?php foreach ($featuredProducts as $product): ?>
            <a href="product.php?id=<?= $product['id'] ?>" class="product-card bg-white rounded-2xl overflow-hidden border hover:shadow-xl">
                <div class="aspect-square bg-gray-100 relative overflow-hidden">
                    <?php if ($product['image']): ?>
                    <img src="uploads/products/<?= $product['image'] ?>" alt="<?= sanitize($product['name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-6xl text-gray-300">📦</div>
                    <?php endif; ?>
                </div>
                <div class="p-4">
                    <p class="text-xs text-gray-500 mb-1"><?= sanitize($product['category_name']) ?></p>
                    <h3 class="font-medium text-gray-900 mb-2 line-clamp-2"><?= sanitize($product['name']) ?></h3>
                    <div class="flex items-center justify-between">
                        <span class="text-primary-600 font-bold"><?= formatPrice($product['price']) ?></span>
                        <span class="text-xs text-gray-400"><?= sanitize($product['seller_name']) ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($featuredProducts)): ?>
        <div class="text-center py-16 text-gray-500">
            <span class="text-6xl block mb-4">📦</span>
            <p>ยังไม่มีสินค้าในขณะนี้</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- CTA Section -->
<section class="py-16 bg-gradient-to-r from-primary-600 to-primary-800">
    <div class="max-w-4xl mx-auto px-4 text-center text-white">
        <h2 class="text-3xl font-bold mb-4">เริ่มขายสินค้ากับเราวันนี้</h2>
        <p class="text-primary-100 mb-8">
            เปิดร้านค้าออนไลน์ของคุณได้ฟรี! เข้าถึงลูกค้าหลายพันคนทั่วประเทศ
        </p>
        <a href="auth/register.php?role=seller" class="inline-block px-8 py-3 bg-white text-primary-600 rounded-full font-semibold hover:bg-primary-50 transition">
            เปิดร้านค้าฟรี
        </a>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
