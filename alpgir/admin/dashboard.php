<?php
define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/functions.php';

$stats = getDashboardStats();
$recent_orders = getRecentOrders(5);
$recent_users = getRecentUsers(5);
$top_products = getTopProducts(5);
$sales_chart = getSalesChartData(30);
$category_distribution = getCategoryDistribution();
$notifications = getAdminNotifications();

logAdminAction('view_dashboard', 'مشاهده داشبورد مدیریت');
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-shopping-bag"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['total_products']); ?></h3>
            <p>کل محصولات</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +5%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['total_orders']); ?></h3>
            <p>کل سفارشات</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +12%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['total_users']); ?></h3>
            <p>کاربران فعال</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +8%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-comments"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo number_format($stats['total_comments']); ?></h3>
            <p>نظرات</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +3%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo formatPrice($stats['today_sales']); ?></h3>
            <p>فروش امروز</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +15%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-week"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo formatPrice($stats['week_sales']); ?></h3>
            <p>فروش هفته</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +7%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo formatPrice($stats['month_sales']); ?></h3>
            <p>فروش ماه</p>
        </div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i> +23%
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="stat-content">
            <h3><?php echo $stats['low_stock_products']; ?></h3>
            <p>موجودی کم</p>
        </div>
        <div class="stat-change negative">
            <i class="fas fa-arrow-down"></i> -2
        </div>
    </div>
</div>

