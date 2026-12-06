<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();

$success = '';
$error = '';
$seller = null;

if(isset($_GET['id']) && !empty($_GET['id'])){
    $seller_id = $_GET['id'];
    $seller = $func->getSellerById($seller_id);
    
    if(!$seller){
        header('Location: sellers.php');
        exit();
    }
} else {
    header('Location: sellers.php');
    exit();
}

if(isset($_POST['update_seller'])){
    $seller_id = $_POST['seller_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $city = isset($_POST['city']) ? $_POST['city'] : '';
    $state = isset($_POST['state']) ? $_POST['state'] : '';
    $postal_code = isset($_POST['postal_code']) ? $_POST['postal_code'] : '';
    $country = isset($_POST['country']) ? $_POST['country'] : 'India';
    $bio = isset($_POST['bio']) ? $_POST['bio'] : '';
    $rating = isset($_POST['rating']) ? $_POST['rating'] : 0;
    
    // Handle file upload
    $image_path = isset($seller['image_path']) ? $seller['image_path'] : '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        $filename = $_FILES['image']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array(strtolower($ext), $allowed)){
            $upload_dir = '../uploads/';
            
            // Create directory if it doesn't exist
            if(!file_exists($upload_dir)){
                mkdir($upload_dir, 0777, true);
            }
            
            $new_filename = time() . '-' . $filename;
            $destination = $upload_dir . $new_filename;
            
            if(move_uploaded_file($_FILES['image']['tmp_name'], $destination)){
                $image_path = 'uploads/' . $new_filename;
            } else {
                $error = 'Failed to upload image';
            }
        } else {
            $error = 'Invalid file type. Only JPG, JPEG, PNG and GIF are allowed';
        }
    }
    
    if($error == ''){
        if($func->updateUser($seller_id, $name, $email, $phone, $address, $city, $state, $postal_code, $country, 'seller', $bio, $image_path, null, $rating)){
            $success = 'Seller updated successfully';
            $seller = $func->getSellerById($seller_id); // Refresh seller data
        } else {
            $error = 'Failed to update seller';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Seller</title>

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
                        <h1 class="m-0">Edit Seller</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="sellers.php">Sellers</a></li>
                            <li class="breadcrumb-item active">Edit Seller</li>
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
                                <h3 class="card-title">Edit Seller</h3>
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
                                
                                <form action="" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="seller_id" value="<?php echo $seller['id']; ?>">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="name">Name</label>
                                                <input type="text" class="form-control" id="name" name="name" value="<?php echo $seller['name']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email">Email</label>
                                                <input type="email" class="form-control" id="email" name="email" value="<?php echo $seller['email']; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="phone">Phone</label>
                                                <input type="text" class="form-control" id="phone" name="phone" value="<?php echo $seller['phone']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="address">Address</label>
                                                <input type="text" class="form-control" id="address" name="address" value="<?php echo $seller['address']; ?>" required>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="city">City</label>
                                                <input type="text" class="form-control" id="city" name="city" value="<?php echo isset($seller['city']) ? $seller['city'] : ''; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="state">State</label>
                                                <input type="text" class="form-control" id="state" name="state" value="<?php echo isset($seller['state']) ? $seller['state'] : ''; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="postal_code">Postal Code</label>
                                                <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?php echo isset($seller['postal_code']) ? $seller['postal_code'] : ''; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label for="country">Country</label>
                                                <input type="text" class="form-control" id="country" name="country" value="<?php echo isset($seller['country']) ? $seller['country'] : 'India'; ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="bio">Bio / Description</label>
                                        <textarea class="form-control" id="bio" name="bio" rows="3"><?php echo isset($seller['bio']) ? $seller['bio'] : ''; ?></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label for="rating">Rating (0-5)</label>
                                        <select class="form-control" id="rating" name="rating">
                                            <?php 
                                            $current_rating = isset($seller['rating']) ? $seller['rating'] : 0;
                                            for($i = 0; $i <= 5; $i++): 
                                            ?>
                                                <option value="<?php echo $i; ?>" <?php echo ($current_rating == $i) ? 'selected' : ''; ?>><?php echo $i; ?> Stars</option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="image">Profile Image</label>
                                        <?php if(isset($seller['image_path']) && !empty($seller['image_path'])): ?>
                                            <div class="mb-2">
                                                <img src="../<?php echo $seller['image_path']; ?>" alt="<?php echo $seller['name']; ?>" width="100">
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" class="form-control-file" id="image" name="image">
                                        <small class="form-text text-muted">Leave empty to keep the current image</small>
                                    </div>
                                    
                                    <button type="submit" name="update_seller" class="btn btn-primary">Update Seller</button>
                                </form>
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

<?php include "includes/dashboard-scripts.php"; ?>
</body>
</html>