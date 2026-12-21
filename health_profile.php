<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$role    = $_SESSION["role"] ?? "";
$message = "";

$allowed_activities = ["Light", "Moderate", "Active"];
$allowed_diets = ["Low-Carb", "Vegetarian", "High-Protein"];

$weight = "";
$age = "";
$water = "2.0";
$activity = "Light";
$exercise = "";
$diet_type = "High-Protein";

$calories = "";
$protein = "";
$carbs = "";
$fats = "";

$existing_res = mysqli_query(
    $conn,
    "SELECT weight, age, water_intake_ratio, activity_level, exercise_frequency, diet_type, daily_calories, protein_g, carbs_g, fats_g
     FROM Health_Metrics
     WHERE user_id = $user_id
     LIMIT 1"
);

if ($existing_res && mysqli_num_rows($existing_res) > 0) {
    $row = mysqli_fetch_assoc($existing_res);
    $weight = (string) $row["weight"];
    $age = (string) $row["age"];
    $water = (string) $row["water_intake_ratio"];
    $activity = in_array($row["activity_level"], $allowed_activities, true) ? $row["activity_level"] : "Light";
    $exercise = (string) $row["exercise_frequency"];
    $diet_type = in_array($row["diet_type"], $allowed_diets, true) ? $row["diet_type"] : "High-Protein";
    $calories = (string) $row["daily_calories"];
    $protein = (string) $row["protein_g"];
    $carbs = (string) $row["carbs_g"];
    $fats = (string) $row["fats_g"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $raw_weight = trim((string) ($_POST["weight"] ?? ""));
    $raw_age = trim((string) ($_POST["age"] ?? ""));
    $raw_water = trim((string) ($_POST["water_intake_ratio"] ?? "0"));

    $weight_input = (float) $raw_weight;
    $age_input = (int) $raw_age;
    $water_input = (float) $raw_water;
    $activity_input = $_POST["activity_level"] ?? "Light";
    $exercise_input = trim((string) ($_POST["exercise_frequency"] ?? ""));
    $diet_input = $_POST["diet_type"] ?? "High-Protein";

    $weight = $raw_weight;
    $age = $raw_age;
    $water = $raw_water;
    $exercise = $exercise_input;

    if ($weight_input <= 0 || $age_input <= 0 || $water_input < 0) {
        $message = "Please enter valid positive values for weight, age, and water intake.";
    } else {
        $activity = in_array($activity_input, $allowed_activities, true) ? $activity_input : "Light";
        $diet_type = in_array($diet_input, $allowed_diets, true) ? $diet_input : "High-Protein";

        $factors = ["Light" => 1.375, "Moderate" => 1.55, "Active" => 1.725];
        $factor = $factors[$activity] ?? 1.375;

        $bmr = (10 * $weight_input) + (6.25 * 165) - (5 * $age_input) - 161;
        $calories_calc = max(0, (int) round($bmr * $factor));

        $ratios = [
            "Low-Carb"     => [0.35, 0.15, 0.50],
            "Vegetarian"   => [0.25, 0.45, 0.30],
            "High-Protein" => [0.40, 0.35, 0.25],
        ];
        [$p_ratio, $c_ratio, $f_ratio] = $ratios[$diet_type] ?? [0.40, 0.35, 0.25];

        $protein_calc = round(($calories_calc * $p_ratio) / 4, 1);
        $carbs_calc   = round(($calories_calc * $c_ratio) / 4, 1);
        $fats_calc    = round(($calories_calc * $f_ratio) / 9, 1);

        $safe_activity = mysqli_real_escape_string($conn, $activity);
        $safe_exercise = mysqli_real_escape_string($conn, $exercise_input);
        $safe_diet     = mysqli_real_escape_string($conn, $diet_type);

        $check = mysqli_query($conn, "SELECT metric_id FROM Health_Metrics WHERE user_id = $user_id LIMIT 1");

        if ($check && mysqli_num_rows($check) > 0) {
            $sql = "UPDATE Health_Metrics SET
                    weight = $weight_input,
                    age = $age_input,
                    water_intake_ratio = $water_input,
                    activity_level = '$safe_activity',
                    exercise_frequency = '$safe_exercise',
                    diet_type = '$safe_diet',
                    daily_calories = $calories_calc,
                    protein_g = $protein_calc,
                    carbs_g = $carbs_calc,
                    fats_g = $fats_calc
                    WHERE user_id = $user_id";
        } else {
            $sql = "INSERT INTO Health_Metrics
                    (user_id, weight, age, water_intake_ratio, activity_level, exercise_frequency, diet_type, daily_calories, protein_g, carbs_g, fats_g)
                    VALUES
                    ($user_id, $weight_input, $age_input, $water_input, '$safe_activity', '$safe_exercise', '$safe_diet', $calories_calc, $protein_calc, $carbs_calc, $fats_calc)";
        }

        if (mysqli_query($conn, $sql)) {
            $message = "Saved successfully.";
            $calories = (string) $calories_calc;
            $protein  = (string) $protein_calc;
            $carbs    = (string) $carbs_calc;
            $fats     = (string) $fats_calc;
        } else {
            $message = "Error: " . mysqli_error($conn);
        }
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

    <?php if ($message !== "") echo "<p>" . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . "</p>"; ?>
    <form method="POST" action="health_profile.php">
        <label>Weight (kg):</label>
        <input type="number" step="0.1" min="1" name="weight" value="<?php echo htmlspecialchars($weight, ENT_QUOTES, "UTF-8"); ?>" required><br><br>

        <label>Age:</label>
        <input type="number" min="1" name="age" value="<?php echo htmlspecialchars($age, ENT_QUOTES, "UTF-8"); ?>" required><br><br>

        <label>Water Intake Ratio (L):</label>
        <input type="number" step="0.1" min="0" name="water_intake_ratio" value="<?php echo htmlspecialchars($water, ENT_QUOTES, "UTF-8"); ?>"><br><br>

        <label>Activity Level:</label>
        <select name="activity_level">
            <option value="Light" <?php echo $activity === "Light" ? "selected" : ""; ?>>Light</option>
            <option value="Moderate" <?php echo $activity === "Moderate" ? "selected" : ""; ?>>Moderate</option>
            <option value="Active" <?php echo $activity === "Active" ? "selected" : ""; ?>>Active</option>
        </select><br><br>

        <label>Exercise Frequency:</label>
        <input type="text" name="exercise_frequency" maxlength="50" placeholder="3-4 times/week" value="<?php echo htmlspecialchars($exercise, ENT_QUOTES, "UTF-8"); ?>" required><br><br>

        <label>Diet Type:</label>
        <select name="diet_type">
            <option value="High-Protein" <?php echo $diet_type === "High-Protein" ? "selected" : ""; ?>>High-Protein</option>
            <option value="Low-Carb" <?php echo $diet_type === "Low-Carb" ? "selected" : ""; ?>>Low-Carb</option>
            <option value="Vegetarian" <?php echo $diet_type === "Vegetarian" ? "selected" : ""; ?>>Vegetarian</option>
        </select><br><br>

        <button type="submit">Save and Calculate</button>
    </form>

    <?php if ($calories !== "") { ?>
        <h3>Daily Targets:</h3>
        <p>Calories: <?php echo (int) $calories; ?> kcal</p>
        <p>Protein: <?php echo (float) $protein; ?> g | Carbs: <?php echo (float) $carbs; ?> g | Fats: <?php echo (float) $fats; ?> g</p>
        <a href="diet_selection.php?diet=<?php echo urlencode($diet_type); ?>">Go to Diet Selection</a>
    <?php } ?>
</body>
</html>
