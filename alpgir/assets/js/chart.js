/**
 * =====================================================
 *    فایل نمودارهای مدیریت آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

'use strict';

class AdminCharts {
    constructor() {
        this.charts = {};
        this.init();
    }
    
    init() {
        this.loadChartData();
    }
    
    async loadChartData() {
        try {
            const response = await fetch('/alpgir/admin/ajax/get-chart-data.php');
            const data = await response.json();
            
            this.createSalesChart(data.sales);
            this.createCategoryChart(data.categories);
            this.createTopProductsChart(data.topProducts);
            this.createUsersChart(data.users);
        } catch (error) {
            console.error('Chart data loading error:', error);
        }
    }
    
    createSalesChart(data) {
        const ctx = document.getElementById('salesChart')?.getContext('2d');
        if (!ctx) return;
        
        this.charts.sales = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'فروش (تومان)',
                    data: data.values,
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
                        backgroundColor: '#1e293b',
                        titleColor: '#fff',
                        bodyColor: '#cbd5e1',
                        borderColor: '#334155',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return 'فروش: ' + this.formatPrice(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0',
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return this.formatPrice(value, true);
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
    
    createCategoryChart(data) {
        const ctx = document.getElementById('categoryChart')?.getContext('2d');
        if (!ctx) return;
        
        this.charts.category = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.values,
                    backgroundColor: [
                        '#e67e22',
                        '#f59e0b',
                        '#10b981',
                        '#3b82f6',
                        '#8b5cf6',
                        '#ec4899'
                    ],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                family: 'Vazirmatn',
                                size: 12
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.raw;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${context.label}: ${percentage}% (${this.formatPrice(value)})`;
                            }
                        }
                    }
                }
            }
        });
    }
    
    createTopProductsChart(data) {
        const ctx = document.getElementById('topProductsChart')?.getContext('2d');
        if (!ctx) return;
        
        this.charts.topProducts = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'تعداد فروش',
                    data: data.values,
                    backgroundColor: '#e67e22',
                    borderRadius: 6,
                    barPercentage: 0.6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'تعداد: ' + context.raw;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            color: '#e2e8f0'
                        }
                    },
                    y: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
    
    createUsersChart(data) {
        const ctx = document.getElementById('usersChart')?.getContext('2d');
        if (!ctx) return;
        
        this.charts.users = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'کاربران جدید',
                        data: data.newUsers,
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderWidth: 3,
                        tension: 0.3
                    },
                    {
                        label: 'کاربران فعال',
                        data: data.activeUsers,
                        borderColor: '#e67e22',
                        backgroundColor: 'transparent',
                        borderWidth: 3,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e2e8f0'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
    
    // ==================================================
    // به‌روزرسانی نمودارها
    // ==================================================
    async refreshCharts() {
        try {
            const response = await fetch('/alpgir/admin/ajax/get-chart-data.php?refresh=1');
            const data = await response.json();
            
            if (this.charts.sales) {
                this.charts.sales.data.labels = data.sales.labels;
                this.charts.sales.data.datasets[0].data = data.sales.values;
                this.charts.sales.update();
            }
            
            if (this.charts.category) {
                this.charts.category.data.labels = data.categories.labels;
                this.charts.category.data.datasets[0].data = data.categories.values;
                this.charts.category.update();
            }
            
            if (this.charts.topProducts) {
                this.charts.topProducts.data.labels = data.topProducts.labels;
                this.charts.topProducts.data.datasets[0].data = data.topProducts.values;
                this.charts.topProducts.update();
            }
            
            if (this.charts.users) {
                this.charts.users.data.labels = data.users.labels;
                this.charts.users.data.datasets[0].data = data.users.newUsers;
                this.charts.users.data.datasets[1].data = data.users.activeUsers;
                this.charts.users.update();
            }
        } catch (error) {
            console.error('Charts refresh error:', error);
        }
    }
    
    // ==================================================
    // فرمت‌کننده قیمت
    // ==================================================
    formatPrice(price, shorten = false) {
        if (shorten) {
            if (price >= 1000000) {
                return (price / 1000000).toFixed(1) + 'M';
            } else if (price >= 1000) {
                return (price / 1000).toFixed(0) + 'K';
            }
        }
        
        return new Intl.NumberFormat('fa-IR').format(price);
    }
}

// ==================================================
// مقداردهی اولیه
// ==================================================
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.admin-main')) {
        window.adminCharts = new AdminCharts();
        
        // به‌روزرسانی خودکار هر ۵ دقیقه
        setInterval(() => {
            window.adminCharts.refreshCharts();
        }, 300000);
    }
});