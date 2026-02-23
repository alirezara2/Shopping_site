<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'توکن امنیتی نامعتبر است');
        redirect(BASE_URL . '/admin/products/brands.php');
    }
    
    $name = $_POST['name'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $description = $_POST['description'] ?? '';
    $website = $_POST['website'] ?? '';
    $country = $_POST['country'] ?? '';
    $sort_order = (int)$_POST['sort_order'];
    $status = $_POST['status'] ?? 'active';
    
    if (empty($slug)) {
        $slug = createSlug($name);
    }
    
    if ($action === 'add') {
        try {
            $stmt = $db->prepare("
                INSERT INTO brands (name, slug, description, website, country, sort_order, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $slug, $description, $website, $country, $sort_order, $status]);
            
            $new_id = $db->lastInsertId();
            
            if (!empty($_FILES['logo']['name'])) {
                $result = uploadProductImage($_FILES['logo'], 'brand_' . $new_id);
                if ($result['success']) {
                    $db->prepare("UPDATE brands SET logo = ? WHERE id = ?")->execute([$result['filename'], $new_id]);
                }
            }
            
            logAdminAction('add_brand', 'افزودن برند جدید', ['brand_id' => $new_id, 'name' => $name]);
            
            setFlashMessage('success', 'برند با موفقیت ایجاد شد');
            redirect(BASE_URL . '/admin/products/brands.php');
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'خطا در ایجاد برند: ' . $e->getMessage());
        }
    }
    
    if ($action === 'edit' && $id) {
        try {
            $stmt = $db->prepare("
                UPDATE brands SET
                    name = ?,
                    slug = ?,
                    description = ?,
                    website = ?,
                    country = ?,
                    sort_order = ?,
                    status = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$name, $slug, $description, $website, $country, $sort_order, $status, $id]);
            
            if (!empty($_FILES['logo']['name'])) {
                $old = $db->prepare("SELECT logo FROM brands WHERE id = ?");
                $old->execute([$id]);
                $old_logo = $old->fetchColumn();
                
                if ($old_logo) {
                    deleteProductImage($old_logo);
                }
                
                $result = uploadProductImage($_FILES['logo'], 'brand_' . $id);
                if ($result['success']) {
                    $db->prepare("UPDATE brands SET logo = ? WHERE id = ?")->execute([$result['filename'], $id]);
                }
            }
            
            logAdminAction('edit_brand', 'ویرایش برند', ['brand_id' => $id, 'name' => $name]);
            
            setFlashMessage('success', 'تغییرات با موفقیت ذخیره شد');
            redirect(BASE_URL . '/admin/products/brands.php');
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'خطا در ویرایش برند: ' . $e->getMessage());
        }
    }
}

if ($action === 'delete' && $id) {
    $csrf_token = $_GET['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'توکن امنیتی نامعتبر است');
        redirect(BASE_URL . '/admin/products/brands.php');
    }
    
    $stmt = $db->prepare("SELECT name, logo FROM brands WHERE id = ?");
    $stmt->execute([$id]);
    $brand = $stmt->fetch();
    
    if ($brand) {
        $count = $db->prepare("SELECT COUNT(*) FROM products WHERE brand_id = ?");
        $count->execute([$id]);
        $product_count = $count->fetchColumn();
        
        if ($product_count > 0) {
            setFlashMessage('error', 'این برند دارای محصول است و قابل حذف نیست');
        } else {
            if ($brand['logo']) {
                deleteProductImage($brand['logo']);
            }
            
            $db->prepare("DELETE FROM brands WHERE id = ?")->execute([$id]);
            
            logAdminAction('delete_brand', 'حذف برند', ['brand_id' => $id, 'name' => $brand['name']]);
            
            setFlashMessage('success', 'برند با موفقیت حذف شد');
        }
    }
    
    redirect(BASE_URL . '/admin/products/brands.php');
}

$brands = $db->query("
    SELECT b.*, 
           (SELECT COUNT(*) FROM products WHERE brand_id = b.id) as product_count
    FROM brands b
    ORDER BY b.sort_order, b.name
")->fetchAll();

logAdminAction('view_brands', 'مشاهده لیست برندها');
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 class="page-title">مدیریت برندها</h1>
        <div>
            <a href="?action=add" class="btn">
                <i class="fas fa-plus"></i> افزودن برند جدید
            </a>
        </div>
    </div>
    
    <?php if ($action === 'add' || ($action === 'edit' && $id)): 
        $brand = [];
        if ($action === 'edit' && $id) {
            $stmt = $db->prepare("SELECT * FROM brands WHERE id = ?");
            $stmt->execute([$id]);
            $brand = $stmt->fetch();
        }
    ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-section">
            <h3 class="section-title"><?php echo $action === 'add' ? 'افزودن برند جدید' : 'ویرایش برند'; ?></h3>
            
            <div class="form-group">
                <label>نام برند <span class="required">*</span></label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($brand['name'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>آدرس (slug)</label>
                <input type="text" name="slug" value="<?php echo htmlspecialchars($brand['slug'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>توضیحات</label>
                <textarea name="description" rows="3"><?php echo htmlspecialchars($brand['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>وب‌سایت</label>
                    <input type="url" name="website" value="<?php echo htmlspecialchars($brand['website'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>کشور</label>
                    <input type="text" name="country" value="<?php echo htmlspecialchars($brand['country'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>ترتیب نمایش</label>
                    <input type="number" name="sort_order" value="<?php echo $brand['sort_order'] ?? 0; ?>">
                </div>
                
                <div class="form-group">
                    <label>وضعیت</label>
                    <select name="status">
                        <option value="active" <?php echo ($brand['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>فعال</option>
                        <option value="inactive" <?php echo ($brand['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>غیرفعال</option>
                    </select>
                </div>
            </div>
            
            <?php if ($action === 'edit' && $brand['logo']): ?>
            <div class="form-group">
                <label>لوگوی فعلی</label>
                <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $brand['logo']; ?>" style="max-width: 100px; border-radius: 8px;">
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>لوگو</label>
                <input type="file" name="logo" accept="image/*">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn">ذخیره</button>
            <a href="?action=list" class="btn btn-outline">انصراف</a>
        </div>
    </form>
    
    <?php else: ?>
    
    <div class="table-container">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>لوگو</th>
                        <th>نام برند</th>
                        <th>کشور</th>
                        <th>تعداد محصولات</th>
                        <th>وضعیت</th>
                        <th>ترتیب</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td>
                            <?php if ($brand['logo']): ?>
                            <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $brand['logo']; ?>" style="width: 50px; height: 50px; object-fit: contain; border-radius: 8px;">
                            <?php else: ?>
                            <div style="width: 50px; height: 50px; background: #f1f5f9; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-building" style="color: #94a3b8;"></i>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($brand['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($brand['country'] ?? '-'); ?></td>
                        <td><?php echo $brand['product_count']; ?></td>
                        <td><?php echo getStatusBadge($brand['status']); ?></td>
                        <td><?php echo $brand['sort_order']; ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="?action=edit&id=<?php echo $brand['id']; ?>" class="action-btn edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $brand['id']; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="action-btn delete" onclick="return confirm('آیا از حذف این برند اطمینان دارید؟')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($brands)): ?>
                    <tr>
                        <td colspan="7" class="text-center">هیچ برندی یافت نشد</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>