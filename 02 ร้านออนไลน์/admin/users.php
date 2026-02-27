<?php
$pageTitle = 'จัดการผู้ใช้';
require_once '../includes/header.php';

// Require admin
if (!isAdmin()) {
    setFlash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect(SITE_URL . '/');
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)$_POST['user_id'];
    $action = $_POST['action'] ?? '';
    
    // Prevent self-modification
    if ($userId === $_SESSION['user_id']) {
        setFlash('error', 'ไม่สามารถแก้ไขบัญชีตัวเองได้');
        redirect(SITE_URL . '/admin/users.php');
    }
    
    switch ($action) {
        case 'activate':
            $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?")->execute([$userId]);
            setFlash('success', 'เปิดใช้งานบัญชีเรียบร้อยแล้ว');
            break;
        case 'deactivate':
            $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?")->execute([$userId]);
            setFlash('success', 'ปิดใช้งานบัญชีเรียบร้อยแล้ว');
            break;
        case 'delete':
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$userId]);
            setFlash('success', 'ลบบัญชีเรียบร้อยแล้ว');
            break;
    }
    
    redirect(SITE_URL . '/admin/users.php');
}

// Filter
$role = $_GET['role'] ?? 'all';
$where = "WHERE role != 'admin'";
if ($role !== 'all') {
    $where .= " AND role = " . $pdo->quote($role);
}

// Get users
$users = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM products WHERE seller_id = u.id) as product_count,
           (SELECT COUNT(*) FROM orders WHERE buyer_id = u.id) as order_count
    FROM users u 
    $where
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">👥 จัดการผู้ใช้</h1>
            <p class="text-gray-500 mt-1">
                <a href="./" class="hover:text-primary-600">Dashboard</a> › ผู้ใช้
            </p>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="flex items-center space-x-4 mb-6">
        <a href="?role=all" 
           class="px-4 py-2 rounded-lg <?= $role === 'all' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            ทั้งหมด
        </a>
        <a href="?role=buyer" 
           class="px-4 py-2 rounded-lg <?= $role === 'buyer' ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            ผู้ซื้อ
        </a>
        <a href="?role=seller" 
           class="px-4 py-2 rounded-lg <?= $role === 'seller' ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
            ผู้ขาย
        </a>
    </div>
    
    <?php if (count($users) > 0): ?>
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">ผู้ใช้</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">อีเมล</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">ประเภท</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">ข้อมูล</th>
                        <th class="px-6 py-4 text-left text-sm font-medium text-gray-600">สถานะ</th>
                        <th class="px-6 py-4 text-center text-sm font-medium text-gray-600">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($users as $user): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center flex-shrink-0">
                                    <span class="text-primary-600 font-bold"><?= strtoupper(substr($user['username'], 0, 1)) ?></span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900"><?= sanitize($user['full_name']) ?></p>
                                    <p class="text-xs text-gray-500">@<?= sanitize($user['username']) ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= sanitize($user['email']) ?></td>
                        <td class="px-6 py-4">
                            <span class="badge <?= $user['role'] === 'seller' ? 'badge-approved' : 'badge-paid' ?>">
                                <?= $user['role'] === 'seller' ? '🏪 ผู้ขาย' : '👤 ผู้ซื้อ' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            <?php if ($user['role'] === 'seller'): ?>
                            📦 <?= $user['product_count'] ?> สินค้า
                            <?php else: ?>
                            🛒 <?= $user['order_count'] ?> คำสั่งซื้อ
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="badge <?= $user['is_active'] ? 'badge-approved' : 'badge-rejected' ?>">
                                <?= $user['is_active'] ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center space-x-2">
                                <?php if ($user['is_active']): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" name="action" value="deactivate" 
                                            class="p-2 text-gray-500 hover:text-orange-600" title="ปิดใช้งาน">🚫</button>
                                </form>
                                <?php else: ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" name="action" value="activate" 
                                            class="p-2 text-gray-500 hover:text-green-600" title="เปิดใช้งาน">✅</button>
                                </form>
                                <?php endif; ?>
                                
                                <form method="POST" class="inline">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button type="submit" name="action" value="delete" 
                                            onclick="return confirm('ต้องการลบผู้ใช้นี้?')"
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
        <span class="text-6xl block mb-4">👥</span>
        <h2 class="text-xl font-bold text-gray-900 mb-2">ไม่พบผู้ใช้</h2>
        <p class="text-gray-500">ไม่มีผู้ใช้ที่ตรงตามเงื่อนไขที่เลือก</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
