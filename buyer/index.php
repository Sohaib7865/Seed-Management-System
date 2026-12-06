<?php 
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'buyer'){
    header('Location: login.php');
    exit();
}
// Ensure core functions are available for profile/auth enforcement
include "../admin/includes/functions.php";
$func = new Functions();
$seeds = $func->getAllSeeds();
$categories = $func->getAllCategories();
$sellers = $func->getAllSellers();

include __DIR__ . "/../api/java_seed_search.php";

$searchQuery = isset($_GET['q']) ? (string)$_GET['q'] : '';
$searchSort = isset($_GET['sort']) ? (string)$_GET['sort'] : 'name';
$searchDir = isset($_GET['dir']) ? (string)$_GET['dir'] : 'asc';

if (isset($_GET['seller_info'])) {
    $id = isset($_GET['id']) ? (string)$_GET['id'] : '';
    $seller = $func->getSellerById($id);
    $earnings = $func->calculateProcurementRevenue($id);
    $procurements = $func->getSellerProcurements($id);
    $itemsSold = 0;
    if (is_array($procurements)) {
        foreach ($procurements as $p) {
            $status = isset($p['status']) ? (string)$p['status'] : '';
            $qty = isset($p['quantity']) ? (int)$p['quantity'] : 0;
            if ($status === 'approved') {
                $itemsSold += $qty;
            }
        }
    }
    $seedsList = $func->getSeedsBySellerId($id);
    $seedsCount = is_array($seedsList) ? count($seedsList) : 0;
    $topItem = $func->getSellerTopItem($id);
    $topItemName = $topItem ? $topItem['seed_name'] : '';
    $rating = isset($seller['rating']) ? (int)$seller['rating'] : 0;
    $joined = isset($seller['created_at']) ? date('F d, Y', strtotime($seller['created_at'])) : '';
    $imgRel = isset($seller['image_path']) ? $seller['image_path'] : '';
    $imgCandidate = $imgRel ? ('../' . $imgRel) : '';
    $imgUrl = ($imgCandidate && file_exists($imgCandidate)) ? $imgCandidate : '../admin/dist/img/user-gear.svg';
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => (bool)$seller,
        'id' => $id,
        'name' => $seller ? (string)$seller['name'] : '',
        'image' => $imgUrl,
        'rating' => $rating,
        'joined' => $joined,
        'items_sold' => $itemsSold,
        'revenue' => (float)$earnings,
        'seeds_count' => $seedsCount,
        'top_item' => $topItemName,
        'email' => $seller ? (string)$seller['email'] : '',
        'address' => $seller ? (string)$seller['address'] : '',
    ]);
    exit();
}

if (isset($_GET['suggest'])) {
    $q = isset($_GET['q']) ? (string)$_GET['q'] : '';
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $texts = java_seed_suggest_with_items($seeds, $q, $limit, 8099);
    if (empty($texts)) {
        $texts = php_seed_suggest($seeds, $q, $limit);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['query' => $q, 'texts' => $texts]);
    exit();
}

