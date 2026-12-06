<?php
// Start session first
session_start();

// Check authentication - redirect to login if not logged in as buyer
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'buyer'){
    header('Location: login.php');
    exit();
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create a log file for debugging
function logError($message, $data = null) {
    $logFile = 'checkout_error.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message";
    if ($data !== null) {
        $logMessage .= " Data: " . print_r($data, true);
    }
    file_put_contents($logFile, $logMessage . "\n", FILE_APPEND);
}

include "../admin/includes/functions.php";
$func = new Functions();

// Get user data from session - user is already authenticated
$current_user = null;
$is_logged_in = false;
if (isset($_SESSION['user_id'])) {
    // Try to get user by ID first (for buyer role)
    $current_user = $func->getUserById($_SESSION['user_id']);
    
    // If getUserById doesn't work, try getCustomerById
    if (!$current_user || empty($current_user)) {
        $current_user = $func->getCustomerById($_SESSION['user_id']);
    }
    
    if ($current_user) {
        $is_logged_in = true;
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log the start of form processing
    logError("Form submission started");
    
    // Get customer information - use profile data if logged in, otherwise use form data
    if ($is_logged_in && $current_user) {
        // Force use of registered name and email from profile
        $name = isset($current_user['name']) ? $current_user['name'] : '';
        $email = isset($current_user['email']) ? $current_user['email'] : '';
        // Use form phone if provided, otherwise use profile phone
        $phone = isset($_POST['phone']) && !empty($_POST['phone']) ? $_POST['phone'] : (isset($current_user['phone']) ? $current_user['phone'] : '');
        // Use form address if provided, otherwise use profile address
        $address = isset($_POST['address']) && !empty($_POST['address']) ? $_POST['address'] : (isset($current_user['address']) ? $current_user['address'] : '');
        // Use form city/state/postal if provided, otherwise use profile data
        $city = isset($_POST['city']) && !empty($_POST['city']) ? $_POST['city'] : (isset($current_user['city']) ? $current_user['city'] : null);
        $state = isset($_POST['state']) && !empty($_POST['state']) ? $_POST['state'] : (isset($current_user['state']) ? $current_user['state'] : null);
        $postal_code = isset($_POST['postal_code']) && !empty($_POST['postal_code']) ? $_POST['postal_code'] : (isset($current_user['postal_code']) ? $current_user['postal_code'] : null);
    } else {
        // Not logged in - use form data only
        $name = isset($_POST['name']) ? $_POST['name'] : '';
        $email = isset($_POST['email']) ? $_POST['email'] : '';
        $phone = isset($_POST['phone']) ? $_POST['phone'] : '';
        $address = isset($_POST['address']) ? $_POST['address'] : '';
        $city = isset($_POST['city']) ? $_POST['city'] : null;
        $state = isset($_POST['state']) ? $_POST['state'] : null;
        $postal_code = isset($_POST['postal_code']) ? $_POST['postal_code'] : null;
    }
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cash';
    $message = isset($_POST['message']) ? $_POST['message'] : '';
    
    // Get cart items and delivery fee
    $cart_items = isset($_POST['cart_items']) ? json_decode($_POST['cart_items'], true) : [];
    $total_amount = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : 0;
    $delivery_fee = isset($_POST['delivery_fee']) ? floatval($_POST['delivery_fee']) : 0;
    
    // Log form data
    logError("Form data received", [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'city' => $city,
        'state' => $state,
        'postal_code' => $postal_code,
        'payment_method' => $payment_method,
        'cart_items_count' => count($cart_items),
        'total_amount' => $total_amount,
        'delivery_fee' => $delivery_fee
    ]);
    
    $success = false;
    $order_id = null;
    $error_message = 'Order place successfully. Thank you';
    
    if (!empty($name) && !empty($email) && !empty($phone) && !empty($address) && !empty($cart_items)) {
        try {
            // Add customer to database with additional fields
            logError("Adding customer");
            $customer_id = $func->addCustomer($name, $email, $phone, $address, $city, $state, $postal_code);
            logError("Customer ID: $customer_id");
            
            if ($customer_id) {
                // Add message/contact if provided
                $contact_id = null;
                if (!empty($message)) {
                    logError("Adding contact message");
                    $contact_id = $func->addContact($name, $email, 'Order Message', $message);
                    logError("Contact ID: $contact_id");
                }
                
                // Prepare items for order
                $items = [];
                foreach ($cart_items as $item) {
                    $seed_id = isset($item['id']) ? $item['id'] : null;
                    
                    // Fallback to title lookup if ID is missing
                    if (!$seed_id) {
                        $seed_id = 1; // Default to 1
                        $title = $item['title'];
                        $seeds = $func->getAllSeeds();
                        foreach ($seeds as $seed) {
                            if ($seed['name'] === $title) {
                                $seed_id = $seed['id'];
                                break;
                            }
                        }
                    }
                    
                    $items[] = [
                        'seed_id' => $seed_id,
                        'quantity' => $item['quantity'],
                        'price' => $item['price']
                    ];
                }
                
                logError("Creating order with items", $items);
                // Create order with payment method and notes
                $order_id = $func->createOrder($customer_id, $total_amount, $address, $items, $payment_method, $message, $delivery_fee);
                logError("Order ID: $order_id");
                $success = $order_id ? true : false;
                
                if (!$success) {
                    $error_message = 'Failed to create order in database. Please try again.';
                    logError("Order creation failed");
                } else {
                    // If using online payment methods, update payment status based on method
                    if ($payment_method != 'cash') {
                        logError("Updating payment status for non-cash payment");
                        // In a real application, you would integrate with payment gateways here
                        // For now, we'll just simulate a successful payment for demo purposes
                        $payment_updated = $func->updateOrderPayment($order_id, 'paid');
                        logError("Payment status updated: " . ($payment_updated ? 'success' : 'failed'));
                    }
                }
            } else {
                $error_message = 'Failed to create or retrieve customer record. Please try again.';
                logError("Customer creation/retrieval failed");
            }
        } catch (Exception $e) {
            $error_message = 'An error occurred: ' . $e->getMessage();
            logError("Exception: " . $e->getMessage());
        }
    } else {
        $error_message = 'Please fill in all required fields and ensure your cart is not empty.';
        logError("Validation failed - missing required fields or empty cart");
    }
    
    // Return JSON response for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        logError("Sending AJAX response", [
            'success' => $success,
            'order_id' => $order_id,
            'message' => $success ? 'Order placed successfully!' : $error_message
        ]);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'order_id' => $order_id,
            'message' => $success ? 'Order placed successfully!' : $error_message
        ]);
        exit;
    }
    
    // For non-AJAX requests, redirect based on result
    if ($success) {
        logError("Redirecting to confirmation page");
        header('Location: order-confirmation.php?order_id=' . $order_id);
    } else {
        logError("Redirecting back to checkout with error");
        header('Location: checkout.php?error=1&message=' . urlencode($error_message));
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Order - Seed Trade System</title>
    <!-- for icons  -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- bootstrap  -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <!-- custom css  -->
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/roles.css">
    <link rel="stylesheet" href="buyer-theme.css">
    <link rel="stylesheet" href="checkout-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="role-buyer">
    <!-- start of header  -->
    <header class="site-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-2">
                    <div class="header-logo">
                        <a href="index.php">
                            <span style="font-size: 24px; font-weight: bold; color: var(--primary-color);">SeedTrade</span>
                        </a>
                    </div>
                </div>
                <div class="col-lg-10">
                    <div class="main-navigation">
                        <button class="menu-toggle"><span></span><span></span></button>
                        <nav class="header-menu">
                            <ul class="menu seed-nav-menu">
                                <li><a href="index.php#home">Home</a></li>
                                <li><a href="index.php#about">About</a></li>
                                <li><a href="index.php#menu">Seeds</a></li>
                                <li><a href="index.php#gallery">Gallery</a></li>
                                <li><a href="index.php#blog">Blog</a></li>
                                <li><a href="index.php#contact">Contact</a></li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- header ends  -->

    <section class="checkout-section section">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="sec-title text-center mb-5">
                        <p class="sec-sub-title mb-3">Place Your Order</p>
                        <h2 class="h2-title">Complete Your <span>Order</span></h2>
                        <div class="sec-title-shape mb-4">
                            <img src="assets/images/title-shape.svg" alt="">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-lg-7">
                    <div class="checkout-form">
                        <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
                        <div class="alert alert-danger">
                            Failed to place order. Please try again.
                        </div>
                        <?php endif; ?>
                        
                        <h3 class="mb-4">Customer Information</h3>
                        <?php if ($is_logged_in): ?>
                        <div class="alert alert-info mb-4">
                            <i class="fas fa-info-circle me-2"></i>
                            Your profile details have been auto-filled. You can update them if needed.
                        </div>
                        <?php endif; ?>
                        <form id="checkout-form" method="post" action="checkout.php">
                            <div class="form-group mb-3">
                                <label for="name">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required value="<?php echo $is_logged_in ? htmlspecialchars($current_user['name']) : ''; ?>" <?php echo $is_logged_in ? 'readonly' : ''; ?>>
                                <?php if($is_logged_in): ?>
                                <small class="text-muted">Name is linked to your account and cannot be changed.</small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="email">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" required value="<?php echo $is_logged_in ? htmlspecialchars($current_user['email']) : ''; ?>" <?php echo $is_logged_in ? 'readonly' : ''; ?>>
                                <?php if($is_logged_in): ?>
                                <small class="text-muted">Email is linked to your account and cannot be changed.</small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="phone">Phone Number *</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required value="<?php echo $is_logged_in ? htmlspecialchars($current_user['phone']) : ''; ?>">
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="address">Delivery Address *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required placeholder="Enter your delivery address"><?php echo $is_logged_in && isset($current_user['address']) ? htmlspecialchars($current_user['address']) : ''; ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="city">City</label>
                                        <input type="text" class="form-control" id="city" name="city" value="<?php echo ($is_logged_in && isset($current_user['city'])) ? htmlspecialchars($current_user['city']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="state">State</label>
                                        <input type="text" class="form-control" id="state" name="state" value="<?php echo ($is_logged_in && isset($current_user['state'])) ? htmlspecialchars($current_user['state']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label for="postal_code">Postal Code</label>
                                        <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?php echo ($is_logged_in && isset($current_user['postal_code'])) ? htmlspecialchars($current_user['postal_code']) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3 delivery-method-section">
                                <label>Delivery Method *</label>
                                <div class="delivery-methods">
                                    <div class="delivery-method-option selected" data-cost="50">
                                        <input type="radio" id="delivery_standard" name="delivery_method" value="standard" checked>
                                        <label for="delivery_standard">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span>
                                                    <i class="fas fa-truck me-2"></i> Standard Delivery
                                                    <p class="text-muted small mb-0">3-5 Business Days</p>
                                                </span>
                                                <span class="fw-bold">Rs. 50</span>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="delivery-method-option" data-cost="150">
                                        <input type="radio" id="delivery_express" name="delivery_method" value="express">
                                        <label for="delivery_express">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span>
                                                    <i class="fas fa-shipping-fast me-2"></i> Express Delivery
                                                    <p class="text-muted small mb-0">1-2 Business Days</p>
                                                </span>
                                                <span class="fw-bold">Rs. 150</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3 payment-method-section">
                                <label>Payment Method *</label>
                                <div class="payment-methods">
                                    <div class="payment-method-option" data-method="cash">
                                        <input type="radio" id="payment_cash" name="payment_method" value="cash" checked>
                                        <label for="payment_cash">
                                            <i class="fas fa-money-bill-wave me-2"></i> Cash on Delivery
                                            <p class="text-muted small mb-0">Pay when your order arrives</p>
                                        </label>
                                    </div>
                                    <div class="payment-method-option" data-method="credit_card">
                                        <input type="radio" id="payment_credit" name="payment_method" value="credit_card">
                                        <label for="payment_credit">
                                            <i class="far fa-credit-card me-2"></i> Credit Card
                                            <p class="text-muted small mb-0">Secure online payment</p>
                                        </label>
                                    </div>
                                    <div class="payment-method-option" data-method="debit_card">
                                        <input type="radio" id="payment_debit" name="payment_method" value="debit_card">
                                        <label for="payment_debit">
                                            <i class="fas fa-credit-card me-2"></i> Debit Card
                                            <p class="text-muted small mb-0">Direct payment from your bank account</p>
                                        </label>
                                    </div>
                                    <div class="payment-method-option" data-method="online_payment">
                                        <input type="radio" id="payment_online" name="payment_method" value="online_payment">
                                        <label for="payment_online">
                                            <i class="fas fa-mobile-alt me-2"></i> Online Payment
                                            <p class="text-muted small mb-0">Pay using UPI, wallets, or net banking</p>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group mb-3">
                                <label for="message">Additional Notes</label>
                                <textarea class="form-control" id="message" name="message" rows="3"></textarea>
                            </div>
                            
                            <!-- Hidden fields for cart data -->
                            <input type="hidden" id="cart_items" name="cart_items" value="">
                            <input type="hidden" id="total_amount" name="total_amount" value="">
                            <input type="hidden" id="delivery_fee" name="delivery_fee" value="50">
                            
                            <div class="form-group mt-4">
                                <button type="submit" class="btn sec-btn place-order-btn" style="width: 100%; padding: 15px; font-size: 18px; font-weight: 600;">
                                    <i class="fas fa-shopping-cart me-2"></i>Place Order
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-lg-5">
                    <div class="order-summary">
                        <h3 class="mb-4">Order Summary</h3>
                        <div class="order-items">
                            <!-- Cart items will be displayed here -->
                        </div>
                        <div class="order-totals mt-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span class="order-subtotal">Rs. 0</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Delivery Fee:</span>
                                <span class="delivery-fee">Rs. 50</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax (5%):</span>
                                <span class="order-tax">Rs. 0</span>
                            </div>
                            <div class="d-flex justify-content-between total-row">
                                <span><strong>Total:</strong></span>
                                <span class="order-total"><strong>Rs. 0</strong></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- footer starts  -->
    <footer class="site-footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="footer-col">
                        <h3 class="footer-heading">Our Links</h3>
                        <ul class="list-unstyled footer-links">
                            <li><a href="index.php#home"><i class="fas fa-angle-right"></i>Home</a></li>
                            <li><a href="index.php#about"><i class="fas fa-angle-right"></i>About</a></li>
                            <li><a href="index.php#menu"><i class="fas fa-angle-right"></i>Seeds</a></li>
                            <li><a href="index.php#gallery"><i class="fas fa-angle-right"></i>Gallery</a></li>
                            <li><a href="index.php#blog"><i class="fas fa-angle-right"></i>Blog</a></li>
                            <li><a href="index.php#contact"><i class="fas fa-angle-right"></i>Contact</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="footer-col">
                        <h3 class="footer-heading">Opening Hours</h3>
                        <div class="opening-hours">
                            <p>Monday - Friday: 09:00 AM - 06:00 PM</p>
                            <p>Saturday - Sunday: Closed</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="footer-col">
                        <h3 class="footer-heading">Contact Us</h3>
                        <ul class="list-unstyled footer-links">
                            <li>
                                <i class="fas fa-map-marker-alt"></i>
                                <span>Garden Town 2, gujranwala, Pakistan</span>
                            </li>
                            <li>
                                <i class="fas fa-phone"></i>
                                <span>+123 456 7890</span>
                            </li>
                            <li>
                                <i class="fas fa-envelope"></i>
                                <span>info@seedtrade.com</span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="footer-col">
                        <h3 class="footer-heading">Follow Us</h3>
                        <ul class="list-unstyled footer-social">
                            <li><a href="#"><i class="fab fa-facebook-f"></i></a></li>
                            <li><a href="#"><i class="fab fa-twitter"></i></a></li>
                            <li><a href="#"><i class="fab fa-instagram"></i></a></li>
                            <li><a href="#"><i class="fab fa-pinterest"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="row" style="text-align: center;">
                <div class="col-12">
                    <div class="copyright">
                        <p>© 2025 Seed Trade System. All Rights Reserved.</p> 
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- footer ends  -->

    <!-- jquery  -->
    <script src="../assets/js/jquery-3.5.1.min.js"></script>
    <!-- bootstrap -->
    <script src="../assets/js/bootstrap.min.js"></script>
    <!-- custom js -->
    <script src="../main.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Load cart items from localStorage
            const cartItems = JSON.parse(localStorage.getItem('cartItems')) || [];
            
            // Display cart items in order summary
            const orderItemsContainer = document.querySelector('.order-items');
            const orderSubtotal = document.querySelector('.order-subtotal');
            const orderTax = document.querySelector('.order-tax');
            const orderTotal = document.querySelector('.order-total');
            
            if (cartItems.length === 0) {
                orderItemsContainer.innerHTML = '<p>Your cart is empty. Please add items to your cart before checkout.</p>';
                document.querySelector('.place-order-btn').disabled = true;
            } else {
                let subtotal = 0;
                let itemsHtml = '';
                
                cartItems.forEach((item, index) => {
                    const itemTotal = item.price * item.quantity;
                    subtotal += itemTotal;
                    
                    itemsHtml += `
                        <div class="order-item d-flex justify-content-between mb-3">
                            <div>
                                <h5>${item.title}</h5>
                                <p>Rs. ${item.price.toFixed(2)} x ${item.quantity}</p>
                            </div>
                            <span>Rs. ${itemTotal.toFixed(2)}</span>
                        </div>
                    `;
                });
                
                orderItemsContainer.innerHTML = itemsHtml;
                
                // Function to update totals
                function updateTotals() {
                    // Get selected delivery cost
                    const selectedDeliveryOption = document.querySelector('input[name="delivery_method"]:checked');
                    const deliveryOptionContainer = selectedDeliveryOption ? selectedDeliveryOption.closest('.delivery-method-option') : null;
                    const deliveryFee = deliveryOptionContainer ? parseFloat(deliveryOptionContainer.dataset.cost) : 50;
                    
                    const tax = subtotal * 0.05; // 5% tax
                    const total = subtotal + deliveryFee + tax;
                    
                    document.querySelector('.delivery-fee').textContent = `Rs. ${deliveryFee.toFixed(2)}`;
                    orderSubtotal.textContent = `Rs. ${subtotal.toFixed(2)}`;
                    orderTax.textContent = `Rs. ${tax.toFixed(2)}`;
                    orderTotal.textContent = `Rs. ${total.toFixed(2)}`;
                    
                    // Update hidden fields
                    document.getElementById('total_amount').value = total.toFixed(2);
                    document.getElementById('delivery_fee').value = deliveryFee.toFixed(2);
                }
                
                // Initialize totals
                updateTotals();
                
                // Set hidden fields for cart items
                document.getElementById('cart_items').value = JSON.stringify(cartItems.map(item => {
                    return {
                        id: item.id,
                        title: item.title,
                        price: item.price,
                        quantity: item.quantity
                    };
                }));
            }
            
            // Delivery method selection handling
            const deliveryOptions = document.querySelectorAll('.delivery-method-option');
            
            deliveryOptions.forEach(option => {
                option.addEventListener('click', function() {
                    // Remove selected class from all options
                    deliveryOptions.forEach(opt => opt.classList.remove('selected'));
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Check the radio button
                    const radio = this.querySelector('input[type="radio"]');
                    radio.checked = true;
                    
                    // Update totals based on new delivery fee
                    if (cartItems.length > 0) {
                        // We need to access the updateTotals function or logic
                        // Since updateTotals is defined inside the else block above, we can't call it directly if scope is issue
                        // But we can replicate logic or move function out.
                        // Let's rely on event triggering a recalculation if we restructure code slightly.
                        
                        // Re-run calculation logic
                        const deliveryFee = parseFloat(this.dataset.cost);
                        let subtotal = 0;
                        cartItems.forEach(item => {
                            subtotal += item.price * item.quantity;
                        });
                        const tax = subtotal * 0.05;
                        const total = subtotal + deliveryFee + tax;
                        
                        document.querySelector('.delivery-fee').textContent = `Rs. ${deliveryFee.toFixed(2)}`;
                        document.querySelector('.order-total').textContent = `Rs. ${total.toFixed(2)}`;
                        document.getElementById('total_amount').value = total.toFixed(2);
                        document.getElementById('delivery_fee').value = deliveryFee.toFixed(2);
                    }
                });
            });
            
            // Payment method selection handling
            const paymentOptions = document.querySelectorAll('.payment-method-option');
            
            // Add click event to payment method options
            paymentOptions.forEach(option => {
                option.addEventListener('click', function() {
                    // Remove selected class from all options
                    paymentOptions.forEach(opt => opt.classList.remove('selected'));
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Check the radio button
                    const radio = this.querySelector('input[type="radio"]');
                    radio.checked = true;
                    
                    const selectedMethod = radio.value;
                    
                    // You could show/hide additional fields based on payment method
                    if (selectedMethod === 'credit_card' || selectedMethod === 'debit_card') {
                        // In a real application, you would show card fields here
                        console.log('Card payment selected - would show card fields in production');
                    }
                });
            });
            
            // Set initial selected state
            document.querySelector('input[name="payment_method"]:checked')
                .closest('.payment-method-option').classList.add('selected');
            
            // Form validation and submission handling
            const checkoutForm = document.getElementById('checkout-form');
            checkoutForm.addEventListener('submit', function(e) {
                e.preventDefault(); // Always prevent default form submission
                
                if (cartItems.length === 0) {
                    alert('Your cart is empty. Please add items to your cart before checkout.');
                    return;
                }
                
                // Basic form validation
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const phone = document.getElementById('phone').value.trim();
                const address = document.getElementById('address').value.trim();
                
                if (!name || !email || !phone || !address) {
                    alert('Please fill in all required fields.');
                    return;
                }
                
                // Email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    alert('Please enter a valid email address.');
                    return;
                }
                
                // Phone validation - basic check for numbers only
                const phoneRegex = /^[0-9\-\+\s]+$/;
                if (!phoneRegex.test(phone)) {
                    alert('Please enter a valid phone number.');
                    return;
                }
                
                // If all validations pass, submit form via AJAX
                const formData = new FormData(checkoutForm);
                
                // Show loading indicator
                const submitBtn = checkoutForm.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.textContent;
                submitBtn.textContent = 'Processing...';
                submitBtn.disabled = true;
                
                fetch('checkout.php', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Clear cart on successful order
                        localStorage.removeItem('cartItems');
                        
                        // Redirect to confirmation page
                        window.location.href = 'order-confirmation.php?order_id=' + data.order_id;
                    } else {
                        // Show error message
                        alert(data.message || 'Failed to place order. Please try again.');
                        
                        // Reset button
                        submitBtn.textContent = originalBtnText;
                        submitBtn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                    
                    // Reset button
                    submitBtn.textContent = originalBtnText;
                    submitBtn.disabled = false;
                });
            });
        });
    </script>
</body>

</html>