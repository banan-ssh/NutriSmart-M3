<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
// Retrieve user information from session
$name = $_SESSION['name'] ;
$role = $_SESSION['role'] ;
?>
<!DOCTYPE html>
<html >
<head>
    <title>NutriSmart</title>
</head>
<body>
    <!-- Display user information and navigation links -->

    <h2>Welcome, <?php echo htmlspecialchars($name); ?></h2>
    <p>Role: <?php echo htmlspecialchars($role); ?></p>

    <ul style="list-style:none; padding:10px 14px; margin:0 0 16px 0; display:flex; flex-wrap:wrap; align-items:center; gap:14px; border-bottom:1px solid #ccc;">
    <li><a href="health_profile.php">Health Profile</a></li>
    <li><a href="diet_selection.php">Diet Selection</a></li>
    <li><a href="menu.php">Menu</a></li>
    <li><a href="orders.php">Orders</a></li>
    <li><a href="subscriptions.php">Subscriptions</a></li>

    <?php if ($role === 'Staff' || $role === 'Admin') { ?>
        <li><a href="staff_dashboard.php">Staff Dashboard</a></li>
    <?php } ?>

    <?php if ($role === 'Admin') { ?>
        <li><a href="admin_dashboard.php">Admin Dashboard</a></li>
    <?php } ?>

    <li><a href="logout.php">Logout</a></li>
</ul>

</body>
</html>
