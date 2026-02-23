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
           (SELECT GROUP_CONCAT(tag_id) FROM product_tags WHERE product_id = p.id) as tag_ids
    FROM products p
    WHERE p.id = ? AND p.status != 'deleted'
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

$categories = $db->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name")->fetchAll();
$brands = $db->query("SELECT * FROM brands WHERE status = 'active' ORDER BY name")->fetchAll();
$tags = $db->query("SELECT * FROM tags ORDER BY name")->fetchAll();
$product_tags = explode(',', $product['tag_ids'] ?? '');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $sku = $_POST['sku'] ?? '';
    $category_id = $_POST['category_id'] ?? null;
    $brand_id = $_POST['brand_id'] ?? null;
    $price = str_replace(',', '', $_POST['price'] ?? 0);
    $discount_price = $_POST['discount_price'] ? str_replace(',', '', $_POST['discount_price']) : null;
    $stock = $_POST['stock'] ?? 0;
    $low_stock_alert = $_POST['low_stock_alert'] ?? 5;
    $short_description = $_POST['short_description'] ?? '';
    $description = $_POST['description'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $featured = isset($_POST['featured']) ? 1 : 0;
    $meta_title = $_POST['meta_title'] ?? '';
    $meta_description = $_POST['meta_description'] ?? '';
    $meta_keywords = $_POST['meta_keywords'] ?? '';
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'نام محصول الزامی است';
    }
    
    if (empty($slug)) {
        $slug = createSlug($name);
    }
    
    if (empty($sku)) {
        $errors[] = 'کد محصول (SKU) الزامی است';
    }
    
    if (empty($price) || $price <= 0) {
        $errors[] = 'قیمت محصول باید بزرگتر از صفر باشد';
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            $stmt = $db->prepare("
                UPDATE products SET
                    category_id = :category_id,
                    brand_id = :brand_id,
                    name = :name,
                    slug = :slug,
                    sku = :sku,
                    price = :price,
                    discount_price = :discount_price,
                    stock = :stock,
                    low_stock_alert = :low_stock_alert,
                    short_description = :short_description,
                    description = :description,
                    status = :status,
                    featured = :featured,
                    meta_title = :meta_title,
                    meta_description = :meta_description,
                    meta_keywords = :meta_keywords,
                    updated_at = NOW()
                WHERE id = :id
            ");
            
            $stmt->execute([
                'id' => $id,
                'category_id' => $category_id,
                'brand_id' => $brand_id,
                'name' => $name,
                'slug' => $slug,
                'sku' => $sku,
                'price' => $price,
                'discount_price' => $discount_price,
                'stock' => $stock,
                'low_stock_alert' => $low_stock_alert,
                'short_description' => $short_description,
                'description' => $description,
                'status' => $status,
                'featured' => $featured,
                'meta_title' => $meta_title,
                'meta_description' => $meta_description,
                'meta_keywords' => $meta_keywords
            ]);
            
            $db->prepare("DELETE FROM product_tags WHERE product_id = ?")->execute([$id]);
            
            if (!empty($_POST['tags'])) {
                foreach ($_POST['tags'] as $tag_id) {
                    $tag_stmt = $db->prepare("INSERT INTO product_tags (product_id, tag_id) VALUES (?, ?)");
                    $tag_stmt->execute([$id, $tag_id]);
                }
            }
            
            $db->commit();
            
            logAdminAction('edit_product', 'ویرایش محصول', ['product_id' => $id, 'name' => $name]);
            
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'تغییرات با موفقیت ذخیره شد'];
            redirect(BASE_URL . '/admin/products/edit.php?id=' . $id);
            
        } catch (PDOException $e) {
            $db->rollBack();
            
            if ($e->errorInfo[1] == 1062) {
                if (strpos($e->errorInfo[2], 'sku')) {
                    $errors[] = 'کد محصول (SKU) تکراری است';
                } elseif (strpos($e->errorInfo[2], 'slug')) {
                    $errors[] = 'آدرس (slug) تکراری است';
                } else {
                    $errors[] = 'خطا در ذخیره اطلاعات';
                }
            } else {
                $errors[] = 'خطا در ذخیره اطلاعات: ' . $e->getMessage();
            }
        }
    }
    
    $error = implode('<br>', $errors);
    
    $product = array_merge($product, $_POST);
}

$flash = $_SESSION['flash_message'] ?? null;
unset($_SESSION['flash_message']);

