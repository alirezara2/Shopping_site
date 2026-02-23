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
    SELECT oi.*, 
           p.name as product_name,
           (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as product_image
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$items->execute([$id]);
$items = $items->fetchAll();

$status_history = $db->prepare("
    SELECT sh.*, 
           CONCAT(u.first_name, ' ', u.last_name) as changed_by_name
    FROM order_status_history sh
    LEFT JOIN users u ON sh.changed_by = u.id
    WHERE sh.order_id = ?
    ORDER BY sh.created_at DESC
");
$status_history->execute([$id]);
$status_history = $status_history->fetchAll();

$address = null;
if ($order['shipping_address_id']) {
    $stmt = $db->prepare("SELECT * FROM user_addresses WHERE id = ?");
    $stmt->execute([$order['shipping_address_id']]);
    $address = $stmt->fetch();
}

logAdminAction('view_order', 'مشاهده جزئیات سفارش', ['order_id' => $id, 'order_number' => $order['order_number']]);
?>

<div class="form-container">
    <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div>
            <h1 class="page-title">جزئیات سفارش <?php echo $order['order_number']; ?></h1>
            <p>تاریخ ثبت: <?php echo toJalali($order['created_at'], 'Y/m/d H:i'); ?></p>
        </div>
        <div style="display: flex; gap: 1rem;">
            <a href="<?php echo BASE_URL; ?>/admin/orders/edit.php?id=<?php echo $id; ?>" class="btn">
                <i class="fas fa-edit"></i> ویرایش
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/orders/invoice.php?id=<?php echo $id; ?>" class="btn btn-outline" target="_blank">
                <i class="fas fa-print"></i> پرینت فاکتور
            </a>
            <a href="<?php echo BASE_URL; ?>/admin/orders/index.php" class="back-link">
                <i class="fas fa-arrow-right"></i> بازگشت
            </a>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="info-card" style="background: #f8fafc; padding: 1rem; border-radius: 12px;">
            <div style="color: #64748b; font-size: 0.9rem; margin-bottom: 0.5rem;">وضعیت سفارش</div>
            <div style="font-size: 1.2rem; font-weight: 600;"><?php echo getStatusBadge($order['status']); ?></div>
        </div>
        
        <div class="info-card" style="background: #f8fafc; padding: 1rem; border-radius: 12px;">
            <div style="color: #64748b; font-size: 0.9rem; margin-bottom: 0.5rem;">وضعیت پرداخت</div>
            <div style="font-size: 1.2rem; font-weight: 600;"><?php echo getPaymentStatusBadge($order['payment_status']); ?></div>
        </div>
        
        <div class="info-card" style="background: #f8fafc; padding: 1rem; border-radius: 12px;">
            <div style="color: #64748b; font-size: 0.9rem; margin-bottom: 0.5rem;">روش پرداخت</div>
            <div style="font-size: 1.2rem; font-weight: 600;">
                <?php
                $payment_methods = [
                    'online' => 'پرداخت آنلاین',
                    'card_to_card' => 'کارت به کارت',
                    'cod' => 'پرداخت در محل'
                ];
                echo $payment_methods[$order['payment_method']] ?? $order['payment_method'];
                ?>
            </div>
        </div>
        
        <div class="info-card" style="background: #f8fafc; padding: 1rem; border-radius: 12px;">
            <div style="color: #64748b; font-size: 0.9rem; margin-bottom: 0.5rem;">روش ارسال</div>
            <div style="font-size: 1.2rem; font-weight: 600;">
                <?php
                $shipping_methods = [
                    'post' => 'پست پیشتاز',
                    'tipax' => 'تیپاکس',
                    'pishtaz' => 'پست سفارشی',
                    'express' => 'پیک موتوری'
                ];
                echo $shipping_methods[$order['shipping_method']] ?? $order['shipping_method'];
                ?>
            </div>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
        <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem;">
            <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-user" style="color: #e67e22;"></i>
                اطلاعات مشتری
            </h3>
            
            <div style="margin-bottom: 0.5rem;">
                <strong>نام:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? 'مهمان'); ?>
            </div>
            
            <?php if ($order['user_id']): ?>
            <div style="margin-bottom: 0.5rem;">
                <strong>ایمیل:</strong> <?php echo htmlspecialchars($order['customer_email']); ?>
            </div>
            <div style="margin-bottom: 0.5rem;">
                <strong>تلفن:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?>
            </div>
            <?php else: ?>
            <div style="margin-bottom: 0.5rem;">
                <strong>ایمیل:</strong> <?php echo htmlspecialchars($order['guest_email'] ?? '-'); ?>
            </div>
            <div style="margin-bottom: 0.5rem;">
                <strong>تلفن:</strong> <?php echo htmlspecialchars($order['guest_phone'] ?? '-'); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($order['user_id']): ?>
            <div style="margin-top: 1rem;">
                <a href="<?php echo BASE_URL; ?>/admin/users/view.php?id=<?php echo $order['user_id']; ?>" class="btn btn-sm btn-outline">
                    <i class="fas fa-user"></i> مشاهده پروفایل کاربر
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem;">
            <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-map-marker-alt" style="color: #e67e22;"></i>
                آدرس تحویل
            </h3>
            
            <?php if ($address): ?>
            <div style="margin-bottom: 0.5rem;">
                <strong>گیرنده:</strong> <?php echo htmlspecialchars($address['recipient_name']); ?>
            </div>
            <div style="margin-bottom: 0.5rem;">
                <strong>آدرس:</strong> <?php echo htmlspecialchars($address['address']); ?>
            </div>
            <div style="margin-bottom: 0.5rem;">
                <strong>شهر:</strong> <?php echo htmlspecialchars($address['city']); ?>, <?php echo htmlspecialchars($address['province']); ?>
            </div>
            <div style="margin-bottom: 0.5rem;">
                <strong>کد پستی:</strong> <?php echo htmlspecialchars($address['postal_code'] ?? '-'); ?>
            </div>
            <div style="margin-bottom: 0.5rem;">
                <strong>تلفن:</strong> <?php echo htmlspecialchars($address['phone']); ?>
            </div>
            <?php else: ?>
            <p>آدرسی ثبت نشده است</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 2rem;">
        <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-box" style="color: #e67e22;"></i>
            محصولات سفارش
        </h3>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>محصول</th>
                        <th>قیمت واحد</th>
                        <th>تعداد</th>
                        <th>قیمت کل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <?php if ($item['product_image']): ?>
                                <img src="<?php echo UPLOAD_URL; ?>/products/<?php echo $item['product_image']; ?>" 
                                     style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover;">
                                <?php else: ?>
                                <div style="width: 50px; height: 50px; background: #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-box" style="color: #94a3b8;"></i>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                    <br>
                                    <small>SKU: <?php echo $item['sku']; ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo formatPrice($item['price']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo formatPrice($item['total']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div style="margin-top: 1.5rem; border-top: 1px solid #e2e8f0; padding-top: 1rem;">
            <div style="display: flex; justify-content: flex-end;">
                <div style="width: 300px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>جمع کل:</span>
                        <span><?php echo formatPrice($order['total_amount']); ?></span>
                    </div>
                    <?php if ($order['discount_amount'] > 0): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; color: #10b981;">
                        <span>تخفیف:</span>
                        <span>- <?php echo formatPrice($order['discount_amount']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>هزینه ارسال:</span>
                        <span><?php echo formatPrice($order['shipping_cost']); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>مالیات:</span>
                        <span><?php echo formatPrice($order['tax_amount']); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 1.2rem; margin-top: 0.5rem; border-top: 2px solid #e2e8f0; padding-top: 0.5rem;">
                        <span>مبلغ قابل پرداخت:</span>
                        <span style="color: #e67e22;"><?php echo formatPrice($order['final_amount']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($order['tracking_code'] || $order['customer_note']): ?>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
        <?php if ($order['tracking_code']): ?>
        <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem;">
            <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-truck" style="color: #e67e22;"></i>
                اطلاعات پیگیری
            </h3>
            
            <div style="margin-bottom: 0.5rem;">
                <strong>کد رهگیری:</strong> <?php echo $order['tracking_code']; ?>
            </div>
            <?php if ($order['shipping_date']): ?>
            <div style="margin-bottom: 0.5rem;">
                <strong>تاریخ ارسال:</strong> <?php echo toJalali($order['shipping_date'], 'Y/m/d H:i'); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($order['customer_note']): ?>
        <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem;">
            <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-sticky-note" style="color: #e67e22;"></i>
                یادداشت مشتری
            </h3>
            
            <p><?php echo nl2br(htmlspecialchars($order['customer_note'])); ?></p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($status_history): ?>
    <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem;">
        <h3 style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
            <i class="fas fa-history" style="color: #e67e22;"></i>
            تاریخچه وضعیت
        </h3>
        
        <div class="timeline">
            <?php foreach ($status_history as $history): ?>
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-content" style="background: #fff; padding: 1rem; border-radius: 12px; margin-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span style="font-weight: 600;"><?php echo getStatusBadge($history['status']); ?></span>
                        <span style="color: #64748b; font-size: 0.9rem;"><?php echo toJalali($history['created_at'], 'Y/m/d H:i'); ?></span>
                    </div>
                    <?php if ($history['comment']): ?>
                    <p><?php echo nl2br(htmlspecialchars($history['comment'])); ?></p>
                    <?php endif; ?>
                    <div style="color: #64748b; font-size: 0.85rem; margin-top: 0.5rem;">
                        توسط: <?php echo htmlspecialchars($history['changed_by_name'] ?? 'سیستم'); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.timeline {
    position: relative;
    padding-right: 2rem;
}
.timeline::before {
    content: '';
    position: absolute;
    right: 7px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
}
.timeline-item {
    position: relative;
}
.timeline-dot {
    position: absolute;
    right: -2rem;
    top: 1.5rem;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #e67e22;
    border: 3px solid #fff;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>