<?php
$current_category = $_GET['category'] ?? '';
$current_brand = $_GET['brand'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';

$categories_list = $db->query("
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.status = 'published'
    WHERE c.status = 'active'
    GROUP BY c.id
    ORDER BY c.sort_order
")->fetchAll();

$brands_list = $db->query("
    SELECT b.*, COUNT(p.id) as product_count 
    FROM brands b 
    LEFT JOIN products p ON b.id = p.brand_id AND p.status = 'published'
    WHERE b.status = 'active'
    GROUP BY b.id
    ORDER BY b.name
")->fetchAll();

$tags_list = $db->query("SELECT * FROM tags ORDER BY name LIMIT 15")->fetchAll();
?>
<aside class="sidebar">
    <div class="sidebar-widget">
        <h3 class="widget-title"><i class="fas fa-search"></i> جستجو</h3>
        <form action="<?php echo BASE_URL; ?>/shop.php" method="GET" class="sidebar-search">
            <input type="text" name="q" placeholder="نام محصول..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>

    <div class="sidebar-widget">
        <h3 class="widget-title"><i class="fas fa-list"></i> دسته‌بندی‌ها</h3>
        <ul class="category-list">
            <?php foreach ($categories_list as $category): ?>
            <li>
                <a href="<?php echo BASE_URL; ?>/shop.php?category=<?php echo $category['slug']; ?>" 
                   class="<?php echo $current_category == $category['slug'] ? 'active' : ''; ?>">
                    <?php echo $category['name']; ?>
                    <span class="count"><?php echo $category['product_count']; ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="sidebar-widget">
        <h3 class="widget-title"><i class="fas fa-tag"></i> برندها</h3>
        <ul class="brand-list">
            <?php foreach ($brands_list as $brand): ?>
            <li>
                <a href="<?php echo BASE_URL; ?>/shop.php?brand=<?php echo $brand['slug']; ?>" 
                   class="<?php echo $current_brand == $brand['slug'] ? 'active' : ''; ?>">
                    <?php echo $brand['name']; ?>
                    <span class="count"><?php echo $brand['product_count']; ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="sidebar-widget">
        <h3 class="widget-title"><i class="fas fa-filter"></i> فیلتر قیمت</h3>
        <form action="<?php echo BASE_URL; ?>/shop.php" method="GET" class="price-filter">
            <div class="price-inputs">
                <input type="text" name="min_price" placeholder="حداقل" value="<?php echo $min_price; ?>">
                <span>تا</span>
                <input type="text" name="max_price" placeholder="حداکثر" value="<?php echo $max_price; ?>">
            </div>
            <button type="submit" class="btn btn-sm">اعمال فیلتر</button>
        </form>
    </div>

    <div class="sidebar-widget">
        <h3 class="widget-title"><i class="fas fa-fire"></i> پرفروش‌ترین‌ها</h3>
        <?php
        $bestsellers = $db->query("
            SELECT p.*, 
                   (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image 
            FROM products p 
            WHERE p.status = 'published' 
            ORDER BY p.sold_count DESC 
            LIMIT 5
        ")->fetchAll();
        ?>
        <div class="mini-products">
            <?php foreach ($bestsellers as $product): ?>
            <div class="mini-product">
                <a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $product['id']; ?>" class="mini-product-image">
                    <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $product['main_image'] ?? 'default.jpg'; ?>" 
                         alt="<?php echo $product['name']; ?>">
                </a>
                <div class="mini-product-info">
                    <h4><a href="<?php echo BASE_URL; ?>/product.php?id=<?php echo $product['id']; ?>"><?php echo truncate($product['name'], 30); ?></a></h4>
                    <span class="mini-product-price"><?php echo formatPrice($product['price']); ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="sidebar-widget">
        <h3 class="widget-title"><i class="fas fa-tags"></i> برچسب‌ها</h3>
        <div class="tags-cloud">
            <?php foreach ($tags_list as $tag): ?>
            <a href="<?php echo BASE_URL; ?>/shop.php?tag=<?php echo $tag['slug']; ?>" class="tag"><?php echo $tag['name']; ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</aside>