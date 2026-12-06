<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$sellers = $func->getAllSellers();

// Helper to get procurement stats
function getSellerProcurementStats($seller_id, $func) {
    $procurements = $func->getSellerProcurements($seller_id);
    $total_items = 0;
    $total_value = 0;
    $items_sold_list = [];

    foreach ($procurements as $p) {
        if ($p['status'] == 'approved') {
            $total_items += $p['quantity'];
            $total_value += $p['total_amount'];
            if (!in_array($p['seed_name'], $items_sold_list)) {
                $items_sold_list[] = $p['seed_name'];
            }
        }
    }
    return [
        'total_items' => $total_items,
        'total_value' => $total_value,
        'items_list' => implode(", ", $items_sold_list)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Seller Performance</title>

    <?php include "includes/dashboard-links.php"; ?>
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
                        <h1 class="m-0">Seller Performance</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Seller Performance</li>
                        </ol>
                    </div><!-- /.col -->
                </div><!-- /.row -->
            </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Seller Procurement Performance (Sold to Platform)</h3>
                            </div>
                            <!-- /.card-header -->
                            <div class="card-body">
                                <table id="sellerPerformanceTable" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>Seller ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Items Sold to Platform</th>
                                            <th>Total Qty Sold</th>
                                            <th>Total Revenue Earned (Procurement)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($sellers as $seller): 
                                            $stats = getSellerProcurementStats($seller['id'], $func);
                                        ?>
                                            <tr>
                                                <td><?php echo $seller['id']; ?></td>
                                                <td><?php echo $seller['name']; ?></td>
                                                <td><?php echo $seller['email']; ?></td>
                                                <td><?php echo $stats['items_list'] ?: 'None'; ?></td>
                                                <td><?php echo $stats['total_items']; ?></td>
                                                <td>$ <?php echo number_format($stats['total_value'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <!-- /.card-body -->
                        </div>
                        <!-- /.card -->
                    </div>
                    <!-- /.col -->
                </div>
                <!-- /.row -->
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
    $(function () {
        $("#sellerPerformanceTable").DataTable({
            "responsive": true, "lengthChange": false, "autoWidth": false,
            "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
        }).buttons().container().appendTo('#sellerPerformanceTable_wrapper .col-md-6:eq(0)');
    });
</script>
</body>
</html>
