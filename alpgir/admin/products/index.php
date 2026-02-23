<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/functions.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = PRODUCTS_PER_PAGE;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$brand_id = isset($_GET['brand']) ? (int)$_GET['brand'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
$stock_status = isset($_GET['stock']) ? $_GET['stock'] : '';

$where_conditions = ["p.status != 'deleted'"];
$params = [];

if ($search) {
    $where_conditions[] = "(p.name LIKE :search OR p.sku LIKE :search OR p.description LIKE :search)";
    $params['search'] = "%$search%";
}

if ($category_id > 0) {
    $where_conditions[] = "p.category_id = :category_id";
    $params['category_id'] = $category_id;
}

if ($brand_id > 0) {
    $where_conditions[] = "p.brand_id = :brand_id";
    $params['brand_id'] = $brand_id;
}

if ($status) {
    $where_conditions[] = "p.status = :status";
    $params['status'] = $status;
}

if ($stock_status == 'low') {
    $where_conditions[] = "p.stock <= p.low_stock_alert";
} elseif ($stock_status == 'out') {
    $where_conditions[] = "p.stock = 0";
} elseif ($stock_status == 'in') {
    $where_conditions[] = "p.stock > 0";
}

$where_clause = implode(' AND ', $where_conditions);

$count_sql = "SELECT COUNT(*) FROM products p WHERE $where_clause";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();

$total_pages = ceil($total_products / $per_page);

$sql = "
    SELECT p.*, 
           c.name as category_name,
           b.name as brand_name,
           (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    WHERE $where_clause
    ORDER BY p.created_at DESC
    LIMIT :offset, :per_page
";

$stmt = $db->prepare($sql);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->execute();
$products = $stmt->fetchAll();

$categories = $db->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name")->fetchAll();
$brands = $db->query("SELECT * FROM brands WHERE status = 'active' ORDER BY name")->fetchAll();

logAdminAction('view_products', 'مشاهده لیست محصولات');
?>

<div class="filters-bar">
    <form method="GET" class="filters-group">
        <input type="text" name="search" class="filter-select" placeholder="جستجو..." value="<?php echo htmlspecialchars($search); ?>" style="min-width: 200px;">
        
        <select name="category" class="filter-select">
            <option value="0">همه دسته‌بندی‌ها</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($cat['name']); ?>
            </option>
            <?php endforeach; ?>
        </select>
        
        <select name="brand" class="filter-select">
            <option value="0">همه برندها</option>
            <?php foreach ($brands as $brand): ?>
            <option value="<?php echo $brand['id']; ?>" <?php echo $brand_id == $brand['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($brand['name']); ?>
            </option>
            <?php endforeach; ?>
        </select>
        
        <select name="status" class="filter-select">
            <option value="">همه وضعیت‌ها</option>
            <option value="published" <?php echo $status == 'published' ? 'selected' : ''; ?>>منتشر شده</option>
            <option value="draft" <?php echo $status == 'draft' ? 'selected' : ''; ?>>پیش‌نویس</option>
            <option value="hidden" <?php echo $status == 'hidden' ? 'selected' : ''; ?>>مخفی</option>
        </select>
        
        <select name="stock" class="filter-select">
            <option value="">همه موجودی‌ها</option>
            <option value="in" <?php echo $stock_status == 'in' ? 'selected' : ''; ?>>موجود</option>
            <option value="low" <?php echo $stock_status == 'low' ? 'selected' : ''; ?>>کمتر از حد مجاز</option>
            <option value="out" <?php echo $stock_status == 'out' ? 'selected' : ''; ?>>ناموجود</option>
        </select>
        
        <button type="submit" class="btn btn-sm">اعمال فیلتر</button>
        <a href="<?php echo BASE_URL; ?>/admin/products/index.php" class="btn btn-sm btn-outline">پاکسازی</a>
    </form>
    
    <div class="filter-buttons">
        <a href="<?php echo BASE_URL; ?>/admin/products/add.php" class="btn btn-sm">
            <i class="fas fa-plus"></i> افزودن محصول جدید
        </a>
        <button class="btn btn-sm btn-outline" onclick="exportProducts()">
            <i class="fas fa-download"></i> خروجی
        </button>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h3><i class="fas fa-box"></i> لیست محصولات (<?php echo number_format($total_products); ?>)</h3>
        <div class="table-actions">
            <select class="bulk-action-select" style="width: 150px;">
                <option value="">عملیات گروهی</option>
                <option value="publish">انتشار</option>
                <option value="draft">پیش‌نویس</option>
                <option value="delete">حذف</option>
            </select>
            <button class="btn btn-sm bulk-action-btn">اعمال</button>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="export-table">
            <thead>
                <tr>
                    <th width="30"><input type="checkbox" class="select-all"></th>
                    <th>تصویر</th>
                    <th>محصول</th>
                    <th>دسته‌بندی</th>
                    <th>برند</th>
                    <th>قیمت</th>
                    <th>موجودی</th>
                    <th>وضعیت</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td><input type="checkbox" class="select-item" value="<?php echo $product['id']; ?>"></td>
                    <td>
                        <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $product['main_image'] ?? 'default.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="table-image">
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                        <br>
                        <small class="text-muted"><?php echo $product['sku']; ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($product['category_name'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($product['brand_name'] ?? '-'); ?></td>
                    <td>
                        <?php if ($product['discount_price'] && $product['discount_price'] < $product['price']): ?>
                        <span style="color: #ef4444;"><?php echo formatPrice($product['discount_price']); ?></span>
                        <br>
                        <small style="text-decoration: line-through; color: #94a3b8;"><?php echo formatPrice($product['price']); ?></small>
                        <?php else: ?>
                        <?php echo formatPrice($product['price']); ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($product['stock'] <= $product['low_stock_alert']): ?>
                        <span class="status-badge status-rejected"><?php echo $product['stock']; ?></span>
                        <?php else: ?>
                        <?php echo $product['stock']; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                        $status_labels = [
                            'published' => 'منتشر شده',
                            'draft' => 'پیش‌نویس',
                            'hidden' => 'مخفی'
                        ];
                        $status_classes = [
                            'published' => 'status-active',
                            'draft' => 'status-pending',
                            'hidden' => 'status-inactive'
                        ];
                        ?>
                        <span class="status-badge <?php echo $status_classes[$product['status']] ?? 'status-inactive'; ?>">
                            <?php echo $status_labels[$product['status']] ?? $product['status']; ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="<?php echo BASE_URL; ?>/admin/products/view.php?id=<?php echo $product['id']; ?>" class="action-btn view" title="مشاهده">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/admin/products/edit.php?id=<?php echo $product['id']; ?>" class="action-btn edit" title="ویرایش">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/admin/products/delete.php?id=<?php echo $product['id']; ?>" class="action-btn delete" title="حذف" onclick="return confirmDelete('<?php echo addslashes($product['name']); ?>')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($products)): ?>
                <tr>
                    <td colspan="9" class="text-center" style="padding: 3rem;">
                        <i class="fas fa-box-open" style="font-size: 3rem; color: #94a3b8; margin-bottom: 1rem;"></i>
                        <p>هیچ محصولی یافت نشد</p>
                        <a href="<?php echo BASE_URL; ?>/admin/products/add.php" class="btn btn-sm">افزودن اولین محصول</a>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo pagination($page, $total_pages, BASE_URL . '/admin/products/index.php?page={page}' . 
        ($search ? '&search=' . urlencode($search) : '') .
        ($category_id ? '&category=' . $category_id : '') .
        ($brand_id ? '&brand=' . $brand_id : '') .
        ($status ? '&status=' . $status : '') .
        ($stock_status ? '&stock=' . $stock_status : '')
    ); ?>
</div>

<script>
function confirmDelete(productName) {
    return confirm('آیا از حذف محصول "' + productName + '" اطمینان دارید؟');
}

function exportProducts() {
    window.location.href = '<?php echo BASE_URL; ?>/admin/products/export.php?' + window.location.search.substring(1);
}

document.querySelector('.bulk-action-btn').addEventListener('click', function() {
    const action = document.querySelector('.bulk-action-select').value;
    const selected = Array.from(document.querySelectorAll('.select-item:checked')).map(cb => cb.value);
    
    if (!action) {
        Swal.fire({
            text: 'لطفاً یک عملیات را انتخاب کنید',
            icon: 'warning',
            confirmButtonText: 'باشه'
        });
        return;
    }
    
    if (selected.length === 0) {
        Swal.fire({
            text: 'لطفاً حداقل یک محصول را انتخاب کنید',
            icon: 'warning',
            confirmButtonText: 'باشه'
        });
        return;
    }
    
    const actionNames = {
        'publish': 'انتشار',
        'draft': 'پیش‌نویس',
        'delete': 'حذف'
    };
    
    Swal.fire({
        title: 'تایید عملیات',
        text: `آیا از انجام عملیات "${actionNames[action]}" برای ${selected.length} محصول اطمینان دارید؟`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e67e22',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'بله',
        cancelButtonText: 'انصراف'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('items', JSON.stringify(selected));
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
            
            fetch('<?php echo BASE_URL; ?>/admin/products/bulk-action.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        text: data.message || 'عملیات با موفقیت انجام شد',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        text: data.message || 'خطا در انجام عملیات',
                        icon: 'error',
                        confirmButtonText: 'باشه'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    text: 'خطا در ارتباط با سرور',
                    icon: 'error',
                    confirmButtonText: 'باشه'
                });
            });
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>