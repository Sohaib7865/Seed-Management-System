<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$customers = $func->getAllCustomers();
$orders = $func->getAllOrders();

// Calculate customer metrics
$total_customers = count($customers);
$customers_with_orders = 0;
$customer_order_counts = [];
$customer_spending = [];
$customer_locations = [];

foreach ($customers as $customer) {
    $customer_orders = array_filter($orders, function($order) use ($customer) {
        return $order['customer_id'] == $customer['id'];
    });
    
    if (count($customer_orders) > 0) {
        $customers_with_orders++;
        $customer_order_counts[$customer['id']] = count($customer_orders);
        
        // Calculate total spending
        $total_spent = 0;
        foreach ($customer_orders as $order) {
            $total_spent += $order['total_amount'];
        }
        $customer_spending[$customer['id']] = $total_spent;
        
        // Track customer locations
        if (!empty($customer['city'])) {
            if (isset($customer_locations[$customer['city']])) {
                $customer_locations[$customer['city']]++;
            } else {
                $customer_locations[$customer['city']] = 1;
            }
        }
    }
}

// Calculate average order value
$total_order_value = array_sum(array_column($orders, 'total_amount'));
$total_orders = count($orders);
$average_order_value = $total_orders > 0 ? $total_order_value / $total_orders : 0;

// Calculate customer retention rate
$repeat_customers = count(array_filter($customer_order_counts, function($count) {
    return $count > 1;
}));
$retention_rate = $total_customers > 0 ? ($repeat_customers / $total_customers) * 100 : 0;

// Get top 5 customers by spending
arsort($customer_spending);
$top_customers = array_slice($customer_spending, 0, 5, true);
$top_customer_names = [];
$top_customer_values = [];

foreach ($top_customers as $id => $spent) {
    foreach ($customers as $customer) {
        if ($customer['id'] == $id) {
            $top_customer_names[] = $customer['name'];
            $top_customer_values[] = $spent;
            break;
        }
    }
}

// Get top locations
arsort($customer_locations);
$top_locations = array_slice($customer_locations, 0, 5, true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seed Trade Admin - User Analytics</title>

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
                        <h1 class="m-0">Customer Analytics</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Customer Analytics</li>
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
                                <h3><?php echo $total_customers; ?></h3>
                                <p>Total Customers</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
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
                                <h3><?php echo number_format($retention_rate, 1); ?>%</h3>
                                <p>Customer Retention Rate</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-redo"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger metric-card">
                            <div class="inner">
                                <h3><?php echo $customers_with_orders; ?></h3>
                                <p>Active Customers</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-chart-pie mr-1"></i>
                                    Top Customers by Spending
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="exportTopCustomersData">
                                        <i class="fas fa-download"></i> Export Data
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="topCustomersChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                    Customer Locations
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="exportLocationsData">
                                        <i class="fas fa-download"></i> Export Data
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="customerLocationsChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-users mr-1"></i>
                                    Customer Order Frequency
                                </h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="exportFrequencyData">
                                        <i class="fas fa-download"></i> Export Data
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="orderFrequencyChart"></canvas>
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
    // Top Customers Chart
    var topCustomersCtx = document.getElementById('topCustomersChart').getContext('2d');
    var topCustomersData = {
        labels: <?php echo json_encode($top_customer_names); ?>,
        values: <?php echo json_encode($top_customer_values); ?>
    };
    
    var topCustomersChart = new Chart(topCustomersCtx, {
        type: 'bar',
        data: {
            labels: topCustomersData.labels,
            datasets: [{
                label: 'Total Spent ($)',
                data: topCustomersData.values,
                backgroundColor: 'rgba(60, 141, 188, 0.7)',
                borderColor: 'rgba(60, 141, 188, 1)',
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
    
    // Customer Locations Chart
    var locationsCtx = document.getElementById('customerLocationsChart').getContext('2d');
    var locationsData = {
        labels: <?php echo json_encode(array_keys($top_locations)); ?>,
        values: <?php echo json_encode(array_values($top_locations)); ?>
    };
    
    var locationsChart = new Chart(locationsCtx, {
        type: 'doughnut',
        data: {
            labels: locationsData.labels,
            datasets: [{
                data: locationsData.values,
                backgroundColor: [
                    '#f39c12', 
                    '#17a2b8', 
                    '#28a745', 
                    '#dc3545',
                    '#6c757d'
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
    
    // Order Frequency Chart
    var frequencyData = {};
    <?php 
    foreach ($customer_order_counts as $count) {
        echo "if (frequencyData[$count]) { frequencyData[$count]++; } else { frequencyData[$count] = 1; }";
    }
    ?>
    
    var labels = [];
    var data = [];
    for (var i = 1; i <= Math.max(...Object.keys(frequencyData)); i++) {
        labels.push(i + (i === 1 ? ' order' : ' orders'));
        data.push(frequencyData[i] || 0);
    }
    
    var orderFrequencyData = {
        labels: labels,
        values: data
    };
    
    var frequencyCtx = document.getElementById('orderFrequencyChart').getContext('2d');
    var frequencyChart = new Chart(frequencyCtx, {
        type: 'bar',
        data: {
            labels: orderFrequencyData.labels,
            datasets: [{
                label: 'Number of Customers',
                data: orderFrequencyData.values,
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
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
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
    
    $("#exportTopCustomersData").click(function() {
        exportToCSV(topCustomersData, "top_customers.csv");
    });
    
    $("#exportLocationsData").click(function() {
        exportToCSV(locationsData, "customer_locations.csv");
    });
    
    $("#exportFrequencyData").click(function() {
        exportToCSV(orderFrequencyData, "order_frequency.csv");
    });
});
</script>
</body>
</html>