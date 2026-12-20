<?php
session_start();
include "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$message = "";
$calories = "";
$protein = "";
$carbs = "";
$fats = "";
$diet_type = "Balanced";

$allowed_activities = ["Light", "Moderate", "Active"];
$allowed_diets = ["Balanced", "Low-Carb", "Vegetarian", "High-Protein"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $weight = (float) ($_POST["weight"] ?? 0);
    $age = (int) ($_POST["age"] ?? 0);
    $water = (float) ($_POST["water_intake_ratio"] ?? 0);
    $activity = $_POST["activity_level"] ?? "Light";
    $exercise = trim($_POST["exercise_frequency"] ?? "");
    $diet_type = $_POST["diet_type"] ?? "Balanced";

    if (!in_array($activity, $allowed_activities, true)) {
        $activity = "Light";
    }
    if (!in_array($diet_type, $allowed_diets, true)) {
        $diet_type = "Balanced";
    }

    $factor = 1.375;
    if ($activity == "Moderate") {
        $factor = 1.55;
    } elseif ($activity == "Active") {
        $factor = 1.725;
    }

    $bmr = (10 * $weight) + (6.25 * 165) - (5 * $age) - 161;
    $calories = round($bmr * $factor);

    $p_ratio = 0.30;
    $c_ratio = 0.40;
    $f_ratio = 0.30;

    if ($diet_type == "Low-Carb") {
        $p_ratio = 0.35;
        $c_ratio = 0.15;
        $f_ratio = 0.50;
    } elseif ($diet_type == "High-Protein") {
        $p_ratio = 0.40;
        $c_ratio = 0.35;
        $f_ratio = 0.25;
    } elseif ($diet_type == "Vegetarian") {
        $p_ratio = 0.25;
        $c_ratio = 0.45;
        $f_ratio = 0.30;
    }

    $protein = round(($calories * $p_ratio) / 4, 1);
    $carbs = round(($calories * $c_ratio) / 4, 1);
    $fats = round(($calories * $f_ratio) / 9, 1);

    $safe_activity = mysqli_real_escape_string($conn, $activity);
    $safe_exercise = mysqli_real_escape_string($conn, $exercise);
    $safe_diet = mysqli_real_escape_string($conn, $diet_type);

    $check = mysqli_query($conn, "SELECT metric_id FROM Health_Metrics WHERE user_id = $user_id LIMIT 1");

    if ($check && mysqli_num_rows($check) > 0) {
        $sql = "UPDATE Health_Metrics SET
                weight = $weight,
                age = $age,
                water_intake_ratio = $water,
                activity_level = '$safe_activity',
                exercise_frequency = '$safe_exercise',
                diet_type = '$safe_diet',
                daily_calories = $calories,
                protein_g = $protein,
                carbs_g = $carbs,
                fats_g = $fats
                WHERE user_id = $user_id";
    } else {
        $sql = "INSERT INTO Health_Metrics
                (user_id, weight, age, water_intake_ratio, activity_level, exercise_frequency, diet_type, daily_calories, protein_g, carbs_g, fats_g)
                VALUES
                ($user_id, $weight, $age, $water, '$safe_activity', '$safe_exercise', '$safe_diet', $calories, $protein, $carbs, $fats)";
    }

    if (mysqli_query($conn, $sql)) {
        $message = "Saved successfully.";
    } else {
        $message = "Error: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Health Profile</title>
</head>
<body>
    <h2>Health Profile and Calorie Calculator</h2>
    <?php if ($message != "") echo "<p>" . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . "</p>"; ?>
    <form method="POST" action="health_profile.php">
        <label>Weight (kg):</label>
        <input type="number" step="0.1" name="weight" required><br><br>

        <label>Age:</label>
        <input type="number" name="age" required><br><br>

        <label>Water Intake Ratio (L):</label>
        <input type="number" step="0.1" name="water_intake_ratio" value="2.0"><br><br>

        <label>Activity Level:</label>
        <select name="activity_level">
            <option value="Light">Light</option>
            <option value="Moderate">Moderate</option>
            <option value="Active">Active</option>
        </select><br><br>

        <label>Exercise Frequency:</label>
        <input type="text" name="exercise_frequency" maxlength="50" placeholder="3-4 times/week" required><br><br>

        <label>Diet Type:</label>
        <select name="diet_type">
            <option value="Balanced">Balanced</option>
            <option value="Low-Carb">Low-Carb</option>
            <option value="Vegetarian">Vegetarian</option>
            <option value="High-Protein">High-Protein</option>
        </select><br><br>

        <button type="submit">Save and Calculate</button>
    </form>

    <?php if ($calories != "") { ?>
        <h3>Daily Targets:</h3>
        <p>Calories: <?php echo (int) $calories; ?> kcal</p>
        <p>Protein: <?php echo (float) $protein; ?> g | Carbs: <?php echo (float) $carbs; ?> g | Fats: <?php echo (float) $fats; ?> g</p>
        <a href="diet_selection.php?diet=<?php echo urlencode($diet_type); ?>">Go to Diet Selection</a>
    <?php } ?>
</body>
</html>
