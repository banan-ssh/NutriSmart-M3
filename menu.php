<?php
session_start();
require 'db.php';

$role = $_SESSION['role'] ?? '';
$allowed_diets = ['High-Protein', 'Low-Carb', 'Vegetarian'];
$diet = $_GET['diet'] ?? 'All';

$sql = "SELECT m.*, n.calories, n.protein, n.carbs, n.fats
        FROM Meals AS m
        LEFT JOIN Nutritional_Info AS n ON m.meal_id = n.meal_id";

if ($diet !== '' && $diet !== 'All' && in_array($diet, $allowed_diets, true)) {
    $safe_diet = mysqli_real_escape_string($conn, $diet);
    $sql .= " WHERE m.diet_type = '$safe_diet'";
} else {
    $diet = 'All';
}

$sql .= " ORDER BY m.meal_id ASC";

$meals = [];
$res = mysqli_query($conn, $sql);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $meals[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Menu</title>
</head>
<body>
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

    <h2>Menu</h2>
    <form method="GET" action="menu.php">
        <select name="diet">
            <option value="All" <?= $diet === 'All' ? 'selected' : '' ?>>All</option>
            <option value="High-Protein" <?= $diet === 'High-Protein' ? 'selected' : '' ?>>High-Protein</option>
            <option value="Low-Carb" <?= $diet === 'Low-Carb' ? 'selected' : '' ?>>Low-Carb</option>
            <option value="Vegetarian" <?= $diet === 'Vegetarian' ? 'selected' : '' ?>>Vegetarian</option>
        </select>
        <button type="submit">Filter</button>
    </form>

    <?php foreach ($meals as $m): ?>
        <div style="border:1px solid #ccc; padding:10px; margin:10px 0;">
            <b><?= htmlspecialchars($m['name']) ?></b> - <?= number_format((float)$m['price'], 2) ?> JOD<br>
            <?= htmlspecialchars($m['description'] ?? '') ?><br>
            <?= htmlspecialchars($m['diet_type'] ?? '') ?><br>
            Calories: <?= (int)($m['calories'] ?? 0) ?> |
            Protein: <?= (float)($m['protein'] ?? 0) ?> |
            Carbs: <?= (float)($m['carbs'] ?? 0) ?> |
            Fats: <?= (float)($m['fats'] ?? 0) ?><br>
            <a href="customize_meal.php?meal_id=<?= (int)$m['meal_id'] ?>">Customize</a>
        </div>
    <?php endforeach; ?>
</body>
</html>
