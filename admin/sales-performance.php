<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$orders = $func->getAllOrders();
$seeds = $func->getAllSeeds();
$categories = $func->getAllCategories();

// Calculate sales metrics
$total_revenue = array_sum(array_column($orders, 'total_amount'));
$completed_orders = array_filter($orders, function($order) {
    return $order['status'] == 'delivered';
});
$completed_revenue = array_sum(array_column($completed_orders, 'total_amount'));

// Monthly revenue data
$monthly_revenue = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    $monthly_revenue[$month_name] = 0;
    
    foreach ($orders as $order) {
        $order_month = date('Y-m', strtotime($order['order_date']));
        if ($order_month == $month) {
            $monthly_revenue[$month_name] += $order['total_amount'];
        }
    }
}

// Daily revenue for the last 14 days
$daily_revenue = [];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('M d', strtotime("-$i days"));
    $daily_revenue[$day_name] = 0;
    
    foreach ($orders as $order) {
        $order_day = date('Y-m-d', strtotime($order['order_date']));
        if ($order_day == $day) {
            $daily_revenue[$day_name] += $order['total_amount'];
        }
    }
}

// Revenue by category - using the improved function
$category_revenue = $func->getRevenueByCategory();

// Calculate average order value
$average_order_value = count($orders) > 0 ? $total_revenue / count($orders) : 0;

// Calculate conversion rate (assuming 60% of visitors convert to customers)
$conversion_rate = 60;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seed Trade Admin - Sales Performance</title>

    <?php include "includes/dashboard-links.php"; ?>
    <style>
        .metric-card {
            transition: transform 0.3s;
            border-radius: 10px;
            overflow: hidden;
        }
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .metric-value {
            font-size: 2rem;
            font-weight: bold;
        }
        .metric-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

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
                        <h1 class="m-0">Sales Performance</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Sales Performance</li>
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Key Metrics Row -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info metric-card">
                            <div class="inner">
                                <h3>$<?php echo number_format($total_revenue, 2); ?></h3>
                                <p>Total Revenue</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success metric-card">
                            <div class="inner">
                                <h3>$<?php echo number_format($average_order_value, 2); ?></h3>
                                <p>Average Order Value</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning metric-card">
                            <div class="inner">
                                <h3><?php echo count($orders); ?></h3>
                                <p>Total Orders</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger metric-card">
                            <div class="inner">
                                <h3><?php echo $conversion_rate; ?>%</h3>
                                <p>Conversion Rate</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-line mr-1"></i>
                                    Monthly Revenue
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="exportMonthlyData">
                                        <i class="fas fa-download"></i> Export Data
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="monthlyRevenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-bar mr-1"></i>
                                    Revenue by Category
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="exportCategoryData">
                                        <i class="fas fa-download"></i> Export Data
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="categoryRevenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-line mr-1"></i>
                                    Daily Revenue (Last 14 Days)
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="exportDailyData">
                                        <i class="fas fa-download"></i> Export Data
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="dailyRevenueChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
    
    <?php include "includes/footer.php"; ?>
</div>
<!-- ./wrapper -->

<?php include "includes/dashboard-scripts.php"; ?>

<script>
$(document).ready(function() {
    // Monthly Revenue Chart
    var monthlyData = {
        labels: <?php echo json_encode(array_keys($monthly_revenue)); ?>,
        values: <?php echo json_encode(array_values($monthly_revenue)); ?>
    };
    
    var monthlyCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
    var monthlyChart = new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: monthlyData.labels,
            datasets: [{
                label: 'Monthly Revenue ($)',
                data: monthlyData.values,
                backgroundColor: 'rgba(60, 141, 188, 0.2)',
                borderColor: 'rgba(60, 141, 188, 1)',
                borderWidth: 2,
                pointRadius: 4,
                pointBackgroundColor: 'rgba(60, 141, 188, 1)',
                tension: 0.4,
                fill: true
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
    
    // Category Revenue Chart
    var categoryData = {
        labels: <?php echo json_encode(array_keys($category_revenue)); ?>,
        values: <?php echo json_encode(array_values($category_revenue)); ?>
    };
    
    var categoryCtx = document.getElementById('categoryRevenueChart').getContext('2d');
    var categoryChart = new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: categoryData.labels,
            datasets: [{
                label: 'Revenue ($)',
                data: categoryData.values,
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
    
    // Daily Revenue Chart
    var dailyData = {
        labels: <?php echo json_encode(array_keys($daily_revenue)); ?>,
        values: <?php echo json_encode(array_values($daily_revenue)); ?>
    };
    
    var dailyCtx = document.getElementById('dailyRevenueChart').getContext('2d');
    var dailyChart = new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: dailyData.labels,
            datasets: [{
                label: 'Daily Revenue ($)',
                data: dailyData.values,
                backgroundColor: 'rgba(220, 53, 69, 0.2)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 2,
                pointRadius: 3,
                pointBackgroundColor: 'rgba(220, 53, 69, 1)',
                tension: 0.4,
                fill: true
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
    
    // Export functionality
    function exportToCSV(data, filename) {
        let csvContent = "data:text/csv;charset=utf-8,";
        csvContent += "Label,Value\n";
        
        data.labels.forEach((label, index) => {
            csvContent += label + "," + data.values[index] + "\n";
        });
        
        var encodedUri = encodeURI(csvContent);
        var link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    $("#exportMonthlyData").click(function() {
        exportToCSV(monthlyData, "monthly_revenue.csv");
    });
    
    $("#exportCategoryData").click(function() {
        exportToCSV(categoryData, "category_revenue.csv");
    });
    
    $("#exportDailyData").click(function() {
        exportToCSV(dailyData, "daily_revenue.csv");
    });
});
</script>
</body>
</html>