<div class="charts-row">
    <div class="chart-card">
        <div class="chart-header">
            <h3><i class="fas fa-chart-line"></i> فروش ۳۰ روز اخیر</h3>
            <select onchange="refreshSalesChart(this.value)">
                <option value="7">هفته</option>
                <option value="30" selected>ماه</option>
                <option value="90">سه ماه</option>
                <option value="365">سال</option>
            </select>
        </div>
        <div class="chart-container">
            <canvas id="salesChart"></canvas>
        </div>
    </div>
    
    <div class="chart-card">
        <div class="chart-header">
            <h3><i class="fas fa-chart-pie"></i> توزیع دسته‌بندی‌ها</h3>
        </div>
        <div class="chart-container">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h3><i class="fas fa-clock"></i> آخرین سفارشات</h3>
        <div class="table-actions">
            <a href="<?php echo BASE_URL; ?>/admin/orders/index.php" class="btn btn-sm btn-outline">مشاهده همه</a>
        </div>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>شماره سفارش</th>
                    <th>مشتری</th>
                    <th>تاریخ</th>
                    <th>مبلغ</th>
                    <th>وضعیت</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_orders as $order): ?>
                <tr>
                    <td><strong><?php echo $order['order_number']; ?></strong></td>
                    <td><?php echo htmlspecialchars($order['customer_name'] ?? 'مهمان'); ?></td>
                    <td><?php echo toJalali($order['created_at'], 'Y/m/d H:i'); ?></td>
                    <td><?php echo formatPrice($order['final_amount']); ?></td>
                    <td><?php echo getStatusBadge($order['status']); ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="<?php echo BASE_URL; ?>/admin/orders/view.php?id=<?php echo $order['id']; ?>" class="action-btn view" title="مشاهده">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/admin/orders/edit.php?id=<?php echo $order['id']; ?>" class="action-btn edit" title="ویرایش">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($recent_orders)): ?>
                <tr>
                    <td colspan="6" class="text-center">هیچ سفارشی یافت نشد</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem;">
    <div class="table-container">
        <div class="table-header">
            <h3><i class="fas fa-users"></i> کاربران جدید</h3>
            <div class="table-actions">
                <a href="<?php echo BASE_URL; ?>/admin/users/index.php" class="btn btn-sm btn-outline">مشاهده همه</a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>کاربر</th>
                        <th>ایمیل</th>
                        <th>تاریخ ثبت‌نام</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo toJalali($user['created_at'], 'Y/m/d'); ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="<?php echo BASE_URL; ?>/admin/users/view.php?id=<?php echo $user['id']; ?>" class="action-btn view">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>/admin/users/edit.php?id=<?php echo $user['id']; ?>" class="action-btn edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($recent_users)): ?>
                    <tr>
                        <td colspan="4" class="text-center">هیچ کاربری یافت نشد</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="table-container">
        <div class="table-header">
            <h3><i class="fas fa-fire"></i> پرفروش‌ترین محصولات</h3>
            <div class="table-actions">
                <a href="<?php echo BASE_URL; ?>/admin/reports/products.php" class="btn btn-sm btn-outline">گزارش کامل</a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>محصول</th>
                        <th>تعداد فروش</th>
                        <th>موجودی</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_products as $product): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo number_format($product['total_sold'] ?? 0); ?></td>
                        <td>
                            <?php if ($product['stock'] <= $product['low_stock_alert']): ?>
                            <span class="status-badge status-rejected"><?php echo $product['stock']; ?></span>
                            <?php else: ?>
                            <?php echo $product['stock']; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="<?php echo BASE_URL; ?>/admin/products/view.php?id=<?php echo $product['id']; ?>" class="action-btn view">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>/admin/products/edit.php?id=<?php echo $product['id']; ?>" class="action-btn edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($top_products)): ?>
                    <tr>
                        <td colspan="4" class="text-center">هیچ محصولی یافت نشد</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div style="margin-top: 1.5rem;">
    <div class="table-container">
        <div class="table-header">
            <h3><i class="fas fa-bell"></i> اعلان‌ها</h3>
        </div>
        
        <div style="display: flex; flex-direction: column; gap: 0.8rem;">
            <?php foreach ($notifications as $notification): ?>
            <a href="<?php echo $notification['link']; ?>" class="notification-item" style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f8fafc; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s;">
                <div style="width: 40px; height: 40px; background: <?php 
                    echo $notification['type'] == 'warning' ? '#fef3c7' : 
                         ($notification['type'] == 'info' ? '#dbeafe' : '#fde9db'); 
                ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-<?php 
                        echo $notification['type'] == 'warning' ? 'exclamation-triangle' : 
                             ($notification['type'] == 'info' ? 'info-circle' : 'shopping-cart'); 
                    ?>" style="color: <?php 
                        echo $notification['type'] == 'warning' ? '#f59e0b' : 
                             ($notification['type'] == 'info' ? '#3b82f6' : '#e67e22'); 
                    ?>;"></i>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin-bottom: 0.2rem;"><?php echo $notification['title']; ?></h4>
                    <p style="color: #64748b;"><?php echo $notification['message']; ?></p>
                </div>
                <div style="color: #94a3b8; font-size: 0.85rem;">
                    <?php echo $notification['time']; ?>
                </div>
            </a>
            <?php endforeach; ?>
            
            <?php if (empty($notifications)): ?>
            <p class="text-center" style="color: #64748b; padding: 2rem;">هیچ اعلانی وجود ندارد</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($sales_chart['labels']); ?>,
            datasets: [{
                label: 'فروش (تومان)',
                data: <?php echo json_encode($sales_chart['data']); ?>,
                borderColor: '#e67e22',
                backgroundColor: 'rgba(230, 126, 34, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: '#e67e22',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'فروش: ' + new Intl.NumberFormat('fa-IR').format(context.raw) + ' تومان';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('fa-IR').format(value);
                        }
                    }
                }
            }
        }
    });
    
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const categoryChart = new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($category_distribution['labels']); ?>,
            datasets: [{
                data: <?php echo json_encode($category_distribution['data']); ?>,
                backgroundColor: [
                    '#e67e22',
                    '#f59e0b',
                    '#10b981',
                    '#3b82f6',
                    '#8b5cf6',
                    '#ec4899',
                    '#6366f1',
                    '#14b8a6',
                    '#f97316',
                    '#6b7280'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: {
                            family: 'Vazirmatn'
                        }
                    }
                }
            }
        }
    });
    
    function refreshSalesChart(days) {
        fetch(`<?php echo BASE_URL; ?>/admin/ajax/get-sales-data.php?days=${days}`)
            .then(response => response.json())
            .then(data => {
                salesChart.data.labels = data.labels;
                salesChart.data.datasets[0].data = data.data;
                salesChart.update();
            });
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>