if (trim($searchQuery) !== '') {
    $ids = java_seed_search_ids_with_items($seeds, $searchQuery, $searchSort, $searchDir, 8099);

    if (!empty($ids)) {
        $seedById = [];
        foreach ($seeds as $it) {
            $seedById[(string)$it['id']] = $it;
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($seedById[(string)$id])) {
                $ordered[] = $seedById[(string)$id];
            }
        }

        $seeds = $ordered;
    } else {
        $seeds = php_seed_search_and_sort($seeds, $searchQuery, $searchSort, $searchDir);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seed Trade System</title>
    <!-- Google Fonts for Wassiyati style -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@100..900&family=Overpass:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

    <!-- for icons  -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- bootstrap  -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/roles.css">
    <!-- for swiper slider  -->
    <link rel="stylesheet" href="../assets/css/swiper-bundle.min.css">

    <!-- fancy box  -->
    <link rel="stylesheet" href="../assets/css/jquery.fancybox.min.css">
    <!-- custom css  -->
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="buyer-theme.css">
    <link rel="stylesheet" href="wassiyati-video.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>

<body class="body-fixed role-buyer">
    <!-- start of header  -->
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
                <div class="col-lg-10">
                    <div class="main-navigation">
                        <button class="menu-toggle"><span></span><span></span></button>
                        <nav class="header-menu">
                            <ul class="menu seed-nav-menu">
                                <li><a href="#home">Home</a></li>
                                <li><a href="#about">About</a></li>
                                <li><a href="#menu">Seeds</a></li>
                                <li><a href="#gallery">Gallery</a></li>
                                <li><a href="#blog">Blog</a></li>
                                <li><a href="#contact">Contact</a></li>
                            </ul>
                        </nav>
                        <div class="header-right">
                            <form action="#menu" method="get" class="header-search-form for-des">
                                <input type="search" class="form-input" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search Seeds...">
                                <div id="search-suggestions" class="search-suggestions"></div>
                                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($searchSort); ?>">
                                <input type="hidden" name="dir" value="<?php echo htmlspecialchars($searchDir); ?>">
                                <button type="submit">
                                    <i class="uil uil-search"></i>
                                </button>
                            </form>
                            <a class="header-btn header-cart">
                                <i class="uil uil-shopping-bag"></i>
                                <span class="cart-number">0</span>
                            </a>
                            <div id="buyer-profile-section" class="header-btn">
                                <?php if(isset($_SESSION['user_id'])): 
                                    $currentUser = $func->getCustomerById($_SESSION['user_id']);
                                    $profileImg = !empty($currentUser['image_path']) && file_exists('../' . $currentUser['image_path']) ? '../' . $currentUser['image_path'] : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['user_name']) . '&background=random';
                                ?>
                                <div class="dropdown">
                                    <button class="profile-btn" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                        <img src="<?php echo htmlspecialchars($profileImg); ?>" alt="Profile" class="header-profile-img" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-color);">
                                        <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                                        <li><a class="dropdown-item" href="profile.php"><i class="uil uil-user-circle me-2"></i>My Profile</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="logout.php"><i class="uil uil-signout me-2"></i>Logout</a></li>
                                    </ul>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <style>
        /* Profile Dropdown Styles */
        .profile-btn {
            background: none;
            border: none;
            color: var(--text-color);
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
            padding: 5px 10px;
            cursor: pointer;
        }
        
        .profile-btn i {
            font-size: 20px;
            color: var(--primary-color);
        }
        
        .dropdown-menu {
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-radius: 10px;
            padding: 10px;
        }
        
        .dropdown-item {
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .dropdown-item:hover {
            background-color: var(--accent-color);
            color: var(--primary-color);
        }
    </style>
    <!-- header ends  -->


    <div class="cart-overlay"></div>
            <div class="cart-sidebar">
                <div class="cart-header">
                    <h3>Your Cart</h3>
                    <button class="close-cart"><i class="fas fa-times"></i></button>
                </div>
                <div class="cart-items"></div>
                <div class="cart-footer">
                    <div class="cart-summary">
                        <div class="cart-summary-row">
                            <span>Subtotal</span>
                            <span class="cart-subtotal">Rs. 0</span>
                        </div>
                        <div class="cart-total-row">
                            <span>Total (incl. delivery)</span>
                            <span class="cart-total">Rs. 0</span>
                        </div>
                    </div>
                    <button class="checkout-btn">Checkout</button>
                </div>
            </div>

            <!-- Notification -->
            <div id="notification" class="notification"></div>

    <div id="viewport">
        <div id="js-scroll-content">
            
            <!-- Hero Video Section -->
            <section class="hero-video-wrapper" id="home">
                <video autoplay muted loop playsinline class="hero-video">
                    <source src="../assets/images/salman.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <div class="hero-overlay"></div>
                
                <div class="swiper hero-swiper">
                    <div class="swiper-wrapper">
                        <!-- Slide 1 -->
                        <div class="swiper-slide">
                            <div class="hero-content">
                                <h1 class="hero-title">Shaping Agriculture Worldwide</h1>
                                <p class="hero-subtitle">Premium seeds for a sustainable future. 20+ years of global expertise.</p>
                                <a href="#menu" class="hero-btn">Explore Our Seeds</a>
                            </div>
                        </div>
                        <!-- Slide 2 -->
                        <div class="swiper-slide">
                            <div class="hero-content">
                                <h1 class="hero-title">Innovation in Every Harvest</h1>
                                <p class="hero-subtitle">Advanced crop solutions for maximum yield and quality.</p>
                                <a href="#about" class="hero-btn">Learn More</a>
                            </div>
                        </div>
                        <!-- Slide 3 -->
                        <div class="swiper-slide">
                            <div class="hero-content">
                                <h1 class="hero-title">Growing Together</h1>
                                <p class="hero-subtitle">Connecting farmers with the best resources globally.</p>
                                <a href="#contact" class="hero-btn">Join Us</a>
                            </div>
                        </div>
                    </div>
                    <div class="swiper-pagination"></div>
                </div>
            </section>
            <div class="modal fade" id="sellerQuickModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-4 text-center">
                                    <div id="sellerQuickImg" style="width:160px;height:160px;border-radius:50%;background-size:cover;background-position:center;margin:0 auto;border:5px solid var(--primary-color);"></div>
                                </div>
                                <div class="col-md-8">
                                    <h3 id="sellerQuickName"></h3>
                                    <div id="sellerQuickStars" style="color:#ffc107;font-size:18px;"></div>
                                    <p id="sellerQuickBio" class="mt-2"></p>
                                    <div class="row mt-3">
                                        <div class="col-sm-6"><strong>Email:</strong> <span id="sellerQuickEmail"></span></div>
                                        <div class="col-sm-6"><strong>Address:</strong> <span id="sellerQuickAddress"></span></div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-sm-6"><strong>Member Since:</strong> <span id="sellerQuickMember"></span></div>
                                        <div class="col-sm-6"><strong>Total Seeds:</strong> <span id="sellerQuickSeeds"></span></div>
                                    </div>
                                    <div class="mt-3"><strong>Top Item:</strong> <span id="sellerQuickTop"></span></div>
                                    <div class="mt-4 d-flex gap-2">
                                        <a id="sellerQuickProfile" class="btn btn-primary" href="#">View Full Profile</a>
                                        <a id="sellerQuickContact" class="btn btn-outline-primary" href="#">Contact Seller</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Trust & Global Presence -->
            <section class="global-section">
                <div class="container">
                    <div class="row justify-content-center mb-5">
                        <div class="col-lg-8" data-aos="fade-up">
                            <h2 class="h1-title mb-4">Global Reach, Local Impact</h2>
                            <p class="lead">We are a group of farmers, packers, and traders supplying grains, legumes, and seeds for the bird, small pet, and human consumption industries.</p>
                        </div>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-item" data-aos="zoom-in" data-aos-delay="100">
                            <span class="stat-number" data-target="20" data-suffix="+">0+</span>
                            <span class="stat-label">Years Experience</span>
                        </div>
                        <div class="stat-item" data-aos="zoom-in" data-aos-delay="200">
                            <span class="stat-number" data-target="57" data-suffix="">0</span>
                            <span class="stat-label">Countries Served</span>
                        </div>
                        <div class="stat-item" data-aos="zoom-in" data-aos-delay="300">
                            <span class="stat-number" data-target="100" data-suffix="%">0%</span>
                            <span class="stat-label">Quality Guaranteed</span>
                        </div>
                        <div class="stat-item" data-aos="zoom-in" data-aos-delay="400">
                            <span class="stat-number" data-target="7" data-suffix="">0</span>
                            <span class="stat-label">Production Hubs</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Process Section (New) -->
            <section class="process-section" id="our-process">
                <div class="container">
                    <div class="text-center mb-5" data-aos="fade-up">
                        <h2 class="h1-title">Our Process</h2>
                        <p>From planting to delivery, we ensure excellence.</p>
                    </div>
                    <div class="row position-relative">
                        <!-- Progress Line Container -->
                        <div class="process-line-container d-none d-lg-block">
                            <div class="process-line-fill"></div>
                        </div>

                        <div class="col-lg-3 col-md-6 process-item" data-step="1">
                            <div class="process-step">
                                <div class="process-icon-wrapper">
                                    <svg class="process-ring" width="110" height="110">
                                        <circle class="process-circle-bg" stroke="#e8f5e9" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                        <circle class="process-circle" stroke="#2E7D32" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                    </svg>
                                    <i class="uil uil-pagelines"></i>
                                </div>
                                <h4 class="process-title">Planting</h4>
                                <p>Careful selection of the best soil and seeds.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 process-item" data-step="2">
                            <div class="process-step">
                                <div class="process-icon-wrapper">
                                    <svg class="process-ring" width="110" height="110">
                                        <circle class="process-circle-bg" stroke="#e8f5e9" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                        <circle class="process-circle" stroke="#2E7D32" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                    </svg>
                                    <i class="uil uil-flask"></i>
                                </div>
                                <h4 class="process-title">Processing</h4>
                                <p>Advanced cleaning and quality control.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 process-item" data-step="3">
                            <div class="process-step">
                                <div class="process-icon-wrapper">
                                    <svg class="process-ring" width="110" height="110">
                                        <circle class="process-circle-bg" stroke="#e8f5e9" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                        <circle class="process-circle" stroke="#2E7D32" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                    </svg>
                                    <i class="uil uil-box"></i>
                                </div>
                                <h4 class="process-title">Packing</h4>
                                <p>Secure packaging to maintain freshness.</p>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 process-item" data-step="4">
                            <div class="process-step">
                                <div class="process-icon-wrapper">
                                    <svg class="process-ring" width="110" height="110">
                                        <circle class="process-circle-bg" stroke="#e8f5e9" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                        <circle class="process-circle" stroke="#2E7D32" stroke-width="4" fill="transparent" r="52" cx="55" cy="55"/>
                                    </svg>
                                    <i class="uil uil-truck"></i>
                                </div>
                                <h4 class="process-title">Delivery</h4>
                                <p>Efficient logistics to your doorstep.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Video Showcase Section -->
            <section class="video-showcase">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-6" data-aos="fade-right">
                            <h2 class="mb-4" style="font-size: 2.5rem; font-weight: 700;">Innovation in Every Seed</h2>
                            <p class="mb-4" style="font-size: 1.1rem; opacity: 0.9;">
                                Discover how our specialized crop programs are revolutionizing the industry. 
                                We combine traditional farming wisdom with modern technology to deliver superior yields.
                            </p>
                            <a href="#contact" class="sec-btn" style="background: white; color: black;">Partner With Us</a>
                        </div>
                        <div class="col-lg-6" data-aos="fade-left">
                            <div class="video-container">
                                <!-- Corporate video -->
                                <video id="innovation-video" controls muted poster="../assets/images/main-b.jpg">
                                    <source src="../assets/videos/Getty_Images_1406018859_770e641e1d.mp4" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Modified Feature Section -->
            <section class="section bg-white">
                <div class="container">
                     <div class="row gap-4 justify-content-center">
                          <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up-right" data-aos-duration="1000">
                            <div class='header-cards hover:text-white transition-all overflow-hidden relative bg-white md:p-6 p-3 rounded-2xl flex flex-col justify-between h-full shadow-sm'>
                              <div class='relative z-10'>
                                <div class="icon bg-green-50 flex justify-center items-center rounded-3xl p-3 w-20 h-20">
                                  <span class="material-icons-round text-6xl text-[#2E7D32]">eco</span>
                                </div>
                                <h5 class='font-bold text-2xl mt-5 mb-3 text-[#1B5E20]'>100% Organic</h5>
                              </div>
                              <p class='font-light relative z-10 text-gray-600'>Our seeds are harvested from 100% organic farms, ensuring no chemicals or GMOs are used in the process.</p>
                            </div>
                          </div>
                          
                          <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up" data-aos-duration="1000">
                            <div class='header-cards hover:text-white transition-all overflow-hidden relative bg-white md:p-6 p-3 rounded-2xl flex flex-col justify-between h-full shadow-sm'>
                              <div class='relative z-10'>  
                                <div class="icon bg-green-50 flex justify-center items-center rounded-3xl p-3 w-20 h-20">
                                  <span class="material-icons-round text-6xl text-[#2E7D32]">local_shipping</span>
                                </div>
                                <h5 class='font-bold text-2xl mt-5 mb-3 text-[#1B5E20]'>Global Logistics</h5>
                              </div>
                              <p class='font-light relative z-10 text-gray-600'>We ensure your seeds reach you in perfect condition, utilizing our advanced global supply chain network.</p>
                            </div>
                          </div>
                          
                          <div class="col-lg-3 col-md-6 mb-4" data-aos="fade-up-left" data-aos-duration="1000">
                            <div class='header-cards hover:text-white transition-all overflow-hidden relative bg-white md:p-6 p-3 rounded-2xl flex flex-col justify-between h-full shadow-sm'>
                              <div class='relative z-10'>
                                <div class="icon bg-green-50 flex justify-center items-center rounded-3xl p-3 w-20 h-20">
                                  <span class="material-icons-round text-6xl text-[#2E7D32]">verified</span>
                                </div>
                                <h5 class='font-bold text-2xl mt-5 mb-3 text-[#1B5E20]'>Certified Quality</h5>
                              </div>
                              <p class='font-light relative z-10 text-gray-600'>All our seeds are certified by agricultural boards to guarantee high germination rates and disease resistance.</p>
                            </div>
                          </div>
                     </div>
                </div>
            </section>

            <section class="brands-sec">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="brand-title mb-5">
                                <h5 class="h5-title">Global Partners & Certifications</h5>
                            </div>
                            <div class="brands-row">
                                <div class="brands-box">
                                    <img src="../assets/images/brands/b1.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="../assets/images/brands/b2.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="../assets/images/brands/b3.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="../assets/images/brands/b4.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="../assets/images/brands/b5.png" alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="about-sec section" id="about">
                <div class="container">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="sec-title text-center mb-5">
                                <p class="sec-sub-title mb-3">About Us</p>
                                <h2 class="h2-title">Discover our <span>seed quality</span></h2>
                                <div class="sec-title-shape mb-4">
                                    <img src="../assets/images/title-shape.svg" alt="">
                                </div>
                                <p>We are dedicated to providing the highest quality seeds to farmers and gardeners. Our seeds are sourced from trusted growers and are tested for high germination rates and purity. Whether you are looking for vegetables, fruits, or flowers, we have the perfect seeds for your needs.</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                             <!-- Wassiyati Video Section Structure -->
                             <div class="wassiyati-video-section">
                                <div class="wassiyati-flex-wrapper">
                                  <div class="wassiyati-video-block">
                                    <video class="wassiyati-video-element" src="../wassiyati-v2/assets/images/video.mp4" autoplay muted loop></video>
                                    <div class="wassiyati-ripple-container">
                                        <a href="../wassiyati-v2/assets/images/video.mp4" class="wassiyati-play-btn" data-fancybox data-caption="Watch our short video to understand our all-in-one digital solution to store your Wassiyah, debts, docs, videos and social media legacies, while giving a controlled access to up to 4 executors.">
                                          <span class="material-icons-round wassiyati-play-icon">play_arrow</span>
                                        </a>
                                    </div>
                                    <div class="wassiyati-overlay"></div>
                                    <div class='wassiyati-video-content'>
                                      <h6 class="wassiyati-step-badge" data-aos="fade-up" data-aos-duration="1000">Our Steps</h6>
                                      <h3 class='wassiyati-content-title' data-aos="fade-right" data-aos-duration="1500">How does it work?</h3>
                                      <p class='wassiyati-content-desc' data-aos="fade-up" data-aos-duration="2000">In the globalized and fast-moving world we live in, Discover our all-in-one digital solution to store your seed varieties, track orders, manage supplier contracts, and monitor inventory levels, while giving controlled access to up to 4 team members for efficient agricultural business management.</p>
                                  </div>
                                </div>
                             </div>
                             <!-- End Wassiyati Video Section -->
                        </div>
                    </div>
                </div>
            </section>

            <section style="background-image: url(../assets/images/menu-bg.png);"
                class="our-menu section bg-light repeat-img" id="menu">
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">our seeds</p>
                                    <h2 class="h2-title">Plant today, <span>harvest tomorrow</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="../assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="menu-tab-wp">
                            <div class="row">
                                <div class="col-lg-12 m-auto">
                                    <div class="menu-tab text-center">
                                        <ul class="filters">
                                            <div class="filter-active"></div>
                                            <li class="filter" data-filter="all">
                                                <img src="../assets/images/menu-1.png" alt="">
                                                All
                                            </li>
                                            <?php foreach($categories as $cat): ?>
                                            <li class="filter" data-filter=".category-<?php echo $cat['id']; ?>">
                                                <img src="../assets/images/menu-2.png" alt="">
                                                <?php echo $cat['name']; ?>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="menu-list-row">
                            <div class="row g-xxl-5 bydefault_show" id="menu-dish">
                                        <?php if($seeds): ?>
                                            <?php foreach($seeds as $item): ?>
                                                <div class="col-lg-4 col-sm-6 seed-box-wp category-<?php echo $item['category_id']; ?>">
                                                    <div class="seed-box text-center" data-id="<?php echo $item['id']; ?>">
                                                        <div class="seed-img">
                                                            <?php 
                                                                $seed_img_rel = isset($item['image_path']) ? $item['image_path'] : '';
                                                                $seed_candidate = $seed_img_rel ? ('../' . $seed_img_rel) : '';
                                                                $seed_img_url = ($seed_candidate && file_exists($seed_candidate)) ? $seed_candidate : '../assets/images/leaf.png';
                                                            ?>
                                                            <img src="<?php echo htmlspecialchars($seed_img_url, ENT_QUOTES); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                                            <!-- Hover Overlay -->
                                                            <div class="seed-overlay">
                                                                <a href="#" class="overlay-btn">Quick View</a>
                                                            </div>
                                                        </div>
                                                        <div class="seed-rating">
                                                            <?php 
                                                                $seedRating = isset($item['rating']) ? (float)$item['rating'] : 0.0;
                                                                if ($seedRating < 0) $seedRating = 0.0;
                                                                if ($seedRating > 5) $seedRating = 5.0;
                                                                $seedRating = round($seedRating * 2) / 2;
                                                                $full = (int)floor($seedRating);
                                                                $half = ($seedRating - $full) >= 0.5 ? 1 : 0;
                                                                $empty = 5 - $full - $half;
                                                                for ($i=0; $i<$full; $i++) echo '<i class="fas fa-star"></i>';
                                                                if ($half) echo '<i class="fas fa-star-half-alt"></i>';
                                                                for ($i=0; $i<$empty; $i++) echo '<i class="far fa-star"></i>';
                                                            ?>
                                                        </div>
                                                        <div class="seed-title">
                                                            <h3 class="h3-title"><?php echo $item['name']; ?></h3>
                                                            <p>Sold by: <?php echo !empty($item['seller_name']) ? htmlspecialchars($item['seller_name']) : 'SeedTrade'; ?></p>
                                                        </div>
                                                        <div class="seed-info">
                                                            <ul>
                                                                <li>
                                                                    <p>Type</p>
                                                                    <b><?php echo $item['category_name']; ?></b>
                                                                </li>
                                                                <li>
                                                                    <p>Stock</p>
                                                                    <b><?php echo $item['stock_quantity']; ?></b>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                        <div class="seed-bottom-row">
                                                            <ul>
                                                                <li>
                                                                    <b>Rs. <?php echo number_format($item['price'], 2); ?></b>
                                                                </li>
                                                                <li>
                                                                    <button class="seed-add-btn">
                                                                        <i class="uil uil-plus"></i>
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <h1>No seeds available</h1>
                                        <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="two-col-sec section">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-5">
                            <div class="sec-img mt-5">
                                <img src="../assets/images/leaf.png" alt="">
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="sec-text">
                                <h2 class="xxl-title">Sustainable Farming</h2>
                                <p>We believe in the power of nature. Our seeds are harvested using sustainable farming practices that preserve the soil and protect the environment. By choosing our seeds, you are supporting a healthier planet and a more sustainable future for agriculture.</p>
                                <p>Our commitment to quality ensures that you get the best yield every harvest season.</p>

                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="two-col-sec section pt-0">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-6 order-lg-1 order-2">
                            <div class="sec-text">
                                <h2 class="xxl-title">High Germination Rate</h2>
                                <p>Our seeds are rigorously tested to ensure high germination rates. We understand that every seed counts, and we want to maximize your success. Whether you are a commercial farmer or a home gardener, you can trust our seeds to deliver excellent results.</p>
                                <p>Join thousands of satisfied customers who trust us for their planting needs.</p>
                            </div>
                        </div>
                        <div class="col-lg-6 order-lg-2 order-1">
                            <div class="sec-img">
                                <img src="../assets/images/mashroom.png" alt="" style="max-width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="book-table section bg-light" id="gallery">
                <div class="book-table-shape">
                    <img src="../assets/images/table-leaves-shape.png" alt="">
                </div>

                <div class="book-table-shape book-table-shape2">
                    <img src="../assets/images/table-leaves-shape.png" alt="">
                </div>

                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <!-- <p class="sec-sub-title mb-3">Gallery</p>
                                    <h2 class="h2-title">Our <span>Gallery</span></h2> -->
                                    <p class="sec-sub-title mb-3">Results</p>
                                    <h2 class="h2-title">Harvest Hope<span>Get 0utput</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="../assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-10 m-auto">
                                <div class="book-table-img-slider" id="icon">
                                    <div class="swiper-wrapper">
                                        <a href="../assets/images/bt1.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt1.jpg)"></a>
                                        <a href="../assets/images/bt2.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt2.jpg)"></a>
                                        <a href="../assets/images/bt3.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt3.jpg)"></a>
                                        <a href="../assets/images/bt4.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt4.jpg)"></a>
                                        <a href="../assets/images/bt1.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt1.jpg)"></a>
                                        <a href="../assets/images/bt2.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt2.jpg)"></a>
                                        <a href="../assets/images/bt3.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt3.jpg)"></a>
                                        <a href="../assets/images/bt4.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(../assets/images/bt4.jpg)"></a>
                                    </div>

                                    <div class="swiper-button-wp">
                                        <div class="swiper-button-prev swiper-button">
                                            <i class="uil uil-angle-left"></i>
                                        </div>
                                        <div class="swiper-button-next swiper-button">
                                            <i class="uil uil-angle-right"></i>
                                        </div>
                                    </div>
                                    <div class="swiper-pagination"></div>
                                </div>
                            </div>
                        </div>


                    </div>
                </div>

            </section>

            <section class="our-team section">
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">Our Team</p>
                                    <h2 class="h2-title">Meet our Sellers</h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="../assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="seller-swiper-container">
                            <?php 
                                $ringSellers = $sellers ?: [];
                                $countRing = is_array($ringSellers) ? count($ringSellers) : 0;
                                $stepDeg = $countRing > 0 ? (360 / $countRing) : 36;
                            ?>
                            <?php if($countRing > 0): ?>
                            <div class="seller-3d-container">
                                <div class="seller-3d-ring" style="--step: <?php echo $stepDeg; ?>deg;">
                                    <?php $i=0; foreach($ringSellers as $seller): 
                                        $img_rel = isset($seller['image_path']) ? $seller['image_path'] : '';
                                        $candidate = $img_rel ? ('../' . $img_rel) : '';
                                        $img_url = ($candidate && file_exists($candidate)) ? $candidate : '../admin/dist/img/user-gear.svg';
                                        $rating = isset($seller['rating']) ? intval($seller['rating']) : 0;
                                        $bio = isset($seller['bio']) && $seller['bio'] ? $seller['bio'] : '';
                                        $email = isset($seller['email']) ? $seller['email'] : '';
                                        $address = isset($seller['address']) ? $seller['address'] : '';
                                        $memberSince = isset($seller['created_at']) ? date('F d, Y', strtotime($seller['created_at'])) : '';
                                        $sellerSeeds = $func->getSeedsBySellerId($seller['id']);
                                        $seedsCount = is_array($sellerSeeds) ? count($sellerSeeds) : 0;
                                        $topItem = $func->getSellerTopItem($seller['id']);
                                        $topItemName = $topItem ? $topItem['seed_name'] : '';
                                    ?>
                                    <span style="--i:<?php echo $i; ?>">
                                        <a href="seller-details.php?id=<?php echo $seller['id']; ?>"
                                           class="seller-3d-card"
                                           data-id="<?php echo $seller['id']; ?>"
                                           data-name="<?php echo htmlspecialchars($seller['name']); ?>"
                                           data-img="<?php echo htmlspecialchars($img_url); ?>"
                                           data-rating="<?php echo $rating; ?>"
                                           data-bio="<?php echo htmlspecialchars($bio); ?>"
                                           data-email="<?php echo htmlspecialchars($email); ?>"
                                           data-address="<?php echo htmlspecialchars($address); ?>"
                                           data-member="<?php echo htmlspecialchars($memberSince); ?>"
                                           data-seeds="<?php echo $seedsCount; ?>"
                                           data-topitem="<?php echo htmlspecialchars($topItemName); ?>">
                                            <div class="seller-3d-photo" style="background-image:url('<?php echo htmlspecialchars($img_url); ?>')"></div>
                                            <div class="seller-3d-overlay">
                                                <div class="seller-3d-name"><?php echo $seller['name']; ?></div>
                                                <div class="seller-3d-meta">
                                                    <span class="badge seeds"><?php echo $seedsCount; ?> seeds</span>
                                                    <span class="badge top"><?php echo $topItemName ?: 'No top item'; ?></span>
                                                </div>
                                                <div class="seller-3d-stars">
                                                    <?php for($s=1;$s<=5;$s++){ echo $s<=$rating?'<i class="fas fa-star"></i>':'<i class="far fa-star"></i>'; } ?>
                                                </div>
                                            </div>
                                        </a>
                                    </span>
                                    <?php $i++; endforeach; ?>
                                </div>
                            </div>
                            <?php else: ?>
                                <div class="col-12 text-center">
                                    <h2>No sellers available at the moment. Please check back later.</h2>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div id="seller-dual" class="seller-dual hidden">
                            <div class="seller-dual-inner">
                                <div class="seller-dual-left">
                                    <h3 class="dual-name" id="dualName"></h3>
                                    <div class="dual-stars" id="dualStars"></div>
                                    <div class="dual-stats">
                                        <div class="stat"><span class="label">Member Since</span><span class="value" id="dualJoined"></span></div>
                                        <div class="stat"><span class="label">Items Sold</span><span class="value" id="dualItemsSold"></span></div>
                                        <div class="stat"><span class="label">Total Revenue</span><span class="value" id="dualRevenue"></span></div>
                                        <div class="stat"><span class="label">Seeds Listed</span><span class="value" id="dualSeedsCount"></span></div>
                                        <div class="stat"><span class="label">Top Item</span><span class="value" id="dualTopItem"></span></div>
                                    </div>
                                    <div class="dual-contact">
                                        <div><i class="uil uil-envelope"></i> <span id="dualEmail"></span></div>
                                        <div><i class="uil uil-map-marker"></i> <span id="dualAddress"></span></div>
                                    </div>
                                    <div class="dual-actions">
                                        <a class="btn btn-primary" id="dualProfile" href="#">View Full Profile</a>
                                        <a class="btn btn-outline-primary" id="dualContact" href="#">Contact</a>
                                    </div>
                                </div>
                                <div class="seller-dual-right" id="dualRight">
                                    <div class="dual-photo"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="testimonials section bg-light">
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">What they say</p>
                                    <h2 class="h2-title">What our customers <span>say about us</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="../assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-5">
                                <div class="testimonials-img">
                                    <img src="../assets/images/testimonial-img.png" alt="">
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="testimonials-box">
                                            <div class="testimonial-box-top">
                                                <div class="testimonials-box-img back-img"
                                                    style="background-image: url(../assets/images/testimonials/t1.jpg);">
                                                </div>
                                                <div class="star-rating-wp">
                                                    <div class="star-rating">
                                                        <span class="star-rating__fill" style="width:85%"></span>
                                                    </div>
                                                </div>

                                            </div>
                                            <div class="testimonials-box-text">
                                                <h3 class="h3-title">
                                                    John Farmer
                                                </h3>
                                                <p>Excellent quality seeds! My harvest this year was the best I've had in a decade. Highly recommended.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="testimonials-box">
                                            <div class="testimonial-box-top">
                                                <div class="testimonials-box-img back-img"
                                                    style="background-image: url(../assets/images/testimonials/t2.jpg);">
                                                </div>
                                                <div class="star-rating-wp">
                                                    <div class="star-rating">
                                                        <span class="star-rating__fill" style="width:80%"></span>
                                                    </div>
                                                </div>

                                            </div>
                                            <div class="testimonials-box-text">
                                                <h3 class="h3-title">
                                                    Sarah Gardener
                                                </h3>
                                                <p>I love the variety of organic seeds available here. The germination rate is incredibly high.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="testimonials-box">
                                            <div class="testimonial-box-top">
                                                <div class="testimonials-box-img back-img"
                                                    style="background-image: url(../assets/images/testimonials/t3.jpg);">
                                                </div>
                                                <div class="star-rating-wp">
                                                    <div class="star-rating">
                                                        <span class="star-rating__fill" style="width:89%"></span>
                                                    </div>
                                                </div>

                                            </div>
                                            <div class="testimonials-box-text">
                                                <h3 class="h3-title">
                                                    Michael Root
                                                </h3>
                                                <p>The vegetable seeds I bought produced the most delicious tomatoes I've ever tasted.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="testimonials-box">
                                            <div class="testimonial-box-top">
                                                <div class="testimonials-box-img back-img"
                                                    style="background-image: url(../assets/images/testimonials/t4.jpg);">
                                                </div>
                                                <div class="star-rating-wp">
                                                    <div class="star-rating">
                                                        <span class="star-rating__fill" style="width:100%"></span>
                                                    </div>
                                                </div>

                                            </div>
                                            <div class="testimonials-box-text">
                                                <h3 class="h3-title">
                                                    Emily Grower
                                                </h3>
                                                <p>The support team helped me choose the right seeds for my soil type. Fantastic service!</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="faq-sec section-repeat-img" style="background-image: url(../assets/images/faq-bg.png);">
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">faqs</p>
                                    <h2 class="h2-title">Frequently <span>asked questions</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="../assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-row">
                            <div class="faq-box">
                                <h4 class="h4-title">Are your seeds organic?</h4>
                                <p>Yes, we offer a wide range of organic seeds that are certified and free from GMOs. We believe in sustainable farming and providing the best quality for your crops.</p>
                            </div>
                            <div class="faq-box">
                                <h4 class="h4-title">What is your refund policy?</h4>
                                <p>We offer a 100% satisfaction guarantee. If your seeds do not germinate or you are not satisfied with the quality, please contact us within 30 days for a full refund or replacement.</p>
                            </div>
                            <div class="faq-box">
                                <h4 class="h4-title">How long will it take for seeds to arrive?</h4>
                                <p>Standard shipping takes 3-5 business days. We also offer express shipping options for urgent planting needs. You can track your order status in your account.</p>
                            </div>
                            <div class="faq-box">
                                <h4 class="h4-title">Do you offer bulk discounts?</h4>
                                <p>Yes, we support commercial farmers with bulk pricing. Please contact our sales team or check our wholesale section for more details on large quantity orders.</p>
                            </div>
                            <div class="faq-box">
                                <h4 class="h4-title">What is the cost of delivery?</h4>
                                <p>Shipping costs depend on the weight of your order and your location. Free shipping is available for orders above Rs. 1000.</p>
                            </div>
                            <div class="faq-box">
                                <h4 class="h4-title">How do I store my seeds?</h4>
                                <p>Keep your seeds in a cool, dry, and dark place. Proper storage ensures high germination rates even after months of purchase.</p>
                            </div>
                        </div>

                    </div>
                </div>
            </section>


            <div class="bg-pattern bg-light repeat-img"
                style="background-image: url(../assets/images/blog-pattern-bg.png);">
                <section class="blog-sec section" id="blog">
                    <div class="sec-wp">
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="sec-title text-center mb-5">
                                        <p class="sec-sub-title mb-3">Our blog</p>
                                        <h2 class="h2-title">Latest Publications</h2>
                                        <div class="sec-title-shape mb-4">
                                            <img src="../assets/images/title-shape.svg" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="blog-box">
                                        <div class="blog-img back-img"
                                            style="background-image: url(../assets/images/T0p5.jpg);"></div>
                                        <div class="blog-text">
                                            <p class="blog-date">September 15, 2023</p>
                                            <a href="#" class="h4-title">Top 5 Organic Fertilizers for Your Garden</a>
                                            <p>Learn about the best natural fertilizers to boost your crop yield and maintain soil health.</p>
                                            <a href="#" class="sec-btn">Read More</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="blog-box">
                                        <div class="blog-img back-img"
                                            style="background-image: url(../assets/images/blog/blog2.jpg);"></div>
                                        <div class="blog-text">
                                            <p class="blog-date">October 15, 2023</p>
                                            <a href="#" class="h4-title">Seasonal Planting Guide: What to Sow Now</a>
                                            <p>Discover the best seeds to plant this season for a bountiful harvest. Expert tips included.</p>
                                            <a href="#" class="sec-btn">Read More</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="blog-box">
                                        <div class="blog-img back-img"
                                            style="background-image: url(../assets/images/blog/blog3.jpg);"></div>
                                        <div class="blog-text">
                                            <p class="blog-date">July 15, 2024</p>
                                            <a href="#" class="h4-title">Understanding Seed Germination Rates</a>
                                            <p>A comprehensive guide to understanding germination percentages and how to test your seeds.</p>
                                            <a href="#" class="sec-btn">Read More</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="newsletter-sec section pt-0">
                    <div class="sec-wp">
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-8 m-auto">
                                    <div class="newsletter-box text-center back-img white-text"
                                        style="background-image: url(../assets/images/news.jpg);">
                                        <div class="bg-overlay dark-overlay"></div>
                                        <div class="sec-wp">
                                            <div class="newsletter-box-text">
                                                <h2 class="h2-title">Subscribe our newsletter</h2>
                                                <p>This is Lorem ipsum dolor sit amet consectetur adipisicing elit ad
                                                    veritatis.</p>
                                                    veritatis.</p>
                                            </div>
                                            <form action="#" class="newsletter-form">
                                                <input type="email" class="form-input"
                                                    placeholder="Enter your Email Here" required>
                                                <button type="submit" class="sec-btn primary-btn">Submit</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- footer starts  -->
            <footer class="site-footer" id="contact">
                <div class="top-footer section">
                    <div class="sec-wp">
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="footer-info">
                                        <div class="footer-logo">
                                            <a href="index.php">
                                                <span style="font-size: 24px; font-weight: bold; color: #28a745;">SeedTrade</span>
                                            </a>
                                        </div>
                                        <p>Connecting farmers with quality seeds for a sustainable future. We provide certified seeds</p>
                                        <div class="social-icon">
                                            <ul>
                                                <li>
                                                    <a href="#">
                                                        <i class="uil uil-facebook-f"></i>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="#">
                                                        <i class="uil uil-instagram"></i>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="#">
                                                        <i class="uil uil-github-alt"></i>
                                                    </a>
                                                </li>
                                                <li>
                                                    <a href="#">
                                                        <i class="uil uil-youtube"></i>
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-8">
                                    <div class="footer-flex-box">
                                        <div class="footer-table-info">
                                            <h3 class="h3-title">Support Hours</h3>
                                            <ul>
                                                <li><i class="uil uil-clock"></i> Mon-Fri : 9am - 6pm</li>
                                                <li><i class="uil uil-clock"></i> Sat-Sun : Closed</li>
                                            </ul>
                                        </div>
                                        <div class="footer-menu seed-nav-menu">
                                            <h3 class="h3-title">Links</h3>
                                            <ul class="column-2">
                                                <li>
                                                    <a href="#home" class="footer-active-menu">Home</a>
                                                </li>
                                                <li><a href="#about">About</a></li>
                                                <li><a href="#menu">Seeds</a></li>
                                                <li><a href="#gallery">Gallery</a></li>
                                                <li><a href="#blog">Blog</a></li>
                                                <li><a href="#contact">Contact</a></li>
                                            </ul>
                                        </div>s
                                        <div class="footer-menu">
                                            <h3 class="h3-title">Company</h3>
                                            <ul>
                                                <li><a href="#">Terms & Conditions</a></li>
                                                <li><a href="#">Privacy Policy</a></li>
                                                <li><a href="#">Cookie Policy</a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bottom-footer">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12 text-center">
                                <div class="copyright-text">
                                    <p>Copyright &copy; 2025 <span class="name">Seed Trade System.</span>All Rights Reserved.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <button class="scrolltop"><i class="uil uil-angle-up"></i></button>
                    </div>
                </div>
            </footer>

        </div>
    </div>

    <!-- Profile Modal -->
    <div class="modal fade" id="profileModal" tabindex="-1" aria-labelledby="profileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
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
                                        <input type="file" class="d-none" id="profileImageInput" name="profile_image" accept="image/*">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="profileName" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="profileName" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profileEmail" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="profileEmail" name="email" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profilePhone" class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="profilePhone" name="phone">
                                    </div>
                                    <div class="col-12">
                                        <label for="profileAddress" class="form-label">Address</label>
                                        <textarea class="form-control" id="profileAddress" name="address" rows="2"></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profileCity" class="form-label">City</label>
                                        <input type="text" class="form-control" id="profileCity" name="city">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profileState" class="form-label">State</label>
                                        <input type="text" class="form-control" id="profileState" name="state">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profileZip" class="form-label">Zip Code</label>
                                        <input type="text" class="form-control" id="profileZip" name="postal_code">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profileCountry" class="form-label">Country</label>
                                        <input type="text" class="form-control" id="profileCountry" name="country" value="India">
                                    </div>
                                    <div class="col-12">
                                        <label for="profileBio" class="form-label">Bio</label>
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

    <script src="../assets/js/jquery-3.5.1.min.js"></script>
    <script src="../assets/js/popper.min.js"></script>
    <script src="../assets/js/bootstrap.min.js"></script>
    <script src="../assets/js/font-awesome.min.js"></script>
    <script src="../assets/js/swiper-bundle.min.js"></script>
    <script src="../assets/js/jquery.mixitup.min.js"></script>
    <script src="../assets/js/jquery.fancybox.min.js"></script>
    <script src="../assets/js/parallax.min.js"></script>
    <script src="../assets/js/gsap.min.js"></script>
    <script src="../assets/js/ScrollTrigger.min.js"></script>
    <script src="../assets/js/ScrollToPlugin.min.js"></script>
    <script src="../assets/js/smooth-scroll.js"></script>
    <!-- AOS -->
    <script src="../assets/js/aos.min.js"></script>
    <script src="../main.js"></script>
    <style>
        /* Seller Cards Styling */
        .seller-swiper-container {
            position: relative;
            padding: 0 50px;
            width: 100%;
        }
        
        .sellerSwiper {
            width: 100%;
            padding: 20px 0 60px;
        }
        
        .team-box {
            background: #fff;
            border-radius: 15px;
            padding: 25px 20px;
            margin: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        
        .team-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .seller-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .team-img {
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
            border-radius: 50%;
            overflow: hidden;
            border: 5px solid #f8f9fa;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .seller-img {
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            transition: transform 0.3s ease;
        }
        
        .team-box:hover .seller-img {
            transform: scale(1.05);
        }
        
        .h3-title {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #333;
        }
        
        .seller-rating {
            color: #ffc107;
            margin: 15px 0;
            font-size: 1.1rem;
        }
        
        .seller-social {
            margin-top: 15px;
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        .social-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f8f9fa;
            color: #555;
            transition: all 0.3s ease;
        }
        
        .social-icon:hover {
            background: var(--primary-color);
            color: #fff;
            transform: translateY(-3px);
        }
        
        .seller-swiper-button-prev,
        .seller-swiper-button-next {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 50px;
            height: 50px;
            background: #fff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
            cursor: pointer;
            z-index: 10;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .seller-swiper-button-prev {
            left: 0;
        }
        
        .seller-swiper-button-next {
            right: 0;
        }
        
        .seller-swiper-button-prev:hover,
        .seller-swiper-button-next:hover {
            background: var(--primary-color);
            color: #fff;
        }
        
        .swiper-pagination-bullet {
            background: #ccc;
            opacity: 1;
        }
        
        .swiper-pagination-bullet-active {
            background: var(--primary-color);
        }
        .seller-3d-container {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            perspective: 1000px;
            -webkit-perspective: 1000px;
            padding: 10px 0 30px;
            max-width: 100%;
            margin: 0 auto;
        }
        .seller-3d-container::before {
            content: "";
            position: absolute;
            width: 70%;
            height: 70%;
            border-radius: 50%;
            background: radial-gradient(circle at 50% 50%, rgba(0,123,255,0.12), rgba(0,123,255,0));
            filter: blur(40px);
            z-index: 0;
        }
        .seller-3d-ring {
            position: relative;
            width: 200px;
            height: 270px;
            transform-style: preserve-3d;
            animation: sellerRingSpin 20s linear infinite;
            transition: filter .24s ease, opacity .24s ease;
        }
        @keyframes sellerRingSpin { 0%{ transform: rotateY(0deg);} 100%{ transform: rotateY(360deg);} }
        .seller-3d-ring span {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            transform-origin: center; transform-style: preserve-3d;
            transform: rotateY(calc(var(--i) * var(--step))) translateZ(440px);
            pointer-events: auto;
            z-index: 1;
            -webkit-box-reflect: below 2px linear-gradient(transparent, transparent, rgba(4,4,4,0.2));
        }
        .seller-3d-ring.backgrounded {
            filter: blur(2px) brightness(0.95);
            opacity: 0.35;
            pointer-events: none;
        }
        .seller-3d-card {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-decoration: none;
            color: inherit;
            backdrop-filter: blur(3px);
            pointer-events: auto;
            z-index: 2;
            cursor: pointer;
            transform: translateZ(1px);
        }
        .seller-3d-card:hover {
            transform: translateZ(1px) scale(1.03);
            box-shadow: 0 20px 50px rgba(0,0,0,0.28);
        }
        .seller-3d-photo {
            position: absolute; inset: 0;
            background-size: cover; background-position: center;
            filter: saturate(1.1) contrast(1.05);
            backface-visibility: hidden;
            will-change: transform;
        }
        .seller-3d-overlay {
            position: absolute; left: 0; right: 0; bottom: 0;
            padding: 10px;
            background: linear-gradient(180deg, rgba(0,0,0,0) 0%, rgba(0,0,0,0.45) 45%, rgba(0,0,0,0.65) 100%);
            color: #fff;
        }
        .seller-3d-name { font-weight: 700; font-size: 14px; }
        .seller-3d-stars { color: #ffc107; font-size: 12px; margin-top: 4px; }
        .seller-3d-meta { margin-top: 4px; display: flex; gap: 6px; flex-wrap: wrap; font-size: 11px; }
        .seller-3d-meta .badge {
            display: inline-block; padding: 3px 7px; border-radius: 999px; font-size: 11px;
            background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.35);
        }
        @media (max-width: 767px){
            .seller-3d-ring { width: 180px; height: 250px; }
            .seller-3d-ring span { transform: rotateY(calc(var(--i) * var(--step))) translateZ(360px); }
        }
        @media (min-width: 1200px){
            .seller-3d-ring { width: 260px; height: 360px; }
            .seller-3d-ring span { transform: rotateY(calc(var(--i) * var(--step))) translateZ(500px); }
        }
        .modal.fade .modal-dialog { transform: scale(.9); transition: transform 200ms ease; }
        .modal.show .modal-dialog { transform: scale(1); }

        .seller-dual { margin-top: 20px; opacity: 0; transform: translateY(14px); transition: opacity .24s ease, transform .24s ease; }
        .seller-dual.hidden { display: none; }
        .seller-dual.show { opacity: 1; transform: translateY(0); }
        .seller-dual.hiding { opacity: 0; transform: translateY(14px); }
        .seller-dual .seller-dual-inner {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 20px;
            align-items: stretch;
        }
        .seller-dual-left {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 18px;
        }
        .dual-name { font-size: 20px; font-weight: 700; margin: 0 0 6px; }
        .dual-stars { color: #ffc107; font-size: 16px; }
        .dual-stats { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px 16px; margin-top: 12px; }
        .dual-stats .stat { background: #f8f9fa; border-radius: 10px; padding: 10px 12px; }
        .dual-stats .label { display: block; font-size: 12px; color: #666; }
        .dual-stats .value { display: block; font-size: 14px; font-weight: 600; color: #222; }
        .dual-contact { margin-top: 12px; color: #555; display: grid; gap: 6px; }
        .dual-actions { margin-top: 14px; display: flex; gap: 10px; }
        .seller-dual-right {
            position: relative;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .dual-photo {
            width: 100%;
            height: 100%;
            min-height: 240px;
            background-size: cover;
            background-position: center;
            transform: translateX(30px);
            opacity: 0;
            transition: transform 280ms ease, opacity 280ms ease;
        }
        .seller-dual.show .dual-photo {
            transform: translateX(0);
            opacity: 1;
        }
        @media (max-width: 991px){
            .seller-dual .seller-dual-inner { grid-template-columns: 1fr; }
            .seller-dual-right { min-height: 260px; }
            .dual-photo { min-height: 260px; }
        }
        .seller-card {
            position: relative;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform .3s ease, box-shadow .3s ease;
        }
        .seller-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }
        .seller-card-img {
            width: 100%;
            height: 200px;
            background-size: cover;
            background-position: center;
        }
        .seller-card-body {
            padding: 16px;
        }
        .seller-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .seller-badge {
            display: inline-block;
            background: rgba(0,123,255,0.1);
            color: var(--primary-color);
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }
        .seller-view {
            font-size: 12px;
            font-weight: 600;
            color: var(--primary-color);
            text-decoration: none;
        }
        .seller-name {
            font-size: 18px;
            margin: 6px 0 8px;
        }
        .seller-stars {
            color: #ffc107;
            font-size: 14px;
        }
        .seller-meta {
            margin-top: 8px;
            font-size: 13px;
            color: #666;
        }
        
        @media (max-width: 767px) {
            .seller-swiper-container {
                padding: 0 30px;
            }
            
            .seller-swiper-button-prev,
            .seller-swiper-button-next {
                width: 40px;
                height: 40px;
            }
            
            .team-img {
                width: 120px;
                height: 120px;
            }
        }
    </style>
    <script>
        // Initialize AOS
        AOS.init();
        
        // 3D seller card modal open
        $(document).ready(function() {
            // Profile Modal Handling
            const profileModal = new bootstrap.Modal(document.getElementById('profileModal'));
            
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
                            
                            profileModal.show();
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
                            profileModal.hide();
                            // Update header image and name without reload
                            if (response.profile) {
                                const p = response.profile;
                                const newImg = p.image_path ? '../' + p.image_path : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(p.name);
                                $('.header-profile-img').attr('src', newImg);
                                $('#buyer-profile-section span').text(p.name.split(' ')[0]);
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

            // Initialize AOS
            AOS.init();

            // Hero Swiper Initialization
            var heroSwiper = new Swiper(".hero-swiper", {
                effect: "fade",
                fadeEffect: { crossFade: true },
                speed: 1000,
                autoplay: {
                    delay: 5000,
                    disableOnInteraction: false,
                },
                pagination: {
                    el: ".swiper-pagination",
                    clickable: true,
                },
                loop: true,
            });

            // Card Animation Logic (Mouse Move)
            const cards = document.querySelectorAll('.header-cards');
            cards.forEach(card => {
                card.onmousemove = function(e) {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    card.style.setProperty('--x', x + 'px');
                    card.style.setProperty('--y', y + 'px');
                }
            });

            // Click to Zoom Logic
            $('.floating-item').click(function(e) {
                e.stopPropagation(); // Prevent document click from closing immediately
                
                // If already zoomed, unzoom it
                if ($(this).hasClass('zoomed')) {
                    $(this).removeClass('zoomed');
                } else {
                    // Unzoom others
                    $('.floating-item').removeClass('zoomed');
                    // Zoom this one
                    $(this).addClass('zoomed');
                }
            });

            // Click outside to unzoom
            $(document).click(function() {
                $('.floating-item').removeClass('zoomed');
            });

            // 3D seller card click -> modal
            $('.seller-card').on('click', function(e){
                var $c = $(this);
                var id = $c.data('id');
                var name = $c.data('name');
                var img = $c.data('img');
                var rating = parseInt($c.data('rating')) || 0;
                var bio = $c.data('bio') || '';
                var email = $c.data('email') || '';
                var address = $c.data('address') || '';
                var member = $c.data('member') || '';
                var seeds = $c.data('seeds') || 0;
                var top = $c.data('topitem') || '';
                $('#sellerQuickImg').css('background-image','url('+img+')');
                $('#sellerQuickName').text(name);
                var stars = '';
                for (var i=1;i<=5;i++){ stars += i<=rating ? '<i class=\"fas fa-star\"></i>' : '<i class=\"far fa-star\"></i>'; }
                $('#sellerQuickStars').html(stars);
                $('#sellerQuickBio').text(bio || 'No bio available.');
                $('#sellerQuickEmail').text(email || 'N/A');
                $('#sellerQuickAddress').text(address || 'N/A');
                $('#sellerQuickMember').text(member || 'N/A');
                $('#sellerQuickSeeds').text(seeds);
                $('#sellerQuickTop').text(top || 'None');
                $('#sellerQuickProfile').attr('href','seller-details.php?id='+id);
                $('#sellerQuickContact').attr('href', email ? ('mailto:'+email) : '#');
                var modal = new bootstrap.Modal(document.getElementById('sellerQuickModal'));
                modal.show();
            });
            $(document).on('click', '.seller-3d-card', function(e){
                e.preventDefault();
                var $c = $(this);
                var id = $c.data('id');
                fetch('index.php?seller_info=1&id=' + encodeURIComponent(id))
                    .then(function(r){ return r.json(); })
                    .then(function(d){
                        if (!d || !d.ok) return;
                        var stars = '';
                        for (var i=1;i<=5;i++){ stars += i<= (d.rating||0) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; }
                        document.getElementById('dualName').textContent = d.name || '';
                        document.getElementById('dualStars').innerHTML = stars;
                        document.getElementById('dualJoined').textContent = d.joined || 'N/A';
                        document.getElementById('dualItemsSold').textContent = (d.items_sold||0);
                        document.getElementById('dualRevenue').textContent = 'Rs. ' + (d.revenue||0).toFixed ? d.revenue.toFixed(2) : d.revenue;
                        document.getElementById('dualSeedsCount').textContent = (d.seeds_count||0);
                        document.getElementById('dualTopItem').textContent = d.top_item || 'None';
                        document.getElementById('dualEmail').textContent = d.email || 'N/A';
                        document.getElementById('dualAddress').textContent = d.address || 'N/A';
                        document.getElementById('dualProfile').href = 'seller-details.php?id=' + encodeURIComponent(d.id);
                        document.getElementById('dualContact').href = d.email ? ('mailto:' + d.email) : '#';
                        var photoEl = document.querySelector('#dualRight .dual-photo');
                        var imgUrl = d.image || '';
                        if (!imgUrl) { imgUrl = '../admin/dist/img/user-gear.svg'; }
                        var preload = new Image();
                        preload.onload = function(){
                            photoEl.style.backgroundImage = 'url(\"' + imgUrl.replace(/\"/g,'') + '\")';
                        };
                        preload.onerror = function(){
                            photoEl.style.backgroundImage = 'url(\"../admin/dist/img/user-gear.svg\")';
                        };
                        preload.src = imgUrl;
                        var dual = document.getElementById('seller-dual');
                        dual.classList.remove('hidden');
                        // trigger animation
                        dual.classList.add('show');
                        var ring = document.querySelector('.seller-3d-ring');
                        if (ring) ring.classList.add('backgrounded');
                    })
                    .catch(function(){});
            });
            document.querySelectorAll('.seller-3d-card').forEach(function(card){
                card.addEventListener('mousemove', function(e){
                    var r = card.getBoundingClientRect();
                    var x = e.clientX - r.left;
                    var y = e.clientY - r.top;
                    var cx = r.width / 2;
                    var cy = r.height / 2;
                    var rx = ((y - cy) / cy) * -6;
                    var ry = ((x - cx) / cx) * 6;
                    card.style.transform = 'translateZ(1px) rotateX(' + rx + 'deg) rotateY(' + ry + 'deg)';
                });
                card.addEventListener('mouseleave', function(){
                    card.style.transform = 'translateZ(1px)';
                });
            });
            (function(){
                var dual = document.getElementById('seller-dual');
                var ring = document.querySelector('.seller-3d-ring');
                var hideDual = function(){
                    if (!dual) return;
                    if (dual.classList.contains('show')) {
                        dual.classList.add('hiding');
                        setTimeout(function(){
                            dual.classList.remove('show');
                            dual.classList.remove('hiding');
                            dual.classList.add('hidden');
                            if (ring) ring.classList.remove('backgrounded');
                        }, 280);
                    }
                };
                window.addEventListener('scroll', hideDual, { passive: true });
            })();
            const counters = document.querySelectorAll('.stat-number');
            const animateCounters = () => {
                counters.forEach(counter => {
                    const target = +counter.getAttribute('data-target');
                    const suffix = counter.getAttribute('data-suffix');
                    const duration = 2000; // 2 seconds animation
                    const startTime = performance.now();

                    const updateCount = (currentTime) => {
                        const elapsed = currentTime - startTime;
                        const progress = Math.min(elapsed / duration, 1);
                        
                        // EaseOutQuad function for smoother animation
                        const easeProgress = 1 - (1 - progress) * (1 - progress);
                        
                        const currentCount = Math.floor(easeProgress * target);
                        
                        counter.innerText = currentCount + suffix;

                        if (progress < 1) {
                            requestAnimationFrame(updateCount);
                        } else {
                            counter.innerText = target + suffix;
                        }
                    };
                    requestAnimationFrame(updateCount);
                });
            }

            // Trigger animation when stats section is in view
            let options = {
                root: null,
                threshold: 0.5, // Trigger when 50% of the section is visible
                rootMargin: "0px"
            };
            
            let observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if(entry.isIntersecting){
                        // Delay to let the card zoom-in animation finish (AOS delay is max 400ms + duration)
                        setTimeout(animateCounters, 800); 
                        observer.unobserve(entry.target);
                    }
                });
            }, options);

            const statsSection = document.querySelector('.stats-grid');
            if(statsSection) {
                observer.observe(statsSection);
            }

            // Autoplay Innovation Video when in view
            const videoObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const video = entry.target;
                        // Try to play the video
                        const playPromise = video.play();
                        
                        if (playPromise !== undefined) {
                            playPromise.then(_ => {
                                // Automatic playback started!
                            })
                            .catch(error => {
                                // Auto-play was prevented
                                console.log("Video autoplay prevented:", error);
                            });
                        }
                        observer.unobserve(video); // Only trigger once
                    }
                });
            }, { threshold: 0.5 }); // Trigger when 50% of the video is visible

            const innovationVideo = document.getElementById('innovation-video');
            if (innovationVideo) {
                videoObserver.observe(innovationVideo);
            }

            // Process Section Sequential Animation
            const processSection = document.getElementById('our-process');
            if (processSection) {
                const processObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            runProcessAnimation();
                            processObserver.disconnect();
                        }
                    });
                }, { threshold: 0.3 });
                processObserver.observe(processSection);
            }

            function runProcessAnimation() {
                const steps = document.querySelectorAll('.process-item');
                const lineFill = document.querySelector('.process-line-fill');
                
                // Timeline (New):
                // 0s: Step 1 border starts (10s duration)
                // 10s: Line to Step 2 (4s duration) -> Width 33.33%
                // 14s: Step 2 border starts (10s duration)
                // 24s: Line to Step 3 (4s duration) -> Width 66.66%
                // 28s: Step 3 border starts (10s duration)
                // 38s: Line to Step 4 (4s duration) -> Width 100%
                // 42s: Step 4 border starts (10s duration)

                if(steps.length >= 4) {
                    // Step 1
                    setTimeout(() => {
                        steps[0].classList.add('active');
                    }, 0);

                    // Line 1 -> 2
                    setTimeout(() => {
                        if(lineFill) lineFill.style.width = '33.33%';
                    }, 10000);

                    // Step 2
                    setTimeout(() => {
                        steps[1].classList.add('active');
                    }, 14000);

                    // Line 2 -> 3
                    setTimeout(() => {
                        if(lineFill) lineFill.style.width = '66.66%';
                    }, 24000);

                    // Step 3
                    setTimeout(() => {
                        steps[2].classList.add('active');
                    }, 28000);

                    // Line 3 -> 4
                    setTimeout(() => {
                        if(lineFill) lineFill.style.width = '100%';
                    }, 38000);

                    // Step 4
                    setTimeout(() => {
                        steps[3].classList.add('active');
                    }, 42000);
                }
            }
        });
    </script>
