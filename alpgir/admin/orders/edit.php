<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    setFlashMessage('error', 'شناسه سفارش نامعتبر است');
    redirect(BASE_URL . '/admin/orders/index.php');
}

$stmt = $db->prepare("
    SELECT o.*, 
           CONCAT(u.first_name, ' ', u.last_name) as customer_name,
           u.email as customer_email,
           u.phone as customer_phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    setFlashMessage('error', 'سفارش مورد نظر یافت نشد');
    redirect(BASE_URL . '/admin/orders/index.php');
}

$items = $db->prepare("
    SELECT oi.*, p.name as product_name
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$items->execute([$id]);
$items = $items->fetchAll();

$users = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, email FROM users WHERE status = 'active' ORDER BY first_name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';
    $tracking_code = $_POST['tracking_code'] ?? '';
    $shipping_date = $_POST['shipping_date'] ? toGregorian($_POST['shipping_date']) : null;
    $admin_note = $_POST['admin_note'] ?? '';
    
    if (empty($status)) {
        $error = 'وضعیت سفارش الزامی است';
    } else {
        try {
            $db->beginTransaction();
            
            if ($status != $order['status']) {
                $stmt = $db->prepare("
                    INSERT INTO order_status_history (order_id, status, comment, changed_by, created_at)
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$id, $status, 'تغییر وضعیت توسط ادمین', $_SESSION['admin_id']]);
            }
            
            $stmt = $db->prepare("
                UPDATE orders SET
                    status = ?,
                    payment_status = ?,
                    tracking_code = ?,
                    shipping_date = ?,
                    admin_note = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$status, $payment_status, $tracking_code, $shipping_date, $admin_note, $id]);
            
            $db->commit();
            
            logAdminAction('edit_order', 'ویرایش سفارش', ['order_id' => $id, 'order_number' => $order['order_number']]);
            
            setFlashMessage('success', 'تغییرات با موفقیت ذخیره شد');
            redirect(BASE_URL . '/admin/orders/view.php?id=' . $id);
            
        } catch (PDOException $e) {
            $db->rollBack();
            $error = 'خطا در ذخیره تغییرات: ' . $e->getMessage();
        }
    }
}

logAdminAction('view_edit_order', 'مشاهده فرم ویرایش سفارش', ['order_id' => $id]);
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h1 class="page-title">ویرایش سفارش <?php echo $order['order_number']; ?></h1>
            <p>تاریخ ثبت: <?php echo toJalali($order['created_at'], 'Y/m/d H:i'); ?></p>
        </div>
        <a href="<?php echo BASE_URL; ?>/admin/orders/view.php?id=<?php echo $id