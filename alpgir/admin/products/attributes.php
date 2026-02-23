<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'توکن امنیتی نامعتبر است');
        redirect(BASE_URL . '/admin/products/attributes.php' . ($product_id ? '?product_id=' . $product_id : ''));
    }
    
    if ($action === 'add' || $action === 'edit') {
        $attribute_name = $_POST['attribute_name'] ?? '';
        $attribute_value = $_POST['attribute_value'] ?? '';
        $sort_order = (int)$_POST['sort_order'];
        
        if (empty($attribute_name) || empty($attribute_value)) {
            setFlashMessage('error', 'نام و مقدار ویژگی الزامی است');
        } else {
            if ($action === 'add') {
                if (!$product_id) {
                    setFlashMessage('error', 'شناسه محصول نامعتبر است');
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO product_attributes (product_id, attribute_name, attribute_value, sort_order)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$product_id, $attribute_name, $attribute_value, $sort_order]);
                    
                    logAdminAction('add_attribute', 'افزودن ویژگی محصول', ['product_id' => $product_id]);
                    
                    setFlashMessage('success', 'ویژگی با موفقیت افزوده شد');
                    redirect(BASE_URL . '/admin/products/attributes.php?product_id=' . $product_id);
                }
            }
            
            if ($action === 'edit' && $id) {
                $stmt = $db->prepare("
                    UPDATE product_attributes SET
                        attribute_name = ?,
                        attribute_value = ?,
                        sort_order = ?
                    WHERE id = ?
                ");
                $stmt->execute([$attribute_name, $attribute_value, $sort_order, $id]);
                
                logAdminAction('edit_attribute', 'ویرایش ویژگی محصول', ['attribute_id' => $id]);
                
                setFlashMessage('success', 'تغییرات با موفقیت ذخیره شد');
                redirect(BASE_URL . '/admin/products/attributes.php' . ($product_id ? '?product_id=' . $product_id : ''));
            }
        }
    }
}

if ($action === 'delete' && $id) {
    $csrf_token = $_GET['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'توکن امنیتی نامعتبر است');
        redirect(BASE_URL . '/admin/products/attributes.php' . ($product_id ? '?product_id=' . $product_id : ''));
    }
    
    $db->prepare("DELETE FROM product_attributes WHERE id = ?")->execute([$id]);
    
    logAdminAction('delete_attribute', 'حذف ویژگی محصول', ['attribute_id' => $id]);
    
    setFlashMessage('success', 'ویژگی با موفقیت حذف شد');
    redirect(BASE_URL . '/admin/products/attributes.php' . ($product_id ? '?product_id=' . $product_id : ''));
}

if ($product_id) {
    $stmt = $db->prepare("SELECT name FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        setFlashMessage('error', 'محصول مورد نظر یافت نشد');
        redirect(BASE_URL . '/admin/products/index.php');
    }
    
    $attributes = $db->prepare("SELECT * FROM product_attributes WHERE product_id = ? ORDER BY sort_order");
    $attributes->execute([$product_id]);
    $attributes = $attributes->fetchAll();
} else {
    $attributes = $db->query("
        SELECT pa.*, p.name as product_name 
        FROM product_attributes pa
        JOIN products p ON pa.product_id = p.id
        ORDER BY pa.created_at DESC
        LIMIT 100
    ")->fetchAll();
}

logAdminAction('view_attributes', 'مشاهده لیست ویژگی‌ها', $product_id ? ['product_id' => $product_id] : []);
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h1 class="page-title">
            <?php if ($product_id): ?>
            مدیریت ویژگی‌های محصول: <?php echo htmlspecialchars($product['name']); ?>
            <?php else: ?>
            مدیریت ویژگی‌ها
            <?php endif; ?>
        </h1>
        <div style="display: flex; gap: 1rem;">
            <?php if ($product_id): ?>
            <a href="<?php echo BASE_URL; ?>/admin/products/edit.php?id=<?php echo $product_id; ?>" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-right"></i> بازگشت به محصول
            </a>
            <?php endif; ?>
            <?php if ($product_id): ?>
            <a href="?action=add&product_id=<?php echo $product_id; ?>" class="btn">
                <i class="fas fa-plus"></i> افزودن ویژگی
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($action === 'add' && $product_id): ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-section">
            <h3 class="section-title">افزودن ویژگی جدید</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>نام ویژگی <span class="required">*</span></label>
                    <input type="text" name="attribute_name" required>
                </div>
                
                <div class="form-group">
                    <label>مقدار ویژگی <span class="required">*</span></label>
                    <input type="text" name="attribute_value" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>ترتیب نمایش</label>
                <input type="number" name="sort_order" value="0">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn">ذخیره</button>
            <a href="?product_id=<?php echo $product_id; ?>" class="btn btn-outline">انصراف</a>
        </div>
    </form>
    <?php endif; ?>
    
    <?php if ($action === 'edit' && $id): 
        $stmt = $db->prepare("SELECT * FROM product_attributes WHERE id = ?");
        $stmt->execute([$id]);
        $attr = $stmt->fetch();
    ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-section">
            <h3 class="section-title">ویرایش ویژگی</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>نام ویژگی <span class="required">*</span></label>
                    <input type="text" name="attribute_name" value="<?php echo htmlspecialchars($attr['attribute_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>مقدار ویژگی <span class="required">*</span></label>
                    <input type="text" name="attribute_value" value="<?php echo htmlspecialchars($attr['attribute_value']); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>ترتیب نمایش</label>
                <input type="number" name="sort_order" value="<?php echo $attr['sort_order']; ?>">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn">ذخیره</button>
            <a href="?product_id=<?php echo $attr['product_id']; ?>" class="btn btn-outline">انصراف</a>
        </div>
    </form>
    <?php endif; ?>
    
    <div class="table-container">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <?php if (!$product_id): ?>
                        <th>محصول</th>
                        <?php endif; ?>
                        <th>نام ویژگی</th>
                        <th>مقدار</th>
                        <th>ترتیب</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attributes as $attr): ?>
                    <tr>
                        <?php if (!$product_id): ?>
                        <td><a href="?product_id=<?php echo $attr['product_id']; ?>"><?php echo htmlspecialchars($attr['product_name']); ?></a></td>
                        <?php endif; ?>
                        <td><?php echo htmlspecialchars($attr['attribute_name']); ?></td>
                        <td><?php echo htmlspecialchars($attr['attribute_value']); ?></td>
                        <td><?php echo $attr['sort_order']; ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="?action=edit&id=<?php echo $attr['id']; ?><?php echo $product_id ? '&product_id=' . $product_id : ''; ?>" class="action-btn edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $attr['id']; ?><?php echo $product_id ? '&product_id=' . $product_id : ''; ?>&csrf_token=<?php echo generateCSRFToken(); ?>" class="action-btn delete" onclick="return confirm('آیا از حذف این ویژگی اطمینان دارید؟')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($attributes)): ?>
                    <tr>
                        <td colspan="<?php echo $product_id ? 5 : 6; ?>" class="text-center">
                            هیچ ویژگی‌ای یافت نشد
                            <?php if ($product_id): ?>
                            <br>
                            <a href="?action=add&product_id=<?php echo $product_id; ?>" class="btn btn-sm" style="margin-top: 1rem;">افزودن اولین ویژگی</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>