<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? '';

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['Admin']);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$allowed_diets = [ 'Low-Carb', 'Vegetarian', 'High-Protein'];

$metrics = [
    'total_meals' => 0,
    'total_orders' => 0,
    'pending_orders' => 0
];

$q_meals = mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM Meals');
if ($q_meals && mysqli_num_rows($q_meals) > 0) {
    $row = mysqli_fetch_assoc($q_meals);
    $metrics['total_meals'] = (int) $row['cnt'];
}

$q_orders = mysqli_query($conn, 'SELECT COUNT(*) AS cnt FROM Orders');
if ($q_orders && mysqli_num_rows($q_orders) > 0) {
    $row = mysqli_fetch_assoc($q_orders);
    $metrics['total_orders'] = (int) $row['cnt'];
}

$q_pending = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM Orders WHERE status = 'Pending'");
if ($q_pending && mysqli_num_rows($q_pending) > 0) {
    $row = mysqli_fetch_assoc($q_pending);
    $metrics['pending_orders'] = (int) $row['cnt'];
}

$editMeal = null;
if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $editId = (int) $_GET['edit_id'];
    $edit_sql = "
        SELECT m.*, n.calories, n.protein, n.carbs, n.fats
        FROM Meals AS m
        LEFT JOIN Nutritional_Info AS n ON n.meal_id = m.meal_id
        WHERE m.meal_id = $editId
    ";
    $edit_res = mysqli_query($conn, $edit_sql);
    if ($edit_res && mysqli_num_rows($edit_res) > 0) {
        $editMeal = mysqli_fetch_assoc($edit_res);
    }
}

$meals = [];
$meals_sql = "
    SELECT m.*, n.calories, n.protein, n.carbs, n.fats
    FROM Meals AS m
    LEFT JOIN Nutritional_Info AS n ON n.meal_id = m.meal_id
    ORDER BY m.meal_id DESC
";
$meals_res = mysqli_query($conn, $meals_sql);
if ($meals_res) {
    while ($row = mysqli_fetch_assoc($meals_res)) {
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
        <div>Total meals<strong><?= (int) $metrics['total_meals'] ?></strong></div>
        <div>Total orders<strong><?= (int) $metrics['total_orders'] ?></strong></div>
        <div>Pending orders<strong><?= (int) $metrics['pending_orders'] ?></strong></div>
    </section>
    <section>
        <h2><?= $editMeal ? 'Edit meal' : 'Add new meal' ?></h2>
        <?php if (isset($_GET['saved'])): ?><p>Meal information saved successfully.</p><?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?><p>Meal deleted successfully.</p><?php endif; ?>
        <?php if (isset($_GET['error'])): ?><p>The operation could not be completed. Check the input and whether the meal is used in an order.</p><?php endif; ?>
        <form method="post" action="meal_action.php">
            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
            <input type="hidden" name="action" value="<?= $editMeal ? 'edit' : 'add' ?>">
            <?php if ($editMeal): ?>
                <input type="hidden" name="meal_id" value="<?= (int) $editMeal['meal_id'] ?>">
            <?php endif; ?>
            <div>
                <input name="name" placeholder="Meal name" required maxlength="100" value="<?= h($editMeal['name'] ?? '') ?>">
                <input name="price" type="number" step="0.01" min="0" placeholder="Price (JOD)" required value="<?= h(isset($editMeal['price']) ? (string) $editMeal['price'] : '') ?>">
                <input name="category" placeholder="Category" maxlength="50" value="<?= h($editMeal['category'] ?? '') ?>">
                <select name="diet_type">
                    <?php
                    $currentDiet = $editMeal['diet_type'] ?? 'Balanced';
                    foreach ($allowed_diets as $diet) {
                        $selected = ($diet === $currentDiet) ? 'selected' : '';
                        echo '<option value="' . h($diet) . '" ' . $selected . '>' . h($diet) . '</option>';
                    }
                    ?>
                </select>
                <input name="image_url" type="url" placeholder="Image URL" maxlength="255" value="<?= h($editMeal['image_url'] ?? '') ?>">
                <input name="calories" type="number" min="0" placeholder="Calories (kcal)" required value="<?= h(isset($editMeal['calories']) ? (string) $editMeal['calories'] : '') ?>">
                <input name="protein" type="number" step="0.1" min="0" placeholder="Protein (g)" value="<?= h(isset($editMeal['protein']) ? (string) $editMeal['protein'] : '') ?>">
                <input name="carbs" type="number" step="0.1" min="0" placeholder="Carbohydrates (g)" value="<?= h(isset($editMeal['carbs']) ? (string) $editMeal['carbs'] : '') ?>">
                <input name="fats" type="number" step="0.1" min="0" placeholder="Fats (g)" value="<?= h(isset($editMeal['fats']) ? (string) $editMeal['fats'] : '') ?>">
            </div>
            <p><textarea name="description" placeholder="Meal description"><?= h($editMeal['description'] ?? '') ?></textarea></p>
            <button type="submit"><?= $editMeal ? 'Save changes' : 'Add meal' ?></button>
            <?php if ($editMeal): ?> <p><a href="admin_dashboard.php">Cancel editing</a></p><?php endif; ?>
        </form>
    </section>
    <section>
        <h2>Manage meals</h2>
        <div>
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
                        Protein: <?= number_format((float) ($meal['protein'] ?? 0), 1) ?>g<br>
                        Carbs: <?= number_format((float) ($meal['carbs'] ?? 0), 1) ?>g<br>
                        Fats: <?= number_format((float) ($meal['fats'] ?? 0), 1) ?>g
                    </td>
                    <td>
                        <div>
                            <a href="admin_dashboard.php?edit_id=<?= (int) $meal['meal_id'] ?>">Edit</a>
                            <form method="post" action="meal_action.php" onsubmit="return confirm('Delete this meal?');">
                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="meal_id" value="<?= (int) $meal['meal_id'] ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$meals): ?><tr><td colspan="6">No meals have been added yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</main>
</body>
</html>
