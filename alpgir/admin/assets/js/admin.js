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
    // متغیرهای سراسری
    // ==================================================
    const body = document.body;
    const html = document.documentElement;
    
    // ==================================================
    // منوی سایدبار
    // ==================================================
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.admin-sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
            
            // تغییر آیکون
            const icon = sidebarToggle.querySelector('i');
            if (icon) {
                icon.classList.toggle('fa-chevron-right');
                icon.classList.toggle('fa-chevron-left');
            }
        });
        
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            const icon = sidebarToggle.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-chevron-right');
                icon.classList.add('fa-chevron-left');
            }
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
        
        const itemCheckboxes = document.querySelectorAll('.select-item');
        if (itemCheckboxes.length > 0) {
            itemCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const allChecked = Array.from(itemCheckboxes).every(cb => cb.checked);
                    const anyChecked = Array.from(itemCheckboxes).some(cb => cb.checked);
                    
                    selectAllCheckbox.checked = allChecked;
                    selectAllCheckbox.indeterminate = !allChecked && anyChecked;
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
            
            const actionNames = {
                'delete': 'حذف',
                'activate': 'فعال‌سازی',
                'deactivate': 'غیرفعال‌سازی',
                'approve': 'تایید',
                'reject': 'رد'
            };
            
            const actionName = actionNames[action] || action;
            
            showConfirm(
                `تایید عملیات`,
                `آیا از انجام عملیات "${actionName}" برای ${selectedItems.length} آیتم اطمینان دارید؟`,
                'warning',
                function() {
                    performBulkAction(action, selectedItems);
                }
            );
        });
    }
    
    async function performBulkAction(action, items) {
        showLoading();
        
        try {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('items', JSON.stringify(items));
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content);
            
            const response = await fetch('/alpgir/admin/ajax/bulk-action.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            hideLoading();
            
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
            hideLoading();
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
            const href = this.href;
            const itemName = this.dataset.name || 'این آیتم';
            
            showConfirm(
                'تأیید حذف',
                `آیا از حذف <strong>${itemName}</strong> اطمینان دارید؟`,
                'warning',
                function() {
                    window.location.href = href;
                }
            );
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
                if (!file.type.match('image.*')) {
                    showNotification('فایل انتخاب شده باید تصویر باشد', 'error');
                    this.value = '';
                    return;
                }
                
                if (file.size > 2 * 1024 * 1024) {
                    showNotification('حجم فایل نباید بیشتر از ۲ مگابایت باشد', 'error');
                    this.value = '';
                    return;
                }
                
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
    // حذف تصویر
    // ==================================================
    const removeImageBtns = document.querySelectorAll('.remove-image');
    removeImageBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const imageId = this.dataset.id;
            const container = this.closest('.image-preview');
            
            showConfirm(
                'حذف تصویر',
                'آیا از حذف این تصویر اطمینان دارید؟',
                'warning',
                function() {
                    if (imageId) {
                        deleteImage(imageId, container);
                    } else {
                        container.remove();
                    }
                }
            );
        });
    });
    
    async function deleteImage(imageId, container) {
        try {
            const formData = new FormData();
            formData.append('image_id', imageId);
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content);
            
            const response = await fetch('/alpgir/admin/ajax/delete-image.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                container.remove();
                showNotification('تصویر با موفقیت حذف شد', 'success');
            } else {
                showNotification(data.message || 'خطا در حذف تصویر', 'error');
            }
        } catch (error) {
            console.error('Delete image error:', error);
            showNotification('خطا در ارتباط با سرور', 'error');
        }
    }
    
    // ==================================================
    // جستجوی زنده در جداول
    // ==================================================
    const tableSearch = document.querySelector('.table-search');
    if (tableSearch) {
        let searchTimeout;
        
        tableSearch.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            
            searchTimeout = setTimeout(() => {
                const searchTerm = this.value.toLowerCase().trim();
                const tableRows = document.querySelectorAll('tbody tr');
                let visibleCount = 0;
                
                tableRows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm) || searchTerm === '') {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                });
                
                const noResultsRow = document.querySelector('.no-results-row');
                if (noResultsRow) {
                    if (visibleCount === 0) {
                        noResultsRow.style.display = '';
                    } else {
                        noResultsRow.style.display = 'none';
                    }
                }
            }, 300);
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
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    const closeModalBtns = document.querySelectorAll('.modal-close, .modal .btn-outline, .modal .btn-secondary');
    closeModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // ==================================================
    // ویرایش درجا
    // ==================================================
    const editableCells = document.querySelectorAll('[data-editable]');
    editableCells.forEach(cell => {
        cell.addEventListener('dblclick', function() {
            if (this.querySelector('input')) return;
            
            const currentValue = this.textContent.trim();
            const field = this.dataset.field;
            const id = this.dataset.id;
            const type = this.dataset.type || 'text';
            
            const input = document.createElement('input');
            input.type = type;
            input.value = currentValue;
            input.className = 'inline-edit';
            input.dataset.original = currentValue;
            
            this.innerHTML = '';
            this.appendChild(input);
            input.focus();
            
            input.addEventListener('blur', () => {
                const newValue = input.value.trim();
                if (newValue !== input.dataset.original) {
                    saveInlineEdit(id, field, newValue, this);
                } else {
                    this.textContent = currentValue;
                }
            });
            
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    input.blur();
                }
            });
            
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    this.textContent = currentValue;
                }
            });
        });
    });
    
    async function saveInlineEdit(id, field, value, element) {
        try {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('field', field);
            formData.append('value', value);
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content);
            
            const response = await fetch('/alpgir/admin/ajax/inline-edit.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                element.textContent = value;
                element.classList.add('highlight');
                setTimeout(() => {
                    element.classList.remove('highlight');
                }, 1000);
            } else {
                element.textContent = element.querySelector('input').dataset.original;
                showNotification(data.message || 'خطا در ذخیره تغییرات', 'error');
            }
        } catch (error) {
            console.error('Inline edit error:', error);
            element.textContent = element.querySelector('input').dataset.original;
            showNotification('خطا در ارتباط با سرور', 'error');
        }
    }
    
    // ==================================================
    // فیلتر تاریخ (در گزارشات)
    // ==================================================
    const dateRangeInputs = document.querySelectorAll('.date-range');
    if (dateRangeInputs.length > 0 && typeof flatpickr !== 'undefined') {
        flatpickr('.date-range', {
            locale: 'fa',
            dateFormat: 'Y/m/d',
            altFormat: 'Y/m/d',
            altInput: true,
            disableMobile: true
        });
    }
    
    // ==================================================
    // خروجی اکسل
    // ==================================================
    const exportExcelBtn = document.querySelector('.export-excel');
    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', function() {
            const table = document.querySelector(this.dataset.table || '.export-table');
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
                let text = col.innerText.replace(/"/g, '""');
                rowData.push('"' + text + '"');
            });
            csv.push(rowData.join(','));
        });
        
        const csvContent = '\uFEFF' + csv.join('\n');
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
    
    // ==================================================
    // خروجی PDF
    // ==================================================
    const exportPdfBtn = document.querySelector('.export-pdf');
    if (exportPdfBtn && typeof window.jspdf !== 'undefined') {
        exportPdfBtn.addEventListener('click', function() {
            const element = document.querySelector(this.dataset.element || '.print-content');
            const filename = this.dataset.filename || 'export';
            
            const opt = {
                margin: 1,
                filename: filename + '.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, letterRendering: true },
                jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save();
        });
    }
    
    // ==================================================
    // نوتیفیکیشن سفارشی
    // ==================================================
    window.showNotification = function(message, type = 'success', duration = 3000) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                text: message,
                icon: type,
                timer: duration,
                showConfirmButton: false,
                position: 'top-end',
                toast: true,
                timerProgressBar: true
            });
        } else {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 
                                 type === 'error' ? 'exclamation-circle' : 
                                 type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
                <span class="close"><i class="fas fa-times"></i></span>
            `;
            
            const container = document.querySelector('.notifications-container');
            if (!container) {
                const newContainer = document.createElement('div');
                newContainer.className = 'notifications-container';
                document.body.appendChild(newContainer);
                newContainer.appendChild(notification);
            } else {
                container.appendChild(notification);
            }
            
            const closeBtn = notification.querySelector('.close');
            closeBtn.addEventListener('click', () => notification.remove());
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }, duration);
        }
    };
    
    window.showConfirm = function(title, message, icon = 'warning', onConfirm) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                html: message,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'بله',
                cancelButtonText: 'انصراف'
            }).then((result) => {
                if (result.isConfirmed && onConfirm) {
                    onConfirm();
                }
            });
        } else {
            if (confirm(message) && onConfirm) {
                onConfirm();
            }
        }
    };
    
    window.showLoading = function() {
        const overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.innerHTML = '<div class="loading"></div>';
        document.body.appendChild(overlay);
    };
    
    window.hideLoading = function() {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) {
            overlay.remove();
        }
    };
    
    // ==================================================
    // افزودن کلاس‌های CSS پویا
    // ==================================================
    const style = document.createElement('style');
    style.textContent = `
        .notifications-container {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 400px;
        }
        
        .alert {
            animation: slideIn 0.3s ease;
            margin: 0;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .inline-edit {
            width: 100%;
            padding: 0.3rem 0.5rem;
            border: 1px solid #e67e22;
            border-radius: 8px;
            font-family: inherit;
            font-size: inherit;
        }
        
        .highlight {
            background: #fde9db;
            transition: background 0.3s;
        }
        
        [data-editable] {
            cursor: pointer;
            transition: background 0.2s;
        }
        
        [data-editable]:hover {
            background: #f1f5f9;
        }
    `;
    document.head.appendChild(style);
});