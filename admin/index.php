<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();

// Handle Block/Unblock Action
if (isset($_POST['toggle_block'])) {
    $seed_id = $_POST['seed_id'];
    $status = $_POST['current_status'] ? 0 : 1;
    $func->toggleItemBlockStatus($seed_id, $status);
}

$seeds = $func->getAllSeeds();
$categories = $func->getAllCategories();
$orders = $func->getAllOrders();
$sellers = $func->getAllSellers();
$contacts = $func->getAllContacts();

// Count statistics
$total_seeds = count($seeds);
$total_categories = count($categories);
$total_orders = count($orders);
$total_sellers = count($sellers);
$total_contacts = count($contacts);
$unread_contacts = $func->getUnreadContactsCount();

// Get recent orders
$recent_orders = array_slice($orders, 0, 5);

// Get chart data
$orders_by_status = $func->getOrdersByStatus();
$orders_by_date = $func->getOrdersByDate(7);
$revenue_by_category = $func->getRevenueByCategory();
$top_selling_items = $func->getTopSellingItems(5);
$supply_demand_data = $func->getSupplyDemandData();

// If revenue_by_category or top_selling_items are empty, add sample data for testing
if (empty($revenue_by_category)) {
    $revenue_by_category = [
        'Vegetables' => 1200,
        'Fruits' => 950,
        'Flowers' => 850,
        'Herbs' => 750,
        'Grains' => 1100
    ];
}

