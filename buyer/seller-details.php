<?php 
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'buyer'){
    header('Location: login.php');
    exit();
}
include "../admin/includes/functions.php";
$func = new Functions();

if(!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$seller_id = $_GET['id'];
$seller = $func->getSellerById($seller_id);

if(!$seller) {
    echo "<script>alert('Seller not found'); window.location.href='index.php';</script>";
    exit();
}

$earnings = $func->calculateProcurementRevenue($seller_id);
$topItem = $func->getSellerTopItem($seller_id);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Details - <?php echo $seller['name']; ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&family=Overpass:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/roles.css">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="buyer-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        .seller-details-section {
            padding: 100px 0;
            background-color: var(--bg-color);
        }
        .seller-card-large {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            padding: 40px;
            text-align: center;
        }
        .seller-img-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
            margin: 0 auto 20px;
            border: 5px solid var(--primary-color);
        }
        .seller-stats {
            margin-top: 30px;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 20px;
        }
        .stat-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            min-width: 200px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: var(--primary-color);
            display: block;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            background: rgba(0,123,255,0.08);
            border: 1px solid rgba(0,123,255,0.25);
            padding: 8px 14px;
            border-radius: 999px;
        }
        .back-btn:hover {
            background: rgba(0,123,255,0.12);
            border-color: rgba(0,123,255,0.35);
        }
    </style>
</head>

<body class="body-fixed role-buyer">
    
    <header class="site-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-2">
                    <div class="header-logo">
                        <a href="index.php">
                            <span style="font-size: 24px; font-weight: bold; color: var(--primary-color);">SeedTrade</span>
                        </a>
                    </div>
                </div>
                <div class="col-lg-10 text-right">
                    <a href="index.php" class="header-btn"><i class="uil uil-home"></i> Back to Home</a>
                </div>
            </div>
        </div>
    </header>

    <section class="seller-details-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <a href="index.php" class="back-btn"><i class="uil uil-arrow-left"></i> Back to Sellers</a>
                    
                    <div class="seller-card-large">
                        <?php 
                        $img_rel = isset($seller['image_path']) ? $seller['image_path'] : '';
                        $candidate = $img_rel ? ('../' . $img_rel) : '';
                        $img_url = ($candidate && file_exists($candidate)) ? $candidate : '../admin/dist/img/user-gear.svg';
                        ?>
                        <div style="background-image: url('<?php echo htmlspecialchars($img_url, ENT_QUOTES); ?>');" class="seller-img-large"></div>
                        
                        <h1 class="h2-title"><?php echo $seller['name']; ?></h1>
                        <div class="seller-rating mb-3" style="color: #ffc107; font-size: 24px;">
                            <?php 
                            $rating = isset($seller['rating']) ? intval($seller['rating']) : 0;
                            for($i = 1; $i <= 5; $i++) {
                                if($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                        
                        <p class="lead mb-4"><?php echo isset($seller['bio']) && $seller['bio'] ? $seller['bio'] : 'No bio available.'; ?></p>
                        
                        <div class="row text-left mb-4">
                            <div class="col-md-6 offset-md-3">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item"><strong>Email:</strong> <?php echo $seller['email']; ?></li>
                                    <li class="list-group-item"><strong>Address:</strong> <?php echo $seller['address']; ?></li>
                                    <li class="list-group-item"><strong>Member Since:</strong> <?php echo date('F d, Y', strtotime($seller['created_at'])); ?></li>
                                </ul>
                            </div>
                        </div>

                        <div class="seller-stats">
                            <div class="stat-box">
                                <span class="stat-value">Rs. <?php echo number_format($earnings, 2); ?></span>
                                <span class="stat-label">Total Earnings</span>
                            </div>
                            <div class="stat-box">
                                <span class="stat-value"><?php echo $topItem ? $topItem['seed_name'] : 'None'; ?></span>
                                <span class="stat-label">Most Sold Item</span>
                            </div>
                            <?php if($topItem): ?>
                            <div class="stat-box">
                                <span class="stat-value"><?php echo $topItem['total_qty']; ?></span>
                                <span class="stat-label">Units Sold (Top Item)</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer same as index (simplified) -->
    <footer class="site-footer" id="contact">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <p>© 2024 Seed Trade. All Rights Reserved.</p>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>
