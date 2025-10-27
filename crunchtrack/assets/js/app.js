let cart = [];

function updateCart() {
    const cartItems = $('#cart-items');
    const cartTotal = $('#cart-total');
    const cartCount = $('#cart-count');
    const completeOrderBtn = $('#complete-order');
    
    if (cart.length === 0) {
        cartItems.html(`
            <div class="empty-cart-state">
                <div class="empty-cart-icon">🛒</div>
                <p class="empty-cart-text">Cart is empty<br>Click on snacks to add them</p>
            </div>
        `);
        cartTotal.text('₱0.00');
        cartCount.text('0 items');
        if (completeOrderBtn.length) {
            completeOrderBtn.prop('disabled', true);
        }
        return;
    }
    
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    cartCount.text(`${totalItems} item${totalItems !== 1 ? 's' : ''}`);
    
    let total = 0;
    let html = '';
    
    cart.forEach((item, index) => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        
        html += `
            <div class="cart-item">
                <div class="cart-item-header">
                    <span class="cart-item-name">${item.name}</span>
                    <button type="button" class="btn-remove" onclick="removeFromCart(${index})" title="Remove item">×</button>
                </div>
                <div class="cart-item-controls">
                    <div class="qty-controls">
                        <button type="button" class="qty-btn" onclick="decreaseQty(${index})" title="Decrease quantity">−</button>
                        <span class="qty-display">${item.quantity}</span>
                        <button type="button" class="qty-btn" onclick="increaseQty(${index})" title="Increase quantity">+</button>
                    </div>
                    <span class="cart-item-price">₱${itemTotal.toFixed(2)}</span>
                </div>
            </div>
        `;
    });
    
    cartItems.html(html);
    cartTotal.text('₱' + total.toFixed(2));
    
    if (completeOrderBtn.length) {
        completeOrderBtn.prop('disabled', false);
    }
}

function addToCart(productId, productName, productPrice) {
    const existingItem = cart.find(item => item.product_id === productId);
    
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.push({
            product_id: productId,
            name: productName,
            price: parseFloat(productPrice),
            quantity: 1,
            total: parseFloat(productPrice)
        });
    }
    
    updateCart();
    
    showToast('success', `✓ ${productName} added to order!`);
}

function removeFromCart(index) {
    const itemName = cart[index].name;
    cart.splice(index, 1);
    updateCart();
    showToast('info', `${itemName} removed from cart`);
}

function increaseQty(index) {
    cart[index].quantity++;
    cart[index].total = cart[index].price * cart[index].quantity;
    updateCart();
}

function decreaseQty(index) {
    if (cart[index].quantity > 1) {
        cart[index].quantity--;
        cart[index].total = cart[index].price * cart[index].quantity;
        updateCart();
    } else {
        removeFromCart(index);
    }
}

function clearCart() {
    if (cart.length === 0) {
        showToast('info', 'Cart is already empty');
        return;
    }
    
    confirmDelete('Are you sure you want to clear the entire cart?', function() {
        cart = [];
        updateCart();
        showToast('info', 'Cart cleared successfully');
    });
}

function showToast(type, message) {
    const toast = $(`
        <div class="toast toast-${type}">
            ${message}
        </div>
    `);
    
    $('body').append(toast);
    
    repositionToasts();
    
    setTimeout(() => {
        toast.addClass('show');
    }, 10);
    
    setTimeout(() => {
        toast.removeClass('show');
        setTimeout(() => {
            toast.remove();
            repositionToasts();
        }, 400);
    }, 3000);
}

function repositionToasts() {
    const toasts = $('.toast');
    let bottomOffset = 32;
    
    toasts.each(function(index) {
        $(this).css('bottom', bottomOffset + 'px');
        bottomOffset += $(this).outerHeight() + 16;
    });
}

function confirmDelete(message, callback) {
    const modal = $(`
        <div class="modal-overlay">
            <div class="modal-dialog">
                <div class="modal-header">
                    <h3><i class="fas fa-check-circle"></i> Confirm Order</h3>
                </div>
                <div class="modal-body">
                    <p style="margin: 0; font-size: 16px; font-weight: 500;">${message}</p>
                </div>
                <div class="modal-footer">
                    <button class="monday-btn monday-btn-md modal-cancel" style="background: #6B7280; color: white; font-weight: 600; padding: 14px 28px; font-size: 15px;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button class="monday-btn monday-btn-md modal-confirm" style="background: linear-gradient(135deg, #00CA72, #00A85A); color: white; font-weight: 700; padding: 14px 32px; font-size: 15px; box-shadow: 0 4px 12px rgba(0, 202, 114, 0.3);">
                        <i class="fas fa-check"></i> Confirm Order
                    </button>
                </div>
            </div>
        </div>
    `);
    
    $('body').append(modal);
    
    setTimeout(() => modal.addClass('show'), 10);
    
    modal.find('.modal-cancel').on('click', function() {
        modal.removeClass('show');
        setTimeout(() => modal.remove(), 300);
    });
    
    modal.find('.modal-confirm').on('click', function() {
        modal.removeClass('show');
        setTimeout(() => modal.remove(), 300);
        if (callback) callback();
    });
    
    modal.on('click', function(e) {
        if ($(e.target).hasClass('modal-overlay')) {
            modal.removeClass('show');
            setTimeout(() => modal.remove(), 300);
        }
    });
}

$(document).ready(function() {
    $('.add-to-cart').on('click', function() {
        const productId = $(this).data('id');
        const productName = $(this).data('name');
        const productPrice = $(this).data('price');
        
        addToCart(productId, productName, productPrice);
    });
    
    $('#clear-cart').on('click', function() {
        clearCart();
    });
    
    $('#complete-order').on('click', function() {
        if (cart.length === 0) {
            showToast('error', 'Cart is empty');
            return;
        }
        
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        const totalAmount = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        
        confirmDelete(
            `Complete this order?<br><br><strong>${totalItems} item(s)</strong> for <strong>₱${totalAmount.toFixed(2)}</strong>`,
            function() {
                const cartData = cart.map(item => ({
                    product_id: item.product_id,
                    quantity: item.quantity,
                    total: item.price * item.quantity
                }));
                
                $('#cart-data').val(JSON.stringify(cartData));
                $('#checkout-form').submit();
            }
        );
    });
    
    if ($('#report-filter-form').length) {
        $('#apply-filter').on('click', function(e) {
            e.preventDefault();
            loadReportData();
        });
    }
    
    $('form.ajax-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.text();
        
        submitBtn.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: form.attr('action'),
            method: form.attr('method') || 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    showToast('success', response.message);
                    if (response.redirect) {
                        setTimeout(() => {
                            window.location.href = response.redirect;
                        }, 1000);
                    }
                } else {
                    showToast('error', response.message || 'An error occurred');
                }
            },
            error: function() {
                showToast('error', 'An error occurred. Please try again.');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text(originalText);
            }
        });
    });
});

function loadReportData() {
    const startDate = $('#start_date').val();
    const endDate = $('#end_date').val();
    
    $.ajax({
        url: '/pages/reports_ajax.php',
        method: 'GET',
        data: { start_date: startDate, end_date: endDate },
        success: function(response) {
            $('#report-table-container').html(response);
        },
        error: function() {
            showToast('error', 'Failed to load report data');
        }
    });
}
