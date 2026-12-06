<?php
session_start();
include 'includes/functions.php';
$func = new Functions();
$func->userLogout();
session_destroy();
header('Location: login.php');
exit;
?>