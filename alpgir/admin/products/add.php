<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$categories = $db->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name")->fetchAll();
$brands = $db->query("SELECT * FROM brands WHERE status = 'active' ORDER BY name")->fetchAll();
$tags = $db->query("SELECT * FROM tags ORDER BY name")->fetchAll();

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
                INSERT INTO products (
                    category_id, brand_id, name, slug, sku, price, discount_price,
                    stock, low_stock_alert, short_description, description,
                    status, featured, meta_title, meta_description, meta_keywords,
                    created_at
                ) VALUES (
                    :category_id, :brand_id, :name, :slug, :sku, :price, :discount_price,
                    :stock, :low_stock_alert, :short_description, :description,
                    :status, :featured, :meta_title, :meta_description, :meta_keywords,
                    NOW()
                )
            ");
            
            $stmt->execute([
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
            
            $product_id = $db->lastInsertId();
            
            if (!empty($_FILES['images']['name'][0])) {
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                        $file = [
                            'name' => $_FILES['images']['name'][$key],
                            'type' => $_FILES['images']['type'][$key],
                            'tmp_name' => $tmp_name,
                            'error' => $_FILES['images']['error'][$key],
                            'size' => $_FILES['images']['size'][$key]
                        ];
                        
                        $result = uploadProductImage($file, $product_id);
                        
                        if ($result['success']) {
                            $is_main = ($key === 0) ? 1 : 0;
                            
                            $img_stmt = $db->prepare("
                                INSERT INTO product_images (product_id, image, is_main, sort_order)
                                VALUES (?, ?, ?, ?)
                            ");
                            $img_stmt->execute([$product_id, $result['filename'], $is_main, $key]);
                        }
                    }
                }
            }
            
            if (!empty($_POST['tags'])) {
                foreach ($_POST['tags'] as $tag_id) {
                    $tag_stmt = $db->prepare("INSERT INTO product_tags (product_id, tag_id) VALUES (?, ?)");
                    $tag_stmt->execute([$product_id, $tag_id]);
                }
            }
            
            $db->commit();
            
            logAdminAction('add_product', 'افزودن محصول جدید', ['product_id' => $product_id, 'name' => $name]);
            
            $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'محصول با موفقیت ایجاد شد'];
            redirect(BASE_URL . '/admin/products/edit.php?id=' . $product_id);
            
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
}

