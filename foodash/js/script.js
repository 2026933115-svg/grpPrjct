/**
 * RasaOrder — Client-Side JavaScript (js/script.js)
 * Demonstrates User-Defined Functions & Event Handling
 * (onsubmit, onclick, onchange, onkeyup).
 */

// 1. Toggle mobile navigation menu (onclick)
function toggleMobileNav() {
    const nav = document.getElementById('mainNav');
    if (nav) {
        nav.classList.toggle('open');
    }
}

// 2. Toggle password visibility (onclick)
function togglePassword(inputId, btn) {
    const field = document.getElementById(inputId);
    if (!field) return;
    if (field.type === 'password') {
        field.type = 'text';
        btn.textContent = 'Hide';
    } else {
        field.type = 'password';
        btn.textContent = 'Show';
    }
}

// 3. Live password match indicator on Registration / Profile (onkeyup)
function checkPasswordMatch(passId, confirmId, msgId) {
    const pass = document.getElementById(passId);
    const confirm = document.getElementById(confirmId);
    const msg = document.getElementById(msgId);
    if (!pass || !confirm || !msg) return;

    if (confirm.value.length === 0) {
        msg.textContent = '';
        return;
    }
    if (pass.value === confirm.value) {
        msg.textContent = 'Passwords match.';
        msg.style.color = '#16A34A';
    } else {
        msg.textContent = 'Passwords do not match yet.';
        msg.style.color = '#DC2626';
    }
}

// 4. Client-side validation for Registration Form (onsubmit)
function validateRegisterForm() {
    const name = document.getElementById('full_name').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;

    if (name.length < 3) {
        alert('Please enter your full name (at least 3 characters).');
        return false;
    }
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
        alert('Please enter a valid email address.');
        return false;
    }
    if (phone.length < 9) {
        alert('Please enter a valid Malaysian phone number.');
        return false;
    }
    if (password.length < 6) {
        alert('Password must be at least 6 characters long.');
        return false;
    }
    if (password !== confirm) {
        alert('Password and Confirm Password do not match.');
        return false;
    }
    return true;
}

// 5. Client-side validation for Admin Menu Add/Edit Form (onsubmit)
function validateMenuForm() {
    const itemName = document.getElementById('item_name').value.trim();
    const price = parseFloat(document.getElementById('price').value);
    const desc = document.getElementById('description').value.trim();

    if (itemName.length < 2) {
        alert('Dish name must be at least 2 characters.');
        return false;
    }
    if (isNaN(price) || price <= 0) {
        alert('Please enter a valid price greater than RM 0.00.');
        return false;
    }
    if (desc.length < 8) {
        alert('Please provide a short dish description (at least 8 characters).');
        return false;
    }
    return true;
}

// 6. Live cart line subtotal & grand total calculator (onchange / onkeyup)
function updateCartPreview() {
    const qtyInputs = document.querySelectorAll('.cart-qty-input');
    let grandTotal = 0;

    qtyInputs.forEach(function (input) {
        let qty = parseInt(input.value, 10);
        if (isNaN(qty) || qty < 1) {
            qty = 1;
        }
        const price = parseFloat(input.getAttribute('data-price'));
        const rowId = input.getAttribute('data-row');
        const subtotal = qty * price;
        grandTotal += subtotal;

        const subCell = document.getElementById('sub_' + rowId);
        if (subCell) {
            subCell.textContent = 'RM ' + subtotal.toFixed(2);
        }
    });

    const grandEl = document.getElementById('cartGrandTotal');
    if (grandEl) {
        grandEl.textContent = 'RM ' + grandTotal.toFixed(2);
    }
}

// 7. Checkout form validation (onsubmit)
function validateCheckoutForm() {
    const addr = document.getElementById('delivery_address').value.trim();
    if (addr.length < 10) {
        alert('Please enter a complete delivery address (minimum 10 characters).');
        return false;
    }
    return confirm('Confirm and place your food order now?');
}

// 8. Confirmation dialog before DELETE database operations (onclick)
function confirmDelete(label) {
    return confirm('Are you sure you want to permanently delete "' + label + '"? This action cannot be undone.');
}

// 9. Live search hint on Menu page (onkeyup)
function updateSearchHint(input) {
    const hint = document.getElementById('searchHint');
    if (!hint) return;
    const val = input.value.trim();
    hint.textContent = val.length > 0 ? 'Press Search to find dishes matching "' + val + '"' : '';
}
