<?php
include "includes/functions.php";
include "includes/check-login.php";

$func = new Functions();
$categories = $func->getAllCategories();

$success = '';
$error = '';
$seed = null;

if(isset($_GET['id']) && !empty($_GET['id'])){
    $item_id = $_GET['id'];
    $seed = $func->getSeedById($item_id);
    
    if(!$seed){
        header('Location: seeds.php');
        exit();
    }
} else {
    header('Location: seeds.php');
    exit();
}

if(isset($_POST['update_seed'])){
    $item_id = $_POST['item_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $stock_quantity = $_POST['stock_quantity'];
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $quality = !empty($_POST['quality']) ? $_POST['quality'] : null;
    $rating = isset($_POST['rating']) ? (float)$_POST['rating'] : null;
    if ($rating !== null) { 
        if ($rating < 0) $rating = 0; 
        if ($rating > 5) $rating = 5; 
        $rating = round($rating * 2) / 2; 
    }
    
    // Handle file upload
    $image_path = $seed['image_path'];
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
        if($func->updateSeed($item_id, $name, $description, $price, $category_id, $image_path, $stock_quantity, $expiry_date, $quality, $rating)){
            $success = 'Seed updated successfully';
            $seed = $func->getSeedById($item_id); // Refresh seed data
        } else {
            $error = 'Failed to update seed';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Seed</title>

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
                        <h1 class="m-0">Edit Seed</h1>
                    </div><!-- /.col -->
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="seeds.php">Seeds</a></li>
                            <li class="breadcrumb-item active">Edit Seed</li>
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
                                <h3 class="card-title">Edit Seed</h3>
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
                                    <input type="hidden" name="item_id" value="<?php echo $seed['id']; ?>">
                                    <div class="form-group">
                                        <label for="name">Name</label>
                                        <input type="text" class="form-control" id="name" name="name" value="<?php echo $seed['name']; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="description">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3" required><?php echo $seed['description']; ?></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="price">Price</label>
                                                <input type="number" class="form-control" id="price" name="price" step="0.01" value="<?php echo $seed['price']; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="category_id">Category</label>
                                                <select class="form-control" id="category_id" name="category_id" required>
                                                    <option value="">Select Category</option>
                                                    <?php foreach($categories as $category): ?>
                                                        <option value="<?php echo $category['id']; ?>" <?php echo ($category['id'] == $seed['category_id']) ? 'selected' : ''; ?>>
                                                            <?php echo $category['name']; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="stock_quantity">Stock Quantity</label>
                                                <input type="number" class="form-control" id="stock_quantity" name="stock_quantity" value="<?php echo isset($seed['stock_quantity']) ? $seed['stock_quantity'] : 0; ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="rating">Rating (0–5)</label>
                                                <input type="number" class="form-control" id="rating" name="rating" min="0" max="5" step="0.5" value="<?php echo isset($seed['rating']) ? (float)$seed['rating'] : 0; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="expiry_date">Expiry Date</label>
                                                <input type="date" class="form-control" id="expiry_date" name="expiry_date" value="<?php echo isset($seed['expiry_date']) ? $seed['expiry_date'] : ''; ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="quality">Quality</label>
                                                <select class="form-control" id="quality" name="quality">
                                                    <option value="standard" <?php echo (isset($seed['quality']) && $seed['quality'] == 'standard') ? 'selected' : ''; ?>>Standard</option>
                                                    <option value="premium" <?php echo (isset($seed['quality']) && $seed['quality'] == 'premium') ? 'selected' : ''; ?>>Premium</option>
                                                    <option value="organic" <?php echo (isset($seed['quality']) && $seed['quality'] == 'organic') ? 'selected' : ''; ?>>Organic</option>
                                                    <option value="hybrid" <?php echo (isset($seed['quality']) && $seed['quality'] == 'hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="image">Image</label>
                                        <?php if($seed['image_path']): ?>
                                            <div class="mb-2">
                                                <img src="../<?php echo $seed['image_path']; ?>" alt="<?php echo $seed['name']; ?>" width="100">
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" class="form-control-file" id="image" name="image">
                                        <small class="form-text text-muted">Leave empty to keep the current image</small>
                                    </div>
                                    <button type="submit" name="update_seed" class="btn btn-primary">Update Seed</button>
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
