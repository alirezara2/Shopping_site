<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    setFlashMessage('error', 'شناسه محصول نامعتبر است');
    redirect(BASE_URL . '/admin/products/index.php');
}

$stmt = $db->prepare("
    SELECT p.*, 
           c.name as category_name,
           b.name as brand_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    setFlashMessage('error', 'محصول مورد نظر یافت نشد');
    redirect(BASE_URL . '/admin/products/index.php');
}

$images = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_main DESC, sort_order");
$images->execute([$id]);
$images = $images->fetchAll();

$attributes = $db->prepare("SELECT * FROM product_attributes WHERE product_id = ? ORDER BY sort_order");
$attributes->execute([$id]);
$attributes = $attributes->fetchAll();

$variants = $db->prepare("SELECT * FROM product_variants WHERE product_id = ?");
$variants->execute([$id]);
$variants = $variants->fetchAll();

$tags = $db->prepare("
    SELECT t.* FROM tags t
    JOIN product_tags pt ON t.id = pt.tag_id
    WHERE pt.product_id = ?
");
$tags->execute([$id]);
$tags = $tags->fetchAll();

$comments = $db->prepare("
    SELECT c.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
    FROM comments c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.product_id = ?
    ORDER BY c.created_at DESC
");
$comments->execute([$id]);
$comments = $comments->fetchAll();

logAdminAction('view_product', 'مشاهده جزئیات محصول', ['product_id' => $id, 'name' => $product['name']]);
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h1 class="page-title"><?php echo htmlspecialchars($product['name']); ?></h1>
            <p>کد محصول: <?php echo $product['sku']; ?></p>
        </div>
        <div style="display: flex; gap: 1rem;">
            <a href="<?php echo BASE_URL; ?>/admin/products/edit.php?id=<?php echo $id; ?>" class="btn">
                <i class="fas fa-edit"></i> ویرایش
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="back-link">
                <i class="fas fa-arrow-right"></i> بازگشت
            </a>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 300px 1fr; gap: 2rem;">
        <div>
            <?php if ($images): ?>
            <div style="margin-bottom: 1rem;">
                <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $images[0]['image']; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     style="width: 100%; border-radius: 16px;">
            </div>
            
            <?php if (count($images) > 1): ?>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem;">
                <?php foreach (array_slice($images, 1) as $image): ?>
                <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $image['image']; ?>" 
                     alt="" 
                     style="width: 100%; border-radius: 8px; cursor: pointer;"
                     onclick="this.parentNode.parentNode.previousElementSibling.src = this.src">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php else: ?>
            <div style="background: #f1f5f9; height: 300px; border-radius: 16px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-image" style="font-size: 3rem; color: #94a3b8;"></i>
            </div>
            <?php endif; ?>
        </div>
        
        <div>
            <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.2rem;">اطلاعات محصول</h3>
                    <?php echo getStatusBadge($product['status']); ?>
                </div>
                
                <table style="width: 100%;">
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;">دسته‌بندی:</td>
                        <td style="padding: 0.5rem 0;"><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;">برند:</td>
                        <td style="padding: 0.5rem 0;"><?php echo htmlspecialchars($product['brand_name'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;">قیمت:</td>
                        <td style="padding: 0.5rem 0;">
                            <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                            <span style="color: #ef4444; font-weight: 700;"><?php echo formatPrice($product['discount_price']); ?></span>
                            <br>
                            <small style="text-decoration: line-through; color: #94a3b8;"><?php echo formatPrice($product['price']); ?></small>
                            <?php else: ?>
                            <span style="font-weight: 700;"><?php echo formatPrice($product['price']); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;">موجودی:</td>
                        <td style="padding: 0.5rem 0;">
                            <?php if ($product['stock'] <= $product['low_stock_alert']): ?>
                            <span class="status-badge status-rejected"><?php echo $product['stock']; ?> عدد</span>
                            <?php else: ?>
                            <span class="status-badge status-active"><?php echo $product['stock']; ?> عدد</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;">تاریخ ایجاد:</td>
                        <td style="padding: 0.5rem 0;"><?php echo toJalali($product['created_at'], 'Y/m/d H:i'); ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;">آخرین ویرایش:</td>
                        <td style="padding: 0.5rem 0;"><?php echo toJalali($product['updated_at'], 'Y/m/d H:i'); ?></td>
                    </tr>
                </table>
            </div>
            
            <?php if ($product['short_description']): ?>
            <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.2rem; margin-bottom: 1rem;">توضیحات کوتاه</h3>
                <p><?php echo nl2br(htmlspecialchars($product['short_description'])); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if ($product['description']): ?>
            <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.2rem; margin-bottom: 1rem;">توضیحات کامل</h3>
                <div><?php echo nl2br(htmlspecialchars($product['description'])); ?></div>
            </div>
            <?php endif; ?>
            
            <?php if ($attributes): ?>
            <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.2rem; margin-bottom: 1rem;">ویژگی‌ها</h3>
                <table style="width: 100%;">
                    <?php foreach ($attributes as $attr): ?>
                    <tr>
                        <td style="padding: 0.5rem 0; color: #64748b;"><?php echo htmlspecialchars($attr['attribute_name']); ?>:</td>
                        <td style="padding: 0.5rem 0;"><?php echo htmlspecialchars($attr['attribute_value']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php endif; ?>
            
            <?php if ($variants): ?>
            <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.2rem; margin-bottom: 1rem;">تنوعات محصول</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>رنگ</th>
                                <th>سایز</th>
                                <th>قیمت</th>
                                <th>موجودی</th>
                                <th>SKU</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($variants as $variant): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($variant['color'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($variant['size'] ?? '-'); ?></td>
                                <td><?php echo formatPrice($variant['price']); ?></td>
                                <td><?php echo $variant['stock']; ?></td>
                                <td><?php echo $variant['sku']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($tags): ?>
            <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.2rem; margin-bottom: 1rem;">برچسب‌ها</h3>
                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                    <?php foreach ($tags as $tag): ?>
                    <span style="background: #e67e22; color: #fff; padding: 0.3rem 1rem; border-radius: 30px;">
                        <?php echo htmlspecialchars($tag['name']); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="margin-top: 2rem;">
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-comments"></i> نظرات (<?php echo count($comments); ?>)</h3>
            </div>
            
            <?php if ($comments): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>کاربر</th>
                            <th>نظر</th>
                            <th>امتیاز</th>
                            <th>تاریخ</th>
                            <th>وضعیت</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $comment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($comment['user_name'] ?? 'مهمان'); ?></td>
                            <td><?php echo htmlspecialchars(substr($comment['comment'], 0, 50)) . '...'; ?></td>
                            <td><?php echo str_repeat('★', $comment['rating']) . str_repeat('☆', 5 - $comment['rating']); ?></td>
                            <td><?php echo toJalali($comment['created_at'], 'Y/m/d'); ?></td>
                            <td><?php echo getStatusBadge($comment['status']); ?></td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/admin/comments/view.php?id=<?php echo $comment['id']; ?>" class="action-btn view">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-center" style="padding: 2rem; color: #64748b;">هنوز نظری برای این محصول ثبت نشده است</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>