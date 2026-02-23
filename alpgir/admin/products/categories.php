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
        redirect(BASE_URL . '/admin/products/categories.php');
    }
    
    $name = $_POST['name'] ?? '';
    $slug = $_POST['slug'] ?? '';
    $parent_id = $_POST['parent_id'] ? (int)$_POST['parent_id'] : null;
    $description = $_POST['description'] ?? '';
    $sort_order = (int)$_POST['sort_order'];
    $status = $_POST['status'] ?? 'active';
    $meta_title = $_POST['meta_title'] ?? '';
    $meta_description = $_POST['meta_description'] ?? '';
    
    if (empty($slug)) {
        $slug = createSlug($name);
    }
    
    if ($action === 'add') {
        try {
            $stmt = $db->prepare("
                INSERT INTO categories (parent_id, name, slug, description, sort_order, status, meta_title, meta_description, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$parent_id, $name, $slug, $description, $sort_order, $status, $meta_title, $meta_description]);
            
            $new_id = $db->lastInsertId();
            
            if (!empty($_FILES['image']['name'])) {
                $result = uploadProductImage($_FILES['image'], 'category_' . $new_id);
                if ($result['success']) {
                    $db->prepare("UPDATE categories SET image = ? WHERE id = ?")->execute([$result['filename'], $new_id]);
                }
            }
            
            logAdminAction('add_category', 'افزودن دسته‌بندی جدید', ['category_id' => $new_id, 'name' => $name]);
            
            setFlashMessage('success', 'دسته‌بندی با موفقیت ایجاد شد');
            redirect(BASE_URL . '/admin/products/categories.php');
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'خطا در ایجاد دسته‌بندی: ' . $e->getMessage());
        }
    }
    
    if ($action === 'edit' && $id) {
        try {
            $stmt = $db->prepare("
                UPDATE categories SET
                    parent_id = ?,
                    name = ?,
                    slug = ?,
                    description = ?,
                    sort_order = ?,
                    status = ?,
                    meta_title = ?,
                    meta_description = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$parent_id, $name, $slug, $description, $sort_order, $status, $meta_title, $meta_description, $id]);
            
            if (!empty($_FILES['image']['name'])) {
                $old = $db->prepare("SELECT image FROM categories WHERE id = ?");
                $old->execute([$id]);
                $old_image = $old->fetchColumn();
                
                if ($old_image) {
                    deleteProductImage($old_image);
                }
                
                $result = uploadProductImage($_FILES['image'], 'category_' . $id);
                if ($result['success']) {
                    $db->prepare("UPDATE categories SET image = ? WHERE id = ?")->execute([$result['filename'], $id]);
                }
            }
            
            logAdminAction('edit_category', 'ویرایش دسته‌بندی', ['category_id' => $id, 'name' => $name]);
            
            setFlashMessage('success', 'تغییرات با موفقیت ذخیره شد');
            redirect(BASE_URL . '/admin/products/categories.php');
            
        } catch (PDOException $e) {
            setFlashMessage('error', 'خطا در ویرایش دسته‌بندی: ' . $e->getMessage());
        }
    }
}

