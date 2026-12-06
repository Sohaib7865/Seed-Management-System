<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$is_active = isset($_GET['active']);
$users = $is_active ? $func->getActiveUsers() : $func->getAllUsers();

$success = '';
$error = '';

// Handle user deletion
if(isset($_GET['delete']) && !empty($_GET['delete'])){
    $user_id = $_GET['delete'];
    
    if($func->deleteUser($user_id)){
        $success = 'User deleted successfully';
        $users = $is_active ? $func->getActiveUsers() : $func->getAllUsers(); // Refresh users list
    } else {
        $error = 'Failed to delete user';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users</title>

    <?php include "includes/dashboard-links.php"; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="index.php" class="nav-link">Home</a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="../index.php" target="_blank" class="nav-link">View Website</a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="logout.php" role="button">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </nav>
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
                        <h1 class="m-0"><?php echo $is_active ? 'Active Users' : 'Users'; ?></h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Users</li>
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
                                <h3 class="card-title"><?php echo $is_active ? 'Active Users' : 'All Users'; ?></h3>
                            </div>
                            <!-- /.card-header -->
                            <div class="card-body">
                                <?php if($success != ''): ?>
                                    <div class="alert alert-success">
                                        <?php echo $success; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($error != ''): ?>
                                    <div class="alert alert-danger">
                                        <?php echo $error; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <table id="usersTable" class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Registration Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($users as $user): ?>
                                            <tr class="<?php echo ($user['role'] == 'seller') ? 'table-warning' : (($user['role'] == 'buyer') ? 'table-info' : ''); ?>">
                                                <td><?php echo $user['id']; ?></td>
                                                <td><?php echo $user['name']; ?></td>
                                                <td><?php echo $user['email']; ?></td>
                                                <td><?php echo $user['phone']; ?></td>
                                                <td><span class="badge badge-<?php echo ($user['role'] == 'seller') ? 'success' : 'info'; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                                <td><?php echo isset($user['status']) ? htmlspecialchars($user['status']) : 'N/A'; ?></td>
                                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-info view-user" data-id="<?php echo $user['id']; ?>" data-toggle="modal" data-target="#modal<?php echo $user['id']; ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                    <a href="users.php?delete=<?php echo $user['id']; ?><?php echo $is_active ? '&active=1' : ''; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this user? This will also delete all their orders.')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Phone</th>
                                            <th>Role</th>
                                            <th>Status</th>
                                            <th>Registration Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </tfoot>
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

    <footer class="main-footer">
        <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="../index.php">Seed Trade</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>
</div>
<!-- ./wrapper -->

<!-- User Details Modals -->
<?php foreach($users as $user): ?>
<div class="modal fade" id="modal<?php echo $user['id']; ?>" tabindex="-1" role="dialog" aria-labelledby="userDetailsModalLabel<?php echo $user['id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userDetailsModalLabel<?php echo $user['id']; ?>">User: <?php echo htmlspecialchars($user['name']); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="userDetailsContent<?php echo $user['id']; ?>">
                <?php 
                $user_details = $func->getUserById($user['id']);
                $user_orders = $func->getOrdersByUserId($user['id']);
                ?>
                <div class="row">
                    <div class="col-md-12">
                        <div class="card card-primary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">User Details</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($user_details['name']); ?></p>
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($user_details['email']); ?></p>
                                        <p><strong>Status:</strong> <?php echo isset($user_details['status']) ? htmlspecialchars($user_details['status']) : 'N/A'; ?></p>
                                        <p><strong>Role:</strong> <?php echo isset($user_details['role']) ? ucfirst($user_details['role']) : 'Buyer'; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($user_details['phone']); ?></p>
                                        <p><strong>Address:</strong> <?php echo htmlspecialchars($user_details['address']); ?></p>
                                        <p><strong>City:</strong> <?php echo isset($user_details['city']) ? htmlspecialchars($user_details['city']) : 'N/A'; ?></p>
                                        <p><strong>State:</strong> <?php echo isset($user_details['state']) ? htmlspecialchars($user_details['state']) : 'N/A'; ?></p>
                                        <p><strong>Postal Code:</strong> <?php echo isset($user_details['postal_code']) ? htmlspecialchars($user_details['postal_code']) : 'N/A'; ?></p>
                                        <p><strong>Country:</strong> <?php echo isset($user_details['country']) ? htmlspecialchars($user_details['country']) : 'N/A'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card card-primary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">Order History</h3>
                            </div>
                            <div class="card-body">
                                <?php if (!is_array($user_orders) || empty($user_orders)): ?>
                                    <div class="alert alert-info">No orders found for this user.</div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Order ID</th>
                                                    <th>Date</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($user_orders as $order): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($order['id']); ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                                        <td>$<?php echo htmlspecialchars($order['total_amount']); ?></td>
                                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($order['status']); ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include "includes/dashboard-scripts.php"; ?>
<script>
  $(function () {
    $("#usersTable").DataTable({
      "responsive": true, 
      "lengthChange": false, 
      "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#usersTable_wrapper .col-md-6:eq(0)');
  });
</script>
</body>
</html>
