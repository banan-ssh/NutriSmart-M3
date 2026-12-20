<?php
session_start();
require 'db.php';

$diet = $_GET['diet'] ?? '';
$sql = "SELECT m.*, n.calories, n.protein, n.carbs, n.fats
        FROM Meals m
        LEFT JOIN Nutritional_Info n ON m.meal_id = n.meal_id";
$params = [];

if ($diet !== '' && $diet !== 'All') {
    $sql .= " WHERE m.diet_type = ?";
    $params[] = $diet;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$meals = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <option value="All">All</option>
            <option value="High Protein" <?= $diet === 'High Protein' ? 'selected' : '' ?>>High Protein</option>
            <option value="Low Carb" <?= $diet === 'Low Carb' ? 'selected' : '' ?>>Low Carb</option>
            <option value="Vegetarian" <?= $diet === 'Vegetarian' ? 'selected' : '' ?>>Vegetarian</option>
        </select>
        <button type="submit">Filter</button>
    </form>

    <?php foreach ($meals as $m): ?>
        <div style="border:1px solid #ccc; padding:10px; margin:10px 0;">
            <b><?= htmlspecialchars($m['name']) ?></b> - <?= number_format((float)$m['price'], 2) ?> JOD<br>
            <?= htmlspecialchars($m['description'] ?? '') ?><br>
            <?= htmlspecialchars($m['diet_type'] ?? '') ?><br>
            Calories: <?= (int)$m['calories'] ?> | Protein: <?= (float)$m['protein'] ?> | Carbs: <?= (float)$m['carbs'] ?> | Fats: <?= (float)$m['fats'] ?><br>
            <a href="customize_meal.php?meal_id=<?= (int)$m['meal_id'] ?>">Customize</a>
        </div>
    <?php endforeach; ?>
    <a href="orders.php">Orders</a>
</body>
</html>
