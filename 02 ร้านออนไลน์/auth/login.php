<?php
// Load database and functions first (no output)
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if already logged in - BEFORE any output
if (isLoggedIn()) {
    redirect(SITE_URL . '/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกข้อมูลให้ครบ';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            
            setFlash('success', 'เข้าสู่ระบบสำเร็จ ยินดีต้อนรับ ' . $user['full_name']);
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                redirect(SITE_URL . '/admin/');
            } elseif ($user['role'] === 'seller') {
                redirect(SITE_URL . '/seller/dashboard.php');
            } else {
                redirect(SITE_URL . '/');
            }
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}

// Now include header (outputs HTML)
$pageTitle = 'เข้าสู่ระบบ';
require_once '../includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-primary-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <span class="text-3xl">🔐</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">เข้าสู่ระบบ</h1>
                <p class="text-gray-500 mt-2">ยินดีต้อนรับกลับมา!</p>
            </div>
            
            <!-- Error Message -->
            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?= sanitize($error) ?>
            </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" class="space-y-6">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">ชื่อผู้ใช้ หรือ อีเมล</label>
                    <input type="text" id="username" name="username" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="username หรือ email@example.com"
                           value="<?= isset($_POST['username']) ? sanitize($_POST['username']) : '' ?>">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">รหัสผ่าน</label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="••••••••">
                </div>
                
                <div class="flex items-center justify-between">
                    <label class="flex items-center">
                        <input type="checkbox" class="w-4 h-4 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
                        <span class="ml-2 text-sm text-gray-600">จดจำฉัน</span>
                    </label>
                    <a href="#" class="text-sm text-primary-600 hover:text-primary-700">ลืมรหัสผ่าน?</a>
                </div>
                
                <button type="submit" class="w-full btn-primary py-3 text-white rounded-xl font-semibold">
                    เข้าสู่ระบบ
                </button>
            </form>
            
            <!-- Divider -->
            <div class="flex items-center my-6">
                <div class="flex-1 border-t border-gray-300"></div>
                <span class="px-4 text-sm text-gray-500">หรือ</span>
                <div class="flex-1 border-t border-gray-300"></div>
            </div>
            
            <!-- Register Link -->
            <div class="text-center">
                <p class="text-gray-600">
                    ยังไม่มีบัญชี? 
                    <a href="register.php" class="text-primary-600 hover:text-primary-700 font-semibold">สมัครสมาชิก</a>
                </p>
            </div>
        </div>
        
        <!-- Demo Accounts -->
        <div class="mt-6 bg-blue-50 rounded-xl p-4">
            <h3 class="font-medium text-blue-800 mb-2">🔑 บัญชีทดสอบ</h3>
            <ul class="text-sm text-blue-600 space-y-1">
                <li>🛡️ Admin: <code>admin</code> / <code>password</code></li>
                <li>🏪 Seller: <code>seller1</code> / <code>password</code></li>
                <li class="text-blue-400 text-xs mt-2">* สมัครสมาชิกใหม่เพื่อเป็น Buyer</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
