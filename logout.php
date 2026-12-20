<?php
session_start();
//clear all session variables
$_SESSION = [];
// Destroy the session
session_destroy();
// Redirect to the login page
header("Location: login.php");
exit();
