<?php
// Load database and functions first (no output)
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if already logged in - BEFORE any output
if (isLoggedIn()) {
    redirect(SITE_URL . '/');
}

$error = '';
$role = $_GET['role'] ?? 'buyer';
if (!in_array($role, ['buyer', 'seller'])) {
    $role = 'buyer';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'buyer';
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($fullName)) {
        $error = 'กรุณากรอกข้อมูลให้ครบ';
    } elseif (strlen($username) < 3) {
        $error = 'ชื่อผู้ใช้ต้องมีอย่างน้อย 3 ตัวอักษร';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif ($password !== $confirmPassword) {
        $error = 'รหัสผ่านไม่ตรงกัน';
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'ชื่อผู้ใช้นี้ถูกใช้แล้ว';
        } else {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'อีเมลนี้ถูกใช้แล้ว';
            } else {
                // Create user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hashedPassword, $fullName, $phone, $role]);
                
                $userId = $pdo->lastInsertId();
                
                // Auto login
                $_SESSION['user_id'] = $userId;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $role;
                
                setFlash('success', 'สมัครสมาชิกสำเร็จ ยินดีต้อนรับ ' . $fullName);
                
                if ($role === 'seller') {
                    redirect(SITE_URL . '/seller/dashboard.php');
                } else {
                    redirect(SITE_URL . '/');
                }
            }
        }
    }
}

// Now include header (outputs HTML)
$pageTitle = 'สมัครสมาชิก';
require_once '../includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center py-12 px-4">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-primary-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <span class="text-3xl"><?= $role === 'seller' ? '🏪' : '👤' ?></span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">สมัครสมาชิก</h1>
                <p class="text-gray-500 mt-2">
                    <?= $role === 'seller' ? 'สมัครเป็นผู้ขาย เปิดร้านค้าของคุณ' : 'สร้างบัญชีใหม่เพื่อเริ่มช้อปปิ้ง' ?>
                </p>
            </div>
            
            <!-- Role Selector -->
            <div class="flex rounded-xl bg-gray-100 p-1 mb-6">
                <a href="?role=buyer" 
                   class="flex-1 py-2 text-center rounded-lg font-medium transition <?= $role === 'buyer' ? 'bg-white shadow text-primary-600' : 'text-gray-600 hover:text-gray-800' ?>">
                    👤 ผู้ซื้อ
                </a>
                <a href="?role=seller" 
                   class="flex-1 py-2 text-center rounded-lg font-medium transition <?= $role === 'seller' ? 'bg-white shadow text-primary-600' : 'text-gray-600 hover:text-gray-800' ?>">
                    🏪 ผู้ขาย
                </a>
            </div>
            
            <!-- Error Message -->
            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?= sanitize($error) ?>
            </div>
            <?php endif; ?>
            
            <!-- Register Form -->
            <form method="POST" class="space-y-5">
                <input type="hidden" name="role" value="<?= $role ?>">
                
                <div>
                    <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <?= $role === 'seller' ? 'ชื่อร้านค้า' : 'ชื่อ-นามสกุล' ?> *
                    </label>
                    <input type="text" id="full_name" name="full_name" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="<?= $role === 'seller' ? 'ร้านขายดี' : 'สมชาย ใจดี' ?>"
                           value="<?= isset($_POST['full_name']) ? sanitize($_POST['full_name']) : '' ?>">
                </div>
                
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">ชื่อผู้ใช้ *</label>
                    <input type="text" id="username" name="username" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="username"
                           value="<?= isset($_POST['username']) ? sanitize($_POST['username']) : '' ?>">
                </div>
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">อีเมล *</label>
                    <input type="email" id="email" name="email" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="email@example.com"
                           value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
                </div>
                
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">เบอร์โทรศัพท์</label>
                    <input type="tel" id="phone" name="phone"
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="0812345678"
                           value="<?= isset($_POST['phone']) ? sanitize($_POST['phone']) : '' ?>">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">รหัสผ่าน *</label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="อย่างน้อย 6 ตัวอักษร">
                </div>
                
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">ยืนยันรหัสผ่าน *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="ยืนยันรหัสผ่าน">
                </div>
                
                <div class="flex items-start">
                    <input type="checkbox" id="agree" required class="w-4 h-4 mt-1 text-primary-600 border-gray-300 rounded focus:ring-primary-500">
                    <label for="agree" class="ml-2 text-sm text-gray-600">
                        ฉันยอมรับ <a href="#" class="text-primary-600 hover:underline">ข้อกำหนดการใช้งาน</a> และ <a href="#" class="text-primary-600 hover:underline">นโยบายความเป็นส่วนตัว</a>
                    </label>
                </div>
                
                <button type="submit" class="w-full btn-primary py-3 text-white rounded-xl font-semibold">
                    สมัครสมาชิก
                </button>
            </form>
            
            <!-- Login Link -->
            <div class="text-center mt-6">
                <p class="text-gray-600">
                    มีบัญชีอยู่แล้ว? 
                    <a href="login.php" class="text-primary-600 hover:text-primary-700 font-semibold">เข้าสู่ระบบ</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
