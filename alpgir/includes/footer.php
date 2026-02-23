<?php
$footer_categories = $db->query("SELECT * FROM categories WHERE status = 'active' ORDER BY sort_order LIMIT 6")->fetchAll();
?>
    </main>
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <div class="footer-logo">
                        <i class="fas fa-mountain"></i>
                        <span><?php echo $settings['site_name'] ?? 'آلپ‌گیر'; ?></span>
                    </div>
                    <p><?php echo $settings['site_description'] ?? 'تجهیز کوهنوردان از مبتدی تا پیشرفته'; ?></p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-telegram"></i></a>
                        <a href="#"><i class="fab fa-whatsapp"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>دسترسی سریع</h4>
                    <ul>
                        <li><a href="<?php echo BASE_URL; ?>/index.php">صفحه اصلی</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/shop.php">فروشگاه</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/blog.php">بلاگ</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/about.php">درباره ما</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/contact.php">تماس با ما</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>دسته‌بندی‌ها</h4>
                    <ul>
                        <?php foreach ($footer_categories as $cat): ?>
                        <li><a href="<?php echo BASE_URL; ?>/shop.php?category=<?php echo $cat['slug']; ?>"><?php echo $cat['name']; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>اطلاعات تماس</h4>
                    <ul>
                        <li><i class="fas fa-map-marker-alt"></i> <?php echo $settings['address'] ?? 'تهران، خیابان ولیعصر، پلاک ۱۲۳'; ?></li>
                        <li><i class="fas fa-phone"></i> <?php echo $settings['phone'] ?? '۰۲۱-۱۲۳۴۵۶۷۸'; ?></li>
                        <li><i class="fas fa-envelope"></i> <?php echo $settings['email'] ?? 'info@alpgir.com'; ?></li>
                        <li><i class="fas fa-clock"></i> شنبه تا پنجشنبه ۹ تا ۱۸</li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                &copy; <?php echo date('Y'); ?> <?php echo $settings['site_name'] ?? 'آلپ‌گیر'; ?> - تمامی حقوق محفوظ است.
            </div>
        </div>
    </footer>
    <div class="scroll-top"><i class="fas fa-chevron-up"></i></div>
    <script src="<?php echo JS_URL; ?>/main.js"></script>
    <script src="<?php echo JS_URL; ?>/validation.js"></script>
    <script src="<?php echo JS_URL; ?>/cart.js"></script>
</body>
</html>