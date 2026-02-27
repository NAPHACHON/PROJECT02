<?php
$pageTitle = 'จัดการสินค้า';
require_once '../includes/header.php';

// Require seller
if (!isSeller() && !isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

$sellerId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

// Get categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = (int)$_POST['category_id'];
    $description = trim($_POST['description'] ?? '');
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    
    if (empty($name) || empty($categoryId) || $price <= 0) {
        setFlash('error', 'กรุณากรอกข้อมูลให้ครบ');
    } else {
        $slug = generateSlug($name) . '-' . time();
        $image = null;
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $result = uploadFile($_FILES['image'], 'products');
            if ($result['success']) {
                $image = $result['filename'];
            }
        }
        
        if ($editId && isset($_POST['update'])) {
            // Update product
            if ($image) {
                $stmt = $pdo->prepare("UPDATE products SET name = ?, slug = ?, category_id = ?, description = ?, price = ?, stock = ?, image = ?, status = 'pending' WHERE id = ? AND seller_id = ?");
                $stmt->execute([$name, $slug, $categoryId, $description, $price, $stock, $image, $editId, $sellerId]);
            } else {
                $stmt = $pdo->prepare("UPDATE products SET name = ?, slug = ?, category_id = ?, description = ?, price = ?, stock = ?, status = 'pending' WHERE id = ? AND seller_id = ?");
                $stmt->execute([$name, $slug, $categoryId, $description, $price, $stock, $editId, $sellerId]);
            }
            setFlash('success', 'อัปเดตสินค้าเรียบร้อยแล้ว');
        } else {
            // Create product
            $stmt = $pdo->prepare("INSERT INTO products (seller_id, category_id, name, slug, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$sellerId, $categoryId, $name, $slug, $description, $price, $stock, $image]);
            setFlash('success', 'เพิ่มสินค้าเรียบร้อยแล้ว รอการอนุมัติจากแอดมิน');
        }
        
        redirect(SITE_URL . '/seller/products.php');
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([$deleteId, $sellerId]);
    setFlash('success', 'ลบสินค้าเรียบร้อยแล้ว');
    redirect(SITE_URL . '/seller/products.php');
}

// Get edit product
$editProduct = null;
if ($action === 'edit' && $editId) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([$editId, $sellerId]);
    $editProduct = $stmt->fetch();
    
    if (!$editProduct) {
        redirect(SITE_URL . '/seller/products.php');
    }
}

// Get products
$products = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.seller_id = ? 
    ORDER BY p.created_at DESC
