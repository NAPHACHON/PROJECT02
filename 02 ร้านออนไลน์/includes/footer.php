    </main>
    
    <!-- Footer -->
    <footer class="bg-gray-900 text-white mt-16">
        <div class="max-w-7xl mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- About -->
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-br from-primary-500 to-primary-700 rounded-xl flex items-center justify-center">
                            <span class="text-white text-xl">🛒</span>
                        </div>
                        <span class="text-xl font-bold"><?= SITE_NAME ?></span>
                    </div>
                    <p class="text-gray-400 text-sm">
                        แพลตฟอร์มซื้อขายออนไลน์ที่ปลอดภัย สะดวก และรวดเร็ว
                    </p>
                </div>
                
                <!-- Quick Links -->
                <div>
                    <h4 class="font-semibold mb-4">ลิงก์ด่วน</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="<?= SITE_URL ?>/" class="hover:text-white transition">หน้าแรก</a></li>
                        <li><a href="<?= SITE_URL ?>/products.php" class="hover:text-white transition">สินค้าทั้งหมด</a></li>
                        <li><a href="<?= SITE_URL ?>/auth/register.php?role=seller" class="hover:text-white transition">เปิดร้านค้า</a></li>
                    </ul>
                </div>
                
                <!-- Customer Service -->
                <div>
                    <h4 class="font-semibold mb-4">บริการลูกค้า</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li><a href="#" class="hover:text-white transition">วิธีการสั่งซื้อ</a></li>
                        <li><a href="#" class="hover:text-white transition">การชำระเงิน</a></li>
                        <li><a href="#" class="hover:text-white transition">การจัดส่ง</a></li>
                        <li><a href="#" class="hover:text-white transition">นโยบายคืนสินค้า</a></li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div>
                    <h4 class="font-semibold mb-4">ติดต่อเรา</h4>
                    <ul class="space-y-2 text-gray-400 text-sm">
                        <li class="flex items-center space-x-2">
                            <span>📧</span>
                            <span>support@marketplace.com</span>
                        </li>
                        <li class="flex items-center space-x-2">
                            <span>📞</span>
                            <span>02-xxx-xxxx</span>
                        </li>
                        <li class="flex items-center space-x-2">
                            <span>🕐</span>
                            <span>จ-ศ 9:00 - 18:00</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-500 text-sm">
                <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="<?= SITE_URL ?>/script.js"></script>
</body>
</html>
