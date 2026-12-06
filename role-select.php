<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Seed Trade System</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/roles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #2E7D32 0%, #4CAF50 50%, #66BB6A 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Leaf Background Pattern */
        .leaf-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0.15;
            background-image: url('assets/images/leaf.png');
            background-repeat: repeat;
            background-size: 200px 200px;
            animation: float 20s infinite ease-in-out;
            z-index: 0;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(5deg);
            }
        }

        /* Additional leaf decorations */
        .leaf-decoration {
            position: absolute;
            width: 150px;
            height: 150px;
            opacity: 0.1;
            z-index: 0;
        }

        .leaf-decoration:nth-child(1) {
            top: 10%;
            left: 10%;
            animation: float 15s infinite ease-in-out;
        }

        .leaf-decoration:nth-child(2) {
            top: 20%;
            right: 15%;
            animation: float 18s infinite ease-in-out reverse;
        }

        .leaf-decoration:nth-child(3) {
            bottom: 15%;
            left: 20%;
            animation: float 22s infinite ease-in-out;
        }

        .leaf-decoration:nth-child(4) {
            bottom: 10%;
            right: 10%;
            animation: float 16s infinite ease-in-out reverse;
        }

        .welcome-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 1200px;
            padding: 40px 20px;
        }

        .welcome-title {
            text-align: center;
            color: white;
            margin-bottom: 50px;
            animation: fadeInDown 1s ease-out;
        }

        .welcome-title h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .welcome-title p {
            font-size: 1.3rem;
            font-weight: 300;
            opacity: 0.95;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .role-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 1s ease-out;
            animation-fill-mode: both;
        }

        .role-card:nth-child(1) { animation-delay: 0.1s; }
        .role-card:nth-child(2) { animation-delay: 0.2s; }
        .role-card:nth-child(3) { animation-delay: 0.3s; }
        .role-card:nth-child(4) { animation-delay: 0.4s; }

        .role-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--card-color);
            transition: height 0.3s ease;
        }

        .role-card:hover {
            transform: translateY(-15px) scale(1.05);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .role-card:hover::before {
            height: 100%;
            opacity: 0.1;
        }

        .role-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            color: var(--card-color);
            transition: transform 0.3s ease;
        }

        .role-card:hover .role-icon {
            transform: scale(1.2) rotate(5deg);
        }

        .role-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--card-color);
        }

        .role-description {
            font-size: 1rem;
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .role-btn {
            display: inline-block;
            padding: 12px 30px;
            background: var(--card-color);
            color: white;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 2px solid var(--card-color);
        }

        .role-btn:hover {
            background: white;
            color: var(--card-color);
            transform: scale(1.1);
        }

        /* Card specific colors */
        .card-seller {
            --card-color: #2E7D32;
        }

        .card-buyer {
            --card-color: #66BB6A;
        }

        .card-admin {
            --card-color: #1976D2;
        }

        .card-visitor {
            --card-color: #0288D1;
        }

        /* Make all cards green as requested */
        .card-seller,
        .card-buyer,
        .card-admin,
        .card-visitor {
            --card-color: #2E7D32;
        }

        .card-buyer {
            --card-color: #4CAF50;
        }

        .card-admin {
            --card-color: #388E3C;
        }

        .card-visitor {
            --card-color: #66BB6A;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .welcome-title h1 {
                font-size: 2.5rem;
            }

            .welcome-title p {
                font-size: 1.1rem;
            }

            .cards-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .role-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Leaf Background -->
    <div class="leaf-background"></div>
    <img src="assets/images/leaf.png" alt="" class="leaf-decoration">
    <img src="assets/images/leaf.png" alt="" class="leaf-decoration">
    <img src="assets/images/leaf.png" alt="" class="leaf-decoration">
    <img src="assets/images/leaf.png" alt="" class="leaf-decoration">

    <div class="welcome-container">
        <div class="welcome-title">
            <h1>Welcome to Seed Trade System</h1>
            <p>Choose your role to continue</p>
        </div>

        <div class="cards-grid">
            <!-- Seller Card -->
            <div class="role-card card-seller" onclick="navigateTo('seller/login.php')">
                <div class="role-icon">
                    <i class="fas fa-store"></i>
                </div>
                <h2 class="role-title">As Seller</h2>
                <p class="role-description">Sell your quality seeds and manage your inventory</p>
                <a href="seller/login.php" class="role-btn">Enter as Seller</a>
            </div>

            <!-- Buyer Card -->
            <div class="role-card card-buyer" onclick="navigateTo('buyer/login.php')">
                <div class="role-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2 class="role-title">As Buyer</h2>
                <p class="role-description">Browse and purchase high-quality seeds for your farm</p>
                <a href="buyer/login.php" class="role-btn">Enter as Buyer</a>
            </div>

            <!-- Admin Card -->
            <div class="role-card card-admin" onclick="navigateTo('admin/login.php')">
                <div class="role-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h2 class="role-title">As Admin</h2>
                <p class="role-description">Manage the platform, users, and oversee operations</p>
                <a href="admin/login.php" class="role-btn">Enter as Admin</a>
            </div>

            <!-- Visitor Card -->
            <div class="role-card card-visitor" onclick="navigateTo('main.php')">
                <div class="role-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <h2 class="role-title">As Visitor</h2>
                <p class="role-description">Explore our seed collection without registration</p>
                <a href="main.php" class="role-btn">Enter as Visitor</a>
            </div>
        </div>
    </div>

    <script>
        function navigateTo(url) {
            // Add smooth transition effect
            document.body.style.opacity = '0.8';
            setTimeout(() => {
                window.location.href = url;
            }, 200);
        }

        // Add click animation to cards
        document.querySelectorAll('.role-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // Don't navigate if clicking the button directly
                if (e.target.tagName !== 'A') {
                    const link = this.querySelector('a');
                    if (link) {
                        navigateTo(link.href);
                    }
                }
            });
        });
    </script>
</body>
</html>

