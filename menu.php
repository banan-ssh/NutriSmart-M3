<?php
session_start();
require 'db.php';

$allowed_diets = ['High-Protein', 'Low-Carb', 'Vegetarian', 'Balanced'];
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Menu</title>
</head>
<body>
    <h2>Menu</h2>
    <form method="GET">
        <select name="diet">
            <option value="All" <?= $diet === 'All' ? 'selected' : '' ?>>All</option>
            <option value="High-Protein" <?= $diet === 'High-Protein' ? 'selected' : '' ?>>High-Protein</option>
            <option value="Low-Carb" <?= $diet === 'Low-Carb' ? 'selected' : '' ?>>Low-Carb</option>
            <option value="Vegetarian" <?= $diet === 'Vegetarian' ? 'selected' : '' ?>>Vegetarian</option>
            <option value="Balanced" <?= $diet === 'Balanced' ? 'selected' : '' ?>>Balanced</option>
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
    <a href="orders.php">Orders</a>
</body>
</html>
