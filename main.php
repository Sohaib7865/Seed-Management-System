<?php 
// Ensure core functions are available for profile/auth enforcement
include "admin/includes/functions.php";
$func = new Functions();
$seeds = $func->getAllSeeds();
$categories = $func->getAllCategories();
$sellers = $func->getAllSellers();

include __DIR__ . "/api/java_seed_search.php";

$searchQuery = isset($_GET['q']) ? (string)$_GET['q'] : '';
$searchSort = isset($_GET['sort']) ? (string)$_GET['sort'] : 'name';
$searchDir = isset($_GET['dir']) ? (string)$_GET['dir'] : 'asc';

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
    <!-- for icons  -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <!-- bootstrap  -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <!-- for swiper slider  -->
    <link rel="stylesheet" href="assets/css/swiper-bundle.min.css">

    <!-- fancy box  -->
    <link rel="stylesheet" href="assets/css/jquery.fancybox.min.css">
    <!-- custom css  -->
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.9.1/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.9.1/ScrollTrigger.min.js"></script>
    <script src="https://unpkg.com/parallax-js@3.1.0/dist/parallax.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mixitup/3.3.1/mixitup.min.js"></script>
    <script src="main.js"></script>
</head>

<body class="body-fixed">
    <!-- start of header  -->
    <header class="site-header">
        <div class="container">
            <div class="row">
                <div class="col-lg-2">
                    <div class="header-logo">
                        <a href="index.php">
                            <span style="font-size: 24px; font-weight: bold; color: #28a745;">SeedTrade</span>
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
                            <div id="customer-profile" class="header-btn"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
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
            <section class="main-banner" id="home">
                <div class="js-parallax-scene">
                    <div class="banner-shape-1 w-100" data-depth="0.30">
                        <img src="assets/images/berry.png" alt="">
                    </div>
                    <div class="banner-shape-2 w-100" data-depth="0.25">
                        <img src="assets/images/leaf.png" alt="">
                    </div>
                </div>
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="banner-text">
                                    <h1 class="h1-title">
                                        Welcome to our
                                        <span>Seed Trade</span>
                                        System
                                    </h1>
                                    <p>Discover the finest quality seeds for your farm and garden. We connect farmers with the best seed suppliers.</p>
                                    <div class="banner-btn mt-4">
                                        <a href="#menu" class="sec-btn">Browse Seeds</a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="banner-img-wp">
                                    <div class="banner-img" style="background-image: url(assets/images/main-b.jpg);">
                                    </div>
                                </div>
                                <div class="banner-img-text mt-4 m-auto">
                                    <h5 class="h5-title">Quality</h5>
                                    <p>Certified seeds for better yield.</p>
                                </div>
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
                                <h5 class="h5-title">Trusted by 70+ Farmers & Companies</h5>
                            </div>
                            <div class="brands-row">
                                <div class="brands-box">
                                    <img src="assets/images/brands/b1.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="assets/images/brands/b2.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="assets/images/brands/b3.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="assets/images/brands/b4.png" alt="">
                                </div>
                                <div class="brands-box">
                                    <img src="assets/images/brands/b5.png" alt="">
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
                                    <img src="assets/images/title-shape.svg" alt="">
                                </div>
                                <p>We are dedicated to providing the highest quality seeds to farmers and gardeners. Our seeds are sourced from trusted growers and are tested for high germination rates and purity. Whether you are looking for vegetables, fruits, or flowers, we have the perfect seeds for your needs.</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-8 m-auto">
                            <div class="about-video">
                                <div class="about-video-img" style="background-image: url(assets/images/about.jpg);">
                                </div>
                                <div class="play-btn-wp">
                                    <a href="assets/images/video.mp4" data-fancybox="video" class="play-btn">
                                        <i class="uil uil-play"></i>

                                    </a>
                                    <span>Watch Our Story</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section style="background-image: url(assets/images/menu-bg.png);"
                class="our-menu section bg-light repeat-img" id="menu">
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">our seeds</p>
                                    <h2 class="h2-title">Plant today, <span>harvest tomorrow</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="assets/images/title-shape.svg" alt="">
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
                                                <img src="assets/images/menu-1.png" alt="">
                                                All
                                            </li>
                                            <?php foreach($categories as $cat): ?>
                                            <li class="filter" data-filter=".category-<?php echo $cat['id']; ?>">
                                                <img src="assets/images/menu-2.png" alt="">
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
                                                    <div class="seed-box text-center">
                                                        <div class="seed-img">
                                                            <span class="visually-hidden"><?php echo $item['id']; ?></span>
                                                            <?php if($item['image_path']): ?>
                                                                <img src="<?php echo $item['image_path']; ?>" alt="<?php echo $item['name']; ?>" width="50">
                                                            <?php else: ?>
                                                                <img src="assets/images/leaf.png" alt="">
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="seed-rating">
                                                            5
                                                            <i class="uil uil-star"></i>
                                                        </div>
                                                        <div class="seed-title">
                                                            <h3 class="h3-title"><?php echo $item['name']; ?></h3>
                                                            <p>High Quality</p>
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
                                <img src="assets/images/leaf.png" alt="">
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
                                <img src="assets/images/mashroom.png" alt="" style="max-width: 100%;">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="book-table section bg-light" id="gallery">
                <div class="book-table-shape">
                    <img src="assets/images/table-leaves-shape.png" alt="">
                </div>

                <div class="book-table-shape book-table-shape2">
                    <img src="assets/images/table-leaves-shape.png" alt="">
                </div>

                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">Results</p>
                                    <h2 class="h2-title">Harvest Hope<span>Get 0utput</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-10 m-auto">
                                <div class="book-table-img-slider" id="icon">
                                    <div class="swiper-wrapper">
                                        <a href="assets/images/bt1.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt1.jpg)"></a>
                                        <a href="assets/images/bt2.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt2.jpg)"></a>
                                        <a href="assets/images/bt3.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt3.jpg)"></a>
                                        <a href="assets/images/bt4.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt4.jpg)"></a>
                                        <a href="assets/images/bt1.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt1.jpg)"></a>
                                        <a href="assets/images/bt2.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt2.jpg)"></a>
                                        <a href="assets/images/bt3.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt3.jpg)"></a>
                                        <a href="assets/images/bt4.jpg" data-fancybox="table-slider"
                                            class="book-table-img back-img swiper-slide"
                                            style="background-image: url(assets/images/bt4.jpg)"></a>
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
                                        <img src="assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row team-slider">
                            <div class="swiper-wrapper">
                                 <?php if($sellers): ?>
                                    <?php foreach($sellers as $seller): ?>
                                        <div class="col-lg-4 swiper-slide">
                                            <div class="team-box text-center">
                                                <div class="team-img">
                                                    <?php if(isset($seller['image_path']) && $seller['image_path']): ?>
                                                        <div style="background-image: url(<?php echo $seller['image_path']; ?>);" class="team-img back-img"></div>
                                                    <?php else: ?>
                                                        <div style="background-image: url(admin/dist/img/user-gear.svg);" class="team-img back-img"></div>
                                                    <?php endif; ?>
                                                </div>
                                                <h3 class="h3-title"><?php echo $seller['name']; ?></h3>
                                                
                                                <div class="social-icon">
                                                    <ul>
                                                        <li>
                                                            <a href="#"><i class="uil uil-facebook-f"></i></a>
                                                        </li>
                                                        <li>
                                                            <a href="#">
                                                                <i class="uil uil-instagram"></i>
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a href="#">
                                                                <i class="uil uil-twitter"></i>
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                        <?php else: ?>
                                            <h2>We have No Sellers please come another time.</h2>
                                    <?php endif; ?>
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
                                        <img src="assets/images/title-shape.svg" alt="">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-5">
                                <div class="testimonials-img">
                                    <img src="assets/images/testimonial-img.png" alt="">
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="testimonials-box">
                                            <div class="testimonial-box-top">
                                                <div class="testimonials-box-img back-img"
                                                    style="background-image: url(assets/images/testimonials/t1.jpg);">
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
                                                    style="background-image: url(assets/images/testimonials/t2.jpg);">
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
                                                    style="background-image: url(assets/images/testimonials/t3.jpg);">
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
                                                    style="background-image: url(assets/images/testimonials/t4.jpg);">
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

            <section class="faq-sec section-repeat-img" style="background-image: url(assets/images/faq-bg.png);">
                <div class="sec-wp">
                    <div class="container">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="sec-title text-center mb-5">
                                    <p class="sec-sub-title mb-3">faqs</p>
                                    <h2 class="h2-title">Frequently <span>asked questions</span></h2>
                                    <div class="sec-title-shape mb-4">
                                        <img src="assets/images/title-shape.svg" alt="">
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
                style="background-image: url(assets/images/blog-pattern-bg.png);">
                <section class="blog-sec section" id="blog">
                    <div class="sec-wp">
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="sec-title text-center mb-5">
                                        <p class="sec-sub-title mb-3">Our blog</p>
                                        <h2 class="h2-title">Latest Publications</h2>
                                        <div class="sec-title-shape mb-4">
                                            <img src="assets/images/title-shape.svg" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-4">
                                    <div class="blog-box">
                                        <div class="blog-img back-img"
                                            style="background-image: url(assets/images/blog/blog1.jpg);"></div>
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
                                            style="background-image: url(assets/images/blog/blog2.jpg);"></div>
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
                                            style="background-image: url(assets/images/blog/blog3.jpg);"></div>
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
                                        style="background-image: url(assets/images/news.jpg);">
                                        <div class="bg-overlay dark-overlay"></div>
                                        <div class="sec-wp">
                                            <div class="newsletter-box-text">
                                                <h2 class="h2-title">Subscribe our newsletter</h2>
                                                <p>This is Lorem ipsum dolor sit amet consectetur adipisicing elit ad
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
                                                <img src="logo.png" alt="">
                                            </a>
                                        </div>
                                        <p>Lorem ipsum, dolor sit amet consectetur adipisicing elit. Mollitia, tenetur.
                                        </p>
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
                                        </div>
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

    <script src="assets/js/jquery-3.5.1.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/popper.min.js"></script>
    <script src="assets/js/font-awesome.min.js"></script>
    <script src="assets/js/swiper-bundle.min.js"></script>
    <script src="assets/js/jquery.mixitup.min.js"></script>
    <script src="assets/js/jquery.fancybox.min.js"></script>
    <script src="assets/js/parallax.min.js"></script>
    <script src="assets/js/gsap.min.js"></script>
    <script src="assets/js/ScrollTrigger.min.js"></script>
    <script src="assets/js/ScrollToPlugin.min.js"></script>
    <script src="assets/js/smooth-scroll.js"></script>
    <script src="main.js"></script>
</body>
</html>
