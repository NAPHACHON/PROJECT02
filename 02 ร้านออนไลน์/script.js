// Marketplace JavaScript Functions

const SITE_URL = window.location.origin + '/project%20ปี%202/sell%20project/02';

// Add to Cart
async function addToCart(productId, quantity = 1) {
    try {
        const response = await fetch(`${SITE_URL}/api/cart.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'add',
                product_id: productId,
                quantity: quantity
            })
        });

        const data = await response.json();

        if (data.success) {
            updateCartCount(data.cart_count);
            showToast('เพิ่มสินค้าลงตะกร้าแล้ว', 'success');
        } else {
            showToast(data.message || 'เกิดข้อผิดพลาด', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showToast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
    }
}

// Update Cart Count
function updateCartCount(count) {
    const cartBadge = document.querySelector('.cart-count');
    if (cartBadge) {
        cartBadge.textContent = count;
        if (count > 0) {
            cartBadge.classList.remove('hidden');
        } else {
            cartBadge.classList.add('hidden');
        }
    }
}

// Update Cart Item Quantity
async function updateCartQuantity(productId, quantity) {
    try {
        const response = await fetch(`${SITE_URL}/api/cart.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'update',
                product_id: productId,
                quantity: quantity
            })
        });

        const data = await response.json();

        if (data.success) {
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

// Remove from Cart
async function removeFromCart(productId) {
    if (!confirm('ต้องการลบสินค้านี้ออกจากตะกร้า?')) return;

    try {
        const response = await fetch(`${SITE_URL}/api/cart.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'remove',
                product_id: productId
            })
        });

        const data = await response.json();

        if (data.success) {
            location.reload();
        }
    } catch (error) {
        console.error('Error:', error);
    }
}

// Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 animate-fade-in ${type === 'success' ? 'bg-green-500 text-white' :
            type === 'error' ? 'bg-red-500 text-white' :
                'bg-gray-800 text-white'
        }`;
    toast.textContent = message;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(20px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Image Preview
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Quantity Selector
function increaseQuantity(inputId, max = 999) {
    const input = document.getElementById(inputId);
    const current = parseInt(input.value) || 0;
    if (current < max) {
        input.value = current + 1;
        input.dispatchEvent(new Event('change'));
    }
}

function decreaseQuantity(inputId, min = 1) {
    const input = document.getElementById(inputId);
    const current = parseInt(input.value) || 0;
    if (current > min) {
        input.value = current - 1;
        input.dispatchEvent(new Event('change'));
    }
}

// Format Price
function formatPrice(price) {
    return new Intl.NumberFormat('th-TH', {
        style: 'currency',
        currency: 'THB'
    }).format(price);
}

// Confirm Delete
function confirmDelete(message = 'ต้องการลบข้อมูลนี้?') {
    return confirm(message);
}

// Smooth Scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});

// Dropdown Toggle
document.querySelectorAll('[data-dropdown]').forEach(dropdown => {
    dropdown.addEventListener('click', function () {
        const target = document.querySelector(this.dataset.dropdown);
        if (target) {
            target.classList.toggle('hidden');
        }
    });
});

// Close dropdowns when clicking outside
document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-dropdown]')) {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.add('hidden');
        });
    }
});

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;

    let isValid = true;

    form.querySelectorAll('[required]').forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('border-red-500');
            isValid = false;
        } else {
            input.classList.remove('border-red-500');
        }
    });

    return isValid;
}

// Star Rating
function setRating(rating, containerId = 'rating-container') {
    const container = document.getElementById(containerId);
    const input = document.getElementById('rating-input');

    if (container && input) {
        input.value = rating;
        container.querySelectorAll('.star').forEach((star, index) => {
            star.textContent = index < rating ? '★' : '☆';
        });
    }
}

// Lazy Load Images
document.addEventListener('DOMContentLoaded', function () {
    const lazyImages = document.querySelectorAll('img[data-src]');

    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                observer.unobserve(img);
            }
        });
    });

    lazyImages.forEach(img => imageObserver.observe(img));
});

// Copy to Clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('คัดลอกแล้ว', 'success');
    });
}
