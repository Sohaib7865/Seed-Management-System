<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'seller'){
    header('Location: login.php');
    exit();
}
include "../admin/includes/functions.php";
$func = new Functions();
$seller_id = $_SESSION['user_id'];

// Handle Payment Preference Update
if(isset($_POST['update_preference'])){
    $preference = $_POST['payment_preference'];
    if($func->updatePaymentPreference($seller_id, $preference)){
        $msg = "Payment preference updated successfully.";
    } else {
        $error = "Failed to update payment preference.";
    }
}

$seller_data = $func->getSellerById($seller_id);
$my_seeds = $func->getSeedsBySellerId($seller_id);

// Statistics
$total_seeds = $func->countSeedsBySeller($seller_id);
$total_orders = $func->countOrdersBySeller($seller_id);
$total_revenue = $func->calculateRevenueBySeller($seller_id);
$withdrawn_amount = $func->calculateWithdrawnAmount($seller_id);
$available_balance = $total_revenue - $withdrawn_amount;

// Handle Payout Request
if(isset($_POST['request_payout'])){
    $amount = $_POST['amount'];
    $details = $_POST['payment_details'];
    
    if($amount > $available_balance){
        $error = "Insufficient balance.";
    } elseif($amount <= 0) {
        $error = "Invalid amount.";
    } else {
        if($func->requestPayout($seller_id, $amount, $details)){
            $msg = "Payout requested successfully.";
            // Update local vars
            $withdrawn_amount = $func->calculateWithdrawnAmount($seller_id);
            $available_balance = $total_revenue - $withdrawn_amount;
        } else {
            $error = "Failed to request payout.";
        }
    }
}

