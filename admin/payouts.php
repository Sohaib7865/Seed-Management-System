<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$msg = '';
$error = '';

if(isset($_POST['update_status'])){
    $id = $_POST['payout_id'];
    $status = $_POST['status'];
    if($func->updatePayoutStatus($id, $status)){
        $msg = "Payout marked as $status.";
    } else {
        $error = "Failed to update status.";
    }
}

$payouts = $func->getAllPayouts();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payout Requests</title>

    <?php include "includes/dashboard-links.php"; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="index.php" class="nav-link">Home</a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="logout.php" role="button">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </nav>

    <?php include "includes/sidebar.php"; ?>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Payout Requests</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Payout Requests</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">All Requests</h3>
                            </div>
                            <div class="card-body">
                                <?php if($msg != ''): ?>
                                    <div class="alert alert-success">
                                        <?php echo $msg; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if($error != ''): ?>
                                    <div class="alert alert-danger">
                                        <?php echo $error; ?>
                                    </div>
                                <?php endif; ?>

                                <table id="example1" class="table table-bordered table-striped">
                                    <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Seller</th>
                                        <th>Amount</th>
                                        <th>Payment Details</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if($payouts): ?>
                                        <?php foreach($payouts as $p): ?>
                                            <tr>
                                                <td><?php echo $p['id']; ?></td>
                                                <td><?php echo htmlspecialchars($p['seller_name']); ?></td>
                                                <td>$ <?php echo number_format($p['amount'], 2); ?></td>
                                                <td><?php echo nl2br(htmlspecialchars($p['payment_details'])); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($p['request_date'])); ?></td>
                                                <td>
                                                    <span class="badge <?php 
                                                        echo $p['status'] == 'approved' ? 'badge-success' : 
                                                            ($p['status'] == 'rejected' ? 'badge-danger' : 'badge-warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($p['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if($p['status'] == 'pending'): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="payout_id" value="<?php echo $p['id']; ?>">
                                                        <input type="hidden" name="status" value="approved">
                                                        <button type="submit" name="update_status" class="btn btn-sm btn-success" onclick="return confirm('Are you sure you want to approve this payout?')">
                                                            <i class="fas fa-check"></i> Approve
                                                        </button>
                                                    </form>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="payout_id" value="<?php echo $p['id']; ?>">
                                                        <input type="hidden" name="status" value="rejected">
                                                        <button type="submit" name="update_status" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to reject this payout?')">
                                                            <i class="fas fa-times"></i> Reject
                                                        </button>
                                                    </form>
                                                    <?php else: ?>
                                                        <span class="text-muted">Processed on <?php echo $p['processed_date'] ? date('M d, Y', strtotime($p['processed_date'])) : '-'; ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php include "includes/footer.php"; ?>
</body>
</html>