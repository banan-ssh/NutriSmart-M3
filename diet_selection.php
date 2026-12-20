<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$message = "";
$selected_diet = "Balanced";
$allowed_diets = ["Balanced", "Low-Carb", "Vegetarian", "High-Protein"];

if (isset($_GET["diet"]) && in_array($_GET["diet"], $allowed_diets)) {
    $selected_diet = $_GET["diet"];
} else {
    $check = mysqli_query($conn, "SELECT diet_type FROM Health_Metrics WHERE user_id = $user_id");
    if ($check && mysqli_num_rows($check) > 0) {
        $row = mysqli_fetch_assoc($check);
        if (in_array($row["diet_type"], $allowed_diets)) {
            $selected_diet = $row["diet_type"];
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $posted_diet = $_POST["diet_type"];
    if (in_array($posted_diet, $allowed_diets)) {
        $selected_diet = $posted_diet;
        $sql = "UPDATE Health_Metrics SET diet_type = '$selected_diet' WHERE user_id = $user_id";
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
$meal_sql = "SELECT meal_id, name, calories, diet_type FROM Meals WHERE diet_type = '$selected_diet'";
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
    <?php if ($message != "") echo "<p>$message</p>"; ?>

    <form method="POST" action="diet_selection.php">
        <label>Select Diet:</label>
        <select name="diet_type">
            <?php foreach ($allowed_diets as $diet) { ?>
                <option value="<?php echo $diet; ?>" <?php if ($diet == $selected_diet) echo "selected"; ?>>
                    <?php echo $diet; ?>
                </option>
            <?php } ?>
        </select>
        <button type="submit">Save Diet</button>
    </form>

    <h3>Matching Meals (<?php echo $selected_diet; ?>)</h3>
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
                    <td><?php echo $meal["meal_id"]; ?></td>
                    <td><?php echo $meal["name"]; ?></td>
                    <td><?php echo $meal["calories"]; ?></td>
                    <td><?php echo $meal["diet_type"]; ?></td>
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