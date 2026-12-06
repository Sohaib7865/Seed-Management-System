<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'seller'){
    header('Location: login.php');
    exit();
}
include "../admin/includes/functions.php";
$func = new Functions();
$categories = $func->getAllCategories();
$seller_id = $_SESSION['user_id'];

$success = '';
$error = '';

if(isset($_POST['sell_seed'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $quantity = $_POST['quantity'];
    
    // Handle file upload
    $image_path = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        $filename = $_FILES['image']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if(in_array(strtolower($ext), $allowed)){
            $upload_dir = '../uploads/';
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
            $error = 'Invalid file type';
        }
    }
    
    if($error == ''){
        if($func->addProcurementRequest($seller_id, $category_id, $name, $quantity, $price, $description, $image_path)){
            $success = 'Procurement request submitted successfully. Admin will review it.';
        } else {
            $error = 'Failed to submit procurement request';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sell to Platform - Seller Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/roles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: var(--bg-color); }
        .dashboard-header { background-color: var(--primary-color); color: #fff; padding: 20px 0; }
        .dashboard-header a { color: #fff; text-decoration: none; }
        .card-box { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
        
        .dashboard-nav a {
            color: rgba(255,255,255,0.9) !important;
            text-decoration: none;
            padding: 8px 20px;
            border-radius: 30px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: inline-block;
        }
        
        .dashboard-nav a:hover, .dashboard-nav a.active {
            background: rgba(255,255,255,0.2);
            color: #fff !important;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="role-seller">
    <header class="dashboard-header sticky-top">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="fas fa-leaf fa-2x me-2"></i>
                <h3 class="m-0 fw-bold">Seller Dashboard</h3>
            </div>
            <div class="d-flex align-items-center">
                <nav class="dashboard-nav me-4 d-flex align-items-center">
                    <a href="dashboard.php" class="me-2 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home me-1"></i> Home
                    </a>
                    <a href="add_seed.php" class="me-2 <?php echo basename($_SERVER['PHP_SELF']) == 'add_seed.php' ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle me-1"></i> Add Seed
                    </a>
                    <a href="sell_to_platform.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'sell_to_platform.php' ? 'active' : ''; ?>">
                        <i class="fas fa-hand-holding-usd me-1"></i> Sell to Platform
                    </a>
                </nav>
                
                <!-- Profile Dropdown -->
                <?php 
                    $currentUser = $func->getCustomerById($_SESSION['user_id']);
                    $profileImg = !empty($currentUser['image_path']) && file_exists('../' . $currentUser['image_path']) ? '../' . $currentUser['image_path'] : 'https://ui-avatars.com/api/?name=' . urlencode($currentUser['name']) . '&background=random';
                ?>
                <div class="dropdown">
                    <button class="btn btn-link dropdown-toggle text-white p-0 d-flex align-items-center" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="text-decoration: none;">
                        <img src="<?php echo htmlspecialchars($profileImg); ?>" alt="Profile" class="header-profile-img mr-2" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.8);">
                        <span><?php echo htmlspecialchars(explode(' ', $currentUser['name'])[0]); ?></span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                        <a class="dropdown-item" href="#" id="openProfileModal"><i class="fas fa-user-circle mr-2"></i>My Profile</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 m-auto">
                <div class="card-box">
                    <h4>Sell Seeds to Platform (Bulk Procurement)</h4>
                    <p class="text-muted">Submit your seeds for procurement by the platform. Admin will review and approve your request. Once approved, the amount will be added to your balance.</p>
                    
                    <?php if($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group mb-3">
                            <label>Seed Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="form-group mb-3">
                            <label>Category</label>
                            <select name="category_id" class="form-control" required>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" required rows="3"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Price Per Unit (Rs.)</label>
                                    <input type="number" step="0.01" name="price" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Quantity to Sell</label>
                                    <input type="number" name="quantity" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label>Image</label>
                            <input type="file" name="image" class="form-control">
                        </div>
                        <button type="submit" name="sell_seed" class="btn btn-primary btn-lg w-100">Submit Procurement Request</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>