/**
 * =====================================================
 *    فایل JavaScript سبد خرید آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

'use strict';

class ShoppingCart {
    constructor() {
        this.cartItems = document.querySelectorAll('.cart-item');
        this.cartTotal = document.querySelector('.cart-total');
        this.cartCount = document.querySelector('.cart-count');
        this.init();
    }
    
    init() {
        if (this.cartItems.length > 0) {
            this.setupQuantityButtons();
            this.setupRemoveButtons();
            this.setupCouponForm();
        }
    }
    
    // ==================================================
    // مدیریت تعداد محصولات
    // ==================================================
    setupQuantityButtons() {
        this.cartItems.forEach(item => {
            const decreaseBtn = item.querySelector('.quantity-decrease');
            const increaseBtn = item.querySelector('.quantity-increase');
            const quantityInput = item.querySelector('.quantity-input');
            const itemId = item.dataset.id;
            
            if (decreaseBtn && increaseBtn && quantityInput) {
                decreaseBtn.addEventListener('click', () => {
                    let quantity = parseInt(quantityInput.value);
                    if (quantity > 1) {
                        quantity--;
                        quantityInput.value = quantity;
                        this.updateCartItem(itemId, quantity);
                    }
                });
                
                increaseBtn.addEventListener('click', () => {
                    let quantity = parseInt(quantityInput.value);
                    quantity++;
                    quantityInput.value = quantity;
                    this.updateCartItem(itemId, quantity);
                });
                
                quantityInput.addEventListener('change', () => {
                    let quantity = parseInt(quantityInput.value);
                    if (quantity < 1) {
                        quantity = 1;
                        quantityInput.value = 1;
                    }
                    this.updateCartItem(itemId, quantity);
                });
            }
        });
    }
    
    // ==================================================
    // به‌روزرسانی آیتم سبد خرید
    // ==================================================
    async updateCartItem(itemId, quantity) {
        const item = document.querySelector(`.cart-item[data-id="${itemId}"]`);
        const priceElement = item.querySelector('.item-price');
        const subtotalElement = item.querySelector('.item-subtotal');
        const originalPrice = parseFloat(priceElement.dataset.price);
        
        // نمایش حالت لودینگ
        item.classList.add('updating');
        
        try {
            const formData = new FormData();
            formData.append('item_id', itemId);
            formData.append('quantity', quantity);
            
            const response = await fetch('/alpgir/ajax/update-cart.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // به‌روزرسانی قیمت
                const newSubtotal = originalPrice * quantity;
                subtotalElement.textContent = this.formatPrice(newSubtotal);
                
                // به‌روزرسانی جمع کل
                this.updateCartTotal();
                
                // نمایش نوتیفیکیشن
                this.showNotification('سبد خرید به‌روزرسانی شد', 'success');
            } else {
                this.showNotification(data.message || 'خطا در به‌روزرسانی', 'error');
                // بازگرداندن به مقدار قبلی
                quantityInput.value = data.oldQuantity;
            }
        } catch (error) {
            console.error('Update cart error:', error);
            this.showNotification('خطا در ارتباط با سرور', 'error');
        } finally {
            item.classList.remove('updating');
        }
    }
    
    // ==================================================
    // حذف آیتم از سبد خرید
    // ==================================================
    setupRemoveButtons() {
        const removeButtons = document.querySelectorAll('.remove-item');
        
        removeButtons.forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                const item = btn.closest('.cart-item');
                const itemId = item.dataset.id;
                const itemName = item.querySelector('.item-name').textContent;
                
                // تأیید حذف
                const confirmed = await this.confirmDelete(itemName);
                
                if (confirmed) {
                    await this.removeCartItem(itemId, item);
                }
            });
        });
    }
    
    async removeCartItem(itemId, itemElement) {
        // انیمیشن حذف
        itemElement.style.transform = 'translateX(-100%)';
        itemElement.style.opacity = '0';
        
        try {
            const formData = new FormData();
            formData.append('item_id', itemId);
            
            const response = await fetch('/alpgir/ajax/remove-from-cart.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                setTimeout(() => {
                    itemElement.remove();
                    this.updateCartTotal();
                    this.updateCartCount(data.cart_count);
                    
                    if (data.cart_count === 0) {
                        this.showEmptyCart();
                    }
                }, 300);
                
                this.showNotification('محصول از سبد خرید حذف شد', 'success');
            } else {
                // برگرداندن انیمیشن
                itemElement.style.transform = '';
                itemElement.style.opacity = '';
                this.showNotification(data.message || 'خطا در حذف محصول', 'error');
            }
        } catch (error) {
            console.error('Remove item error:', error);
            itemElement.style.transform = '';
            itemElement.style.opacity = '';
            this.showNotification('خطا در ارتباط با سرور', 'error');
        }
    }
    
    // ==================================================
    // محاسبه جمع کل
    // ==================================================
    updateCartTotal() {
        const subtotals = document.querySelectorAll('.item-subtotal');
        let total = 0;
        
        subtotals.forEach(subtotal => {
            const price = parseFloat(subtotal.textContent.replace(/[^\d]/g, ''));
            total += price;
        });
        
        const shippingCost = parseFloat(document.querySelector('.shipping-cost')?.dataset.cost || 0);
        const discount = parseFloat(document.querySelector('.discount-amount')?.dataset.discount || 0);
        const finalTotal = total + shippingCost - discount;
        
        // به‌روزرسانی نمایش
        const totalElement = document.querySelector('.cart-total-amount');
        if (totalElement) {
            totalElement.textContent = this.formatPrice(finalTotal);
        }
        
        // ذخیره در localStorage
        this.saveCartToStorage(total, shippingCost, discount);
    }
    
    // ==================================================
    // فرم کد تخفیف
    // ==================================================
    setupCouponForm() {
        const couponForm = document.querySelector('.coupon-form');
        
        if (couponForm) {
            couponForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const couponInput = couponForm.querySelector('.coupon-input');
                const couponCode = couponInput.value.trim();
                
                if (!couponCode) {
                    this.showNotification('لطفاً کد تخفیف را وارد کنید', 'warning');
                    return;
                }
                
                const submitBtn = couponForm.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                
                // نمایش حالت لودینگ
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                submitBtn.disabled = true;
                
                try {
                    const formData = new FormData();
                    formData.append('coupon', couponCode);
                    
                    const response = await fetch('/alpgir/ajax/apply-coupon.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        this.showNotification('کد تخفیف با موفقیت اعمال شد', 'success');
                        this.updateDiscountDisplay(data.discount);
                        couponInput.value = '';
                    } else {
                        this.showNotification(data.message || 'کد تخفیف معتبر نیست', 'error');
                    }
                } catch (error) {
                    console.error('Coupon error:', error);
                    this.showNotification('خطا در ارتباط با سرور', 'error');
                } finally {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }
            });
        }
    }
    
    // ==================================================
    // متدهای کمکی
    // ==================================================
    
    formatPrice(price) {
        return new Intl.NumberFormat('fa-IR').format(price) + ' تومان';
    }
    
    confirmDelete(itemName) {
        return new Promise((resolve) => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'حذف محصول',
                    html: `آیا از حذف <strong>${itemName}</strong> از سبد خرید اطمینان دارید؟`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'بله، حذف شود',
                    cancelButtonText: 'انصراف'
                }).then((result) => {
                    resolve(result.isConfirmed);
                });
            } else {
                resolve(confirm(`آیا از حذف ${itemName} از سبد خرید اطمینان دارید؟`));
            }
        });
    }
    
    showEmptyCart() {
        const cartContainer = document.querySelector('.cart-container');
        if (cartContainer) {
            cartContainer.innerHTML = `
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>سبد خرید شما خالی است</h3>
                    <p>برای مشاهده محصولات بیشتر به فروشگاه مراجعه کنید</p>
                    <a href="/alpgir/shop.php" class="btn">مشاهده فروشگاه</a>
                </div>
            `;
        }
    }
    
    updateCartCount(count) {
        if (this.cartCount) {
            this.cartCount.textContent = count;
            if (count === 0) {
                this.cartCount.style.display = 'none';
            } else {
                this.cartCount.style.display = 'flex';
            }
        }
    }
    
    updateDiscountDisplay(discount) {
        const discountElement = document.querySelector('.discount-amount');
        if (discountElement) {
            discountElement.textContent = '-' + this.formatPrice(discount);
            discountElement.classList.add('highlight');
            
            setTimeout(() => {
                discountElement.classList.remove('highlight');
            }, 1000);
        }
        
        this.updateCartTotal();
    }
    
    saveCartToStorage(total, shipping, discount) {
        const cartData = {
            total: total,
            shipping: shipping,
            discount: discount,
            timestamp: Date.now()
        };
        localStorage.setItem('cartTotals', JSON.stringify(cartData));
    }
    
    showNotification(message, type) {
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type);
        } else {
            alert(message);
        }
    }
}

// مقداردهی اولیه
document.addEventListener('DOMContentLoaded', () => {
    new ShoppingCart();
});