$payouts = $func->getSellerPayouts($seller_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seller Dashboard - Seed Trade</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/roles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: var(--bg-color); }
        .dashboard-header { 
            background-color: var(--primary-color); 
            color: #ffffffff; 
            padding: 20px 0;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
        }
        .dashboard-header a { color: #ffffffff; text-decoration: none; }
        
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
        /* Profile Dropdown Styles */
        .profile-btn {
            background: rgba(255, 255, 255, 0.5); /* Added background */
            border: none;
            color: var(--text-color);
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
            padding:5px 15px; /* Adjusted padding */
            cursor: pointer;
            border-radius: 50px; /* Added rounded corners */
            backdrop-filter: blur(5px); /* Added blur effect */
            transition: all 0.3s ease;
        }

        .profile-btn:hover {
            background: rgba(255, 255, 255, 0.8); /* Lighter on hover */
        }
        .card-box { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .seed-img-small { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; }
        .stat-card { border-radius: 10px; padding: 20px; color: #fff; margin-bottom: 20px; display: flex; align-items: center; }
        .stat-card .icon { font-size: 2.5rem; margin-right: 20px; opacity: 0.8; }
        .stat-card .info h5 { margin: 0; font-size: 1rem; }
        .stat-card .info h3 { margin: 0; font-size: 1.8rem; font-weight: bold; }
        .bg-blue { background: linear-gradient(45deg, #4099ff, #73b4ff); }
        .bg-green { background: linear-gradient(45deg, #2ed8b6, #59e0c5); }
        .bg-orange { background: linear-gradient(45deg, #FFB64D, #ffcb80); }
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
                    <a href="add_seed.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'add_seed.php' ? 'active' : ''; ?>">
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
            <!-- Statistics -->
            <div class="col-md-3">
                <div class="stat-card bg-blue">
                    <div class="icon"><i class="fas fa-seedling"></i></div>
                    <div class="info">
                        <h5>Total Seeds</h5>
                        <h3><?php echo $total_seeds; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-green">
                    <div class="icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="info">
                        <h5>Total Orders</h5>
                        <h3><?php echo $total_orders; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-orange">
                    <div class="icon"><i class="fas fa-rupee-sign"></i></div>
                    <div class="info">
                        <h5>Total Revenue</h5>
                        <h3>Rs. <?php echo number_format($total_revenue, 2); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-success">
                    <div class="icon"><i class="fas fa-wallet"></i></div>
                    <div class="info">
                        <h5>Available Balance</h5>
                        <h3>Rs. <?php echo number_format($available_balance, 2); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <!-- Wallet / Payout Section -->
                 <div class="card-box mb-4">
                    <h4>Wallet & Payouts</h4>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header bg-primary text-white">Request Payout</div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label>Amount (Max: Rs. <?php echo number_format($available_balance, 2); ?>)</label>
                                            <input type="number" name="amount" class="form-control" max="<?php echo $available_balance; ?>" step="0.01" required>
                                        </div>
                                        <div class="mb-3">
                                            <label>Payment Details (Bank/UPI)</label>
                                            <textarea name="payment_details" class="form-control" required placeholder="Enter Bank Name, Account No, IFSC or UPI ID"></textarea>
                                        </div>
                                        <button type="submit" name="request_payout" class="btn btn-primary btn-block" <?php echo $available_balance <= 0 ? 'disabled' : ''; ?>>Request Withdrawal</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <h5>Payout History</h5>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Processed Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($payouts): ?>
                                            <?php foreach($payouts as $p): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($p['request_date'])); ?></td>
                                                <td>Rs. <?php echo number_format($p['amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge <?php 
                                                        echo $p['status'] == 'approved' ? 'bg-success' : 
                                                            ($p['status'] == 'rejected' ? 'bg-danger' : 'bg-warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($p['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $p['processed_date'] ? date('M d, Y', strtotime($p['processed_date'])) : '-'; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4">No payout history.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <h5 class="mt-4">Procurement Requests (Sold to Platform)</h5>
                            <?php 
                                $procurements = $func->getSellerProcurements($seller_id);
                            ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Item</th>
                                            <th>Qty</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($procurements): ?>
                                            <?php foreach($procurements as $p): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                                                <td><?php echo $p['seed_name']; ?></td>
                                                <td><?php echo $p['quantity']; ?></td>
                                                <td>Rs. <?php echo number_format($p['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge <?php 
                                                        echo $p['status'] == 'approved' ? 'bg-success' : 
                                                            ($p['status'] == 'rejected' ? 'bg-danger' : 'bg-warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($p['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="5">No procurement requests.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                 </div>

                <div class="card-box mb-4">
                    <h4>Payment Preferences</h4>
                    <?php if(isset($msg)) echo "<div class='alert alert-success'>$msg</div>"; ?>
                    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
                    <form method="POST" class="form-inline">
                        <label class="mr-2">I accept:</label>
                        <select name="payment_preference" class="form-control mr-2">
                            <option value="cash" <?php echo (isset($seller_data['payment_preference']) && $seller_data['payment_preference'] == 'cash') ? 'selected' : ''; ?>>Cash Only</option>
                            <option value="online" <?php echo (isset($seller_data['payment_preference']) && $seller_data['payment_preference'] == 'online') ? 'selected' : ''; ?>>Online Only</option>
                            <option value="both" <?php echo (!isset($seller_data['payment_preference']) || $seller_data['payment_preference'] == 'both') ? 'selected' : ''; ?>>Both (Cash & Online)</option>
                        </select>
                        <button type="submit" name="update_preference" class="btn btn-primary">Update</button>
                    </form>
                </div>

                <div class="card-box">
                    <h4>My Inventory</h4>
                    <a href="add_seed.php" class="btn btn-success float-right mb-3"><i class="fas fa-plus"></i> Add New Seed</a>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($my_seeds): ?>
                                <?php foreach($my_seeds as $seed): ?>
                                    <tr>
                                        <td>
                                            <?php if($seed['image_path']): ?>
                                                <img src="../<?php echo $seed['image_path']; ?>" class="seed-img-small">
                                            <?php else: ?>
                                                <img src="../assets/images/leaf.png" class="seed-img-small">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $seed['name']; ?></td>
                                        <td><?php echo $seed['category_name']; ?></td>
                                        <td>Rs. <?php echo number_format($seed['price'], 2); ?></td>
                                        <td><?php echo $seed['stock_quantity']; ?></td>
                                        <td>
                                            <?php if($seed['status'] == 1): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="edit_seed.php?id=<?php echo $seed['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-edit"></i></a>
                                            <a href="delete_seed.php?id=<?php echo $seed['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this seed?');"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No seeds found. Start selling!</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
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
