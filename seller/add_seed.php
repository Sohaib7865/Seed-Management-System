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

if(isset($_POST['add_seed'])){
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $stock_quantity = $_POST['stock_quantity'];
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
    $quality = !empty($_POST['quality']) ? $_POST['quality'] : null;
    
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
        if($func->addSeed($name, $description, $price, $category_id, $image_path, $stock_quantity, $expiry_date, $quality, $seller_id)){
            $success = 'Seed added successfully';
        } else {
            $error = 'Failed to add seed';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Seed - Seller Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <style>
        body { background-color: var(--bg-color); }
        .dashboard-header { background-color: var(--primary-color); color: #fff; padding: 15px 0; }
        .dashboard-header a { color: #fff; text-decoration: none; }
        .card-box { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
    </style>
</head>
<body>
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
                    <a href="add_seed.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'add_seed.php' ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle me-1"></i> Add Seed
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
                    <h4>Add New Seed</h4>
                    <?php if($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Seed Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id" class="form-control" required>
                                <?php foreach($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Price (Rs.)</label>
                                    <input type="number" step="0.01" name="price" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Stock Quantity</label>
                                    <input type="number" name="stock_quantity" class="form-control" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Expiry Date</label>
                                    <input type="date" name="expiry_date" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Quality</label>
                                    <input type="text" name="quality" class="form-control" placeholder="e.g. Hybrid, Organic">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Image</label>
                            <input type="file" name="image" class="form-control-file">
                        </div>
                        <button type="submit" name="add_seed" class="btn btn-primary">Add Seed</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Profile Modal -->
    <div class="modal fade" id="profileModal" tabindex="-1" role="dialog" aria-labelledby="profileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="profileModalLabel">My Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="profileForm" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row">
                            <div class="col-md-4 text-center mb-3">
                                <div class="profile-image-container">
                                    <img src="" id="profilePreview" class="img-fluid rounded-circle mb-2" style="width: 150px; height: 150px; object-fit: cover; border: 3px solid var(--primary-color);">
                                    <div class="mt-2">
                                        <label for="profileImageInput" class="btn btn-sm btn-outline-primary">Change Photo</label>
                                        <input type="file" class="d-none" id="profileImageInput" name="profile_image" accept="image/*" style="display:none;">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="profileName">Full Name</label>
                                        <input type="text" class="form-control" id="profileName" name="name" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="profileEmail">Email</label>
                                        <input type="email" class="form-control" id="profileEmail" name="email" required>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="profilePhone">Phone</label>
                                        <input type="tel" class="form-control" id="profilePhone" name="phone">
                                    </div>
                                    <div class="col-12 form-group">
                                        <label for="profileAddress">Address</label>
                                        <textarea class="form-control" id="profileAddress" name="address" rows="2"></textarea>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="profileCity">City</label>
                                        <input type="text" class="form-control" id="profileCity" name="city">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="profileState">State</label>
                                        <input type="text" class="form-control" id="profileState" name="state">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="profileZip">Zip Code</label>
                                        <input type="text" class="form-control" id="profileZip" name="postal_code">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="profileCountry">Country</label>
                                        <input type="text" class="form-control" id="profileCountry" name="country" value="India">
                                    </div>
                                    <div class="col-12 form-group">
                                        <label for="profileBio">Bio</label>
                                        <textarea class="form-control" id="profileBio" name="bio" rows="3" placeholder="Tell us about yourself..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveProfileBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Open Modal
            $('#openProfileModal').click(function(e) {
                e.preventDefault();
                
                // Fetch current profile data
                $.ajax({
                    url: '../api/customer-profile.php',
                    type: 'GET',
                    data: { action: 'get_profile' },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            const p = response.profile;
                            $('#profileName').val(p.name);
                            $('#profileEmail').val(p.email);
                            $('#profilePhone').val(p.phone);
                            $('#profileAddress').val(p.address);
                            $('#profileCity').val(p.city);
                            $('#profileState').val(p.state);
                            $('#profileZip').val(p.postal_code);
                            $('#profileCountry').val(p.country);
                            $('#profileBio').val(p.bio);
                            
                            // Image preview
                            if (p.image_path) {
                                $('#profilePreview').attr('src', '../' + p.image_path);
                            } else {
                                $('#profilePreview').attr('src', 'https://ui-avatars.com/api/?name=' + encodeURIComponent(p.name));
                            }
                            
                            $('#profileModal').modal('show');
                        } else {
                            alert('Failed to load profile: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Error fetching profile data');
                    }
                });
            });

            // Image Input Change
            $('#profileImageInput').change(function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#profilePreview').attr('src', e.target.result);
                    }
                    reader.readAsDataURL(file);
                }
            });

            // Save Profile
            $('#saveProfileBtn').click(function() {
                const formData = new FormData(document.getElementById('profileForm'));
                
                $.ajax({
                    url: '../api/customer-profile.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            alert('Profile updated successfully!');
                            $('#profileModal').modal('hide');
                            // Update header image and name without reload
                            if (response.profile) {
                                const p = response.profile;
                                const newImg = p.image_path ? '../' + p.image_path : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(p.name);
                                $('.header-profile-img').attr('src', newImg);
                                $('#profileDropdown span').text(p.name.split(' ')[0]);
                            } else {
                                location.reload();
                            }
                        } else {
                            alert('Update failed: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Error updating profile');
                    }
                });
            });
        });
    </script>
</body>
</html>
