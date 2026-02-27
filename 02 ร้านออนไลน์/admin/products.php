<?php
$pageTitle = 'จัดการสินค้า';
require_once '../includes/header.php';

// Require admin
if (!isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int)$_POST['product_id'];
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'approve':
            $pdo->prepare("UPDATE products SET status = 'approved' WHERE id = ?")->execute([$productId]);
            setFlash('success', 'อนุมัติสินค้าเรียบร้อยแล้ว');
            break;
        case 'reject':
            $pdo->prepare("UPDATE products SET status = 'rejected' WHERE id = ?")->execute([$productId]);
            setFlash('success', 'ปฏิเสธสินค้าเรียบร้อยแล้ว');
            break;
        case 'delete':
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$productId]);
            setFlash('success', 'ลบสินค้าเรียบร้อยแล้ว');
            break;
    }
    
    redirect(SITE_URL . '/admin/products.php');
}

// Filter
$status = $_GET['status'] ?? 'all';
$where = "";
if ($status !== 'all') {
    $where = "WHERE p.status = " . $pdo->quote($status);
}

// Get products
$products = $pdo->query("
    SELECT p.*, u.full_name as seller_name, c.name as category_name 
    FROM products p 
    JOIN users u ON p.seller_id = u.id 
    JOIN categories c ON p.category_id = c.id 
    $where
    ORDER BY p.created_at DESC
")->fetchAll();

$statusLabels = [
    'pending' => ['รออนุมัติ', 'badge-pending'],
    'approved' => ['อนุมัติแล้ว', 'badge-approved'],
    'rejected' => ['ไม่อนุมัติ', 'badge-rejected']
];
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">📦 จัดการสินค้า</h1>
            <p class="text-gray-500 mt-1">
                <a href="./" class="hover:text-primary-600">Dashboard</a> › สินค้า
            </p>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="flex items-center space-x-4 mb-6">
        <a href="?status=all" 
           class="px-4 py-2 rounded-lg <?= $status === 'all' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            ทั้งหมด
        </a>
        <a href="?status=pending" 
           class="px-4 py-2 rounded-lg <?= $status === 'pending' ? 'bg-yellow-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            รออนุมัติ
        </a>
        <a href="?status=approved" 
           class="px-4 py-2 rounded-lg <?= $status === 'approved' ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            อนุมัติแล้ว
        </a>
        <a href="?status=rejected" 
           class="px-4 py-2 rounded-lg <?= $status === 'rejected' ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            ไม่อนุมัติ
        </a>
    </div>
    
    <?php if (count($products) > 0): ?>
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">สินค้า</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">ผู้ขาย</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">หมวดหมู่</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">ราคา</th>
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
                                    <p class="text-xs text-gray-500">สต็อก: <?= $product['stock'] ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= sanitize($product['seller_name']) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= sanitize($product['category_name']) ?></td>
                        <td class="px-6 py-4 font-medium text-primary-600"><?= formatPrice($product['price']) ?></td>
                        <td class="px-6 py-4">
                            <span class="badge <?= $statusLabels[$product['status']][1] ?>">
                                <?= $statusLabels[$product['status']][0] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="<?= SITE_URL ?>/product.php?id=<?= $product['id'] ?>" target="_blank"
                                   class="p-2 text-gray-500 hover:text-primary-600" title="ดู">👁️</a>
                                
                                <?php if ($product['status'] === 'pending'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" name="action" value="approve" 
                                            class="p-2 text-gray-500 hover:text-green-600" title="อนุมัติ">✅</button>
                                </form>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" name="action" value="reject" 
                                            class="p-2 text-gray-500 hover:text-red-600" title="ไม่อนุมัติ">❌</button>
                                </form>
                                <?php endif; ?>
                                
                                <form method="POST" class="inline">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <button type="submit" name="action" value="delete" 
                                            onclick="return confirm('ต้องการลบสินค้านี้?')"
                                            class="p-2 text-gray-500 hover:text-red-600" title="ลบ">🗑️</button>
                                </form>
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
        <h2 class="text-xl font-bold text-gray-900 mb-2">ไม่พบสินค้า</h2>
        <p class="text-gray-500">ไม่มีสินค้าที่ตรงตามเงื่อนไขที่เลือก</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
