<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include "../admin/includes/functions.php";

if(isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'buyer'){
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

$func = new Functions();

// Handle Login
if(isset($_POST['login'])){
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if($func->userLogin($email, $password, 'buyer')){
        header('Location: index.php');
        exit();
    } else {
        $error = 'Invalid email or password';
    }
}

// Handle Register
if(isset($_POST['register'])){
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    
    $result = $func->registerUser($name, $email, $phone, $address, $password);
    if($result){
        $success = 'Registration successful! Please login.';
    } else {
        $error = 'Registration failed. Email might already be in use.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buyer Login - Food Website</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/aos.min.css">
    <link rel="stylesheet" href="login-style.css">
</head>
<body>
    <!-- Video Background -->
    <video autoplay muted loop playsinline class="login-video-bg">
        <source src="../assets/images/video.mp4" type="video/mp4">
    </video>
    <div class="video-overlay"></div>

    <div class="account-container" data-aos="zoom-in" data-aos-duration="1000">
        <?php if($error): ?>
            <div style="position: absolute; top: -60px; left: 0; width: 100%; text-align: center; background: #ffdddd; padding: 10px; border-radius: 5px; color: #a00;" data-aos="fade-down">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        <?php if($success): ?>
            <div style="position: absolute; top: -60px; left: 0; width: 100%; text-align: center; background: #ddffdd; padding: 10px; border-radius: 5px; color: #0a0;" data-aos="fade-down">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="blueBg">
            <div class="box signin">
                <h2 data-aos="fade-up" data-aos-delay="200">Already have an account ?</h2>
                <button class="signinBtn" data-aos="fade-up" data-aos-delay="300">Login</button>
            </div>
            <div class="box signup">
                <h2 data-aos="fade-up" data-aos-delay="200">Don't have an account ?</h2>
                <button class="signupBtn" data-aos="fade-up" data-aos-delay="300">Sign Up</button>
            </div>
        </div>
        <div class="formBox">
            <div class="form signinform">
                <form method="POST">
                    <h3>Login</h3>
                    <input type="email" name="email" required placeholder="Email Address">
                    <input type="password" name="password" required placeholder="Password">
                    <input type="submit" name="login" value="Login">
                    <p style="margin-top: 10px; font-size: 0.9em;"><a href="../index.php" style="text-decoration: none; color: #333;">Back to Home</a></p>
                </form>
            </div>
            <div class="form signupform">
                <form method="POST">
                    <h3>Sign Up</h3>
                    <input type="text" name="name" required placeholder="Full Name">
                    <input type="email" name="email" required placeholder="Email Address">
                    <input type="password" name="password" required placeholder="Password">
                    <input type="text" name="phone" placeholder="Phone Number">
                    <input type="text" name="address" placeholder="Address">
                    <input type="submit" name="register" value="Register">
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/aos.min.js"></script>
    <script>
        AOS.init();

        const signinBtn = document.querySelector('.signinBtn');
        const signupBtn = document.querySelector('.signupBtn');
        const formBox = document.querySelector('.formBox');
        const body = document.querySelector('body');
        const blueBg = document.querySelector('.blueBg');

        signupBtn.onclick = function(){
            formBox.classList.add('active');
            blueBg.classList.add('active');
        }
        signinBtn.onclick = function(){
            formBox.classList.remove('active');
            blueBg.classList.remove('active');
        }
    </script>
</body>
</html>
