<?php
// Start session at the very beginning
session_start();

include "includes/functions.php";

$message = '';
$messageType = '';

$db = new Database();
$dbConnected = $db->connect();
$adminExists = false;

if ($dbConnected) {
    $db->select('admin', 'id', null, null, null, 1);
    $existingAdmins = $db->getResult();
    $adminExists = is_array($existingAdmins) && count($existingAdmins) > 0;
}

if (!$dbConnected) {
    $message = 'Database connection failed. Check config.local.php and import the database schema.';
    $messageType = 'danger';
} elseif ($adminExists) {
    $message = 'An administrator account already exists. For security, this setup page cannot create or replace it.';
    $messageType = 'danger';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $site_name = trim($_POST['site_name'] ?? 'Seed Trade System');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
        $message = 'Enter a valid email and a password with at least 10 characters.';
        $messageType = 'danger';
    } else {
        $params = array(
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'site_name' => $site_name
        );

        if ($db->insert('admin', $params)) {
            $message = 'Administrator account created. Remove or disable this setup page after use.';
            $messageType = 'success';
            $adminExists = true;
        } else {
            $message = 'Failed to create administrator account. Check the database schema.';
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
    <title>Create Seed Trade Administrator</title>

    <!-- Include common CSS files -->
    <?php include "includes/dashboard-links.php"; ?>
</head>
<body class="hold-transition login-page">
<div class="login-box" style="width: 400px;">
    <div class="card card-outline card-primary">
        <div class="card-header text-center">
            <a href="../index.php" class="h1"><b>Seed</b>Trade Admin</a>
        </div>
        <div class="card-body">
            <p class="login-box-msg">Create the first administrator account</p>

            <?php if($message != ''): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if (!$adminExists && $dbConnected): ?>
            <form action="" method="post">
                <div class="input-group mb-3">
                    <input type="email" class="form-control" name="email" placeholder="Email" required>
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-envelope"></span>
                        </div>
                    </div>
                </div>
                <div class="input-group mb-3">
                    <input type="password" class="form-control" name="password" placeholder="Password" required>
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-lock"></span>
                        </div>
                    </div>
                </div>
                <div class="input-group mb-3">
                    <input type="text" class="form-control" name="site_name" placeholder="Site Name" value="Seed Trade System">
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-globe"></span>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <button type="submit" name="create_admin" class="btn btn-primary btn-block">Create Admin Account</button>
                    </div>
                </div>
            </form>
            
            <div class="mt-3 text-center">
                <p class="mb-1">
                    <a href="login.php">Go to Login Page</a>
                </p>
                <p class="mb-0">
                    <a href="../index.php">Return to Website</a>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>
</body>
</html>