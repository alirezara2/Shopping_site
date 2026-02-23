<?php
// index.php - صفحه اصلی فروشگاه
require_once 'includes/header.php';

// دریافت اسلایدشو
$slides = $db->query("SELECT * FROM slideshows WHERE status = 'active' ORDER BY sort_order")->fetchAll();

// دریافت محصولات ویژه (featured)
$featured_products = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'published' AND p.featured = 1
    ORDER BY p.created_at DESC
    LIMIT 8
");
$featured_products->execute();
$featured_products = $featured_products->fetchAll();

// دریافت پرفروش‌ترین محصولات
$best_sellers = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'published'
    ORDER BY p.sold_count DESC
    LIMIT 8
");
$best_sellers->execute();
$best_sellers = $best_sellers->fetchAll();

// دریافت جدیدترین محصولات
$new_products = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'published'
    ORDER BY p.created_at DESC
    LIMIT 8
");
$new_products->execute();
$new_products = $new_products->fetchAll();

// دریافت دسته‌بندی‌های اصلی
$main_categories = $db->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM products WHERE category_id = c.id AND status = 'published') as product_count
    FROM categories c
    WHERE c.parent_id IS NULL AND c.status = 'active'
    ORDER BY c.sort_order
    LIMIT 6
")->fetchAll();

