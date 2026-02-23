<?php
function getStatusBadge($status, $type = 'default') {
    $classes = [
        'active' => 'status-active',
        'inactive' => 'status-inactive',
        'pending' => 'status-pending',
        'processing' => 'status-processing',
        'shipped' => 'status-shipped',
        'delivered' => 'status-delivered',
        'cancelled' => 'status-cancelled',
        'approved' => 'status-approved',
        'rejected' => 'status-rejected'
    ];
    
    $class = $classes[$status] ?? 'status-inactive';
    $persian_names = [
        'active' => 'فعال',
        'inactive' => 'غیرفعال',
        'pending' => 'در انتظار',
        'processing' => 'در حال پردازش',
        'shipped' => 'ارسال شده',
        'delivered' => 'تحویل شده',
        'cancelled' => 'لغو شده',
        'approved' => 'تایید شده',
        'rejected' => 'رد شده'
    ];
    
    $name = $persian_names[$status] ?? $status;
    
    return '<span class="status-badge ' . $class . '">' . $name . '</span>';
}

function getPaymentStatusBadge($status) {
    $classes = [
        'pending' => 'status-pending',
        'paid' => 'status-approved',
        'failed' => 'status-rejected',
        'refunded' => 'status-inactive'
    ];
    
    $class = $classes[$status] ?? 'status-inactive';
    $persian_names = [
        'pending' => 'در انتظار',
        'paid' => 'پرداخت شده',
        'failed' => 'ناموفق',
        'refunded' => 'بازگشت وجه'
    ];
    
    $name = $persian_names[$status] ?? $status;
    
    return '<span class="status-badge ' . $class . '">' . $name . '</span>';
}

function getDiscountTypeBadge($type) {
    $classes = [
        'percent' => 'status-processing',
        'fixed' => 'status-warning',
        'shipping' => 'status-info'
    ];
    
    $class = $classes[$type] ?? 'status-inactive';
    $persian_names = [
        'percent' => 'درصدی',
        'fixed' => 'مبلغی',
        'shipping' => 'ارسال رایگان'
    ];
    
    $name = $persian_names[$type] ?? $type;
    
    return '<span class="status-badge ' . $class . '">' . $name . '</span>';
}

function getDiscountStatusBadge($status) {
    $classes = [
        'active' => 'status-active',
        'inactive' => 'status-inactive',
        'expired' => 'status-rejected',
        'scheduled' => 'status-pending'
    ];
    
    $class = $classes[$status] ?? 'status-inactive';
    $persian_names = [
        'active' => 'فعال',
        'inactive' => 'غیرفعال',
        'expired' => 'منقضی شده',
        'scheduled' => 'برنامه‌ریزی شده'
    ];
    
    $name = $persian_names[$status] ?? $status;
    
    return '<span class="status-badge ' . $class . '">' . $name . '</span>';
}

function getUserRoleBadge($role) {
    $classes = [
        'admin' => 'status-danger',
        'manager' => 'status-warning',
        'editor' => 'status-info',
        'user' => 'status-active'
    ];
    
    $class = $classes[$role] ?? 'status-inactive';
    $persian_names = [
        'admin' => 'مدیر ارشد',
        'manager' => 'مدیر',
        'editor' => 'ویرایشگر',
        'user' => 'کاربر عادی'
    ];
    
    $name = $persian_names[$role] ?? $role;
    
    return '<span class="status-badge ' . $class . '">' . $name . '</span>';
}

function generateSKU($category_id, $product_id, $brand_id = null) {
    $category_code = str_pad($category_id, 2, '0', STR_PAD_LEFT);
    $product_code = str_pad($product_id, 4, '0', STR_PAD_LEFT);
    $brand_code = $brand_id ? str_pad($brand_id, 2, '0', STR_PAD_LEFT) : '00';
    
    return $brand_code . '-' . $category_code . '-' . $product_code;
}

function uploadProductImage($file, $product_id) {
    $target_dir = UPLOAD_PATH . '/products/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $product_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $target_file = $target_dir . $filename;
    
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $allowed_types)) {
        return ['success' => false, 'message' => 'نوع فایل مجاز نیست'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم فایل بیش از حد مجاز است'];
    }
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        $image_info = getimagesize($target_file);
        
        return [
            'success' => true,
            'filename' => $filename,
            'path' => 'products/' . $filename,
            'width' => $image_info[0],
            'height' => $image_info[1]
        ];
    }
    
    return ['success' => false, 'message' => 'خطا در آپلود فایل'];
}

function deleteProductImage($filename) {
    $file_path = UPLOAD_PATH . '/products/' . $filename;
    if (file_exists($file_path)) {
        return unlink($file_path);
    }
    return false;
}

