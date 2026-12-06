<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'seller'){
    header('Location: login.php');
    exit();
}

include "../admin/includes/functions.php";
$func = new Functions();
$seller_id = $_SESSION['user_id'];

if(isset($_GET['id'])){
    $seed_id = $_GET['id'];
    $seed = $func->getSeedById($seed_id);
    
    if($seed && $seed['seller_id'] == $seller_id){
        if($func->deleteSeed($seed_id)){
            header('Location: dashboard.php?msg=Seed deleted successfully');
        } else {
            header('Location: dashboard.php?error=Failed to delete seed');
        }
    } else {
        header('Location: dashboard.php?error=Access denied');
    }
} else {
    header('Location: dashboard.php');
}
?>