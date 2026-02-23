/**
 * =====================================================
 *    فایل اعتبارسنجی فرم‌های آلپ‌گیر
 *    نسخه: 1.0
 *    تاریخ: بهمن ۱۴۰۲
 * =====================================================
 */

'use strict';

class FormValidator {
    constructor(form) {
        this.form = form;
        this.errors = [];
        this.fields = form.querySelectorAll('input, select, textarea');
        this.init();
    }
    
    init() {
        this.form.noValidate = true;
        this.form.addEventListener('submit', (e) => this.validateForm(e));
        
        this.fields.forEach(field => {
            field.addEventListener('input', () => this.validateField(field));
            field.addEventListener('blur', () => this.validateField(field));
        });
    }
    
    validateForm(e) {
        e.preventDefault();
        this.errors = [];
        
        this.fields.forEach(field => {
            this.validateField(field);
        });
        
        if (this.errors.length === 0) {
            this.form.submit();
        } else {
            this.showErrors();
        }
    }
    
    validateField(field) {
        const value = field.value.trim();
        const rules = field.dataset.validate ? field.dataset.validate.split(' ') : [];
        const fieldName = field.dataset.name || field.name || 'فیلد';
        let fieldErrors = [];
        
        // حذف خطاهای قبلی
        this.clearFieldError(field);
        
        // بررسی required
        if (rules.includes('required') && !value) {
            fieldErrors.push(`فیلد ${fieldName} الزامی است`);
        }
        
        // بررسی ایمیل
        if (rules.includes('email') && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                fieldErrors.push('ایمیل وارد شده معتبر نیست');
            }
        }
        
        // بررسی شماره موبایل
        if (rules.includes('phone') && value) {
            const phoneRegex = /^(\+98|0)?9\d{9}$/;
            if (!phoneRegex.test(value.replace(/\s/g, ''))) {
                fieldErrors.push('شماره موبایل معتبر نیست');
            }
        }
        
        // بررسی کد ملی
        if (rules.includes('nationalCode') && value) {
            if (!this.validateNationalCode(value)) {
                fieldErrors.push('کد ملی معتبر نیست');
            }
        }
        
        // بررسی کد پستی
        if (rules.includes('postalCode') && value) {
            const postalRegex = /^\d{10}$/;
            if (!postalRegex.test(value)) {
                fieldErrors.push('کد پستی باید ۱۰ رقم باشد');
            }
        }
        
        // بررسی حداقل طول
        if (rules.includes('min') && value) {
            const minLength = field.dataset.minLength || 3;
            if (value.length < minLength) {
                fieldErrors.push(`حداقل طول ${fieldName} ${minLength} کاراکتر است`);
            }
        }
        
        // بررسی رمز عبور
        if (rules.includes('password') && value) {
            const strength = this.checkPasswordStrength(value);
            if (strength.score < 2) {
                fieldErrors.push('رمز عبور باید شامل حروف بزرگ، کوچک، اعداد و علائم باشد');
            }
        }
        
        // بررسی تکرار رمز عبور
        if (rules.includes('confirm') && value) {
            const passwordField = document.querySelector(field.dataset.confirmTarget);
            if (passwordField && value !== passwordField.value) {
                fieldErrors.push('رمز عبور و تکرار آن مطابقت ندارند');
            }
        }
        
        if (fieldErrors.length > 0) {
            this.showFieldError(field, fieldErrors);
            this.errors.push(...fieldErrors);
            return false;
        }
        
        return true;
    }
    
    showFieldError(field, errors) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'error-message';
        errorDiv.innerHTML = errors.map(error => `<i class="fas fa-exclamation-circle"></i> ${error}`).join('<br>');
        
        field.classList.add('error');
        field.parentNode.appendChild(errorDiv);
    }
    
    clearFieldError(field) {
        field.classList.remove('error');
        const errorDiv = field.parentNode.querySelector('.error-message');
        if (errorDiv) {
            errorDiv.remove();
        }
    }
    
    showErrors() {
        if (typeof window.showNotification === 'function') {
            window.showNotification('لطفاً خطاهای فرم را بررسی کنید', 'error');
        } else {
            alert('لطفاً خطاهای فرم را بررسی کنید');
        }
    }
    
    // ==================================================
    // متدهای اعتبارسنجی اختصاصی
    // ==================================================
    
    validateNationalCode(code) {
        if (!/^\d{10}$/.test(code)) return false;
        
        const digits = code.split('').map(Number);
        const lastDigit = digits[9];
        let sum = 0;
        
        for (let i = 0; i < 9; i++) {
            sum += digits[i] * (10 - i);
        }
        
        const remainder = sum % 11;
        return (remainder < 2 && lastDigit === remainder) || 
               (remainder >= 2 && lastDigit === 11 - remainder);
    }
    
    checkPasswordStrength(password) {
        let score = 0;
        
        // طول
        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        
        // حروف بزرگ
        if (/[A-Z]/.test(password)) score++;
        
        // حروف کوچک
        if (/[a-z]/.test(password)) score++;
        
        // اعداد
        if (/\d/.test(password)) score++;
        
        // علائم خاص
        if (/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) score++;
        
        let strength = 'ضعیف';
        if (score >= 5) strength = 'قوی';
        else if (score >= 3) strength = 'متوسط';
        
        return {
            score: score,
            strength: strength
        };
    }
}