function getDashboardStats() {
    $db = Database::getInstance()->getConnection();
    
    $stats = [];
    
    $stats['total_products'] = $db->query("SELECT COUNT(*) FROM products WHERE status = 'published'")->fetchColumn();
    $stats['total_orders'] = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $stats['total_users'] = $db->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
    $stats['total_comments'] = $db->query("SELECT COUNT(*) FROM comments WHERE status = 'approved'")->fetchColumn();
    
    $stats['pending_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $stats['processing_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'processing'")->fetchColumn();
    $stats['shipped_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'shipped'")->fetchColumn();
    $stats['delivered_orders'] = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();
    
    $stats['today_sales'] = $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'")->fetchColumn();
    $stats['week_sales'] = $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE YEARWEEK(created_at) = YEARWEEK(NOW()) AND payment_status = 'paid'")->fetchColumn();
    $stats['month_sales'] = $db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW()) AND payment_status = 'paid'")->fetchColumn();
    
    $stats['low_stock_products'] = $db->query("SELECT COUNT(*) FROM products WHERE stock <= low_stock_alert AND status = 'published'")->fetchColumn();
    $stats['pending_comments'] = $db->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
    $stats['new_users_today'] = $db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    
    return $stats;
}

function getRecentOrders($limit = 10) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT o.*, 
               CONCAT(u.first_name, ' ', u.last_name) as customer_name
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    
    return $stmt->fetchAll();
}

function getRecentUsers($limit = 10) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT * FROM users 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    
    return $stmt->fetchAll();
}

function getTopProducts($limit = 10) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT p.*, 
               COUNT(oi.id) as order_count,
               SUM(oi.quantity) as total_sold,
               (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image
        FROM products p
        LEFT JOIN order_items oi ON p.id = oi.product_id
        WHERE p.status = 'published'
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    
    return $stmt->fetchAll();
}

function getSalesChartData($days = 30) {
    $db = Database::getInstance()->getConnection();
    
    $data = [];
    $labels = [];
    
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = toJalali($date, 'Y/m/d');
        
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(total_amount), 0) as total
            FROM orders
            WHERE DATE(created_at) = ? AND payment_status = 'paid'
        ");
        $stmt->execute([$date]);
        $data[] = $stmt->fetchColumn();
    }
    
    return [
        'labels' => $labels,
        'data' => $data
    ];
}

function getCategoryDistribution() {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->query("
        SELECT c.name, COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id AND p.status = 'published'
        WHERE c.status = 'active'
        GROUP BY c.id
        ORDER BY product_count DESC
        LIMIT 10
    ");
    
    $result = $stmt->fetchAll();
    
    $labels = [];
    $data = [];
    
    foreach ($result as $row) {
        $labels[] = $row['name'];
        $data[] = $row['product_count'];
    }
    
    return [
        'labels' => $labels,
        'data' => $data
    ];
}

function exportToCSV($data, $filename, $headers = []) {
    ob_clean();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename . '.csv');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

function logAdminAction($action, $description = '', $data = []) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        INSERT INTO logs (user_id, action, description, ip_address, user_agent, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $_SESSION['admin_id'] ?? null,
        $action,
        $description,
        getUserIP(),
        getUserAgent()
    ]);
}

function getAdminNotifications($limit = 10) {
    $db = Database::getInstance()->getConnection();
    
    $notifications = [];
    
    $low_stock = $db->query("
        SELECT id, name, stock, low_stock_alert
        FROM products
        WHERE stock <= low_stock_alert AND status = 'published'
        ORDER BY stock ASC
        LIMIT 5
    ")->fetchAll();
    
    foreach ($low_stock as $product) {
        $notifications[] = [
            'type' => 'warning',
            'title' => 'هشدار موجودی',
            'message' => 'موجودی محصول "' . $product['name'] . '" به ' . $product['stock'] . ' عدد رسیده است',
            'link' => BASE_URL . '/admin/products/edit.php?id=' . $product['id'],
            'time' => timeAgo($product['created_at'] ?? date('Y-m-d H:i:s'))
        ];
    }
    
    $pending_comments = $db->query("
        SELECT c.*, p.name as product_name
        FROM comments c
        JOIN products p ON c.product_id = p.id
        WHERE c.status = 'pending'
        ORDER BY c.created_at DESC
        LIMIT 5
    ")->fetchAll();
    
    foreach ($pending_comments as $comment) {
        $notifications[] = [
            'type' => 'info',
            'title' => 'نظر جدید',
            'message' => 'نظر جدیدی برای محصول "' . $comment['product_name'] . '" ثبت شده است',
            'link' => BASE_URL . '/admin/comments/view.php?id=' . $comment['id'],
            'time' => timeAgo($comment['created_at'])
        ];
    }
    
    $pending_orders = $db->query("
        SELECT o.id, o.order_number, CONCAT(u.first_name, ' ', u.last_name) as customer_name
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.status = 'pending'
        ORDER BY o.created_at DESC
        LIMIT 5
    ")->fetchAll();
    
    foreach ($pending_orders as $order) {
        $notifications[] = [
            'type' => 'primary',
            'title' => 'سفارش جدید',
            'message' => 'سفارش جدیدی از ' . $order['customer_name'] . ' ثبت شده است',
            'link' => BASE_URL . '/admin/orders/view.php?id=' . $order['id'],
            'time' => timeAgo($order['created_at'])
        ];
    }
    
    usort($notifications, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    return array_slice($notifications, 0, $limit);
}

function getPersianMonthName($month) {
    $months = [
        '01' => 'فروردین',
        '02' => 'اردیبهشت',
        '03' => 'خرداد',
        '04' => 'تیر',
        '05' => 'مرداد',
        '06' => 'شهریور',
        '07' => 'مهر',
        '08' => 'آبان',
        '09' => 'آذر',
        '10' => 'دی',
        '11' => 'بهمن',
        '12' => 'اسفند'
    ];
    
    return $months[$month] ?? $month;
}