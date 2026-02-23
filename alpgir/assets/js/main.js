/**
 * =====================================================
 *    فایل اصلی JavaScript فروشگاه آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

'use strict';

// انتظار برای بارگذاری کامل DOM
document.addEventListener('DOMContentLoaded', function() {
    
    // ==================================================
    // متغیرهای سراسری
    // ==================================================
    const body = document.body;
    const html = document.documentElement;
    let isMobile = window.innerWidth <= 768;
    let isTablet = window.innerWidth <= 1024 && window.innerWidth > 768;
    
    // ==================================================
    // منوی همبرگری موبایل
    // ==================================================
    const hamburger = document.querySelector('.hamburger');
    const nav = document.querySelector('.nav');
    
    if (hamburger) {
        hamburger.addEventListener('click', function(e) {
            e.stopPropagation();
            nav.classList.toggle('active');
            hamburger.classList.toggle('active');
            
            // تغییر آیکون همبرگر
            const icon = hamburger.querySelector('i');
            if (icon) {
                if (nav.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            }
        });
        
        // بستن منو با کلیک بیرون
        document.addEventListener('click', function(e) {
            if (nav && nav.classList.contains('active') && 
                !nav.contains(e.target) && 
                !hamburger.contains(e.target)) {
                nav.classList.remove('active');
                const icon = hamburger.querySelector('i');
                if (icon) {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            }
        });
    }
    
    // ==================================================
    // اسلایدشو
    // ==================================================
    class Slideshow {
        constructor() {
            this.slides = document.querySelectorAll('.slide');
            this.dots = document.querySelectorAll('.dot');
            this.prevBtn = document.querySelector('.prev');
            this.nextBtn = document.querySelector('.next');
            this.currentSlide = 0;
            this.slideInterval = null;
            this.intervalTime = 5000;
            
            if (this.slides.length > 0) {
                this.init();
            }
        }
        
        init() {
            // تنظیم ایونت‌ها
            if (this.prevBtn) {
                this.prevBtn.addEventListener('click', () => this.prevSlide());
            }
            
            if (this.nextBtn) {
                this.nextBtn.addEventListener('click', () => this.nextSlide());
            }
            
            // ایونت برای دات‌ها
            if (this.dots.length > 0) {
                this.dots.forEach((dot, index) => {
                    dot.addEventListener('click', () => this.goToSlide(index));
                });
            }
            
            // شروع اسلایدشو خودکار
            this.startAutoPlay();
            
            // توقف اتوپلی با هاور
            const slideshow = document.querySelector('.slideshow-container');
            if (slideshow) {
                slideshow.addEventListener('mouseenter', () => this.stopAutoPlay());
                slideshow.addEventListener('mouseleave', () => this.startAutoPlay());
            }
        }
        
        showSlide(index) {
            // مدیریت ایندکس
            if (index >= this.slides.length) {
                this.currentSlide = 0;
            } else if (index < 0) {
                this.currentSlide = this.slides.length - 1;
            } else {
                this.currentSlide = index;
            }
            
            // مخفی کردن همه اسلایدها
            this.slides.forEach(slide => {
                slide.classList.remove('active');
            });
            
            // آپدیت دات‌ها
            if (this.dots.length > 0) {
                this.dots.forEach(dot => {
                    dot.classList.remove('active');
                });
                this.dots[this.currentSlide].classList.add('active');
            }
            
            // نمایش اسلاید فعلی
            this.slides[this.currentSlide].classList.add('active');
        }
        
        nextSlide() {
            this.showSlide(this.currentSlide + 1);
        }
        
        prevSlide() {
            this.showSlide(this.currentSlide - 1);
        }
        
        goToSlide(index) {
            this.showSlide(index);
        }
        
        startAutoPlay() {
            if (this.slideInterval) {
                clearInterval(this.slideInterval);
            }
            this.slideInterval = setInterval(() => {
                this.nextSlide();
            }, this.intervalTime);
        }
        
        stopAutoPlay() {
            if (this.slideInterval) {
                clearInterval(this.slideInterval);
                this.slideInterval = null;
            }
        }
    }
    
    // مقداردهی اولیه اسلایدشو
    new Slideshow();
    
    // ==================================================
    // مدیریت سبد خرید با AJAX
    // ==================================================
    class CartManager {
        constructor() {
            this.addToCartButtons = document.querySelectorAll('.add-to-cart');
            this.cartCountElement = document.querySelector('.cart-count');
            this.init();
        }
        
        init() {
            if (this.addToCartButtons.length > 0) {
                this.addToCartButtons.forEach(button => {
                    button.addEventListener('click', (e) => this.handleAddToCart(e));
                });
            }
        }
        
        async handleAddToCart(e) {
            e.preventDefault();
            const button = e.currentTarget;
            const productId = button.dataset.productId;
            const quantity = button.dataset.quantity || 1;
            
            // نمایش حالت لودینگ
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;
            
            try {
                const response = await this.sendRequest(productId, quantity);
                
                if (response.success) {
                    this.updateCartCount(response.cart_count);
                    this.showNotification('محصول با موفقیت به سبد خرید اضافه شد', 'success');
                    
                    // انیمیشن برای دکمه
                    button.innerHTML = '<i class="fas fa-check"></i>';
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.disabled = false;
                    }, 1000);
                } else {
                    this.showNotification(response.message || 'خطا در افزودن به سبد خرید', 'error');
                    button.innerHTML = originalText;
                    button.disabled = false;
                }
            } catch (error) {
                console.error('Error:', error);
                this.showNotification('خطا در ارتباط با سرور', 'error');
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }
        
        async sendRequest(productId, quantity) {
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            
            const response = await fetch('/alpgir/ajax/add-to-cart.php', {
                method: 'POST',
                body: formData
            });
            
            return await response.json();
        }
        
        updateCartCount(count) {
            if (this.cartCountElement) {
                this.cartCountElement.textContent = count;
                this.cartCountElement.classList.add('pulse');
                
                setTimeout(() => {
                    this.cartCountElement.classList.remove('pulse');
                }, 300);
            } else {
                // ایجاد المان جدید اگر وجود نداشت
                const cartIcon = document.querySelector('.cart-icon');
                if (cartIcon && count > 0) {
                    const span = document.createElement('span');
                    span.className = 'cart-count';
                    span.textContent = count;
                    cartIcon.appendChild(span);
                    this.cartCountElement = span;
                }
            }
        }
    }
    
    // ==================================================
    // مدیریت لیست علاقه‌مندی‌ها
    // ==================================================
    class WishlistManager {
        constructor() {
            this.wishlistButtons = document.querySelectorAll('.add-to-wishlist');
            this.init();
        }
        
        init() {
            if (this.wishlistButtons.length > 0) {
                this.wishlistButtons.forEach(button => {
                    button.addEventListener('click', (e) => this.handleWishlist(e));
                    
                    // بررسی وضعیت اولیه (اگر محصول در لیست علاقه‌مندی‌هاست)
                    const productId = button.dataset.productId;
                    if (this.isInWishlist(productId)) {
                        this.setActiveState(button, true);
                    }
                });
            }
        }
        
        async handleWishlist(e) {
            e.preventDefault();
            const button = e.currentTarget;
            const productId = button.dataset.productId;
            const isActive = button.classList.contains('active');
            
            // نمایش حالت لودینگ
            const originalIcon = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            button.disabled = true;
            
            try {
                const response = await this.sendRequest(productId, isActive ? 'remove' : 'add');
                
                if (response.success) {
                    if (isActive) {
                        this.setActiveState(button, false);
                        this.showNotification('محصول از علاقه‌مندی‌ها حذف شد', 'info');
                    } else {
                        this.setActiveState(button, true);
                        this.showNotification('محصول به علاقه‌مندی‌ها اضافه شد', 'success');
                        
                        // ذخیره در localStorage
                        this.saveToWishlist(productId);
                    }
                } else {
                    this.showNotification(response.message || 'خطا در عملیات', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                this.showNotification('خطا در ارتباط با سرور', 'error');
            } finally {
                button.innerHTML = originalIcon;
                button.disabled = false;
            }
        }
        
        setActiveState(button, active) {
            if (active) {
                button.classList.add('active');
                button.innerHTML = '<i class="fas fa-heart"></i>';
            } else {
                button.classList.remove('active');
                button.innerHTML = '<i class="far fa-heart"></i>';
                this.removeFromWishlist(button.dataset.productId);
            }
        }
        
        async sendRequest(productId, action) {
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('action', action);
            
            const response = await fetch('/alpgir/ajax/wishlist.php', {
                method: 'POST',
                body: formData
            });
            
            return await response.json();
        }
        
        // متدهای localStorage برای حالت آفلاین
        saveToWishlist(productId) {
            let wishlist = this.getWishlist();
            if (!wishlist.includes(productId)) {
                wishlist.push(productId);
                localStorage.setItem('wishlist', JSON.stringify(wishlist));
            }
        }
        
        removeFromWishlist(productId) {
            let wishlist = this.getWishlist();
            wishlist = wishlist.filter(id => id !== productId);
            localStorage.setItem('wishlist', JSON.stringify(wishlist));
        }
        
        getWishlist() {
            const wishlist = localStorage.getItem('wishlist');
            return wishlist ? JSON.parse(wishlist) : [];
        }
        
        isInWishlist(productId) {
            return this.getWishlist().includes(productId);
        }
    }
    
    // ==================================================
    // نمایش نوتیفیکیشن
    // ==================================================
    function showNotification(message, type = 'success', duration = 3000) {
        // حذف نوتیفیکیشن‌های قبلی
        const existingNotifications = document.querySelectorAll('.notification');
        existingNotifications.forEach(notification => {
            notification.remove();
        });
        
        // ایجاد المان نوتیفیکیشن
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 
                                 type === 'error' ? 'exclamation-circle' : 
                                 type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // حذف بعد از مدت مشخص
        setTimeout(() => {
            notification.style.animation = 'slideOutLeft 0.3s ease';
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, duration);
    }
    
    // ==================================================
    // جستجوی زنده
    // ==================================================
    class LiveSearch {
        constructor() {
            this.searchInput = document.querySelector('.search-box input');
            this.searchResults = document.querySelector('.search-results');
            this.searchTimeout = null;
            
            if (this.searchInput) {
                this.init();
            }
        }
        
        init() {
            this.searchInput.addEventListener('input', () => {
                clearTimeout(this.searchTimeout);
                const query = this.searchInput.value.trim();
                
                if (query.length < 2) {
                    this.hideResults();
                    return;
                }
                
                this.searchTimeout = setTimeout(() => {
                    this.performSearch(query);
                }, 300);
            });
            
            // بستن نتایج با کلیک بیرون
            document.addEventListener('click', (e) => {
                if (!this.searchInput.contains(e.target) && 
                    !this.searchResults?.contains(e.target)) {
                    this.hideResults();
                }
            });
        }
        
        async performSearch(query) {
            try {
                const response = await fetch(`/alpgir/ajax/live-search.php?q=${encodeURIComponent(query)}`);
                const data = await response.json();
                this.displayResults(data);
            } catch (error) {
                console.error('Search error:', error);
            }
        }
        
        displayResults(results) {
            if (!this.searchResults) {
                this.createResultsContainer();
            }
            
            if (results.length === 0) {
                this.searchResults.innerHTML = '<div class="no-results">نتیجه‌ای یافت نشد</div>';
            } else {
                let html = '';
                results.forEach(product => {
                    html += `
                        <a href="/alpgir/product.php?id=${product.id}" class="search-result-item">
                            <img src="/alpgir/assets/images/products/${product.image}" alt="${product.name}">
                            <div class="result-info">
                                <h4>${product.name}</h4>
                                <span class="price">${product.price} تومان</span>
                            </div>
                        </a>
                    `;
                });
                this.searchResults.innerHTML = html;
            }
            
            this.showResults();
        }
        
        createResultsContainer() {
            this.searchResults = document.createElement('div');
            this.searchResults.className = 'search-results';
            this.searchInput.parentNode.appendChild(this.searchResults);
        }
        
        showResults() {
            if (this.searchResults) {
                this.searchResults.style.display = 'block';
            }
        }
        
        hideResults() {
            if (this.searchResults) {
                this.searchResults.style.display = 'none';
            }
        }
    }
    
    // ==================================================
    // فرم عضویت در خبرنامه
    // ==================================================
    const newsletterForm = document.querySelector('.newsletter-form');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const emailInput = this.querySelector('input[type="email"]');
            const email = emailInput.value.trim();
            const submitBtn = this.querySelector('button[type="submit"]');
            
            // اعتبارسنجی ساده
            if (!this.isValidEmail(email)) {
                showNotification('لطفاً یک ایمیل معتبر وارد کنید', 'error');
                return;
            }
            
            // نمایش حالت لودینگ
            const originalText = submitBtn.textContent;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            submitBtn.disabled = true;
            
            try {
                const formData = new FormData();
                formData.append('email', email);
                
                const response = await fetch('/alpgir/ajax/newsletter-subscribe.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showNotification('عضویت شما با موفقیت ثبت شد', 'success');
                    emailInput.value = '';
                } else {
                    showNotification(data.message || 'خطا در ثبت عضویت', 'error');
                }
            } catch (error) {
                console.error('Newsletter error:', error);
                showNotification('خطا در ارتباط با سرور', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }
    
    // ==================================================
    // ابزارک‌های کمکی
    // ==================================================
    
    // بررسی ایمیل معتبر
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    // اسکرول به بالا
    const scrollTopBtn = document.querySelector('.scroll-top');
    
    if (scrollTopBtn) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                scrollTopBtn.classList.add('visible');
            } else {
                scrollTopBtn.classList.remove('visible');
            }
        });
        
        scrollTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // ==================================================
    // مقداردهی اولیه کلاس‌ها
    // ==================================================
    new CartManager();
    new WishlistManager();
    new LiveSearch();
    
    // ==================================================
    // رخداد تغییر اندازه پنجره
    // ==================================================
    window.addEventListener('resize', function() {
        isMobile = window.innerWidth <= 768;
        isTablet = window.innerWidth <= 1024 && window.innerWidth > 768;
        
        // بستن منوی موبایل در اندازه بزرگتر
        if (!isMobile && nav && nav.classList.contains('active')) {
            nav.classList.remove('active');
            const icon = hamburger?.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }
    });
    
    // ==================================================
    // افزودن کلاس‌های CSS پویا
    // ==================================================
    const style = document.createElement('style');
    style.textContent = `
        .pulse {
            animation: pulse 0.3s ease;
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.2);
            }
        }
        
        .search-results {
            position: absolute;
            top: 100%;
            right: 0;
            left: 0;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            margin-top: 0.5rem;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .search-result-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid #ecf1f7;
            transition: background 0.2s;
        }
        
        .search-result-item:hover {
            background: #f8fafc;
        }
        
        .search-result-item img {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            object-fit: cover;
        }
        
        .result-info h4 {
            font-size: 0.95rem;
            margin-bottom: 0.2rem;
        }
        
        .result-info .price {
            color: #e67e22;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .no-results {
            padding: 2rem;
            text-align: center;
            color: #64748b;
        }
        
        .scroll-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: #e67e22;
            color: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
            z-index: 99;
            box-shadow: 0 4px 12px rgba(230,126,34,0.3);
        }
        
        .scroll-top.visible {
            opacity: 1;
            visibility: visible;
        }
        
        .scroll-top:hover {
            transform: translateY(-3px);
            background: #cf711f;
        }
    `;
    document.head.appendChild(style);
});