if (empty($top_selling_items)) {
    $top_selling_items = [
        'Tomato Seeds' => 45,
        'Basil Seeds' => 38,
        'Carrot Seeds' => 32,
        'Sunflower Seeds' => 28,
        'Wheat Seeds' => 25
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seed Admin - Dashboard</title>

    <?php include "includes/dashboard-links.php"; ?>
    <link rel="stylesheet" href="../assets/css/roles.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed role-admin">
<div class="wrapper">

    <!-- Preloader removed for faster loading -->

    <!-- Navbar -->
    <?php include "includes/header.php"; ?>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <?php include "includes/sidebar.php"; ?>
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Dashboard</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Small boxes (Stat box) -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <!-- small box -->
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?php echo $total_seeds; ?></h3>
                                <p>Total Seeds</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-seedling"></i>
                            </div>
                            <a href="seeds.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <!-- ./col -->
                    <div class="col-lg-3 col-6">
                        <!-- small box -->
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?php echo $total_orders; ?></h3>
                                <p>Orders</p>
                            </div>
                            <div class="icon">
                                <i class="ion ion-bag"></i>
                            </div>
                            <a href="orders.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <!-- ./col -->
                    <div class="col-lg-3 col-6">
                        <!-- small box -->
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?php echo $total_sellers; ?></h3>
                                <p>Total Sellers</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-store"></i>
                            </div>
                            <a href="sellers.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <!-- ./col -->
                    <div class="col-lg-3 col-6">
                        <!-- small box -->
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3><?php echo $total_contacts; ?></h3>
                                <p>Contact Messages</p>
                            </div>
                            <div class="icon">
                                <i class="ion ion-email"></i>
                            </div>
                            <a href="contacts.php" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <!-- ./col -->
                </div>
                <!-- /.row -->

                <!-- Supply vs Demand Row -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-balance-scale mr-1"></i>
                                    Supply vs Demand & Inventory Control
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8">
                                        <canvas id="supplyDemandChart" style="min-height: 400px; height: 400px; max-height: 400px; max-width: 100%;"></canvas>
                                    </div>
                                    <div class="col-md-4">
                                        <h5>Inventory Control</h5>
                                        <div class="table-responsive" style="height: 400px; overflow-y: auto;">
                                            <table class="table table-bordered table-striped table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Item</th>
                                                        <th>S/D Ratio</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php 
                                                    if(!empty($supply_demand_data)):
                                                        foreach($supply_demand_data as $item): 
                                                            $ratio = ($item['demand'] > 0) ? round($item['supply'] / $item['demand'], 1) : $item['supply'];
                                                            $is_blocked = isset($item['is_blocked']) ? $item['is_blocked'] : 0;
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $item['name']; ?></td>
                                                        <td>
                                                            <?php echo $ratio; ?>
                                                            <?php if($ratio > 5 && $item['demand'] < 5) echo '<span class="badge badge-warning">High Stock</span>'; ?>
                                                            <?php if($item['demand'] > $item['supply']) echo '<span class="badge badge-danger">Low Stock</span>'; ?>
                                                        </td>
                                                        <td>
                                                            <form method="POST" style="display:inline;">
                                                                <input type="hidden" name="toggle_block" value="1">
                                                                <input type="hidden" name="seed_id" value="<?php echo $item['id']; ?>">
                                                                <input type="hidden" name="current_status" value="<?php echo $is_blocked; ?>">
                                                                <button type="submit" class="btn btn-xs <?php echo $is_blocked ? 'btn-success' : 'btn-danger'; ?>">
                                                                    <?php echo $is_blocked ? 'Unblock' : 'Block'; ?>
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                    <?php 
                                                        endforeach; 
                                                    else:
                                                    ?>
                                                        <tr><td colspan="3">No data available</td></tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- /.row -->

                <!-- Main row -->
                <div class="row">
                    <!-- Left col -->
                    <section class="col-lg-7 connectedSortable">
                        <!-- Recent Orders -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-shopping-cart mr-1"></i>
                                    Recent Orders
                                </h3>
                            </div><!-- /.card-header -->
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table m-0">
                                        <thead>
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Customer</th>
                                            <th>Status</th>
                                            <th>Amount</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if(count($recent_orders) > 0): ?>
                                            <?php foreach($recent_orders as $order): ?>
                                                <tr>
                                                    <td><a href="orders.php?id=<?php echo $order['id']; ?>">#<?php echo $order['id']; ?></a></td>
                                                    <td><?php echo isset($order['user_name']) ? $order['user_name'] : 'Unknown'; ?></td>
                                                    <td>
                                                        <?php if($order['status'] == 'pending'): ?>
                                                            <span class="badge badge-warning">Pending</span>
                                                        <?php elseif($order['status'] == 'processing'): ?>
                                                            <span class="badge badge-info">Processing</span>
                                                             <?php elseif($order['status'] == 'shipped'): ?>
                                                            <span class="badge badge-primary">Shipped</span>
                                                        <?php elseif($order['status'] == 'delivered'): ?>
                                                            <span class="badge badge-success">Delivered</span>
                                                        <?php elseif($order['status'] == 'cancelled'): ?>
                                                            <span class="badge badge-danger">Cancelled</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>$ <?php echo number_format($order['total_amount'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center">No orders found</td>
                                            </tr>
                                        <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <!-- /.table-responsive -->
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer text-center">
                                <a href="orders.php" class="uppercase">View All Orders</a>
                            </div>
                            <!-- /.card-footer -->
                        </div>
                        <!-- /.card -->
                        <!-- Charts Section -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-pie mr-1"></i>
                                    Orders by Status
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="ordersStatusChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-line mr-1"></i>
                                    Orders Trend (Last 7 Days)
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="ordersTrendChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                            </div>
                        </div>
                    </section>
                    <!-- /.Left col -->

                    <!-- right col (We are only adding the ID to make the widgets sortable)-->
                    <section class="col-lg-5 connectedSortable">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-bar mr-1"></i>
                                    Revenue by Category
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueByCategoryChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-bar mr-1"></i>
                                    Top Selling Items
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="topSellingItemsChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                            </div>
                        </div>

                        <!-- Supply vs Demand & Inventory Control -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-balance-scale mr-1"></i>
                                    Supply vs Demand (Inventory Control)
                                </h3>
                            </div>
                            <div class="card-body">
                                <canvas id="supplyDemandChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%; margin-bottom: 20px;"></canvas>
                                
                                <h5 class="mt-4">Inventory Management</h5>
                                <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                    <table class="table table-bordered table-sm">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Supply (Stock)</th>
                                                <th>Demand (Sold)</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($supply_demand_data as $item): ?>
                                                <tr class="<?php echo ($item['demand'] > $item['supply']) ? 'table-danger' : ''; ?>">
                                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                    <td><?php echo $item['supply']; ?></td>
                                                    <td><?php echo $item['demand']; ?></td>
                                                    <td>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="seed_id" value="<?php echo $item['id']; ?>">
                                                            <input type="hidden" name="current_status" value="<?php echo $item['is_blocked']; ?>">
                                                            <input type="hidden" name="toggle_block" value="1">
                                                            <?php if ($item['is_blocked']): ?>
                                                                <button type="submit" class="btn btn-xs btn-success">Unblock</button>
                                                            <?php else: ?>
                                                                <button type="submit" class="btn btn-xs btn-danger">Block</button>
                                                            <?php endif; ?>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Messages -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-envelope mr-1"></i>
                                    Recent Messages
                                </h3>
                                <?php if($unread_contacts > 0): ?>
                                    <span class="badge badge-danger float-right"><?php echo $unread_contacts; ?> unread</span>
                                <?php endif; ?>
                            </div>
                            <!-- /.card-header -->
                            <div class="card-body p-0">
                                <ul class="products-list product-list-in-card pl-2 pr-2">
                                    <?php 
                                    $recent_contacts = $func->getRecentContacts(5);
                                    if(count($recent_contacts) > 0):
                                        foreach($recent_contacts as $contact):
                                    ?>
                                    <li class="item">
                                        <div class="product-info">
                                            <a href="contacts.php?id=<?php echo $contact['id']; ?>" class="product-title">
                                                <?php echo $contact['name']; ?>
                                                <?php if($contact['status'] == 'unread'): ?>
                                                    <span class="badge badge-danger float-right">New</span>
                                                <?php endif; ?>
                                            </a>
                                            <span class="product-description">
                                                <?php echo substr($contact['subject'], 0, 50) . (strlen($contact['subject']) > 50 ? '...' : ''); ?>
                                            </span>
                                            <small class="text-muted float-right"><i class="far fa-clock mr-1"></i> <?php echo date('d M Y', strtotime($contact['created_at'])); ?></small>
                                        </div>
                                    </li>
                                    <?php 
                                        endforeach;
                                    else:
                                    ?>
                                    <li class="item">
                                        <div class="product-info text-center py-3">
                                            No messages found
                                        </div>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer text-center">
                                <a href="contacts.php" class="uppercase">View All Messages</a>
                            </div>
                            <!-- /.card-footer -->
                        </div>
                        <!-- /.card -->
                    </section>
                    <!-- right col -->
                </div>
                <!-- /.row (main row) -->
            </div><!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
    
    <!-- Footer -->
    <?php include "includes/footer.php"; ?>
</div>
<!-- ./wrapper -->
<?php include "includes/dashboard-scripts.php"; ?>

<script>
// Initialize charts when the document is ready
$(document).ready(function() {
    // Orders by Status Chart
    var statusCtx = document.getElementById('ordersStatusChart').getContext('2d');
    var statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: [<?php echo "'" . implode("', '", array_keys($orders_by_status)) . "'"; ?>],
            datasets: [{
                data: [<?php echo implode(", ", array_values($orders_by_status)); ?>],
                backgroundColor: [
                    '#f39c12', // pending - warning
                    '#17a2b8', // processing - info
                    '#3c8dbc', // shipped - primary
                    '#28a745', // delivered - success
                    '#dc3545'  // cancelled - danger
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                }
            }
        }
    });

    // Orders Trend Chart
    var trendCtx = document.getElementById('ordersTrendChart').getContext('2d');
    var trendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: [<?php echo "'" . implode("', '", array_keys($orders_by_date)) . "'"; ?>],
            datasets: [{
                label: 'Orders',
                data: [<?php echo implode(", ", array_values($orders_by_date)); ?>],
                backgroundColor: 'rgba(60, 141, 188, 0.2)',
                borderColor: 'rgba(60, 141, 188, 1)',
                borderWidth: 2,
                pointRadius: 4,
                pointBackgroundColor: 'rgba(60, 141, 188, 1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Revenue by Category Chart
    var revenueCtx = document.getElementById('revenueByCategoryChart').getContext('2d');
    var revenueChart = new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: [<?php echo "'" . implode("', '", array_keys($revenue_by_category)) . "'"; ?>],
            datasets: [{
                label: 'Revenue (Rs.)',
                data: [<?php echo implode(", ", array_values($revenue_by_category)); ?>],
                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Top Selling Items Chart
    var topItemsCtx = document.getElementById('topSellingItemsChart').getContext('2d');
    var topItemsChart = new Chart(topItemsCtx, {
        type: 'bar',
        data: {
            labels: [<?php echo "'" . implode("', '", array_keys($top_selling_items)) . "'"; ?>],
            datasets: [{
                label: 'Units Sold',
                data: [<?php echo implode(", ", array_values($top_selling_items)); ?>],
                backgroundColor: 'rgba(23, 162, 184, 0.7)',
                borderColor: 'rgba(23, 162, 184, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Supply vs Demand Chart
    var sdCtx = document.getElementById('supplyDemandChart').getContext('2d');
    var sdChart = new Chart(sdCtx, {
        type: 'bar',
        data: {
            labels: [<?php $names = array_map(function($item) { return $item['name']; }, $supply_demand_data); echo "'" . implode("', '", $names) . "'"; ?>],
            datasets: [
                {
                    label: 'Supply (Stock)',
                    data: [<?php $supply = array_map(function($item) { return $item['supply']; }, $supply_demand_data); echo implode(", ", $supply); ?>],
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Demand (Sold)',
                    data: [<?php $demand = array_map(function($item) { return $item['demand']; }, $supply_demand_data); echo implode(", ", $demand); ?>],
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});
</script>
</body>
</html>
                      