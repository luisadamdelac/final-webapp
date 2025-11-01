// Main JavaScript file for Platia Restaurant

$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);

    // Confirm delete actions
    $('.delete-btn').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
        }
    });

    // Format price inputs
    $('.price-input').on('input', function() {
        var value = $(this).val();
        if (value && !isNaN(value)) {
            $(this).val(parseFloat(value).toFixed(2));
        }
    });

    // Search functionality
    $('#searchInput').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $('.searchable-item').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // Order status update
    $('.status-select').on('change', function() {
        var orderId = $(this).data('order-id');
        var status = $(this).val();

        $.post('update_order_status.php', {
            order_id: orderId,
            status: status
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Failed to update order status');
            }
        }, 'json');
    });

    // Reservation confirmation
    $('.confirm-reservation').on('click', function() {
        var reservationId = $(this).data('reservation-id');

        $.post('confirm_reservation.php', {
            reservation_id: reservationId
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Failed to confirm reservation');
            }
        }, 'json');
    });

    // Menu item availability toggle
    $('.availability-toggle').on('change', function() {
        var itemId = $(this).data('item-id');
        var isAvailable = $(this).is(':checked') ? 1 : 0;

        $.post('toggle_menu_item.php', {
            item_id: itemId,
            is_available: isAvailable
        }, function(response) {
            if (!response.success) {
                alert('Failed to update item availability');
            }
        }, 'json');
    });

    // Date picker initialization
    if ($('.datepicker').length) {
        $('.datepicker').datepicker({
            format: 'yyyy-mm-dd',
            startDate: new Date()
        });
    }

    // Time picker initialization
    if ($('.timepicker').length) {
        $('.timepicker').timepicker({
            minuteStep: 15,
            showMeridian: false
        });
    }

    // Form validation
    $('form').on('submit', function(e) {
        var isValid = true;
        $(this).find('input[required], select[required], textarea[required]').each(function() {
            if ($(this).val().trim() === '') {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });

    // AJAX form submission for CRUD operations
    $('.ajax-form').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var formData = new FormData(this);

        $.ajax({
            url: form.attr('action'),
            type: form.attr('method'),
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.message || 'Operation failed');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });

    // Add to order functionality
    $('.add-to-order').on('click', function() {
        var itemId = $(this).data('item-id');
        var itemName = $(this).data('name');
        var price = $(this).data('price');
        var quantity = $('#quantity-' + itemId).val();

        // Immediate feedback: show a small temporary alert so user sees action even if network is slow
        var $tempAlert = $(
            '<div class="toast align-items-center text-bg-success border-0 position-fixed" style="top:20px; right:20px; z-index:1060;" role="alert" aria-live="assertive" aria-atomic="true">'
            + '<div class="d-flex">'
            + '<div class="toast-body">Item added to cart</div>'
            + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>'
            + '</div>'
            + '</div>'
        );
        // remove existing temp alerts
        $('.toast.position-fixed').remove();
        $('body').append($tempAlert);
        var toast = new bootstrap.Toast($tempAlert[0]);
        toast.show();

        $.ajax({
            url: '../api/add_to_cart.php',
            type: 'POST',
            data: {
                item_id: itemId,
                name: itemName,
                price: price,
                quantity: quantity
            },
            success: function(response) {
                if (response.success) {
                    // Create and show a Bootstrap modal with success message
                    var successModal = `
                        <div class="modal fade" id="addToCartModal">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title text-success">Success</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><i class="fas fa-check-circle text-success"></i> Item added to cart successfully!</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Shopping</button>
                                        <button type="button" class="btn btn-primary" onclick="$('#cartBtn').click(); $('#addToCartModal').modal('hide');">View Cart</button>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    
                    // Remove existing modal if any
                    $('#addToCartModal').remove();
                    
                    // Add the new modal to body
                    $('body').append(successModal);
                    
                    // Show the modal
                    $('#addToCartModal').modal('show');
                    
                    updateCartCount(response.cart_count);
                } else {
                    // Create and show a Bootstrap modal with error message
                    var errorModal = `
                        <div class="modal fade" id="addToCartErrorModal">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title text-danger">Error</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p><i class="fas fa-exclamation-circle text-danger"></i> ${response.message}</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                    
                    // Remove existing modal if any
                    $('#addToCartErrorModal').remove();
                    
                    // Add the new modal to body
                    $('body').append(errorModal);
                    
                    // Show the modal
                    $('#addToCartErrorModal').modal('show');
                }
            },
            error: function() {
                // If AJAX failed, show an error modal
                alert('Error adding item to cart. Please try again.');
            }
        });
    });

    // Update cart count function
    function updateCartCount(count) {
        if (count > 0) {
            $('#cartCount').text(count).show();
        } else {
            $('#cartCount').hide();
        }
    }

    // Cart modal functionality
    $('#cartBtn').on('click', function(e) {
        e.preventDefault();
        loadCart();
        $('#cartModal').modal('show');
    });

    // Load cart items
    function loadCart() {
        $.ajax({
            url: '../api/get_cart.php',
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    displayCart(response.cart, response.total);
                    updateCartCount(response.count);
                } else {
                    $('#cartItems').html('<p class="text-muted">Your cart is empty</p>');
                    $('#cartTotal').text('0.00');
                }
            },
            error: function() {
                $('#cartItems').html('<p class="text-danger">Error loading cart</p>');
            }
        });
    }

    // Display cart items
    function displayCart(cart, total) {
        if (cart.length === 0) {
            $('#cartItems').html('<p class="text-muted">Your cart is empty</p>');
            $('#cartTotal').text('0.00');
            return;
        }

        var html = '<div class="table-responsive"><table class="table"><thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th><th>Action</th></tr></thead><tbody>';

        cart.forEach(function(item) {
            html += '<tr>';
            html += '<td>' + item.item_name + '</td>';
            html += '<td><input type="number" class="form-control form-control-sm cart-quantity" data-item-id="' + item.item_id + '" value="' + item.quantity + '" min="1" style="width: 60px;"></td>';
            html += '<td>₱' + parseFloat(item.price).toFixed(2) + '</td>';
            html += '<td>₱' + parseFloat(item.total).toFixed(2) + '</td>';
            html += '<td><button class="btn btn-sm btn-danger remove-item" data-item-id="' + item.item_id + '"><i class="fas fa-trash"></i></button></td>';
            html += '</tr>';
        });

        html += '</tbody></table></div>';
        $('#cartItems').html(html);
        $('#cartTotal').text(parseFloat(total).toFixed(2));
    }

    // Update cart quantity
    $(document).on('change', '.cart-quantity', function() {
        var itemId = $(this).data('item-id');
        var quantity = $(this).val();

        $.ajax({
            url: '../api/update_cart.php',
            type: 'POST',
            data: {
                item_id: itemId,
                quantity: quantity
            },
            success: function(response) {
                if (response.success) {
                    loadCart();
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert('Error updating cart');
            }
        });
    });

    // Remove item from cart
    $(document).on('click', '.remove-item', function() {
        var itemId = $(this).data('item-id');

        $.ajax({
            url: '../api/remove_from_cart.php',
            type: 'POST',
            data: {
                item_id: itemId
            },
            success: function(response) {
                if (response.success) {
                    loadCart();
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert('Error removing item');
            }
        });
    });

    // Checkout functionality
    $('#checkoutBtn').on('click', function() {
        // Show payment method selection
        var paymentHtml = `
            <div class="text-center">
                <h5>Select Payment Method</h5>
                <div class="mt-3">
                    <button class="btn btn-outline-primary me-2 payment-method" data-method="cash">Cash</button>
                    <button class="btn btn-outline-primary me-2 payment-method" data-method="gcash">GCash</button>
                    <button class="btn btn-outline-primary payment-method" data-method="maya">Maya</button>
                </div>
            </div>
        `;

        $('#cartItems').html(paymentHtml);
        $('#checkoutBtn').hide();
    });

    // Payment method selection
    $(document).on('click', '.payment-method', function() {
        var paymentMethod = $(this).data('method');
        var $btn = $(this);

        // Create and show confirmation modal
        var confirmModal = `
            <div class="modal fade" id="paymentConfirmModal">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Confirm Payment</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>Are you sure you want to proceed with ${paymentMethod.toUpperCase()} payment?</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="confirmPaymentBtn">Confirm Payment</button>
                        </div>
                    </div>
                </div>
            </div>`;

        // Remove existing modal if any
        $('#paymentConfirmModal').remove();
        
        // Add the new modal to body
        $('body').append(confirmModal);
        
        // Show the modal
        var confirmModalEl = new bootstrap.Modal(document.getElementById('paymentConfirmModal'));
        confirmModalEl.show();

            // Handle confirm payment click: use a simple form POST fallback to avoid AJAX/network issues
            $('#confirmPaymentBtn').on('click', function() {
                // Disable all payment buttons to prevent double submission
                $('.payment-method').prop('disabled', true);
                $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');

                // Create a plain form and submit to server-side checkout page
                var $form = $('<form>', {
                    method: 'POST',
                    action: '../checkout.php'
                });

                $form.append($('<input>', { type: 'hidden', name: 'payment_method', value: paymentMethod }));
                // Append to body and submit
                $('body').append($form);
                $form.submit();
            });
    });

    // Make Reservation button functionality
    $('#makeReservationBtn').on('click', function(e) {
        e.preventDefault();
        // Check if user is logged in - we'll use a simple check for session
        if (typeof window.isLoggedIn !== 'undefined' && window.isLoggedIn) {
            // Redirect to reservations page
            window.location.href = 'reservations.php';
        } else {
            // Redirect to login if not logged in
            window.location.href = 'login.php';
        }
    });

    // View Full Menu button functionality
    $('#viewFullMenuBtn').on('click', function(e) {
        e.preventDefault();
        // Redirect to menu page
        window.location.href = 'menu.php';
    });

    // Login button functionality
    $('#loginBtn').on('click', function(e) {
        e.preventDefault();
        // Redirect to login page
        window.location.href = 'login.php';
    });

    // Register button functionality
    $('#registerBtn').on('click', function(e) {
        e.preventDefault();
        // Redirect to register page
        window.location.href = 'register.php';
    });
});