logAdminAction('view_add_product', 'مشاهده فرم افزودن محصول');
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 class="page-title">افزودن محصول جدید</h1>
        <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="back-link">
            <i class="fas fa-arrow-right"></i> بازگشت به لیست محصولات
        </a>
    </div>
    
    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-info-circle"></i> اطلاعات پایه</h3>
            
            <div class="form-group">
                <label>نام محصول <span class="required">*</span></label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>آدرس (slug)</label>
                    <input type="text" name="slug" value="<?php echo htmlspecialchars($_POST['slug'] ?? ''); ?>" placeholder="مثال: kule-70-litri">
                    <div class="help-text">اگر خالی بماند، از نام محصول ساخته می‌شود</div>
                </div>
                
                <div class="form-group">
                    <label>کد محصول (SKU) <span class="required">*</span></label>
                    <input type="text" name="sku" value="<?php echo htmlspecialchars($_POST['sku'] ?? ''); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>دسته‌بندی</label>
                    <select name="category_id">
                        <option value="">انتخاب کنید</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ($_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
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
                        <option value="<?php echo $brand['id']; ?>" <?php echo ($_POST['brand_id'] ?? '') == $brand['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>توضیحات کوتاه</label>
                <textarea name="short_description" rows="3"><?php echo htmlspecialchars($_POST['short_description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>توضیحات کامل</label>
                <textarea name="description" rows="6" class="editor"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-dollar-sign"></i> قیمت و موجودی</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>قیمت (تومان) <span class="required">*</span></label>
                    <input type="text" name="price" class="price-input" value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>قیمت با تخفیف</label>
                    <input type="text" name="discount_price" class="price-input" value="<?php echo htmlspecialchars($_POST['discount_price'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>موجودی</label>
                    <input type="number" name="stock" value="<?php echo htmlspecialchars($_POST['stock'] ?? '0'); ?>" min="0">
                </div>
                
                <div class="form-group">
                    <label>حداقل موجودی هشدار</label>
                    <input type="number" name="low_stock_alert" value="<?php echo htmlspecialchars($_POST['low_stock_alert'] ?? '5'); ?>" min="0">
                </div>
            </div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-images"></i> تصاویر محصول</h3>
            
            <div class="image-upload-grid" id="imageGrid">
                <div class="image-upload-box" onclick="document.getElementById('images').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <span>آپلود تصویر</span>
                </div>
            </div>
            
            <input type="file" name="images[]" id="images" multiple accept="image/*" style="display: none;" onchange="previewImages(this)">
            <div class="help-text">حداکثر حجم ۲ مگابایت - فرمت‌های مجاز: jpg, jpeg, png, gif, webp</div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-tags"></i> برچسب‌ها</h3>
            
            <div class="tags-input">
                <?php foreach ($tags as $tag): ?>
                <label class="tag-item">
                    <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>" 
                           <?php echo in_array($tag['id'], $_POST['tags'] ?? []) ? 'checked' : ''; ?>>
                    <?php echo htmlspecialchars($tag['name']); ?>
                </label>
                <?php endforeach; ?>
            </div>
            
            <div class="form-group" style="margin-top: 1rem;">
                <label>افزودن برچسب جدید</label>
                <input type="text" id="newTag" placeholder="نام برچسب">
                <button type="button" class="btn btn-sm" onclick="addNewTag()" style="margin-top: 0.5rem;">افزودن</button>
            </div>
        </div>
        
        <div class="form-section">
            <h3 class="section-title"><i class="fas fa-cog"></i> تنظیمات پیشرفته</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>وضعیت</label>
                    <select name="status">
                        <option value="published" <?php echo ($_POST['status'] ?? '') == 'published' ? 'selected' : ''; ?>>منتشر شده</option>
                        <option value="draft" <?php echo ($_POST['status'] ?? 'draft') == 'draft' ? 'selected' : ''; ?>>پیش‌نویس</option>
                        <option value="hidden" <?php echo ($_POST['status'] ?? '') == 'hidden' ? 'selected' : ''; ?>>مخفی</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>ویژه</label>
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" name="featured" value="1" <?php echo !empty($_POST['featured']) ? 'checked' : ''; ?>>
                        نمایش در محصولات ویژه
                    </label>
                </div>
            </div>
            
            <div class="form-group">
                <label>عنوان SEO</label>
                <input type="text" name="meta_title" value="<?php echo htmlspecialchars($_POST['meta_title'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>توضیحات SEO</label>
                <textarea name="meta_description" rows="3"><?php echo htmlspecialchars($_POST['meta_description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label>کلمات کلیدی SEO</label>
                <input type="text" name="meta_keywords" value="<?php echo htmlspecialchars($_POST['meta_keywords'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn">
                <i class="fas fa-save"></i> ذخیره محصول
            </button>
            <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="btn btn-outline">
                <i class="fas fa-times"></i> انصراف
            </a>
        </div>
    </form>
</div>

<style>
.tag-item {
    display: inline-block;
    background: #f1f5f9;
    padding: 0.3rem 1rem;
    border-radius: 30px;
    margin: 0.3rem;
    cursor: pointer;
    transition: all 0.2s;
}
.tag-item:hover {
    background: #e2e8f0;
}
.tag-item input {
    margin-left: 0.3rem;
}
</style>

<script>
function previewImages(input) {
    const grid = document.getElementById('imageGrid');
    
    Array.from(input.files).forEach((file, index) => {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.createElement('div');
            preview.className = 'image-preview';
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview">
                <div class="remove-image" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </div>
                ${index === 0 ? '<span class="main-badge">اصلی</span>' : ''}
            `;
            grid.appendChild(preview);
        };
        
        reader.readAsDataURL(file);
    });
}

function addNewTag() {
    const tagName = document.getElementById('newTag').value.trim();
    if (!tagName) return;
    
    fetch('<?php echo BASE_URL; ?>/admin/ajax/add-tag.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'name=' + encodeURIComponent(tagName) + '&csrf_token=' + document.querySelector('meta[name="csrf-token"]').content
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'خطا در افزودن برچسب');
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