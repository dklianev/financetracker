// Основен JS файл

// Автоматично скриване на съобщения след 5 секунди
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            alert.style.transition = 'all 0.5s ease';
            
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });
});

// Стилове за невалидни полета
const style = document.createElement('style');
style.textContent = `
    .is-invalid {
        border-color: #e74c3c !important;
        box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1) !important;
    }
`;
document.head.appendChild(style);

// Валидация за съвпадение на паролите
function validatePasswordMatch() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (password && confirmPassword) {
        confirmPassword.addEventListener('input', function() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Паролите не съвпадат');
                confirmPassword.classList.add('is-invalid');
            } else {
                confirmPassword.setCustomValidity('');
                confirmPassword.classList.remove('is-invalid');
            }
        });
        
        password.addEventListener('input', function() {
            if (confirmPassword.value && password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Паролите не съвпадат');
            } else {
                confirmPassword.setCustomValidity('');
            }
        });
    }
}

// Валидация на сумата
function validateAmount() {
    const amountInput = document.getElementById('amount');
    
    if (amountInput) {
        amountInput.addEventListener('input', function() {
            const value = parseFloat(this.value);
            if (isNaN(value) || value <= 0) {
                this.setCustomValidity('Сумата трябва да е положително число');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
        });
    }
}

// Валидация на формата за регистрация
function validateRegisterForm() {
    const form = document.getElementById('registerForm');
    if (!form) return true;
    
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    let isValid = true;
    
    if (username && username.value.length < 3) {
        username.classList.add('is-invalid');
        isValid = false;
    } else if (username) {
        username.classList.remove('is-invalid');
    }
    
    if (email && !email.value.includes('@')) {
        email.classList.add('is-invalid');
        isValid = false;
    } else if (email) {
        email.classList.remove('is-invalid');
    }
    
    if (password && password.value.length < 6) {
        password.classList.add('is-invalid');
        isValid = false;
    } else if (password) {
        password.classList.remove('is-invalid');
    }
    
    if (password && confirmPassword && password.value !== confirmPassword.value) {
        confirmPassword.classList.add('is-invalid');
        confirmPassword.setCustomValidity('Паролите не съвпадат');
        isValid = false;
    } else if (confirmPassword) {
        confirmPassword.classList.remove('is-invalid');
        confirmPassword.setCustomValidity('');
    }
    
    return isValid;
}

// Инициализация при зареждане на страницата
document.addEventListener('DOMContentLoaded', function() {
    validatePasswordMatch();
    validateAmount();
});


