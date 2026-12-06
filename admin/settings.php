<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$message = '';
$messageType = '';

// Get current admin info
$admin_id = $_SESSION['user_id'];
$db = new Database();
$db->connect();
$db->select('admin', '*', null, "id = '$admin_id'");
$admin = $db->getResult();

if (!is_array($admin) || count($admin) == 0) {
    $message = 'Error: Admin account not found!';
    $messageType = 'danger';
}

// Handle form submission
if (isset($_POST['update_settings'])) {
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $site_name = isset($_POST['site_name']) ? $_POST['site_name'] : '';
    
    // Validate inputs
    if (empty($email)) {
        $message = 'Email is required';
        $messageType = 'danger';
    } elseif (!empty($new_password) && $new_password != $confirm_password) {
        $message = 'New password and confirm password do not match';
        $messageType = 'danger';
    } elseif (!empty($current_password) && md5($current_password) != $admin[0]['password']) {
        $message = 'Current password is incorrect';
        $messageType = 'danger';
    } else {
        // Update admin information
        $params = array(
            'email' => $email,
            'site_name' => $site_name
        );
        
        // Only update password if a new one is provided
        if (!empty($new_password)) {
            $params['password'] = md5($new_password);
        }
        
        if ($db->update('admin', "id = '$admin_id'", $params)) {
            $message = 'Settings updated successfully!';
            $messageType = 'success';
            
            // Update session variables
            $_SESSION['email'] = $email;
            $_SESSION['site_name'] = $site_name;
            
            // Refresh admin data
            $db->select('admin', '*', null, "id = '$admin_id'");
            $admin = $db->getResult();
        } else {
            $message = 'Failed to update settings';
            $messageType = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Settings</title>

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
                        <h1 class="m-0">Settings</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active">Settings</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6">
                        <div class="card card-primary shadow-lg">
                            <div class="card-header bg-gradient-primary">
                                <h3 class="card-title"><i class="fas fa-user-cog mr-2"></i>Admin Settings</h3>
                            </div>
                            <!-- /.card-header -->
                            
                            <?php if($message != ''): ?>
                            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show m-3">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <?php echo $message; ?>
                            </div>
                            <?php endif; ?>
                            
                            <!-- form start -->
                            <form method="post" action="">
                                <div class="card-body">
                                    <div class="text-center mb-4">
                                        <img src="./dist/img/user2-160x160.jpg" alt="Settings" class="img-circle elevation-3" style="width: 100px; height: 100px; object-fit: cover;">
                                        <h4 class="mt-2">Update Your Account</h4>
                                        <p class="text-muted">Manage your admin account information</p>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="email"><i class="fas fa-envelope mr-1"></i> Email address</label>
                                        <input type="email" class="form-control" id="email" name="email" placeholder="Enter email" value="<?php echo isset($admin[0]['email']) ? $admin[0]['email'] : ''; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="site_name"><i class="fas fa-globe mr-1"></i> Site Name</label>
                                        <input type="text" class="form-control" id="site_name" name="site_name" placeholder="Site Name" value="<?php echo isset($admin[0]['site_name']) ? $admin[0]['site_name'] : 'Food Website'; ?>">
                                    </div>
                                    
                                    <hr class="my-4">
                                    <h5 class="text-center mb-3">Change Password</h5>
                                    
                                    <div class="form-group">
                                        <label for="current_password"><i class="fas fa-lock mr-1"></i> Current Password</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Enter current password">
                                        <small class="form-text text-muted">Required only if you want to change your password</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="new_password"><i class="fas fa-key mr-1"></i> New Password</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Enter new password">
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password"><i class="fas fa-check-circle mr-1"></i> Confirm New Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                                    </div>
                                </div>
                                <!-- /.card-body -->

                                <div class="card-footer text-center">
                                    <button type="submit" name="update_settings" class="btn btn-primary btn-lg px-5"><i class="fas fa-save mr-2"></i>Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
    
    <?php include "includes/footer.php"; ?>
</div>
<!-- ./wrapper -->

<?php include "includes/dashboard-scripts.php"; ?>
</body>
</html>