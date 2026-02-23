/**
 * =====================================================
 *    فایل JavaScript پنل مدیریت آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', function() {
    
    // ==================================================
    // منوی سایدبار
    // ==================================================
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.admin-sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // بازیابی وضعیت ذخیره شده
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
        }
    }
    
    // ==================================================
    // نمودارها
    // ==================================================
    if (typeof Chart !== 'undefined') {
        // نمودار فروش ماهانه
        const salesCtx = document.getElementById('salesChart')?.getContext('2d');
        if (salesCtx) {
            new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
                    datasets: [{
                        label: 'فروش (میلیون تومان)',
                        data: [12, 19, 15, 22, 28, 35, 42, 38, 45, 52, 58, 63],
                        borderColor: '#e67e22',
                        backgroundColor: 'rgba(230, 126, 34, 0.1)',
                        tension: 0.4,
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
                                    return context.raw + ' میلیون تومان';
                                }
                            }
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
        
        // نمودار محصولات پرفروش
        const productsCtx = document.getElementById('productsChart')?.getContext('2d');
        if (productsCtx) {
            new Chart(productsCtx, {
                type: 'doughnut',
                data: {
                    labels: ['کوله پشتی', 'کفش', 'لباس', 'چراغ', 'طناب'],
                    datasets: [{
                        data: [35, 25, 20, 12, 8],
                        backgroundColor: [
                            '#e67e22',
                            '#f59e0b',
                            '#10b981',
                            '#3b82f6',
                            '#8b5cf6'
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
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.raw + '%';
                                }
                            }
                        }
                    }
                }
            });
        }
    }
    
    // ==================================================
    // انتخاب همه / لغو انتخاب همه
    // ==================================================
    const selectAllCheckbox = document.querySelector('.select-all');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.select-item');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // بروزرسانی وضعیت select-all
        const itemCheckboxes = document.querySelectorAll('.select-item');
        if (itemCheckboxes.length > 0) {
            itemCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const allChecked = Array.from(itemCheckboxes).every(cb => cb.checked);
                    selectAllCheckbox.checked = allChecked;
                    selectAllCheckbox.indeterminate = !allChecked && Array.from(itemCheckboxes).some(cb => cb.checked);
                });
            });
        }
    }
    
    // ==================================================
    // اعمال عملیات گروهی
    // ==================================================
    const bulkActionBtn = document.querySelector('.bulk-action-btn');
    if (bulkActionBtn) {
        bulkActionBtn.addEventListener('click', function() {
            const action = document.querySelector('.bulk-action-select')?.value;
            const selectedItems = Array.from(document.querySelectorAll('.select-item:checked'))
                .map(cb => cb.value);
            
            if (!action) {
                showNotification('لطفاً یک عملیات را انتخاب کنید', 'warning');
                return;
            }
            
            if (selectedItems.length === 0) {
                showNotification('لطفاً حداقل یک آیتم را انتخاب کنید', 'warning');
                return;
            }
            
            if (confirm(`آیا از انجام عملیات "${action}" برای ${selectedItems.length} آیتم اطمینان دارید؟`)) {
                // ارسال درخواست AJAX
                performBulkAction(action, selectedItems);
            }
        });
    }
    
    async function performBulkAction(action, items) {
        try {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('items', JSON.stringify(items));
            
            const response = await fetch('/alpgir/admin/ajax/bulk-action.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('عملیات با موفقیت انجام شد', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showNotification(data.message || 'خطا در انجام عملیات', 'error');
            }
        } catch (error) {
            console.error('Bulk action error:', error);
            showNotification('خطا در ارتباط با سرور', 'error');
        }
    }
    
    // ==================================================
    // تایید قبل از حذف
    // ==================================================
    const deleteButtons = document.querySelectorAll('.delete-btn, .action-btn.delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const itemName = this.dataset.name || 'این آیتم';
            
            Swal.fire({
                title: 'تأیید حذف',
                html: `آیا از حذف <strong>${itemName}</strong> اطمینان دارید؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'بله، حذف شود',
                cancelButtonText: 'انصراف'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = this.href;
                }
            });
        });
    });
    
    // ==================================================
    // نمایش/مخفی کردن رمز عبور
    // ==================================================
    const togglePasswordBtns = document.querySelectorAll('.toggle-password');
    togglePasswordBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const targetId = this.dataset.target;
            const input = document.getElementById(targetId);
            
            if (input) {
                const type = input.type === 'password' ? 'text' : 'password';
                input.type = type;
                
                // تغییر آیکون
                const icon = this.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                }
            }
        });
    });
    
    // ==================================================
    // پیش‌نمایش آپلود تصویر
    // ==================================================
    const imageInputs = document.querySelectorAll('.image-upload');
    imageInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                const previewId = this.dataset.preview;
                const previewElement = document.getElementById(previewId);
                
                reader.onload = function(e) {
                    if (previewElement) {
                        previewElement.src = e.target.result;
                        previewElement.style.display = 'block';
                    }
                };
                
                reader.readAsDataURL(file);
            }
        });
    });
    
    // ==================================================
    // جستجوی زنده در جداول
    // ==================================================
    const tableSearch = document.querySelector('.table-search');
    if (tableSearch) {
        tableSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('tbody tr');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
    
    // ==================================================
    // مودال‌ها
    // ==================================================
    const modalTriggers = document.querySelectorAll('[data-modal]');
    const modals = document.querySelectorAll('.modal');
    
    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function() {
            const modalId = this.dataset.modal;
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('active');
            }
        });
    });
    
    // بستن مودال
    const closeModalBtns = document.querySelectorAll('.modal-close, .modal .btn-outline');
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('active');
            }
        });
    });
    
    // بستن با کلیک بیرون
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
    
    // ==================================================
    // ویرایش درجا (inline edit)
    // ==================================================
    const editableCells = document.querySelectorAll('[data-editable]');
    editableCells.forEach(cell => {
        cell.addEventListener('dblclick', function() {
            const currentValue = this.textContent.trim();
            const input = document.createElement('input');
            input.type = 'text';
            input.value = currentValue;
            input.className = 'inline-edit';
            
            this.innerHTML = '';
            this.appendChild(input);
            input.focus();
            
            input.addEventListener('blur', () => {
                this.textContent = input.value;
                // ارسال به سرور
                saveInlineEdit(this.dataset.id, this.dataset.field, input.value);
            });
            
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    input.blur();
                }
            });
        });
    });
    
    async function saveInlineEdit(id, field, value) {
        try {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('field', field);
            formData.append('value', value);
            
            const response = await fetch('/alpgir/admin/ajax/inline-edit.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('تغییرات با موفقیت ذخیره شد', 'success');
            } else {
                showNotification('خطا در ذخیره تغییرات', 'error');
            }
        } catch (error) {
            console.error('Inline edit error:', error);
            showNotification('خطا در ارتباط با سرور', 'error');
        }
    }
    
    // ==================================================
    // فیلتر تاریخ (در گزارشات)
    // ==================================================
    const dateRangeInputs = document.querySelectorAll('.date-range');
    if (dateRangeInputs.length > 0) {
        // مقداردهی اولیه با flatpickr اگر موجود باشد
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.date-range', {
                locale: 'fa',
                dateFormat: 'Y/m/d',
                altFormat: 'Y/m/d',
                altInput: true
            });
        }
    }
    
    // ==================================================
    // نوتیفیکیشن سفارشی
    // ==================================================
    function showNotification(message, type = 'success', duration = 3000) {
        // استفاده از SweetAlert2 اگر موجود باشد
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                text: message,
                icon: type,
                timer: duration,
                showConfirmButton: false,
                position: 'top-end',
                toast: true
            });
        } else {
            // فال‌بک
            alert(message);
        }
    }
    
    // ==================================================
    // بارگذاری داده‌های نمودار با AJAX
    // ==================================================
    async function loadChartData(chartId, url) {
        try {
            const response = await fetch(url);
            const data = await response.json();
            
            const chart = Chart.getChart(chartId);
            if (chart) {
                chart.data = data;
                chart.update();
            }
        } catch (error) {
            console.error('Chart data loading error:', error);
        }
    }
    
    // ==================================================
    // خروجی اکسل
    // ==================================================
    const exportExcelBtn = document.querySelector('.export-excel');
    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', function() {
            const table = document.querySelector('.export-table');
            if (table) {
                exportToExcel(table, this.dataset.filename || 'export');
            }
        });
    }
    
    function exportToExcel(table, filename) {
        const rows = table.querySelectorAll('tr');
        let csv = [];
        
        rows.forEach(row => {
            const cols = row.querySelectorAll('td, th');
            const rowData = [];
            cols.forEach(col => {
                rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
            });
            csv.push(rowData.join(','));
        });
        
        const csvContent = '\uFEFF' + csv.join('\n'); // BOM for Persian
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', filename + '.csv');
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
});