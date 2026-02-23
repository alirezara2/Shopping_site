<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/functions.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = ORDERS_PER_PAGE;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$payment_status = isset($_GET['payment_status']) ? $_GET['payment_status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$where_conditions = ["1=1"];
$params = [];

if ($search) {
    $where_conditions[] = "(o.order_number LIKE :search OR CONCAT(u.first_name, ' ', u.last_name) LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
    $params['search'] = "%$search%";
}

if ($status) {
    $where_conditions[] = "o.status = :status";
    $params['status'] = $status;
}

if ($payment_status) {
    $where_conditions[] = "o.payment_status = :payment_status";
    $params['payment_status'] = $payment_status;
}

if ($date_from) {
    $gregorian_from = toGregorian($date_from, '/');
    $where_conditions[] = "DATE(o.created_at) >= :date_from";
    $params['date_from'] = $gregorian_from;
}

if ($date_to) {
    $gregorian_to = toGregorian($date_to, '/');
    $where_conditions[] = "DATE(o.created_at) <= :date_to";
    $params['date_to'] = $gregorian_to;
}

$where_clause = implode(' AND ', $where_conditions);

$count_sql = "
    SELECT COUNT(*) 
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE $where_clause
";
$count_stmt = $db->prepare($count_sql);
$count_stmt->execute($params);
$total_orders = $count_stmt->fetchColumn();

$total_pages = ceil($total_orders / $per_page);

$sql = "
    SELECT o.*, 
           CONCAT(u.first_name, ' ', u.last_name) as customer_name,
           u.email as customer_email,
           u.phone as customer_phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE $where_clause
    ORDER BY o.created_at DESC
    LIMIT :offset, :per_page
";

$stmt = $db->prepare($sql);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->execute();
$orders = $stmt->fetchAll();

$status_counts = [
    'pending' => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'processing' => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'processing'")->fetchColumn(),
    'shipped' => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'shipped'")->fetchColumn(),
    'delivered' => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn(),
    'cancelled' => $db->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn(),
];

logAdminAction('view_orders', 'مشاهده لیست سفارشات');
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $status_counts['pending']; ?></h3>
            <p>در انتظار بررسی</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-cog"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $status_counts['processing']; ?></h3>
            <p>در حال پردازش</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-truck"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $status_counts['shipped']; ?></h3>
            <p>ارسال شده</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $status_counts['delivered']; ?></h3>
            <p>تحویل شده</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $status_counts['cancelled']; ?></h3>
            <p>لغو شده</p>
        </div>
    </div>
</div>

<div class="filters-bar">
    <form method="GET" class="filters-group">
        <input type="text" name="search" class="filter-select" placeholder="جستجو..." value="<?php echo htmlspecialchars($search); ?>" style="min-width: 200px;">
        
        <select name="status" class="filter-select">
            <option value="">همه وضعیت‌ها</option>
            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>در انتظار بررسی</option>
            <option value="processing" <?php echo $status == 'processing' ? 'selected' : ''; ?>>در حال پردازش</option>
            <option value="shipped" <?php echo $status == 'shipped' ? 'selected' : ''; ?>>ارسال شده</option>
            <option value="delivered" <?php echo $status == 'delivered' ? 'selected' : ''; ?>>تحویل شده</option>
            <option value="cancelled" <?php echo $status == 'cancelled' ? 'selected' : ''; ?>>لغو شده</option>
        </select>
        
        <select name="payment_status" class="filter-select">
            <option value="">وضعیت پرداخت</option>
            <option value="pending" <?php echo $payment_status == 'pending' ? 'selected' : ''; ?>>در انتظار</option>
            <option value="paid" <?php echo $payment_status == 'paid' ? 'selected' : ''; ?>>پرداخت شده</option>
            <option value="failed" <?php echo $payment_status == 'failed' ? 'selected' : ''; ?>>ناموفق</option>
            <option value="refunded" <?php echo $payment_status == 'refunded' ? 'selected' : ''; ?>>بازگشت وجه</option>
        </select>
        
        <input type="text" name="date_from" class="date-input" placeholder="از تاریخ" value="<?php echo $date_from; ?>">
        <input type="text" name="date_to" class="date-input" placeholder="تا تاریخ" value="<?php echo $date_to; ?>">
        
        <button type="submit" class="btn btn-sm">اعمال فیلتر</button>
        <a href="<?php echo BASE_URL; ?>/admin/orders/index.php" class="btn btn-sm btn-outline">پاکسازی</a>
    </form>
    
    <div class="filter-buttons">
        <button class="btn btn-sm btn-outline" onclick="exportOrders()">
            <i class="fas fa-download"></i> خروجی
        </button>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h3><i class="fas fa-shopping-cart"></i> لیست سفارشات (<?php echo number_format($total_orders); ?>)</h3>
    </div>
    
    <div class="table-responsive">
        <table class="export-table">
            <thead>
                <tr>
                    <th>شماره سفارش</th>
                    <th>مشتری</th>
                    <th>تاریخ</th>
                    <th>مبلغ کل</th>
                    <th>وضعیت سفارش</th>
                    <th>وضعیت پرداخت</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?php echo $order['order_number']; ?></strong></td>
                    <td>
                        <strong><?php echo htmlspecialchars($order['customer_name'] ?? 'مهمان'); ?></strong>
                        <br>
                        <small><?php echo htmlspecialchars($order['customer_email'] ?? $order['guest_email'] ?? ''); ?></small>
                    </td>
                    <td><?php echo toJalali($order['created_at'], 'Y/m/d H:i'); ?></td>
                    <td><?php echo formatPrice($order['final_amount']); ?></td>
                    <td><?php echo getStatusBadge($order['status']); ?></td>
                    <td><?php echo getPaymentStatusBadge($order['payment_status']); ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="<?php echo BASE_URL; ?>/admin/orders/view.php?id=<?php echo $order['id']; ?>" class="action-btn view" title="مشاهده">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/admin/orders/edit.php?id=<?php echo $order['id']; ?>" class="action-btn edit" title="ویرایش">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/admin/orders/invoice.php?id=<?php echo $order['id']; ?>" class="action-btn print" title="پرینت" target="_blank">
                                <i class="fas fa-print"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="7" class="text-center" style="padding: 3rem;">
                        <i class="fas fa-shopping-cart" style="font-size: 3rem; color: #94a3b8; margin-bottom: 1rem;"></i>
                        <p>هیچ سفارشی یافت نشد</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php echo pagination($page, $total_pages, BASE_URL . '/admin/orders/index.php?page={page}' . 
        ($search ? '&search=' . urlencode($search) : '') .
        ($status ? '&status=' . $status : '') .
        ($payment_status ? '&payment_status=' . $payment_status : '') .
        ($date_from ? '&date_from=' . urlencode($date_from) : '') .
        ($date_to ? '&date_to=' . urlencode($date_to) : '')
    ); ?>
</div>

<script>
function exportOrders() {
    window.location.href = '<?php echo BASE_URL; ?>/admin/orders/export.php?' + window.location.search.substring(1);
}

document.querySelectorAll('.date-input').forEach(input => {
    input.addEventListener('input', function(e) {
        let value = this.value.replace(/[^\d]/g, '');
        if (value.length > 4) {
            value = value.slice(0,4) + '/' + value.slice(4);
        }
        if (value.length > 7) {
            value = value.slice(0,7) + '/' + value.slice(7,9);
        }
        this.value = value;
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>