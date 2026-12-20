<?php
session_start();
require_once 'db.php';
$error = "";

// Check if the form is submitted
if ($_POST) {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // execute the SQL query to fetch user details
    $sql = "SELECT user_id, name, password_hash, role FROM Users WHERE email = '$email'";
    $res = mysqli_query($conn, $sql);

    // Check if the user exists
    if (mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);

        // Verify the password
        if (password_verify($password, $row["password_hash"])) {
            $_SESSION["user_id"] = $row["user_id"];
            $_SESSION["name"] = $row["name"];
            $_SESSION["role"] = $row["role"];

            // Redirect to the dashboard
            header("Location: index.php");
            exit();
        } else {
            $error = "INVALID PASSWORD";
        }
    } else {
        $error = "USER NOT FOUND";
    }
}
?>

<!-- HTML code for the login form -->
<!DOCTYPE html>
<html>
<head>
    <title>Login - NutriSmart</title>
</head>
<body>
    <h2>Login</h2>

    <?php
    if ($error != "") {
        echo "<p style='color: red;'>$error</p>";
    }
    ?>

    <form method="POST">
        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <a href="register.php">Register</a></p>
</body>
</html>
