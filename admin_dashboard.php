<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['Admin']);

$role = $_SESSION['role'] ?? '';
$allowed_diets = ['High-Protein', 'Low-Carb', 'Vegetarian'];

$metrics = ['total_meals' => 0, 'total_orders' => 0, 'pending_orders' => 0];
$mRes = mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM Meals) AS total_meals,
        (SELECT COUNT(*) FROM Orders) AS total_orders,
        (SELECT COUNT(*) FROM Orders WHERE status = 'Pending') AS pending_orders
");
if ($mRes && ($row = mysqli_fetch_assoc($mRes))) {
    $metrics = array_map('intval', $row);
}

$editMeal = null;
if (!empty($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $editId = (int) $_GET['edit_id'];
    $stmt = mysqli_prepare($conn, "
        SELECT m.*, n.calories, n.protein, n.carbs, n.fats
        FROM Meals m
        LEFT JOIN Nutritional_Info n ON n.meal_id = m.meal_id
        WHERE m.meal_id = ?
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $editMeal = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}

$meals = [];
$mealsRes = mysqli_query($conn, "
    SELECT m.*, n.calories, n.protein, n.carbs, n.fats
    FROM Meals m
    LEFT JOIN Nutritional_Info n ON n.meal_id = m.meal_id
    ORDER BY m.meal_id DESC
");
if ($mealsRes) {
    while ($row = mysqli_fetch_assoc($mealsRes)) {
        $meals[] = $row;
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NutriSmart | Admin Dashboard</title>
</head>
<body>
<header>
    <div><strong>NutriSmart — Admin Dashboard</strong><div>Menu management (FR-09)</div></div>
    <div><?= h($_SESSION['name'] ?? 'Admin') ?> | <a href="logout.php">Logout</a></div>
</header>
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
<main>
    <section>
        <div>Total meals <strong><?= $metrics['total_meals'] ?></strong></div>
        <div>Total orders <strong><?= $metrics['total_orders'] ?></strong></div>
        <div>Pending orders <strong><?= $metrics['pending_orders'] ?></strong></div>
    </section>

    <section>
        <h2><?= $editMeal ? 'Edit meal' : 'Add new meal' ?></h2>
        <?php if (isset($_GET['saved'])): ?><p>Meal information saved successfully.</p><?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?><p>Meal deleted successfully.</p><?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
            <p>The operation could not be completed. Check the input and whether the meal is used in an order.</p>
        <?php endif; ?>
        <form method="post" action="meal_action.php">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="<?= $editMeal ? 'edit' : 'add' ?>">
            <?php if ($editMeal): ?>
                <input type="hidden" name="meal_id" value="<?= (int) $editMeal['meal_id'] ?>">
            <?php endif; ?>
            <div>
                <input name="name" placeholder="Meal name" required maxlength="100" value="<?= h($editMeal['name'] ?? '') ?>">
                <input name="price" type="number" step="0.01" min="0" placeholder="Price (JOD)" required value="<?= h((string) ($editMeal['price'] ?? '')) ?>">
                <input name="category" placeholder="Category" maxlength="50" value="<?= h($editMeal['category'] ?? '') ?>">
                <select name="diet_type">
                    <?php $currentDiet = $editMeal['diet_type'] ?? 'High-Protein'; ?>
                    <?php foreach ($allowed_diets as $diet): ?>
                        <option value="<?= h($diet) ?>" <?= $diet === $currentDiet ? 'selected' : '' ?>><?= h($diet) ?></option>
                    <?php endforeach; ?>
                </select>
                <input name="image_url" type="url" placeholder="Image URL" maxlength="255" value="<?= h($editMeal['image_url'] ?? '') ?>">
                <input name="calories" type="number" min="0" placeholder="Calories (kcal)" required value="<?= h((string) ($editMeal['calories'] ?? '')) ?>">
                <input name="protein" type="number" step="0.1" min="0" placeholder="Protein (g)" value="<?= h((string) ($editMeal['protein'] ?? '')) ?>">
                <input name="carbs" type="number" step="0.1" min="0" placeholder="Carbohydrates (g)" value="<?= h((string) ($editMeal['carbs'] ?? '')) ?>">
                <input name="fats" type="number" step="0.1" min="0" placeholder="Fats (g)" value="<?= h((string) ($editMeal['fats'] ?? '')) ?>">
            </div>
            <p><textarea name="description" placeholder="Meal description"><?= h($editMeal['description'] ?? '') ?></textarea></p>
            <button type="submit"><?= $editMeal ? 'Save changes' : 'Add meal' ?></button>
            <?php if ($editMeal): ?><a href="admin_dashboard.php">Cancel editing</a><?php endif; ?>
        </form>
    </section>

    <section>
        <h2>Manage meals</h2>
        <table border="1">
            <thead><tr><th>ID</th><th>Meal</th><th>Category / Diet</th><th>Price</th><th>Nutrition</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($meals as $meal): ?>
                <tr>
                    <td>#<?= (int) $meal['meal_id'] ?></td>
                    <td><strong><?= h($meal['name']) ?></strong><br><?= h($meal['description']) ?></td>
                    <td><?= h($meal['category']) ?><br><?= h($meal['diet_type']) ?></td>
                    <td><?= number_format((float) $meal['price'], 2) ?> JOD</td>
                    <td>
                        <?= (int) ($meal['calories'] ?? 0) ?> kcal<br>
                        P: <?= number_format((float) ($meal['protein'] ?? 0), 1) ?>g |
                        C: <?= number_format((float) ($meal['carbs'] ?? 0), 1) ?>g |
                        F: <?= number_format((float) ($meal['fats'] ?? 0), 1) ?>g
                    </td>
                    <td>
                        <a href="admin_dashboard.php?edit_id=<?= (int) $meal['meal_id'] ?>">Edit</a>
                        <form method="post" action="meal_action.php" onsubmit="return confirm('Delete this meal?');">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="meal_id" value="<?= (int) $meal['meal_id'] ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$meals): ?><tr><td colspan="6">No meals have been added yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
