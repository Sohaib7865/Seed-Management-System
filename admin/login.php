<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "includes/functions.php";

if(isset($_SESSION['user_id'])){
    header('Location: index.php');
    exit();
}

$error = '';
if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    // Set to false in production
    $debug_mode = false;
    
    if($debug_mode) {
        echo "<div style='background:#f8f9fa; padding:10px; margin:10px; border:1px solid #ddd;'>";
        echo "<h3>Debug Information</h3>";
        echo "<p>Email: $email</p>";
        echo "<p>Password: $password</p>";
        echo "<p>Password MD5: " . md5($password) . "</p>";
        
        // Check if admin exists
        $db = new Database();
        $db->connect();
        $db->select('admin', '*', null, "email = '$email'");
        $admin_check = $db->getResult();
        
        echo "<p>Admin found: " . (is_array($admin_check) && count($admin_check) > 0 ? 'Yes' : 'No') . "</p>";
        
        if(is_array($admin_check) && count($admin_check) > 0) {
            echo "<p>Stored password hash: " . $admin_check[0]['password'] . "</p>";
            echo "<p>Password match: " . (md5($password) === $admin_check[0]['password'] ? 'Yes' : 'No') . "</p>";
        }
        
        echo "</div>";
    }
    
    $func = new Functions();
    if($func->adminLogin($email, $password)){
        if($debug_mode) {
            echo "<div style='background:#d4edda; color:#155724; padding:10px; margin:10px; border:1px solid #c3e6cb;'>";
            echo "<h3>Login Successful!</h3>";
            echo "<p>Redirecting to dashboard...</p>";
            echo "<script>setTimeout(function(){ window.location = 'index.php'; }, 3000);</script>";
            echo "</div>";
        } else {
            // Check if there's a redirect URL stored in session
            if(isset($_SESSION['redirect_url'])) {
                $redirect = $_SESSION['redirect_url'];
                unset($_SESSION['redirect_url']); // Clear the stored URL
                header('Location: ' . $redirect);
            } else {
                header('Location: index.php');
            }
            exit();
        }
    } else {
        $error = 'Invalid email or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/aos.min.css">
    <link rel="stylesheet" href="../buyer/login-style.css">
</head>
<body>
    <video autoplay muted loop playsinline class="login-video-bg">
        <source src="../assets/images/video.mp4" type="video/mp4">
    </video>
    <div class="video-overlay"></div>

    <div class="account-container" data-aos="zoom-in" data-aos-duration="1000">
        <?php if($error != ''): ?>
            <div style="position: absolute; top: -60px; left: 0; width: 100%; text-align: center; background: #ffdddd; padding: 10px; border-radius: 5px; color: #a00;" data-aos="fade-down">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="blueBg">
            <div class="box signin">
                <h2 data-aos="fade-up" data-aos-delay="200">Admin Portal</h2>
                <button class="signinBtn" data-aos="fade-up" data-aos-delay="300">Login</button>
            </div>
            <div class="box signup">
                <h2 data-aos="fade-up" data-aos-delay="200">Return to website</h2>
                <button type="button" class="signupBtn" data-aos="fade-up" data-aos-delay="300" onclick="window.location='../index.php'">Home</button>
            </div>
        </div>

        <div class="formBox">
            <div class="form signinform">
                <form method="POST">
                    <h3>Admin Login</h3>
                    <input type="email" name="email" required placeholder="Email Address">
                    <input type="password" name="password" required placeholder="Password">
                    <input type="submit" name="login" value="Login">
                    <p style="margin-top: 10px; font-size: 0.9em;"><a href="../index.php" style="text-decoration: none; color: #333;">Back to Home</a></p>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/aos.min.js"></script>
    <script>
        AOS.init();

        const signinBtn = document.querySelector('.signinBtn');
        const formBox = document.querySelector('.formBox');
        const blueBg = document.querySelector('.blueBg');

        signinBtn.onclick = function(){
            formBox.classList.remove('active');
            blueBg.classList.remove('active');
        }
    </script>
</body>
</html>