if ($action === 'delete' && $id) {
    $csrf_token = $_GET['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'توکن امنیتی نامعتبر است');
        redirect(BASE_URL . '/admin/products/categories.php');
    }
    
    $stmt = $db->prepare("SELECT name, image FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch();
    
    if ($category) {
        $count = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $count->execute([$id]);
        $product_count = $count->fetchColumn();
        
        if ($product_count > 0) {
            setFlashMessage('error', 'این دسته‌بندی دارای محصول است و قابل حذف نیست');
        } else {
            if ($category['image']) {
                deleteProductImage($category['image']);
            }
            
            $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
            
            logAdminAction('delete_category', 'حذف دسته‌بندی', ['category_id' => $id, 'name' => $category['name']]);
            
            setFlashMessage('success', 'دسته‌بندی با موفقیت حذف شد');
        }
    }
    
    redirect(BASE_URL . '/admin/products/categories.php');
}

$categories = $db->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count,
           (SELECT name FROM categories WHERE id = c.parent_id) as parent_name
    FROM categories c
    ORDER BY c.sort_order, c.name
")->fetchAll();

$category_tree = [];
foreach ($categories as $cat) {
    $category_tree[$cat['parent_id'] ?? 0][] = $cat;
}

function renderCategoryTree($tree, $parent_id = 0, $level = 0) {
    if (!isset($tree[$parent_id])) return '';
    
    $html = '';
    foreach ($tree[$parent_id] as $category) {
        $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level);
        $html .= '<tr>';
        $html .= '<td>' . $indent . htmlspecialchars($category['name']) . '</td>';
        $html .= '<td>' . ($category['parent_name'] ?? '-') . '</td>';
        $html .= '<td>' . getStatusBadge($category['status']) . '</td>';
        $html .= '<td>' . $category['product_count'] . '</td>';
        $html .= '<td>' . $category['sort_order'] . '</td>';
        $html .= '<td>';
        $html .= '<div class="action-btns">';
        $html .= '<a href="?action=edit&id=' . $category['id'] . '" class="action-btn edit"><i class="fas fa-edit"></i></a>';
        $html .= '<a href="?action=delete&id=' . $category['id'] . '&csrf_token=' . generateCSRFToken() . '" class="action-btn delete" onclick="return confirm(\'آیا از حذف این دسته‌بندی اطمینان دارید؟\')"><i class="fas fa-trash"></i></a>';
        $html .= '</div>';
        $html .= '</td>';
        $html .= '</tr>';
        
        $html .= renderCategoryTree($tree, $category['id'], $level + 1);
    }
    return $html;
}

logAdminAction('view_categories', 'مشاهده لیست دسته‌بندی‌ها');
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 class="page-title">مدیریت دسته‌بندی‌ها</h1>
        <div>
            <a href="?action=add" class="btn">
                <i class="fas fa-plus"></i> افزودن دسته‌بندی جدید
            </a>
        </div>
    </div>
    
    <?php if ($action === 'add' || ($action === 'edit' && $id)): 
        $category = [];
        if ($action === 'edit' && $id) {
            $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $category = $stmt->fetch();
        }
    ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-section">
            <h3 class="section-title"><?php echo $action === 'add' ? 'افزودن دسته‌بندی جدید' : 'ویرایش دسته‌بندی'; ?></h3>
            
            <div class="form-group">
                <label>نام دسته‌بندی <span class="required">*</span></label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>آدرس (slug)</label>
                <input type="text" name="slug" value="<?php echo htmlspecialchars($category['slug'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>دسته‌بندی والد</label>
                <select name="parent_id">
                    <option value="">بدون والد</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo ($category['parent_id'] ?? 0) == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>توضیحات</label>
                <textarea name="description" rows="3"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>ترتیب نمایش</label>
                    <input type="number" name="sort_order" value="<?php echo $category['sort_order'] ?? 0; ?>">
                </div>
                
                <div class="form-group">
                    <label>وضعیت</label>
                    <select name="status">
                        <option value="active" <?php echo ($category['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>فعال</option>
                        <option value="inactive" <?php echo ($category['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>غیرفعال</option>
                    </select>
                </div>
            </div>
            
            <?php if ($action === 'edit' && $category['image']): ?>
            <div class="form-group">
                <label>تصویر فعلی</label>
                <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $category['image']; ?>" style="max-width: 200px; border-radius: 8px;">
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>تصویر دسته‌بندی</label>
                <input type="file" name="image" accept="image/*">
            </div>
            
            <div class="form-group">
                <label>عنوان SEO</label>
                <input type="text" name="meta_title" value="<?php echo htmlspecialchars($category['meta_title'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>توضیحات SEO</label>
                <textarea name="meta_description" rows="2"><?php echo htmlspecialchars($category['meta_description'] ?? ''); ?></textarea>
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
                        <th>نام دسته‌بندی</th>
                        <th>والد</th>
                        <th>وضعیت</th>
                        <th>تعداد محصولات</th>
                        <th>ترتیب</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo renderCategoryTree($category_tree); ?>
                    
                    <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="6" class="text-center">هیچ دسته‌بندی‌ای یافت نشد</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>