// ==================================================
// اعتبارسنجی پیشرفته فرم ثبت‌نام
// ==================================================
class RegistrationValidator extends FormValidator {
    validateField(field) {
        const isValid = super.validateField(field);
        
        if (field.id === 'username') {
            this.checkUsernameAvailability(field.value);
        }
        
        if (field.id === 'email') {
            this.checkEmailAvailability(field.value);
        }
        
        return isValid;
    }
    
    async checkUsernameAvailability(username) {
        if (username.length < 3) return;
        
        try {
            const response = await fetch(`/alpgir/ajax/check-username.php?username=${encodeURIComponent(username)}`);
            const data = await response.json();
            
            if (!data.available) {
                this.showFieldError(document.getElementById('username'), ['این نام کاربری قبلاً ثبت شده است']);
            }
        } catch (error) {
            console.error('Username check error:', error);
        }
    }
    
    async checkEmailAvailability(email) {
        if (!email || !email.includes('@')) return;
        
        try {
            const response = await fetch(`/alpgir/ajax/check-email.php?email=${encodeURIComponent(email)}`);
            const data = await response.json();
            
            if (!data.available) {
                this.showFieldError(document.getElementById('email'), ['این ایمیل قبلاً ثبت شده است']);
            }
        } catch (error) {
            console.error('Email check error:', error);
        }
    }
}

// ==================================================
// اعتبارسنجی فرم پرداخت
// ==================================================
class CheckoutValidator extends FormValidator {
    validateField(field) {
        const isValid = super.validateField(field);
        
        if (field.id === 'cardNumber') {
            this.validateCardNumber(field);
        }
        
        if (field.id === 'shaba') {
            this.validateShaba(field);
        }
        
        return isValid;
    }
    
    validateCardNumber(field) {
        const value = field.value.replace(/\s/g, '');
        if (!value) return;
        
        // اعتبارسنجی شماره کارت با الگوریتم لوهن
        if (!this.luhnCheck(value)) {
            this.showFieldError(field, ['شماره کارت معتبر نیست']);
        }
        
        // فرمت‌سازی خودکار
        if (value.length > 0) {
            const formatted = value.match(/.{1,4}/g)?.join('-') || value;
            field.value = formatted;
        }
    }
    
    validateShaba(field) {
        const value = field.value.replace(/\s/g, '').toUpperCase();
        if (!value) return;
        
        // اعتبارسنجی ساده شماره شبا
        const shabaRegex = /^IR\d{24}$/;
        if (!shabaRegex.test(value)) {
            this.showFieldError(field, ['شماره شبا باید با IR شروع و ۲۴ رقم داشته باشد']);
        }
    }
    
    luhnCheck(cardNumber) {
        let sum = 0;
        let alternate = false;
        
        for (let i = cardNumber.length - 1; i >= 0; i--) {
            let n = parseInt(cardNumber.charAt(i), 10);
            
            if (alternate) {
                n *= 2;
                if (n > 9) n = (n % 10) + 1;
            }
            
            sum += n;
            alternate = !alternate;
        }
        
        return (sum % 10 === 0);
    }
}

// ==================================================
// مقداردهی اولیه فرم‌ها
// ==================================================
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.querySelector('.login-form');
    const registerForm = document.querySelector('.register-form');
    const checkoutForm = document.querySelector('.checkout-form');
    const profileForm = document.querySelector('.profile-form');
    
    if (loginForm) {
        new FormValidator(loginForm);
    }
    
    if (registerForm) {
        new RegistrationValidator(registerForm);
    }
    
    if (checkoutForm) {
        new CheckoutValidator(checkoutForm);
    }
    
    if (profileForm) {
        new FormValidator(profileForm);
    }
});