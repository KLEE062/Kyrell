document.addEventListener('DOMContentLoaded', function() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    const flashMessage = document.getElementById('flashMessage');
    
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }
    
    if (flashMessage) {
        setTimeout(function() {
            flashMessage.style.display = 'none';
        }, 5000);
    }
    
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ef4444';
                } else {
                    field.style.borderColor = '#d1d5db';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields');
            }
        });
    });
    
    const emailFields = document.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        field.addEventListener('blur', function() {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (field.value && !emailRegex.test(field.value)) {
                field.style.borderColor = '#ef4444';
            } else {
                field.style.borderColor = '#d1d5db';
            }
        });
    });
    
    const passwordFields = document.querySelectorAll('input[type="password"]');
    const confirmPasswordField = document.querySelector('input[name="confirm_password"]');
    
    if (confirmPasswordField) {
        confirmPasswordField.addEventListener('blur', function() {
            const passwordField = document.querySelector('input[name="password"]');
            if (passwordField && this.value !== passwordField.value) {
                this.style.borderColor = '#ef4444';
            } else {
                this.style.borderColor = '#d1d5db';
            }
        });
    }
    
    const donationAmountInput = document.querySelector('input[name="amount"]');
    if (donationAmountInput) {
        donationAmountInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.]/g, '');
        });
    }
    
    const filterSelects = document.querySelectorAll('.filters select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            this.form.submit();
        });
    });
});

function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this?');
}

function updateProgressBar(received, target) {
    const percentage = Math.min((received / target) * 100, 100);
    return percentage;
}
