<?php
// logout.php
// Ensure session is started and destroyed properly, then redirect to login.php
// Also update user status to inactive

session_start();

include "../admin/includes/functions.php";
$func = new Functions();
$func->userLogout(); // This function handles status update and session destruction

header('Location: login.php');
exit();
?>