// دریافت آخرین مقالات
$latest_posts = $db->prepare("
    SELECT * FROM blog_posts 
    WHERE status = 'published' 
    ORDER BY published_at DESC 
    LIMIT 3
");
$latest_posts->execute();
$latest_posts = $latest_posts->fetchAll();

// دریافت برندها
$brands = $db->query("SELECT * FROM brands WHERE status = 'active' ORDER BY name LIMIT 12")->fetchAll();
?>

<!-- اسلایدشو -->
<?php if (!empty($slides)): ?>
<section class="hero">
    <div class="slideshow-container">
        <?php foreach ($slides as $index => $slide): ?>
        <div class="slide <?php echo $index == 0 ? 'active' : ''; ?>">
            <img src="/alpgir/assets/images/slides/<?php echo htmlspecialchars($slide['image']); ?>" alt="<?php echo htmlspecialchars($slide['title']); ?>">
            <div class="slide-content">
                <h2><?php echo htmlspecialchars($slide['title']); ?></h2>
                <p><?php echo htmlspecialchars($slide['description']); ?></p>
                <?php if (!empty($slide['link'])): ?>
                <a href="<?php echo htmlspecialchars($slide['link']); ?>" class="btn">
                    <?php echo htmlspecialchars($slide['button_text'] ?? 'مشاهده بیشتر'); ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="slideshow-controls">
            <span class="prev"><i class="fas fa-chevron-right"></i></span>
            <span class="next"><i class="fas fa-chevron-left"></i></span>
        </div>
        
        <div class="slideshow-dots">
            <?php foreach ($slides as $index => $slide): ?>
            <span class="dot <?php echo $index == 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- دسته‌بندی‌ها -->
<section class="categories-section">
    <div class="container">
        <h2 class="section-title">دسته‌بندی محصولات</h2>
        <div class="categories-grid">
            <?php foreach ($main_categories as $category): ?>
            <a href="/alpgir/shop.php?category=<?php echo $category['slug']; ?>" class="category-card">
                <div class="category-icon">
                    <i class="fas fa-<?php 
                        echo $category['slug'] == 'backpacks' ? 'bag-shopping' : 
                            ($category['slug'] == 'footwear' ? 'shoe-prints' : 
                            ($category['slug'] == 'clothing' ? 'vest' : 'mountain')); 
                    ?>"></i>
                </div>
                <h3><?php echo htmlspecialchars($category['name']); ?></h3>
                <p><?php echo $category['product_count']; ?> محصول</p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- محصولات ویژه -->
<section class="products-section featured">
    <div class="container">
        <h2 class="section-title">محصولات ویژه</h2>
        <div class="products-grid">
            <?php foreach ($featured_products as $product): ?>
            <div class="product-card">
                <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                <span class="product-badge">تخفیف</span>
                <?php endif; ?>
                
                <div class="product-image">
                    <a href="/alpgir/product.php?id=<?php echo $product['id']; ?>">
                        <img src="/alpgir/assets/images/products/<?php echo $product['main_image'] ?? 'default-product.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </a>
                </div>
                
                <div class="product-detail">
                    <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    <h3 class="product-title">
                        <a href="/alpgir/product.php?id=<?php echo $product['id']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </a>
                    </h3>
                    
                    <div class="product-price">
                        <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                        <span class="old-price"><?php echo number_format($product['price']); ?> تومان</span>
                        <span class="new-price"><?php echo number_format($product['discount_price']); ?> تومان</span>
                        <?php else: ?>
                        <span><?php echo number_format($product['price']); ?> تومان</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-actions">
                        <button class="btn btn-sm add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-cart-plus"></i> افزودن
                        </button>
                        <button class="btn btn-sm btn-outline add-to-wishlist" data-product-id="<?php echo $product['id']; ?>">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- پرفروش‌ترین محصولات -->
<section class="products-section bestsellers">
    <div class="container">
        <h2 class="section-title">پرفروش‌ترین محصولات</h2>
        <div class="products-grid">
            <?php foreach ($best_sellers as $product): ?>
            <div class="product-card">
                <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                <span class="product-badge">تخفیف</span>
                <?php endif; ?>
                
                <div class="product-image">
                    <a href="/alpgir/product.php?id=<?php echo $product['id']; ?>">
                        <img src="/alpgir/assets/images/products/<?php echo $product['main_image'] ?? 'default-product.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </a>
                </div>
                
                <div class="product-detail">
                    <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    <h3 class="product-title">
                        <a href="/alpgir/product.php?id=<?php echo $product['id']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </a>
                    </h3>
                    
                    <div class="product-price">
                        <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                        <span class="old-price"><?php echo number_format($product['price']); ?> تومان</span>
                        <span class="new-price"><?php echo number_format($product['discount_price']); ?> تومان</span>
                        <?php else: ?>
                        <span><?php echo number_format($product['price']); ?> تومان</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-actions">
                        <button class="btn btn-sm add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-cart-plus"></i> افزودن
                        </button>
                        <button class="btn btn-sm btn-outline add-to-wishlist" data-product-id="<?php echo $product['id']; ?>">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- جدیدترین محصولات -->
<section class="products-section new-products">
    <div class="container">
        <h2 class="section-title">جدیدترین محصولات</h2>
        <div class="products-grid">
            <?php foreach ($new_products as $product): ?>
            <div class="product-card">
                <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                <span class="product-badge">تخفیف</span>
                <?php endif; ?>
                
                <div class="product-image">
                    <a href="/alpgir/product.php?id=<?php echo $product['id']; ?>">
                        <img src="/alpgir/assets/images/products/<?php echo $product['main_image'] ?? 'default-product.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </a>
                </div>
                
                <div class="product-detail">
                    <span class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></span>
                    <h3 class="product-title">
                        <a href="/alpgir/product.php?id=<?php echo $product['id']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </a>
                    </h3>
                    
                    <div class="product-price">
                        <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                        <span class="old-price"><?php echo number_format($product['price']); ?> تومان</span>
                        <span class="new-price"><?php echo number_format($product['discount_price']); ?> تومان</span>
                        <?php else: ?>
                        <span><?php echo number_format($product['price']); ?> تومان</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-actions">
                        <button class="btn btn-sm add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-cart-plus"></i> افزودن
                        </button>
                        <button class="btn btn-sm btn-outline add-to-wishlist" data-product-id="<?php echo $product['id']; ?>">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- برندها -->
<section class="brands-section">
    <div class="container">
        <h2 class="section-title">برندهای معتبر</h2>
        <div class="brands-grid">
            <?php foreach ($brands as $brand): ?>
            <a href="/alpgir/shop.php?brand=<?php echo $brand['slug']; ?>" class="brand-item">
                <?php if (!empty($brand['logo'])): ?>
                <img src="/alpgir/assets/images/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                     alt="<?php echo htmlspecialchars($brand['name']); ?>">
                <?php else: ?>
                <div class="brand-name"><?php echo htmlspecialchars($brand['name']); ?></div>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- آخرین مقالات -->
<?php if (!empty($latest_posts)): ?>
<section class="blog-section">
    <div class="container">
        <h2 class="section-title">آخرین مقالات</h2>
        <div class="blog-grid">
            <?php foreach ($latest_posts as $post): ?>
            <article class="blog-card">
                <div class="blog-image">
                    <a href="/alpgir/blog-post.php?id=<?php echo $post['id']; ?>">
                        <img src="/alpgir/assets/images/blog/<?php echo $post['image'] ?? 'default-blog.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($post['title']); ?>">
                    </a>
                </div>
                
                <div class="blog-content">
                    <div class="blog-meta">
                        <span><i class="far fa-calendar-alt"></i> 
                            <?php echo jdate('Y/m/d', strtotime($post['published_at'])); ?>
                        </span>
                        <span><i class="far fa-user"></i> 
                            <?php echo htmlspecialchars($post['author'] ?? 'ادمین'); ?>
                        </span>
                    </div>
                    
                    <h3 class="blog-title">
                        <a href="/alpgir/blog-post.php?id=<?php echo $post['id']; ?>">
                            <?php echo htmlspecialchars($post['title']); ?>
                        </a>
                    </h3>
                    
                    <p class="blog-excerpt"><?php echo htmlspecialchars(substr($post['excerpt'], 0, 150)) . '...'; ?></p>
                    
                    <a href="/alpgir/blog-post.php?id=<?php echo $post['id']; ?>" class="read-more">
                        ادامه مطلب <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- عضویت در خبرنامه -->
<section class="newsletter-section">
    <div class="container">
        <div class="newsletter-content">
            <h2>عضویت در خبرنامه</h2>
            <p>برای دریافت آخرین تخفیف‌ها و اخبار، در خبرنامه ما عضو شوید.</p>
            
            <form action="/alpgir/newsletter-subscribe.php" method="POST" class="newsletter-form">
                <input type="email" name="email" placeholder="آدرس ایمیل خود را وارد کنید" required>
                <button type="submit" class="btn">عضویت</button>
            </form>
            
            <p class="newsletter-note">
                <i class="fas fa-shield-alt"></i>
                ایمیل شما نزد ما محفوظ است و بدون اجازه شما منتشر نخواهد شد.
            </p>
        </div>
    </div>
</section>

<!-- ویژگی‌ها / مزایا -->
<section class="features-section">
    <div class="container">
        <div class="features-grid">
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-medal"></i>
                </div>
                <h3>برندهای معتبر</h3>
                <p>ارائه محصولات از بهترین برندهای دنیا</p>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h3>ارسال سریع</h3>
                <p>تحویل در کمترین زمان ممکن</p>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3>پشتیبانی ۲۴/۷</h3>
                <p>پاسخگویی به سوالات شما در هر زمان</p>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-rotate-left"></i>
                </div>
                <h3>ضمانت بازگشت</h3>
                <p>۷ روز ضمانت بازگشت کالا</p>
            </div>
        </div>
    </div>
</section>

<?php
// اضافه کردن اسکریپت مخصوص صفحه اصلی
$extra_js = '
<script>
// اسلایدشو
let currentSlide = 0;
const slides = document.querySelectorAll(".slide");
const dots = document.querySelectorAll(".dot");

function showSlide(index) {
    slides.forEach(slide => slide.classList.remove("active"));
    dots.forEach(dot => dot.classList.remove("active"));
    
    if (index >= slides.length) currentSlide = 0;
    if (index < 0) currentSlide = slides.length - 1;
    
    slides[currentSlide].classList.add("active");
    dots[currentSlide].classList.add("active");
}

document.querySelector(".next")?.addEventListener("click", () => {
    currentSlide++;
    showSlide(currentSlide);
});

document.querySelector(".prev")?.addEventListener("click", () => {
    currentSlide--;
    showSlide(currentSlide);
});

dots.forEach((dot, index) => {
    dot.addEventListener("click", () => {
        currentSlide = index;
        showSlide(currentSlide);
    });
});

// اسلایدشو خودکار
setInterval(() => {
    currentSlide++;
    showSlide(currentSlide);
}, 5000);
</script>
';

require_once 'includes/footer.php';
?>