</body>
</html>
<script>
(function(){
    var form = document.querySelector('.header-search-form.for-des');
    if (!form) return;
    var input = form.querySelector('input[name="q"]');
    var box = document.getElementById('search-suggestions');
    if (!input || !box) return;
    box.style.position = 'absolute';
    box.style.background = '#fff';
    box.style.border = '1px solid #ddd';
    box.style.boxShadow = '0 2px 6px rgba(0,0,0,0.1)';
    box.style.zIndex = '9999';
    box.style.display = 'none';
    box.style.maxHeight = '240px';
    box.style.overflowY = 'auto';
    box.style.width = input.offsetWidth + 'px';
    var abort = null;
    function render(items){
        box.innerHTML = '';
        if (!items || !items.length) {
            box.style.display = 'none';
            return;
        }
        items.forEach(function(t){
            var li = document.createElement('div');
            li.textContent = t;
            li.style.padding = '8px 10px';
            li.style.cursor = 'pointer';
            li.addEventListener('mousedown', function(e){
                e.preventDefault();
                input.value = t;
                box.style.display = 'none';
                form.submit();
            });
            li.addEventListener('mouseover', function(){
                li.style.background = '#f5f5f5';
            });
            li.addEventListener('mouseout', function(){
                li.style.background = '#fff';
            });
            box.appendChild(li);
        });
        var rect = input.getBoundingClientRect();
        box.style.width = rect.width + 'px';
        box.style.display = 'block';
    }
    function suggest(q){
        if (abort && abort.abort) abort.abort();
        var controller = new AbortController();
        abort = controller;
        fetch('index.php?suggest=1&limit=8&q=' + encodeURIComponent(q), {signal: controller.signal})
            .then(function(r){ return r.json(); })
            .then(function(j){ render(j.texts || []); })
            .catch(function(){});
    }
    var timer = null;
    input.addEventListener('input', function(){
        var q = input.value.trim();
        if (q.length === 0) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(function(){ suggest(q); }, 150);
    });
    document.addEventListener('click', function(e){
        if (!form.contains(e.target)) {
            box.style.display = 'none';
        }
    });
})();
</script>
