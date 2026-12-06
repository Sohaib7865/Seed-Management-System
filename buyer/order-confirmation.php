<?php
include "../admin/includes/functions.php";
$func = new Functions();

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$order = null;
$order_items = [];
$customer = null;

if ($order_id > 0) {
    $order_result = $func->getOrderById($order_id);
    if ($order_result) {
        // Handle array of arrays return format
        $order = (isset($order_result[0]) && is_array($order_result[0])) ? $order_result[0] : $order_result;
        
        $order_items = $func->getOrderItems($order_id);
        $customer = $func->getCustomerById($order['customer_id']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Food Website</title>
    <!-- for icons  -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- bootstrap  -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <!-- custom css  -->
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="buyer-theme.css">
    <link rel="stylesheet" href="checkout-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
                                <li><a href="index.php#menu">Menu</a></li>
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

    <section class="confirmation-section section">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="sec-title text-center mb-5">
                        <p class="sec-sub-title mb-3">Thank You</p>
                        <h2 class="h2-title">Order <span>Confirmation</span></h2>
                        <div class="sec-title-shape mb-4">
                            <img src="assets/images/title-shape.svg" alt="">
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($order && $customer): ?>
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="confirmation-box">
                        <div class="confirmation-header text-center mb-4">
                            <i class="fas fa-check-circle success-icon"></i>
                            <h3>Your order has been placed successfully!</h3>
                            <p>Order #<?php echo $order_id; ?> - <?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></p>
                        </div>
                        
                        <div class="customer-info mb-4">
                            <h4>Customer Information</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($customer['name']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($customer['email']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer['phone']); ?></p>
                                    <p><strong>Delivery Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="order-details mb-4">
                            <h4>Order Details</h4>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Quantity</th>
                                        <th>Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $subtotal = 0;
                                    foreach ($order_items as $item): 
                                        $item_total = $item['price'] * $item['quantity'];
                                        $subtotal += $item_total;
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['seed_name']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                                        <td>Rs. <?php echo number_format($item_total, 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                        <td>Rs. <?php echo number_format($subtotal, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-right"><strong>Delivery Fee:</strong></td>
                                        <td>Rs. <?php echo number_format($order['delivery_fee'], 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-right"><strong>Tax (5%):</strong></td>
                                        <td>Rs. <?php echo number_format($subtotal * 0.05, 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                        <td><strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <div class="order-status mb-4">
                            <h4>Order Status</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Order Status:</strong> <span class="badge bg-<?php echo $order['status'] == 'pending' ? 'warning' : ($order['status'] == 'cancelled' ? 'danger' : 'success'); ?>"><?php echo ucfirst($order['status']); ?></span></p>
                                    <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($order['order_date'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Payment Method:</strong> <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?></p>
                                    <p><strong>Payment Status:</strong> <span class="badge bg-<?php echo $order['payment_status'] == 'pending' ? 'warning' : ($order['payment_status'] == 'failed' ? 'danger' : 'success'); ?>"><?php echo ucfirst($order['payment_status']); ?></span></p>
                                </div>
                            </div>
                            <p class="mt-3">We will notify you when your order status changes.</p>
                            <?php if (!empty($order['notes'])): ?>
                            <div class="mt-3">
                                <h5>Order Notes:</h5>
                                <p><?php echo htmlspecialchars($order['notes']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-center mt-5">
                            <a href="index.php" class="btn sec-btn">Return to Home</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="confirmation-box text-center">
                        <i class="fas fa-exclamation-circle error-icon"></i>
                        <h3>Order Not Found</h3>
                        <p>We couldn't find the order you're looking for. Please check your order ID and try again.</p>
                        <div class="text-center mt-4">
                            <a href="index.php" class="btn sec-btn">Return to Home</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- footer starts  -->
    <footer class="site-footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="footer-col">
                        <h3 class="footer-heading">Our Links</h3>
                        <ul class="list-unstyled footer-links seed-nav-menu">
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
            <div class="row">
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
    <script src="assets/js/jquery-3.5.1.min.js"></script>
    <!-- bootstrap -->
    <script src="assets/js/bootstrap.min.js"></script>
    <!-- custom js -->
    <script src="main.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Clear cart after successful order
            localStorage.removeItem('cartItems');
        });
    </script>
</body>

</html>