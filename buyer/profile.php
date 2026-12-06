<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'buyer'){
    header('Location: login.php');
    exit();
}
include "../admin/includes/functions.php";
$func = new Functions();
$user_id = $_SESSION['user_id'];
$user = $func->getCustomerById($user_id);
$orders = $func->getOrdersByUserId($user_id);

// Calculate total spend
$total_spend = 0;
if ($orders) {
    foreach ($orders as $order) {
        if ($order['status'] != 'cancelled') {
            $total_spend += $order['total_amount'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Seed Trade</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&family=Overpass:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- Bootstrap -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/roles.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="buyer-theme.css">
    <style>
        .profile-card {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
        }
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            color: #495057;
            font-weight: 600;
        }
    </style>
</head>
<body class="role-buyer">
    <!-- Header -->
    <header class="site-header" style="position: relative; background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <div class="container">
            <div class="row align-items-center py-3">
                <div class="col-6">
                    <a href="index.php" style="font-size: 24px; font-weight: bold; color: var(--primary-color); text-decoration: none;">SeedTrade</a>
                </div>
                <div class="col-6 text-end">
                    <a href="index.php" class="btn btn-outline-success">Back to Home</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container py-5">
        <div class="row">
            <!-- Profile Info -->
            <div class="col-md-4">
                <div class="profile-card text-center">
                    <img src="<?php echo !empty($user['image_path']) ? '../' . $user['image_path'] : 'https://ui-avatars.com/api/?name=' . urlencode($user['name']) . '&background=random'; ?>" 
                         alt="Profile" 
                         class="img-fluid rounded-circle mb-3" 
                         style="width: 120px; height: 120px; object-fit: cover; border: 4px solid #f8f9fa;">
                    <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                    <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                    <p><i class="uil uil-phone me-2"></i><?php echo htmlspecialchars($user['phone']); ?></p>
                    <hr>
                    <div class="stat-card mt-4">
                        <h3>Rs. <?php echo number_format($total_spend, 2); ?></h3>
                        <p class="mb-0">Total Spend</p>
                    </div>
                </div>
            </div>

            <!-- Order History -->
            <div class="col-md-8">
                <div class="profile-card">
                    <h3 class="mb-4">Order History</h3>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($orders): ?>
                                    <?php foreach($orders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo isset($order['order_date']) ? date('M d, Y', strtotime($order['order_date'])) : 'N/A'; ?></td>
 
                                            <td>
                                                <?php 
                                                $items = $func->getOrderItems($order['id']);
                                                if($items) {
                                                    echo '<ul style="list-style: none; padding-left: 0; margin-bottom: 0;">';
                                                    foreach($items as $item) {
                                                        echo '<li style="font-size: 0.9em;"><i class="uil uil-angle-right text-success"></i> ' . 
                                                             htmlspecialchars($item['seed_name']) . 
                                                             ' <span class="text-muted">x' . $item['quantity'] . '</span></li>';
                                                    }
                                                    echo '</ul>';
                                                }
                                                ?>
                                            </td>
                                            <td>Rs. <?php echo number_format($order['total_amount'], 2); ?></td>
                                            <td>
                                                <?php 
                                                    $statusClass = 'secondary';
                                                    if($order['status'] == 'delivered') $statusClass = 'success';
                                                    elseif($order['status'] == 'pending') $statusClass = 'warning';
                                                    elseif($order['status'] == 'cancelled') $statusClass = 'danger';
                                                    elseif($order['status'] == 'processing') $statusClass = 'info';
                                                ?>
                                                <span class="badge bg-<?php echo $statusClass; ?>"><?php echo ucfirst($order['status']); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No orders found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
