<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    setFlashMessage('error', 'شناسه محصول نامعتبر است');
    redirect(BASE_URL . '/admin/products/index.php');
}

$stmt = $db->prepare("SELECT name FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    setFlashMessage('error', 'محصول مورد نظر یافت نشد');
    redirect(BASE_URL . '/admin/products/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        setFlashMessage('error', 'توکن امنیتی نامعتبر است');
        redirect(BASE_URL . '/admin/products/index.php');
    }
    
    if ($confirm === 'DELETE') {
        try {
            $db->beginTransaction();
            
            $images = $db->prepare("SELECT image FROM product_images WHERE product_id = ?");
            $images->execute([$id]);
            
            foreach ($images as $image) {
                deleteProductImage($image['image']);
            }
            
            $db->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM product_attributes WHERE product_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM product_tags WHERE product_id = ?")->execute([$id]);
            $db->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
            
            $db->commit();
            
            logAdminAction('delete_product', 'حذف محصول', ['product_id' => $id, 'name' => $product['name']]);
            
            setFlashMessage('success', 'محصول با موفقیت حذف شد');
            redirect(BASE_URL . '/admin/products/index.php');
            
        } catch (PDOException $e) {
            $db->rollBack();
            setFlashMessage('error', 'خطا در حذف محصول: ' . $e->getMessage());
            redirect(BASE_URL . '/admin/products/index.php');
        }
    } else {
        setFlashMessage('error', 'عبارت تایید صحیح نیست');
    }
}
?>

<div class="form-container" style="max-width: 500px; margin: 2rem auto;">
    <div class="text-center" style="margin-bottom: 2rem;">
        <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: #ef4444;"></i>
        <h1 style="margin: 1rem 0;">حذف محصول</h1>
        <p>آیا از حذف محصول "<strong><?php echo htmlspecialchars($product['name']); ?></strong>" اطمینان دارید؟</p>
        <p style="color: #64748b;">این عمل غیرقابل بازگشت است و تمام اطلاعات مرتبط با محصول حذف خواهد شد.</p>
    </div>
    
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="form-group">
            <label>برای تایید، عبارت DELETE را وارد کنید</label>
            <input type="text" name="confirm" required placeholder="DELETE">
        </div>
        
        <div class="form-actions" style="justify-content: center;">
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-trash"></i> بله، حذف شود
            </button>
            <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="btn btn-outline">
                <i class="fas fa-times"></i> انصراف
            </a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>