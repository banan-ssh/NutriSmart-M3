<?php
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/db.php';
require_role(['Admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit();
}

verify_csrf($_POST['csrf_token'] ?? null);

$action = $_POST['action'] ?? '';
$mealId = (int) ($_POST['meal_id'] ?? 0);

if ($action === 'delete') {
    if ($mealId <= 0) {
        header('Location: admin_dashboard.php?error=invalid_input');
        exit();
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'DELETE FROM Nutritional_Info WHERE meal_id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $mealId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, 'DELETE FROM Meals WHERE meal_id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $mealId);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected <= 0) {
            throw new Exception('Not found');
        }

        mysqli_commit($conn);
        header('Location: admin_dashboard.php?deleted=1');
        exit();
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        header('Location: admin_dashboard.php?error=in_use');
        exit();
    }
}

$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$price = (float) ($_POST['price'] ?? -1);
$category = trim($_POST['category'] ?? '');
$dietType = trim($_POST['diet_type'] ?? '');
$imageUrl = trim($_POST['image_url'] ?? '');
$calories = (int) ($_POST['calories'] ?? -1);
$protein = ($_POST['protein'] ?? '') === '' ? 0.0 : (float) $_POST['protein'];
$carbs = ($_POST['carbs'] ?? '') === '' ? 0.0 : (float) $_POST['carbs'];
$fats = ($_POST['fats'] ?? '') === '' ? 0.0 : (float) $_POST['fats'];

if ($name === '' || $price < 0 || $calories < 0 || ($action === 'edit' && $mealId <= 0)) {
    header('Location: admin_dashboard.php?error=validation');
    exit();
}

mysqli_begin_transaction($conn);
try {
    if ($action === 'edit') {
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE Meals SET name = ?, description = ?, price = ?, category = ?, diet_type = ?, image_url = ? WHERE meal_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'ssdsssi', $name, $description, $price, $category, $dietType, $imageUrl, $mealId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, 'SELECT info_id FROM Nutritional_Info WHERE meal_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $mealId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = ($res && mysqli_num_rows($res) > 0);
        mysqli_stmt_close($stmt);

        if ($exists) {
            $stmt = mysqli_prepare(
                $conn,
                'UPDATE Nutritional_Info SET calories = ?, protein = ?, carbs = ?, fats = ? WHERE meal_id = ?'
            );
            mysqli_stmt_bind_param($stmt, 'idddi', $calories, $protein, $carbs, $fats, $mealId);
        } else {
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO Nutritional_Info (meal_id, calories, protein, carbs, fats) VALUES (?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'iiddd', $mealId, $calories, $protein, $carbs, $fats);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'add') {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO Meals (name, description, price, category, diet_type, image_url) VALUES (?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'ssdsss', $name, $description, $price, $category, $dietType, $imageUrl);
        mysqli_stmt_execute($stmt);
        $newId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO Nutritional_Info (meal_id, calories, protein, carbs, fats) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'iiddd', $newId, $calories, $protein, $carbs, $fats);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } else {
        throw new Exception('Invalid action');
    }

    mysqli_commit($conn);
    header('Location: admin_dashboard.php?saved=1');
    exit();
} catch (Throwable $e) {
    mysqli_rollback($conn);
    header('Location: admin_dashboard.php?error=db');
    exit();
}
