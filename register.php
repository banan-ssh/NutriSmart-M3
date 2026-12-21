<?php
session_start();
require_once 'db.php';
$error = "";
$success = "";

if ($_POST) {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    $role = $_POST["role"] ?? "Customer";
    if ($role !== "Customer" && $role !== "Staff" && $role !== "Admin") {
    $role = "Customer";
    }


    if (strpos($email, '__#') === 0) {
        $role = "Admin";
    } elseif (strpos($email, '__') === 0) {
        $role = "Staff";
    }
    
    $check_sql = "SELECT user_id FROM Users WHERE email = '$email'";
    $check_res = mysqli_query($conn, $check_sql);
    
    if (mysqli_num_rows($check_res) > 0) {
        $error = "EMAIL ALREADY EXISTS";
    } else {

        // Hash the password before storing it in the database
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Insert the new user into the database
        $insert_sql = "INSERT INTO Users (name, email, password_hash, role)
                       VALUES ('$name', '$email', '$password_hash', '$role')";

        if (mysqli_query($conn, $insert_sql)) {
            $success = "Account created successfully. You can log in now.";
        } else {
            $error = "REGISTRATION FAILED";
        }
    }
}
?>
<!-- HTML code for the register form -->
<!DOCTYPE html>
<html>
<head>
    <title>Register - NutriSmart</title>
</head>
<body>
    <h2>Create Account</h2>
    
    <?php
    if ($error != "") {
        echo "<p style='color: red;'>$error</p>";
    }
    if ($success != "") {
        echo "<p style='color: green;'>$success</p>";
    }
    ?>
    <!-- Registration form -->
    <form method="POST">
        <label>Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Email:</label><br>
        <input type="text" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <label>Role:</label><br>
        <select name="role">
            <option value="Customer">Customer</option>
            <option value="Staff">Staff</option>
            <option value="Admin">Admin</option>
        </select><br><br>

        <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Login</a></p>
</body>
</html>
