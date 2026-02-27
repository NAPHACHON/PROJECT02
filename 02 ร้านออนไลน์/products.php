<?php
$pageTitle = 'สินค้าทั้งหมด';
require_once 'includes/header.php';

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Build query
$where = ["p.status = 'approved'", "p.is_active = 1"];
$params = [];

// Category filter
if (!empty($_GET['category'])) {
    $where[] = "p.category_id = ?";
    $params[] = $_GET['category'];
}

// Search filter
if (!empty($_GET['search'])) {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $searchTerm = '%' . $_GET['search'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Price filter
if (!empty($_GET['min_price'])) {
    $where[] = "p.price >= ?";
    $params[] = $_GET['min_price'];
}
if (!empty($_GET['max_price'])) {
    $where[] = "p.price <= ?";
    $params[] = $_GET['max_price'];
}

// Sort
$orderBy = "p.created_at DESC";
if (!empty($_GET['sort'])) {
    switch ($_GET['sort']) {
        case 'price_low':
            $orderBy = "p.price ASC";
            break;
        case 'price_high':
            $orderBy = "p.price DESC";
            break;
        case 'popular':
            $orderBy = "p.view_count DESC";
            break;
        case 'newest':
        default:
            $orderBy = "p.created_at DESC";
    }
}

$whereClause = implode(' AND ', $where);

// Get products
$sql = "SELECT p.*, u.full_name as seller_name, c.name as category_name 
        FROM products p 
        JOIN users u ON p.seller_id = u.id 
        JOIN categories c ON p.category_id = c.id 
        WHERE $whereClause 
        ORDER BY $orderBy";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Current category name
$currentCategory = null;
if (!empty($_GET['category'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['category']]);
    $currentCategory = $stmt->fetch();
}
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Breadcrumb -->
    <nav class="text-sm mb-6">
        <ol class="flex items-center space-x-2 text-gray-500">
            <li><a href="<?= SITE_URL ?>/" class="hover:text-primary-600">หน้าแรก</a></li>
            <li>›</li>
            <li class="text-gray-900">
                <?= $currentCategory ? sanitize($currentCategory['name']) : 'สินค้าทั้งหมด' ?>
            </li>
        </ol>
    </nav>
    
    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <aside class="lg:w-64 flex-shrink-0">
            <div class="bg-white rounded-2xl shadow-sm p-6 sticky top-24">
                <h3 class="font-bold text-gray-900 mb-4">กรองสินค้า</h3>
                
                <form method="GET" action="">
                    <!-- Categories -->
                    <div class="mb-6">
                        <h4 class="font-medium text-gray-700 mb-3">หมวดหมู่</h4>
                        <ul class="space-y-2">
                            <li>
                                <a href="products.php" 
                                   class="flex items-center justify-between px-3 py-2 rounded-lg <?= empty($_GET['category']) ? 'bg-primary-50 text-primary-600' : 'hover:bg-gray-50' ?>">
                                    <span>ทั้งหมด</span>
                                </a>
                            </li>
                            <?php foreach ($categories as $cat): ?>
                            <li>
                                <a href="?category=<?= $cat['id'] ?>" 
                                   class="flex items-center justify-between px-3 py-2 rounded-lg <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'bg-primary-50 text-primary-600' : 'hover:bg-gray-50' ?>">
                                    <span><?= $cat['icon'] ?> <?= sanitize($cat['name']) ?></span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-6">
                        <h4 class="font-medium text-gray-700 mb-3">ช่วงราคา</h4>
                        <div class="flex items-center space-x-2">
                            <input type="number" name="min_price" placeholder="ต่ำสุด" 
                                   value="<?= $_GET['min_price'] ?? '' ?>"
                                   class="w-full px-3 py-2 border rounded-lg text-sm">
                            <span>-</span>
                            <input type="number" name="max_price" placeholder="สูงสุด" 
                                   value="<?= $_GET['max_price'] ?? '' ?>"
                                   class="w-full px-3 py-2 border rounded-lg text-sm">
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full btn-primary py-2 text-white rounded-lg text-sm">
                        กรองสินค้า
                    </button>
                </form>
            </div>
        </aside>
        
        <!-- Products Grid -->
        <div class="flex-1">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-6 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        <?= $currentCategory ? sanitize($currentCategory['name']) : 'สินค้าทั้งหมด' ?>
                    </h1>
                    <p class="text-gray-500 mt-1"><?= count($products) ?> สินค้า</p>
                </div>
                
                <div class="flex items-center space-x-4">
                    <select name="sort" onchange="window.location.href=this.value"
                            class="px-4 py-2 border rounded-lg text-sm bg-white">
                        <option value="?sort=newest<?= !empty($_GET['category']) ? '&category='.$_GET['category'] : '' ?>" <?= ($_GET['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>ใหม่ล่าสุด</option>
                        <option value="?sort=price_low<?= !empty($_GET['category']) ? '&category='.$_GET['category'] : '' ?>" <?= ($_GET['sort'] ?? '') === 'price_low' ? 'selected' : '' ?>>ราคาต่ำ-สูง</option>
                        <option value="?sort=price_high<?= !empty($_GET['category']) ? '&category='.$_GET['category'] : '' ?>" <?= ($_GET['sort'] ?? '') === 'price_high' ? 'selected' : '' ?>>ราคาสูง-ต่ำ</option>
                        <option value="?sort=popular<?= !empty($_GET['category']) ? '&category='.$_GET['category'] : '' ?>" <?= ($_GET['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>ยอดนิยม</option>
                    </select>
                </div>
            </div>
            
            <!-- Products -->
            <?php if (count($products) > 0): ?>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <?php foreach ($products as $product): ?>
                <a href="product.php?id=<?= $product['id'] ?>" class="product-card bg-white rounded-2xl overflow-hidden border">
                    <div class="aspect-square bg-gray-100 relative overflow-hidden">
                        <?php if ($product['image']): ?>
                        <img src="uploads/products/<?= $product['image'] ?>" alt="<?= sanitize($product['name']) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-6xl text-gray-300">📦</div>
                        <?php endif; ?>
                    </div>
                    <div class="p-4">
                        <p class="text-xs text-gray-500 mb-1"><?= sanitize($product['category_name']) ?></p>
                        <h3 class="font-medium text-gray-900 mb-2 line-clamp-2 text-sm"><?= sanitize($product['name']) ?></h3>
                        <div class="flex items-center justify-between">
                            <span class="text-primary-600 font-bold"><?= formatPrice($product['price']) ?></span>
                        </div>
                        <p class="text-xs text-gray-400 mt-2"><?= sanitize($product['seller_name']) ?></p>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-16 bg-white rounded-2xl">
                <span class="text-6xl block mb-4">😕</span>
                <h3 class="text-xl font-semibold text-gray-900 mb-2">ไม่พบสินค้า</h3>
                <p class="text-gray-500">ลองค้นหาด้วยคำค้นอื่น หรือเลือกหมวดหมู่อื่นดูนะ</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
