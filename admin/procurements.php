<?php
include('includes/check-login.php');
include('includes/functions.php');
$func = new Functions();

$message = "";

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && isset($_POST['procurement_id'])) {
    $procurement_id = $_POST['procurement_id'];
    $action = $_POST['action']; // 'approve' or 'reject'
    $status = ($action == 'approve') ? 'approved' : 'rejected';
    
    if ($func->updateProcurementStatus($procurement_id, $status)) {
        $message = "<div class='alert alert-success'>Procurement request " . ucfirst($status) . " successfully.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Failed to update status.</div>";
    }
}

$procurements = $func->getAllProcurements();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin | Procurement Requests</title>

    <?php include "includes/dashboard-links.php"; ?>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
    <!-- Navbar -->
    <?php include('includes/header.php'); ?>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <?php include('includes/sidebar.php'); ?>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Procurement Requests</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Procurements</li>
                        </ol>
                    </div>
                </div>
            </div><!-- /.container-fluid -->
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <?php echo $message; ?>
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">All Procurement Requests</h3>
                            </div>
                            <!-- /.card-header -->
                            <div class="card-body">
                                <table id="example1" class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Seller</th>
                                        <th>Seed Name</th>
                                        <th>Category</th>
                                        <th>Qty</th>
                                        <th>Price/Unit</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    if ($procurements) {
                                        foreach ($procurements as $row) {
                                            $status_class = '';
                                            if ($row['status'] == 'pending') $status_class = 'badge-warning';
                                            elseif ($row['status'] == 'approved') $status_class = 'badge-success';
                                            elseif ($row['status'] == 'rejected') $status_class = 'badge-danger';
                                            ?>
                                            <tr>
                                                <td><?php echo $row['id']; ?></td>
                                                <td><?php echo htmlspecialchars($row['seller_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['seed_name']); ?></td>
                                                <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                                <td><?php echo $row['quantity']; ?></td>
                                                <td>$ <?php echo number_format($row['price_per_unit'], 2); ?></td>
                                                <td>$ <?php echo number_format($row['total_amount'], 2); ?></td>
                                                <td><span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                                <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($row['status'] == 'pending'): ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="procurement_id" value="<?php echo $row['id']; ?>">
                                                            <input type="hidden" name="action" value="approve">
                                                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Are you sure you want to approve this request? This will add the amount to the seller\'s balance.')">Approve</button>
                                                        </form>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="procurement_id" value="<?php echo $row['id']; ?>">
                                                            <input type="hidden" name="action" value="reject">
                                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to reject this request?')">Reject</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <button class="btn btn-secondary btn-sm" disabled>Processed</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php
                                        }
                                    }
                                    ?>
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
            </div>
            <!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <?php include('includes/footer.php'); ?>

</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="assets/plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- DataTables  & Plugins -->
<script src="assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="assets/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>
<!-- Page specific script -->
<script>
    $(function () {
        $("#example1").DataTable({
            "responsive": true, "lengthChange": false, "autoWidth": false,
            "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
        });
    });
</script>
</body>
</html>