");
$products->execute([$sellerId]);
$products = $products->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">📦 จัดการสินค้า</h1>
            <p class="text-gray-500 mt-1">
                <a href="dashboard.php" class="hover:text-primary-600">Dashboard</a> › สินค้า
            </p>
        </div>
        <?php if ($action === 'list'): ?>
        <a href="?action=add" class="btn-primary px-6 py-3 text-white rounded-xl font-semibold">
            ➕ เพิ่มสินค้าใหม่
        </a>
        <?php else: ?>
        <a href="products.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl font-semibold hover:bg-gray-50">
            ← กลับ
        </a>
        <?php endif; ?>
    </div>
    
    <?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- Add/Edit Form -->
    <div class="bg-white rounded-2xl shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-6">
            <?= $action === 'edit' ? '✏️ แก้ไขสินค้า' : '➕ เพิ่มสินค้าใหม่' ?>
        </h2>
        
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ชื่อสินค้า *</label>
                    <input type="text" name="name" required
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                           value="<?= sanitize($editProduct['name'] ?? '') ?>">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">หมวดหมู่ *</label>
                    <select name="category_id" required
                            class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500">
                        <option value="">เลือกหมวดหมู่</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                            <?= $cat['icon'] ?> <?= sanitize($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">ราคา (บาท) *</label>
                    <input type="number" name="price" step="0.01" min="0" required
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                           value="<?= $editProduct['price'] ?? '' ?>">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">จำนวนในสต็อก *</label>
                    <input type="number" name="stock" min="0" required
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                           value="<?= $editProduct['stock'] ?? '0' ?>">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">รายละเอียดสินค้า</label>
                <textarea name="description" rows="4"
                          class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500"
                          placeholder="รายละเอียดสินค้า..."><?= sanitize($editProduct['description'] ?? '') ?></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">รูปภาพสินค้า</label>
                <div class="flex items-start space-x-4">
                    <?php if ($editProduct && $editProduct['image']): ?>
                    <div class="w-24 h-24 bg-gray-100 rounded-xl overflow-hidden">
                        <img src="<?= SITE_URL ?>/uploads/products/<?= $editProduct['image'] ?>" class="w-full h-full object-cover">
                    </div>
                    <?php endif; ?>
                    <div class="flex-1">
                        <input type="file" name="image" accept="image/*"
                               class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary-500">
                        <p class="text-xs text-gray-500 mt-1">รองรับไฟล์ JPG, PNG ขนาดไม่เกิน 5MB</p>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-4">
                <a href="products.php" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl font-semibold hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit" name="<?= $action === 'edit' ? 'update' : 'create' ?>" 
                        class="btn-primary px-6 py-3 text-white rounded-xl font-semibold">
                    <?= $action === 'edit' ? 'บันทึกการแก้ไข' : 'เพิ่มสินค้า' ?>
                </button>
            </div>
        </form>
    </div>
    
    <?php else: ?>
    <!-- Products List -->
    <?php if (count($products) > 0): ?>
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">สินค้า</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">หมวดหมู่</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">ราคา</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">สต็อก</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">สถานะ</th>
                        <th class="px-6 py-4 text-center text-sm font-medium text-gray-600">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($products as $product): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                    <?php if ($product['image']): ?>
                                    <img src="<?= SITE_URL ?>/uploads/products/<?= $product['image'] ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-xl text-gray-400">📦</div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900"><?= sanitize($product['name']) ?></p>
                                    <p class="text-xs text-gray-500">👁️ <?= $product['view_count'] ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= sanitize($product['category_name']) ?></td>
                        <td class="px-6 py-4 font-medium text-primary-600"><?= formatPrice($product['price']) ?></td>
                        <td class="px-6 py-4">
                            <span class="<?= $product['stock'] > 0 ? 'text-green-600' : 'text-red-600' ?>">
                                <?= $product['stock'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="badge <?= $product['status'] === 'approved' ? 'badge-approved' : ($product['status'] === 'pending' ? 'badge-pending' : 'badge-rejected') ?>">
                                <?= $product['status'] === 'approved' ? 'อนุมัติแล้ว' : ($product['status'] === 'pending' ? 'รออนุมัติ' : 'ไม่อนุมัติ') ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="<?= SITE_URL ?>/product.php?id=<?= $product['id'] ?>" target="_blank"
                                   class="p-2 text-gray-500 hover:text-primary-600" title="ดู">👁️</a>
                                <a href="?action=edit&id=<?= $product['id'] ?>" 
                                   class="p-2 text-gray-500 hover:text-primary-600" title="แก้ไข">✏️</a>
                                <a href="?delete=<?= $product['id'] ?>" 
                                   onclick="return confirm('ต้องการลบสินค้านี้?')"
                                   class="p-2 text-gray-500 hover:text-red-600" title="ลบ">🗑️</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php else: ?>
    <div class="bg-white rounded-2xl shadow-sm p-12 text-center">
        <span class="text-6xl block mb-4">📦</span>
        <h2 class="text-xl font-bold text-gray-900 mb-2">ยังไม่มีสินค้า</h2>
        <p class="text-gray-500 mb-6">เริ่มต้นเพิ่มสินค้าของคุณเพื่อเริ่มขาย</p>
        <a href="?action=add" class="inline-block btn-primary px-8 py-3 text-white rounded-xl font-semibold">
            เพิ่มสินค้าใหม่
        </a>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