logAdminAction('view_edit_product', 'مشاهده فرم ویرایش محصول', ['product_id' => $id]);
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h1 class="page-title">ویرایش محصول</h1>
            <p><?php echo htmlspecialchars($product['name']); ?> (<?php echo $product['sku']; ?>)</p>
        </div>
        <div style="display: flex; gap: 1rem;">
            <a href="<?php echo BASE_URL; ?>/admin/products/view.php?id=<?php echo $id; ?>" class="btn btn-outline btn-sm">
                <i class="fas fa-eye"></i> مشاهده
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="back-link">
                <i class="fas fa-arrow-right"></i> بازگشت
            </a>
        </div>
    </div>
    
    <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?>"><?php echo $flash['text']; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-info-circle"></i> اطلاعات پایه</h3>
            
            <div class="form-group">
                <label>نام محصول <span class="required">*</span></label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>آدرس (slug)</label>
                    <input type="text" name="slug" value="<?php echo htmlspecialchars($product['slug']); ?>">
                </div>
                
                <div class="form-group">
                    <label>کد محصول (SKU) <span class="required">*</span></label>
                    <input type="text" name="sku" value="<?php echo htmlspecialchars($product['sku']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>دسته‌بندی</label>
                    <select name="category_id">
                        <option value="">انتخاب کنید</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>برند</label>
                    <select name="brand_id">
                        <option value="">انتخاب کنید</option>
                        <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo $brand['id']; ?>" <?php echo $product['brand_id'] == $brand['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>توضیحات کوتاه</label>
                <textarea name="short_description" rows="3"><?php echo htmlspecialchars($product['short_description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>توضیحات کامل</label>
                <textarea name="description" rows="6" class="editor"><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-dollar-sign"></i> قیمت و موجودی</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>قیمت (تومان) <span class="required">*</span></label>
                    <input type="text" name="price" class="price-input" value="<?php echo number_format($product['price']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>قیمت با تخفیف</label>
                    <input type="text" name="discount_price" class="price-input" value="<?php echo $product['discount_price'] ? number_format($product['discount_price']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>موجودی</label>
                    <input type="number" name="stock" value="<?php echo $product['stock']; ?>" min="0">
                </div>
                
                <div class="form-group">
                    <label>حداقل موجودی هشدار</label>
                    <input type="number" name="low_stock_alert" value="<?php echo $product['low_stock_alert']; ?>" min="0">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-images"></i> تصاویر محصول</h3>
            
            <div class="image-upload-grid" id="imageGrid">
                <?php foreach ($images as $image): ?>
                <div class="image-preview" data-id="<?php echo $image['id']; ?>">
                    <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $image['image']; ?>" alt="">
                    <div class="remove-image" onclick="deleteImage(<?php echo $image['id']; ?>, this)">
                        <i class="fas fa-times"></i>
                    </div>
                    <?php if ($image['is_main']): ?>
                    <span class="main-badge">اصلی</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <div class="image-upload-box" onclick="document.getElementById('images').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>افزودن تصویر</span>
                </div>
            </div>
            
            <input type="file" name="images[]" id="images" multiple accept="image/*" style="display: none;" onchange="uploadImages(this)">
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-tags"></i> برچسب‌ها</h3>
            
            <div class="tags-input">
                <?php foreach ($tags as $tag): ?>
                <label class="tag-item">
                    <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>" 
                           <?php echo in_array($tag['id'], $product_tags) ? 'checked' : ''; ?>>
                    <?php echo htmlspecialchars($tag['name']); ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-cog"></i> تنظیمات پیشرفته</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>وضعیت</label>
                    <select name="status">
                        <option value="published" <?php echo $product['status'] == 'published' ? 'selected' : ''; ?>>منتشر شده</option>
                        <option value="draft" <?php echo $product['status'] == 'draft' ? 'selected' : ''; ?>>پیش‌نویس</option>
                        <option value="hidden" <?php echo $product['status'] == 'hidden' ? 'selected' : ''; ?>>مخفی</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>ویژه</label>
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" name="featured" value="1" <?php echo $product['featured'] ? 'checked' : ''; ?>>
                        نمایش در محصولات ویژه
                    </label>
                </div>
            </div>
            
            <div class="form-group">
                <label>عنوان SEO</label>
                <input type="text" name="meta_title" value="<?php echo htmlspecialchars($product['meta_title']); ?>">
            </div>
            
            <div class="form-group">
                <label>توضیحات SEO</label>
                <textarea name="meta_description" rows="3"><?php echo htmlspecialchars($product['meta_description']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>کلمات کلیدی SEO</label>
                <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($product['meta_keywords']); ?>">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn">
                <i class="fas fa-save"></i> ذخیره تغییرات
            </button>
            <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="btn btn-outline">
                <i class="fas fa-times"></i> انصراف
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/products/delete.php?id=<?php echo $id; ?>" class="btn btn-danger" onclick="return confirmDelete()">
                <i class="fas fa-trash"></i> حذف محصول
            </a>
        </div>
    </form>
</div>

<script>
function confirmDelete() {
    return confirm('آیا از حذف این محصول اطمینان دارید؟');
}

function uploadImages(input) {
    const formData = new FormData();
    formData.append('product_id', <?php echo $id; ?>);
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    
    for (let i = 0; i < input.files.length; i++) {
        formData.append('images[]', input.files[i]);
    }
    
    fetch('<?php echo BASE_URL; ?>/admin/ajax/upload-product-images.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'خطا در آپلود تصاویر');
        }
    });
}

function deleteImage(imageId, element) {
    if (!confirm('آیا از حذف این تصویر اطمینان دارید؟')) return;
    
    const formData = new FormData();
    formData.append('image_id', imageId);
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    
    fetch('<?php echo BASE_URL; ?>/admin/ajax/delete-image.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            element.closest('.image-preview').remove();
        } else {
            alert(data.message || 'خطا در حذف تصویر');
        }
    });
}

document.querySelectorAll('.price-input').forEach(input => {
    input.addEventListener('input', function(e) {
        let value = this.value.replace(/[^\d]/g, '');
        if (value) {
            this.value = new Intl.NumberFormat('fa-IR').format(value);
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>