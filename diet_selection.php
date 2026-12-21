<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$role    = $_SESSION["role"] ?? "";
$message = "";
$selected_diet = "High-Protein";
$allowed_diets = ["Low-Carb", "Vegetarian", "High-Protein"];

if (isset($_GET["diet"]) && in_array($_GET["diet"], $allowed_diets, true)) {
    $selected_diet = $_GET["diet"];
} else {
    $check = mysqli_query($conn, "SELECT diet_type FROM Health_Metrics WHERE user_id = $user_id LIMIT 1");
    if ($check && mysqli_num_rows($check) > 0) {
        $row = mysqli_fetch_assoc($check);
        if (in_array($row["diet_type"], $allowed_diets, true)) {
            $selected_diet = $row["diet_type"];
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $posted_diet = $_POST["diet_type"] ?? "";
    if (in_array($posted_diet, $allowed_diets, true)) {
        $selected_diet = $posted_diet;
        $safe_diet = mysqli_real_escape_string($conn, $selected_diet);
        $sql = "UPDATE Health_Metrics SET diet_type = '$safe_diet' WHERE user_id = $user_id";
        if (mysqli_query($conn, $sql)) {
            $message = "Diet updated.";
        } else {
            $message = "Error: " . mysqli_error($conn);
        }
    } else {
        $message = "Invalid diet selection.";
    }
}

$meals = [];
$safe_diet = mysqli_real_escape_string($conn, $selected_diet);
$meal_sql = "SELECT m.meal_id, m.name, m.diet_type, COALESCE(n.calories, 0) AS calories
             FROM Meals AS m
             LEFT JOIN Nutritional_Info AS n ON n.meal_id = m.meal_id
             WHERE m.diet_type = '$safe_diet'
             ORDER BY m.meal_id ASC";
$meal_result = mysqli_query($conn, $meal_sql);
if ($meal_result) {
    while ($row = mysqli_fetch_assoc($meal_result)) {
        $meals[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Diet Selection</title>
</head>
<body>
    <h2>Diet Selection and Meals</h2>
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



    <?php if ($message != "") echo "<p>" . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . "</p>"; ?>

    <form method="POST" action="diet_selection.php">
        <label>Select Diet:</label>
        <select name="diet_type">
            <?php foreach ($allowed_diets as $diet) { ?>
                <option value="<?php echo htmlspecialchars($diet, ENT_QUOTES, "UTF-8"); ?>" <?php if ($diet === $selected_diet) echo "selected"; ?>>
                    <?php echo htmlspecialchars($diet, ENT_QUOTES, "UTF-8"); ?>
                </option>
            <?php } ?>
        </select>
        <button type="submit">Save Diet</button>
    </form>

    <h3>Matching Meals (<?php echo htmlspecialchars($selected_diet, ENT_QUOTES, "UTF-8"); ?>)</h3>
    <table border="1">
        <tr>
            <th>Meal ID</th>
            <th>Name</th>
            <th>Calories</th>
            <th>Diet Type</th>
        </tr>
        <?php if (count($meals) > 0) { ?>
            <?php foreach ($meals as $meal) { ?>
                <tr>
                    <td><?php echo (int) $meal["meal_id"]; ?></td>
                    <td><?php echo htmlspecialchars($meal["name"], ENT_QUOTES, "UTF-8"); ?></td>
                    <td><?php echo (int) $meal["calories"]; ?></td>
                    <td><?php echo htmlspecialchars($meal["diet_type"], ENT_QUOTES, "UTF-8"); ?></td>
                </tr>
            <?php } ?>
        <?php } else { ?>
            <tr>
                <td colspan="4">No meals found for this diet.</td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
