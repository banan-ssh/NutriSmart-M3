<?php
session_start();
//check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - NutriSmart</title>
</head>
<body>
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></h2>
    <p>Role: <?php echo htmlspecialchars($_SESSION["role"]); ?></p>

    <a href="logout.php">Logout</a>
</body>
</html>
